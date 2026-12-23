<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Phase 20 — Inter-Branch Stock Requests.
 *
 *   stock_requests        the requesting branch (to_warehouse) asks the fulfilling branch (from_warehouse)
 *                         to send stock: pending → approved → dispatched → received, or rejected / cancelled
 *   stock_request_items   one line per product: requested → approved → dispatched → received (+ cost snapshot)
 *   permissions           branch.request → super admin role
 */
return new class extends Migration
{
    public function up(): void
    {
        $now = now();

        Schema::create('stock_requests', function (Blueprint $table) {
            $table->id();
            $table->string('request_no', 30)->unique();
            $table->unsignedBigInteger('from_warehouse_id');      // fulfilling branch (stock leaves here)
            $table->unsignedBigInteger('to_warehouse_id');        // requesting branch (stock arrives here)
            $table->string('priority', 10)->default('normal');    // normal | urgent
            $table->date('needed_by')->nullable();
            $table->text('note')->nullable();
            $table->string('status', 16)->default('pending');     // pending | approved | rejected | dispatched | received | cancelled
            $table->unsignedBigInteger('requested_by')->nullable();
            $table->unsignedBigInteger('reviewed_by')->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->text('review_note')->nullable();
            $table->unsignedBigInteger('dispatched_by')->nullable();
            $table->timestamp('dispatched_at')->nullable();
            $table->unsignedBigInteger('received_by')->nullable();
            $table->timestamp('received_at')->nullable();
            $table->unsignedBigInteger('cancelled_by')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->text('cancel_note')->nullable();
            $table->timestamps();

            $table->index('status');
            $table->index('from_warehouse_id');
            $table->index('to_warehouse_id');
        });

        Schema::create('stock_request_items', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('stock_request_id');
            $table->unsignedBigInteger('product_id');
            $table->unsignedBigInteger('variant_id')->nullable();
            $table->unsignedInteger('quantity');                       // requested
            $table->unsignedInteger('approved_quantity')->nullable();  // set on approval (may be 0)
            $table->unsignedInteger('dispatched_quantity')->nullable(); // set on dispatch
            $table->unsignedInteger('received_quantity')->nullable();   // set on receipt
            $table->decimal('unit_cost', 12, 2)->nullable();            // source moving-average cost snapshot at dispatch

            $table->index('stock_request_id');
            $table->index('product_id');
        });

        // ---- permission: branch.request → super admin ----
        $adminRoleId = DB::table('roles')->where('key', 'admin')->value('id');
        $key = 'branch.request';
        $permissionId = DB::table('permissions')->where('key', $key)->value('id');
        if (! $permissionId) {
            $permissionId = DB::table('permissions')->insertGetId([
                'key' => $key,
                'name' => 'Raise inter-branch stock requests and confirm receipts',
                'group' => 'branch',
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
        if ($adminRoleId && ! DB::table('role_permission')->where('role_id', $adminRoleId)->where('permission_id', $permissionId)->exists()) {
            DB::table('role_permission')->insert(['role_id' => $adminRoleId, 'permission_id' => $permissionId]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_request_items');
        Schema::dropIfExists('stock_requests');

        $ids = DB::table('permissions')->whereIn('key', ['branch.request'])->pluck('id');
        if ($ids->isNotEmpty()) {
            DB::table('role_permission')->whereIn('permission_id', $ids)->delete();
            DB::table('permissions')->whereIn('id', $ids)->delete();
        }
    }
};
