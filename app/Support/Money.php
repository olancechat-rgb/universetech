<?php

namespace App\Support;

use App\Models\Setting;

/**
 * Store currency formatting driven by Settings → Currency (group "currency").
 *
 * Settings keys: currency_code, currency_symbol, currency_position (before|after),
 * currency_decimals, currency_thousand_sep, currency_grouping (south_asian|international).
 *
 * Readings are memoised per process; Setting::booted() flushes them on save/delete.
 */
class Money
{
    /** @var array{code:string,symbol:string,position:string,decimals:int,sep:string,grouping:string}|null */
    private static ?array $settings = null;

    public static function flush(): void
    {
        static::$settings = null;
    }

    /** @return array{code:string,symbol:string,position:string,decimals:int,sep:string,grouping:string} */
    public static function settings(): array
    {
        if (static::$settings === null) {
            $all = Setting::allCached();
            $symbol = (string) ($all['currency_symbol'] ?? '৳');
            static::$settings = [
                'code' => (string) ($all['currency_code'] ?? 'BDT'),
                'symbol' => $symbol === '' ? '৳' : $symbol,
                'position' => ($all['currency_position'] ?? 'before') === 'after' ? 'after' : 'before',
                'decimals' => max(0, min(4, (int) ($all['currency_decimals'] ?? 0))),
                'sep' => (string) ($all['currency_thousand_sep'] ?? ','),
                'grouping' => ($all['currency_grouping'] ?? 'south_asian') === 'international' ? 'international' : 'south_asian',
            ];
        }

        return static::$settings;
    }

    public static function symbol(): string
    {
        return static::settings()['symbol'];
    }

    public static function code(): string
    {
        return static::settings()['code'];
    }

    /**
     * Format an amount with the configured symbol, position, decimals, grouping and separator.
     * e.g. ৳1,21,000 (before / south_asian) or 1,21,000 ৳ (after).
     */
    public static function format(float|int|string|null $amount, bool $symbol = true): string
    {
        $s = static::settings();
        $value = (float) ($amount ?? 0);
        $negative = $value < 0;

        $number = number_format(abs($value), $s['decimals'], '.', '');
        [$int, $frac] = array_pad(explode('.', $number, 2), 2, null);

        $sep = $s['sep'];
        if ($sep !== '') {
            if ($s['grouping'] === 'south_asian') {
                // last 3 digits, then groups of 2 (lakh / crore): 1,21,000
                if (strlen($int) > 3) {
                    $tail = substr($int, -3);
                    $head = substr($int, 0, -3);
                    $head = (string) preg_replace_callback('/\B(?=(\d{2})+(?!\d))/', static fn () => $sep, $head);
                    $int = $head.$sep.$tail;
                }
            } else {
                $int = (string) preg_replace_callback('/\B(?=(\d{3})+(?!\d))/', static fn () => $sep, $int);
            }
        }

        $num = $int.($frac !== null ? '.'.$frac : '');
        $sign = $negative ? '-' : '';

        if (! $symbol) {
            return $sign.$num;
        }

        return $s['position'] === 'after'
            ? $sign.$num.' '.$s['symbol']
            : $sign.$s['symbol'].$num;
    }

    /** Config handed to public/js/money.js so client-side totals match the server. */
    public static function jsConfig(): array
    {
        $s = static::settings();

        return [
            'symbol' => $s['symbol'],
            'position' => $s['position'],
            'decimals' => $s['decimals'],
            'sep' => $s['sep'],
            'grouping' => $s['grouping'],
        ];
    }
}
