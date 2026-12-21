<?php

namespace App\Services\Payments\Contracts;

use App\Models\Order;
use App\Models\Payment;
use App\Services\Payments\PaymentResult;
use Illuminate\Http\Request;

/**
 * Contract for hosted-checkout payment drivers (Phase 11B, §2.4).
 *
 * Every callback (success / fail / cancel / ipn) receives the Payment resolved from the
 * request (by our transaction_id — see PaymentService::verifyCallback) and returns a
 * PaymentResult; PaymentService decides how the result is persisted (markPaid / markFailed / …).
 */
interface GatewayDriver
{
    /**
     * Credential fields shown in Settings → Payment Gateways.
     *
     * @return array<int, array{key: string, label: string, type: string, hint?: string}>
     *         type: text | secret | textarea
     */
    public function fields(): array;

    /**
     * Start a payment at the gateway. Return the URL the customer must be redirected to.
     * $config = saved credentials + ['_mode' => 'sandbox'|'live'].
     *
     * @param array<string, mixed> $config
     * @throws \App\Services\Payments\PaymentException when the gateway is not configured or rejects the request
     */
    public function initiate(Order $order, Payment $payment, array $config): string;

    /** @param array<string, mixed> $config */
    public function handleSuccess(Request $request, Payment $payment, array $config): PaymentResult;

    /** @param array<string, mixed> $config */
    public function handleFail(Request $request, Payment $payment, array $config): PaymentResult;

    /** @param array<string, mixed> $config */
    public function handleCancel(Request $request, Payment $payment, array $config): PaymentResult;

    /** @param array<string, mixed> $config */
    public function handleIpn(Request $request, Payment $payment, array $config): PaymentResult;

    /**
     * Pull our transaction_id out of a callback that does not carry it in the query string
     * (e.g. a JSON webhook). Return null to fall back to request parameters.
     */
    public function resolveTransactionId(Request $request): ?string;

    /**
     * Quick credential / connectivity check for the "Test" button.
     *
     * @param array<string, mixed> $config
     * @return array{ok: bool, message: string}
     */
    public function test(array $config): array;
}
