<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Phase 11B — Payment gateways, transactions & mark-as-paid (§2.4 / 11B of the modules master plan).
 *
 * - payment_gateways: dictionary of payment options (cod | manual | gateway) with encrypted credentials.
 * - payments: gateway_code, transaction_id, sender_number, screenshot_path, verified_by, verified_at, raw_response.
 * - Legacy status "confirmed" becomes "paid"; legacy rows get gateway_code = method.
 * - payments.manage permission (sales) granted to the super admin role.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payment_gateways', function (Blueprint $table) {
            $table->id();
            $table->string('code', 30)->unique();
            $table->string('name', 60);
            $table->string('type', 10)->default('manual'); // cod | manual | gateway
            $table->string('description', 255)->nullable();
            $table->text('instructions')->nullable();
            $table->boolean('is_enabled')->default(false);
            $table->string('mode', 10)->default('sandbox'); // sandbox | live
            $table->text('credentials')->nullable(); // encrypted JSON (model cast)
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::table('payments', function (Blueprint $table) {
            $table->string('status', 30)->default('pending')->change();
            $table->string('gateway_code', 30)->nullable()->after('method');
            $table->string('transaction_id', 100)->nullable()->after('gateway_code');
            $table->string('sender_number', 30)->nullable()->after('transaction_id');
            $table->string('screenshot_path', 255)->nullable()->after('sender_number');
            $table->unsignedBigInteger('verified_by')->nullable()->after('confirmed_by');
            $table->timestamp('verified_at')->nullable()->after('verified_by');
            $table->json('raw_response')->nullable()->after('note');
            $table->index('transaction_id');
            $table->index('gateway_code');
            $table->index(['status', 'created_at']);
        });

        // Legacy rows: "confirmed" (COD collected) becomes "paid", gateway_code mirrors method.
        DB::table('payments')->where('status', 'confirmed')->update(['status' => 'paid']);
        DB::table('payments')->whereNull('gateway_code')->update(['gateway_code' => DB::raw('method')]);

        $now = now();
        $legacyCod = DB::table('settings')->where('key', 'cod_enabled')->value('value');
        $codEnabled = $legacyCod === null ? true : (string) $legacyCod === '1';

        $gateways = [
            ['cod', 'Cash on Delivery', 'cod', 'Pay the rider in cash when your parcel arrives. Available nationwide.', null, $codEnabled],
            ['bkash_manual', 'bKash — Manual', 'manual', 'Send Money from your bKash app, then submit your number, TrxID and an optional screenshot.',
                "Send Money to 01XXXXXXXXX (bKash Personal).\nAfter sending, submit your bKash number, Transaction ID (TrxID) and an optional screenshot on the payment page.\nPayments are verified within 30 minutes during business hours (10 AM – 8 PM).", true],
            ['nagad_manual', 'Nagad — Manual', 'manual', 'Send Money from your Nagad app, then submit your number, TrxID and an optional screenshot.',
                "Send Money to 01XXXXXXXXX (Nagad Personal).\nAfter sending, submit your Nagad number, Transaction ID (TrxID) and an optional screenshot on the payment page.\nPayments are verified within 30 minutes during business hours (10 AM – 8 PM).", true],
            ['bank_transfer', 'Bank Transfer', 'manual', 'Transfer the order total to our bank account, then submit the reference number.',
                "Bank: [Bank Name]\nAccount Name: Universe Tech Ltd\nAccount No: XXXXXXXXXXXX\nBranch: [Branch Name] · Routing No: XXXXXXXXX\nAfter the transfer, submit the reference / transaction number and an optional screenshot on the payment page.", true],
            ['sslcommerz', 'SSLCommerz — Cards/MFS/Netbanking', 'gateway', 'Cards, bKash, Nagad and internet banking via SSLCommerz hosted checkout.', null, false],
            ['bkash_pgw', 'bKash PGW', 'gateway', 'bKash Tokenized Checkout — pay from your bKash app.', null, false],
            ['nagad_pgw', 'Nagad PGW', 'gateway', 'Nagad merchant API (RSA keys required).', null, false],
            ['stripe', 'Stripe', 'gateway', 'International cards via Stripe Checkout.', null, false],
            ['paypal', 'PayPal', 'gateway', 'PayPal Orders v2 checkout.', null, false],
        ];

        $sort = 1;
        foreach ($gateways as [$code, $name, $type, $description, $instructions, $enabled]) {
            DB::table('payment_gateways')->insert([
                'code' => $code,
                'name' => $name,
                'type' => $type,
                'description' => $description,
                'instructions' => $instructions,
                'is_enabled' => $enabled ? 1 : 0,
                'mode' => 'sandbox',
                'credentials' => null,
                'sort_order' => $sort++,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        // payments.manage permission (sales) → super admin role
        $permissionId = DB::table('permissions')->where('key', 'payments.manage')->value('id');
        if (! $permissionId) {
            $permissionId = DB::table('permissions')->insertGetId([
                'key' => 'payments.manage',
                'name' => 'View and verify payments',
                'group' => 'sales',
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
        $adminRoleId = DB::table('roles')->where('key', 'admin')->value('id');
        if ($adminRoleId && ! DB::table('role_permission')->where('role_id', $adminRoleId)->where('permission_id', $permissionId)->exists()) {
            DB::table('role_permission')->insert(['role_id' => $adminRoleId, 'permission_id' => $permissionId]);
        }

        // Optional auto-confirm of the order when a payment is marked paid (default off = 0).
        if (! DB::table('settings')->where('key', 'payments.auto_confirm_on_paid')->exists()) {
            DB::table('settings')->insert([
                'key' => 'payments.auto_confirm_on_paid',
                'value' => '0',
                'group' => 'payments',
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    public function down(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->dropIndex(['transaction_id']);
            $table->dropIndex(['gateway_code']);
            $table->dropIndex(['status', 'created_at']);
            $table->dropColumn(['gateway_code', 'transaction_id', 'sender_number', 'screenshot_path', 'verified_by', 'verified_at', 'raw_response']);
        });

        Schema::dropIfExists('payment_gateways');

        $permissionId = DB::table('permissions')->where('key', 'payments.manage')->value('id');
        if ($permissionId) {
            DB::table('role_permission')->where('permission_id', $permissionId)->delete();
            DB::table('permissions')->where('id', $permissionId)->delete();
        }
        DB::table('settings')->where('key', 'payments.auto_confirm_on_paid')->delete();
    }
};
