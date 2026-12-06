<script setup lang="ts">
import { computed, ref } from 'vue';
import { useSyncStore } from '../../stores/sync';
import { useVaultStore } from '../../stores/vault';
import { Cloud, Lock, Server, ShieldAlert, X } from 'lucide-vue-next';

const sync = useSyncStore();
const vaultStore = useVaultStore();
const email = ref('');
const password = ref('');
const invite = ref('');
const device = ref(sync.config.device_name || 'This device');
const vaultName = ref('');
const vaultMode = ref<'local' | 'import'>(sync.setupMode === 'import' ? 'import' : 'local');
const importVaultId = ref('');
const passphrase = ref('');
const isImportFlow = computed(() => sync.setupMode === 'import' || vaultMode.value === 'import');
const accountMode = ref<'signin' | 'create'>('signin');
const busy = ref(false);
const error = ref<string | null>(null);

const registrationClosed = computed(() => sync.serverConfig?.registration_mode === 'closed');
const registrationNeedsInvite = computed(() => sync.serverConfig?.registration_mode === 'invite');

async function testServer() { busy.value = true; error.value = null; try { await sync.testServer(sync.config.server_url); } catch (e: any) { error.value = e?.message || String(e); } finally { busy.value = false; } }
async function authenticate() { busy.value = true; error.value = null; try { if (accountMode.value === 'create') await sync.register(email.value, password.value, device.value, invite.value); else await sync.login(email.value, password.value, device.value); sync.setupStep = 'device'; } catch (e: any) { error.value = e?.message || String(e); } finally { busy.value = false; } }
async function chooseVault() {
  busy.value = true;
  error.value = null;
  try {
    if (isImportFlow.value) {
      const targetId = importVaultId.value || sync.remoteVaults[0]?.id || '';
      const remote = sync.remoteVaults.find((v) => v.id === targetId);
      if (!remote) {
        error.value = 'No cloud vault available to import.';
        return;
      }
      await vaultStore.createVault(remote.name);
      sync.config.vault_id = remote.id;
      sync.config.vault_name = remote.name;
      await sync.saveConfig();
    } else if (vaultName.value.trim()) {
      await sync.createRemoteVault(vaultName.value.trim());
    } else if (sync.config.vault_id) {
      sync.config.vault_name = sync.remoteVaults.find((v) => v.id === sync.config.vault_id)?.name || '';
      await sync.saveConfig();
    } else {
      await sync.linkCurrentLocalVault();
    }
    sync.setupStep = 'encryption';
  } catch (e: any) {
    error.value = e?.message || String(e);
  } finally {
    busy.value = false;
  }
}
async function finish() { if (!passphrase.value.trim()) { error.value = 'Enter a passphrase to keep end-to-end encryption enabled.'; return; } busy.value = true; error.value = null; try { sync.config.e2ee_enabled = true; sync.config.e2ee_passphrase = passphrase.value; await sync.saveConfig(); await sync.syncNow(); sync.setupStep = 'done'; } catch (e: any) { error.value = e?.message || String(e); } finally { busy.value = false; } }
</script>

