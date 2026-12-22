<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Phase 18 — Supply Chain (Supplier 360).
 *
 *   suppliers          + country, payment_terms_days, currency, bank_account, mobile_wallet
 *   supplier_products  what each supplier sells us: agreed price, lead time, MOQ, last purchase (auto-touched on receive)
 *   supplier_bills     supplier invoices: PO-linked (bills goods already received) or direct (Dr Inventory / Cr AP)
 *   supplier_payments  money paid to a supplier (bill or advance) → voucher Dr Accounts Payable (supplier) / Cr Cash-Bank
 *   permissions        supplychain.view + supplychain.manage → super admin role
 *
 * The supplier ledger is derived: opening balance + bills − payments. purchase_orders.paid_amount becomes
 * the denormalised total of supplier_payments linked to that purchase order.
 */
return new class extends Migration
{
    public function up(): void
    {
        $now = now();

        Schema::table('suppliers', function (Blueprint $table) {
            $table->string('country', 80)->nullable()->after('address');
            $table->unsignedSmallInteger('payment_terms_days')->default(0)->after('country');
            $table->string('currency', 8)->default('BDT')->after('payment_terms_days');
            $table->string('bank_account', 120)->nullable()->after('currency');
            $table->string('mobile_wallet', 40)->nullable()->after('bank_account');
        });

        Schema::create('supplier_products', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('supplier_id')->index();
            $table->unsignedBigInteger('product_id')->index();
            $table->decimal('purchase_price', 12, 2)->nullable();
            $table->unsignedSmallInteger('lead_time_days')->nullable();
            $table->unsignedInteger('moq')->nullable();
            $table->boolean('is_preferred')->default(false);
            $table->decimal('last_purchase_price', 12, 2)->nullable();
            $table->date('last_purchased_at')->nullable();
            $table->string('note', 250)->nullable();
            $table->timestamps();
            $table->unique(['supplier_id', 'product_id']);
        });

        Schema::create('supplier_bills', function (Blueprint $table) {
            $table->id();
            $table->string('bill_no', 40)->index();
            $table->unsignedBigInteger('supplier_id')->index();
            $table->unsignedBigInteger('purchase_order_id')->nullable()->index();
            $table->date('bill_date')->index();
            $table->date('due_date')->nullable()->index();
            $table->decimal('amount', 14, 2)->default(0);
            $table->decimal('paid_amount', 14, 2)->default(0);
            $table->string('status', 12)->default('unpaid')->index(); // unpaid | partial | paid
            $table->string('note', 300)->nullable();
            $table->unsignedBigInteger('voucher_id')->nullable()->index();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();
            $table->unique(['supplier_id', 'bill_no']);
        });

        Schema::create('supplier_payments', function (Blueprint $table) {
            $table->id();
            $table->string('payment_no', 30)->unique();
            $table->unsignedBigInteger('supplier_id')->index();
            $table->unsignedBigInteger('supplier_bill_id')->nullable()->index();
            $table->unsignedBigInteger('purchase_order_id')->nullable()->index();
            $table->date('date')->index();
            $table->decimal('amount', 14, 2)->default(0);
            $table->string('method', 20)->default('cash'); // cash | bank | bkash | nagad | cheque | other
            $table->string('reference', 80)->nullable();
            $table->string('note', 300)->nullable();
            $table->unsignedBigInteger('voucher_id')->nullable()->index();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamp('voided_at')->nullable();
            $table->unsignedBigInteger('voided_by')->nullable();
            $table->timestamps();
        });

        // ---- permissions: supplychain.view / supplychain.manage → super admin ----
        $adminRoleId = DB::table('roles')->where('key', 'admin')->value('id');
        foreach ([
            ['supplychain.view', 'View suppliers, bills, payments and the supplier ledger'],
            ['supplychain.manage', 'Manage suppliers, price list, supplier bills and payments'],
        ] as [$key, $label]) {
            $permissionId = DB::table('permissions')->where('key', $key)->value('id');
            if (! $permissionId) {
                $permissionId = DB::table('permissions')->insertGetId([
                    'key' => $key,
                    'name' => $label,
                    'group' => 'supplychain',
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
        Schema::dropIfExists('supplier_payments');
        Schema::dropIfExists('supplier_bills');
        Schema::dropIfExists('supplier_products');

        if (Schema::hasColumn('suppliers', 'country')) {
            Schema::table('suppliers', function (Blueprint $table) {
                $table->dropColumn(['country', 'payment_terms_days', 'currency', 'bank_account', 'mobile_wallet']);
            });
        }

        $ids = DB::table('permissions')->whereIn('key', ['supplychain.view', 'supplychain.manage'])->pluck('id');
        if ($ids->isNotEmpty()) {
            DB::table('role_permission')->whereIn('permission_id', $ids)->delete();
            DB::table('permissions')->whereIn('id', $ids)->delete();
        }
    }
};
