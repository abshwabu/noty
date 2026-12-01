import { invoke } from '@tauri-apps/api/core';
import { useVaultStore } from '../stores/vault';
import { useWorkspaceStore } from '../stores/workspace';
import { createZipArchive, parseZipArchiveAsync, type ZipEntryInput } from './zipVault';

const TEXT_EXTENSIONS = new Set([
  'md', 'markdown', 'txt', 'json', 'css', 'canvas', 'base',
  'yaml', 'yml', 'svg', 'csv', 'html', 'js', 'ts', 'xml', 'ini', 'toml',
]);

function isTextFilePath(path: string): boolean {
  const ext = path.split('.').pop()?.toLowerCase() || '';
  return TEXT_EXTENSIONS.has(ext);
}

/**
 * Returns the default app-private storage path for Android or fallback
 */
export function getDefaultAndroidVaultPath(): string {
  if (typeof navigator !== 'undefined' && /Android/i.test(navigator.userAgent)) {
    return '/data/user/0/com.noty.app/files/vault';
  }
  return 'default-vault';
}

/**
 * Exports the entire active vault as a standard ZIP file
 */
export async function exportVaultToZip(): Promise<Blob> {
  const vault = useVaultStore();
  const fileEntries: ZipEntryInput[] = [];

  // Gather all vault files
  const paths = vault.allFilePaths;
  for (const relPath of paths) {
    try {
      const content = await invoke<string>('vault_read_file', { relativePath: relPath });
      if (content !== undefined && content !== null) {
        fileEntries.push({
          path: relPath,
          content,
        });
      }
    } catch (err) {
      console.warn(`Could not read file for zip export: ${relPath}`, err);
    }
  }

  // Also include .noty configuration files if available
  const configs = ['workspace', 'hotkeys', 'appearance', 'plugins', 'bookmarks'];
  for (const cfg of configs) {
    try {
      const cfgContent = await invoke<string | null>('vault_read_config', { configName: cfg });
      if (cfgContent) {
        fileEntries.push({
          path: `.noty/${cfg}.json`,
          content: cfgContent,
        });
      }
    } catch {}
  }

  const zipBytes = createZipArchive(fileEntries);
  return new Blob([zipBytes as unknown as BlobPart], { type: 'application/zip' });
}

/**
 * Imports a ZIP file into a new vault (or the current vault when requested),
 * recreating all files and folders.
 */
export async function importVaultFromZip(
  zipData: Uint8Array | ArrayBuffer,
  options: { openAsVault?: boolean; vaultName?: string } = {}
): Promise<{ importedCount: number }> {
  const vault = useVaultStore();
  const bytes = zipData instanceof Uint8Array ? zipData : new Uint8Array(zipData);
  if (options.openAsVault || !vault.hasActiveVault) {
    const name = (options.vaultName || 'Imported Vault')
      .replace(/\.zip$/i, '')
      .replace(/[\\/:*?"<>|]/g, '-')
      .trim() || 'Imported Vault';
    await vault.createVault(name);
  }
  const entries = await parseZipArchiveAsync(bytes);
  let count = 0;
  const decoder = new TextDecoder('utf-8');

  for (const entry of entries) {
    const safePath = entry.path.replace(/\\/g, '/').replace(/^\/+/, '');
    if (!safePath || safePath.split('/').some((part) => part === '..')) continue;
    if (entry.isDir) {
      const folderPath = safePath.replace(/\/$/, '');
      if (folderPath) {
        await vault.createFolder('', folderPath);
      }
    } else {
      // Ensure parent directory exists
      if (safePath.includes('/')) {
        const parentDir = safePath.slice(0, safePath.lastIndexOf('/'));
        await vault.createFolder('', parentDir);
      }
      if (isTextFilePath(safePath)) {
        const textContent = decoder.decode(entry.data);
        await invoke('vault_write_file', {
          relativePath: safePath,
          content: textContent,
        });
      } else {
        await invoke('vault_write_binary', {
          relativePath: safePath,
          dataBytes: Array.from(entry.data),
        });
      }
      count++;
    }
  }

  await vault.refreshTree();

  const workspace = useWorkspaceStore();
  const firstNote =
    vault.allFilePaths.find((p) => p.toLowerCase().endsWith('.md')) ||
    vault.allFilePaths[0] ||
    null;
  await workspace.loadLayout(firstNote);
  const noteToOpen = workspace.activeNotePath || firstNote;
  if (noteToOpen && vault.allFilePaths.includes(noteToOpen)) {
    await vault.openFile(noteToOpen);
  }

  return { importedCount: count };
}

/**
 * Triggers a browser download of a generated blob
 */
export function triggerFileDownload(blob: Blob, filename: string) {
  const url = URL.createObjectURL(blob);
  const a = document.createElement('a');
  a.href = url;
  a.download = filename;
  document.body.appendChild(a);
  a.click();
  document.body.removeChild(a);
  URL.revokeObjectURL(url);
}
