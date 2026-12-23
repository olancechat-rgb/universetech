<?php

namespace App\Services\Inventory;

use App\Models\Product;
use App\Models\ProductVendorStock;
use App\Models\Setting;
use App\Models\Vendor;
use App\Models\VendorStockMovement;
use App\Models\Warehouse;
use App\Models\WarehouseStock;
use Illuminate\Support\Str;

/**
 * HubStockService (Phase 19) — vendor hubs are warehouse rows (type = hub, vendor_id set).
 *
 * warehouse_stock is the single stock ledger for every location (warehouses, branches, showrooms, hubs).
 * product_vendor_stock stays as a mirror for the online storefront (cart, product page, vendor portal,
 * dashboard aggregates) — every hub warehouse stock change made through InventoryService::apply()
 * is mirrored here (quantity + one vendor_stock_movements row).
 */
class HubStockService
{
    /** Hub warehouse for a vendor — created lazily when a vendor does not have one yet. */
    public function forVendor(Vendor|int|null $vendor): ?Warehouse
    {
        if ($vendor === null) {
            return null;
        }
        if (! $vendor instanceof Vendor) {
            $vendor = Vendor::query()->find($vendor);
        }
        if (! $vendor) {
            return null;
        }

        $hub = Warehouse::query()->where('type', 'hub')->where('vendor_id', $vendor->id)->first();
        if ($hub) {
            return $hub;
        }

        $code = $this->hubCode((int) $vendor->id);
        if (Warehouse::query()->where('code', $code)->exists()) {
            $code = $code.'-V'.$vendor->id;
        }

        return Warehouse::query()->create([
            'name' => Str::limit($vendor->shop_name, 118, ''),
            'code' => $code,
            'type' => 'hub',
            'division' => $vendor->division,
            'city' => $vendor->city,
            'area' => $vendor->area,
            'address' => $vendor->address ? Str::limit($vendor->address, 250, '') : null,
            'phone' => $vendor->phone,
            'manager_id' => $vendor->user_id,
            'vendor_id' => $vendor->id,
            'is_default' => false,
            'is_active' => $vendor->status === Vendor::STATUS_APPROVED && ! $vendor->isBlocked(),
            'note' => 'Vendor hub — stock unified into the warehouse ledger (Phase 19).',
        ]);
    }

    /** @return array<int, Warehouse> hub warehouses keyed by vendor_id */
    public function hubsByVendor(): array
    {
        return Warehouse::query()
            ->where('type', 'hub')
            ->whereNotNull('vendor_id')
            ->get()
            ->keyBy('vendor_id')
            ->all();
    }

    public function hubCode(int $vendorId): string
    {
        return sprintf('HUB-%03d', $vendorId);
    }

    /** Lock (create when missing) the warehouse_stock row of a hub — the stock source of truth. */
    public function lockRow(Warehouse $hub, int $productId, ?int $variantId = null): WarehouseStock
    {
        $query = WarehouseStock::query()
            ->where('warehouse_id', $hub->id)
            ->where('product_id', $productId);

        if ($variantId === null) {
            $query->whereNull('variant_id');
        } else {
            $query->where('variant_id', $variantId);
        }

        $row = $query->first();
        if (! $row) {
            $threshold = max(0, (int) Setting::get('inventory.low_stock_default', '3'));
            $row = WarehouseStock::query()->createOrFirst(
                ['warehouse_id' => $hub->id, 'product_id' => $productId, 'variant_id' => $variantId],
                ['quantity' => 0, 'low_stock_threshold' => $threshold, 'avg_cost' => null]
            );
        }

        return WarehouseStock::query()->whereKey($row->id)->lockForUpdate()->firstOrFail();
    }

    /**
     * Mirror a hub warehouse_stock change into the legacy product_vendor_stock row
     * (+ one vendor_stock_movements row). Runs inside InventoryService::apply()'s transaction.
     *
     * @param  array<string, mixed>  $opts
     */
    public function mirrorFromWarehouse(Warehouse $hub, WarehouseStock $row, int $qtyChange, string $movementType, array $opts = []): void
    {
        $vendorId = (int) $hub->vendor_id;
        if ($vendorId <= 0) {
            return;
        }

        $qtyAfter = max(0, (int) $row->quantity);

        $query = ProductVendorStock::query()
            ->where('product_id', $row->product_id)
            ->where('vendor_id', $vendorId);
        if ($row->variant_id === null) {
            $query->whereNull('variant_id');
        } else {
            $query->where('variant_id', $row->variant_id);
        }

        $pvs = $query->lockForUpdate()->first();

        if (! $pvs) {
            $product = Product::withTrashed()->find($row->product_id);
            $pvs = ProductVendorStock::query()->createOrFirst(
                ['product_id' => $row->product_id, 'vendor_id' => $vendorId, 'variant_id' => $row->variant_id],
                [
                    'quantity' => $qtyAfter,
                    'low_stock_threshold' => (int) ($row->low_stock_threshold ?? 3),
                    'warranty_months' => $product?->warranty_months ?? 12,
                    'is_active' => true,
                ]
            );
            $pvs = ProductVendorStock::query()->whereKey($pvs->id)->lockForUpdate()->firstOrFail();
        } else {
            $pvs->quantity = $qtyAfter;
            $pvs->save();
        }

        $note = isset($opts['note']) ? trim((string) $opts['note']) : '';

        VendorStockMovement::query()->create([
            'product_vendor_stock_id' => $pvs->id,
            'type' => $opts['mirror_movement_type'] ?? $this->vendorMovementType($movementType, $qtyChange),
            'quantity_change' => $qtyChange,
            'quantity_after' => $qtyAfter,
            'note' => $note !== '' ? Str::limit($note, 250, '') : null,
            'user_id' => $opts['user_id'] ?? null,
        ]);
    }

    /** Map a warehouse ledger movement type to the vendor portal's movement vocabulary. */
    public function vendorMovementType(string $type, int $qtyChange): string
    {
        return match ($type) {
            'sale_online', 'sale_pos' => 'sale',
            'return_in' => 'return',
            'transfer_in' => 'transfer_in',
            'opening' => 'initial',
            'adjustment_in', 'adjustment_out', 'damage' => 'adjustment',
            default => $type,
        };
    }
}
