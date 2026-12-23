<?php

namespace App\Services\Messaging\Sms;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

/**
 * Bulk SMS BD 24 — 24BulkSMSBD (https://www.24bulksmsbd.com).
 *
 * The panel does not publish one fixed API host, so the API URL is a credential field:
 * copy it from your 24BulkSMSBD panel → API section. Requests follow the common
 * Bangladeshi panel format: GET {endpoint}?api_key=…&type=text&number=…&senderid=…&message=…
 */
class BulkSmsBd24Driver implements SmsDriver
{
    public function send(array $credentials, string $to, string $message): array
    {
        $endpoint = trim((string) ($credentials['endpoint_url'] ?? ''));
        $apiKey = trim((string) ($credentials['api_key'] ?? ''));
        $sender = trim((string) ($credentials['sender_id'] ?? ''));

        if ($endpoint === '' || $apiKey === '') {
            return ['ok' => false, 'response' => null, 'http_status' => null, 'error' => 'Bulk SMS BD 24 needs the API URL and API key from your 24BulkSMSBD panel (API section).'];
        }
        if (! preg_match('#^https?://#i', $endpoint)) {
            return ['ok' => false, 'response' => null, 'http_status' => null, 'error' => 'Bulk SMS BD 24 API URL must start with http:// or https://.'];
        }

        try {
            $res = Http::timeout(20)->get($endpoint, array_filter([
                'api_key' => $apiKey,
                'type' => 'text',
                'number' => $to,
                'senderid' => $sender,
                'message' => $message,
            ], fn ($v) => $v !== null && $v !== ''));
        } catch (\Throwable $e) {
            return ['ok' => false, 'response' => null, 'http_status' => null, 'error' => 'Bulk SMS BD 24 request failed: '.$e->getMessage()];
        }

        $body = trim((string) $res->body());
        $lower = strtolower($body);

        $ok = $res->successful() && $body !== ''
            && ! preg_match('/error|invalid|fail|unauthor|denied|insufficient|not\s+found|not\s+enough|balance/i', $lower);

        $error = $ok ? null : (Str::limit($body, 300) ?: 'Bulk SMS BD 24 returned HTTP '.$res->status().'.');

        return ['ok' => $ok, 'response' => $body, 'http_status' => $res->status(), 'error' => $error];
    }
}
