<?php

namespace App\Services\Inventory;

use App\Models\InventoryMovement;
use App\Models\Product;
use App\Models\ProductVendorStock;
use App\Models\PurchaseOrder;
use App\Models\StockAdjustment;
use App\Models\StockTransfer;
use App\Models\Vendor;
use App\Models\VendorStockMovement;
use App\Models\Warehouse;
use App\Models\WarehouseStock;
use App\Support\Clock;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * InventoryService — the single door for every warehouse stock change (Phase 12).
 *
 * All quantities move through apply(): DB::transaction + lockForUpdate on the stock row,
 * a guard against negative stock (unless inventory.allow_negative_stock is on), moving-average
 * cost on inbound lines with a unit cost, and one inventory_movements ledger row per change.
 *
 * Online (web) orders keep using the vendor hub stock — from Phase 19 every vendor hub is a real
 * warehouse row (type = hub, vendor_id set): hub stock lives in warehouse_stock and is mirrored into
 * product_vendor_stock on every change (HubStockService).
 */
class InventoryService
{
    public function __construct(private readonly HubStockService $hubs)
    {
    }

    public function allowNegative(): bool
    {
        return (string) \App\Models\Setting::get('inventory.allow_negative_stock', '0') === '1';
    }

    public function defaultThreshold(): int
    {
        return max(0, (int) \App\Models\Setting::get('inventory.low_stock_default', '3'));
    }

    /* ------------------------------------------------------------------ core */

    /**
     * Apply a stock change to one warehouse × product row and write the ledger row.
     *
     * @param  array{variant_id?: ?int, unit_cost?: float|int|string|null, reference_type?: ?string, reference_id?: ?int, note?: ?string, user_id?: ?int, occurred_at?: mixed, allow_negative?: bool}  $opts
     *
     * @throws InventoryException when the change would push stock below zero (and negatives are off)
     */
    public function apply(Warehouse $warehouse, int $productId, int $qtyChange, string $type, array $opts = []): InventoryMovement
    {
        $opts = array_merge([
            'variant_id' => null,
            'unit_cost' => null,
            'reference_type' => null,
            'reference_id' => null,
            'note' => null,
            'user_id' => null,
            'occurred_at' => null,
            'allow_negative' => false,
        ], $opts);

        if ($qtyChange === 0) {
            throw new InventoryException('A stock movement must change the quantity by at least 1.');
        }

        return DB::transaction(function () use ($warehouse, $productId, $qtyChange, $type, $opts): InventoryMovement {
            $row = $this->lockRow($warehouse, $productId, $opts['variant_id'], true);

            $before = (int) $row->quantity;
            $after = $before + $qtyChange;

            if ($after < 0 && ! $this->allowNegative() && empty($opts['allow_negative'])) {
                $product = Product::withTrashed()->find($productId);
                $name = $product?->name ?? 'product #'.$productId;

                throw new InventoryException(sprintf(
                    'Not enough stock of %s at %s — available %d, needed %d.',
                    Str::limit($name, 60), $warehouse->name, $before, abs($qtyChange)
                ));
            }

            $row->quantity = $after;

            // Moving average cost: only inbound lines that carry a unit cost move the average.
            if ($qtyChange > 0 && $opts['unit_cost'] !== null && $opts['unit_cost'] !== '') {
                $unitCost = round((float) $opts['unit_cost'], 2);
                $oldAvg = $row->avg_cost !== null ? (float) $row->avg_cost : null;
                $oldQty = max(0, $before);

                if ($oldQty <= 0 || $oldAvg === null) {
                    $row->avg_cost = $unitCost;
                } else {
                    $row->avg_cost = round((($oldQty * $oldAvg) + ($qtyChange * $unitCost)) / ($oldQty + $qtyChange), 2);
                }
            }

            $row->save();

            // Phase 19 — a vendor hub is a warehouse row too: mirror the change into product_vendor_stock
            // (+ vendor_stock_movements) so the online storefront and the vendor portal stay in step.
            if ($warehouse->type === 'hub' && $warehouse->vendor_id) {
                $this->hubs->mirrorFromWarehouse($warehouse, $row, $qtyChange, $type, $opts);
            }

            return InventoryMovement::query()->create([
                'warehouse_id' => $warehouse->id,
                'product_id' => $productId,
                'variant_id' => $opts['variant_id'],
                'type' => $type,
                'quantity_change' => $qtyChange,
                'quantity_after' => $after,
                'unit_cost' => ($opts['unit_cost'] !== null && $opts['unit_cost'] !== '') ? round((float) $opts['unit_cost'], 2) : null,
                'reference_type' => $opts['reference_type'],
                'reference_id' => $opts['reference_id'],
                'note' => $opts['note'] !== null && $opts['note'] !== '' ? Str::limit((string) $opts['note'], 250, '') : null,
                'user_id' => $opts['user_id'],
                'occurred_at' => $opts['occurred_at'] ?? now(),
            ]);
        });
    }

