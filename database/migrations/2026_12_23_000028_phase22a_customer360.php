<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Phase 22A — Customer 360 (Super Admin → Customers).
 *
 *   users + alt_phone, gender, date_of_birth, admin_note, last_login_at (profile fields for the
 *           customer add/edit forms + the login-as-customer audit trail)
 *   users.phone indexed for the instant quick search (name / email / phone)
 *
 * The wallet is the existing reward wallet (`users.reward_points` + `reward_events` ledger) —
 * no new table needed; admin credits/debits write signed reward_events rows.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('alt_phone', 30)->nullable()->after('phone');
            $table->string('gender', 20)->nullable()->after('alt_phone');
            $table->date('date_of_birth')->nullable()->after('gender');
            $table->text('admin_note')->nullable()->after('date_of_birth');
            $table->timestamp('last_login_at')->nullable()->after('admin_note');
            $table->index('phone');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex(['phone']);
            $table->dropColumn(['alt_phone', 'gender', 'date_of_birth', 'admin_note', 'last_login_at']);
        });
    }
};
