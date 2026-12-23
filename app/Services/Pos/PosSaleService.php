<?php

namespace App\Services\Pos;

use App\Models\Employee;
use App\Models\InventoryMovement;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderStatusLog;
use App\Models\Payment;
use App\Models\PosReturn;
use App\Models\PosReturnItem;
use App\Models\PosShift;
use App\Models\Product;
use App\Models\Setting;
use App\Models\User;
use App\Models\Warehouse;
use App\Models\WarehouseStock;
use App\Services\Hr\CommissionService;
use App\Services\Inventory\InventoryService;
use App\Services\OrderStatusService;
use App\Services\Payments\PaymentService;
use App\Support\Clock;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * PosSaleService (Phase 13) — the single door for POS counter sales.
 *
 *   openShift()    cashier starts a drawer session on a warehouse (one open shift per cashier)
 *   closeShift()   count the drawer → expected = opening + cash sales − refunds, difference stored
 *   complete()     one DB transaction: lock & decrease warehouse stock (sale_pos ledger rows),
 *                  create the Order (channel=pos, vendor_id=null, delivered + paid) + items
 *                  (commission 0) + one paid payment row per tender + status log + shift totals;
 *                  records the staff commission ledger rows for the "Sold by" employee (Phase 21)
 *   returnSale()   partial or full return: restock warehouse (return_in), refund the paid
 *                  payments through PaymentService, order → returned, pos_returns rows,
 *                  shift refunds_total += refund (POS refunds are paid out in cash);
 *                  claws back the staff commission with negative ledger rows (Phase 21)
 *
 * Every stock change goes through InventoryService::apply() — never a direct write.
 */
class PosSaleService
{
    public const TENDER_METHODS = [
        'cash' => 'Cash',
        'bkash' => 'bKash',
        'card' => 'Card',
        'bank' => 'Bank',
    ];

    public function __construct(
        private readonly InventoryService $inventory,
        private readonly OrderStatusService $statuses,
        private readonly PaymentService $payments,
        private readonly CommissionService $commission,
    ) {
    }

    /* ------------------------------------------------------------------ shifts */

    public function openShift(int $userId, int $warehouseId, float|int|string|null $openingCash = 0): PosShift
    {
        $warehouse = Warehouse::query()->find($warehouseId);
        if (! $warehouse || ! $warehouse->is_active) {
            throw new PosException('Pick an active warehouse to open the shift.');
        }
        if ($warehouse->isHub()) {
            throw new PosException('POS shifts open on a branch, showroom or central warehouse — a vendor hub sells online only.');
        }

        $opening = round((float) $openingCash, 2);
        if ($opening < 0) {
            throw new PosException('Opening cash cannot be negative.');
        }

        return DB::transaction(function () use ($userId, $warehouse, $opening): PosShift {
            $existing = PosShift::query()
                ->where('user_id', $userId)
                ->where('status', PosShift::STATUS_OPEN)
                ->lockForUpdate()
                ->first();

            if ($existing) {
                throw new PosException('You already have an open shift ('.$existing->shift_no.'). Close it before opening a new one.');
            }

            return PosShift::query()->create([
                'shift_no' => $this->nextNumber('SH', PosShift::class, 'shift_no'),
                'warehouse_id' => $warehouse->id,
                'user_id' => $userId,
                'opened_at' => now(),
                'opening_cash' => $opening,
                'status' => PosShift::STATUS_OPEN,
            ]);
        });
    }

    public function closeShift(PosShift $shift, float|int|string|null $countedCash, ?string $note = null): PosShift
    {
        $counted = round((float) $countedCash, 2);
        if ($counted < 0) {
            throw new PosException('Counted cash cannot be negative.');
        }

        $note = $note !== null && trim($note) !== '' ? Str::limit(trim($note), 500, '') : null;

        return DB::transaction(function () use ($shift, $counted, $note): PosShift {
            $lock = PosShift::query()->whereKey($shift->id)->lockForUpdate()->first();
            if (! $lock) {
                throw new PosException('Shift not found.');
            }
            if ($lock->status !== PosShift::STATUS_OPEN) {
                throw new PosException('Shift '.$lock->shift_no.' is already closed.');
            }

            $expected = $lock->runningExpected();

            $lock->forceFill([
                'expected_cash' => $expected,
                'counted_cash' => $counted,
                'difference' => round($counted - $expected, 2),
                'closed_at' => now(),
                'status' => PosShift::STATUS_CLOSED,
                'note' => $note,
            ])->save();

            return $lock;
        });
    }