    /** Outbound helper (POS sale, damage, …) — decreases stock, refuses to go negative by default. */
    public function decrease(Warehouse $warehouse, int $productId, int $qty, string $type = 'sale_pos', array $opts = []): InventoryMovement
    {
        return $this->apply($warehouse, $productId, -abs($qty), $type, $opts);
    }

    /** Inbound helper (return_in, …) — increases stock. */
    public function increase(Warehouse $warehouse, int $productId, int $qty, string $type = 'return_in', array $opts = []): InventoryMovement
    {
        return $this->apply($warehouse, $productId, abs($qty), $type, $opts);
    }

    /** Total stock breakdown for a product: own warehouses vs vendor hubs. */
    public function totalStock(Product $product): array
    {
        $warehouse = (int) WarehouseStock::query()->where('product_id', $product->id)
            ->whereHas('warehouse', fn ($q) => $q->where('type', '!=', 'hub'))
            ->sum('quantity');
        $hub = (int) ProductVendorStock::query()->where('product_id', $product->id)->sum('quantity');

        return ['warehouse' => $warehouse, 'hub' => $hub, 'total' => $warehouse + $hub];
    }

    /* ------------------------------------------------------------------ POS stock availability */

    /**
     * POS sellable stock — total quantity per product across every active warehouse
     * (company warehouses + vendor hubs). Keyed by product id.
     *
     * @param  array<int, int|string>  $productIds
     * @return array<int, int>
     */
    public function posStockTotals(array $productIds): array
    {
        $ids = array_values(array_unique(array_map('intval', $productIds)));
        if ($ids === []) {
            return [];
        }

        return WarehouseStock::query()
            ->join('warehouses', 'warehouses.id', '=', 'warehouse_stock.warehouse_id')
            ->where('warehouses.is_active', true)
            ->whereNull('warehouse_stock.variant_id')
            ->whereIn('warehouse_stock.product_id', $ids)
            ->groupBy('warehouse_stock.product_id')
            ->selectRaw('warehouse_stock.product_id as pid, SUM(warehouse_stock.quantity) as qty')
            ->pluck('qty', 'pid')
            ->map(fn ($qty) => (int) $qty)
            ->all();
    }

    /**
     * Where a POS sale draws stock from, in order: the shift warehouse first, then other active
     * company warehouses, then active vendor hubs (fullest hub first). Only rows with stock > 0.
     *
     * @return array<int, array{warehouse: Warehouse, quantity: int, avg_cost: ?float}>
     */
    public function posStockSources(int $productId, int $primaryWarehouseId): array
    {
        $rows = WarehouseStock::query()
            ->with('warehouse')
            ->where('product_id', $productId)
            ->whereNull('variant_id')
            ->where('quantity', '>', 0)
            ->whereHas('warehouse', fn ($w) => $w->where('is_active', true))
            ->get()
            ->filter(fn (WarehouseStock $row) => $row->warehouse !== null);

        $rank = function (WarehouseStock $row) use ($primaryWarehouseId): array {
            $warehouse = $row->warehouse;
            if ((int) $warehouse->id === $primaryWarehouseId) {
                return [0, 0, (int) $warehouse->id];
            }
            if ($warehouse->type !== 'hub') {
                return [1, 0, (int) $warehouse->id];
            }

            return [2, -(int) $row->quantity, (int) $warehouse->id];
        };

        return $rows->sort(fn (WarehouseStock $a, WarehouseStock $b) => $rank($a) <=> $rank($b))
            ->map(fn (WarehouseStock $row) => [
                'warehouse' => $row->warehouse,
                'quantity' => (int) $row->quantity,
                'avg_cost' => $row->avg_cost !== null ? (float) $row->avg_cost : null,
            ])
            ->values()
            ->all();
    }

