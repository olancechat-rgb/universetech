<?php

namespace App\Services\Vendor;

use App\Models\Order;
use App\Models\Shipment;
use App\Services\OrderStatusService;
use Illuminate\Support\Facades\DB;

/**
 * Vendor-side order fulfillment: pending → confirmed → processing → shipped → delivered.
 *
 * Every step is delegated to OrderStatusService::change() so the hub follows the same
 * engine as the admin console (status log, cancelled/completed hooks, customer
 * notification). The system status keys stay fixed — only their labels/colours are
 * editable from Admin → Order Statuses.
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

    public function __construct(private readonly OrderStatusService $statuses)
    {
    }

    public function canAdvance(Order $order): bool
    {
        return $this->nextStatus($order) !== null;
    }

    /** Next key in the hub flow — null when done or when that status has been paused. */
    public function nextStatus(Order $order): ?string
    {
        $next = self::TRANSITIONS[$order->status] ?? null;

        return ($next !== null && $this->statuses->isActiveKey($next)) ? $next : null;
    }

    /**
     * Advance one step. For `shipped` optionally set courier + tracking;
     * for `delivered` the OrderStatusService hook confirms COD, closes the
     * shipment and credits the vendor wallet.
     */
    public function advance(Order $order, ?string $courier = null, ?string $tracking = null): void
    {
        if (! $this->canAdvance($order)) {
            abort(422, 'This order cannot move forward from its current status.');
        }

        $next = $this->nextStatus($order);
        $note = self::NOTES[$next];

        DB::transaction(function () use ($order, $next, $courier, $tracking, &$note): void {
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

            $this->statuses->change($order, $next, $note, 'vendor', auth('vendor')->id());
        });
    }

    /** Credit the hub: order total minus platform commission, once per order. */
    public function creditWallet(Order $order): void
    {
        $this->statuses->creditWallet($order);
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
            $before = \App\Models\VendorWalletTransaction::query()
                ->where('vendor_id', $vendorId)->where('order_id', $order->id)->where('type', 'sale')->count();
            $this->creditWallet($order);
            $after = \App\Models\VendorWalletTransaction::query()
                ->where('vendor_id', $vendorId)->where('order_id', $order->id)->where('type', 'sale')->count();
            if ($after > $before) {
                $count++;
            }
        }

        return $count;
    }
}
