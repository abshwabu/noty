<?php
namespace App\Filament\Pages;
use App\Support\AdminAudit;
use App\Support\AdminSettings;
use Filament\Pages\Page;

class Settings extends Page
{
    protected static string $view = 'filament.pages.settings';
    protected static ?string $navigationIcon = 'heroicon-o-adjustments-horizontal';
    protected static ?string $navigationLabel = 'Settings';
    protected static ?string $slug = 'settings';
    public string $registration_mode = 'open'; public int $default_quota_mb = 500; public int $blob_ttl_days = 14; public int $inactive_device_days = 30; public int $sync_history_days = 180; public bool $maintenance_mode = false; public bool $public_landing_enabled = true;
    public function mount(): void { $this->registration_mode=AdminSettings::get('registration_mode',config('sync.registration'));$this->default_quota_mb=(int)AdminSettings::get('default_quota_mb',500);$this->blob_ttl_days=(int)AdminSettings::get('blob_ttl_days',14);$this->inactive_device_days=(int)AdminSettings::get('inactive_device_days',30);$this->sync_history_days=(int)AdminSettings::get('sync_history_days',180);$this->maintenance_mode=(bool)AdminSettings::get('maintenance_mode',false);$this->public_landing_enabled=(bool)AdminSettings::get('public_landing_enabled',true); }
    public function save(): void { foreach(['registration_mode','default_quota_mb','blob_ttl_days','inactive_device_days','sync_history_days','maintenance_mode','public_landing_enabled'] as $key) AdminSettings::put($key,$this->{$key}); AdminAudit::record(request(),'settings.updated','settings','global',['registration_mode'=>$this->registration_mode,'maintenance_mode'=>$this->maintenance_mode]); $this->dispatch('settings-saved'); }
}
