<x-filament-panels::page>
    <form wire:submit="save" class="space-y-6">
        <x-filament::section heading="Relay settings" description="Database-backed overrides take effect immediately; environment values remain the fallback.">
            <div class="grid gap-6 md:grid-cols-2">
                <x-filament::input.wrapper label="Registration mode"><x-filament::input.select wire:model="registration_mode"><option value="open">Open</option><option value="invite">Invite only</option><option value="closed">Closed</option></x-filament::input.select></x-filament::input.wrapper>
                <x-filament::input.wrapper label="Default quota (MB)"><x-filament::input wire:model="default_quota_mb" type="number" min="1" /></x-filament::input.wrapper>
                <x-filament::input.wrapper label="Blob TTL (days)"><x-filament::input wire:model="blob_ttl_days" type="number" min="1" /></x-filament::input.wrapper>
                <x-filament::input.wrapper label="Inactive device window (days)"><x-filament::input wire:model="inactive_device_days" type="number" min="1" /></x-filament::input.wrapper>
                <x-filament::input.wrapper label="Sync history retention (days)"><x-filament::input wire:model="sync_history_days" type="number" min="1" /></x-filament::input.wrapper>
            </div>
            <div class="mt-6 space-y-4"><x-filament::input.checkbox wire:model="maintenance_mode" label="Maintenance mode: pause the sync API with a friendly 503 response" /><x-filament::input.checkbox wire:model="public_landing_enabled" label="Show public landing page" /></div>
        </x-filament::section>
        <x-filament::button type="submit">Save settings</x-filament::button>
    </form>
</x-filament-panels::page>
