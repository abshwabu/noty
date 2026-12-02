<?php
namespace App\Providers;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\ServiceProvider;
class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        if (config('database.default') !== 'sqlite') return;
        DB::statement('PRAGMA foreign_keys = ON');
        DB::statement('PRAGMA busy_timeout = 5000');
        try {
            DB::statement('PRAGMA journal_mode = WAL');
        } catch (\Throwable $exception) {
            // SQLite can briefly reject the mode switch while a migration command
            // is opening a fresh database. The next connection retries it.
            report($exception);
        }
    }
}
