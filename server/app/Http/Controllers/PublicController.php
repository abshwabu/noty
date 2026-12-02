<?php

namespace App\Http\Controllers;

use App\Models\DownloadEvent;
use App\Models\LandingContent;
use App\Models\Release;
use App\Support\AdminSettings;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Collection;

class PublicController extends Controller
{
    public const PLATFORMS = ['android_apk', 'linux_appimage', 'linux_deb', 'linux_arch_pkgbuild', 'other'];

    public function landing(Request $request)
    {
        if (!AdminSettings::get('public_landing_enabled', true)) return redirect('/admin');
        $content = LandingContent::current();
        $releases = Schema::hasTable('releases') ? $this->published('stable')->get()->groupBy('platform') : new Collection;
        $detected = $this->detectPlatform($request->userAgent() ?: '');
        $primary = $detected ? $releases->get($detected)?->sortByDesc(fn (Release $r) => $r->version)->first() : null;
        return view('public.landing', compact('content', 'releases', 'detected', 'primary'));
    }

    public function downloads(Request $request)
    {
        $channel = $request->boolean('beta') ? 'beta' : 'stable';
        $releases = $this->published($channel)->get()->groupBy('platform');
        return view('public.downloads', compact('releases', 'channel'));
    }

    public function download(Request $request, string $platform, ?string $version = null)
    {
        abort_unless(in_array($platform, self::PLATFORMS, true), 404);
        $channel = $request->query('channel', 'stable') === 'beta' ? 'beta' : 'stable';
        $query = $this->published($channel)->where('platform', $platform);
        $release = $version ? $query->where('version', $version)->first() : $query->get()->sortByDesc(fn (Release $r) => $r->version)->first();
        abort_unless($release, 404);
        DownloadEvent::create(['release_id' => $release->id, 'ip_hash' => hash_hmac('sha256', $request->ip() ?: 'unknown', config('app.key')), 'user_agent_family' => $this->userAgentFamily($request->userAgent() ?: '')]);
        $release->increment('download_count');
        if ($release->file_source === 'external_url') return redirect()->away($release->external_url);
        $disk = Storage::disk('local');
        abort_unless($release->file_path && $disk->exists($release->file_path), 404);
        abort_unless(!str_contains($release->file_path, '..') && !str_contains($release->file_path, "\0"), 404);
        return $this->rangeResponse($request, $disk->path($release->file_path), $release);
    }

    public function legal(string $page)
    {
        abort_unless(in_array($page, ['privacy', 'terms'], true), 404);
        $content = LandingContent::current();
        return view('public.legal', ['page' => $page, 'title' => ucfirst($page), 'markdown' => $content->{$page . '_markdown'} ?: 'This page has not been configured yet.']);
    }
    public function changelog() { return view('public.changelog', ['releases' => $this->published()->get()->sortByDesc(fn (Release $r) => $r->version)]); }
    public function sitemap() { return response()->view('public.sitemap', [], 200, ['Content-Type' => 'application/xml']); }
    public function robots() { return response("User-agent: *\nAllow: /\nSitemap: " . url('/sitemap.xml') . "\n", 200, ['Content-Type' => 'text/plain']); }

    public function detectPlatform(string $ua): ?string
    {
        if (stripos($ua, 'android') !== false) return 'android_apk';
        if (stripos($ua, 'linux') !== false) return 'linux_appimage';
        return null;
    }
    private function published(?string $channel = null) { return Release::query()->where('is_published', true)->when($channel, fn ($q) => $q->where('channel', $channel)); }
    private function userAgentFamily(string $ua): string { foreach (['Android' => 'Android', 'Firefox' => 'Firefox', 'Edg' => 'Edge', 'Chrome' => 'Chrome', 'Safari' => 'Safari'] as $needle => $family) if (stripos($ua, $needle) !== false) return $family; return 'Other'; }
    private function rangeResponse(Request $request, string $path, Release $release)
    {
        $size = filesize($path); $start = 0; $end = $size - 1; $status = 200;
        if (preg_match('/bytes=(\d*)-(\d*)/', (string) $request->header('Range'), $matches)) { $start = $matches[1] !== '' ? (int) $matches[1] : max(0, $size - (int) $matches[2]); $end = $matches[2] !== '' ? (int) $matches[2] : $end; if ($start <= $end && $start < $size) { $end = min($end, $size - 1); $status = 206; } }
        $length = max(0, $end - $start + 1); $filename = 'noty-' . preg_replace('/[^A-Za-z0-9._-]/', '-', $release->version) . '-' . $release->platform;
        $headers = ['Content-Type' => $this->contentType($release->platform), 'Content-Length' => $length, 'Content-Disposition' => 'attachment; filename="' . $filename . '"', 'Accept-Ranges' => 'bytes'];
        if ($status === 206) $headers['Content-Range'] = "bytes {$start}-{$end}/{$size}";
        return response()->stream(function () use ($path, $start, $length) { $handle = fopen($path, 'rb'); fseek($handle, $start); $remaining = $length; while ($remaining > 0 && !feof($handle)) { $chunk = fread($handle, min(1024 * 1024, $remaining)); echo $chunk; $remaining -= strlen($chunk); flush(); } fclose($handle); }, $status, $headers);
    }
    private function contentType(string $platform): string { return $platform === 'android_apk' ? 'application/vnd.android.package-archive' : ($platform === 'linux_deb' ? 'application/vnd.debian.binary-package' : 'application/octet-stream'); }
}
