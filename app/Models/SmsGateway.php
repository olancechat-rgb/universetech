<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Phase 22C — Bangladesh SMS gateway configuration (MiM SMS, Bulk SMS BD 24, BulkSMSBD, Alpha SMS,
 * Elitbuzz, GreenWeb). Credentials are stored encrypted and never echoed back to the form.
 */
class SmsGateway extends Model
{
    public const DRIVERS = [
        'mimsms' => 'MiM SMS (api.mimsms.com — API v2)',
        'bulksmsbd24' => 'Bulk SMS BD 24 (24bulksmsbd.com)',
        'bulksmsbd' => 'BulkSMSBD (bulksmsbd.net)',
        'alphasms' => 'Alpha SMS (api.sms.net.bd)',
        'elitbuzz' => 'Elitbuzz (cp.elitbuzz-bd.com)',
        'greenweb' => 'GreenWeb (api.greenweb.com.bd)',
    ];

    protected $fillable = [
        'code', 'name', 'driver', 'description', 'credentials', 'is_active', 'is_default',
        'sort_order', 'last_tested_at', 'last_test_ok', 'last_test_message',
    ];

    protected function casts(): array
    {
        return [
            'credentials' => 'encrypted:array',
            'is_active' => 'boolean',
            'is_default' => 'boolean',
            'sort_order' => 'integer',
            'last_tested_at' => 'datetime',
            'last_test_ok' => 'boolean',
        ];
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

    /** True when at least one credential field has been saved. */
    public function hasCredential(): bool
    {
        foreach ($this->creds() as $value) {
            if (trim((string) $value) !== '') {
                return true;
            }
        }

        return false;
    }

    public function driverLabel(): string
    {
        return self::DRIVERS[$this->driver] ?? ucfirst((string) $this->driver);
    }
}
