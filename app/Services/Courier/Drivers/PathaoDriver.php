<?php

namespace App\Services\Courier\Drivers;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

/**
 * Pathao Courier — Merchant API (aladdin v1).
 *
 *   Base URL: sandbox https://courier-api-sandbox.pathao.com · live https://api-hermes.pathao.com
 *   Token   : POST /aladdin/api/v1/issue-token  {client_id, client_secret, username, password, grant_type=password}
 *   Book    : POST /aladdin/api/v1/orders       (Bearer token)
 *   Track   : GET  /aladdin/api/v1/orders/{consignment_id}/info
 *   Stores  : GET  /aladdin/api/v1/stores       (used as the connection test)
 */
class PathaoDriver implements CourierDriver
{
    public const SANDBOX_URL = 'https://courier-api-sandbox.pathao.com';
    public const LIVE_URL = 'https://api-hermes.pathao.com';

    public function fields(): array
    {
        return [
            ['key' => 'client_id', 'label' => 'Client ID', 'type' => 'text', 'hint' => 'Merchant API client id from Pathao.'],
            ['key' => 'client_secret', 'label' => 'Client Secret', 'type' => 'secret', 'hint' => 'Merchant API client secret.'],
            ['key' => 'username', 'label' => 'Merchant email (username)', 'type' => 'text', 'hint' => 'The email you use to log in to the Pathao Courier merchant panel.'],
            ['key' => 'password', 'label' => 'Merchant password', 'type' => 'secret', 'hint' => 'Used only to issue the access token — stored encrypted.'],
            ['key' => 'store_id', 'label' => 'Pickup store ID', 'type' => 'text', 'hint' => 'From GET /aladdin/api/v1/stores.'],
            ['key' => 'recipient_city_id', 'label' => 'Default recipient city ID', 'type' => 'text', 'default' => '1', 'hint' => 'Pathao city id — Dhaka = 1 (GET /aladdin/api/v1/countries/1/city-list).'],
            ['key' => 'recipient_zone_id', 'label' => 'Default recipient zone ID', 'type' => 'text', 'hint' => 'Zone id inside the city (GET /aladdin/api/v1/cities/{city_id}/zone-list).'],
            ['key' => 'recipient_area_id', 'label' => 'Default recipient area ID', 'type' => 'text', 'hint' => 'Optional area id (GET /aladdin/api/v1/zones/{zone_id}/area-list).'],
            ['key' => 'delivery_type', 'label' => 'Delivery type', 'type' => 'select', 'default' => '48', 'options' => ['48' => '48 — Normal Delivery', '12' => '12 — On Demand'], 'hint' => '48 = Normal Delivery, 12 = On Demand.'],
            ['key' => 'item_type', 'label' => 'Item type', 'type' => 'select', 'default' => '2', 'options' => ['2' => '2 — Parcel', '1' => '1 — Document'], 'hint' => '2 = Parcel, 1 = Document.'],
            ['key' => 'base_url', 'label' => 'Base URL override (optional)', 'type' => 'text', 'hint' => 'Leave blank to use the sandbox / live URL automatically.'],
        ];
    }

    private function baseUrl(array $credentials, string $mode): string
    {
        $override = trim((string) ($credentials['base_url'] ?? ''));

        return rtrim($override !== '' ? $override : ($mode === 'live' ? self::LIVE_URL : self::SANDBOX_URL), '/');
    }

