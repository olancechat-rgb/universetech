<?php

namespace App\Services\Courier\Drivers;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

/**
 * RedX — OpenAPI v1.0.0-beta (https://redx.com.bd/developer-api).
 *
 *   Base URL: sandbox https://sandbox.redx.com.bd/v1.0.0-beta · live https://openapi.redx.com.bd/v1.0.0-beta
 *   Header  : API-ACCESS-TOKEN
 *   Book    : POST /parcel               → { tracking_id }
 *   Track   : GET  /parcel/info/{id}     → { parcel: { status, ... } }
 *   Test    : GET  /pickup/stores
 */
class RedxDriver implements CourierDriver
{
    public const SANDBOX_URL = 'https://sandbox.redx.com.bd/v1.0.0-beta';
    public const LIVE_URL = 'https://openapi.redx.com.bd/v1.0.0-beta';

    public function fields(): array
    {
        return [
            ['key' => 'access_token', 'label' => 'API access token', 'type' => 'secret', 'hint' => 'API-ACCESS-TOKEN from the RedX merchant panel (use the sandbox token in Sandbox mode).'],
            ['key' => 'pickup_store_id', 'label' => 'Pickup store ID', 'type' => 'text', 'hint' => 'From GET /pickup/stores.'],
            ['key' => 'delivery_area_id', 'label' => 'Default delivery area ID', 'type' => 'text', 'hint' => 'Area id from GET /areas — can be overridden on the booking form.'],
            ['key' => 'delivery_area_name', 'label' => 'Default delivery area name', 'type' => 'text', 'hint' => 'Area name shown to the rider, e.g. Dhanmondi.'],
            ['key' => 'base_url', 'label' => 'Base URL override (optional)', 'type' => 'text', 'hint' => 'Leave blank to use the sandbox / live URL automatically.'],
        ];
    }

    private function baseUrl(array $credentials, string $mode): string
    {
        $override = trim((string) ($credentials['base_url'] ?? ''));

        return rtrim($override !== '' ? $override : ($mode === 'live' ? self::LIVE_URL : self::SANDBOX_URL), '/');
    }

    /** @return array<string, string> */
    private function headers(array $credentials): array
    {
        return [
            'API-ACCESS-TOKEN' => trim((string) ($credentials['access_token'] ?? '')),
            'Accept' => 'application/json',
        ];
    }

    private function token(array $credentials): ?string
    {
        $token = trim((string) ($credentials['access_token'] ?? ''));

        return $token !== '' ? $token : null;
    }

    public function test(array $credentials, string $mode): array
    {
        if (! $this->token($credentials)) {
            return ['ok' => false, 'message' => 'RedX needs the API access token from your merchant panel.', 'request' => ['action' => 'GET /pickup/stores']];
        }

        try {
            $res = Http::timeout(20)->withHeaders($this->headers($credentials))->get($this->baseUrl($credentials, $mode).'/pickup/stores');
        } catch (\Throwable $e) {
            return ['ok' => false, 'message' => 'Could not reach RedX: '.$e->getMessage(), 'request' => ['action' => 'GET /pickup/stores']];
        }

        $json = $res->json();
        $stores = is_array($json) ? ($json['pickup_stores'] ?? null) : null;

        if ($res->successful() && is_array($stores)) {
            return [
                'ok' => true,
                'message' => 'Token accepted by RedX — '.count($stores).' pickup store(s) found.',
                'http_status' => $res->status(),
                'request' => ['action' => 'GET /pickup/stores'],
                'response' => ['pickup_store_count' => count($stores)],
            ];
        }

        $message = is_array($json) ? (string) ($json['message'] ?? $json['error'] ?? 'RedX rejected the token.') : 'RedX returned HTTP '.$res->status().'.';

        return ['ok' => false, 'message' => Str::limit($message, 300), 'http_status' => $res->status(), 'request' => ['action' => 'GET /pickup/stores'], 'response' => $json];
    }

