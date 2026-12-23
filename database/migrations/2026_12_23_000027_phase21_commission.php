<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Phase 21 — Staff Sales Commission engine → Payroll.
 *
 *   employees            + warehouse_id (branch), is_sales_staff (earns POS commission)
 *   orders               + sold_by_employee_id (POS "Sold by" — default = shift cashier's linked employee)
 *   commission_rules     scope (all | category | brand | product) → percent of the line total (after discount)
 *                        or fixed ৳ per unit, optional date window + priority (higher wins inside a scope)
 *   commission_entries   one signed ledger row per sale line (+qty) and per return clawback (−qty):
 *                        earned → approved → paid (settled through a payroll run); "reversed" = clawback row
 *   payroll_items        + commission (auto-pulled from unpaid commission entries; part of gross)
 *   permissions          commission.view, commission.manage → super admin role
 */
return new class extends Migration
{
    public function up(): void
    {
        $now = now();

        Schema::table('employees', function (Blueprint $table) {
            $table->unsignedBigInteger('warehouse_id')->nullable()->after('designation_id');
            $table->boolean('is_sales_staff')->default(false)->after('warehouse_id');
            $table->index('warehouse_id');
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->unsignedBigInteger('sold_by_employee_id')->nullable()->after('created_by');
            $table->index('sold_by_employee_id');
        });

        Schema::create('commission_rules', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120);
            $table->string('scope', 12)->default('all');       // all | category | brand | product
            $table->unsignedBigInteger('scope_id')->nullable(); // category/brand/product id (null for "all")
            $table->string('type', 10)->default('percent');     // percent | fixed (৳ per unit)
            $table->decimal('rate', 12, 2)->default(0);          // % of line total after discount, or ৳ per unit
            $table->integer('priority')->default(0);             // higher wins among rules of the same scope
            $table->date('starts_at')->nullable();
            $table->date('ends_at')->nullable();
            $table->boolean('is_active')->default(true);
            $table->string('note', 255)->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();

            $table->index(['is_active', 'scope']);
        });

        Schema::create('commission_entries', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('employee_id');          // who sold (the "Sold by" staff member)
            $table->unsignedBigInteger('order_id');
            $table->unsignedBigInteger('order_item_id');
            $table->unsignedBigInteger('product_id');
            $table->unsignedBigInteger('warehouse_id')->nullable(); // branch (order warehouse at sale time)
            $table->unsignedBigInteger('rule_id')->nullable();      // rule snapshot (null once the rule is removed)
            $table->integer('qty');                                 // signed: + sold, − returned (clawback)
            $table->decimal('sale_amount', 12, 2)->default(0);      // signed: line total after discount / reversed share
            $table->string('type', 10)->default('percent');         // rule type snapshot: percent | fixed
            $table->decimal('rate', 12, 2)->default(0);             // rule rate snapshot
            $table->decimal('commission_amount', 12, 2)->default(0); // signed: + earned, − clawback
            $table->string('status', 12)->default('earned');        // earned | approved | paid | reversed
            $table->date('entry_date');                             // local date of the sale / return (month attribution)
            $table->unsignedBigInteger('reversal_of_id')->nullable(); // clawback rows point at the earned row
            $table->unsignedBigInteger('payroll_id')->nullable();   // payroll run that locked this row at finalize
            $table->timestamp('settled_at')->nullable();            // when the payroll marked it paid
            $table->unsignedBigInteger('created_by')->nullable();
            $table->string('note', 255)->nullable();
            $table->timestamps();

            $table->index(['employee_id', 'entry_date']);
            $table->index('order_id');
            $table->index('order_item_id');
            $table->index('status');
            $table->index('payroll_id');
            $table->index(['warehouse_id', 'entry_date']);
        });

        Schema::table('payroll_items', function (Blueprint $table) {
            $table->decimal('commission', 12, 2)->default(0)->after('overtime');
        });

        // ---- permissions: commission.view + commission.manage → super admin ----
        $adminRoleId = DB::table('roles')->where('key', 'admin')->value('id');
        $defs = [
            'commission.view' => 'View staff sales commission entries, rules and statements',
            'commission.manage' => 'Manage commission rules and approve commission entries',
        ];
        foreach ($defs as $key => $name) {
            $permissionId = DB::table('permissions')->where('key', $key)->value('id');
            if (! $permissionId) {
                $permissionId = DB::table('permissions')->insertGetId([
                    'key' => $key,
                    'name' => $name,
                    'group' => 'hr',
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
        Schema::table('payroll_items', function (Blueprint $table) {
            $table->dropColumn('commission');
        });

        Schema::dropIfExists('commission_entries');
        Schema::dropIfExists('commission_rules');

        Schema::table('orders', function (Blueprint $table) {
            $table->dropIndex(['sold_by_employee_id']);
            $table->dropColumn('sold_by_employee_id');
        });

        Schema::table('employees', function (Blueprint $table) {
            $table->dropIndex(['warehouse_id']);
            $table->dropColumn(['warehouse_id', 'is_sales_staff']);
        });

        $ids = DB::table('permissions')->whereIn('key', ['commission.view', 'commission.manage'])->pluck('id');
        if ($ids->isNotEmpty()) {
            DB::table('role_permission')->whereIn('permission_id', $ids)->delete();
            DB::table('permissions')->whereIn('id', $ids)->delete();
        }
    }
};
