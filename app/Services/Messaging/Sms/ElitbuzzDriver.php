<?php

namespace App\Services\Messaging\Sms;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

/**
 * Elitbuzz Technologies — cp.elitbuzz-bd.com/smsapi (the long-standing BD bulk SMS panel).
 * GET {endpoint}?api_key=…&type=text&contacts=…&senderid=…&msg=…
 * Failure responses carry numeric error codes (1002, 1007, 1011, 1032 …).
 */
class ElitbuzzDriver implements SmsDriver
{
    public function send(array $credentials, string $to, string $message): array
    {
        $endpoint = trim((string) ($credentials['endpoint_url'] ?? '')) ?: 'http://cp.elitbuzz-bd.com/smsapi';
        $apiKey = trim((string) ($credentials['api_key'] ?? ''));
        $sender = trim((string) ($credentials['sender_id'] ?? ''));

        if ($apiKey === '') {
            return ['ok' => false, 'response' => null, 'http_status' => null, 'error' => 'Elitbuzz needs an api_key from your panel.'];
        }
        if (! preg_match('#^https?://#i', $endpoint)) {
            return ['ok' => false, 'response' => null, 'http_status' => null, 'error' => 'Elitbuzz endpoint must start with http:// or https://.'];
        }

        try {
            $res = Http::timeout(20)->get($endpoint, array_filter([
                'api_key' => $apiKey,
                'type' => 'text',
                'contacts' => $to,
                'senderid' => $sender,
                'msg' => $message,
            ], fn ($v) => $v !== null && $v !== ''));
        } catch (\Throwable $e) {
            return ['ok' => false, 'response' => null, 'http_status' => null, 'error' => 'Elitbuzz request failed: '.$e->getMessage()];
        }

        $body = trim((string) $res->body());
        $json = $res->json();

        $ok = $res->successful() && $body !== '' && (
            (is_array($json) && (($json['success'] ?? false) === true || (string) ($json['status'] ?? $json['code'] ?? '') === '202'))
            || (bool) preg_match('/\b202\b|submitted|success/i', $body)
        ) && ! preg_match('/\b10\d\d\b|invalid|fail|error/i', $body);

        $error = $ok ? null : (Str::limit($body, 300) ?: 'Elitbuzz returned HTTP '.$res->status().'.');

        return ['ok' => $ok, 'response' => $body, 'http_status' => $res->status(), 'error' => $error];
    }
}