    /* ------------------------------------------------------------------ sale */

    /**
     * Complete a POS sale.
     *
     * @param  array{items: array<int, array{product_id: int|string, quantity: int|string}>, customer_name?: ?string, customer_phone?: ?string, customer_email?: ?string, user_id?: ?int, discount_type?: ?string, discount_value?: float|int|string|null, note?: ?string, sold_by?: ?int, tenders?: array<int, array{method: string, amount: float|int|string, reference?: ?string}>}  $payload
     * @return array{order: Order, change: float, total: float, tendered: float}
     *
     * @throws PosException
     */
    public function complete(PosShift $shift, array $payload, User $cashier): array
    {
        // Merge duplicate cart lines into one line per product.
        $lines = [];
        foreach (($payload['items'] ?? []) as $row) {
            $pid = (int) ($row['product_id'] ?? 0);
            $qty = (int) ($row['quantity'] ?? 0);
            if ($pid <= 0 || $qty <= 0) {
                continue;
            }
            $lines[$pid] = ($lines[$pid] ?? 0) + $qty;
        }
        if ($lines === []) {
            throw new PosException('Add at least one product to the cart.');
        }

        $products = Product::query()->active()->whereIn('id', array_keys($lines))->get()->keyBy('id');
        if (count($products) !== count($lines)) {
            throw new PosException('One of the cart products is no longer available — remove it and try again.');
        }

        $subtotal = 0.0;
        $rows = [];
        foreach ($lines as $pid => $qty) {
            $product = $products[$pid];
            $price = round((float) $product->price, 2);
            $lineTotal = round($price * $qty, 2);
            $subtotal += $lineTotal;
            $rows[] = ['product' => $product, 'qty' => $qty, 'price' => $price, 'line_total' => $lineTotal];
        }
        $subtotal = round($subtotal, 2);

        $discount = $this->resolveDiscount($subtotal, (string) ($payload['discount_type'] ?? ''), $payload['discount_value'] ?? 0);
        $total = round(max(0.0, $subtotal - $discount), 2);

        // ---- Tenders (split payment lines) ----
        $tenders = [];
        foreach (($payload['tenders'] ?? []) as $t) {
            $method = strtolower(trim((string) ($t['method'] ?? '')));
            $amount = round((float) ($t['amount'] ?? 0), 2);
            if ($method === '' || $amount <= 0) {
                continue;
            }
            if (! array_key_exists($method, self::TENDER_METHODS)) {
                throw new PosException('Unknown payment method "'.$method.'".');
            }
            $tenders[] = [
                'method' => $method,
                'amount' => $amount,
                'reference' => trim((string) ($t['reference'] ?? '')) ?: null,
            ];
        }

        $tendered = round(array_sum(array_column($tenders, 'amount')), 2);
        if ($total > 0 && $tenders === []) {
            throw new PosException('Add a payment before completing the sale.');
        }
        if ($tendered + 0.001 < $total) {
            throw new PosException('Payment is short by '.number_format($total - $tendered, 2).' — collect the full amount.');
        }
        $change = round(max(0.0, $tendered - $total), 2);
        $cashTendered = round(array_sum(array_map(fn ($t) => $t['method'] === 'cash' ? $t['amount'] : 0.0, $tenders)), 2);
        if ($change > 0 && $cashTendered <= 0) {
            throw new PosException('Change can only be given from a Cash payment.');
        }
        if ($change > $cashTendered + 0.001) {
            throw new PosException('Change cannot exceed the cash received.');
        }

        $methods = array_values(array_unique(array_column($tenders, 'method')));
        $primaryMethod = count($methods) === 0 ? 'cash' : (count($methods) === 1 ? $methods[0] : 'split');

        $customerName = trim((string) ($payload['customer_name'] ?? ''));
        $customerPhone = trim((string) ($payload['customer_phone'] ?? ''));
        $customerEmail = trim((string) ($payload['customer_email'] ?? ''));
        $customerId = (int) ($payload['user_id'] ?? 0) ?: null;
        if ($customerId && ! User::query()->whereKey($customerId)->exists()) {
            $customerId = null;
        }

        $negativeAllowed = (string) Setting::get('pos_allow_negative_stock', '0') === '1';
        $note = trim((string) ($payload['note'] ?? ''));

        // Phase 21 — "Sold by" sales staff member: explicit pick, else the cashier's linked sales employee.
        $soldBy = $this->resolveSoldBy($payload['sold_by'] ?? null, $cashier);

        return DB::transaction(function () use ($shift, $cashier, $rows, $subtotal, $discount, $total, $tenders, $change, $cashTendered, $tendered, $primaryMethod, $customerName, $customerPhone, $customerEmail, $customerId, $negativeAllowed, $note, $soldBy): array {
            $lock = PosShift::query()->whereKey($shift->id)->lockForUpdate()->first();
            if (! $lock || $lock->status !== PosShift::STATUS_OPEN) {
                throw new PosException('This shift is closed — open a new shift to continue selling.');
            }
            $warehouse = Warehouse::query()->find($lock->warehouse_id);
            if (! $warehouse) {
                throw new PosException('The shift warehouse no longer exists.');
            }

            // Stock plan before any write (clear, product-named message) + cost snapshot rows
            // (weighted average cost of the sources drawn — Phase 19 COGS snapshot).
            // POS sells from the whole network: the shift warehouse first, then other company
            // warehouses, then vendor hubs (InventoryService::posStockSources()).
            $plans = [];
            foreach ($rows as $r) {
                $plans[$r['product']->id] = $this->stockPlan($r['product'], (int) $r['qty'], $warehouse, $negativeAllowed);
            }

            // ---- Order ----
            $order = Order::query()->create([
                'order_no' => 'TMP-'.uniqid(),
                'user_id' => $customerId,
                'vendor_id' => null,
                'channel' => Order::CHANNEL_POS,
                'warehouse_id' => $warehouse->id,
                'pos_shift_id' => $lock->id,
                'created_by' => $cashier->id,
                'sold_by_employee_id' => $soldBy?->id,
                'status' => Order::STATUS_DELIVERED,
                'payment_method' => $primaryMethod,
                'payment_status' => Order::PAYMENT_PAID,
                'subtotal' => $subtotal,
                'discount' => $discount,
                'delivery_fee' => 0,
                'total' => $total,
                'coupon_code' => null,
                'commission_amount' => 0,
                'customer_name' => $customerName !== '' ? $customerName : 'Walk-in Customer',
                'customer_phone' => $customerPhone,
                'customer_email' => $customerEmail !== '' ? $customerEmail : null,
                'ship_division' => 'Store Pickup',
                'ship_city' => 'Counter Sale',
                'ship_area' => null,
                'ship_address' => 'Store Pickup — Counter Sale',
                'ship_landmark' => null,
                'note' => $note !== '' ? $note : null,
                'placed_at' => now(),
            ]);
            $order->update(['order_no' => sprintf('UT-%s-%05d', now()->format('Y'), $order->id)]);

            // ---- Items + warehouse stock out (sale_pos ledger) ----
            $costTotal = 0.0;
            $commissionLines = [];
            foreach ($rows as $r) {
                $product = $r['product'];
                $plan = $plans[$product->id];
                $unitCost = $plan['unit_cost'];

                $item = OrderItem::query()->create([
                    'order_id' => $order->id,
                    'product_id' => $product->id,
                    'variant_id' => null,
                    'attributes' => null,
                    'vendor_id' => null, // POS sells from company warehouse stock — no vendor hub
                    'name' => $product->name,
                    'model_number' => $product->model_number,
                    'unit_price' => $r['price'],
                    'unit_cost' => $unitCost,
                    'quantity' => $r['qty'],
                    'line_total' => $r['line_total'],
                    'commission_amount' => 0,
                    'warranty_months' => (int) ($product->warranty_months ?? 0),
                ]);

                $costTotal += $r['qty'] * (float) ($unitCost ?? 0);
                $commissionLines[] = ['item' => $item, 'product' => $product, 'qty' => $r['qty'], 'line_total' => $r['line_total']];

                // Stock out — one ledger row per source warehouse (a hub row mirrors into the
                // vendor stock + vendor_stock_movements automatically inside apply()).
                foreach ($plan['takes'] as $take) {
                    $this->inventory->decrease($take['warehouse'], $product->id, $take['qty'], 'sale_pos', [
                        'reference_type' => 'order',
                        'reference_id' => $order->id,
                        'note' => 'POS sale '.$order->order_no.' — shift '.$lock->shift_no,
                        'user_id' => $cashier->id,
                        'allow_negative' => $negativeAllowed,
                    ]);
                }
            }

            // COGS snapshot (Phase 19) — qty × moving-average cost at the time of the sale.
            $order->forceFill(['cost_amount' => round($costTotal, 2)])->save();

            // Staff commission ledger (Phase 21) — positive rows for the Sold by employee. Never breaks the sale.
            if ($soldBy) {
                try {
                    $this->commission->recordSale($order, $soldBy, $commissionLines);
                } catch (\Throwable $e) {
                    Log::warning('Commission recording failed for POS order '.$order->id.': '.$e->getMessage());
                }
            }

            // ---- One paid payment row per tender ----
            foreach ($tenders as $t) {
                Payment::query()->create([
                    'order_id' => $order->id,
                    'method' => $t['method'],
                    'gateway_code' => 'pos',
                    'amount' => $t['amount'],
                    'status' => Payment::STATUS_PAID,
                    'reference' => $t['reference'],
                    'confirmed_by' => $cashier->id,
                    'verified_by' => $cashier->id,
                    'verified_at' => now(),
                    'paid_at' => now(),
                    'note' => 'POS sale — shift '.$lock->shift_no,
                ]);
            }

            // ---- Status log ----
            OrderStatusLog::query()->create([
                'order_id' => $order->id,
                'status' => Order::STATUS_DELIVERED,
                'note' => 'POS sale — shift '.$lock->shift_no.' · '.$cashier->name,
                'actor_type' => 'admin',
                'actor_id' => $cashier->id,
            ]);

            // ---- Shift running totals (cash net of change; everything else is "other") ----
            $cashNet = round($cashTendered - $change, 2);
            $other = round($tendered - $cashTendered, 2);
            $lock->forceFill([
                'cash_sales' => round((float) $lock->cash_sales + $cashNet, 2),
                'other_sales' => round((float) $lock->other_sales + $other, 2),
            ])->save();

            // Accounts (Phase 14) — Dr Cash / Bank, Cr Sales Revenue (idempotent, never breaks the sale).
            app(\App\Services\Accounts\LedgerService::class)->auto('pos_sale', ['order' => $order]);

            return [
                'order' => $order->refresh(),
                'change' => $change,
                'total' => $total,
                'tendered' => $tendered,
            ];
        });
    }