    /* ------------------------------------------------------------------ purchase orders */

    /**
     * @param  array{supplier_id: int, warehouse_id: int, expected_at?: ?string, discount?: float|string|null, transport_cost?: float|string|null, paid_amount?: float|string|null, note?: ?string}  $data
     * @param  array<int, array{product_id: int, quantity_ordered: int, unit_cost: float|string}>  $items
     */
    public function createPurchaseOrder(array $data, array $items, ?int $actorId = null): PurchaseOrder
    {
        $clean = $this->cleanPurchaseItems($items);

        return DB::transaction(function () use ($data, $clean, $actorId): PurchaseOrder {
            $totals = $this->poTotals($clean, $data);

            $po = PurchaseOrder::query()->create([
                'po_no' => $this->nextNumber('PO', PurchaseOrder::class, 'po_no'),
                'supplier_id' => (int) $data['supplier_id'],
                'warehouse_id' => (int) $data['warehouse_id'],
                'status' => PurchaseOrder::STATUS_DRAFT,
                'expected_at' => $data['expected_at'] ?? null,
                'subtotal' => $totals['subtotal'],
                'discount' => $totals['discount'],
                'transport_cost' => $totals['transport_cost'],
                'total' => $totals['total'],
                'paid_amount' => $totals['paid_amount'],
                'note' => $data['note'] ?? null,
                'created_by' => $actorId,
            ]);

            $po->items()->createMany($clean);

            return $po->refresh()->load('items');
        });
    }

    /**
     * Replace a draft PO's header + lines. Ordered / received POs can no longer be edited.
     *
     * @param  array<string, mixed>  $data
     * @param  array<int, array{product_id: int, quantity_ordered: int, unit_cost: float|string}>  $items
     */
    public function updatePurchaseOrder(PurchaseOrder $po, array $data, array $items): PurchaseOrder
    {
        $clean = $this->cleanPurchaseItems($items);

        return DB::transaction(function () use ($po, $data, $clean): PurchaseOrder {
            $po = PurchaseOrder::query()->whereKey($po->id)->lockForUpdate()->firstOrFail();

            if ($po->status !== PurchaseOrder::STATUS_DRAFT) {
                throw new InventoryException('Only draft purchase orders can be edited — '.$po->po_no.' is '.$po->statusLabel().'.');
            }

            $totals = $this->poTotals($clean, $data);

            $po->fill([
                'supplier_id' => (int) $data['supplier_id'],
                'warehouse_id' => (int) $data['warehouse_id'],
                'expected_at' => $data['expected_at'] ?? null,
                'subtotal' => $totals['subtotal'],
                'discount' => $totals['discount'],
                'transport_cost' => $totals['transport_cost'],
                'total' => $totals['total'],
                // paid_amount is maintained by Supply Chain payments (SupplierLedgerService::syncPurchaseOrderPaid) —
                // editing a draft PO never touches it.
                'note' => $data['note'] ?? null,
            ])->save();

            $po->items()->delete();
            $po->items()->createMany($clean);

            return $po->refresh()->load('items');
        });
    }

