<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Phase 13 — POS Sales System.
 *
 *   pos_shifts         cashier shift (drawer): opening cash, running totals, counted/expected/difference
 *   pos_holds          held (parked) carts — payload json, per cashier + warehouse
 *   pos_returns        POS return/refund header (partial & full)
 *   pos_return_items   returned lines (tracks how much of each order item was already returned)
 *   orders ALTER       channel (web|pos) + warehouse_id + pos_shift_id + created_by
 *   permission         pos.access → super admin
 *   settings           pos.* group
 */
return new class extends Migration
{
    public function up(): void
    {
        $now = now();

        Schema::create('pos_shifts', function (Blueprint $table) {
            $table->id();
            $table->string('shift_no', 30)->unique();
            $table->unsignedBigInteger('warehouse_id')->index();
            $table->unsignedBigInteger('user_id')->index(); // cashier
            $table->timestamp('opened_at')->nullable();
            $table->decimal('opening_cash', 12, 2)->default(0);
            $table->timestamp('closed_at')->nullable();
            $table->decimal('counted_cash', 12, 2)->nullable();
            $table->decimal('expected_cash', 12, 2)->nullable();
            $table->decimal('cash_sales', 12, 2)->default(0);
            $table->decimal('other_sales', 12, 2)->default(0);
            $table->decimal('refunds_total', 12, 2)->default(0);
            $table->decimal('difference', 12, 2)->nullable();
            $table->string('status', 10)->default('open')->index();
            $table->text('note')->nullable();
            $table->timestamps();
            $table->index(['user_id', 'status']);
        });

        Schema::create('pos_holds', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('warehouse_id')->index();
            $table->unsignedBigInteger('user_id')->index();
            $table->string('label', 60);
            $table->json('payload');
            $table->timestamps();
        });

        Schema::create('pos_returns', function (Blueprint $table) {
            $table->id();
            $table->string('return_no', 30)->unique();
            $table->unsignedBigInteger('order_id')->index();
            $table->unsignedBigInteger('pos_shift_id')->nullable()->index();
            $table->unsignedBigInteger('warehouse_id')->nullable();
            $table->decimal('amount', 12, 2)->default(0);
            $table->string('reason', 150)->nullable();
            $table->text('note')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamp('returned_at')->nullable();
            $table->timestamps();
        });

        Schema::create('pos_return_items', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('pos_return_id')->index();
            $table->unsignedBigInteger('order_item_id')->index();
            $table->unsignedBigInteger('product_id');
            $table->unsignedInteger('quantity');
            $table->decimal('unit_price', 12, 2)->default(0);
            $table->decimal('refund_amount', 12, 2)->default(0);
            $table->timestamps();
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->string('channel', 10)->default('web')->index();
            $table->unsignedBigInteger('warehouse_id')->nullable()->index();
            $table->unsignedBigInteger('pos_shift_id')->nullable()->index();
            $table->unsignedBigInteger('created_by')->nullable()->index();
        });

        // POS lines have no vendor hub — drop the NOT NULL vendor FK on order_items so vendor_id can be null.
        Schema::table('order_items', function (Blueprint $table) {
            $table->dropForeign(['vendor_id']);
        });
        Schema::table('order_items', function (Blueprint $table) {
            $table->unsignedBigInteger('vendor_id')->nullable()->change();
        });

        // ---- permission: pos.access → super admin ----
        $adminRoleId = DB::table('roles')->where('key', 'admin')->value('id');
        $permissionId = DB::table('permissions')->where('key', 'pos.access')->value('id');
        if (! $permissionId) {
            $permissionId = DB::table('permissions')->insertGetId([
                'key' => 'pos.access',
                'name' => 'Use POS terminal, POS sales, returns & shifts',
                'group' => 'pos',
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
        if ($adminRoleId && ! DB::table('role_permission')->where('role_id', $adminRoleId)->where('permission_id', $permissionId)->exists()) {
            DB::table('role_permission')->insert(['role_id' => $adminRoleId, 'permission_id' => $permissionId]);
        }

        // ---- settings: pos.* ----
        $defaultWarehouseId = DB::table('warehouses')->where('is_default', 1)->value('id');
        $settings = [
            ['pos_receipt_header', "Universe Tech\nDhanmondi, Dhaka 1205\nHotline: 16793", 'pos'],
            ['pos_receipt_footer', 'Thank you for shopping with Universe Tech!', 'pos'],
            ['pos_return_policy', 'Goods can be returned within 7 days with this receipt.', 'pos'],
            ['pos_default_warehouse_id', $defaultWarehouseId ? (string) $defaultWarehouseId : '', 'pos'],
            ['pos_discount_max_percent', '10', 'pos'],
            ['pos_auto_print', '0', 'pos'],
            ['pos_allow_negative_stock', '0', 'pos'],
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
        Schema::table('order_items', function (Blueprint $table) {
            $table->unsignedBigInteger('vendor_id')->nullable(false)->change();
        });
        Schema::table('order_items', function (Blueprint $table) {
            $table->foreign('vendor_id')->references('id')->on('vendors');
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn(['channel', 'warehouse_id', 'pos_shift_id', 'created_by']);
        });

        Schema::dropIfExists('pos_return_items');
        Schema::dropIfExists('pos_returns');
        Schema::dropIfExists('pos_holds');
        Schema::dropIfExists('pos_shifts');

        $ids = DB::table('permissions')->whereIn('key', ['pos.access'])->pluck('id');
        if ($ids->isNotEmpty()) {
            DB::table('role_permission')->whereIn('permission_id', $ids)->delete();
            DB::table('permissions')->whereIn('id', $ids)->delete();
        }

        DB::table('settings')->whereIn('key', [
            'pos_receipt_header', 'pos_receipt_footer', 'pos_return_policy', 'pos_default_warehouse_id',
            'pos_discount_max_percent', 'pos_auto_print', 'pos_allow_negative_stock',
        ])->delete();
    }
};
