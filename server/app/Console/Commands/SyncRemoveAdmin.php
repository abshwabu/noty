<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;

class SyncRemoveAdmin extends Command
{
    protected $signature = 'sync:remove-admin {email}';
    public function handle(): int
    {
        $user = User::where('email', strtolower($this->argument('email')))->first();
        if (!$user) { $this->error('User not found.'); return self::FAILURE; }
        if ($user->is_super_admin && User::where('is_super_admin', true)->count() <= 1) { $this->error('Cannot remove the last super admin.'); return self::FAILURE; }
        $user->update(['is_super_admin' => false]);
        $this->info('Super admin access removed.');
        return self::SUCCESS;
    }
}