    /** 'order' (draft → ordered) or 'cancel' (draft/ordered/partially_received → cancelled). */
    public function setPurchaseOrderStatus(PurchaseOrder $po, string $action): PurchaseOrder
    {
        return DB::transaction(function () use ($po, $action): PurchaseOrder {
            $po = PurchaseOrder::query()->whereKey($po->id)->lockForUpdate()->firstOrFail();

            if ($action === 'order') {
                if ($po->status !== PurchaseOrder::STATUS_DRAFT) {
                    throw new InventoryException('Only draft purchase orders can be marked as ordered.');
                }
                if (! $po->items()->exists()) {
                    throw new InventoryException('Add at least one product line before ordering this purchase order.');
                }
                $po->status = PurchaseOrder::STATUS_ORDERED;
            } elseif ($action === 'cancel') {
                if (! in_array($po->status, [PurchaseOrder::STATUS_DRAFT, PurchaseOrder::STATUS_ORDERED, PurchaseOrder::STATUS_PARTIAL], true)) {
                    throw new InventoryException('A '.$po->statusLabel().' purchase order cannot be cancelled.');
                }
                $po->status = PurchaseOrder::STATUS_CANCELLED;
            } else {
                throw new InventoryException('Unknown purchase order action.');
            }

            $po->save();

            return $po;
        });
    }

    /**
     * Receive stock against an ordered / partially received PO.
     * $quantities = [purchase_order_item_id => received now]. Rows with 0 are ignored.
     * Increases warehouse stock (+ moving-average cost) and writes type "purchase" movements.
     *
     * @param  array<int|string, int|string|null>  $quantities
     */
    public function receivePurchase(PurchaseOrder $po, array $quantities, ?int $actorId = null): PurchaseOrder
    {
        return DB::transaction(function () use ($po, $quantities, $actorId): PurchaseOrder {
            $po = PurchaseOrder::query()->whereKey($po->id)->lockForUpdate()->firstOrFail();

            if (! in_array($po->status, [PurchaseOrder::STATUS_ORDERED, PurchaseOrder::STATUS_PARTIAL], true)) {
                throw new InventoryException('Only ordered or partially received purchase orders can receive stock.');
            }

            $warehouse = Warehouse::query()->findOrFail($po->warehouse_id);
            $po->load('items');

            // Validate & plan every line first so a bad line never leaves a half-received PO.
            $plan = [];
            foreach ($po->items as $item) {
                $qty = (int) ($quantities[$item->id] ?? 0);
                if ($qty <= 0) {
                    continue;
                }
                $remaining = $item->remaining();
                if ($qty > $remaining) {
                    throw new InventoryException('Line "'.$this->productName($item->product_id).'": received '.$qty.' exceeds the remaining '.$remaining.' ordered.');
                }
                $plan[] = ['item' => $item, 'qty' => $qty];
            }

            if ($plan === []) {
                throw new InventoryException('Enter a received quantity for at least one line.');
            }

            $receivedValue = 0.0;

            foreach ($plan as $entry) {
                /** @var \App\Models\PurchaseOrderItem $item */
                $item = $entry['item'];
                $qty = $entry['qty'];

                $this->apply($warehouse, $item->product_id, $qty, 'purchase', [
                    'variant_id' => $item->variant_id,
                    'unit_cost' => $item->unit_cost,
                    'reference_type' => 'purchase_order',
                    'reference_id' => $po->id,
                    'note' => 'Received against '.$po->po_no,
                    'user_id' => $actorId,
                ]);

                $receivedValue = round($receivedValue + $qty * (float) $item->unit_cost, 2);

                $item->quantity_received = (int) $item->quantity_received + $qty;
                $item->save();
            }

            $po->refresh()->load('items');
            $allReceived = $po->items->every(fn ($i): bool => (int) $i->quantity_received >= (int) $i->quantity_ordered);
            $po->status = $allReceived ? PurchaseOrder::STATUS_RECEIVED : PurchaseOrder::STATUS_PARTIAL;
            $po->save();

            // Supply Chain (Phase 18) — remember what this supplier charges for the product
            // (price list: last purchase price + date; first price fills the agreed purchase price).
            foreach ($plan as $entry) {
                /** @var \App\Models\PurchaseOrderItem $item */
                $item = $entry['item'];
                $sp = \App\Models\SupplierProduct::query()->firstOrNew([
                    'supplier_id' => $po->supplier_id,
                    'product_id' => $item->product_id,
                ]);
                if (! $sp->exists || $sp->purchase_price === null) {
                    $sp->purchase_price = $item->unit_cost;
                }
                $sp->last_purchase_price = $item->unit_cost;
                $sp->last_purchased_at = Clock::today()->format('Y-m-d');
                $sp->save();
            }

            // Accounts (Phase 14) — Dr Inventory, Cr Accounts Payable (supplier). Payments to the supplier
            // are posted separately by Supply Chain (Phase 18): Dr Accounts Payable (supplier) / Cr Cash-Bank.
            if ($receivedValue > 0) {
                app(\App\Services\Accounts\LedgerService::class)->auto('purchase', [
                    'po' => $po,
                    'value' => $receivedValue,
                ]);
            }

            return $po;
        });
    }

