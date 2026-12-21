<?php

namespace App\Services\Payments\Drivers;

use App\Models\Order;
use App\Models\Payment;
use App\Models\Setting;
use App\Services\Payments\Contracts\GatewayDriver;
use App\Services\Payments\PaymentException;
use App\Services\Payments\PaymentResult;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

/**
 * PayPal Orders v2 — create order → approve (redirect) → capture.
 *
 * Credentials: client_id, client_secret (sandbox or live per gateway mode).
 * Note: PayPal settles in the currencies enabled on the merchant account — the store currency
 * (Settings → Currency) is sent as-is and PayPal's error is shown when it is not supported.
 */
class PaypalDriver implements GatewayDriver
{
    public function fields(): array
    {
        return [
            ['key' => 'client_id', 'label' => 'Client ID', 'type' => 'text', 'hint' => 'PayPal REST app client id.'],
            ['key' => 'client_secret', 'label' => 'Client Secret', 'type' => 'secret', 'hint' => 'PayPal REST app client secret (stored encrypted).'],
        ];
    }

    public function initiate(Order $order, Payment $payment, array $config): string
    {
        $this->assertConfig($config);
        $token = $this->accessToken($config);
        $currency = strtoupper((string) (Setting::get('currency_code', 'BDT') ?: 'BDT'));

        $response = Http::withToken($token)->timeout(25)->post($this->baseUrl($config).'/v2/checkout/orders', [
            'intent' => 'CAPTURE',
            'purchase_units' => [[
                'reference_id' => $order->order_no,
                'custom_id' => $payment->transaction_id,
                'description' => 'Order '.$order->order_no,
                'amount' => [
                    'currency_code' => $currency,
                    'value' => number_format((float) $payment->amount, 2, '.', ''),
                ],
            ]],
            'application_context' => [
                'brand_name' => (string) (Setting::get('site_name', 'Universe Tech') ?: 'Universe Tech'),
                'user_action' => 'PAY_NOW',
                'shipping_preference' => 'NO_SHIPPING',
                'return_url' => route('public.payment.callback', ['gateway' => 'paypal', 'action' => 'success']).'?tid='.urlencode((string) $payment->transaction_id),
                'cancel_url' => route('public.payment.callback', ['gateway' => 'paypal', 'action' => 'cancel']).'?tid='.urlencode((string) $payment->transaction_id),
            ],
        ]);

        $json = $response->json();
        if (is_array($json) && ! empty($json['id'])) {
            $approve = null;
            foreach (($json['links'] ?? []) as $link) {
                if (($link['rel'] ?? null) === 'approve') {
                    $approve = $link['href'] ?? null;
                    break;
                }
            }
            if ($approve) {
                $raw = $payment->raw_response ?? [];
                $raw['paypal_order_id'] = $json['id'];
                $payment->raw_response = $raw;
                $payment->save();

                return (string) $approve;
            }
        }

        $reason = is_array($json)
            ? ($json['details'][0]['description'] ?? ($json['message'] ?? 'unexpected response'))
            : 'unexpected response';

        throw new PaymentException('PayPal could not start the payment: '.$reason.'.');
    }

    public function handleSuccess(Request $request, Payment $payment, array $config): PaymentResult
    {
        $raw = $request->all();
        $paypalOrderId = (string) ($request->query('token') ?? ($payment->raw_response['paypal_order_id'] ?? ''));
        if ($paypalOrderId === '') {
            return PaymentResult::failed('PayPal returned no order token.', $raw);
        }

        $token = $this->accessToken($config);
        try {
            $response = Http::withToken($token)->timeout(25)->withBody('{}', 'application/json')
                ->post($this->baseUrl($config).'/v2/checkout/orders/'.$paypalOrderId.'/capture');
            $json = $response->json();
        } catch (\Throwable $e) {
            return PaymentResult::pending('Could not reach PayPal to capture the order — try again from the payment page.', $raw);
        }

        $raw['capture'] = $json;
        if (is_array($json) && ($json['status'] ?? null) === 'COMPLETED') {
            $capture = $json['purchase_units'][0]['payments']['captures'][0] ?? [];
            $amount = isset($capture['amount']['value']) ? (float) $capture['amount']['value'] : null;
            $ref = (string) ($capture['id'] ?? ($json['id'] ?? $paypalOrderId));

            return PaymentResult::paid($amount, $raw, 'Confirmed by PayPal (captured).', $ref);
        }

        $reason = is_array($json) ? ($json['details'][0]['description'] ?? ($json['message'] ?? 'capture failed')) : 'capture failed';

        return PaymentResult::failed('PayPal could not capture the payment: '.$reason.'.', $raw);
    }

