<?php

namespace App\Services;

use App\Models\Cart;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderStatusLog;
use App\Models\PaymentGateway;
use App\Models\Vendor;
use App\Services\Inventory\HubStockService;
use App\Services\Inventory\InventoryService;
use App\Services\Payments\PaymentService;
use Illuminate\Support\Facades\DB;

class OrderService
{
    public function __construct(
        private readonly CartService $carts,
        private readonly PaymentService $payments,
        private readonly InventoryService $inventory,
        private readonly HubStockService $hubs,
    ) {
    }

    /**
     * Place an order from a cart. Everything runs in one transaction:
     * stock re-validation with row locks, order + items + payment + logs,
     * stock decrement, coupon redemption, cart teardown.
     *
     * @return Order
     * @throws \InvalidArgumentException on validation failure (stock, coupon, payment method)
     */
    public function place(Cart $cart, array $data): Order
    {
        $order = DB::transaction(function () use ($cart, $data) {
            $summary = $this->carts->summary($cart, $data['ship_city']);
            $items = $summary['items'];

            if ($items->isEmpty()) {
                throw new \InvalidArgumentException('Your cart is empty.');
            }

            $commissionPct = (float) \App\Models\Setting::get('vendor_commission_percent', 7.5);

            // ---- Re-validate stock under lock (prices are re-read from the catalog) ----
            // Phase 19 — hub stock lives in the hub's warehouse_stock row (the vendor hub is a warehouse).
            $rows = [];
            foreach ($items as $item) {
                /** @var \App\Models\CartItem $item */
                $hub = $this->hubs->forVendor((int) $item->vendor_id);
                $stock = $hub ? $this->hubs->lockRow($hub, (int) $item->product_id, null) : null;

                $price = (float) $item->product->price;

                if (! $stock || (int) $stock->quantity < $item->quantity) {
                    $available = (int) ($stock?->quantity ?? 0);
                    throw new \InvalidArgumentException(
                        $item->product->name.': only '.$available.' pcs left at the selected hub. Please adjust your cart.'
                    );
                }

                $rows[] = [
                    'item' => $item,
                    'stock' => $stock,
                    'hub' => $hub,
                    'unitCost' => $stock->avg_cost !== null ? round((float) $stock->avg_cost, 2) : null,
                    'price' => $price,
                    'lineTotal' => $price * $item->quantity,
                ];
            }

            // ---- Payment method gate (Phase 11B: payment_gateways dictionary — enabled rows only) ----
            $method = (string) ($data['payment_method'] ?? 'cod');
            $gateway = PaymentGateway::query()->where('code', $method)->where('is_enabled', true)->first();
            if (! $gateway) {
                throw new \InvalidArgumentException('That payment method is not available right now. Please choose another option.');
            }

            // ---- Totals ----
            $subtotal = array_sum(array_column($rows, 'lineTotal'));
            $discount = 0.0;
            $coupon = $summary['coupon'];
            if ($coupon && $coupon->type === \App\Models\Coupon::TYPE_FREESHIP) {
                $discount = 0.0; // freeship coupon waves delivery, not the goods
            } elseif ($coupon) {
                $discount = $coupon->discountFor($subtotal);
            }
            $delivery = $this->carts->deliveryFee($data['ship_city'], max(0.0, $subtotal - $discount), $summary['freeDelivery']);
            $total = max(0.0, $subtotal - $discount) + $delivery;

            // ---- Assigned hub: the vendor fulfilling the most line items ----
            $hubId = collect($rows)->countBy(fn ($r) => $r['item']->vendor_id)->sortDesc()->keys()->first();
            $hub = Vendor::query()->find($hubId);
            $mainHub = $rows[array_key_first($rows)]['hub'] ?? null;
            foreach ($rows as $row) {
                if ((int) $row['item']->vendor_id === (int) $hubId) {
                    $mainHub = $row['hub'];
                    break;
                }
            }

            // ---- Order ----
            $order = Order::query()->create([
                'order_no' => 'TMP-'.uniqid(),
                'user_id' => $cart->user_id,
                'vendor_id' => $hubId,
                'warehouse_id' => $mainHub?->id, // Phase 19 — the fulfilling hub's warehouse = the branch this order counts to
                'status' => Order::STATUS_PENDING,
                'payment_method' => $method,
                'payment_status' => Order::PAYMENT_UNPAID,
                'subtotal' => $subtotal,
                'discount' => $discount,
                'delivery_fee' => $delivery,
                'total' => $total,
                'coupon_code' => $coupon?->code,
                'customer_name' => $data['customer_name'],
                'customer_phone' => $data['customer_phone'],
                'customer_email' => $data['customer_email'] ?? null,
                'ship_division' => $data['ship_division'] ?? 'Dhaka',
                'ship_city' => $data['ship_city'],
                'ship_area' => $data['ship_area'] ?? null,
                'ship_address' => $data['ship_address'],
                'ship_landmark' => $data['ship_landmark'] ?? null,
                'note' => $data['note'] ?? null,
                'placed_at' => now(),
            ]);

            $order->update(['order_no' => sprintf('UT-%s-%05d', now()->format('Y'), $order->id)]);

            // ---- Items + stock (hub warehouse ledger → mirrored into product_vendor_stock) ----
            $costTotal = 0.0;
            foreach ($rows as $r) {
                /** @var \App\Models\CartItem $item */
                $item = $r['item'];
                $commission = round($r['lineTotal'] * $commissionPct / 100, 2);

                OrderItem::query()->create([
                    'order_id' => $order->id,
                    'product_id' => $item->product_id,
                    'variant_id' => null,
                    'vendor_id' => $item->vendor_id,
                    'name' => $item->product->name,
                    'model_number' => $item->product->model_number,
                    'unit_price' => $r['price'],
                    'unit_cost' => $r['unitCost'],
                    'quantity' => $item->quantity,
                    'line_total' => $r['lineTotal'],
                    'commission_amount' => $commission,
                    'warranty_months' => $item->product->warranty_months,
                    'attributes' => $item->attributes,
                ]);

                $costTotal += $item->quantity * (float) ($r['unitCost'] ?? 0);

                $this->inventory->decrease($r['hub'], (int) $item->product_id, (int) $item->quantity, 'sale_online', [
                    'reference_type' => 'order',
                    'reference_id' => $order->id,
                    'note' => 'Order '.$order->order_no,
                    'user_id' => $cart->user_id,
                ]);
            }

            // Roll the per-item commissions up to the order (platform cut) + COGS snapshot (Phase 19)
            $order->forceFill([
                'commission_amount' => OrderItem::query()->where('order_id', $order->id)->sum('commission_amount'),
                'cost_amount' => round($costTotal, 2),
            ])->save();

            // ---- Payment record (pending; manual / gateway flows continue on /pay/{orderNo}) ----
            $this->payments->open($order, $gateway);

            // ---- Status log ----
            OrderStatusLog::query()->create([
                'order_id' => $order->id,
                'status' => Order::STATUS_PENDING,
                'note' => 'Order placed'.($hub ? ' — assigned to '.$hub->shop_name : ''),
                'actor_type' => 'customer',
                'actor_id' => $cart->user_id,
            ]);

            // ---- Coupon redemption ----
            if ($coupon) {
                $coupon->forceFill(['used_count' => $coupon->used_count + 1])->saveQuietly();
                \App\Models\CouponRedemption::query()->create([
                    'coupon_id' => $coupon->id,
                    'order_id' => $order->id,
                    'user_id' => $cart->user_id,
                    'amount' => $coupon->type === \App\Models\Coupon::TYPE_FREESHIP ? $delivery : $discount,
                ]);
            }

            // ---- Reward points: 1 point per ৳100 ordered ----
            $points = (int) floor($total / 100);
            if ($points > 0) {
                $user = $cart->user_id ? \App\Models\User::query()->find($cart->user_id) : null;
                if ($user) {
                    $user->forceFill(['reward_points' => $user->reward_points + $points])->saveQuietly();
                    \App\Models\RewardEvent::query()->create([
                        'user_id' => $user->id,
                        'type' => 'purchase',
                        'points' => $points,
                        'description' => 'Order '.$order->order_no.' placed',
                        'subject_type' => Order::class,
                        'subject_id' => $order->id,
                    ]);
                }
            }

            // ---- Cart teardown ----
            $cart->items()->delete();
            $cart->delete();

            return $order;
        });

        // Phase 22C — "order placed" SMS + email through the Mail & SMS centre (after commit).
        try {
            app(\App\Services\Messaging\NotificationService::class)->orderEvent($order, 'order_placed');
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('Order placed notification failed: '.$e->getMessage());
        }

        return $order;
    }
}