    /* ------------------------------------------------------------------ stock transfers */

    /**
     * @param  array{from_warehouse_id: int, to_warehouse_id?: ?int, to_vendor_id?: ?int, note?: ?string}  $data
     * @param  array<int, array{product_id: int, quantity: int}>  $items
     */
    public function createTransfer(array $data, array $items, ?int $actorId = null): StockTransfer
    {
        $fromId = (int) $data['from_warehouse_id'];
        $toWarehouseId = ! empty($data['to_warehouse_id']) ? (int) $data['to_warehouse_id'] : null;
        $toVendorId = ! empty($data['to_vendor_id']) ? (int) $data['to_vendor_id'] : null;

        if (! $toWarehouseId && ! $toVendorId) {
            throw new InventoryException('Choose a destination — another warehouse or a vendor hub.');
        }
        if ($toWarehouseId && $toVendorId) {
            throw new InventoryException('A transfer goes to either a warehouse or a vendor hub, not both.');
        }
        if ($toWarehouseId && $toWarehouseId === $fromId) {
            throw new InventoryException('The destination warehouse must be different from the source warehouse.');
        }

        $clean = $this->cleanTransferItems($items);

        return DB::transaction(function () use ($fromId, $toWarehouseId, $toVendorId, $data, $clean, $actorId): StockTransfer {
            $transfer = StockTransfer::query()->create([
                'transfer_no' => $this->nextNumber('TR', StockTransfer::class, 'transfer_no'),
                'from_warehouse_id' => $fromId,
                'to_warehouse_id' => $toWarehouseId,
                'to_vendor_id' => $toVendorId,
                'status' => StockTransfer::STATUS_DRAFT,
                'note' => $data['note'] ?? null,
                'created_by' => $actorId,
            ]);

            $transfer->items()->createMany($clean);

            return $transfer->refresh()->load('items');
        });
    }

    /** Draft → in transit: source stock decreases (transfer_out movements). */
    public function dispatchTransfer(StockTransfer $transfer, ?int $actorId = null): StockTransfer
    {
        return DB::transaction(function () use ($transfer, $actorId): StockTransfer {
            $t = StockTransfer::query()->whereKey($transfer->id)->lockForUpdate()->firstOrFail();

            if ($t->status !== StockTransfer::STATUS_DRAFT) {
                throw new InventoryException('Only draft transfers can be dispatched — '.$t->transfer_no.' is '.$t->statusLabel().'.');
            }

            $from = Warehouse::query()->findOrFail($t->from_warehouse_id);
            $to = $this->transferDestinationLabel($t);

            foreach ($t->items as $item) {
                $this->apply($from, $item->product_id, -$item->quantity, 'transfer_out', [
                    'variant_id' => $item->variant_id,
                    'reference_type' => 'stock_transfer',
                    'reference_id' => $t->id,
                    'note' => 'Transfer '.$t->transfer_no.' → '.$to,
                    'user_id' => $actorId,
                ]);
            }

            $t->status = StockTransfer::STATUS_IN_TRANSIT;
            $t->sent_at = now();
            $t->save();

            return $t;
        });
    }