    public function handleFail(Request $request, Payment $payment, array $config): PaymentResult
    {
        return PaymentResult::failed('PayPal reported a failed payment.', $request->all());
    }

    public function handleCancel(Request $request, Payment $payment, array $config): PaymentResult
    {
        return PaymentResult::cancelled('Payment cancelled at PayPal.', $request->all());
    }

    public function handleIpn(Request $request, Payment $payment, array $config): PaymentResult
    {
        $payload = json_decode((string) $request->getContent(), true);
        if (! is_array($payload)) {
            return PaymentResult::pending('PayPal webhook received an empty payload.', []);
        }

        $type = (string) ($payload['event_type'] ?? '');
        $resource = $payload['resource'] ?? [];

        if (in_array($type, ['PAYMENT.CAPTURE.COMPLETED', 'PAYMENT.CAPTURE.COMPLETED.REVERSED'], true) && is_array($resource)) {
            $amount = isset($resource['amount']['value']) ? (float) $resource['amount']['value'] : null;
            $ref = (string) ($resource['id'] ?? '');

            return PaymentResult::paid($amount, $payload, 'Confirmed by PayPal webhook ('.$type.').', $ref);
        }

        return PaymentResult::pending('PayPal webhook '.$type.' — nothing to settle.', $payload);
    }

    public function resolveTransactionId(Request $request): ?string
    {
        $tid = $request->query('tid');
        if ($tid) {
            return (string) $tid;
        }

        $payload = json_decode((string) $request->getContent(), true);
        if (is_array($payload)) {
            $resource = $payload['resource'] ?? [];

            return $resource['custom_id']
                ?? ($resource['purchase_units'][0]['custom_id']
                ?? ($resource['supplementary_data']['related_ids']['order_id'] ?? null));
        }

        return null;
    }

    public function test(array $config): array
    {
        try {
            $this->assertConfig($config);
            $this->accessToken($config);

            return ['ok' => true, 'message' => 'OAuth token received — the credentials work on '.$this->baseUrl($config).'.'];
        } catch (\Throwable $e) {
            return ['ok' => false, 'message' => $e->getMessage()];
        }
    }

    /** @param array<string, mixed> $config */
    private function assertConfig(array $config): void
    {
        if (trim((string) ($config['client_id'] ?? '')) === '' || trim((string) ($config['client_secret'] ?? '')) === '') {
            throw new PaymentException('PayPal is not configured yet — add Client ID and Client Secret in Settings → Payment Gateways.');
        }
    }

    /** @param array<string, mixed> $config */
    private function accessToken(array $config): string
    {
        try {
            $response = Http::asForm()->withBasicAuth((string) $config['client_id'], (string) $config['client_secret'])
                ->timeout(25)->post($this->baseUrl($config).'/v1/oauth2/token', ['grant_type' => 'client_credentials']);
        } catch (\Throwable $e) {
            throw new PaymentException('Could not reach PayPal — please try again in a moment.');
        }

        $json = $response->json();
        if (is_array($json) && ! empty($json['access_token'])) {
            return (string) $json['access_token'];
        }

        $reason = is_array($json) ? ($json['error_description'] ?? ($json['error'] ?? 'token request failed')) : 'token request failed';

        throw new PaymentException('PayPal rejected the credentials: '.$reason.'.');
    }

    private function baseUrl(array $config): string
    {
        return ($config['_mode'] ?? 'sandbox') === 'live'
            ? 'https://api-m.paypal.com'
            : 'https://api-m.sandbox.paypal.com';
    }
}
