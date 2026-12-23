<?php

namespace App\Services\Payments;

use App\Models\Order;
use App\Models\OrderStatusLog;
use App\Models\Payment;
use App\Models\PaymentGateway;
use App\Models\Setting;
use App\Services\OrderStatusService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * PaymentService (Phase 11B, §2.4) — the single door for payment state changes.
 *
 *   open()            initial pending payment record created by OrderService when an order is placed
 *   initiate()        start (or restart) a hosted-checkout payment → gateway redirect URL
 *   submitManual()    customer submits sender number + TrxID + screenshot → awaiting_verification
 *   approveManual()   admin approves → markPaid()
 *   rejectManual()    admin rejects → markFailed()
 *   markPaid()        idempotent: payment paid, order paid, status log, optional auto-confirm of the order
 *   markFailed()      pending/awaiting → failed (gateway failure / rejected manual payment)
 *   markCancelled()   pending/awaiting → cancelled (user cancelled / superseded attempt)
 *   refund()          paid → refunded + order refunded
 *   verifyCallback()  success / fail / cancel / ipn → driver → persist result (idempotent)
 *   recordOffline()   admin "Mark as Paid" manual entry on the order detail page
 */
class PaymentService
{
    public function __construct(private readonly OrderStatusService $statuses)
    {
    }

    /* ------------------------------------------------------------------ lookups */

    public function gateway(string $code): ?PaymentGateway
    {
        return PaymentGateway::query()->where('code', $code)->first();
    }

    public function enabledGateway(string $code): ?PaymentGateway
    {
        return PaymentGateway::query()->where('code', $code)->where('is_enabled', true)->first();
    }

    public function label(?string $code): string
    {
        return PaymentGateway::label($code);
    }

    /** Outstanding (not yet paid) amount on an order. */
    public function outstanding(Order $order): float
    {
        if ($order->payment_status === Order::PAYMENT_PAID) {
            return 0.0;
        }
        $paid = (float) Payment::query()->where('order_id', $order->id)->where('status', Payment::STATUS_PAID)->sum('amount');

        return max(0.0, round((float) $order->total - $paid, 2));
    }

    /** @throws PaymentException when the order can no longer be paid */
    public function assertPayable(Order $order): void
    {
        if ($order->payment_status === Order::PAYMENT_PAID) {
            throw new PaymentException('This order is already paid — nothing left to pay.');
        }
        if ($this->statuses->badge($order->status)['state_group'] === 'cancelled') {
            throw new PaymentException('This order was cancelled — payment is no longer needed.');
        }
    }

    /* ------------------------------------------------------------------ initiation */

    /**
     * Initial pending payment record written inside OrderService::place().
     * cod → pending cash record · manual → pending record the customer submits on /pay/{orderNo}
     * · gateway → pending record with transaction_id {order_no}-1 (retries get -2, -3 …).
     */
    public function open(Order $order, PaymentGateway $gateway): Payment
    {
        $note = match (true) {
            $gateway->isCod() => 'Collect from customer on delivery',
            $gateway->isManual() => 'Awaiting manual payment — '.$gateway->name,
            default => 'Awaiting '.$gateway->name.' payment',
        };

        return Payment::query()->create([
            'order_id' => $order->id,
            'method' => $gateway->code,
            'gateway_code' => $gateway->code,
            'transaction_id' => $gateway->isGateway() ? $order->order_no.'-1' : null,
            'amount' => $order->total,
            'status' => Payment::STATUS_PENDING,
            'note' => $note,
        ]);
    }

