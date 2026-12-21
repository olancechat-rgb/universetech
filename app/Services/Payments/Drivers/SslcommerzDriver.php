<?php

namespace App\Services\Payments\Drivers;

use App\Models\Order;
use App\Models\Payment;
use App\Services\Payments\Contracts\GatewayDriver;
use App\Services\Payments\PaymentException;
use App\Services\Payments\PaymentResult;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

/**
 * SSLCommerz Hosted Checkout (sandbox: sandbox.sslcommerz.com, live: securepay.sslcommerz.com).
 *
 * initiate → POST /gwprocess/v4/api.php → GatewayPageURL redirect.
 * success  → validator/api/validationserverAPI.php?val_id=… confirms VALID/VALIDATED + amount.
 * IPN      → same validation (idempotent; the callback URL carries our transaction_id as ?tid=).
 */
class SslcommerzDriver implements GatewayDriver
{
    public function fields(): array
    {
        return [
            ['key' => 'store_id', 'label' => 'Store ID', 'type' => 'text', 'hint' => 'SSLCommerz store_id (sandbox values start with testbox).'],
            ['key' => 'store_passwd', 'label' => 'Store Password', 'type' => 'secret', 'hint' => 'SSLCommerz store password.'],
        ];
    }

    public function initiate(Order $order, Payment $payment, array $config): string
    {
        $storeId = trim((string) ($config['store_id'] ?? ''));
        $storePass = trim((string) ($config['store_passwd'] ?? ''));
        if ($storeId === '' || $storePass === '') {
            throw new PaymentException('SSLCommerz is not configured yet — add the Store ID and Store Password in Settings → Payment Gateways.');
        }

        $callback = fn (string $action): string => route('public.payment.callback', ['gateway' => 'sslcommerz', 'action' => $action]).'?tid='.urlencode((string) $payment->transaction_id);

        $payload = [
            'store_id' => $storeId,
            'store_passwd' => $storePass,
            'total_amount' => number_format((float) $payment->amount, 2, '.', ''),
            'currency' => 'BDT',
            'tran_id' => $payment->transaction_id,
            'success_url' => $callback('success'),
            'fail_url' => $callback('fail'),
            'cancel_url' => $callback('cancel'),
            'ipn_url' => route('public.payment.callback', ['gateway' => 'sslcommerz', 'action' => 'ipn']),
            'cus_name' => $order->customer_name,
            'cus_email' => $order->customer_email ?: 'no-reply@universetech.com.bd',
            'cus_add1' => $order->ship_address,
            'cus_city' => $order->ship_city,
            'cus_state' => $order->ship_division,
            'cus_postcode' => '1000',
            'cus_country' => 'Bangladesh',
            'cus_phone' => $order->customer_phone,
            'ship_name' => $order->customer_name,
            'ship_add1' => $order->ship_address,
            'ship_city' => $order->ship_city,
            'ship_state' => $order->ship_division,
            'ship_postcode' => '1000',
            'ship_country' => 'Bangladesh',
            'shipping_method' => 'YES',
            'product_name' => 'Order '.$order->order_no,
            'product_category' => 'Ecommerce',
            'product_profile' => 'general',
            'num_of_item' => max(1, $order->items()->count()),
            'value_a' => $order->order_no,
            'value_b' => (string) $payment->id,
        ];

        try {
            $response = Http::asForm()->timeout(25)->post($this->baseUrl($config).'/gwprocess/v4/api.php', $payload);
        } catch (\Throwable $e) {
            throw new PaymentException('Could not reach SSLCommerz — please try again in a moment.');
        }

        $json = $response->json();
        if (is_array($json) && ($json['status'] ?? null) === 'SUCCESS' && ! empty($json['GatewayPageURL'])) {
            $raw = $payment->raw_response ?? [];
            $raw['sessionkey'] = $json['sessionkey'] ?? null;
            $payment->raw_response = $raw;
            $payment->save();

            return (string) $json['GatewayPageURL'];
        }

        $reason = is_array($json) ? ($json['failedreason'] ?? ($json['error'] ?? 'unexpected response')) : 'unexpected response';

        throw new PaymentException('SSLCommerz could not start the payment: '.rtrim((string) $reason, '. ').'.');
    }

