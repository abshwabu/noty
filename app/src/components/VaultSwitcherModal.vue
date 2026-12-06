<script setup lang="ts">
import { ref, onMounted, onUnmounted } from 'vue';
import { useVaultStore } from '../stores/vault';
import { useSyncStore } from '../stores/sync';
import { exportVaultToZip, importVaultFromZip, triggerFileDownload } from '../services/vaultStorage';
import {
  FolderOpen,
  PlusCircle,
  Clock,
  Trash2,
  X,
  CheckCircle2,
  Folder,
  Sparkles,
  Upload,
  Download,
  CloudDownload,
} from 'lucide-vue-next';

const store = useVaultStore();
const syncStore = useSyncStore();
const folderInput = ref<HTMLInputElement | null>(null);

const newVaultName = ref('');
const isCreating = ref(false);
const zipStatus = ref<string | null>(null);

function handleImportFromServer() {
  store.showVaultSwitcher = false;
  syncStore.beginSetup('import');
}

async function handleZipUpload(e: Event) {
  const input = e.target as HTMLInputElement;
  const file = input.files?.[0];
  if (!file) return;

  zipStatus.value = 'Importing ZIP...';
  try {
    const arrayBuffer = await file.arrayBuffer();
    const res = await importVaultFromZip(arrayBuffer, { openAsVault: true, vaultName: file.name });
    zipStatus.value = `Imported ${res.importedCount} files from ZIP!`;
    setTimeout(() => {
      zipStatus.value = null;
      store.showVaultSwitcher = false;
    }, 1200);
  } catch (err: any) {
    zipStatus.value = `Import failed: ${err.message || String(err)}`;
  } finally {
    input.value = '';
  }
}

async function handleFolderFiles(e: Event) {
  const input = e.target as HTMLInputElement;
  const files = Array.from(input.files || []);
  if (!files.length) return;
  zipStatus.value = 'Opening folder as a vault...';
  try {
    const firstPath = files[0].webkitRelativePath || files[0].name;
    const vaultName = firstPath.split('/')[0] || 'Imported Vault';
    await store.importFilesAsVault(files, vaultName);
    zipStatus.value = `Opened ${files.length} file(s) as a vault!`;
    setTimeout(() => { zipStatus.value = null; store.showVaultSwitcher = false; }, 1200);
  } catch (err: any) {
    zipStatus.value = `Folder import failed: ${err.message || String(err)}`;
  } finally {
    input.value = '';
  }
}

async function handleZipExport() {
  zipStatus.value = 'Creating ZIP backup...';
  try {
    const blob = await exportVaultToZip();
    const vaultName = store.currentVault?.name || 'vault';
    triggerFileDownload(blob, `${vaultName}-backup.zip`);
    zipStatus.value = 'ZIP downloaded!';
    setTimeout(() => { zipStatus.value = null; }, 1500);
  } catch (err: any) {
    zipStatus.value = `Export failed: ${err.message || String(err)}`;
  }
}

async function handleOpenPicker() {
  const androidBridge = (window as any).NotyAndroid;
  if (androidBridge?.pickVaultFolder) {
    zipStatus.value = 'Select a folder to open as vault...';
    androidBridge.pickVaultFolder();
    return;
  }
  const isTauri = typeof window !== 'undefined' && !!(window as any).__TAURI_INTERNALS__;
  const isAndroid = typeof navigator !== 'undefined' && /Android/i.test(navigator.userAgent);
  if (!isTauri || isAndroid) {
    folderInput.value?.click();
    return;
  }
  zipStatus.value = 'Select a folder to open as vault...';
  try {
    await store.pickAndOpenVault();
    zipStatus.value = null;
  } catch (err: any) {
    zipStatus.value = `Failed to open folder: ${err?.message || String(err)}`;
  }
}

async function handleAndroidFolderPicked(e: Event) {
  const detail = (e as CustomEvent).detail || {};
  if (detail.cancelled) {
    zipStatus.value = null;
    return;
  }
  if (detail.error) {
    zipStatus.value = `Folder import failed: ${detail.error}`;
    return;
  }
  if (detail.path) {
    zipStatus.value = `Opening ${detail.name || 'folder'} (${detail.count || 0} files)...`;
    try {
      await store.openVault(detail.path);
      zipStatus.value = `Opened ${detail.name || 'folder'} as a vault!`;
      setTimeout(() => {
        zipStatus.value = null;
        store.showVaultSwitcher = false;
      }, 900);
    } catch (err: any) {
      zipStatus.value = `Failed to open folder: ${err.message || String(err)}`;
    }
  }
}

