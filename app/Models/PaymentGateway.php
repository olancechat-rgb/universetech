<?php

namespace App\Models;

use App\Services\Payments\Contracts\GatewayDriver;
use App\Services\Payments\Drivers\BkashPgwDriver;
use App\Services\Payments\Drivers\NagadPgwDriver;
use App\Services\Payments\Drivers\PaypalDriver;
use App\Services\Payments\Drivers\SslcommerzDriver;
use App\Services\Payments\Drivers\StripeDriver;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

/**
 * Payment gateway dictionary (Phase 11B).
 *
 * type = cod      → cash on delivery (no credentials)
 * type = manual   → customer sends money first (bKash/Nagad Personal, Bank) and submits sender number + TrxID + screenshot
 * type = gateway  → hosted checkout driven by App\Services\Payments\Drivers\*
 *
 * credentials are stored encrypted (encrypted:array cast) and never echoed back to the admin form.
 */
class PaymentGateway extends Model
{
    public const TYPE_COD = 'cod';
    public const TYPE_MANUAL = 'manual';
    public const TYPE_GATEWAY = 'gateway';

    public const TYPE_LABELS = [
        self::TYPE_COD => 'Cash on Delivery',
        self::TYPE_MANUAL => 'Manual',
        self::TYPE_GATEWAY => 'Online gateway',
    ];

    /** code → driver class for the hosted checkout gateways. */
    public const DRIVERS = [
        'sslcommerz' => SslcommerzDriver::class,
        'bkash_pgw' => BkashPgwDriver::class,
        'nagad_pgw' => NagadPgwDriver::class,
        'stripe' => StripeDriver::class,
        'paypal' => PaypalDriver::class,
    ];

    /** code → [short tag, css class, icon key] used on the checkout & pay pages. */
    public const TAGS = [
        'cod' => ['COD', 'tag-cod', 'cash'],
        'bkash_manual' => ['bKash', 'tag-bkash', 'bkash'],
        'bkash_pgw' => ['bKash', 'tag-bkash', 'bkash'],
        'nagad_manual' => ['Nagad', 'tag-nagad', 'nagad'],
        'nagad_pgw' => ['Nagad', 'tag-nagad', 'nagad'],
        'bank_transfer' => ['Bank', 'tag-bank', 'bank'],
        'sslcommerz' => ['Cards · MFS', 'tag-ssl', 'card'],
        'stripe' => ['Stripe', 'tag-stripe', 'card'],
        'paypal' => ['PayPal', 'tag-paypal', 'wallet'],
    ];

    public const CACHE_KEY = 'payment_gateways.v1';
    public const CACHE_TTL = 300;

    /** Per-request memo of the cached plain-array list. */
    private static ?array $memo = null;

    protected $fillable = [
        'code', 'name', 'type', 'description', 'instructions', 'is_enabled', 'mode', 'credentials', 'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'is_enabled' => 'boolean',
            'sort_order' => 'integer',
            'credentials' => 'encrypted:array',
        ];
    }

    protected static function booted(): void
    {
        static::saved(fn () => self::flush());
        static::deleted(fn () => self::flush());
    }

    public function driver(): ?GatewayDriver
    {
        $class = self::DRIVERS[$this->code] ?? null;

        return $class ? app($class) : null;
    }

    /** Config array handed to the driver: saved credentials + the sandbox/live mode flag. */
    public function driverConfig(): array
    {
        return array_merge($this->credentials ?? [], ['_mode' => $this->mode === 'live' ? 'live' : 'sandbox']);
    }

    public function typeLabel(): string
    {
        return self::TYPE_LABELS[$this->type] ?? ucfirst((string) $this->type);
    }

    /** @return array{0: string, 1: string, 2: string} [tag, css class, icon key] */
    public function tag(): array
    {
        return self::TAGS[$this->code] ?? [strtoupper(substr((string) $this->code, 0, 10)), 'tag-card', 'wallet'];
    }

    public function isCod(): bool
    {
        return $this->type === self::TYPE_COD;
    }

    public function isManual(): bool
    {
        return $this->type === self::TYPE_MANUAL;
    }

    public function isGateway(): bool
    {
        return $this->type === self::TYPE_GATEWAY;
    }

    /* ---------------- cached read-side lookups (plain arrays only — the DB cache cannot unserialise models) ---------------- */

    /** @return array<int, array<string, mixed>> every gateway in display order */
    public static function allCached(): array
    {
        if (self::$memo !== null) {
            return self::$memo;
        }

        return self::$memo = Cache::remember(self::CACHE_KEY, self::CACHE_TTL, function (): array {
            return self::query()
                ->orderBy('sort_order')
                ->orderBy('id')
                ->get()
                ->map(fn (self $g): array => [
                    'id' => $g->id,
                    'code' => $g->code,
                    'name' => $g->name,
                    'type' => $g->type,
                    'description' => $g->description,
                    'instructions' => $g->instructions,
                    'is_enabled' => (bool) $g->is_enabled,
                    'mode' => $g->mode,
                    'sort_order' => (int) $g->sort_order,
                ])
                ->all();
        });
    }

    /** @return array<int, array<string, mixed>> enabled gateways in display order */
    public static function enabledList(): array
    {
        return array_values(array_filter(self::allCached(), fn (array $g): bool => $g['is_enabled']));
    }

    /** @return array<string, mixed>|null */
    public static function findCached(string $code): ?array
    {
        foreach (self::allCached() as $g) {
            if ($g['code'] === $code) {
                return $g;
            }
        }

        return null;
    }

    public static function flush(): void
    {
        self::$memo = null;
        Cache::forget(self::CACHE_KEY);
    }

    /** Display name for a gateway code (falls back to the legacy method name / uppercase code). */
    public static function label(?string $code): string
    {
        $code = (string) $code;
        if ($code === '') {
            return '—';
        }
        $row = self::findCached($code);
        if ($row !== null) {
            return $row['name'];
        }

        return match ($code) {
            'bkash' => 'bKash',
            'nagad' => 'Nagad',
            'card' => 'Card',
            'bank' => 'Bank Transfer',
            'cash' => 'Cash',
            'other' => 'Other',
            'offline' => 'Offline entry',
            default => strtoupper($code),
        };
    }
}
