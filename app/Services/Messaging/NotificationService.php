<?php

namespace App\Services\Messaging;

use App\Models\MailTemplate;
use App\Models\Order;
use App\Models\Payment;
use App\Models\PaymentGateway;
use App\Models\Setting;
use App\Models\SmsTemplate;
use App\Models\User;
use App\Models\Vendor;
use App\Support\Money;
use Illuminate\Support\Facades\Log;

/**
 * Phase 22C — event → SMS + email dispatcher.
 *
 * Every customer-facing event (welcome, password reset, OTP, order placed / confirmed /
 * shipped / delivered / cancelled / returned, payment received) funnels through sendEvent():
 * it renders the active SMS and mail template for the event and sends them through the
 * configured gateway / SMTP. Failures are logged and never break the main flow.
 */
class NotificationService
{
    public function __construct(
        private readonly SmsService $sms,
        private readonly MailService $mail,
    ) {
    }

    /** @return array<string, string> default placeholder values available to every template */
    public function baseVars(): array
    {
        return [
            'brand' => (string) Setting::get('site_name', 'Universe Tech'),
            'hotline' => (string) Setting::get('hotline', '16793'),
            'url' => url('/'),
            'name' => 'Customer',
            'email' => '',
            'code' => '',
            'minutes' => '',
            'reset_link' => '',
            'note' => '',
            'order_no' => '',
            'total' => '',
            'amount' => '',
            'payment_method' => '',
            'courier' => 'our delivery partner',
            'tracking' => '—',
        ];
    }

    /**
     * Send one event over SMS (if phone + active template + active gateway) and email
     * (if email + active template). Never throws.
     *
     * @return array{sms: ?array, mail: ?array}
     */
    public function sendEvent(string $templateKey, array $vars, ?User $user = null, ?string $phone = null, ?string $email = null, ?string $name = null): array
    {
        $vars = array_merge($this->baseVars(), $vars);
        $name = $name ?? $user?->name ?? 'Customer';
        if ((string) ($vars['name'] ?? '') === '') {
            $vars['name'] = $name;
        }
        $phone = $phone ?? $user?->phone;
        $email = $email ?? $user?->email;

        $out = ['sms' => null, 'mail' => null];

        if ($phone) {
            try {
                $out['sms'] = $this->sms->sendTemplate($templateKey, (string) $phone, $vars, $user?->id);
            } catch (\Throwable $e) {
                Log::warning('SMS notification failed ['.$templateKey.']: '.$e->getMessage());
            }
        }

        if ($email) {
            try {
                $out['mail'] = $this->mail->sendTemplate($templateKey, (string) $email, $vars, $name);
            } catch (\Throwable $e) {
                Log::warning('Mail notification failed ['.$templateKey.']: '.$e->getMessage());
            }
        }

        return $out;
    }

    /** @return array<string, string> */
    public function orderVars(Order $order, array $extra = []): array
    {
        $order->loadMissing(['user']);
        // read the shipment fresh — booking a courier may have just created / updated it
        $shipment = \App\Models\Shipment::query()->where('order_id', $order->id)->first();

        return array_merge([
            'name' => $order->user?->name ?? $order->customer_name,
            'order_no' => $order->order_no,
            'total' => Money::format((float) $order->total),
            'payment_method' => PaymentGateway::label($order->payment_method ?: 'cod'),
            'courier' => $shipment?->courier_name ?? 'our delivery partner',
            'tracking' => $shipment?->tracking_code ?? '—',
            'note' => '',
        ], $extra);
    }

    /** Send an order-related event to the order's customer (account user or guest contact). */
    public function orderEvent(Order $order, string $templateKey, array $extra = []): void
    {
        try {
            $vars = $this->orderVars($order, $extra);
            $email = $order->customer_email ?: $order->user?->email;
            $this->sendEvent($templateKey, $vars, $order->user, $order->customer_phone, $email, $order->customer_name);
        } catch (\Throwable $e) {
            Log::warning('Order notification failed ['.$templateKey.']: '.$e->getMessage());
        }
    }

    /**
     * Order status change → template "order_{statusKey}".
     * Templates exist for confirmed, shipped, delivered, cancelled, returned — other statuses
     * (pending, processing, custom ones) are skipped.
     */
    public function orderStatusEvent(Order $order, string $statusKey, ?string $note = null): void
    {
        try {
            $key = 'order_'.$statusKey;
            $exists = SmsTemplate::query()->where('key', $key)->where('is_active', true)->exists()
                || MailTemplate::query()->where('key', $key)->where('is_active', true)->exists();
            if (! $exists) {
                return;
            }
            $this->orderEvent($order, $key, ['note' => $note ?: '']);
        } catch (\Throwable $e) {
            Log::warning('Order status notification failed: '.$e->getMessage());
        }
    }

    public function paymentReceived(Order $order, Payment $payment): void
    {
        $this->orderEvent($order, 'payment_received', [
            'amount' => Money::format((float) $payment->amount),
            'payment_method' => PaymentGateway::label($payment->gateway_code ?: $payment->method),
        ]);
    }

    public function welcome(User $user): void
    {
        $this->sendEvent('welcome', ['name' => $user->name], $user);
    }

    /** Send a vendor / hub-owner event to the owner's account email. */
    public function vendorEvent(Vendor $vendor, string $templateKey, array $extra = []): void
    {
        try {
            $vendor->loadMissing('user');
            $user = $vendor->user;
            if (! $user || ! $user->email) {
                return;
            }
            $vars = array_merge([
                'name' => $user->name,
                'shop_name' => $vendor->shop_name,
                'note' => '',
            ], $extra);
            $this->sendEvent($templateKey, $vars, $user, $user->phone, $user->email, $user->name);
        } catch (\Throwable $e) {
            Log::warning('Vendor notification failed ['.$templateKey.']: '.$e->getMessage());
        }
    }

    /** Confirmation after the account owner chooses a new password. */
    public function passwordChanged(User $user): void
    {
        try {
            $this->sendEvent('password_changed', ['name' => $user->name, 'email' => $user->email], $user);
        } catch (\Throwable $e) {
            Log::warning('Password changed notification failed: '.$e->getMessage());
        }
    }
}
