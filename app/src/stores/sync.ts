import { defineStore } from 'pinia';
import { ref, computed } from 'vue';
import { invoke } from '@tauri-apps/api/core';
import type {
  SyncConfig,
  SyncStatus,
  SyncLog,
  SyncConflict,
  SyncSummary,
  RemoteVault,
} from '../types/sync';

export const useSyncStore = defineStore('sync', () => {
  const config = ref<SyncConfig>({
    server_url: '',
    token: undefined,
    device_id: '',
    device_name: 'Desktop Device',
    vault_id: '',
    vault_name: '',
    e2ee_passphrase: null,
    auto_sync_minutes: 0,
    auto_sync_on_open: false,
    check_remote_on_open: false,
    e2ee_enabled: true,
    excluded_patterns: [],
    last_synced_at: null,
    last_cursor: 0,
  });

  const status = ref<SyncStatus>({
    is_syncing: false,
    last_synced_at: null,
    configured: false,
    vault_name: '',
    unresolved_conflicts_count: 0,
  });

  const isSyncing = ref(false);
  const syncError = ref<string | null>(null);
  const logs = ref<SyncLog[]>([]);
  const conflicts = ref<SyncConflict[]>([]);
  const remoteVaults = ref<RemoteVault[]>([]);
  const autoSyncIntervalId = ref<number | null>(null);
  const setupOpen = ref(false);
  const setupMode = ref<'default' | 'import'>('default');
  const setupStep = ref<'server' | 'account' | 'device' | 'vault' | 'encryption' | 'done'>('server');
  const serverConfig = ref<import('../types/sync').SyncServerConfig | null>(null);
  const setupError = ref<string | null>(null);
  const waitingForBlobs = ref(0);
  const history = ref<import('../types/sync').SyncHistoryItem[]>([]);

  const isConfigured = computed(() => {
    return Boolean(config.value.token && config.value.vault_id && config.value.server_url);
  });

  const lastSyncRelativeTime = computed(() => {
    if (!status.value.last_synced_at) return 'Never synced';
    const seconds = Math.floor((Date.now() - status.value.last_synced_at * 1000) / 1000);
    if (seconds < 10) return 'Just now';
    if (seconds < 60) return `${seconds}s ago`;
    const minutes = Math.floor(seconds / 60);
    if (minutes < 60) return `${minutes}m ago`;
    const hours = Math.floor(minutes / 60);
    if (hours < 24) return `${hours}h ago`;
    return new Date(status.value.last_synced_at * 1000).toLocaleDateString();
  });

  async function loadConfig() {
    try {
      const cfg = await invoke<SyncConfig>('sync_get_config');
      config.value = cfg;
      if (!config.value.token && typeof window !== 'undefined' && window.NotyAndroid) config.value.token = window.NotyAndroid.getSyncToken() || undefined;
      await refreshStatus();
      await fetchLogs();
      await fetchConflicts();
      setupAutoSyncTimer();
    } catch (e: any) {
      console.error('Failed to load sync config:', e);
    }
  }

  async function saveConfig() {
    try {
      await invoke('sync_save_config', { config: config.value });
      if (config.value.token && typeof window !== 'undefined' && window.NotyAndroid) window.NotyAndroid.saveSyncToken(config.value.token);
      await refreshStatus();
      setupAutoSyncTimer();
    } catch (e: any) {
      syncError.value = String(e);
      throw e;
    }
  }

  async function login(username: string, password: string, deviceName: string) {
    try {
      syncError.value = null;
      const resp = await invoke<{
        token: string;
        device: { id: string; name: string };
        user: { id: string; username: string };
      }>('sync_login', {
        serverUrl: config.value.server_url,
        username,
        password,
        deviceName: deviceName || config.value.device_name,
      });

      config.value.token = resp.token;
      config.value.device_id = resp.device.id;
      config.value.device_name = resp.device.name;

      if (setupMode.value !== 'import') {
        await saveConfig();
      }
      await fetchRemoteVaults();
      return resp;
    } catch (e: any) {
      syncError.value = String(e);
      throw e;
    }
  }

  async function testServer(serverUrl: string, advanceSetup = true) {
    setupError.value = null;
    try {
      const result = await invoke<import('../types/sync').SyncServerConfig>('sync_test_server', { serverUrl });
      config.value.server_url = serverUrl.trim().replace(/\/$/, '');
      serverConfig.value = result;
      if (advanceSetup) setupStep.value = 'account';
      return result;
    } catch (error: any) {
      setupError.value = String(error).replace(/^Error:\s*/, '');
      throw error;
    }
  }

  function beginSetup(mode: 'default' | 'import' = 'default') {
    setupError.value = null;
    setupMode.value = mode;
    setupStep.value = 'server';
    setupOpen.value = true;
  }

  function cancelSetup() {
    setupOpen.value = false;
    setupError.value = null;
  }

  async function register(email: string, password: string, deviceName: string, inviteCode?: string) {
    const resp = await invoke<any>('sync_register', { serverUrl: config.value.server_url, email, password, deviceName, inviteCode: inviteCode || null });
    config.value.token = resp.token;
    // The native command returns the same shape as login: device.id/name.
    // Keeping the ID here is required because sync_save_config deserializes
    // device_id as a non-optional field and uses it for the OS-keystore key.
    config.value.device_id = resp.device?.id || resp.device_id || '';
    config.value.device_name = resp.device?.name || deviceName;
    if (setupMode.value !== 'import') {
      await saveConfig();
    }
    await fetchRemoteVaults();
    return resp;
  }

  async function signOut() {
    await invoke('sync_logout', { serverUrl: config.value.server_url, token: config.value.token || '' }).catch(() => undefined);
    config.value.token = undefined;
    config.value.device_id = '';
    config.value.vault_id = '';
    config.value.vault_name = '';
    if (typeof window !== 'undefined') window.NotyAndroid?.clearSyncToken();
    await saveConfig();
  }

  async function deleteServerData() {
    await invoke('sync_delete_account', { serverUrl: config.value.server_url, token: config.value.token || '' });
    await invoke('sync_logout', { serverUrl: config.value.server_url, token: '' }).catch(() => undefined);
    config.value.token = undefined;
    config.value.device_id = '';
    config.value.vault_id = '';
    config.value.vault_name = '';
    if (typeof window !== 'undefined') window.NotyAndroid?.clearSyncToken();
    await saveConfig();
  }

  async function fetchHistory() {
    if (!isConfigured.value) return [];
    history.value = await invoke<import('../types/sync').SyncHistoryItem[]>('sync_history', { serverUrl: config.value.server_url, token: config.value.token || '', vault: config.value.vault_id });
    return history.value;
  }

  async function fetchRemoteVaults() {
    if (!config.value.token) return;
    try {
      const list = await invoke<RemoteVault[]>('sync_list_vaults', {
        serverUrl: config.value.server_url,
        token: config.value.token,
      });
      remoteVaults.value = list;
    } catch (e: any) {
      console.error('Failed to list remote vaults:', e);
    }
  }

  async function linkCurrentLocalVault() {
    const local = await invoke<{ name: string } | null>('vault_get_current');
    const name = local?.name?.trim();
    if (!name) throw new Error('Open a local vault before enabling sync.');
    const existing = remoteVaults.value.find((vault) => vault.name.trim().toLowerCase() === name.toLowerCase());
    if (existing) {
      config.value.vault_id = existing.id;
      config.value.vault_name = existing.name;
      await saveConfig();
      return existing;
    }

    return createRemoteVault(name);
  }

  async function createRemoteVault(name: string) {
    try {
      const v = await invoke<RemoteVault>('sync_create_vault', {
        serverUrl: config.value.server_url,
        token: config.value.token,
        name,
      });
      config.value.vault_id = v.id;
      config.value.vault_name = v.name;
      if (setupMode.value !== 'import') {
        await saveConfig();
      }
      await fetchRemoteVaults();
      return v;
    } catch (e: any) {
      syncError.value = String(e);
      throw e;
    }
  }

  async function syncNow(): Promise<SyncSummary> {
    if (isSyncing.value) {
      throw new Error('Sync already in progress');
    }
    isSyncing.value = true;
    syncError.value = null;

    try {
      const summary = await invoke<SyncSummary>('sync_now', { token: config.value.token || null });
      status.value.last_synced_at = summary.timestamp;
      waitingForBlobs.value = summary.waiting_for_blobs || 0;
      await refreshStatus();
      await fetchLogs();
      await fetchConflicts();
      return summary;
    } catch (e: any) {
      syncError.value = String(e);
      await fetchLogs();
      throw e;
    } finally {
      isSyncing.value = false;
    }
  }

  async function uploadVault(vaultId: string) {
    isSyncing.value = true;
    try {
      const summary = await invoke<SyncSummary>('sync_upload_vault', { vaultId });
      await refreshStatus();
      await fetchLogs();
      return summary;
    } finally {
      isSyncing.value = false;
    }
  }

  async function downloadVault(vaultId: string) {
    isSyncing.value = true;
    try {
      const summary = await invoke<SyncSummary>('sync_download_vault', { vaultId });
      await refreshStatus();
      await fetchLogs();
      return summary;
    } finally {
      isSyncing.value = false;
    }
  }

  async function refreshStatus() {
    try {
      const st = await invoke<SyncStatus>('sync_get_status');
      status.value = st;
    } catch (e) {
      console.error('Failed to get sync status:', e);
    }
  }

  async function fetchLogs() {
    try {
      const items = await invoke<SyncLog[]>('sync_get_logs', { limit: 100 });
      logs.value = items;
    } catch (e) {
      console.error('Failed to get sync logs:', e);
    }
  }

  async function fetchConflicts() {
    try {
      const items = await invoke<SyncConflict[]>('sync_get_conflicts');
      conflicts.value = items;
      status.value.unresolved_conflicts_count = items.length;
    } catch (e) {
      console.error('Failed to get sync conflicts:', e);
    }
  }

  async function resolveConflict(conflictId: number, resolution: 'local' | 'remote' | 'keep_both') {
    try {
      await invoke('sync_resolve_conflict', { conflictId, resolution });
      await fetchConflicts();
      await fetchLogs();
    } catch (e: any) {
      syncError.value = String(e);
      throw e;
    }
  }

  function setupAutoSyncTimer() {
    if (autoSyncIntervalId.value) {
      window.clearInterval(autoSyncIntervalId.value);
      autoSyncIntervalId.value = null;
    }

    const minutes = config.value.auto_sync_minutes;
    if (minutes > 0 && isConfigured.value) {
      autoSyncIntervalId.value = window.setInterval(() => {
        if (!isSyncing.value) {
          syncNow().catch((e) => console.warn('Auto-sync error:', e));
        }
      }, minutes * 60 * 1000);
    }
  }

  // Auto-sync on open if enabled
  function triggerOnOpenSync() {
    if (config.value.check_remote_on_open && isConfigured.value && !isSyncing.value) {
      invoke<boolean>('sync_check_remote', { token: config.value.token || null }).catch((e) => console.warn('Remote change check failed:', e));
    }
  }

  return {
    config,
    status,
    isSyncing,
    syncError,
    logs,
    conflicts,
    remoteVaults,
    isConfigured,
    lastSyncRelativeTime,
    loadConfig,
    saveConfig,
    login,
    fetchRemoteVaults,
    linkCurrentLocalVault,
    createRemoteVault,
    syncNow,
    uploadVault,
    downloadVault,
    refreshStatus,
    fetchLogs,
    fetchConflicts,
    resolveConflict,
    setupAutoSyncTimer,
    triggerOnOpenSync,
    setupOpen,
    setupMode,
    setupStep,
    serverConfig,
    setupError,
    waitingForBlobs,
    history,
    beginSetup,
    cancelSetup,
    testServer,
    register,
    signOut,
    deleteServerData,
    fetchHistory,
  };
});
