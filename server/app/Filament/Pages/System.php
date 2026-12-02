<?php
namespace App\Filament\Pages;
use App\Support\AdminSettings;
use Filament\Pages\Page;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class System extends Page
{
    protected static string $view = 'filament.pages.system'; protected static ?string $navigationIcon = 'heroicon-o-server-stack'; protected static ?string $slug = 'system';
    public function purge(): void { Artisan::call('sync:purge'); AdminSettings::put('scheduler_heartbeat',now()->toIso8601String()); }
    public function backup(): void { Artisan::call('sync:backup'); AdminSettings::put('scheduler_heartbeat',now()->toIso8601String()); }
    public function backups(): array { return collect(Storage::disk('local')->files('backups'))->filter(fn($path)=>str_ends_with($path,'.sqlite'))->sortDesc()->take(7)->map(fn($path)=>['name'=>basename($path),'size'=>Storage::disk('local')->size($path),'path'=>$path])->values()->all(); }
    public function download(string $name) { abort_unless(basename($name)===$name && str_ends_with($name,'.sqlite'),404); return Storage::disk('local')->download('backups/'.$name); }
    public function status(): array { return ['php'=>PHP_VERSION,'sodium'=>extension_loaded('sodium'),'pdo_sqlite'=>extension_loaded('pdo_sqlite'),'mbstring'=>extension_loaded('mbstring'),'fileinfo'=>extension_loaded('fileinfo'),'intl'=>extension_loaded('intl'),'storage_writable'=>is_writable(storage_path()),'database_writable'=>is_writable(database_path()),'db_size'=>is_file(config('database.connections.'.config('database.default').'.database')) ? filesize(config('database.connections.'.config('database.default').'.database')) : null,'wal'=>config('database.default')==='sqlite' ? DB::selectOne('PRAGMA journal_mode')->journal_mode : 'n/a','cron_heartbeat'=>AdminSettings::get('scheduler_heartbeat')]; }
}
