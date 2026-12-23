<?php

namespace App\Services\Messaging\Sms;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

/**
 * BulkSMSBD — bulksmsbd.net (https://bulksmsbd.net/api/smsapi).
 * GET with api_key, type=text, number, senderid, message.
 * Response codes: 202 = submitted, 1001 invalid number, 1002 sender id, 1007 balance, 1011 user, 1032 IP.
 */
class BulkSmsBdDriver implements SmsDriver
{
    public function send(array $credentials, string $to, string $message): array
    {
        $apiKey = trim((string) ($credentials['api_key'] ?? ''));
        $sender = trim((string) ($credentials['sender_id'] ?? ''));

        if ($apiKey === '') {
            return ['ok' => false, 'response' => null, 'http_status' => null, 'error' => 'BulkSMSBD needs an api_key from your panel.'];
        }

        try {
            $res = Http::timeout(20)->get('https://bulksmsbd.net/api/smsapi', array_filter([
                'api_key' => $apiKey,
                'type' => 'text',
                'number' => $to,
                'senderid' => $sender,
                'message' => $message,
            ], fn ($v) => $v !== null && $v !== ''));
        } catch (\Throwable $e) {
            return ['ok' => false, 'response' => null, 'http_status' => null, 'error' => 'BulkSMSBD request failed: '.$e->getMessage()];
        }

        $body = trim((string) $res->body());
        $json = $res->json();

        $code = null;
        $successFlag = null;
        if (is_array($json)) {
            $code = $json['response_code'] ?? $json['code'] ?? $json['status'] ?? null;
            $successFlag = $json['success'] ?? null;
        } else {
            $code = $body;
        }

        $ok = $res->successful() && (
            $successFlag === true
            || (is_string($code) || is_numeric($code) ? in_array((string) $code, ['202', '200'], true) : false)
            || (bool) preg_match('/\b202\b|submitted|success/i', $body)
        );

        $error = $ok ? null : (Str::limit($body, 300) ?: 'BulkSMSBD returned HTTP '.$res->status().'.');

        return ['ok' => $ok, 'response' => $body, 'http_status' => $res->status(), 'error' => $error];
    }
}
