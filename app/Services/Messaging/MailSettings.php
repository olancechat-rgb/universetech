<?php

namespace App\Services\Messaging;

use App\Models\Setting;
use Illuminate\Support\Facades\Crypt;

/**
 * Phase 22C — SMTP settings stored in the settings table (group "mail").
 * The password is encrypted at rest ("enc:" + Crypt::encryptString) and never echoed back.
 */
class MailSettings
{
    public const DEFAULTS = [
        'mail_enabled' => '0',
        'mail_host' => '',
        'mail_port' => '587',
        'mail_encryption' => 'tls',
        'mail_username' => '',
        'mail_password' => '',
        'mail_from_address' => 'support@universetech.com.bd',
        'mail_from_name' => 'Universe Tech',
    ];

    public static function get(string $key, ?string $default = null): string
    {
        $value = Setting::get($key, self::DEFAULTS[$key] ?? $default);

        return (string) ($value ?? ($default ?? ''));
    }

    public static function isEnabled(): bool
    {
        return self::get('mail_enabled', '0') === '1';
    }

    /** SMTP is enabled and a host is filled → outgoing mail goes through the real SMTP server. */
    public static function isConfigured(): bool
    {
        return self::isEnabled() && trim(self::get('mail_host')) !== '';
    }

    public static function hasPassword(): bool
    {
        return self::get('mail_password') !== '';
    }

    /** Decrypted SMTP password (empty when not saved / unreadable). */
    public static function password(): string
    {
        $stored = self::get('mail_password');
        if ($stored === '') {
            return '';
        }
        if (str_starts_with($stored, 'enc:')) {
            try {
                return Crypt::decryptString(substr($stored, 4));
            } catch (\Throwable) {
                return '';
            }
        }

        return $stored;
    }

    public static function setPassword(string $plain): void
    {
        Setting::set('mail_password', $plain === '' ? '' : 'enc:'.Crypt::encryptString($plain), 'mail');
    }

    /** @param array<string, string> $values */
    public static function save(array $values): void
    {
        foreach ($values as $key => $value) {
            if (! array_key_exists($key, self::DEFAULTS)) {
                continue;
            }
            Setting::set($key, (string) $value, 'mail');
        }
    }
}
