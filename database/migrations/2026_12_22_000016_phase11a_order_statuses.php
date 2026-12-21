<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Phase 11A — Order Status Engine: DB-driven statuses (key, colour, state group, sale flag…)
        Schema::create('order_statuses', function (Blueprint $table) {
            $table->id();
            $table->string('key', 30)->unique();
            $table->string('name', 60);
            $table->string('color', 20)->default('#1b3a57');
            $table->string('state_group', 20)->default('pending'); // pending | in_progress | completed | cancelled
            $table->boolean('counts_as_sale')->default(false);
            $table->boolean('is_default')->default(false);
            $table->boolean('is_system')->default(false);
            $table->boolean('notify_customer')->default(true);
            $table->smallInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->index(['is_active', 'sort_order']);
        });

        // Custom statuses may use keys up to 30 characters.
        Schema::table('orders', function (Blueprint $table) {
            $table->string('status', 30)->default('pending')->change();
        });
        Schema::table('order_status_logs', function (Blueprint $table) {
            $table->string('status', 30)->change();
        });

        // System statuses
        $now = now();
        $seed = [
            // key, name, color, state_group, counts_as_sale, is_default, is_system, notify_customer, sort_order
            ['pending', 'Pending', '#f59e0b', 'pending', 0, 1, 1, 1, 1],
            ['confirmed', 'Confirmed', '#0ea5e9', 'in_progress', 0, 0, 1, 1, 2],
            ['processing', 'Processing', '#6366f1', 'in_progress', 0, 0, 1, 1, 3],
            ['shipped', 'Shipped', '#8b5cf6', 'in_progress', 0, 0, 1, 1, 4],
            ['delivered', 'Delivered', '#16a34a', 'completed', 1, 0, 1, 1, 5],
            ['cancelled', 'Cancelled', '#dc2626', 'cancelled', 0, 0, 1, 1, 6],
            ['returned', 'Returned', '#64748b', 'completed', 0, 0, 1, 1, 7],
        ];
        foreach ($seed as [$key, $name, $color, $group, $sale, $default, $system, $notify, $sort]) {
            if (DB::table('order_statuses')->where('key', $key)->exists()) {
                continue;
            }
            DB::table('order_statuses')->insert([
                'key' => $key,
                'name' => $name,
                'color' => $color,
                'state_group' => $group,
                'counts_as_sale' => $sale,
                'is_default' => $default,
                'is_system' => $system,
                'notify_customer' => $notify,
                'sort_order' => $sort,
                'is_active' => 1,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    public function down(): void
    {
        Schema::table('order_status_logs', function (Blueprint $table) {
            $table->string('status', 20)->change();
        });
        Schema::table('orders', function (Blueprint $table) {
            $table->string('status', 20)->default('pending')->change();
        });
        Schema::dropIfExists('order_statuses');
    }
};
