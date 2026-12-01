// @vitest-environment jsdom
import { describe, it, expect, beforeEach } from 'vitest';
import { setActivePinia, createPinia } from 'pinia';
import { setupBrowserMockBackend } from '../../mocks/browserBackend';
import { useVaultStore } from '../vault';
import { useWorkspaceStore } from '../workspace';
import { importVaultFromZip } from '../../services/vaultStorage';
import { createZipArchive } from '../../services/zipVault';

describe('Vault Import & Folder Open', () => {
  beforeEach(() => {
    setActivePinia(createPinia());
    setupBrowserMockBackend();
  });

  it('opens imported note instead of Welcome.md when importing a vault from ZIP', async () => {
    const vault = useVaultStore();
    const workspace = useWorkspaceStore();
    await vault.init();
    await workspace.loadLayout();

    const zipBytes = createZipArchive([
      { path: 'Notes/Project Plan.md', content: '# Project Plan\n\nImported from ZIP.' },
      { path: 'Journal.md', content: '# Journal\n\nEntry 1' },
    ]);

    const res = await importVaultFromZip(zipBytes, {
      openAsVault: true,
      vaultName: 'my-imported-vault.zip',
    });

    expect(res.importedCount).toBe(2);
    expect(vault.currentVault?.name).toBe('my-imported-vault');
    expect(vault.allFilePaths).toEqual(
      expect.arrayContaining(['Notes/Project Plan.md', 'Journal.md'])
    );
    expect(vault.allFilePaths).not.toContain('Welcome.md');
    expect(workspace.activeNotePath).not.toBe('Welcome.md');
    expect(vault.allFilePaths).toContain(workspace.activeNotePath);
    expect(vault.activeFilePath).toBe(workspace.activeNotePath);
  });

  it('opens imported note instead of Welcome.md when opening a folder via importFilesAsVault', async () => {
    const vault = useVaultStore();
    const workspace = useWorkspaceStore();
    await vault.init();
    await workspace.loadLayout();

    const file1 = new File(['# Study Notes\n\nChapter 1'], 'Chapter1.md', { type: 'text/markdown' });
    Object.defineProperty(file1, 'webkitRelativePath', { value: 'StudyVault/Notes/Chapter1.md' });
    const file2 = new File(['# Index'], 'Index.md', { type: 'text/markdown' });
    Object.defineProperty(file2, 'webkitRelativePath', { value: 'StudyVault/Index.md' });

    await vault.importFilesAsVault([file1, file2], 'StudyVault');

    expect(vault.currentVault?.name).toBe('StudyVault');
    expect(vault.allFilePaths).toEqual(
      expect.arrayContaining(['Notes/Chapter1.md', 'Index.md'])
    );
    expect(vault.allFilePaths).not.toContain('Welcome.md');
    expect(workspace.activeNotePath).not.toBe('Welcome.md');
    expect(vault.allFilePaths).toContain(workspace.activeNotePath);
    expect(vault.activeFilePath).toBe(workspace.activeNotePath);
  });

  it('clears Welcome.md when opening an empty folder as a vault', async () => {
    const vault = useVaultStore();
    const workspace = useWorkspaceStore();
    await vault.init();
    await workspace.loadLayout();

    expect(workspace.activeNotePath).toBeTruthy();

    await vault.openVault('/home/user/Documents/Empty Folder Vault');

    expect(vault.currentVault?.name).toBe('Empty Folder Vault');
    expect(vault.allFilePaths).toEqual([]);
    expect(workspace.activeNotePath).toBeNull();
    expect(vault.activeFilePath).toBeNull();
  });
});