    /* ------------------------------------------------------------------ returns */

    /**
     * Return some or all lines of a POS sale.
     *
     * @param  array<int|string, int|string>  $quantities  order_item_id => quantity to return
     * @return array{return: PosReturn, refund: float}
     *
     * @throws PosException
     */
    public function returnSale(Order $order, array $quantities, int $actorId, ?string $reason = null, ?string $note = null): array
    {
        if ($order->channel !== Order::CHANNEL_POS) {
            throw new PosException('Only POS sales can be returned from the POS return screen.');
        }

        $clean = [];
        foreach ($quantities as $itemId => $qty) {
            $qty = (int) $qty;
            if ($qty > 0) {
                $clean[(int) $itemId] = $qty;
            }
        }
        if ($clean === []) {
            throw new PosException('Enter a return quantity for at least one item.');
        }

        $reason = $reason !== null && trim($reason) !== '' ? Str::limit(trim($reason), 150, '') : null;
        $note = $note !== null && trim($note) !== '' ? trim($note) : null;

        return DB::transaction(function () use ($order, $clean, $actorId, $reason, $note): array {
            $lock = Order::query()->whereKey($order->id)->lockForUpdate()->firstOrFail();
            $items = OrderItem::query()->where('order_id', $lock->id)->whereIn('id', array_keys($clean))->lockForUpdate()->get()->keyBy('id');

            // Already-returned quantity per order item on this sale.
            $returnedRows = PosReturnItem::query()
                ->whereIn('order_item_id', $items->keys()->all())
                ->whereIn('pos_return_id', PosReturn::query()->where('order_id', $lock->id)->select('id'))
                ->selectRaw('order_item_id, SUM(quantity) as q')
                ->groupBy('order_item_id')
                ->pluck('q', 'order_item_id');

            $rows = [];
            $refund = 0.0;
            foreach ($clean as $itemId => $qty) {
                $item = $items->get($itemId);
                if (! $item) {
                    throw new PosException('One of the selected items does not belong to this sale.');
                }
                $already = (int) ($returnedRows[$itemId] ?? 0);
                $remaining = (int) $item->quantity - $already;
                if ($qty > $remaining) {
                    throw new PosException(sprintf('Cannot return %d × %s — only %d left returnable.', $qty, Str::limit($item->name, 50), max(0, $remaining)));
                }
                $lineRefund = round((float) $item->unit_price * $qty, 2);
                $refund += $lineRefund;
                $rows[] = ['item' => $item, 'qty' => $qty, 'unit_price' => (float) $item->unit_price, 'refund' => $lineRefund];
            }
            $refund = round($refund, 2);

            // Open shift of the staff member processing the return (if any) — drives expected cash.
            $shift = PosShift::query()->where('user_id', $actorId)->where('status', PosShift::STATUS_OPEN)->lockForUpdate()->first();
            $warehouse = $lock->warehouse_id ? Warehouse::query()->find($lock->warehouse_id) : null;

            // Warehouses the sale actually drew from — a POS sale can pull stock from hubs too.
            $takenByProduct = InventoryMovement::query()
                ->where('type', 'sale_pos')
                ->where('reference_type', 'order')
                ->where('reference_id', $lock->id)
                ->whereIn('product_id', array_map(fn (array $r) => (int) $r['item']->product_id, $rows))
                ->orderBy('id')
                ->get(['warehouse_id', 'product_id', 'quantity_change'])
                ->groupBy('product_id');

            // Stock already put back by earlier returns on this sale, per "product|warehouse".
            $restocked = InventoryMovement::query()
                ->where('type', 'return_in')
                ->where('reference_type', 'pos_return')
                ->whereIn('reference_id', PosReturn::query()->where('order_id', $lock->id)->select('id'))
                ->get(['warehouse_id', 'product_id', 'quantity_change'])
                ->groupBy(fn ($m) => $m->product_id.'|'.$m->warehouse_id)
                ->map(fn ($group) => (int) $group->sum('quantity_change'));

            $return = PosReturn::query()->create([
                'return_no' => $this->nextNumber('PR', PosReturn::class, 'return_no'),
                'order_id' => $lock->id,
                'pos_shift_id' => $shift?->id,
                'warehouse_id' => $lock->warehouse_id,
                'amount' => $refund,
                'reason' => $reason,
                'note' => $note,
                'created_by' => $actorId,
                'returned_at' => now(),
            ]);

            foreach ($rows as $r) {
                PosReturnItem::query()->create([
                    'pos_return_id' => $return->id,
                    'order_item_id' => $r['item']->id,
                    'product_id' => $r['item']->product_id,
                    'quantity' => $r['qty'],
                    'unit_price' => $r['unit_price'],
                    'refund_amount' => $r['refund'],
                ]);

                // Back into the warehouse(s) the sale came from (legacy rows: the order's warehouse).
                $left = (int) $r['qty'];
                $productId = (int) $r['item']->product_id;
                foreach (($takenByProduct->get($productId) ?? collect()) as $move) {
                    if ($left <= 0) {
                        break;
                    }
                    $cap = abs((int) $move->quantity_change) - (int) ($restocked[$productId.'|'.$move->warehouse_id] ?? 0);
                    if ($cap <= 0) {
                        continue;
                    }
                    $sourceWarehouse = Warehouse::query()->find($move->warehouse_id);
                    if (! $sourceWarehouse) {
                        continue;
                    }
                    $putBack = min($left, $cap);
                    $this->inventory->increase($sourceWarehouse, $productId, $putBack, 'return_in', [
                        'reference_type' => 'pos_return',
                        'reference_id' => $return->id,
                        'note' => 'POS return '.$return->return_no.' — order '.$lock->order_no,
                        'user_id' => $actorId,
                    ]);
                    $left -= $putBack;
                }
                if ($left > 0 && $warehouse) {
                    $this->inventory->increase($warehouse, $productId, $left, 'return_in', [
                        'reference_type' => 'pos_return',
                        'reference_id' => $return->id,
                        'note' => 'POS return '.$return->return_no.' — order '.$lock->order_no,
                        'user_id' => $actorId,
                    ]);
                }
            }

            // Staff commission clawback (Phase 21) — negative ledger rows for the returned lines. Never breaks the return.
            try {
                $this->commission->reverseReturn($return, $lock, $rows === [] ? [] : array_reduce($rows, function (array $carry, array $r): array {
                    $carry[$r['item']->id] = ($carry[$r['item']->id] ?? 0) + (int) $r['qty'];

                    return $carry;
                }, []));
            } catch (\Throwable $e) {
                Log::warning('Commission reversal failed for POS return '.$return->id.': '.$e->getMessage());
            }

            // Refund the collected payments through the PaymentService (single door for payment state).
            foreach (Payment::query()->where('order_id', $lock->id)->where('status', Payment::STATUS_PAID)->get() as $payment) {
                $this->payments->refund($payment, $refund, 'POS return '.$return->return_no.($reason ? ' — '.$reason : ''), 'admin', $actorId);
            }

            // Order → returned (state_group completed, counts_as_sale = 0 → no hub hooks fire).
            $statusNote = 'POS return '.$return->return_no.' — '.($reason ?: 'Customer return');
            $changed = $this->statuses->change($lock, Order::STATUS_RETURNED, $statusNote, 'admin', $actorId);
            if (! $changed) {
                OrderStatusLog::query()->create([
                    'order_id' => $lock->id,
                    'status' => Order::STATUS_RETURNED,
                    'note' => $statusNote,
                    'actor_type' => 'admin',
                    'actor_id' => $actorId,
                ]);
            }
            if ($lock->payment_status !== Order::PAYMENT_REFUNDED) {
                $lock->forceFill(['payment_status' => Order::PAYMENT_REFUNDED])->save();
            }

            if ($shift) {
                $shift->forceFill(['refunds_total' => round((float) $shift->refunds_total + $refund, 2)])->save();
            }

            // Accounts (Phase 14) — Dr Sales Return & Refunds, Cr Cash.
            app(\App\Services\Accounts\LedgerService::class)->auto('pos_return', ['return' => $return, 'order' => $lock]);

            return ['return' => $return, 'refund' => $refund];
        });
    }

