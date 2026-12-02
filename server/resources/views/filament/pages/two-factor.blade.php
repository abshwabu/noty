<x-filament-panels::page.simple>
    <div class="space-y-6">
        <div>
            <h1 class="text-2xl font-bold tracking-tight">Administrator verification</h1>
            <p class="mt-2 text-sm text-gray-600 dark:text-gray-400">Enter the six-digit code from your authenticator app, or a one-time recovery code.</p>
        </div>
        @if ($error)
            <div class="rounded-lg bg-danger-50 p-4 text-sm text-danger-700 dark:bg-danger-400/10 dark:text-danger-400">{{ $error }}</div>
        @endif
        <form wire:submit="verify" class="space-y-4">
            <x-filament::input.wrapper>
                <x-filament::input wire:model="code" inputmode="numeric" autocomplete="one-time-code" placeholder="123456 or recovery code" autofocus />
            </x-filament::input.wrapper>
            <x-filament::button type="submit" class="w-full">Verify and continue</x-filament::button>
        </form>
    </div>
</x-filament-panels::page.simple>