<template>
  <Teleport to="body">
    <div class="fixed inset-0 z-[70] flex items-center justify-center bg-[rgba(8,10,16,.78)] p-4" @click.self="sync.cancelSetup()">
      <section class="w-full max-w-lg rounded-xl border border-[var(--background-modifier-border)] bg-[var(--background-primary)] text-[var(--text-normal)]">
        <header class="flex items-center justify-between border-b border-[var(--background-modifier-border)] px-5 py-4">
          <div class="flex items-center gap-3"><Cloud class="h-5 w-5 text-[var(--text-accent)]" /><div><h2 class="text-sm font-semibold">{{ sync.setupMode === 'import' ? 'Import vault from server' : 'Set up sync' }}</h2><p class="text-[11px] text-[var(--text-muted)]">{{ sync.setupMode === 'import' ? 'Sign in to download a vault from your sync server.' : 'Your notes remain local until you finish this flow.' }}</p></div></div>
          <button class="rounded p-1 text-[var(--text-muted)] hover:bg-[var(--background-modifier-hover)]" @click="sync.cancelSetup()"><X class="h-4 w-4" /></button>
        </header>
        <div class="space-y-4 p-5">
          <div v-if="error" class="rounded-lg border border-rose-400/30 bg-rose-400/10 p-3 text-xs text-rose-200">{{ error }}</div>

          <div v-if="sync.setupStep === 'server'" class="space-y-4">
            <div><h3 class="text-base font-semibold">Connect a sync server</h3><p class="mt-1 text-xs leading-5 text-[var(--text-muted)]">Noty makes no network requests until you test a server here.</p></div>
            <label class="block text-xs font-medium">Server URL<input v-model="sync.config.server_url" class="mt-1.5 w-full rounded-md border border-[var(--background-modifier-border)] bg-[var(--background-secondary)] px-3 py-2 text-sm outline-none focus:border-[var(--interactive-accent)]" placeholder="https://sync.example.com" /></label>
            <button class="flex w-full items-center justify-center gap-2 rounded-md bg-[var(--interactive-accent)] px-3 py-2 text-sm font-medium text-white disabled:opacity-50" :disabled="busy || !sync.config.server_url" @click="testServer"><Server class="h-4 w-4" />{{ busy ? 'Testing…' : 'Test server' }}</button>
          </div>

          <div v-else-if="sync.setupStep === 'account'" class="space-y-4">
            <div class="flex gap-2 rounded-lg bg-[var(--background-secondary)] p-1 text-xs"><button class="flex-1 rounded px-3 py-2" :class="accountMode === 'signin' ? 'bg-[var(--background-primary)] font-semibold' : 'text-[var(--text-muted)]'" @click="accountMode='signin'">Sign in</button><button v-if="!registrationClosed" class="flex-1 rounded px-3 py-2" :class="accountMode === 'create' ? 'bg-[var(--background-primary)] font-semibold' : 'text-[var(--text-muted)]'" @click="accountMode='create'">Create account</button></div>
            <p v-if="registrationClosed && accountMode === 'signin'" class="text-xs text-[var(--text-muted)]">This server has closed registration. Sign in with an existing account.</p>
            <label class="block text-xs font-medium">Email<input v-model="email" type="email" class="mt-1.5 w-full rounded-md border border-[var(--background-modifier-border)] bg-[var(--background-secondary)] px-3 py-2 text-sm" /></label>
            <label class="block text-xs font-medium">Password<input v-model="password" type="password" class="mt-1.5 w-full rounded-md border border-[var(--background-modifier-border)] bg-[var(--background-secondary)] px-3 py-2 text-sm" /></label>
            <label v-if="accountMode === 'create' && registrationNeedsInvite" class="block text-xs font-medium">Invite code<input v-model="invite" class="mt-1.5 w-full rounded-md border border-[var(--background-modifier-border)] bg-[var(--background-secondary)] px-3 py-2 text-sm" /></label>
            <button class="w-full rounded-md bg-[var(--interactive-accent)] px-3 py-2 text-sm font-medium text-white disabled:opacity-50" :disabled="busy || !email || !password" @click="authenticate">{{ busy ? 'Connecting…' : accountMode === 'create' ? 'Create account' : 'Sign in' }}</button>
          </div>

          <div v-else-if="sync.setupStep === 'device'" class="space-y-4"><div><h3 class="text-base font-semibold">Name this device</h3><p class="mt-1 text-xs text-[var(--text-muted)]">This helps you recognize it when another device is syncing.</p></div><input v-model="device" class="w-full rounded-md border border-[var(--background-modifier-border)] bg-[var(--background-secondary)] px-3 py-2 text-sm" /><button class="w-full rounded-md bg-[var(--interactive-accent)] px-3 py-2 text-sm font-medium text-white" @click="sync.setupStep='vault'; sync.config.device_name=device">Continue</button></div>

          <div v-else-if="sync.setupStep === 'vault'" class="space-y-4">
            <div>
              <h3 class="text-base font-semibold">{{ sync.setupMode === 'import' ? 'Select a cloud vault' : 'Choose a vault' }}</h3>
              <p class="mt-1 text-xs leading-5 text-[var(--text-muted)]">{{ sync.setupMode === 'import' ? 'Choose the remote vault you want to download to this device.' : 'Sync your currently open local vault, or import an existing vault from the cloud into a new local vault.' }}</p>
            </div>
            <div v-if="sync.setupMode !== 'import' && sync.remoteVaults.length > 0" class="flex gap-2 rounded-lg bg-[var(--background-secondary)] p-1 text-xs">
              <button class="flex-1 rounded px-3 py-2" :class="vaultMode === 'local' ? 'bg-[var(--background-primary)] font-semibold' : 'text-[var(--text-muted)]'" @click="vaultMode = 'local'">Sync local vault</button>
              <button class="flex-1 rounded px-3 py-2" :class="vaultMode === 'import' ? 'bg-[var(--background-primary)] font-semibold' : 'text-[var(--text-muted)]'" @click="vaultMode = 'import'; if (!importVaultId && sync.remoteVaults.length) importVaultId = sync.remoteVaults[0].id">Import from cloud</button>
            </div>
            <template v-if="isImportFlow">
              <div v-if="sync.remoteVaults.length === 0" class="rounded-lg border border-[var(--background-modifier-border)] bg-[var(--background-secondary)] p-3 text-xs text-[var(--text-muted)]">
                No cloud vaults found on this account.
              </div>
              <template v-else>
                <label class="block text-xs font-medium">Cloud vault to import
                  <select :value="importVaultId || sync.remoteVaults[0]?.id" @change="importVaultId = ($event.target as HTMLSelectElement).value" class="mt-1.5 w-full rounded-md border border-[var(--background-modifier-border)] bg-[var(--background-secondary)] px-3 py-2 text-sm">
                    <option v-for="v in sync.remoteVaults" :key="v.id" :value="v.id">{{ v.name }}</option>
                  </select>
                </label>
                <p class="text-xs text-[var(--text-muted)]">Creates a new local vault and downloads your encrypted notes from the selected cloud vault.</p>
              </template>
            </template>
            <template v-else>
              <select v-model="sync.config.vault_id" class="w-full rounded-md border border-[var(--background-modifier-border)] bg-[var(--background-secondary)] px-3 py-2 text-sm"><option value="">Use my current local vault</option><option v-for="v in sync.remoteVaults" :key="v.id" :value="v.id">{{ v.name }}</option></select>
              <p v-if="sync.config.vault_id" class="text-xs text-[var(--text-muted)]">Selecting an existing remote vault will reconcile it with your local files.</p>
            </template>
            <button class="w-full rounded-md bg-[var(--interactive-accent)] px-3 py-2 text-sm font-medium text-white disabled:opacity-50" :disabled="busy || (isImportFlow && sync.remoteVaults.length === 0)" @click="chooseVault">Continue</button>
          </div>

          <div v-else-if="sync.setupStep === 'encryption'" class="space-y-4"><div><h3 class="flex items-center gap-2 text-base font-semibold"><Lock class="h-4 w-4 text-emerald-400" />{{ isImportFlow ? 'Unlock and download this vault' : 'Protect and upload this vault' }}</h3><p class="mt-1 text-xs leading-5 text-[var(--text-muted)]">{{ isImportFlow ? 'Enter your vault passphrase to decrypt and download your notes from the cloud.' : 'End-to-end encryption is on by default. After you continue, Noty will upload the currently open vault to the selected remote vault.' }}</p></div><div class="flex gap-3 rounded-lg border border-amber-400/30 bg-amber-400/10 p-3 text-xs leading-5 text-amber-100"><ShieldAlert class="mt-0.5 h-4 w-4 shrink-0 text-amber-300" /><span>If you lose this passphrase, your encrypted notes cannot be recovered. Store it somewhere safe.</span></div><input v-model="passphrase" type="password" placeholder="Vault passphrase" class="w-full rounded-md border border-[var(--background-modifier-border)] bg-[var(--background-secondary)] px-3 py-2 text-sm" /><button class="w-full rounded-md bg-[var(--interactive-accent)] px-3 py-2 text-sm font-medium text-white" :disabled="busy" @click="finish">{{ busy ? (isImportFlow ? 'Downloading vault…' : 'Uploading vault…') : (isImportFlow ? 'Unlock and download' : 'Protect and upload') }}</button></div>

          <div v-else class="space-y-4 py-4 text-center"><div class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-emerald-400/10 text-emerald-300">✓</div><h3 class="text-base font-semibold">{{ isImportFlow ? 'Vault imported' : 'Sync is ready' }}</h3><p class="text-xs leading-5 text-[var(--text-muted)]">{{ isImportFlow ? 'Your cloud vault has been downloaded and opened.' : 'Your local files are unchanged. Use “Sync now” when you want to upload and reconcile changes.' }}</p><button class="w-full rounded-md bg-[var(--interactive-accent)] px-3 py-2 text-sm font-medium text-white" @click="sync.cancelSetup()">Done</button></div>
        </div>
      </section>
    </div>
  </Teleport>
</template>
