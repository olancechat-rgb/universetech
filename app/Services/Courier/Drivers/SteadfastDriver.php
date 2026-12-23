<?php

namespace App\Services\Courier\Drivers;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

/**
 * Steadfast Courier — Merchant API (https://portal.packzy.com/api/v1).
 *
 *   Headers : Api-Key + Secret-Key (from the Steadfast merchant panel) + Accept: application/json
 *   Book    : POST /create_order  {invoice, recipient_name, recipient_phone, recipient_address, cod_amount, ...}
 *   Track   : GET  /status_by_cid/{consignment_id}   (fallbacks: /status_by_trackingcode/{code}, /status_by_invoice/{invoice})
 *   Test    : GET  /get_balance
 */
class SteadfastDriver implements CourierDriver
{
    public const BASE_URL = 'https://portal.packzy.com/api/v1';

    public function fields(): array
    {
        return [
            ['key' => 'api_key', 'label' => 'Api-Key', 'type' => 'secret', 'hint' => 'From Steadfast merchant panel → API. Sent as the Api-Key header.'],
            ['key' => 'secret_key', 'label' => 'Secret-Key', 'type' => 'secret', 'hint' => 'From Steadfast merchant panel → API. Sent as the Secret-Key header.'],
            ['key' => 'base_url', 'label' => 'Base URL override (optional)', 'type' => 'text', 'default' => self::BASE_URL, 'hint' => 'Default: '.self::BASE_URL],
        ];
    }

    private function baseUrl(array $credentials): string
    {
        $override = trim((string) ($credentials['base_url'] ?? ''));

        return rtrim($override !== '' ? $override : self::BASE_URL, '/');
    }

    /** @return array<string, string> */
    private function headers(array $credentials): array
    {
        return [
            'Api-Key' => trim((string) ($credentials['api_key'] ?? '')),
            'Secret-Key' => trim((string) ($credentials['secret_key'] ?? '')),
            'Accept' => 'application/json',
        ];
    }

    private function missingCreds(array $credentials): ?string
    {
        if (trim((string) ($credentials['api_key'] ?? '')) === '' || trim((string) ($credentials['secret_key'] ?? '')) === '') {
            return 'Steadfast needs both Api-Key and Secret-Key from your merchant panel.';
        }

        return null;
    }

    public function test(array $credentials, string $mode): array
    {
        if ($missing = $this->missingCreds($credentials)) {
            return ['ok' => false, 'message' => $missing, 'request' => ['action' => 'GET /get_balance']];
        }

        try {
            $res = Http::timeout(20)->withHeaders($this->headers($credentials))->get($this->baseUrl($credentials).'/get_balance');
        } catch (\Throwable $e) {
            return ['ok' => false, 'message' => 'Could not reach Steadfast: '.$e->getMessage(), 'request' => ['action' => 'GET /get_balance']];
        }

        $json = $res->json();
        $ok = $res->successful() && is_array($json) && (int) ($json['status'] ?? 0) === 200;

        if ($ok) {
            $balance = $json['current_balance'] ?? null;

            return [
                'ok' => true,
                'message' => 'Connected to Steadfast — merchant keys accepted'.($balance !== null ? ' (current balance ৳'.number_format((float) $balance, 2).')' : '').'.',
                'http_status' => $res->status(),
                'request' => ['action' => 'GET /get_balance'],
                'response' => $json,
            ];
        }

        $message = is_array($json) ? (string) ($json['message'] ?? 'Steadfast rejected the request.') : 'Steadfast returned HTTP '.$res->status().'.';

        return ['ok' => false, 'message' => Str::limit($message, 300), 'http_status' => $res->status(), 'request' => ['action' => 'GET /get_balance'], 'response' => $json];
    }