    /**
     * In transit → completed: destination warehouse stock increases (transfer_in) OR
     * a vendor hub's product_vendor_stock is topped up (+ vendor_stock_movements transfer_in).
     */
    public function completeTransfer(StockTransfer $transfer, ?int $actorId = null): StockTransfer
    {
        return DB::transaction(function () use ($transfer, $actorId): StockTransfer {
            $t = StockTransfer::query()->whereKey($transfer->id)->lockForUpdate()->firstOrFail();

            if ($t->status !== StockTransfer::STATUS_IN_TRANSIT) {
                throw new InventoryException('Only in-transit transfers can be completed — '.$t->transfer_no.' is '.$t->statusLabel().'.');
            }

            $from = Warehouse::query()->findOrFail($t->from_warehouse_id);

            if ($t->to_warehouse_id) {
                $to = Warehouse::query()->findOrFail($t->to_warehouse_id);

                foreach ($t->items as $item) {
                    $this->apply($to, $item->product_id, $item->quantity, 'transfer_in', [
                        'variant_id' => $item->variant_id,
                        'reference_type' => 'stock_transfer',
                        'reference_id' => $t->id,
                        'note' => 'Transfer '.$t->transfer_no.' from '.$from->name,
                        'user_id' => $actorId,
                    ]);
                }
            } elseif ($t->to_vendor_id) {
                $vendor = Vendor::query()->findOrFail($t->to_vendor_id);

                foreach ($t->items as $item) {
                    $this->receiveToVendorHub($vendor, $item->product_id, $item->variant_id, $item->quantity, $t, $from, $actorId);
                }
            } else {
                throw new InventoryException('This transfer has no destination.');
            }

            $t->status = StockTransfer::STATUS_COMPLETED;
            $t->completed_at = now();
            $t->save();

            return $t;
        });
    }

    /** Cancel a draft or in-transit transfer — in-transit stock returns to the source warehouse. */
    public function cancelTransfer(StockTransfer $transfer, ?int $actorId = null): StockTransfer
    {
        return DB::transaction(function () use ($transfer, $actorId): StockTransfer {
            $t = StockTransfer::query()->whereKey($transfer->id)->lockForUpdate()->firstOrFail();

            if ($t->status === StockTransfer::STATUS_COMPLETED) {
                throw new InventoryException('Completed transfers cannot be cancelled.');
            }
            if ($t->status === StockTransfer::STATUS_CANCELLED) {
                throw new InventoryException('This transfer is already cancelled.');
            }

            if ($t->status === StockTransfer::STATUS_IN_TRANSIT) {
                $from = Warehouse::query()->findOrFail($t->from_warehouse_id);

                foreach ($t->items as $item) {
                    $this->apply($from, $item->product_id, $item->quantity, 'transfer_in', [
                        'variant_id' => $item->variant_id,
                        'reference_type' => 'stock_transfer',
                        'reference_id' => $t->id,
                        'note' => 'Transfer '.$t->transfer_no.' cancelled — stock returned to '.$from->name,
                        'user_id' => $actorId,
                    ]);
                }
            }

            $t->status = StockTransfer::STATUS_CANCELLED;
            $t->save();

            return $t;
        });
    }

    /* ------------------------------------------------------------------ stock adjustments */

