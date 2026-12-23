<?php

namespace App\Services;

use App\Models\Order;
use App\Models\OrderStatus;
use App\Models\OrderStatusLog;
use App\Models\Payment;
use App\Models\Shipment;
use App\Models\VendorWalletTransaction;
use App\Notifications\OrderStatusChanged;
use App\Services\Inventory\HubStockService;
use App\Services\Inventory\InventoryService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Order Status Engine (Phase 11A).
 *
 * - Statuses live in `order_statuses` (admin editable); the active list is cached as
 *   plain arrays for 5 minutes (the database cache driver cannot unserialise models).
 * - Every transition goes through change(): validates the status, updates the order,
 *   writes an order_status_logs row, runs the group hooks and (optionally) notifies
 *   the customer.
 *   · state_group = cancelled          → stock is returned to the hub + paid orders refunded
 *   · state_group = completed + sale   → COD collected, shipment closed, vendor wallet credited
 */
class OrderStatusService
{
    public const CACHE_KEY = 'order_statuses.v1';
    public const CACHE_TTL = 300;

    public const GROUPS = [
        'pending' => 'Pending',
        'in_progress' => 'In progress',
        'completed' => 'Completed',
        'cancelled' => 'Cancelled',
    ];

    public const DEFAULT_COLOR = '#1b3a57';

    /** Per-request memo of the cached status list (the database cache store hits the DB on every read). */
    private static ?array $memo = null;

    public function __construct(
        private readonly InventoryService $inventory,
        private readonly HubStockService $hubs,
    ) {
    }

    /** @return array<int, array<string, mixed>> every status (ordered), cached as plain arrays */
    public function all(): array
    {
        if (self::$memo !== null) {
            return self::$memo;
        }

        return self::$memo = Cache::remember(self::CACHE_KEY, self::CACHE_TTL, function (): array {
            return OrderStatus::query()
                ->orderBy('sort_order')
                ->orderBy('id')
                ->get()
                ->map(fn (OrderStatus $s): array => [
                    'id' => $s->id,
                    'key' => $s->key,
                    'name' => $s->name,
                    'color' => $s->color,
                    'state_group' => $s->state_group,
                    'counts_as_sale' => (bool) $s->counts_as_sale,
                    'is_default' => (bool) $s->is_default,
                    'is_system' => (bool) $s->is_system,
                    'notify_customer' => (bool) $s->notify_customer,
                    'sort_order' => (int) $s->sort_order,
                    'is_active' => (bool) $s->is_active,
                ])
                ->all();
        });
    }

    /** @return array<int, array<string, mixed>> active statuses in display order */
    public function activeList(): array
    {
        return array_values(array_filter($this->all(), fn (array $s): bool => $s['is_active']));
    }

    public function defaultKey(): string
    {
        $active = $this->activeList();
        foreach ($active as $status) {
            if ($status['is_default']) {
                return $status['key'];
            }
        }

        return $active[0]['key'] ?? 'pending';
    }

    /** @return string[] active status keys in display order */
    public function keys(): array
    {
        return array_column($this->activeList(), 'key');
    }

    /**
     * Every status key (paused ones included — orders may still sit on them) whose
     * state_group matches one of the given groups.
     *
     * @return string[]
     */
    public function keysInGroup(string ...$groups): array
    {
        return array_values(array_map(
            fn (array $s): string => $s['key'],
            array_filter($this->all(), fn (array $s): bool => in_array($s['state_group'], $groups, true))
        ));
    }

    /** @return string[] keys of completed statuses that count as a sale (wallet credit + COD) */
    public function saleKeys(): array
    {
        return array_values(array_map(
            fn (array $s): string => $s['key'],
            array_filter($this->all(), fn (array $s): bool => $s['state_group'] === 'completed' && $s['counts_as_sale'])
        ));
    }

    /** @return array<string, mixed>|null */
    public function byKey(?string $key): ?array
    {
        if ($key === null || $key === '') {
            return null;
        }
        foreach ($this->all() as $status) {
            if ($status['key'] === $key) {
                return $status;
            }
        }

        return null;
    }

    public function isActiveKey(string $key): bool
    {
        return in_array($key, $this->keys(), true);
    }

    public function flush(): void
    {
        self::$memo = null;
        Cache::forget(self::CACHE_KEY);
    }

    /**
     * Safe display lookup for any status key — falls back to ucfirst(key) when the
     * status row no longer exists (e.g. a custom status deleted after use).
     *
     * @return array{key: string, name: string, color: string, state_group: string, style: string}
     */
    public function badge(?string $key): array
    {
        $key = (string) $key;
        $row = $this->byKey($key);
        $color = $row['color'] ?? '#64748b';

        return [
            'key' => $key,
            'name' => $row['name'] ?? ucfirst(str_replace('_', ' ', $key)),
            'color' => $color,
            'state_group' => $row['state_group'] ?? 'pending',
            'style' => self::styleFor($color),
        ];
    }

    /** Inline badge style derived from a #rrggbb colour (12% tint background + soft border). */
    public static function styleFor(?string $hex): string
    {
        $hex = self::normalizeHex($hex);
        [$r, $g, $b] = self::rgb($hex);

        return 'color: '.$hex.'; background: rgba('.$r.','.$g.','.$b.',0.12); border-color: rgba('.$r.','.$g.','.$b.',0.35);';
    }

    public static function normalizeHex(?string $hex): string
    {
        $hex = strtolower(trim((string) $hex));

        return preg_match('/^#[0-9a-f]{6}$/', $hex) ? $hex : self::DEFAULT_COLOR;
    }