    public function createParcel(array $credentials, string $mode, array $parcel): array
    {
        if ($missing = $this->missingCreds($credentials)) {
            return ['ok' => false, 'message' => $missing, 'request' => ['action' => 'POST /create_order'], 'http_status' => null];
        }

        $payload = array_filter([
            'invoice' => (string) $parcel['order_no'],
            'recipient_name' => (string) $parcel['recipient_name'],
            'recipient_phone' => (string) $parcel['recipient_phone'],
            'recipient_address' => (string) $parcel['recipient_address'],
            'cod_amount' => round((float) ($parcel['cod_amount'] ?? 0), 2),
            'note' => (string) ($parcel['note'] ?? ''),
            'item_description' => (string) ($parcel['item_description'] ?? ''),
        ], fn ($v) => $v !== '');

        try {
            $res = Http::timeout(25)->acceptJson()->asJson()->withHeaders($this->headers($credentials))
                ->post($this->baseUrl($credentials).'/create_order', $payload);
        } catch (\Throwable $e) {
            return ['ok' => false, 'message' => 'Could not reach Steadfast: '.$e->getMessage(), 'request' => $payload, 'http_status' => null];
        }

        $json = $res->json();
        $consignment = is_array($json) ? ($json['consignment'] ?? null) : null;

        if ($res->successful() && is_array($json) && (int) ($json['status'] ?? 0) === 200 && is_array($consignment) && ! empty($consignment['consignment_id'])) {
            return [
                'ok' => true,
                'message' => (string) ($json['message'] ?? 'Parcel booked with Steadfast.'),
                'tracking_code' => (string) ($consignment['tracking_code'] ?? $consignment['consignment_id']),
                'consignment_id' => (string) $consignment['consignment_id'],
                'courier_status' => (string) ($consignment['status'] ?? 'in_review'),
                'http_status' => $res->status(),
                'request' => $payload,
                'response' => $json,
            ];
        }

        $error = 'Steadfast booking failed (HTTP '.$res->status().').';
        if (is_array($json)) {
            $message = $json['message'] ?? null;
            if (is_string($message) && $message !== '') {
                $error = $message;
            }
            if (! empty($json['errors'])) {
                $flat = [];
                array_walk_recursive($json['errors'], function ($v) use (&$flat) {
                    if (is_string($v) && $v !== '') {
                        $flat[] = $v;
                    }
                });
                if ($flat !== []) {
                    $error .= ' — '.implode(' ', array_slice(array_unique($flat), 0, 4));
                }
            }
        }

        return ['ok' => false, 'message' => Str::limit($error, 400), 'http_status' => $res->status(), 'request' => $payload, 'response' => $json];
    }

    public function track(array $credentials, string $mode, array $consignment): array
    {
        if ($missing = $this->missingCreds($credentials)) {
            return ['ok' => false, 'message' => $missing, 'http_status' => null];
        }

        $cid = (string) ($consignment['consignment_id'] ?? '');
        $tracking = (string) ($consignment['tracking_code'] ?? '');
        $invoice = (string) ($consignment['order_no'] ?? '');

        if ($cid !== '') {
            $url = $this->baseUrl($credentials).'/status_by_cid/'.rawurlencode($cid);
        } elseif ($tracking !== '') {
            $url = $this->baseUrl($credentials).'/status_by_trackingcode/'.rawurlencode($tracking);
        } elseif ($invoice !== '') {
            $url = $this->baseUrl($credentials).'/status_by_invoice/'.rawurlencode($invoice);
        } else {
            return ['ok' => false, 'message' => 'No Steadfast consignment id, tracking code or invoice is stored on this consignment.', 'http_status' => null];
        }

        try {
            $res = Http::timeout(20)->withHeaders($this->headers($credentials))->get($url);
        } catch (\Throwable $e) {
            return ['ok' => false, 'message' => 'Could not reach Steadfast: '.$e->getMessage(), 'http_status' => null];
        }

        $json = $res->json();
        $status = is_array($json) ? ($json['delivery_status'] ?? null) : null;

        if ($res->successful() && $status !== null) {
            return ['ok' => true, 'message' => 'Steadfast status: '.$status, 'courier_status' => (string) $status, 'http_status' => $res->status(), 'response' => $json];
        }

        $message = is_array($json) ? (string) ($json['message'] ?? 'Steadfast tracking failed.') : 'Steadfast tracking failed (HTTP '.$res->status().').';

        return ['ok' => false, 'message' => Str::limit($message, 300), 'http_status' => $res->status(), 'response' => $json];
    }
}
