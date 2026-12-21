<?php

namespace App\Support;

use App\Models\Setting;
use Carbon\Carbon;
use Carbon\CarbonInterface;

/**
 * Timezone-aware display clock. The database keeps every timestamp in UTC —
 * config/app.php timezone stays "UTC" — and only the presentation layer converts
 * to the store timezone chosen in Settings → Timezone (setting "app_timezone").
 *
 * Rules of thumb:
 *  - Displaying a stored timestamp:  Clock::display($model->created_at, 'd M Y')
 *  - "Today" / "now" boundaries for queries:  Clock::today()->utc()  (UTC instant)
 *  - Wall-clock values typed in the admin UI: parse with Clock::fromLocal() before storing.
 */
class Clock
{
    public const DEFAULT_TZ = 'Asia/Dhaka';

    private static ?string $tz = null;

    public static function flush(): void
    {
        static::$tz = null;
    }

    /** Configured display timezone (validated IANA identifier, falls back to Asia/Dhaka). */
    public static function tz(): string
    {
        if (static::$tz === null) {
            $candidate = Setting::get('app_timezone', self::DEFAULT_TZ);
            if (! is_string($candidate) || $candidate === '' || ! in_array($candidate, timezone_identifiers_list(), true)) {
                $candidate = self::DEFAULT_TZ;
            }
            static::$tz = $candidate;
        }

        return static::$tz;
    }

    /** Current time in the display timezone. */
    public static function now(): Carbon
    {
        return Carbon::now(static::tz());
    }

    /** Start of the current day in the display timezone. */
    public static function today(): Carbon
    {
        return static::now()->startOfDay();
    }

    /**
     * Format a stored UTC timestamp (Carbon or raw DB string) in the display timezone.
     */
    public static function display(CarbonInterface|string|null $value, string $format = 'd M Y, h:i A'): string
    {
        if ($value === null || $value === '') {
            return '';
        }
        if (! $value instanceof CarbonInterface) {
            $value = Carbon::parse((string) $value, 'UTC');
        }

        return $value->copy()->setTimezone(static::tz())->format($format);
    }

    /**
     * Parse a wall-clock value entered in the admin UI (display timezone) into a UTC Carbon for storage.
     */
    public static function fromLocal(CarbonInterface|string|null $value): ?Carbon
    {
        if ($value === null || $value === '') {
            return null;
        }
        if ($value instanceof CarbonInterface) {
            return $value->copy()->setTimezone(static::tz())->utc();
        }

        try {
            return Carbon::parse((string) $value, static::tz())->utc();
        } catch (\Throwable) {
            return null;
        }
    }

    /** Parse a date (Y-m-d or any strtotime-friendly string) as local time; null when invalid/empty. */
    public static function parseLocalDate(?string $value): ?Carbon
    {
        if ($value === null || trim($value) === '') {
            return null;
        }

        try {
            return Carbon::parse($value, static::tz());
        } catch (\Throwable) {
            return null;
        }
    }

    /** UTC instant of the start of a local calendar day (for query bounds). */
    public static function startOfLocalDay(?string $date): ?Carbon
    {
        return static::parseLocalDate($date)?->startOfDay()->utc();
    }

    /** UTC instant of the end of a local calendar day (for query bounds). */
    public static function endOfLocalDay(?string $date): ?Carbon
    {
        return static::parseLocalDate($date)?->endOfDay()->utc();
    }
}
