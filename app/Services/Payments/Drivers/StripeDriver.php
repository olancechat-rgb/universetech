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
 * Stripe Checkout Sessions.
 *
 * initiate → POST /v1/checkout/sessions → redirect to session.url.
 * success  → GET /v1/checkout/sessions/{CHECKOUT_SESSION_ID} → payment_status = paid.
 * webhook  → checkout.session.completed (JSON body, client_reference_id = our transaction_id).
 */
class StripeDriver implements GatewayDriver
{
    private const API = 'https://api.stripe.com/v1';

    public function fields(): array
    {
        return [
            ['key' => 'publishable_key', 'label' => 'Publishable Key', 'type' => 'text', 'hint' => 'pk_test_… or pk_live_…'],
            ['key' => 'secret_key', 'label' => 'Secret Key', 'type' => 'secret', 'hint' => 'sk_test_… or sk_live_… (stored encrypted).'],
            ['key' => 'webhook_secret', 'label' => 'Webhook Signing Secret', 'type' => 'secret', 'hint' => 'Optional — whsec_… for the /payment/stripe/ipn webhook.'],
        ];
    }

    public function initiate(Order $order, Payment $payment, array $config): string
    {
        $secret = $this->secret($config);

        $currency = strtoupper((string) (Setting::get('currency_code', 'BDT') ?: 'BDT'));
        $payload = [
            'mode' => 'payment',
            'success_url' => route('public.payment.callback', ['gateway' => 'stripe', 'action' => 'success']).'?tid='.urlencode((string) $payment->transaction_id).'&session_id={CHECKOUT_SESSION_ID}',
            'cancel_url' => route('public.payment.callback', ['gateway' => 'stripe', 'action' => 'cancel']).'?tid='.urlencode((string) $payment->transaction_id),
            'client_reference_id' => $payment->transaction_id,
            'line_items[0][price_data][currency]' => strtolower($currency),
            'line_items[0][price_data][product_data][name]' => 'Order '.$order->order_no,
            'line_items[0][price_data][unit_amount]' => (int) round((float) $payment->amount * 100),
            'line_items[0][quantity]' => 1,
            'metadata[transaction_id]' => $payment->transaction_id,
            'metadata[payment_id]' => (string) $payment->id,
        ];
        if ($order->customer_email) {
            $payload['customer_email'] = $order->customer_email;
        }

        try {
            $response = Http::withToken($secret)->asForm()->timeout(25)->post(self::API.'/checkout/sessions', $payload);
        } catch (\Throwable $e) {
            throw new PaymentException('Could not reach Stripe — please try again in a moment.');
        }

        $json = $response->json();
        if (is_array($json) && ! empty($json['url'])) {
            $raw = $payment->raw_response ?? [];
            $raw['session_id'] = $json['id'] ?? null;
            $payment->raw_response = $raw;
            $payment->save();

            return (string) $json['url'];
        }

        $reason = is_array($json) ? ($json['error']['message'] ?? 'unexpected response') : 'unexpected response';

        throw new PaymentException('Stripe could not start the payment: '.$reason.'.');
    }

    public function handleSuccess(Request $request, Payment $payment, array $config): PaymentResult
    {
        $secret = $this->secret($config);
        $sessionId = (string) ($request->query('session_id') ?? ($payment->raw_response['session_id'] ?? ''));
        if ($sessionId === '') {
            return PaymentResult::failed('Stripe returned no checkout session id.', $request->all());
        }

        try {
            $json = Http::withToken($secret)->timeout(25)->get(self::API.'/checkout/sessions/'.$sessionId)->json();
        } catch (\Throwable $e) {
            return PaymentResult::pending('Could not reach Stripe to confirm the session — the webhook will complete it.', $request->all());
        }

        if (! is_array($json)) {
            return PaymentResult::failed('Stripe returned an unreadable session response.', $request->all());
        }
        if (($json['payment_status'] ?? null) === 'paid') {
            $amount = isset($json['amount_total']) ? ((float) $json['amount_total']) / 100 : null;
            $ref = (string) ($json['payment_intent'] ?? $sessionId);

            return PaymentResult::paid($amount, ['session' => $json], 'Confirmed by Stripe Checkout.', $ref);
        }

        return PaymentResult::pending('Stripe checkout status: '.($json['payment_status'] ?? 'unknown').'.', ['session' => $json]);
    }

    public function handleFail(Request $request, Payment $payment, array $config): PaymentResult
    {
        return PaymentResult::failed('Stripe reported a failed payment.', $request->all());
    }

    public function handleCancel(Request $request, Payment $payment, array $config): PaymentResult
    {
        return PaymentResult::cancelled('Payment cancelled at Stripe Checkout.', $request->all());
    }

    public function handleIpn(Request $request, Payment $payment, array $config): PaymentResult
    {
        $payload = json_decode((string) $request->getContent(), true);
        if (! is_array($payload)) {
            return PaymentResult::pending('Stripe webhook received an empty payload.', []);
        }

        $type = (string) ($payload['type'] ?? '');
        $object = $payload['data']['object'] ?? [];

        if ($type === 'checkout.session.completed' && is_array($object)) {
            if (($object['payment_status'] ?? null) === 'paid') {
                $amount = isset($object['amount_total']) ? ((float) $object['amount_total']) / 100 : null;
                $ref = (string) ($object['payment_intent'] ?? ($object['id'] ?? ''));

                return PaymentResult::paid($amount, $payload, 'Confirmed by Stripe webhook (checkout.session.completed).', $ref);
            }

            return PaymentResult::pending('Stripe session completed but payment status is '.($object['payment_status'] ?? 'unknown').'.', $payload);
        }

        if (in_array($type, ['payment_intent.succeeded', 'charge.succeeded'], true) && is_array($object)) {
            $amount = isset($object['amount_received']) ? ((float) $object['amount_received']) / 100 : (isset($object['amount']) ? ((float) $object['amount']) / 100 : null);

            return PaymentResult::paid($amount, $payload, 'Confirmed by Stripe webhook ('.$type.').', (string) ($object['id'] ?? ''));
        }

        return PaymentResult::pending('Stripe webhook '.$type.' — nothing to settle.', $payload);
    }

    public function resolveTransactionId(Request $request): ?string
    {
        $payload = json_decode((string) $request->getContent(), true);
        if (is_array($payload)) {
            $object = $payload['data']['object'] ?? [];

            return $object['client_reference_id'] ?? ($object['metadata']['transaction_id'] ?? null);
        }

        return $request->query('tid');
    }

    public function test(array $config): array
    {
        try {
            $secret = $this->secret($config);
            $response = Http::withToken($secret)->timeout(25)->get(self::API.'/balance');
            if ($response->successful()) {
                return ['ok' => true, 'message' => 'Connected to Stripe — the secret key works.'];
            }
            $message = $response->json('error.message') ?? ('HTTP '.$response->status());

            return ['ok' => false, 'message' => 'Stripe rejected the request: '.$message];
        } catch (\Throwable $e) {
            return ['ok' => false, 'message' => $e->getMessage()];
        }
    }

    /** @param array<string, mixed> $config */
    private function secret(array $config): string
    {
        $secret = trim((string) ($config['secret_key'] ?? ''));
        if ($secret === '') {
            throw new PaymentException('Stripe is not configured yet — add the Secret Key in Settings → Payment Gateways.');
        }

        return $secret;
    }
}
