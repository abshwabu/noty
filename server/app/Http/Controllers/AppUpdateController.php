<?php

namespace App\Http\Controllers;

use App\Models\Release;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class AppUpdateController extends Controller
{
    public function latest(Request $request)
    {
        $data = $request->validate(['platform' => 'required|string|in:' . implode(',', PublicController::PLATFORMS), 'current' => 'nullable|string|max:64', 'channel' => 'nullable|in:stable,beta']);
        $channel = $data['channel'] ?? 'stable'; $key = 'app.latest.' . md5(json_encode($data));
        return response()->json(Cache::remember($key, 60, function () use ($data, $channel) {
            $release = Release::query()->where('platform', $data['platform'])->where('channel', $channel)->where('is_published', true)->get()->sortByDesc(fn (Release $r) => $r->version)->first();
            if (!$release) return ['latest_version' => null, 'update_available' => false, 'mandatory' => false, 'changelog' => null, 'download_url' => null, 'sha256' => null, 'size' => null];
            $current = $data['current'] ?? null;
            return ['latest_version' => $release->version, 'update_available' => !$current || version_compare($release->version, $current, '>'), 'mandatory' => (bool) ($current && $release->min_supported_version && version_compare($current, $release->min_supported_version, '<')), 'changelog' => $release->changelog, 'download_url' => url('/download/' . $release->platform . '/' . rawurlencode($release->version) . '?channel=' . $channel), 'sha256' => $release->sha256, 'size' => $release->size_bytes];
        }))->header('Cache-Control', 'public, max-age=60');
    }
}
