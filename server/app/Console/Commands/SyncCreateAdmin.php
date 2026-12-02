<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Support\Totp;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;

class SyncCreateAdmin extends Command
{
    protected $signature = 'sync:create-admin {email}';
    protected $description = 'Create a super administrator with TOTP credentials';

    public function handle(): int
    {
        $email = strtolower(trim($this->argument('email')));
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) { $this->error('Enter a valid email address.'); return self::FAILURE; }
        if (User::where('email', $email)->exists()) { $this->error('That email already exists. Use sync:make-admin instead.'); return self::FAILURE; }
        $password = $this->secret('Admin password (minimum 10 characters)');
        if (!$password || strlen($password) < 10) { $this->error('Password must be at least 10 characters.'); return self::FAILURE; }
        $secret = Totp::secret();
        $codes = collect(range(1, 8))->map(fn () => strtoupper(substr(bin2hex(random_bytes(6)), 0, 10)))->all();
        User::create(['id' => (string) \Illuminate\Support\Str::ulid(), 'email' => $email, 'name' => $email, 'password' => Hash::make($password), 'quota_bytes' => config('sync.default_quota_bytes'), 'is_super_admin' => true, 'admin_totp_secret' => $secret, 'admin_recovery_codes' => $codes]);
        $this->info('Super admin created. Save these values in a password manager.');
        $this->line('TOTP secret: '.$secret);
        $this->line('otpauth://totp/Noty:'.rawurlencode($email).'?secret='.$secret.'&issuer=Noty');
        $this->line('Recovery codes: '.implode(', ', $codes));
        return self::SUCCESS;
    }
}
