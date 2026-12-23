<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class Setting extends Model
{
    protected $fillable = ['key', 'value', 'group'];

    public static function get(string $key, ?string $default = null): ?string
    {
        $settings = static::allCached();

        return $settings[$key] ?? $default;
    }

    /** @return array<string, string> */
    public static function allCached(): array
    {
        return Cache::remember('settings.all', 300, function () {
            return static::query()->pluck('value', 'key')->all();
        });
    }

    public static function set(string $key, ?string $value, string $group = 'general'): void
    {
        static::query()->updateOrCreate(['key' => $key], ['value' => $value, 'group' => $group]);
        Cache::forget('settings.all');
    }

    protected static function booted(): void
    {
        static::saved(function () {
            Cache::forget('settings.all');
            \App\Support\Money::flush();
            \App\Support\Clock::flush();
            \App\Support\SiteAppearance::flush();
        });
        static::deleted(function () {
            Cache::forget('settings.all');
            \App\Support\Money::flush();
            \App\Support\Clock::flush();
            \App\Support\SiteAppearance::flush();
        });
    }
}