    /**
     * Issue an access token. Request bodies / responses of the token call are never logged
     * with secrets — only the outcome is returned to the caller.
     *
     * @return array{ok: bool, token: ?string, message: string, http_status: ?int}
     */
    private function token(array $credentials, string $mode): array
    {
        $clientId = trim((string) ($credentials['client_id'] ?? ''));
        $clientSecret = trim((string) ($credentials['client_secret'] ?? ''));
        $username = trim((string) ($credentials['username'] ?? ''));
        $password = (string) ($credentials['password'] ?? '');

        if ($clientId === '' || $clientSecret === '' || $username === '' || $password === '') {
            return ['ok' => false, 'token' => null, 'message' => 'Pathao needs client ID, client secret, merchant email and password.', 'http_status' => null];
        }

        try {
            $res = Http::timeout(20)->acceptJson()->asJson()->post($this->baseUrl($credentials, $mode).'/aladdin/api/v1/issue-token', [
                'client_id' => $clientId,
                'client_secret' => $clientSecret,
                'username' => $username,
                'password' => $password,
                'grant_type' => 'password',
            ]);
        } catch (\Throwable $e) {
            return ['ok' => false, 'token' => null, 'message' => 'Could not reach Pathao: '.$e->getMessage(), 'http_status' => null];
        }

        $json = $res->json();
        $token = is_array($json) ? ($json['access_token'] ?? null) : null;

        if ($res->successful() && $token) {
            return ['ok' => true, 'token' => (string) $token, 'message' => 'Access token issued.', 'http_status' => $res->status()];
        }

        $message = 'Pathao authentication failed (HTTP '.$res->status().').';
        if (is_array($json)) {
            $errors = $json['errors'] ?? null;
            if (is_array($errors)) {
                $flat = [];
                array_walk_recursive($errors, function ($v) use (&$flat) {
                    if (is_string($v)) {
                        $flat[] = $v;
                    }
                });
                if ($flat !== []) {
                    $message = implode(' ', array_slice(array_unique($flat), 0, 3));
                }
            }
            $message = (string) ($json['message'] ?? $message);
            if (isset($json['error_description'])) {
                $message .= ' — '.$json['error_description'];
            }
        }

        return ['ok' => false, 'token' => null, 'message' => Str::limit($message, 300), 'http_status' => $res->status()];
    }

    public function test(array $credentials, string $mode): array
    {
        $auth = $this->token($credentials, $mode);
        if (! $auth['ok']) {
            return ['ok' => false, 'message' => $auth['message'], 'http_status' => $auth['http_status'], 'request' => ['action' => 'issue-token', 'username' => $credentials['username'] ?? null]];
        }

        try {
            $res = Http::timeout(20)->acceptJson()->withToken($auth['token'])->get($this->baseUrl($credentials, $mode).'/aladdin/api/v1/stores');
        } catch (\Throwable $e) {
            return ['ok' => false, 'message' => 'Token OK but stores lookup failed: '.$e->getMessage(), 'http_status' => null, 'request' => ['action' => 'GET /aladdin/api/v1/stores']];
        }

        $json = $res->json();
        $stores = is_array($json) ? ($json['data']['data'] ?? $json['data'] ?? []) : [];
        $count = is_array($stores) ? count($stores) : 0;

        if (! $res->successful()) {
            return ['ok' => false, 'message' => 'Token OK but stores lookup returned HTTP '.$res->status().'.', 'http_status' => $res->status(), 'request' => ['action' => 'GET /aladdin/api/v1/stores'], 'response' => $json];
        }

        return ['ok' => true, 'message' => 'Authenticated with Pathao — '.$count.' store(s) found on this account.', 'http_status' => $res->status(), 'request' => ['action' => 'GET /aladdin/api/v1/stores'], 'response' => ['store_count' => $count]];
    }