    public function createParcel(array $credentials, string $mode, array $parcel): array
    {
        if (! $this->token($credentials)) {
            return ['ok' => false, 'message' => 'RedX needs the API access token from your merchant panel.', 'request' => ['action' => 'POST /parcel']];
        }

        $areaId = (int) (($parcel['area_id'] ?? null) ?: ($credentials['delivery_area_id'] ?? 0));
        $areaName = trim((string) (($parcel['area_name'] ?? '') ?: ($credentials['delivery_area_name'] ?? '')));
        $storeId = (int) ($credentials['pickup_store_id'] ?? 0);
        $cod = (float) ($parcel['cod_amount'] ?? 0);
        $value = (int) round((float) ($parcel['item_value'] ?? $cod));
        $weightGrams = max(100, (int) round(((float) ($parcel['weight'] ?? 0.5)) * 1000));

        if ($storeId <= 0) {
            return ['ok' => false, 'message' => 'RedX pickup store ID is missing — add it under Courier Management → Couriers → RedX → Configure.', 'request' => ['action' => 'POST /parcel']];
        }
        if ($areaId <= 0) {
            return ['ok' => false, 'message' => 'RedX delivery area ID is missing — set a default area (or fill the Area ID on the booking form).', 'request' => ['action' => 'POST /parcel']];
        }

        $payload = [
            'customer_name' => (string) $parcel['recipient_name'],
            'customer_phone' => (string) $parcel['recipient_phone'],
            'delivery_area' => $areaName !== '' ? $areaName : 'Dhaka',
            'delivery_area_id' => $areaId,
            'customer_address' => (string) $parcel['recipient_address'],
            'merchant_invoice_id' => (string) $parcel['order_no'],
            'cash_collection_amount' => round($cod, 2),
            'paid_return_charge' => 0,
            'parcel_weight' => $weightGrams,
            'instruction' => (string) ($parcel['note'] ?? ''),
            'value' => $value,
            'pickup_store_id' => $storeId,
            'parcel_details_json' => [[
                'name' => Str::limit((string) ($parcel['item_description'] ?? 'Order'), 80, ''),
                'category' => 'General',
                'value' => $value,
            ]],
        ];

        try {
            $res = Http::timeout(25)->acceptJson()->asJson()->withHeaders($this->headers($credentials))
                ->post($this->baseUrl($credentials, $mode).'/parcel', $payload);
        } catch (\Throwable $e) {
            return ['ok' => false, 'message' => 'Could not reach RedX: '.$e->getMessage(), 'request' => $payload, 'http_status' => null];
        }

        $json = $res->json();
        $trackingId = is_array($json) ? ($json['tracking_id'] ?? null) : null;

        if ($res->successful() && $trackingId) {
            return [
                'ok' => true,
                'message' => (string) ($json['message'] ?? 'Parcel booked with RedX.'),
                'tracking_code' => (string) $trackingId,
                'consignment_id' => (string) $trackingId,
                'courier_status' => 'pickup-pending',
                'http_status' => $res->status(),
                'request' => $payload,
                'response' => $json,
            ];
        }

        $error = 'RedX booking failed (HTTP '.$res->status().').';
        if (is_array($json)) {
            $messages = [];
            foreach (($json['errors'] ?? []) as $field => $msgs) {
                foreach ((array) $msgs as $m) {
                    if (is_string($m)) {
                        $messages[] = $m;
                    }
                }
            }
            $error = (string) ($json['message'] ?? $error);
            if ($messages !== []) {
                $error .= ' — '.implode(' ', array_slice(array_unique($messages), 0, 4));
            }
        }

        return ['ok' => false, 'message' => Str::limit($error, 400), 'http_status' => $res->status(), 'request' => $payload, 'response' => $json];
    }

    public function track(array $credentials, string $mode, array $consignment): array
    {
        if (! $this->token($credentials)) {
            return ['ok' => false, 'message' => 'RedX needs the API access token from your merchant panel.', 'http_status' => null];
        }

        $id = (string) ($consignment['tracking_code'] ?: $consignment['consignment_id'] ?: '');
        if ($id === '') {
            return ['ok' => false, 'message' => 'No RedX tracking id is stored on this consignment.', 'http_status' => null];
        }

        try {
            $res = Http::timeout(20)->withHeaders($this->headers($credentials))
                ->get($this->baseUrl($credentials, $mode).'/parcel/info/'.rawurlencode($id));
        } catch (\Throwable $e) {
            return ['ok' => false, 'message' => 'Could not reach RedX: '.$e->getMessage(), 'http_status' => null];
        }

        $json = $res->json();
        $parcel = is_array($json) ? ($json['parcel'] ?? null) : null;
        $status = is_array($parcel) ? ($parcel['status'] ?? null) : null;

        if ($res->successful() && $status !== null) {
            return ['ok' => true, 'message' => 'RedX status: '.$status, 'courier_status' => (string) $status, 'http_status' => $res->status(), 'response' => $json];
        }

        $message = is_array($json) ? (string) ($json['message'] ?? 'RedX tracking failed.') : 'RedX tracking failed (HTTP '.$res->status().').';

        return ['ok' => false, 'message' => Str::limit($message, 300), 'http_status' => $res->status(), 'response' => $json];
    }
}