    /**
     * Create an adjustment document and post its lines immediately.
     * Sign handling: damage → always negative, opening → always positive, adjustment / return → as entered.
     *
     * @param  array<int, array{product_id: int, quantity_change: int|string, unit_cost?: float|string|null}>  $lines
     */
    public function createAdjustment(Warehouse $warehouse, string $type, string $reason, ?string $note, array $lines, ?int $actorId = null): StockAdjustment
    {
        if (! array_key_exists($type, StockAdjustment::TYPES)) {
            throw new InventoryException('Unknown adjustment type.');
        }

        $reason = trim($reason);
        if ($reason === '') {
            throw new InventoryException('Give a reason for the adjustment.');
        }

        $clean = [];
        foreach ($lines as $line) {
            $productId = (int) ($line['product_id'] ?? 0);
            $change = (int) ($line['quantity_change'] ?? 0);
            if ($productId <= 0 || $change === 0) {
                continue;
            }
            if ($type === 'damage') {
                $change = -abs($change);
            } elseif ($type === 'opening') {
                $change = abs($change);
            }
            $clean[] = [
                'product_id' => $productId,
                'variant_id' => null,
                'quantity_change' => $change,
                'unit_cost' => isset($line['unit_cost']) && $line['unit_cost'] !== '' && $line['unit_cost'] !== null ? round((float) $line['unit_cost'], 2) : null,
            ];
        }

        if ($clean === []) {
            throw new InventoryException('Add at least one product line with a non-zero quantity.');
        }

        return DB::transaction(function () use ($warehouse, $type, $reason, $note, $clean, $actorId): StockAdjustment {
            $adjustedAt = now();

            $adjustment = StockAdjustment::query()->create([
                'adjustment_no' => $this->nextNumber('ADJ', StockAdjustment::class, 'adjustment_no'),
                'warehouse_id' => $warehouse->id,
                'type' => $type,
                'reason' => Str::limit($reason, 150, ''),
                'note' => $note ?: null,
                'created_by' => $actorId,
                'adjusted_at' => $adjustedAt,
            ]);

            foreach ($clean as $line) {
                $change = $line['quantity_change'];

                $movementType = match (true) {
                    $type === 'opening' => 'opening',
                    $type === 'damage' => 'damage',
                    $type === 'return' => $change >= 0 ? 'return_in' : 'adjustment_out',
                    default => $change >= 0 ? 'adjustment_in' : 'adjustment_out',
                };

                $adjustment->items()->create($line);

                $this->apply($warehouse, $line['product_id'], $change, $movementType, [
                    'unit_cost' => $line['unit_cost'],
                    'reference_type' => 'stock_adjustment',
                    'reference_id' => $adjustment->id,
                    'note' => $reason.($note ? ' — '.$note : ''),
                    'user_id' => $actorId,
                    'occurred_at' => $adjustedAt,
                ]);
            }

            return $adjustment->refresh()->load('items');
        });
    }

    /* ------------------------------------------------------------------ internals */

    /** Find (or create) the warehouse_stock row and lock it. */
    private function lockRow(Warehouse $warehouse, int $productId, ?int $variantId, bool $lock = false): WarehouseStock
    {
        $query = WarehouseStock::query()
            ->where('warehouse_id', $warehouse->id)
            ->where('product_id', $productId);

        if ($variantId === null) {
            $query->whereNull('variant_id');
        } else {
            $query->where('variant_id', $variantId);
        }

        $row = $query->first();

        if (! $row) {
            $row = WarehouseStock::query()->createOrFirst(
                ['warehouse_id' => $warehouse->id, 'product_id' => $productId, 'variant_id' => $variantId],
                ['quantity' => 0, 'low_stock_threshold' => $this->defaultThreshold(), 'avg_cost' => null]
            );
        }

        if ($lock) {
            $row = WarehouseStock::query()->whereKey($row->id)->lockForUpdate()->firstOrFail();
        }

        return $row;
    }

    /** Top up a vendor hub's stock (hub warehouse ledger + product_vendor_stock mirror) from a warehouse transfer. */
    private function receiveToVendorHub(Vendor $vendor, int $productId, ?int $variantId, int $qty, StockTransfer $t, Warehouse $from, ?int $actorId): void
    {
        $hub = $this->hubs->forVendor($vendor);
        if (! $hub) {
            return;
        }

        $this->apply($hub, $productId, $qty, 'transfer_in', [
            'variant_id' => $variantId,
            'reference_type' => 'stock_transfer',
            'reference_id' => $t->id,
            'note' => 'Stock transfer '.$t->transfer_no.' from '.$from->name,
            'user_id' => $actorId,
        ]);
    }

