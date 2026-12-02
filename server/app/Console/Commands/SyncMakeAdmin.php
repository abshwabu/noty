<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Support\Totp;
use Illuminate\Console\Command;

class SyncMakeAdmin extends Command
{
    protected $signature = 'sync:make-admin {email}';
    public function handle(): int
    {
        $user = User::where('email', strtolower($this->argument('email')))->first();
        if (!$user) { $this->error('User not found.'); return self::FAILURE; }
        $attributes = ['is_super_admin' => true];
        if (!$user->admin_totp_secret) {
            $attributes['admin_totp_secret'] = Totp::secret();
            $attributes['admin_recovery_codes'] = collect(range(1, 8))->map(fn () => strtoupper(substr(bin2hex(random_bytes(6)), 0, 10)))->all();
        }
        $user->update($attributes);
        $this->info('Super admin access granted.');
        if (isset($attributes['admin_totp_secret'])) { $this->line('TOTP secret: '.$attributes['admin_totp_secret']); $this->line('Recovery codes: '.implode(', ', $attributes['admin_recovery_codes'])); }
        return self::SUCCESS;
    }
}