    /** Quantity already returned per order item: [order_item_id => qty]. */
    public function returnedQuantities(Order $order): array
    {
        return PosReturnItem::query()
            ->whereIn('pos_return_id', PosReturn::query()->where('order_id', $order->id)->select('id'))
            ->selectRaw('order_item_id, SUM(quantity) as q')
            ->groupBy('order_item_id')
            ->pluck('q', 'order_item_id')
            ->map(fn ($q) => (int) $q)
            ->all();
    }

    /* ------------------------------------------------------------------ helpers */

    /**
     * Work out which warehouses a POS sale line is drawn from + its weighted-average unit cost.
     * Normal mode: shift warehouse → other company warehouses → vendor hubs (never negative).
     * Negative-allowed mode: everything comes off the shift warehouse (may go negative), as before.
     *
     * @return array{takes: array<int, array{warehouse: Warehouse, qty: int}>, unit_cost: ?float}
     *
     * @throws PosException when the network does not hold enough stock
     */
    private function stockPlan(Product $product, int $qty, Warehouse $shiftWarehouse, bool $negativeAllowed): array
    {
        if ($negativeAllowed) {
            $row = WarehouseStock::query()
                ->where('warehouse_id', $shiftWarehouse->id)
                ->where('product_id', $product->id)
                ->whereNull('variant_id')
                ->first(['avg_cost']);

            return [
                'takes' => [['warehouse' => $shiftWarehouse, 'qty' => $qty]],
                'unit_cost' => $row && $row->avg_cost !== null ? round((float) $row->avg_cost, 2) : null,
            ];
        }

        $sources = $this->inventory->posStockSources((int) $product->id, (int) $shiftWarehouse->id);
        $available = array_sum(array_column($sources, 'quantity'));
        if ($available < $qty) {
            throw new PosException(sprintf(
                'Not enough stock of %s — available %d, needed %d.',
                Str::limit($product->name, 60), max(0, $available), $qty
            ));
        }

        $takes = [];
        $remaining = $qty;
        $costSum = 0.0;
        $costQty = 0;
        foreach ($sources as $source) {
            if ($remaining <= 0) {
                break;
            }
            $take = min($remaining, (int) $source['quantity']);
            if ($take <= 0) {
                continue;
            }
            $takes[] = ['warehouse' => $source['warehouse'], 'qty' => $take];
            if ($source['avg_cost'] !== null) {
                $costSum += $take * (float) $source['avg_cost'];
                $costQty += $take;
            }
            $remaining -= $take;
        }

        return [
            'takes' => $takes,
            'unit_cost' => $costQty > 0 ? round($costSum / $costQty, 2) : null,
        ];
    }

