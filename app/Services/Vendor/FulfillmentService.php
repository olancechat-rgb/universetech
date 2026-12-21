<?php

namespace App\Services\Vendor;

use App\Models\Order;
use App\Models\OrderStatusLog;
use App\Models\Payment;
use App\Models\Shipment;
use App\Models\VendorWalletTransaction;
use Illuminate\Support\Facades\DB;

/**
 * Vendor-side order fulfillment: pending → confirmed → processing → shipped → delivered,
 * with status logs, shipment rows, COD payment confirmation and wallet crediting.
 */
class FulfillmentService
{
    /** Allowed forward transitions performed by the hub. */
    private const TRANSITIONS = [
        'pending' => 'confirmed',
        'confirmed' => 'processing',
        'processing' => 'shipped',
        'shipped' => 'delivered',
    ];

    private const NOTES = [
        'confirmed' => 'Hub confirmed the order and reserved stock.',
        'processing' => 'Packed and quality-checked at the hub.',
        'shipped' => 'Handed over for delivery.',
        'delivered' => 'Delivered to the customer.',
    ];

    public function canAdvance(Order $order): bool
    {
        return isset(self::TRANSITIONS[$order->status]);
    }

    public function nextStatus(Order $order): ?string
    {
        return self::TRANSITIONS[$order->status] ?? null;
    }

    /**
     * Advance one step. For `shipped` optionally set courier + tracking;
     * for `delivered` mark COD payments confirmed and credit the vendor wallet.
     */
    public function advance(Order $order, ?string $courier = null, ?string $tracking = null): void
    {
        if (! $this->canAdvance($order)) {
            abort(422, 'This order cannot move forward from its current status.');
        }

        $next = $this->nextStatus($order);
        $note = self::NOTES[$next];

        DB::transaction(function () use ($order, $next, $note, $courier, $tracking): void {
            if ($next === 'shipped') {
                Shipment::query()->create([
                    'order_id' => $order->id,
                    'courier_name' => $courier ?: 'Universe Tech Rider',
                    'tracking_code' => $tracking ?: 'UTR-'.strtoupper(bin2hex(random_bytes(4))),
                    'status' => 'in_transit',
                    'shipped_at' => now(),
                ]);
                $note = 'Handed over to '.($courier ?: 'Universe Tech Rider').' — tracking available.';
            }

            if ($next === 'delivered') {
                Shipment::query()->where('order_id', $order->id)->update(['status' => 'delivered', 'delivered_at' => now()]);

                if ($order->payment_method === 'cod' && $order->payment_status !== Order::PAYMENT_PAID) {
                    Payment::query()->where('order_id', $order->id)->update([
                        'status' => 'confirmed',
                        'note' => 'Cash collected on delivery by the hub.',
                    ]);
                    $order->payment_status = Order::PAYMENT_PAID;
                }

                $this->creditWallet($order);
            }

            $order->status = $next;
            $order->save();

            OrderStatusLog::query()->create([
                'order_id' => $order->id,
                'status' => $next,
                'note' => $note,
                'user_id' => auth('vendor')->id(),
            ]);
        });
    }

    /** Credit the hub: order total minus platform commission, once per order. */
    public function creditWallet(Order $order): void
    {
        $already = VendorWalletTransaction::query()
            ->where('vendor_id', $order->vendor_id)
            ->where('order_id', $order->id)
            ->where('type', 'sale')
            ->exists();
        if ($already || ! $order->vendor_id) {
            return;
        }

        $earnings = (float) $order->total - (float) $order->commission_amount;
        if ($earnings <= 0) {
            return;
        }

        $balance = (float) VendorWalletTransaction::query()
            ->where('vendor_id', $order->vendor_id)
            ->sum('amount');

        VendorWalletTransaction::query()->create([
            'vendor_id' => $order->vendor_id,
            'order_id' => $order->id,
            'type' => 'sale',
            'amount' => $earnings,
            'balance_after' => $balance + $earnings,
            'description' => 'Order '.$order->order_no.' delivered (commission '.\App\Support\Money::format((float) $order->commission_amount).' deducted).',
        ]);
    }

    /** Backfill wallet credit for orders already delivered (e.g. pre-Phase-5 data). */
    public function backfillCredits(int $vendorId): int
    {
        $orders = Order::query()
            ->where('vendor_id', $vendorId)
            ->where('status', Order::STATUS_DELIVERED)
            ->get();
        $count = 0;
        foreach ($orders as $order) {
            $before = VendorWalletTransaction::query()
                ->where('vendor_id', $vendorId)->where('order_id', $order->id)->where('type', 'sale')->count();
            $this->creditWallet($order);
            $after = VendorWalletTransaction::query()
                ->where('vendor_id', $vendorId)->where('order_id', $order->id)->where('type', 'sale')->count();
            if ($after > $before) { $count++; }
        }
        return $count;
    }
}
