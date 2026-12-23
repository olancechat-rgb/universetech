<?php

namespace App\Services\Messaging\Sms;

/**
 * Contract for a Bangladesh SMS gateway driver.
 *
 * send() returns:
 *   ['ok' => bool, 'response' => ?string (raw body), 'http_status' => ?int, 'error' => ?string]
 */
interface SmsDriver
{
    /** @param array<string, mixed> $credentials */
    public function send(array $credentials, string $to, string $message): array;
}
