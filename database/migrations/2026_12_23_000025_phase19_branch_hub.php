<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Phase 19 — Branch & Hub Network.
 *
 *   warehouses      vendor hubs become real warehouse rows (type = hub, vendor_id set) → hub stock is unified
 *                   into warehouse_stock; product_vendor_stock stays as a synced mirror for the online storefront.
 *   warehouse_stock copied from product_vendor_stock (+ opening movements) and avg_cost seeded from the
 *                   supplier price list when a price is known.
 *   orders          + cost_amount  (COGS snapshot of the whole order)
 *   order_items     + unit_cost    (avg_cost of the selling warehouse at the moment of the sale)
 *   vouchers        + branch_id    (branch tag → branch expenses, branch P&L)
 *   backfill        existing online orders get warehouse_id = hub warehouse of their vendor, cost snapshots
 *   permissions     branch.view + branch.manage → super admin role
 */
return new class extends Migration
{
    public function up(): void
    {
        $now = now();

        Schema::table('orders', function (Blueprint $table) {
            $table->decimal('cost_amount', 14, 2)->default(0)->after('commission_amount');
        });

        Schema::table('order_items', function (Blueprint $table) {
            $table->decimal('unit_cost', 12, 2)->nullable()->after('unit_price');
        });

        Schema::table('vouchers', function (Blueprint $table) {
            $table->unsignedBigInteger('branch_id')->nullable()->after('void_of_id')->index();
        });

        Schema::table('warehouses', function (Blueprint $table) {
            $table->index('vendor_id');
            $table->index('type');
        });

        // ---- 1) every vendor hub becomes a warehouse row (type hub) ----
        $hubByVendor = [];
        foreach (DB::table('vendors')->orderBy('id')->get() as $vendor) {
            $existing = DB::table('warehouses')->where('vendor_id', $vendor->id)->where('type', 'hub')->first();
            if ($existing) {
                $hubByVendor[$vendor->id] = $existing->id;
                continue;
            }

            $code = sprintf('HUB-%03d', $vendor->id);
            if (DB::table('warehouses')->where('code', $code)->exists()) {
                $code = $code.'-V'.$vendor->id;
            }

            $hubId = DB::table('warehouses')->insertGetId([
                'name' => $vendor->shop_name,
                'code' => $code,
                'type' => 'hub',
                'division' => $vendor->division,
                'city' => $vendor->city,
                'area' => $vendor->area,
                'address' => $vendor->address,
                'phone' => $vendor->phone,
                'manager_id' => $vendor->user_id,
                'vendor_id' => $vendor->id,
                'is_default' => 0,
                'is_active' => $vendor->status === 'approved' ? 1 : 0,
                'note' => 'Vendor hub — stock unified into the warehouse ledger (Phase 19).',
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            $hubByVendor[$vendor->id] = $hubId;
        }

        // ---- 2) copy product_vendor_stock → warehouse_stock (+ opening ledger rows) ----
        foreach (DB::table('product_vendor_stock')->orderBy('id')->get() as $pvs) {
            $hubId = $hubByVendor[$pvs->vendor_id] ?? null;
            if (! $hubId) {
                continue;
            }

            $exists = DB::table('warehouse_stock')
                ->where('warehouse_id', $hubId)
                ->where('product_id', $pvs->product_id)
                ->where('variant_key', (int) ($pvs->variant_id ?? 0))
                ->exists();
            if ($exists) {
                continue;
            }

            // Cost basis: the agreed supplier purchase price when the price list has one, else unknown (NULL).
            $avgCost = DB::table('supplier_products')
                ->where('product_id', $pvs->product_id)
                ->whereNotNull('purchase_price')
                ->orderByDesc('is_preferred')
                ->orderByDesc('id')
                ->value('purchase_price');

            $stockRow = [
                'warehouse_id' => $hubId,
                'product_id' => $pvs->product_id,
                'variant_id' => $pvs->variant_id,
                'quantity' => (int) $pvs->quantity,
                'low_stock_threshold' => (int) ($pvs->low_stock_threshold ?? 3),
                'bin_code' => null,
                'avg_cost' => $avgCost !== null ? round((float) $avgCost, 2) : null,
                'created_at' => $now,
                'updated_at' => $now,
            ];

            // variant_key is a generated column — only set variant_id.
            DB::table('warehouse_stock')->insert($stockRow);

            if ((int) $pvs->quantity > 0) {
                DB::table('inventory_movements')->insert([
                    'warehouse_id' => $hubId,
                    'product_id' => $pvs->product_id,
                    'variant_id' => $pvs->variant_id,
                    'type' => 'opening',
                    'quantity_change' => (int) $pvs->quantity,
                    'quantity_after' => (int) $pvs->quantity,
                    'unit_cost' => $stockRow['avg_cost'],
                    'reference_type' => 'hub_migration',
                    'reference_id' => $pvs->id,
                    'note' => 'Opening — hub stock migrated from product_vendor_stock (Phase 19)',
                    'user_id' => null,
                    'occurred_at' => $now,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }

        // ---- 3) backfill online orders: warehouse = hub warehouse of the assigned vendor + cost snapshots ----
        foreach ($hubByVendor as $vendorId => $hubId) {
            DB::table('orders')
                ->where('channel', '!=', 'pos')
                ->where('vendor_id', $vendorId)
                ->whereNull('warehouse_id')
                ->update(['warehouse_id' => $hubId]);
        }

        // Order item cost snapshot from the selling warehouse's moving average (when known).
        DB::statement(<<<'SQL'
            UPDATE order_items oi
            JOIN orders o ON o.id = oi.order_id
            JOIN warehouse_stock ws ON ws.warehouse_id = o.warehouse_id
                AND ws.product_id = oi.product_id AND ws.variant_key = IFNULL(oi.variant_id, 0)
            SET oi.unit_cost = ws.avg_cost
            WHERE o.warehouse_id IS NOT NULL AND ws.avg_cost IS NOT NULL AND oi.unit_cost IS NULL
        SQL);

        DB::statement(<<<'SQL'
            UPDATE orders o
            SET o.cost_amount = (
                SELECT COALESCE(SUM(oi.unit_cost * oi.quantity), 0) FROM order_items oi WHERE oi.order_id = o.id
            )
        SQL);

        // ---- 4) permissions: branch.view / branch.manage → super admin ----
        $adminRoleId = DB::table('roles')->where('key', 'admin')->value('id');
        foreach ([
            ['branch.view', 'View branches & hubs, branch dashboard, stock matrix, branch sales, expenses and P&L'],
            ['branch.manage', 'Manage branches & hubs and record branch expenses'],
        ] as [$key, $label]) {
            $permissionId = DB::table('permissions')->where('key', $key)->value('id');
            if (! $permissionId) {
                $permissionId = DB::table('permissions')->insertGetId([
                    'key' => $key,
                    'name' => $label,
                    'group' => 'branch',
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
            if ($adminRoleId && ! DB::table('role_permission')->where('role_id', $adminRoleId)->where('permission_id', $permissionId)->exists()) {
                DB::table('role_permission')->insert(['role_id' => $adminRoleId, 'permission_id' => $permissionId]);
            }
        }
    }

    public function down(): void
    {
        // Remove hub stock ledger + opening rows created by this migration, then the hub warehouses.
        $hubIds = DB::table('warehouses')->where('type', 'hub')->whereNotNull('vendor_id')->pluck('id')->all();
        if ($hubIds !== []) {
            DB::table('inventory_movements')->whereIn('warehouse_id', $hubIds)->delete();
            DB::table('warehouse_stock')->whereIn('warehouse_id', $hubIds)->delete();
            DB::table('orders')->whereIn('warehouse_id', $hubIds)->where('channel', '!=', 'pos')->update(['warehouse_id' => null]);
            DB::table('vouchers')->whereIn('branch_id', $hubIds)->update(['branch_id' => null]);
            DB::table('warehouses')->whereIn('id', $hubIds)->delete();
        }

        if (Schema::hasColumn('vouchers', 'branch_id')) {
            Schema::table('vouchers', function (Blueprint $table) {
                $table->dropIndex(['branch_id']);
                $table->dropColumn('branch_id');
            });
        }
        if (Schema::hasColumn('order_items', 'unit_cost')) {
            Schema::table('order_items', function (Blueprint $table) {
                $table->dropColumn('unit_cost');
            });
        }
        if (Schema::hasColumn('orders', 'cost_amount')) {
            Schema::table('orders', function (Blueprint $table) {
                $table->dropColumn('cost_amount');
            });
        }
        Schema::table('warehouses', function (Blueprint $table) {
            $table->dropIndex(['vendor_id']);
            $table->dropIndex(['type']);
        });

        $ids = DB::table('permissions')->whereIn('key', ['branch.view', 'branch.manage'])->pluck('id');
        if ($ids->isNotEmpty()) {
            DB::table('role_permission')->whereIn('permission_id', $ids)->delete();
            DB::table('permissions')->whereIn('id', $ids)->delete();
        }
    }
};