    public function createParcel(array $credentials, string $mode, array $parcel): array
    {
        $auth = $this->token($credentials, $mode);
        if (! $auth['ok']) {
            return ['ok' => false, 'message' => $auth['message'], 'request' => ['action' => 'issue-token'], 'http_status' => $auth['http_status']];
        }

        $city = (int) ($parcel['city_id'] ?? 0) ?: (int) ($credentials['recipient_city_id'] ?? 1);
        $zone = (int) ($parcel['zone_id'] ?? 0) ?: (int) ($credentials['recipient_zone_id'] ?? 0);
        $area = (int) ($parcel['area_id'] ?? 0) ?: (int) ($credentials['recipient_area_id'] ?? 0);

        $payload = [
            'store_id' => (int) ($credentials['store_id'] ?? 0),
            'merchant_order_id' => (string) $parcel['order_no'],
            'sender_name' => (string) ($parcel['sender_name'] ?? 'Universe Tech'),
            'sender_phone' => (string) ($parcel['sender_phone'] ?? ''),
            'recipient_name' => (string) $parcel['recipient_name'],
            'recipient_phone' => (string) $parcel['recipient_phone'],
            'recipient_address' => (string) $parcel['recipient_address'],
            'recipient_city' => $city,
            'recipient_zone' => $zone,
            'delivery_type' => (int) ($credentials['delivery_type'] ?? 48),
            'item_type' => (int) ($credentials['item_type'] ?? 2),
            'special_instruction' => (string) ($parcel['note'] ?? ''),
            'item_quantity' => max(1, (int) ($parcel['item_quantity'] ?? 1)),
            'item_weight' => max(0.1, (float) ($parcel['weight'] ?? 0.5)),
            'amount_to_collect' => (int) round((float) ($parcel['cod_amount'] ?? 0)),
            'item_description' => (string) ($parcel['item_description'] ?? ''),
        ];
        if ($area > 0) {
            $payload['recipient_area'] = $area;
        }

        if ($payload['store_id'] <= 0) {
            return ['ok' => false, 'message' => 'Pathao pickup store ID is missing — add it under Courier Management → Couriers → Pathao → Configure.', 'request' => ['action' => 'issue-token'], 'http_status' => $auth['http_status']];
        }
        if ($zone <= 0) {
            return ['ok' => false, 'message' => 'Pathao recipient zone ID is missing — set a default zone (or fill the Zone ID on the booking form).', 'request' => $payload, 'http_status' => null];
        }

        try {
            $res = Http::timeout(25)->acceptJson()->asJson()->withToken($auth['token'])
                ->post($this->baseUrl($credentials, $mode).'/aladdin/api/v1/orders', $payload);
        } catch (\Throwable $e) {
            return ['ok' => false, 'message' => 'Could not reach Pathao: '.$e->getMessage(), 'request' => $payload, 'http_status' => null];
        }

        $json = $res->json();
        $data = is_array($json) ? ($json['data'] ?? null) : null;
        $consignmentId = is_array($data) ? ($data['consignment_id'] ?? null) : null;

        if ($res->successful() && $consignmentId) {
            return [
                'ok' => true,
                'message' => (string) ($json['message'] ?? 'Parcel booked with Pathao.'),
                'tracking_code' => (string) $consignmentId,
                'consignment_id' => (string) $consignmentId,
                'courier_status' => (string) ($data['order_status'] ?? 'Pending'),
                'http_status' => $res->status(),
                'request' => $payload,
                'response' => $json,
            ];
        }

        $error = 'Pathao booking failed (HTTP '.$res->status().').';
        if (is_array($json)) {
            $message = $json['message'] ?? null;
            if (is_string($message) && $message !== '') {
                $error = $message;
            }
            if (! empty($json['errors']) && is_array($json['errors'])) {
                $flat = [];
                array_walk_recursive($json['errors'], function ($v, $k) use (&$flat) {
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
        $auth = $this->token($credentials, $mode);
        if (! $auth['ok']) {
            return ['ok' => false, 'message' => $auth['message'], 'http_status' => $auth['http_status']];
        }

        $id = (string) ($consignment['consignment_id'] ?: $consignment['tracking_code'] ?: '');
        if ($id === '') {
            return ['ok' => false, 'message' => 'No Pathao consignment id is stored on this consignment.', 'http_status' => null];
        }

        try {
            $res = Http::timeout(20)->acceptJson()->withToken($auth['token'])
                ->get($this->baseUrl($credentials, $mode).'/aladdin/api/v1/orders/'.rawurlencode($id).'/info');
        } catch (\Throwable $e) {
            return ['ok' => false, 'message' => 'Could not reach Pathao: '.$e->getMessage(), 'http_status' => null];
        }

        $json = $res->json();
        $data = is_array($json) ? ($json['data'] ?? null) : null;
        $status = is_array($data) ? ($data['order_status'] ?? null) : null;

        if ($res->successful() && $status !== null) {
            return ['ok' => true, 'message' => 'Pathao status: '.$status, 'courier_status' => (string) $status, 'http_status' => $res->status(), 'response' => $json];
        }

        $message = is_array($json) ? (string) ($json['message'] ?? 'Pathao tracking failed.') : 'Pathao tracking failed (HTTP '.$res->status().').';

        return ['ok' => false, 'message' => Str::limit($message, 300), 'http_status' => $res->status(), 'response' => $json];
    }
}
