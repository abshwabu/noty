<x-filament-panels::page>
    @php($status = $this->status())
    <x-filament::section heading="Server health">
        <div class="grid gap-3 md:grid-cols-3 text-sm">
            @foreach ($status as $key => $value)<div class="rounded-lg border border-gray-200 p-3 dark:border-white/10"><div class="text-xs text-gray-500">{{ str_replace('_',' ',ucfirst($key)) }}</div><div class="mt-1 font-semibold">{{ is_bool($value) ? ($value ? 'OK' : 'Missing') : ($value ?? 'Unknown') }}</div></div>@endforeach
        </div>
    </x-filament::section>
    <div class="flex gap-3"><x-filament::button wire:click="purge">Run purge now</x-filament::button><x-filament::button color="gray" wire:click="backup">Run backup now</x-filament::button></div>
    <x-filament::section heading="Recent SQLite backups">
        <div class="divide-y divide-gray-200 dark:divide-white/10">@forelse($this->backups() as $backup)<div class="flex items-center justify-between py-3 text-sm"><span>{{ $backup['name'] }} · {{ number_format($backup['size']/1048576,2) }} MB</span><x-filament::button size="sm" color="gray" wire:click="download('{{ $backup['name'] }}')">Download</x-filament::button></div>@empty<div class="text-sm text-gray-500">No backups found.</div>@endforelse</div>
    </x-filament::section>
</x-filament-panels::page>
