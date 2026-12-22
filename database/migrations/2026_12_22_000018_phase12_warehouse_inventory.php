<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Phase 12 — Warehouse & Inventory Management (modules master plan §Phase 12).
 *
 * Company-owned warehouses (separate from vendor hubs): warehouse_stock + inventory_movements,
 * suppliers, purchase orders (+ items), stock transfers (+ items), stock adjustments (+ items).
 * Seeded: 2 warehouses (Central Warehouse — Dhaka default + Banani Showroom), 2 suppliers,
 * permissions inventory.view / inventory.manage and setting inventory.allow_negative_stock.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('warehouses', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120);
            $table->string('code', 30)->unique();
            $table->string('type', 20)->default('branch'); // central | branch | showroom
            $table->string('division', 60)->nullable();
            $table->string('city', 80)->nullable();
            $table->string('area', 100)->nullable();
            $table->string('address', 255)->nullable();
            $table->string('phone', 30)->nullable();
            $table->unsignedBigInteger('manager_id')->nullable();
            $table->unsignedBigInteger('vendor_id')->nullable(); // future bridge to a hub
            $table->boolean('is_default')->default(false);
            $table->boolean('is_active')->default(true);
            $table->text('note')->nullable();
            $table->timestamps();

            $table->index('is_active');
            $table->index('manager_id');
        });

        Schema::create('warehouse_stock', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('warehouse_id');
            $table->unsignedBigInteger('product_id');
            $table->unsignedBigInteger('variant_id')->nullable();
            $table->integer('quantity')->default(0);
            $table->unsignedSmallInteger('low_stock_threshold')->default(3);
            $table->string('bin_code', 30)->nullable();
            $table->decimal('avg_cost', 12, 2)->nullable();
            $table->timestamps();

            // MySQL treats NULLs as distinct in unique indexes, so the uniqueness key uses a
            // generated column (variant_id NULL → 0).
            $table->unsignedBigInteger('variant_key')->storedAs('IFNULL(variant_id, 0)');
            $table->unique(['warehouse_id', 'product_id', 'variant_key'], 'warehouse_stock_location_unique');
            $table->index('product_id');
        });

        Schema::create('inventory_movements', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('warehouse_id');
            $table->unsignedBigInteger('product_id');
            $table->unsignedBigInteger('variant_id')->nullable();
            $table->string('type', 20); // purchase, purchase_return, sale_pos, transfer_out, transfer_in, adjustment_in, adjustment_out, damage, return_in, opening
            $table->integer('quantity_change'); // ±
            $table->integer('quantity_after');
            $table->decimal('unit_cost', 12, 2)->nullable();
            $table->string('reference_type', 40)->nullable();
            $table->unsignedBigInteger('reference_id')->nullable();
            $table->string('note', 250)->nullable();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->timestamp('occurred_at')->nullable();
            $table->timestamps();

            $table->index(['warehouse_id', 'product_id']);
            $table->index('type');
            $table->index(['reference_type', 'reference_id']);
            $table->index('occurred_at');
        });

        Schema::create('suppliers', function (Blueprint $table) {
            $table->id();
            $table->string('name', 150);
            $table->string('contact_person', 120)->nullable();
            $table->string('phone', 30)->nullable();
            $table->string('email', 150)->nullable();
            $table->string('address', 255)->nullable();
            $table->decimal('opening_balance', 12, 2)->default(0);
            $table->boolean('is_active')->default(true);
            $table->text('note')->nullable();
            $table->timestamps();
        });

        Schema::create('purchase_orders', function (Blueprint $table) {
            $table->id();
            $table->string('po_no', 30)->unique();
            $table->unsignedBigInteger('supplier_id');
            $table->unsignedBigInteger('warehouse_id');
            $table->string('status', 25)->default('draft'); // draft | ordered | partially_received | received | cancelled
            $table->date('expected_at')->nullable();
            $table->decimal('subtotal', 14, 2)->default(0);
            $table->decimal('discount', 14, 2)->default(0);
            $table->decimal('transport_cost', 14, 2)->default(0);
            $table->decimal('total', 14, 2)->default(0);
            $table->decimal('paid_amount', 14, 2)->default(0);
            $table->text('note')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();

            $table->index('status');
            $table->index('supplier_id');
            $table->index('warehouse_id');
        });

        Schema::create('purchase_order_items', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('purchase_order_id');
            $table->unsignedBigInteger('product_id');
            $table->unsignedBigInteger('variant_id')->nullable();
            $table->unsignedInteger('quantity_ordered');
            $table->unsignedInteger('quantity_received')->default(0);
            $table->decimal('unit_cost', 12, 2)->default(0);
            $table->decimal('line_total', 14, 2)->default(0);
            $table->timestamps();

            $table->index('purchase_order_id');
            $table->index('product_id');
        });

        Schema::create('stock_transfers', function (Blueprint $table) {
            $table->id();
            $table->string('transfer_no', 30)->unique();
            $table->unsignedBigInteger('from_warehouse_id');
            $table->unsignedBigInteger('to_warehouse_id')->nullable();
            $table->unsignedBigInteger('to_vendor_id')->nullable();
            $table->string('status', 20)->default('draft'); // draft | in_transit | completed | cancelled
            $table->text('note')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();

            $table->index('status');
            $table->index('from_warehouse_id');
        });

        Schema::create('stock_transfer_items', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('stock_transfer_id');
            $table->unsignedBigInteger('product_id');
            $table->unsignedBigInteger('variant_id')->nullable();
            $table->unsignedInteger('quantity');

            $table->index('stock_transfer_id');
            $table->index('product_id');
        });

        Schema::create('stock_adjustments', function (Blueprint $table) {
            $table->id();
            $table->string('adjustment_no', 30)->unique();
            $table->unsignedBigInteger('warehouse_id');
            $table->string('type', 20)->default('adjustment'); // adjustment | damage | opening | return
            $table->string('reason', 150);
            $table->text('note')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamp('adjusted_at')->nullable();
            $table->timestamps();

            $table->index('warehouse_id');
            $table->index('type');
        });

        Schema::create('stock_adjustment_items', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('stock_adjustment_id');
            $table->unsignedBigInteger('product_id');
            $table->unsignedBigInteger('variant_id')->nullable();
            $table->integer('quantity_change'); // ±
            $table->decimal('unit_cost', 12, 2)->nullable();

            $table->index('stock_adjustment_id');
        });

        $now = now();

        // ---- seed warehouses ----
        $adminId = DB::table('users')->where('email', 'admin@universetech.com')->value('id');
        $warehouses = [
            ['Central Warehouse — Dhaka', 'WH-DHK-01', 'central', 'Dhaka', 'Dhaka', 'Tejgaon', 'House 42, Road 7, Tejgaon Industrial Area, Dhaka 1208', '09612-123456', $adminId, true],
            ['Banani Showroom', 'WH-DHK-02', 'showroom', 'Dhaka', 'Dhaka', 'Banani', 'Block C, Road 11, Banani, Dhaka 1213', '09612-123457', $adminId, false],
        ];
        foreach ($warehouses as [$name, $code, $type, $division, $city, $area, $address, $phone, $managerId, $isDefault]) {
            DB::table('warehouses')->insert([
                'name' => $name,
                'code' => $code,
                'type' => $type,
                'division' => $division,
                'city' => $city,
                'area' => $area,
                'address' => $address,
                'phone' => $phone,
                'manager_id' => $managerId,
                'vendor_id' => null,
                'is_default' => $isDefault ? 1 : 0,
                'is_active' => 1,
                'note' => $isDefault ? 'Primary stock-holding warehouse for purchasing and POS.' : null,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        // ---- seed suppliers ----
        $suppliers = [
            ['Smart Technologies Ltd', 'Rakib Hasan', '01711000001', 'sales@smarttech.example', 'Elephant Road, Dhaka', 0],
            ['Global Gadget Imports', 'Nadia Akter', '01711000002', 'orders@globalgadget.example', 'Agrabad, Chattogram', 0],
        ];
        foreach ($suppliers as [$name, $contact, $phone, $email, $address, $balance]) {
            DB::table('suppliers')->insert([
                'name' => $name,
                'contact_person' => $contact,
                'phone' => $phone,
                'email' => $email,
                'address' => $address,
                'opening_balance' => $balance,
                'is_active' => 1,
                'note' => null,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        // ---- permissions: inventory.view / inventory.manage → super admin ----
        $adminRoleId = DB::table('roles')->where('key', 'admin')->value('id');
        foreach ([['inventory.view', 'View warehouse & inventory screens'], ['inventory.manage', 'Manage warehouses, stock, transfers, purchase orders & suppliers']] as [$key, $label]) {
            $permissionId = DB::table('permissions')->where('key', $key)->value('id');
            if (! $permissionId) {
                $permissionId = DB::table('permissions')->insertGetId([
                    'key' => $key,
                    'name' => $label,
                    'group' => 'inventory',
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
            if ($adminRoleId && ! DB::table('role_permission')->where('role_id', $adminRoleId)->where('permission_id', $permissionId)->exists()) {
                DB::table('role_permission')->insert(['role_id' => $adminRoleId, 'permission_id' => $permissionId]);
            }
        }

        // ---- settings ----
        $settings = [
            ['inventory.allow_negative_stock', '0', 'inventory'],
            ['inventory.low_stock_default', '3', 'inventory'],
        ];
        foreach ($settings as [$key, $value, $group]) {
            if (! DB::table('settings')->where('key', $key)->exists()) {
                DB::table('settings')->insert([
                    'key' => $key,
                    'value' => $value,
                    'group' => $group,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_adjustment_items');
        Schema::dropIfExists('stock_adjustments');
        Schema::dropIfExists('stock_transfer_items');
        Schema::dropIfExists('stock_transfers');
        Schema::dropIfExists('purchase_order_items');
        Schema::dropIfExists('purchase_orders');
        Schema::dropIfExists('suppliers');
        Schema::dropIfExists('inventory_movements');
        Schema::dropIfExists('warehouse_stock');
        Schema::dropIfExists('warehouses');

        $ids = DB::table('permissions')->whereIn('key', ['inventory.view', 'inventory.manage'])->pluck('id');
        if ($ids->isNotEmpty()) {
            DB::table('role_permission')->whereIn('permission_id', $ids)->delete();
            DB::table('permissions')->whereIn('id', $ids)->delete();
        }
        DB::table('settings')->whereIn('key', ['inventory.allow_negative_stock', 'inventory.low_stock_default'])->delete();
    }
};
