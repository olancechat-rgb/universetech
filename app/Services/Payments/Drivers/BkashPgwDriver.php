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
 * bKash PGW — Tokenized Checkout (v1.2.0-beta).
 *
 * grant token → create payment → redirect to bkashURL → callback → execute payment → Completed.
 * Credentials: app_key, app_secret, username, password (sandbox or live per gateway mode).
 */
class BkashPgwDriver implements GatewayDriver
{
    public function fields(): array
    {
        return [
            ['key' => 'app_key', 'label' => 'App Key', 'type' => 'text', 'hint' => 'bKash merchant app_key.'],
            ['key' => 'app_secret', 'label' => 'App Secret', 'type' => 'secret', 'hint' => 'bKash merchant app_secret.'],
            ['key' => 'username', 'label' => 'Username', 'type' => 'text', 'hint' => 'bKash PGW API username.'],
            ['key' => 'password', 'label' => 'Password', 'type' => 'secret', 'hint' => 'bKash PGW API password.'],
        ];
    }

    public function initiate(Order $order, Payment $payment, array $config): string
    {
        $this->assertConfig($config);
        $token = $this->grantToken($config);

        $response = Http::withHeaders([
            'Authorization' => $token,
            'X-APP-Key' => $config['app_key'],
        ])->timeout(25)->post($this->baseUrl($config).'/tokenized/checkout/create', [
            'amount' => number_format((float) $payment->amount, 2, '.', ''),
            'currency' => 'BDT',
            'intent' => 'sale',
            'merchantInvoiceNumber' => $payment->transaction_id,
            'callbackURL' => route('public.payment.callback', ['gateway' => 'bkash_pgw', 'action' => 'success']).'?tid='.urlencode((string) $payment->transaction_id),
        ]);

        $json = $response->json();
        if (is_array($json) && ! empty($json['bkashURL']) && ! empty($json['paymentID'])) {
            $raw = $payment->raw_response ?? [];
            $raw['payment_id'] = $json['paymentID'];
            $payment->raw_response = $raw;
            $payment->save();

            return (string) $json['bkashURL'];
        }

        $reason = is_array($json) ? ($json['statusMessage'] ?? ($json['errorMessage'] ?? 'unexpected response')) : 'unexpected response';

        throw new PaymentException('bKash could not create the payment: '.$reason.'.');
    }

    public function handleSuccess(Request $request, Payment $payment, array $config): PaymentResult
    {
        $raw = $request->all();
        $status = strtolower((string) ($raw['status'] ?? ''));
        $paymentId = (string) ($raw['paymentID'] ?? (($payment->raw_response['payment_id'] ?? '')));

        if ($status !== '' && $status !== 'success') {
            return $status === 'cancel'
                ? PaymentResult::cancelled('Payment cancelled at bKash.', $raw)
                : PaymentResult::failed('bKash reported a failed payment ('.($raw['statusMessage'] ?? $status).').', $raw);
        }
        if ($paymentId === '') {
            return PaymentResult::failed('bKash callback did not include a paymentID.', $raw);
        }

        $token = $this->grantToken($config);
        $response = Http::withHeaders([
            'Authorization' => $token,
            'X-APP-Key' => $config['app_key'],
        ])->timeout(25)->post($this->baseUrl($config).'/tokenized/checkout/execute/'.$paymentId, []);

        $json = $response->json();
        $raw['execute'] = $json;

        if (is_array($json) && strtolower((string) ($json['status'] ?? '')) === 'completed') {
            $amount = isset($json['amount']) ? (float) $json['amount'] : null;

            return PaymentResult::paid($amount, $raw, 'Confirmed by bKash ('.($json['trxID'] ?? $paymentId).').', (string) ($json['trxID'] ?? $paymentId));
        }

        $reason = is_array($json) ? ($json['statusMessage'] ?? ($json['errorMessage'] ?? 'execute failed')) : 'execute failed';

        return PaymentResult::failed('bKash could not execute the payment: '.$reason.'.', $raw);
    }

    public function handleIpn(Request $request, Payment $payment, array $config): PaymentResult
    {
        // Tokenized Checkout has no separate IPN body — re-run the execute/confirm path (idempotent).
        return $this->handleSuccess($request, $payment, $config);
    }

    public function handleFail(Request $request, Payment $payment, array $config): PaymentResult
    {
        $raw = $request->all();

        return PaymentResult::failed('bKash reported a failed payment ('.($raw['statusMessage'] ?? ($raw['status'] ?? 'failure')).').', $raw);
    }

    public function handleCancel(Request $request, Payment $payment, array $config): PaymentResult
    {
        return PaymentResult::cancelled('Payment cancelled at bKash.', $request->all());
    }

    public function resolveTransactionId(Request $request): ?string
    {
        return $request->query('tid');
    }

    public function test(array $config): array
    {
        try {
            $this->assertConfig($config);
            $this->grantToken($config);

            return ['ok' => true, 'message' => 'Token grant succeeded — the credentials work on '.$this->baseUrl($config).'.'];
        } catch (\Throwable $e) {
            return ['ok' => false, 'message' => $e->getMessage()];
        }
    }

    /** @param array<string, mixed> $config */
    private function assertConfig(array $config): void
    {
        foreach (['app_key', 'app_secret', 'username', 'password'] as $key) {
            if (trim((string) ($config[$key] ?? '')) === '') {
                throw new PaymentException('bKash PGW is not configured yet — add App Key, App Secret, Username and Password in Settings → Payment Gateways.');
            }
        }
    }

    /** @param array<string, mixed> $config */
    private function grantToken(array $config): string
    {
        try {
            $response = Http::withHeaders([
                'username' => $config['username'],
                'password' => $config['password'],
            ])->timeout(25)->post($this->baseUrl($config).'/tokenized/checkout/token/grant', [
                'app_key' => $config['app_key'],
                'app_secret' => $config['app_secret'],
            ]);
        } catch (\Throwable $e) {
            throw new PaymentException('Could not reach bKash — please try again in a moment.');
        }

        $json = $response->json();
        if (is_array($json) && ! empty($json['id_token'])) {
            return (string) $json['id_token'];
        }

        $reason = is_array($json) ? ($json['statusMessage'] ?? ($json['errorMessage'] ?? 'token grant failed')) : 'token grant failed';

        throw new PaymentException('bKash rejected the credentials: '.$reason.'.');
    }

    private function baseUrl(array $config): string
    {
        return ($config['_mode'] ?? 'sandbox') === 'live'
            ? 'https://tokenized.pay.bka.sh/v1.2.0-beta'
            : 'https://tokenized.sandbox.bka.sh/v1.2.0-beta';
    }
}
