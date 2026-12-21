<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Vendor / hub profile (one per vendor owner user for now)
        Schema::create('vendors', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete(); // owner account
            $table->string('shop_name');
            $table->string('slug')->unique();
            $table->string('trade_license_no', 80)->nullable();
            $table->string('phone', 30)->nullable();
            $table->string('email')->nullable();
            $table->string('division', 60)->nullable();
            $table->string('city', 80)->nullable();
            $table->string('area', 100)->nullable();
            $table->string('address', 250)->nullable();
            $table->string('bank_account_name', 120)->nullable();
            $table->string('bank_account_number', 60)->nullable();
            $table->string('bank_name', 120)->nullable();
            $table->string('bank_branch', 120)->nullable();
            $table->string('bank_routing_no', 30)->nullable();
            $table->string('mobile_wallet_number', 30)->nullable();   // bKash/Nagad payout number
            $table->string('status', 20)->default('pending');          // pending|under_review|approved|rejected|suspended
            $table->text('rejection_reason')->nullable();
            $table->decimal('commission_percent', 5, 2)->nullable();   // null = global setting
            $table->timestamp('approved_at')->nullable();
            $table->timestamp('rejected_at')->nullable();
            $table->timestamps();

            $table->index(['status']);
        });

        Schema::create('vendor_documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vendor_id')->constrained('vendors')->cascadeOnDelete();
            $table->string('type', 40);                    // trade_license|nid|bank_statement|photo
            $table->string('path');                        // private disk
            $table->string('original_name')->nullable();
            $table->string('status', 20)->default('pending'); // pending|approved|rejected
            $table->string('note', 300)->nullable();
            $table->timestamps();
        });

        // Which areas a hub delivers to, with optional fee/hours overrides
        Schema::create('vendor_delivery_areas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vendor_id')->constrained('vendors')->cascadeOnDelete();
            $table->string('division', 60);
            $table->string('city', 80);
            $table->string('area', 100)->nullable();       // null = whole city
            $table->unsignedInteger('delivery_fee')->nullable();
            $table->unsignedSmallInteger('estimated_hours')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['division', 'city', 'area']);
        });

        Schema::create('vendor_payouts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vendor_id')->constrained('vendors')->cascadeOnDelete();
            $table->decimal('amount', 12, 2);
            $table->string('method', 20)->default('bank'); // bank|bkash|nagad
            $table->string('reference', 100)->nullable();
            $table->string('status', 20)->default('requested'); // requested|approved|paid|rejected
            $table->foreignId('processed_by')->nullable()->constrained('users');
            $table->text('note')->nullable();
            $table->timestamp('processed_at')->nullable();
            $table->timestamps();
        });

        // Vendor wallet ledger (sales, commission, COD adjustments, payouts, refunds)
        Schema::create('vendor_wallet_transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vendor_id')->constrained('vendors')->cascadeOnDelete();
            $table->unsignedBigInteger('order_id')->nullable(); // FK added by sales migration
            $table->string('type', 30);                    // sale|commission|cod_adjustment|payout|refund|adjustment
            $table->decimal('amount', 12, 2);              // signed
            $table->decimal('balance_after', 12, 2);
            $table->string('description', 250)->nullable();
            $table->timestamps();

            $table->index(['vendor_id', 'created_at']);
            $table->index('order_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vendor_wallet_transactions');
        Schema::dropIfExists('vendor_payouts');
        Schema::dropIfExists('vendor_delivery_areas');
        Schema::dropIfExists('vendor_documents');
        Schema::dropIfExists('vendors');
    }
};