    /**
     * Resolve the "Sold by" sales staff employee for a POS sale.
     * Explicit id → must be an active sales-staff employee; empty → the cashier's linked employee (if any).
     */
    private function resolveSoldBy(mixed $soldBy, User $cashier): ?Employee
    {
        $id = (int) $soldBy;
        if ($id > 0) {
            $employee = Employee::query()->find($id);
            if (! $employee || ! $employee->is_sales_staff) {
                throw new PosException('Pick a valid sales staff member for "Sold by".');
            }
            if ($employee->status !== Employee::STATUS_ACTIVE) {
                throw new PosException($employee->name.' is not an active employee — pick another sales staff member.');
            }

            return $employee;
        }

        return Employee::query()
            ->where('user_id', $cashier->id)
            ->where('is_sales_staff', true)
            ->where('status', Employee::STATUS_ACTIVE)
            ->first();
    }

    /** Shift headline numbers for the shift detail page. */
    public function summary(PosShift $shift): array
    {
        $orders = Order::query()->where('pos_shift_id', $shift->id);

        $byMethod = Payment::query()
            ->whereIn('order_id', Order::query()->where('pos_shift_id', $shift->id)->select('id'))
            ->selectRaw('method, COUNT(*) as c, COALESCE(SUM(amount), 0) as total')
            ->groupBy('method')
            ->orderBy('method')
            ->get()
            ->keyBy('method');

        return [
            'sales_count' => (clone $orders)->count(),
            'gross' => round((float) (clone $orders)->sum('total'), 2),
            'discount' => round((float) (clone $orders)->sum('discount'), 2),
            'by_method' => $byMethod,
            'returns_count' => PosReturn::query()->where('pos_shift_id', $shift->id)->count(),
            'returns_total' => round((float) PosReturn::query()->where('pos_shift_id', $shift->id)->sum('amount'), 2),
        ];
    }