    private function transferDestinationLabel(StockTransfer $t): string
    {
        if ($t->to_warehouse_id) {
            return Warehouse::query()->whereKey($t->to_warehouse_id)->value('name') ?? 'Warehouse #'.$t->to_warehouse_id;
        }

        return Vendor::query()->whereKey($t->to_vendor_id)->value('shop_name') ?? 'Hub #'.$t->to_vendor_id;
    }

    /**
     * Validate + normalise PO lines; returns rows ready for createMany (with line_total).
     *
     * @param  array<int, mixed>  $items
     * @return array<int, array{product_id: int, variant_id: null, quantity_ordered: int, quantity_received: int, unit_cost: float, line_total: float}>
     */
    private function cleanPurchaseItems(array $items): array
    {
        $clean = [];
        foreach ($items as $line) {
            $productId = (int) ($line['product_id'] ?? 0);
            $qty = (int) ($line['quantity_ordered'] ?? 0);
            $cost = round((float) ($line['unit_cost'] ?? 0), 2);
            if ($productId <= 0 || $qty <= 0) {
                continue;
            }
            $clean[] = [
                'product_id' => $productId,
                'variant_id' => null,
                'quantity_ordered' => $qty,
                'quantity_received' => 0,
                'unit_cost' => $cost,
                'line_total' => round($qty * $cost, 2),
            ];
        }

        if ($clean === []) {
            throw new InventoryException('Add at least one product line with a quantity.');
        }

        return $clean;
    }

    /**
     * @param  array<int, array<string, mixed>>  $clean
     * @param  array<string, mixed>  $data
     * @return array{subtotal: float, discount: float, transport_cost: float, total: float, paid_amount: float}
     */
    private function poTotals(array $clean, array $data): array
    {
        $subtotal = round(array_sum(array_column($clean, 'line_total')), 2);
        $discount = max(0.0, round((float) ($data['discount'] ?? 0), 2));
        $transport = max(0.0, round((float) ($data['transport_cost'] ?? 0), 2));
        $paid = max(0.0, round((float) ($data['paid_amount'] ?? 0), 2));

        return [
            'subtotal' => $subtotal,
            'discount' => $discount,
            'transport_cost' => $transport,
            'total' => round(max(0.0, $subtotal - $discount + $transport), 2),
            'paid_amount' => $paid,
        ];
    }

    /**
     * @param  array<int, mixed>  $items
     * @return array<int, array{product_id: int, variant_id: null, quantity: int}>
     */
    private function cleanTransferItems(array $items): array
    {
        $merged = [];
        foreach ($items as $line) {
            $productId = (int) ($line['product_id'] ?? 0);
            $qty = (int) ($line['quantity'] ?? 0);
            if ($productId <= 0 || $qty <= 0) {
                continue;
            }
            // Same product on two lines → one line with the summed quantity.
            $merged[$productId] = ($merged[$productId] ?? 0) + $qty;
        }

        if ($merged === []) {
            throw new InventoryException('Add at least one product line with a quantity.');
        }

        $clean = [];
        foreach ($merged as $productId => $qty) {
            $clean[] = ['product_id' => $productId, 'variant_id' => null, 'quantity' => $qty];
        }

        return $clean;
    }

    private function productName(int $productId): string
    {
        return Str::limit(Product::withTrashed()->whereKey($productId)->value('name') ?? ('product #'.$productId), 60);
    }

    /** PO-2026-00001 / TR-2026-00001 / ADJ-2026-00001 — yearly sequence based on the latest doc. */
    private function nextNumber(string $prefix, string $modelClass, string $column): string
    {
        $year = Clock::now()->year;
        $like = $prefix.'-'.$year.'-%';
        $last = $modelClass::query()->where($column, 'like', $like)->orderByDesc($column)->value($column);
        $seq = $last ? ((int) substr((string) $last, strrpos((string) $last, '-') + 1)) + 1 : 1;

        return sprintf('%s-%s-%05d', $prefix, $year, $seq);
    }
}
