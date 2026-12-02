<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;

class Release extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return ['is_published' => 'boolean', 'published_at' => 'datetime', 'size_bytes' => 'integer', 'download_count' => 'integer'];
    }

    protected static function booted(): void
    {
        static::saving(function (self $release): void {
            if ($release->file_source === 'upload' && $release->file_path && Storage::disk('local')->exists($release->file_path)) {
                $path = Storage::disk('local')->path($release->file_path);
                $release->size_bytes = filesize($path) ?: 0;
                $release->sha256 = hash_file('sha256', $path) ?: $release->sha256;
            }
            if ($release->is_published && !$release->published_at) $release->published_at = now();
        });
        static::saved(fn () => Cache::forget('public.landing.content'));
    }

    public function downloadEvents() { return $this->hasMany(DownloadEvent::class); }
}
