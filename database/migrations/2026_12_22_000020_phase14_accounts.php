<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Phase 14 — Accounts Department (double-entry bookkeeping).
 *
 *   accounts        chart of accounts (code, name, type asset|liability|equity|income|expense, flags, opening)
 *   vouchers        journal / payment / receipt / contra vouchers (posted | void), idempotent reference_key
 *   voucher_lines   debit / credit lines (optional party customer|vendor|supplier|employee)
 *   seed            default chart of accounts (is_system = 1)
 *   permission      accounts.view + accounts.manage → super admin
 *   settings        accounts_* mapping group (settings keys NEVER contain dots — Setting::get uses data_get)
 */
return new class extends Migration
{
    /** Default chart of accounts: [code, name, type, is_cash, is_bank, note] */
    private const CHART = [
        ['1000', 'Cash in Hand', 'asset', 1, 0, 'Cash drawer / counter cash'],
        ['1010', 'Bank — City Bank', 'asset', 0, 1, 'Main current account'],
        ['1100', 'Accounts Receivable', 'asset', 0, 0, 'Money customers owe the business'],
        ['1200', 'Inventory (Stock)', 'asset', 0, 0, 'Value of goods held in warehouses'],
        ['1300', 'Supplier Advances', 'asset', 0, 0, 'Advances paid to suppliers'],
        ['2000', 'Accounts Payable', 'liability', 0, 0, 'Money the business owes suppliers'],
        ['2100', 'Vendor Payable', 'liability', 0, 0, 'Vendor wallet share awaiting payout'],
        ['3000', "Owner's Capital", 'equity', 0, 0, 'Owner investment / retained earnings'],
        ['4000', 'Sales Revenue', 'income', 0, 0, 'Goods sold'],
        ['4010', 'Sales Return & Refunds', 'income', 0, 0, 'Contra-income — returns and refunds reduce sales'],
        ['4100', 'Delivery Income', 'income', 0, 0, 'Delivery charges collected'],
        ['4200', 'Vendor Commission Income', 'income', 0, 0, 'Platform commission kept from vendor sales'],
        ['4300', 'Other Income', 'income', 0, 0, 'Miscellaneous income'],
        ['5000', 'Cost of Goods Sold', 'expense', 0, 0, 'Cost of goods sold through vendor orders'],
        ['5100', 'Purchase Discount', 'expense', 0, 0, 'Contra-expense — discounts received on purchases'],
        ['6000', 'Rent Expense', 'expense', 0, 0, null],
        ['6010', 'Salary Expense', 'expense', 0, 0, null],
        ['6020', 'Utilities', 'expense', 0, 0, 'Electricity, water, internet, phone'],
        ['6030', 'Marketing Expense', 'expense', 0, 0, 'Ads, promotions, campaigns'],
        ['6040', 'Office Supplies', 'expense', 0, 0, null],
        ['6100', 'Bank Charges', 'expense', 0, 0, null],
        ['6200', 'Discount Given', 'expense', 0, 0, 'Discounts given to customers'],
        ['6300', 'Damage/Loss', 'expense', 0, 0, 'Damaged, lost or written-off stock'],
        ['9999', 'Suspense', 'asset', 0, 0, 'Temporary holding account'],
    ];

    public function up(): void
    {
        $now = now();

        Schema::create('accounts', function (Blueprint $table) {
            $table->id();
            $table->string('code', 20)->unique();
            $table->string('name', 120);
            $table->string('type', 12)->index(); // asset | liability | equity | income | expense
            $table->unsignedBigInteger('parent_id')->nullable()->index();
            $table->boolean('is_system')->default(false);
            $table->boolean('is_cash')->default(false);
            $table->boolean('is_bank')->default(false);
            $table->boolean('is_active')->default(true)->index();
            $table->decimal('opening_balance', 14, 2)->default(0);
            $table->string('opening_type', 6)->nullable(); // debit | credit
            $table->string('note', 250)->nullable();
            $table->timestamps();
        });

        Schema::create('vouchers', function (Blueprint $table) {
            $table->id();
            $table->string('voucher_no', 30)->unique();
            $table->string('type', 10)->index(); // journal | payment | receipt | contra
            $table->date('date')->index();
            $table->string('reference', 80)->nullable();
            $table->string('narration', 300);
            $table->decimal('total_amount', 14, 2)->default(0);
            $table->string('status', 10)->default('posted')->index(); // posted | void
            $table->string('reference_key', 80)->nullable()->unique(); // idempotency e.g. order_paid:17
            $table->string('source', 20)->nullable()->index(); // manual | auto | expense | void
            $table->unsignedBigInteger('void_of_id')->nullable()->index(); // reversal voucher → original voucher
            $table->unsignedBigInteger('created_by')->nullable()->index();
            $table->timestamp('posted_at')->nullable();
            $table->timestamp('voided_at')->nullable();
            $table->timestamps();
        });

        Schema::create('voucher_lines', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('voucher_id')->index();
            $table->unsignedBigInteger('account_id')->index();
            $table->decimal('debit', 14, 2)->default(0);
            $table->decimal('credit', 14, 2)->default(0);
            $table->string('party_type', 12)->nullable(); // customer | vendor | supplier | employee
            $table->unsignedBigInteger('party_id')->nullable();
            $table->string('memo', 200)->nullable();
            $table->timestamps();
        });

        // ---- seed default chart of accounts ----
        foreach (self::CHART as [$code, $name, $type, $isCash, $isBank, $note]) {
            if (DB::table('accounts')->where('code', $code)->exists()) {
                continue;
            }
            DB::table('accounts')->insert([
                'code' => $code,
                'name' => $name,
                'type' => $type,
                'parent_id' => null,
                'is_system' => true,
                'is_cash' => $isCash,
                'is_bank' => $isBank,
                'is_active' => true,
                'opening_balance' => 0,
                'opening_type' => null,
                'note' => $note,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        // ---- permissions: accounts.view + accounts.manage → super admin ----
        $adminRoleId = DB::table('roles')->where('key', 'admin')->value('id');
        $perms = [
            ['accounts.view', 'View chart of accounts, vouchers, ledgers & reports'],
            ['accounts.manage', 'Manage accounts, post & void vouchers and record expenses'],
        ];
        foreach ($perms as [$key, $name]) {
            $pid = DB::table('permissions')->where('key', $key)->value('id');
            if (! $pid) {
                $pid = DB::table('permissions')->insertGetId([
                    'key' => $key,
                    'name' => $name,
                    'group' => 'accounts',
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
            if ($adminRoleId && ! DB::table('role_permission')->where('role_id', $adminRoleId)->where('permission_id', $pid)->exists()) {
                DB::table('role_permission')->insert(['role_id' => $adminRoleId, 'permission_id' => $pid]);
            }
        }

        // ---- settings: accounts_* (auto-post switch + account-code mapping) ----
        $settings = [
            ['accounts_auto_post', '1', 'Turn automatic voucher posting from POS sales, orders, payouts and purchases on or off.'],
            ['accounts_cash', '1000', 'Cash in Hand'],
            ['accounts_bank', '1010', 'Bank'],
            ['accounts_receivable', '1100', 'Accounts Receivable'],
            ['accounts_inventory', '1200', 'Inventory (Stock)'],
            ['accounts_payable', '2000', 'Accounts Payable'],
            ['accounts_vendor_payable', '2100', 'Vendor Payable'],
            ['accounts_sales', '4000', 'Sales Revenue'],
            ['accounts_sales_return', '4010', 'Sales Return & Refunds'],
            ['accounts_delivery_income', '4100', 'Delivery Income'],
            ['accounts_commission_income', '4200', 'Vendor Commission Income'],
            ['accounts_cogs', '5000', 'Cost of Goods Sold'],
        ];
        foreach ($settings as [$key, $value]) {
            if (! DB::table('settings')->where('key', $key)->exists()) {
                DB::table('settings')->insert([
                    'key' => $key,
                    'value' => $value,
                    'group' => 'accounts',
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('voucher_lines');
        Schema::dropIfExists('vouchers');
        Schema::dropIfExists('accounts');

        $ids = DB::table('permissions')->whereIn('key', ['accounts.view', 'accounts.manage'])->pluck('id');
        if ($ids->isNotEmpty()) {
            DB::table('role_permission')->whereIn('permission_id', $ids)->delete();
            DB::table('permissions')->whereIn('id', $ids)->delete();
        }

        DB::table('settings')->whereIn('key', [
            'accounts_auto_post', 'accounts_cash', 'accounts_bank', 'accounts_receivable', 'accounts_inventory',
            'accounts_payable', 'accounts_vendor_payable', 'accounts_sales', 'accounts_sales_return',
            'accounts_delivery_income', 'accounts_commission_income', 'accounts_cogs',
        ])->delete();
    }
};
