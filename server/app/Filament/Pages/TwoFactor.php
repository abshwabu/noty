<?php

namespace App\Filament\Pages;

use App\Support\Totp;
use Filament\Pages\Page;

class TwoFactor extends Page
{
    protected static string $view = 'filament.pages.two-factor';
    protected static string $layout = 'filament-panels::components.layout.simple';
    protected static bool $shouldRegisterNavigation = false;
    protected static ?string $slug = '2fa';
    public string $code = '';
    public ?string $error = null;

    public function hasLogo(): bool
    {
        return true;
    }

    public function mount(): void
    {
        abort_unless(auth()->user()?->is_super_admin, 403);
    }

    public function verify(): void
    {
        $user = auth()->user();
        $valid = $user?->admin_totp_secret && Totp::verify($user->admin_totp_secret, $this->code);
        if (!$valid && $user) {
            $codes = $user->admin_recovery_codes ?? [];
            $index = array_search(strtoupper(trim($this->code)), array_map('strtoupper', $codes), true);
            if ($index !== false) {
                unset($codes[$index]);
                $user->admin_recovery_codes = array_values($codes);
                $user->save();
                $valid = true;
            }
        }
        if (!$valid) { $this->error = 'That code was not accepted. Check your authenticator or use a recovery code.'; return; }
        session(['admin_2fa_verified' => true, 'admin_2fa_verified_at' => now()]);
        redirect('/admin');
    }
}
