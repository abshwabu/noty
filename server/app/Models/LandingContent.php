<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class LandingContent extends Model
{
    protected $guarded = [];
    public $incrementing = false;
    protected $keyType = 'int';
    protected function casts(): array { return ['feature_cards' => 'array', 'screenshots' => 'array', 'faq_items' => 'array', 'footer_links' => 'array']; }
    public static function current(): self
    {
        return Cache::remember('public.landing.content', 300, function () {
            try { return static::query()->find(1) ?: new static(['id' => 1]); }
            catch (\Throwable) { return new static(['id' => 1, 'app_name' => 'Noty', 'tagline' => 'Private notes that work everywhere.', 'hero_text' => 'A calm, local-first workspace for notes, ideas, and files. Sync only when you choose.', 'feature_cards' => [], 'faq_items' => [], 'screenshots' => [], 'footer_links' => []]); }
        });
    }
    protected static function booted(): void { static::saved(fn () => Cache::forget('public.landing.content')); }
}