    /**
     * Start a hosted-checkout payment for the order. Creates a new payment attempt
     * (transaction_id = {order_no}-{attempt}) and asks the driver for the redirect URL.
     *
     * @throws PaymentException
     */
    public function initiate(Order $order, string $gatewayCode): string
    {
        $gateway = $this->gateway($gatewayCode);
        if (! $gateway || ! $gateway->isGateway()) {
            throw new PaymentException('That online payment gateway is not available.');
        }
        if (! $gateway->is_enabled) {
            throw new PaymentException($gateway->name.' is currently disabled — please choose another payment method.');
        }
        $driver = $gateway->driver();
        if (! $driver) {
            throw new PaymentException($gateway->name.' has no driver installed.');
        }
        $this->assertPayable($order);

        $attempt = Payment::query()->where('order_id', $order->id)->where('gateway_code', $gateway->code)->count() + 1;
        $payment = Payment::query()->create([
            'order_id' => $order->id,
            'method' => $gateway->code,
            'gateway_code' => $gateway->code,
            'transaction_id' => $order->order_no.'-'.$attempt,
            'amount' => $order->total,
            'status' => Payment::STATUS_PENDING,
            'note' => 'Awaiting '.$gateway->name.' payment',
        ]);

        try {
            $url = $driver->initiate($order, $payment, $gateway->driverConfig());
        } catch (PaymentException $e) {
            $this->markFailed($payment, $e->getMessage(), 'gateway');

            throw $e;
        } catch (\Throwable $e) {
            Log::warning('Payment initiate failed [' . $gateway->code . ']: ' . $e->getMessage());
            $this->markFailed($payment, 'Gateway error: '.$e->getMessage(), 'gateway');

            throw new PaymentException($gateway->name.' could not start the payment — please try again.');
        }

        return $url;
    }

    /* ------------------------------------------------------------------ manual payments */

    /**
     * Customer submits the manual payment info (sender number, TrxID, optional screenshot).
     *
     * @param array{gateway_code?: string, sender_number: string, transaction_id: string, screenshot?: \Illuminate\Http\UploadedFile|null} $data
     * @throws PaymentException
     */
    public function submitManual(Order $order, array $data): Payment
    {
        $code = (string) ($data['gateway_code'] ?? $order->payment_method);
        $gateway = $this->gateway($code);
        if (! $gateway || ! $gateway->isManual()) {
            throw new PaymentException('That manual payment method is not available.');
        }
        if (! $gateway->is_enabled) {
            throw new PaymentException($gateway->name.' is currently disabled — please choose another payment method.');
        }
        $this->assertPayable($order);

        $already = Payment::query()
            ->where('order_id', $order->id)
            ->where('gateway_code', $gateway->code)
            ->where('status', Payment::STATUS_AWAITING)
            ->exists();
        if ($already) {
            throw new PaymentException('Your payment information is already waiting for verification — no need to submit it twice.');
        }

        $payment = Payment::query()
            ->where('order_id', $order->id)
            ->where('gateway_code', $gateway->code)
            ->where('status', Payment::STATUS_PENDING)
            ->latest('id')
            ->first();

        if (! $payment) {
            $payment = Payment::query()->create([
                'order_id' => $order->id,
                'method' => $gateway->code,
                'gateway_code' => $gateway->code,
                'amount' => $order->total,
                'status' => Payment::STATUS_PENDING,
                'note' => 'Awaiting manual payment — '.$gateway->name,
            ]);
        }

        $payment->fill([
            'sender_number' => trim((string) $data['sender_number']),
            'transaction_id' => trim((string) $data['transaction_id']),
            'status' => Payment::STATUS_AWAITING,
            'note' => 'Manual payment submitted — awaiting verification.',
        ]);

        if (! empty($data['screenshot'])) {
            $payment->screenshot_path = $data['screenshot']->store('payment-screenshots', 'local');
        }

        $payment->save();

        return $payment;
    }

    public function approveManual(Payment $payment, ?string $note = null, ?int $adminId = null): bool
    {
        return $this->markPaid($payment, 'admin', $adminId ?? auth('admin')->id(), $note ?: null);
    }

    public function rejectManual(Payment $payment, string $note, ?int $adminId = null): bool
    {
        return $this->markFailed($payment, 'Rejected: '.$note, 'admin', $adminId ?? auth('admin')->id());
    }

    /* ------------------------------------------------------------------ state transitions */

