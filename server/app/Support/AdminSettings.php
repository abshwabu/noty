<?php

namespace App\Support;

use App\Models\Setting;

final class AdminSettings
{
    public static function get(string $key, mixed $fallback = null): mixed
    {
        try {
            $value = Setting::query()->whereKey($key)->value('value');
        } catch (\Throwable) {
            $value = null;
        }
        if ($value === null) return $fallback;
        return match (true) {
            is_bool($fallback) => filter_var($value, FILTER_VALIDATE_BOOLEAN),
            is_int($fallback) => (int) $value,
            default => $value,
        };
    }

    public static function put(string $key, mixed $value): void
    {
        Setting::query()->updateOrCreate(['key' => $key], ['value' => is_bool($value) ? ($value ? '1' : '0') : (string) $value]);
    }
}
