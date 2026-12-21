<?php

namespace App\Services;

use App\Models\Cart;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderStatusLog;
use App\Models\Payment;
use App\Models\ProductVendorStock;
use App\Models\Vendor;
use App\Models\VendorStockMovement;
use Illuminate\Support\Facades\DB;

class OrderService
{
    public function __construct(private readonly CartService $carts)
    {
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
        return DB::transaction(function () use ($cart, $data) {
            $summary = $this->carts->summary($cart, $data['ship_city']);
            $items = $summary['items'];

            if ($items->isEmpty()) {
                throw new \InvalidArgumentException('Your cart is empty.');
            }

            $commissionPct = (float) \App\Models\Setting::get('vendor_commission_percent', 7.5);

            // ---- Re-validate stock under lock (prices are re-read from the catalog) ----
            $rows = [];
            foreach ($items as $item) {
                /** @var \App\Models\CartItem $item */
                $stock = ProductVendorStock::query()
                    ->where('product_id', $item->product_id)
                    ->where('vendor_id', $item->vendor_id)
                    ->lockForUpdate()
                    ->first();

                $price = (float) $item->product->price;

                if (! $stock || $stock->quantity < $item->quantity) {
                    $available = $stock?->quantity ?? 0;
                    throw new \InvalidArgumentException(
                        $item->product->name.': only '.$available.' pcs left at the selected hub. Please adjust your cart.'
                    );
                }

                $rows[] = [
                    'item' => $item,
                    'stock' => $stock,
                    'price' => $price,
                    'lineTotal' => $price * $item->quantity,
                ];
            }

            // ---- Payment method gate ----
            $method = $data['payment_method'] ?? 'cod';
            $enabledMap = [
                'cod' => 'cod_enabled',
                'bkash' => 'bkash_enabled',
                'nagad' => 'nagad_enabled',
            ];
            if (in_array($method, ['bkash', 'nagad', 'card', 'bank'], true)) {
                $key = $enabledMap[$method] ?? null;
                if (! $key || ! \App\Models\Setting::get($key)) {
                    throw new \InvalidArgumentException('That payment method is not enabled yet. Please choose Cash on Delivery.');
                }
            } elseif ($method !== 'cod') {
                throw new \InvalidArgumentException('Unknown payment method.');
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

            // ---- Order ----
            $order = Order::query()->create([
                'order_no' => 'TMP-'.uniqid(),
                'user_id' => $cart->user_id,
                'vendor_id' => $hubId,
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

            // ---- Items + stock ----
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
                    'quantity' => $item->quantity,
                    'line_total' => $r['lineTotal'],
                    'commission_amount' => $commission,
                    'warranty_months' => $item->product->warranty_months,
                    'attributes' => $item->attributes,
                ]);

                $r['stock']->forceFill(['quantity' => $r['stock']->quantity - $item->quantity])->saveQuietly();

                VendorStockMovement::query()->create([
                    'product_vendor_stock_id' => $r['stock']->id,
                    'type' => 'sale',
                    'quantity_change' => -$item->quantity,
                    'quantity_after' => $r['stock']->quantity,
                    'note' => 'Order '.$order->order_no,
                    'user_id' => $cart->user_id,
                ]);
            }

            // Roll the per-item commissions up to the order (platform cut)
            $order->forceFill([
                'commission_amount' => OrderItem::query()->where('order_id', $order->id)->sum('commission_amount'),
            ])->save();

            // ---- Payment record ----
            Payment::query()->create([
                'order_id' => $order->id,
                'method' => $method,
                'amount' => $total,
                'status' => Payment::STATUS_PENDING,
                'note' => $method === 'cod'
                    ? 'Collect from customer on delivery'
                    : 'Awaiting gateway configuration — Phase 8 wires real connectors',
            ]);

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
    }
}
