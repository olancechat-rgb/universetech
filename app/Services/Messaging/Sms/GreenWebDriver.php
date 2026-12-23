<?php

namespace App\Services\Messaging\Sms;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

/**
 * GreenWeb — api.greenweb.com.bd/api.php.
 * GET {endpoint}?token=…&to=…&message=… (one number per call).
 * GreenWeb answers with a plain-text line ("OK | …" / counts) or JSON with status.
 */
class GreenWebDriver implements SmsDriver
{
    public function send(array $credentials, string $to, string $message): array
    {
        $endpoint = trim((string) ($credentials['endpoint_url'] ?? '')) ?: 'http://api.greenweb.com.bd/api.php';
        $token = trim((string) ($credentials['token'] ?? ''));

        if ($token === '') {
            return ['ok' => false, 'response' => null, 'http_status' => null, 'error' => 'GreenWeb needs the API token from your GreenWeb panel.'];
        }
        if (! preg_match('#^https?://#i', $endpoint)) {
            return ['ok' => false, 'response' => null, 'http_status' => null, 'error' => 'GreenWeb endpoint must start with http:// or https://.'];
        }

        try {
            $res = Http::timeout(20)->get($endpoint, [
                'token' => $token,
                'to' => $to,
                'message' => $message,
            ]);
        } catch (\Throwable $e) {
            return ['ok' => false, 'response' => null, 'http_status' => null, 'error' => 'GreenWeb request failed: '.$e->getMessage()];
        }

        $body = trim((string) $res->body());
        $json = $res->json();

        $ok = $res->successful() && $body !== ''
            && ! preg_match('/error|invalid|fail|not\s+enough|insufficient|unauthor/i', strtolower($body))
            && (is_array($json)
                ? in_array(strtolower((string) ($json['status'] ?? $json['type'] ?? 'success')), ['success', 'ok', '200'], true)
                : true);

        $error = $ok ? null : (Str::limit($body, 300) ?: 'GreenWeb returned HTTP '.$res->status().'.');

        return ['ok' => $ok, 'response' => $body, 'http_status' => $res->status(), 'error' => $error];
    }
}