onMounted(() => {
  window.addEventListener('noty:android-folder-picked', handleAndroidFolderPicked);
});

onUnmounted(() => {
  window.removeEventListener('noty:android-folder-picked', handleAndroidFolderPicked);
});

async function handleOpenRecent(path: string) {
  await store.openVault(path);
}

async function handleRemoveRecent(e: Event, path: string) {
  e.stopPropagation();
  await store.removeRecentVault(path);
}

async function handleCreateVault() {
  if (!newVaultName.value.trim()) return;
  try {
    isCreating.value = true;
    await store.createVault(newVaultName.value.trim());
    newVaultName.value = '';
  } finally {
    isCreating.value = false;
  }
}

function formatDate(timestamp: number): string {
  if (!timestamp) return '';
  const date = new Date(timestamp * 1000);
  return date.toLocaleDateString(undefined, {
    month: 'short',
    day: 'numeric',
    hour: '2-digit',
    minute: '2-digit',
  });
}
</script>

<template>
  <div
    class="fixed inset-0 z-50 flex items-center justify-center bg-black/75 backdrop-blur-sm p-4 select-none"
    @click.self="store.hasActiveVault ? (store.showVaultSwitcher = false) : null"
  >
    <div class="bg-[#1e1e24] border border-[#3f3f46] w-full max-w-xl rounded-xl shadow-2xl overflow-hidden flex flex-col max-h-[85vh]">
      <!-- Header -->
      <div class="px-6 py-4 border-b border-[#2d2d34] flex items-center justify-between">
        <div class="flex items-center gap-2.5">
          <div class="w-8 h-8 rounded-lg bg-purple-600/20 text-purple-400 flex items-center justify-center">
            <FolderOpen class="w-4 h-4" />
          </div>
          <div>
            <h2 class="text-base font-semibold text-zinc-100">Vault Switcher</h2>
            <p class="text-xs text-zinc-400">Open an existing Obsidian / markdown vault or create a new one</p>
          </div>
        </div>
        <button
          v-if="store.hasActiveVault"
          @click="store.showVaultSwitcher = false"
          class="p-1 rounded text-zinc-400 hover:text-white hover:bg-zinc-800 transition-colors"
        >
          <X class="w-5 h-5" />
        </button>
      </div>

      <!-- Content -->
      <div class="p-6 overflow-y-auto space-y-6">
        <!-- Quick Actions -->
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
          <!-- Open Folder -->
          <button
            @click="handleOpenPicker"
            class="flex items-center gap-3 p-3.5 rounded-lg border border-[#3f3f46] bg-[#272730] hover:bg-[#2e2e3a] hover:border-purple-500/50 transition-all text-left group"
          >
            <div class="w-9 h-9 rounded bg-purple-500/20 text-purple-400 flex items-center justify-center shrink-0 group-hover:scale-105 transition-transform">
              <FolderOpen class="w-5 h-5" />
            </div>
            <div>
              <div class="text-xs font-semibold text-zinc-100 group-hover:text-purple-300">Open Folder as Vault</div>
              <div class="text-[11px] text-zinc-400">Select an existing folder or Obsidian vault</div>
            </div>
          </button>

          <!-- Create Section -->
          <div class="flex flex-col justify-center p-3.5 rounded-lg border border-[#3f3f46] bg-[#272730]">
            <div class="text-xs font-semibold text-zinc-100 mb-2 flex items-center gap-1.5">
              <PlusCircle class="w-3.5 h-3.5 text-purple-400" />
              <span>Create New Vault</span>
            </div>
            <form @submit.prevent="handleCreateVault" class="flex gap-2">
              <input
                v-model="newVaultName"
                type="text"
                placeholder="Vault name..."
                class="flex-1 bg-[#18181e] border border-[#3f3f46] rounded px-2.5 py-1 text-xs text-white outline-none focus:border-purple-500"
              />
              <button
                type="submit"
                :disabled="!newVaultName.trim() || isCreating"
                class="px-3 py-1 bg-purple-600 hover:bg-purple-500 disabled:opacity-50 text-white rounded text-xs font-medium transition-colors"
              >
                Create
              </button>
            </form>
          </div>
        </div>

        <!-- ZIP Import & Export (Mobile & Desktop) -->
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-1">
          <label class="flex items-center gap-3 p-3 rounded-lg border border-[#3f3f46] bg-[#272730] hover:bg-[#2e2e3a] cursor-pointer transition-colors text-xs text-zinc-200">
            <Upload class="w-4 h-4 text-purple-400 shrink-0" />
            <div class="truncate">
              <span class="font-semibold block">Import Vault from ZIP</span>
              <span class="text-[10px] text-zinc-400">Restore or import notes</span>
            </div>
            <input type="file" accept=".zip,application/zip" class="hidden" @change="handleZipUpload" />
          </label>

          <button
            @click="handleImportFromServer"
            class="flex items-center gap-3 p-3 rounded-lg border border-[#3f3f46] bg-[#272730] hover:bg-[#2e2e3a] hover:border-purple-500/50 transition-colors text-xs text-zinc-200 text-left"
          >
            <CloudDownload class="w-4 h-4 text-purple-400 shrink-0" />
            <div class="truncate">
              <span class="font-semibold block">Import from Server</span>
              <span class="text-[10px] text-zinc-400">Sign in and download a cloud vault</span>
            </div>
          </button>

          <button
            v-if="store.hasActiveVault"
            @click="handleZipExport"
            class="flex items-center gap-3 p-3 rounded-lg border border-[#3f3f46] bg-[#272730] hover:bg-[#2e2e3a] transition-colors text-xs text-zinc-200 text-left"
          >
            <Download class="w-4 h-4 text-purple-400 shrink-0" />
            <div class="truncate">
              <span class="font-semibold block">Export Vault as ZIP</span>
              <span class="text-[10px] text-zinc-400">Download offline backup</span>
            </div>
          </button>
        </div>
        <input ref="folderInput" type="file" webkitdirectory directory multiple class="hidden" @change="handleFolderFiles" />

        <!-- Status Notification -->
        <div v-if="zipStatus" class="p-2.5 rounded bg-purple-950/60 border border-purple-800 text-purple-300 text-xs text-center font-medium animate-in fade-in">
          {{ zipStatus }}
        </div>

        <!-- Recent Vaults List -->
        <div>
          <div class="text-xs font-semibold text-zinc-400 uppercase tracking-wider mb-2.5 flex items-center gap-1.5">
            <Clock class="w-3.5 h-3.5 text-zinc-500" />
            <span>Recent Vaults</span>
          </div>

          <div v-if="store.recentVaults.length > 0" class="space-y-1.5">
            <div
              v-for="vault in store.recentVaults"
              :key="vault.path"
              @click="handleOpenRecent(vault.path)"
              class="flex items-center justify-between p-3 rounded-lg border border-[#2d2d34] bg-[#24242c] hover:bg-[#2b2b36] hover:border-purple-500/40 cursor-pointer transition-all group"
            >
              <div class="flex items-center gap-3 min-w-0 flex-1">
                <Folder class="w-5 h-5 text-zinc-400 group-hover:text-purple-400 shrink-0" />
                <div class="min-w-0 flex-1">
                  <div class="text-xs font-medium text-zinc-200 flex items-center gap-2">
                    <span class="truncate">{{ vault.name }}</span>
                    <span
                      v-if="store.currentVault?.path === vault.path"
                      class="px-1.5 py-0.5 rounded text-[10px] bg-purple-500/20 text-purple-300 font-normal flex items-center gap-1"
                    >
                      <CheckCircle2 class="w-3 h-3" />
                      Current
                    </span>
                  </div>
                  <div class="text-[11px] text-zinc-500 truncate" :title="vault.path">
                    {{ vault.path }}
                  </div>
                </div>
              </div>

              <div class="flex items-center gap-3 shrink-0 ml-3">
                <span class="text-[10px] text-zinc-500">
                  {{ formatDate(vault.last_opened) }}
                </span>
                <button
                  @click="(e) => handleRemoveRecent(e, vault.path)"
                  class="p-1 text-zinc-500 hover:text-red-400 rounded transition-colors opacity-0 group-hover:opacity-100"
                  title="Remove from recents"
                >
                  <Trash2 class="w-3.5 h-3.5" />
                </button>
              </div>
            </div>
          </div>

          <div v-else class="text-center py-6 text-zinc-500 text-xs italic">
            No recent vaults found. Open or create a vault above.
          </div>
        </div>

        <!-- Android / Platform notice -->
        <div class="bg-purple-950/20 border border-purple-800/30 rounded-lg p-3 text-xs text-purple-200/80 flex items-start gap-2.5">
          <Sparkles class="w-4 h-4 text-purple-400 shrink-0 mt-0.5" />
          <div>
            <span class="font-medium text-purple-300">Obsidian & Android Ready:</span>
            Existing <code class="text-purple-200 bg-purple-900/40 px-1 rounded">.obsidian</code> settings, attachment folders, and themes are automatically discovered. On Android, vaults default to app-private storage or any selected SAF folder.
          </div>
        </div>
      </div>
    </div>
  </div>
</template>