    /** @return array{0: int, 1: int, 2: int} */
    private static function rgb(string $hex): array
    {
        return [hexdec(substr($hex, 1, 2)), hexdec(substr($hex, 3, 2)), hexdec(substr($hex, 5, 2))];
    }

    /**
     * Move an order to a status. Returns false when the order already sits in that status
     * (nothing written). Throws a ValidationException when the status is unknown or paused.
     */
    public function change(Order $order, string $key, ?string $note, string $actorType, ?int $actorId): bool
    {
        $status = $this->byKey($key);
        if ($status === null) {
            throw ValidationException::withMessages(['status' => 'Unknown order status "'.$key.'".']);
        }
        if (! $status['is_active']) {
            throw ValidationException::withMessages([
                'status' => '"'.$status['name'].'" is paused — activate it in Order Statuses before using it.',
            ]);
        }

        $note = $note !== null ? trim($note) : null;
        if ($note === '') {
            $note = null;
        }
        if ($note !== null) {
            $note = Str::limit($note, 300, '');
        }

        if ($order->status === $key) {
            return false;
        }

        $previous = (string) $order->status;
        $previousGroup = $this->byKey($previous)['state_group'] ?? null;

        DB::transaction(function () use ($order, $key, $status, $note, $actorType, $actorId, $previousGroup): void {
            $order->status = $key;
            $order->save();

            OrderStatusLog::query()->create([
                'order_id' => $order->id,
                'status' => $key,
                'note' => $note,
                'actor_type' => $actorType,
                'actor_id' => $actorId,
            ]);

            // Hook 1 — cancelled group: return reserved stock to the hub and refund paid orders.
            if ($status['state_group'] === 'cancelled' && $previousGroup !== 'cancelled') {
                $this->restoreStockAndRefund($order, $actorType, $actorId);
            }

            // Hook 2 — completed + counts as sale: collect COD, close the shipment, credit the hub wallet.
            if ($status['state_group'] === 'completed' && $status['counts_as_sale']) {
                $this->settleCompletedSale($order);
                // Accounts (Phase 14) — DR Accounts Receivable → Sales Revenue + Delivery Income; DR COGS → CR Vendor Payable.
                app(\App\Services\Accounts\LedgerService::class)->auto('order_sale', ['order' => $order]);
            }
        });

        if ($status['notify_customer'] && $order->user_id) {
            $this->notifyCustomer($order, $status, $note);
        }

        // Phase 22C — status change SMS + email (templates keyed order_{status}; missing templates are skipped).
        if ($status['notify_customer']) {
            try {
                app(\App\Services\Messaging\NotificationService::class)->orderStatusEvent($order, $status['key'], $note);
            } catch (\Throwable $e) {
                Log::warning('Order status messaging failed: '.$e->getMessage());
            }
        }

        return true;
    }

    /** Return every item's quantity to its hub stock + refund a paid order. */
    private function restoreStockAndRefund(Order $order, string $actorType, ?int $actorId): void
    {
        $who = in_array($actorType, ['admin', 'customer', 'vendor', 'system'], true) ? $actorType : 'system';

        foreach ($order->items()->get() as $item) {
            $vendorId = (int) ($item->vendor_id ?? $order->vendor_id);
            if ($vendorId <= 0) {
                continue;
            }

            // Phase 19 — back into the vendor's hub warehouse (mirrors product_vendor_stock + vendor movement).
            $hub = $this->hubs->forVendor($vendorId);
            if (! $hub) {
                continue;
            }

            $this->inventory->increase($hub, (int) $item->product_id, (int) $item->quantity, 'return_in', [
                'variant_id' => $item->variant_id,
                'reference_type' => 'order',
                'reference_id' => $order->id,
                'note' => 'Order '.$order->order_no.' cancelled by '.$who,
                'user_id' => $actorType === 'vendor' ? null : $actorId,
            ]);
        }

        if ($order->payment_status === Order::PAYMENT_PAID) {
            // Refund goes through the PaymentService (Phase 11B) — single door for payment state changes.
            app(\App\Services\Payments\PaymentService::class)->refundOrder($order, 'Refund initiated after order cancellation', $actorType, $actorId);
            $order->payment_status = Order::PAYMENT_REFUNDED;
            $order->save();
        }
    }

    /** COD collection + shipment closure + vendor wallet credit for sale-counting completed statuses. */
    private function settleCompletedSale(Order $order): void
    {
        Shipment::query()->where('order_id', $order->id)->update([
            'status' => 'delivered',
            'delivered_at' => now(),
        ]);

        if ($order->payment_method === 'cod' && $order->payment_status !== Order::PAYMENT_PAID) {
            $payments = app(\App\Services\Payments\PaymentService::class);
            $open = Payment::query()
                ->where('order_id', $order->id)
                ->whereIn('status', [Payment::STATUS_PENDING, Payment::STATUS_AWAITING, Payment::STATUS_FAILED])
                ->get();
            foreach ($open as $payment) {
                $payments->markPaid($payment, 'system', null, 'Cash collected on delivery by the hub.');
            }
            $order->payment_status = Order::PAYMENT_PAID;
            $order->save();
        }

        $this->creditWallet($order);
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

    /** @param array<string, mixed> $status */
    private function notifyCustomer(Order $order, array $status, ?string $note): void
    {
        try {
            $order->user?->notify(new OrderStatusChanged($order, [
                'key' => $status['key'],
                'name' => $status['name'],
                'color' => $status['color'],
            ], $note));
        } catch (\Throwable $e) {
            Log::warning('Order status notification failed: '.$e->getMessage());
        }
    }
}
