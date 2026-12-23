<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Phase 24 — Merchant 360 (Vendor management in the admin).
 *
 *   vendors.admin_note       internal note written by the admin team
 *   vendors.blocked_at       set when the admin blocks the merchant account (login blocked)
 *   vendors.blocked_reason   reason shown to the merchant when they try to sign in
 *   vendors.created_by       admin user id when the merchant was onboarded manually from the panel
 *
 * Blocking keeps vendors.status untouched (approved stays approved) so unblocking restores the
 * previous state — the block is enforced through users.is_active = 0 plus these two columns.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('vendors', function (Blueprint $table) {
            $table->text('admin_note')->nullable()->after('rejection_reason');
            $table->timestamp('blocked_at')->nullable()->after('admin_note');
            $table->string('blocked_reason', 300)->nullable()->after('blocked_at');
            $table->unsignedBigInteger('created_by')->nullable()->after('blocked_reason');
        });
    }

    public function down(): void
    {
        Schema::table('vendors', function (Blueprint $table) {
            $table->dropColumn(['admin_note', 'blocked_at', 'blocked_reason', 'created_by']);
        });
    }
};