    /**
     * Mark a payment as paid (idempotent). Sets paid_at / verified_by / verified_at, the order's
     * payment_status = paid, cancels superseded open attempts, writes a "Payment confirmed" status
     * log and — when payments.auto_confirm_on_paid is on — confirms a still-pending order.
     */
    public function markPaid(Payment $payment, string $actorType = 'system', ?int $actorId = null, ?string $note = null, ?string $gatewayRef = null): bool
    {
        $payment->refresh();
        if ($payment->status === Payment::STATUS_PAID) {
            return false;
        }

        $autoConfirm = false;

        DB::transaction(function () use ($payment, $actorType, $actorId, $note, $gatewayRef, &$autoConfirm): void {
            $payment->status = Payment::STATUS_PAID;
            $payment->paid_at = $payment->paid_at ?? now();
            $payment->verified_at = now();
            if ($actorType === 'admin' && $actorId) {
                $payment->verified_by = $actorId;
            }
            if ($note !== null && $note !== '') {
                $payment->note = $note;
            }
            if ($gatewayRef !== null && $gatewayRef !== '') {
                $payment->reference = $gatewayRef;
            }
            $payment->save();

            // Other open attempts for this order are dead — one payment settles the order.
            Payment::query()
                ->where('order_id', $payment->order_id)
                ->where('id', '!=', $payment->id)
                ->whereIn('status', [Payment::STATUS_PENDING, Payment::STATUS_AWAITING, Payment::STATUS_FAILED])
                ->update([
                    'status' => Payment::STATUS_CANCELLED,
                    'note' => 'Superseded — payment #'.$payment->id.' was confirmed.',
                ]);

            $order = Order::query()->find($payment->order_id);
            if (! $order) {
                return;
            }

            $order->payment_status = Order::PAYMENT_PAID;
            $order->save();

            OrderStatusLog::query()->create([
                'order_id' => $order->id,
                'status' => $order->status,
                'note' => 'Payment confirmed — '.($note ?: PaymentGateway::label($payment->gateway_code ?: $payment->method)).' ('.($payment->gateway_code ?: $payment->method).')',
                'actor_type' => $actorType,
                'actor_id' => $actorId,
            ]);

            $autoConfirm = (string) Setting::get('payments.auto_confirm_on_paid', '0') === '1';
        });

        // Accounts (Phase 14) — Dr Cash (COD) / Bank, Cr Accounts Receivable. Idempotent per order.
        $paidOrder = Order::query()->find($payment->order_id);
        if ($paidOrder) {
            app(\App\Services\Accounts\LedgerService::class)->auto('order_paid', ['payment' => $payment, 'order' => $paidOrder]);

            // Phase 22C — "payment received" SMS + email through the Mail & SMS centre.
            try {
                app(\App\Services\Messaging\NotificationService::class)->paymentReceived($paidOrder, $payment);
            } catch (\Throwable $e) {
                Log::warning('Payment received notification failed: '.$e->getMessage());
            }
        }

        if ($autoConfirm) {
            $order = Order::query()->find($payment->order_id);
            if ($order && $order->status === Order::STATUS_PENDING) {
                try {
                    $this->statuses->change($order, 'confirmed', 'Payment confirmed — order auto-confirmed.', 'system', null);
                } catch (\Throwable $e) {
                    Log::warning('Auto-confirm after payment failed: '.$e->getMessage());
                }
            }
        }

        return true;
    }

    /** pending / awaiting / failed → failed. Paid or refunded payments are never failed. */
    public function markFailed(Payment $payment, string $note, string $actorType = 'system', ?int $actorId = null): bool
    {
        $payment->refresh();
        if (in_array($payment->status, [Payment::STATUS_PAID, Payment::STATUS_REFUNDED, Payment::STATUS_CANCELLED], true)) {
            return false;
        }

        $payment->status = Payment::STATUS_FAILED;
        $payment->note = $note !== '' ? $note : $payment->note;
        $payment->save();

        return true;
    }

    /** pending / awaiting / failed → cancelled (gateway cancel or superseded attempt). */
    public function markCancelled(Payment $payment, ?string $note = null): bool
    {
        $payment->refresh();
        if (! in_array($payment->status, [Payment::STATUS_PENDING, Payment::STATUS_AWAITING, Payment::STATUS_FAILED], true)) {
            return false;
        }

        $payment->status = Payment::STATUS_CANCELLED;
        if ($note !== null && $note !== '') {
            $payment->note = $note;
        }
        $payment->save();

        return true;
    }

