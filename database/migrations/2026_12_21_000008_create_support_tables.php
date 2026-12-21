<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Return / warranty claims (RMA)
        Schema::create('rma_requests', function (Blueprint $table) {
            $table->id();
            $table->string('rma_no', 20)->unique();       // RA-2026-00001
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('order_id')->constrained('orders');
            $table->foreignId('order_item_id')->constrained('order_items');
            $table->foreignId('product_id')->constrained('products');
            $table->string('type', 20);                   // return|warranty|replacement
            $table->text('reason');
            $table->string('status', 20)->default('requested'); // requested|approved|rejected|completed
            $table->text('resolution_note')->nullable();
            $table->timestamps();

            $table->index(['status', 'created_at']);
        });

        // Repair / servicing center bookings
        Schema::create('service_requests', function (Blueprint $table) {
            $table->id();
            $table->string('ticket_no', 20)->unique();    // SV-2026-00001
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('name');
            $table->string('phone', 30);
            $table->string('device_type', 60);
            $table->string('issue', 300);
            $table->boolean('needs_pickup')->default(false);
            $table->foreignId('vendor_id')->nullable()->constrained('vendors'); // assigned service hub
            $table->string('status', 20)->default('new'); // new|in_progress|done|cancelled
            $table->timestamps();

            $table->index(['status', 'created_at']);
        });

        Schema::create('contact_messages', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->nullable();
            $table->string('phone', 30)->nullable();
            $table->string('subject', 150);
            $table->text('message');
            $table->boolean('is_read')->default(false);
            $table->timestamps();
        });

        // Reward points ledger (balance column lives on users.reward_points)
        Schema::create('reward_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('type', 30);                   // signup|review|referral|purchase
            $table->integer('points');                    // signed
            $table->string('description', 200)->nullable();
            $table->nullableMorphs('subject');            // what earned the points
            $table->timestamps();
        });

        Schema::create('activity_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('action', 80);
            $table->nullableMorphs('subject');
            $table->json('properties')->nullable();
            $table->string('ip', 45)->nullable();
            $table->timestamps();

            $table->index(['user_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('activity_logs');
        Schema::dropIfExists('reward_events');
        Schema::dropIfExists('contact_messages');
        Schema::dropIfExists('service_requests');
        Schema::dropIfExists('rma_requests');
    }
};
