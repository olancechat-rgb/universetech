<?php

namespace App\Services\Payments\Drivers;

use App\Models\Order;
use App\Models\Payment;
use App\Services\Payments\Contracts\GatewayDriver;
use App\Services\Payments\PaymentException;
use App\Services\Payments\PaymentResult;
use Illuminate\Http\Request;

/**
 * Nagad merchant API (RSA key based).
 *
 * The full Nagad flow needs the merchant's RSA key pair and the sensitive-data → challenge →
 * complete handshake from Nagad onboarding. This driver stores the credentials, validates the
 * field set and stays clearly disabled until those keys are issued — use "Nagad — Manual" meanwhile.
 */
class NagadPgwDriver implements GatewayDriver
{
    public function fields(): array
    {
        return [
            ['key' => 'merchant_id', 'label' => 'Merchant ID', 'type' => 'text', 'hint' => 'Issued by Nagad merchant onboarding.'],
            ['key' => 'merchant_number', 'label' => 'Merchant Number', 'type' => 'text', 'hint' => 'Nagad merchant wallet number.'],
            ['key' => 'public_key', 'label' => 'Nagad Public Key', 'type' => 'textarea', 'hint' => 'PEM public key issued by Nagad.'],
            ['key' => 'private_key', 'label' => 'Merchant Private Key', 'type' => 'textarea', 'hint' => 'Your RSA private key (PEM) — stored encrypted.'],
        ];
    }

    public function initiate(Order $order, Payment $payment, array $config): string
    {
        if (! $this->complete($config)) {
            throw new PaymentException('Nagad PGW is not configured yet — add Merchant ID, Merchant Number and the RSA keys in Settings → Payment Gateways.');
        }

        throw new PaymentException('Nagad PGW is not live yet: the RSA handshake goes live once Nagad issues the merchant keys. Please use "Nagad — Manual" for now.');
    }

    public function handleSuccess(Request $request, Payment $payment, array $config): PaymentResult
    {
        return PaymentResult::failed('Nagad PGW is not active yet — the payment could not be verified.', $request->all());
    }

    public function handleFail(Request $request, Payment $payment, array $config): PaymentResult
    {
        return PaymentResult::failed('Nagad reported a failed payment.', $request->all());
    }

    public function handleCancel(Request $request, Payment $payment, array $config): PaymentResult
    {
        return PaymentResult::cancelled('Payment cancelled at Nagad.', $request->all());
    }

    public function handleIpn(Request $request, Payment $payment, array $config): PaymentResult
    {
        return PaymentResult::pending('Nagad IPN received — not processed by the current driver.', $request->all());
    }

    public function resolveTransactionId(Request $request): ?string
    {
        return $request->query('tid');
    }

    public function test(array $config): array
    {
        if (! $this->complete($config)) {
            return ['ok' => false, 'message' => 'Merchant ID, Merchant Number, public key and private key are all required.'];
        }

        return ['ok' => true, 'message' => 'Fields look complete — the full Nagad RSA flow is pending merchant onboarding; keep this gateway disabled until then.'];
    }

    /** @param array<string, mixed> $config */
    private function complete(array $config): bool
    {
        foreach (['merchant_id', 'merchant_number', 'public_key', 'private_key'] as $key) {
            if (trim((string) ($config[$key] ?? '')) === '') {
                return false;
            }
        }

        return true;
    }
}
