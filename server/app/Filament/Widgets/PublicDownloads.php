<?php

namespace App\Filament\Widgets;

use App\Models\DownloadEvent;
use App\Models\Release;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Facades\Schema;

class PublicDownloads extends StatsOverviewWidget
{
    protected function getStats(): array
    {
        if (!Schema::hasTable('releases')) return [Stat::make('Public releases', 'Not migrated')];
        $platforms = ['android_apk', 'linux_appimage', 'linux_deb', 'linux_arch_pkgbuild'];
        $stats = [];
        foreach ($platforms as $platform) {
            $release = Release::where('platform', $platform)->where('channel', 'stable')->where('is_published', true)->get()->sortByDesc(fn ($r) => $r->version)->first();
            $downloads = Schema::hasTable('download_events') ? DownloadEvent::whereHas('release', fn ($q) => $q->where('platform', $platform))->where('created_at', '>=', now()->subDays(7))->count() : 0;
            $stats[] = Stat::make(str_replace('_', ' ', ucfirst($platform)), $release ? 'v'.$release->version : 'No release')->description($downloads.' downloads in 7 days')->color($release ? 'success' : 'warning');
        }
        return $stats;
    }
}