    /**
     * paid → refunded; the order becomes payment_status = refunded when no other paid payment remains.
     */
    public function refund(Payment $payment, ?float $amount = null, ?string $note = null, string $actorType = 'system', ?int $actorId = null): bool
    {
        $payment->refresh();
        if ($payment->status !== Payment::STATUS_PAID) {
            return false;
        }

        $payment->status = Payment::STATUS_REFUNDED;
        if ($note !== null && $note !== '') {
            $payment->note = $note;
        }
        $raw = $payment->raw_response ?? [];
        $raw['refund'] = [
            'at' => now()->toDateTimeString(),
            'amount' => $amount ?? (float) $payment->amount,
            'by' => $actorType,
            'actor_id' => $actorId,
        ];
        $payment->raw_response = $raw;
        $payment->save();

        $stillPaid = Payment::query()
            ->where('order_id', $payment->order_id)
            ->where('id', '!=', $payment->id)
            ->where('status', Payment::STATUS_PAID)
            ->exists();

        if (! $stillPaid) {
            $order = Order::query()->find($payment->order_id);
            if ($order) {
                $order->payment_status = Order::PAYMENT_REFUNDED;
                $order->save();
            }
        }

        // Accounts (Phase 14) — DR Sales Return (or AR if not yet delivered), Cr Cash / Bank.
        // POS refunds are skipped here: PosSaleService posts one pos_return voucher for the whole refund.
        $refundOrder = Order::query()->find($payment->order_id);
        if ($refundOrder) {
            app(\App\Services\Accounts\LedgerService::class)->auto('refund', [
                'payment' => $payment,
                'order' => $refundOrder,
                'amount' => $amount ?? (float) $payment->amount,
            ]);
        }

        return true;
    }

    /** Refund every paid payment of an order (used by the cancelled-group hook of the status engine). */
    public function refundOrder(Order $order, ?string $note = null, string $actorType = 'system', ?int $actorId = null): int
    {
        $count = 0;
        foreach (Payment::query()->where('order_id', $order->id)->where('status', Payment::STATUS_PAID)->get() as $payment) {
            if ($this->refund($payment, null, $note, $actorType, $actorId)) {
                $count++;
            }
        }

        return $count;
    }

    /* ------------------------------------------------------------------ gateway callbacks */

