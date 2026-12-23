<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Phase 22B — courier dictionary + API configuration.
 *
 * type = api    → driver pathao | steadfast | redx, credentials encrypted (never echoed back)
 * type = manual → booked by hand (counter / agent); admin records the receipt / tracking number
 */
class Courier extends Model
{
    public const TYPE_API = 'api';
    public const TYPE_MANUAL = 'manual';

    public const DRIVERS = [
        'pathao' => 'Pathao Courier (aladdin v1 API)',
        'steadfast' => 'Steadfast Courier (portal.packzy.com API)',
        'redx' => 'RedX (OpenAPI v1.0.0-beta)',
    ];

    protected $fillable = [
        'code', 'name', 'type', 'driver', 'description', 'is_active', 'sort_order', 'mode',
        'credentials', 'note', 'last_tested_at', 'last_test_ok', 'last_test_message',
    ];

    protected function casts(): array
    {
        return [
            'credentials' => 'encrypted:array',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
            'last_tested_at' => 'datetime',
            'last_test_ok' => 'boolean',
        ];
    }

    public function consignments(): HasMany
    {
        return $this->hasMany(CourierConsignment::class);
    }

    public function isApi(): bool
    {
        return $this->type === self::TYPE_API && $this->driver !== null;
    }

    public function isManual(): bool
    {
        return ! $this->isApi();
    }

    public function driverLabel(): string
    {
        if (! $this->isApi()) {
            return 'Manual booking';
        }

        return self::DRIVERS[$this->driver] ?? ucfirst((string) $this->driver);
    }

    /** @return array<string, mixed> */
    public function creds(): array
    {
        return is_array($this->credentials) ? $this->credentials : [];
    }

    public function cred(string $key, ?string $default = null): ?string
    {
        $value = $this->creds()[$key] ?? null;

        return ($value === null || $value === '') ? $default : (string) $value;
    }

    public function hasCredential(string $key): bool
    {
        return trim((string) ($this->creds()[$key] ?? '')) !== '';
    }

    public function modeLabel(): string
    {
        return $this->mode === 'live' ? 'Live' : 'Sandbox';
    }
}