    /** Discount amount for a subtotal, capped by pos_discount_max_percent. */
    private function resolveDiscount(float $subtotal, string $type, mixed $value): float
    {
        $value = round((float) $value, 2);
        if ($type === '' || $value <= 0 || $subtotal <= 0) {
            return 0.0;
        }

        $maxPercent = max(0.0, min(100.0, (float) Setting::get('pos_discount_max_percent', '0')));
        $cap = round($subtotal * $maxPercent / 100, 2);
        $limitText = rtrim(rtrim(number_format($maxPercent, 2, '.', ''), '0'), '.');

        if ($type === 'percent') {
            if ($value > $maxPercent + 0.0001) {
                throw new PosException('Discount cannot exceed '.$limitText.'% of the bill (POS discount limit).');
            }

            return round($subtotal * $value / 100, 2);
        }

        if ($type === 'fixed') {
            $amount = min($value, $subtotal);
            if ($amount > $cap + 0.001) {
                throw new PosException('Discount cannot exceed '.$limitText.'% of the bill (max '.number_format($cap, 2).' on this sale).');
            }

            return round($amount, 2);
        }

        throw new PosException('Unknown discount type.');
    }

    /** SH-2026-00001 / PR-2026-00001 — yearly sequence based on the latest document. */
    private function nextNumber(string $prefix, string $modelClass, string $column): string
    {
        $year = Clock::now()->year;
        $like = $prefix.'-'.$year.'-%';
        $last = $modelClass::query()->where($column, 'like', $like)->orderByDesc($column)->value($column);
        $seq = $last ? ((int) substr((string) $last, strrpos((string) $last, '-') + 1)) + 1 : 1;

        return sprintf('%s-%s-%05d', $prefix, $year, $seq);
    }
}
