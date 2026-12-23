<?php

namespace App\Services\Messaging\Sms;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

/**
 * MiM SMS — API v2 (https://apidoc.mimsms.com / v2.smsapi.bd).
 * POST https://api.mimsms.com/api/V2/SMS with JSON:
 *   apiKey, userName (panel email), senderName, transactionType (T|P),
 *   mobileNumber (8801…), message.
 * Success status code 200; 205–221 = failures (invalid number, sender id, balance, …).
 */
class MimSmsDriver implements SmsDriver
{
    public function send(array $credentials, string $to, string $message): array
    {
        $userName = trim((string) ($credentials['user_name'] ?? ''));
        $apiKey = trim((string) ($credentials['api_key'] ?? ''));
        $sender = trim((string) ($credentials['sender_name'] ?? ''));

        if ($userName === '' || $apiKey === '' || $sender === '') {
            return ['ok' => false, 'response' => null, 'http_status' => null, 'error' => 'MiM SMS needs userName (panel email), apiKey and senderName.'];
        }

        try {
            $res = Http::timeout(20)->acceptJson()->asJson()->post('https://api.mimsms.com/api/V2/SMS', [
                'apiKey' => $apiKey,
                'userName' => $userName,
                'senderName' => $sender,
                'transactionType' => $credentials['transaction_type'] ?? 'T',
                'mobileNumber' => $to,
                'message' => $message,
            ]);
        } catch (\Throwable $e) {
            return ['ok' => false, 'response' => null, 'http_status' => null, 'error' => 'MiM SMS request failed: '.$e->getMessage()];
        }

        $body = (string) $res->body();
        $json = $res->json();
        $code = is_array($json) ? ($json['statusCode'] ?? $json['status_code'] ?? $json['status'] ?? null) : null;

        $ok = $res->successful() && (
            ($code !== null && in_array((string) $code, ['200', 'success', 'Success', 'SUCCESS'], true))
            || ($code === null && (bool) preg_match('/\b200\b|success/i', $body))
        );

        $error = null;
        if (! $ok) {
            $error = is_array($json)
                ? (string) ($json['statusMessage'] ?? $json['message'] ?? $json['error'] ?? Str::limit($body, 300))
                : Str::limit($body, 300);
            if ($error === '') {
                $error = 'MiM SMS returned HTTP '.$res->status().' (code '.((string) $code ?: '—').').';
            }
        }

        return ['ok' => $ok, 'response' => $body, 'http_status' => $res->status(), 'error' => $error];
    }
}
