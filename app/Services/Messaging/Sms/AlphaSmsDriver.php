<?php

namespace App\Services\Messaging\Sms;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

/**
 * Alpha SMS — Alpha Net / sms.net.bd (https://www.alpha.net.bd/SMS/api).
 * POST https://api.sms.net.bd/sendsms with api_key, msg, to (8801…), optional sender_id.
 * Response JSON: {"error": 0, "msg": "Request successfully submitted", "data": {"request_id": …}}.
 */
class AlphaSmsDriver implements SmsDriver
{
    public function send(array $credentials, string $to, string $message): array
    {
        $apiKey = trim((string) ($credentials['api_key'] ?? ''));
        $sender = trim((string) ($credentials['sender_id'] ?? ''));

        if ($apiKey === '') {
            return ['ok' => false, 'response' => null, 'http_status' => null, 'error' => 'Alpha SMS needs an api_key from your SMS panel (API page).'];
        }

        try {
            $res = Http::timeout(20)->asForm()->post('https://api.sms.net.bd/sendsms', array_filter([
                'api_key' => $apiKey,
                'msg' => $message,
                'to' => $to,
                'sender_id' => $sender,
            ], fn ($v) => $v !== null && $v !== ''));
        } catch (\Throwable $e) {
            return ['ok' => false, 'response' => null, 'http_status' => null, 'error' => 'Alpha SMS request failed: '.$e->getMessage()];
        }

        $body = trim((string) $res->body());
        $json = $res->json();

        $ok = $res->successful() && is_array($json) && (string) ($json['error'] ?? '1') === '0';

        $error = null;
        if (! $ok) {
            $error = is_array($json)
                ? (string) ($json['msg'] ?? 'Alpha SMS error '.($json['error'] ?? $res->status()))
                : (Str::limit($body, 300) ?: 'Alpha SMS returned HTTP '.$res->status().'.');
        }

        return ['ok' => $ok, 'response' => $body, 'http_status' => $res->status(), 'error' => $error];
    }
}