    public function handleSuccess(Request $request, Payment $payment, array $config): PaymentResult
    {
        return $this->validate($request, $config);
    }

    public function handleIpn(Request $request, Payment $payment, array $config): PaymentResult
    {
        return $this->validate($request, $config);
    }

    public function handleFail(Request $request, Payment $payment, array $config): PaymentResult
    {
        $raw = $request->all();
        $status = strtoupper((string) ($raw['status'] ?? 'FAILED'));

        return PaymentResult::failed('SSLCommerz reported a failed payment ('.$status.').', $raw);
    }

    public function handleCancel(Request $request, Payment $payment, array $config): PaymentResult
    {
        $raw = $request->all();

        return PaymentResult::cancelled('Payment cancelled at SSLCommerz.', $raw);
    }

    public function resolveTransactionId(Request $request): ?string
    {
        return $request->input('tran_id') ?? $request->query('tid');
    }

    public function test(array $config): array
    {
        $storeId = trim((string) ($config['store_id'] ?? ''));
        $storePass = trim((string) ($config['store_passwd'] ?? ''));
        if ($storeId === '' || $storePass === '') {
            return ['ok' => false, 'message' => 'Store ID and Store Password are required.'];
        }
        if (strlen($storeId) < 6 || strlen($storePass) < 6) {
            return ['ok' => false, 'message' => 'Store ID / Store Password look too short — copy them from the SSLCommerz merchant panel.'];
        }

        return ['ok' => true, 'message' => 'Credentials format looks fine ('.$this->baseUrl($config).'). Live validation happens on the first checkout.'];
    }

    /** Confirm a success/IPN payload through the SSLCommerz validator API. */
    private function validate(Request $request, array $config): PaymentResult
    {
        $raw = $request->all();
        $storeId = trim((string) ($config['store_id'] ?? ''));
        $storePass = trim((string) ($config['store_passwd'] ?? ''));
        $valId = (string) ($request->input('val_id') ?? '');

        if ($valId === '') {
            return PaymentResult::failed('SSLCommerz returned no validation id (val_id).', $raw);
        }

        try {
            $response = Http::timeout(25)->get($this->baseUrl($config).'/validator/api/validationserverAPI.php', [
                'val_id' => $valId,
                'store_id' => $storeId,
                'store_passwd' => $storePass,
                'format' => 'json',
            ]);
            $validator = $response->json();
        } catch (\Throwable $e) {
            return PaymentResult::pending('Could not reach the SSLCommerz validator — the IPN will confirm the payment.', $raw);
        }

        $raw['validator'] = $validator;

        if (! is_array($validator) || ! in_array($validator['status'] ?? '', ['VALID', 'VALIDATED'], true)) {
            $status = is_array($validator) ? ($validator['status'] ?? 'UNKNOWN') : 'UNKNOWN';

            return PaymentResult::failed('SSLCommerz validation failed ('.$status.').', $raw);
        }

        $amount = isset($validator['amount']) ? (float) $validator['amount'] : (isset($raw['amount']) ? (float) $raw['amount'] : null);
        $ref = (string) ($validator['bank_tran_id'] ?? ($raw['bank_tran_id'] ?? $valId));

        return PaymentResult::paid($amount, $raw, 'Confirmed by SSLCommerz ('.($validator['status'] ?? 'VALID').').', $ref);
    }

    private function baseUrl(array $config): string
    {
        return ($config['_mode'] ?? 'sandbox') === 'live'
            ? 'https://securepay.sslcommerz.com'
            : 'https://sandbox.sslcommerz.com';
    }
}
