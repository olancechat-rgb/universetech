<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Phase 22B â€” Courier Management.
 *
 *   couriers             dictionary + config: Pathao / Steadfast / RedX (API drivers, credentials
 *                        encrypted) plus manual Bangladesh couriers (eCourier, Sundarban, SA
 *                        Paribahan, Janani, Karatoa). Admin can add more manual couriers.
 *   courier_consignments one parcel booking per order: courier, tracking code, normalized status
 *                        (booked â†’ in_transit â†’ delivered / returned / cancelled / hold / failed),
 *                        COD, weight, raw request/response payloads, last sync.
 *   courier_api_logs     every driver call (test / create_order / track) with status + duration.
 *   settings (group courier): courier_auto_status (advance the order when the courier confirms
 *                        delivery / return), sender name / phone / address for Pathao.
 *   permissions          courier.view, courier.manage â†’ Super Admin role.
 */
return new class extends Migration
{
    public function up(): void
    {
        $now = now();

        Schema::create('couriers', function (Blueprint $table) {
            $table->id();
            $table->string('code', 40)->unique();
            $table->string('name', 100);
            $table->string('type', 10)->default('api');          // api | manual
            $table->string('driver', 30)->nullable();            // pathao | steadfast | redx (null = manual)
            $table->string('description', 255)->nullable();
            $table->boolean('is_active')->default(true);
            $table->integer('sort_order')->default(0);
            $table->string('mode', 10)->default('sandbox');      // sandbox | live (API couriers)
            $table->text('credentials')->nullable();             // encrypted:array cast on the model (ciphertext, not JSON)
            $table->string('note', 255)->nullable();
            $table->timestamp('last_tested_at')->nullable();
            $table->boolean('last_test_ok')->nullable();
            $table->string('last_test_message', 500)->nullable();
            $table->timestamps();

            $table->index(['is_active', 'sort_order']);
        });

        Schema::create('courier_consignments', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('order_id');
            $table->unsignedBigInteger('courier_id');
            $table->string('courier_code', 40);
            $table->string('courier_name', 100);
            $table->string('tracking_code', 100)->nullable();    // courier tracking code / consignment id / receipt no
            $table->string('consignment_id', 100)->nullable();   // courier-side numeric id (Pathao / Steadfast)
            $table->string('status', 20)->default('booked');     // booked | in_transit | hold | delivered | returned | cancelled | failed
            $table->string('courier_status', 100)->nullable();   // raw status text returned by the courier
            $table->string('recipient_name', 255);
            $table->string('recipient_phone', 30);
            $table->string('recipient_address', 500);
            $table->decimal('cod_amount', 12, 2)->default(0);
            $table->decimal('weight', 8, 2)->nullable();         // kg
            $table->string('delivery_type', 30)->nullable();
            $table->string('note', 500)->nullable();
            $table->json('request_payload')->nullable();
            $table->json('response_payload')->nullable();
            $table->unsignedBigInteger('booked_by')->nullable();
            $table->timestamp('booked_at')->nullable();
            $table->timestamp('last_synced_at')->nullable();
            $table->timestamp('delivered_at')->nullable();
            $table->timestamps();

            $table->index('order_id');
            $table->index('courier_id');
            $table->index('status');
            $table->index('tracking_code');
        });

        Schema::create('courier_api_logs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('courier_id')->nullable();
            $table->string('courier_code', 40)->nullable();
            $table->string('action', 30);                        // test | create_order | track
            $table->string('order_no', 30)->nullable();
            $table->json('request')->nullable();
            $table->json('response')->nullable();
            $table->integer('http_status')->nullable();
            $table->boolean('ok')->default(false);
            $table->string('error', 500)->nullable();
            $table->integer('duration_ms')->nullable();
            $table->timestamps();

            $table->index(['courier_code', 'action']);
            $table->index('created_at');
        });

        // ---- seed: API couriers + manual Bangladesh couriers ----
        $couriers = [
            ['pathao', 'Pathao Courier', 'api', 'pathao', 'Pathao Courier Merchant API (aladdin v1) â€” sandbox & live token auth', 'sandbox', 1],
            ['steadfast', 'Steadfast Courier', 'api', 'steadfast', 'Steadfast Courier API (portal.packzy.com) â€” Api-Key + Secret-Key', 'live', 2],
            ['redx', 'RedX', 'api', 'redx', 'RedX OpenAPI v1.0.0-beta â€” sandbox & live access token', 'sandbox', 3],
            ['ecourier', 'eCourier', 'manual', null, 'Nationwide delivery â€” book through the eCourier merchant portal, then record the tracking no.', 'live', 4],
            ['sundarban', 'Sundarban Courier Service', 'manual', null, 'Cash on delivery â€” book at a Sundarban counter or agent', 'live', 5],
            ['sa-paribahan', 'SA Paribahan', 'manual', null, 'Nationwide parcel â€” book at an SA Paribahan counter', 'live', 6],
            ['janani', 'Janani Courier', 'manual', null, 'Nationwide parcel â€” book at a Janani counter', 'live', 7],
            ['karatoa', 'Karatoa Courier Service', 'manual', null, 'Nationwide parcel â€” book at a Karatoa counter', 'live', 8],
        ];
        foreach ($couriers as [$code, $name, $type, $driver, $desc, $mode, $sort]) {
            DB::table('couriers')->insert([
                'code' => $code,
                'name' => $name,
                'type' => $type,
                'driver' => $driver,
                'description' => $desc,
                'is_active' => true,
                'sort_order' => $sort,
                'mode' => $mode,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        // ---- settings (group courier) ----
        $settings = [
            'courier_auto_status' => '1',
            'courier_sender_name' => 'Universe Tech',
            'courier_sender_phone' => '01711000001',
            'courier_sender_address' => 'House 12, Road 5, Dhanmondi, Dhaka 1205',
        ];
        foreach ($settings as $key => $value) {
            if (! DB::table('settings')->where('key', $key)->exists()) {
                DB::table('settings')->insert(['key' => $key, 'value' => $value, 'group' => 'courier', 'created_at' => $now, 'updated_at' => $now]);
            }
        }

        // ---- permissions: courier.view + courier.manage â†’ super admin ----
        $adminRoleId = DB::table('roles')->where('key', 'admin')->value('id');
        $defs = [
            'courier.view' => 'View couriers, consignments and courier API logs',
            'courier.manage' => 'Configure couriers, book parcels, sync statuses and cancel consignments',
        ];
        foreach ($defs as $key => $name) {
            $permissionId = DB::table('permissions')->where('key', $key)->value('id');
            if (! $permissionId) {
                $permissionId = DB::table('permissions')->insertGetId([
                    'key' => $key,
                    'name' => $name,
                    'group' => 'logistics',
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
        Schema::dropIfExists('courier_api_logs');
        Schema::dropIfExists('courier_consignments');
        Schema::dropIfExists('couriers');

        DB::table('settings')->where('group', 'courier')->delete();

        foreach (['courier.view', 'courier.manage'] as $key) {
            $permissionId = DB::table('permissions')->where('key', $key)->value('id');
            if ($permissionId) {
                DB::table('role_permission')->where('permission_id', $permissionId)->delete();
                DB::table('permissions')->where('id', $permissionId)->delete();
            }
        }
    }
};