    /**
     * Handle a gateway callback (success | fail | cancel | ipn). Idempotent: callbacks for an
     * already-paid payment (e.g. success redirect followed by IPN) simply acknowledge.
     *
     * @return array{outcome: string|null, payment: Payment|null, message: string}
     */
    public function verifyCallback(string $gatewayCode, string $action, Request $request): array
    {
        $gateway = PaymentGateway::query()->where('code', $gatewayCode)->first();
        if (! $gateway || ! $gateway->isGateway() || ! ($driver = $gateway->driver())) {
            return ['outcome' => null, 'payment' => null, 'message' => 'Unknown payment gateway.'];
        }

        $payment = $this->resolveCallbackPayment($gatewayCode, $driver, $request);
        if (! $payment) {
            return ['outcome' => null, 'payment' => null, 'message' => 'Payment not found for this callback.'];
        }

        if ($payment->status === Payment::STATUS_PAID) {
            return ['outcome' => PaymentResult::OUTCOME_PAID, 'payment' => $payment, 'message' => 'Payment already confirmed.'];
        }

        $config = $gateway->driverConfig();
        try {
            $result = match ($action) {
                'success' => $driver->handleSuccess($request, $payment, $config),
                'fail' => $driver->handleFail($request, $payment, $config),
                'cancel' => $driver->handleCancel($request, $payment, $config),
                default => $driver->handleIpn($request, $payment, $config),
            };
        } catch (\Throwable $e) {
            Log::warning('Payment callback failed ['.$gatewayCode.'/'.$action.']: '.$e->getMessage());
            $raw = $payment->raw_response ?? [];
            $raw['callback_'.$action] = ['error' => $e->getMessage(), 'at' => now()->toDateTimeString()];
            $payment->raw_response = $raw;
            $payment->save();

            return ['outcome' => null, 'payment' => $payment, 'message' => 'Callback error: '.$e->getMessage()];
        }

        $raw = $payment->raw_response ?? [];
        if ($result->raw) {
            $raw['callback_'.$action] = $result->raw;
        }
        $payment->raw_response = $raw;
        $payment->save();

        switch ($result->outcome) {
            case PaymentResult::OUTCOME_PAID:
                if ($result->amount !== null && abs((float) $result->amount - (float) $payment->amount) > 0.01) {
                    $this->markFailed($payment, 'Gateway reported amount '.$result->amount.' but the payment is '.$payment->amount.' — amount mismatch.', 'gateway');

                    return ['outcome' => PaymentResult::OUTCOME_FAILED, 'payment' => $payment->refresh(), 'message' => 'Amount mismatch — payment rejected.'];
                }
                $this->markPaid($payment, 'gateway', null, $result->note ?: 'Confirmed by '.$gateway->name.'.', $result->gatewayRef);

                return ['outcome' => PaymentResult::OUTCOME_PAID, 'payment' => $payment->refresh(), 'message' => $result->note ?: 'Payment confirmed.'];

            case PaymentResult::OUTCOME_FAILED:
                $this->markFailed($payment, $result->note ?: 'Payment failed at '.$gateway->name.'.', 'gateway');

                return ['outcome' => PaymentResult::OUTCOME_FAILED, 'payment' => $payment->refresh(), 'message' => $result->note ?: 'Payment failed.'];

            case PaymentResult::OUTCOME_CANCELLED:
                $this->markCancelled($payment, $result->note ?: 'Payment cancelled by the customer.');

                return ['outcome' => PaymentResult::OUTCOME_CANCELLED, 'payment' => $payment->refresh(), 'message' => $result->note ?: 'Payment cancelled.'];

            default:
                if ($result->note) {
                    $payment->note = $result->note;
                    $payment->save();
                }

                return ['outcome' => PaymentResult::OUTCOME_PENDING, 'payment' => $payment->refresh(), 'message' => $result->note ?: 'Payment is still pending.'];
        }
    }

    private function resolveCallbackPayment(string $gatewayCode, Contracts\GatewayDriver $driver, Request $request): ?Payment
    {
        $tid = $request->input('tran_id') ?? $request->query('tid') ?? $driver->resolveTransactionId($request);
        if (! $tid) {
            return null;
        }

        return Payment::query()
            ->where('gateway_code', $gatewayCode)
            ->where('transaction_id', (string) $tid)
            ->latest('id')
            ->first();
    }

    /* ------------------------------------------------------------------ admin manual entry */

    /**
     * "Mark as Paid" manual entry from the admin order page (cash collection, offline bKash, …):
     * writes a payment row and immediately marks it paid.
     *
     * @param array{method: string, amount: float|string, reference?: ?string, note?: ?string} $data
     */
    public function recordOffline(Order $order, array $data, ?int $adminId = null): Payment
    {
        $method = (string) ($data['method'] ?? 'cash');
        $amount = (float) ($data['amount'] ?? $order->total);
        if ($amount <= 0) {
            throw new PaymentException('Enter an amount greater than zero.');
        }

        $payment = Payment::query()->create([
            'order_id' => $order->id,
            'method' => $method,
            'gateway_code' => 'offline',
            'amount' => $amount,
            'reference' => ($data['reference'] ?? null) ?: null,
            'status' => Payment::STATUS_PENDING,
            'note' => ($data['note'] ?? null) ?: 'Offline payment recorded by admin ('.strtoupper($method).')',
        ]);

        $this->markPaid(
            $payment,
            'admin',
            $adminId ?? auth('admin')->id(),
            ($data['note'] ?? null) ?: 'Offline payment recorded by admin ('.strtoupper($method).')',
        );

        return $payment->refresh();
    }
}
