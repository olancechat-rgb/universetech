<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('carts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->cascadeOnDelete();
            $table->string('guest_token', 64)->nullable()->unique();
            $table->string('coupon_code', 40)->nullable();
            $table->timestamps();
        });

        Schema::create('cart_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cart_id')->constrained('carts')->cascadeOnDelete();
            $table->foreignId('product_id')->constrained('products');
            $table->foreignId('variant_id')->nullable()->constrained('product_variants')->cascadeOnDelete();
            $table->foreignId('vendor_id')->nullable()->constrained('vendors');
            $table->unsignedSmallInteger('quantity')->default(1);
            $table->decimal('unit_price', 12, 2);      // snapshot at add-to-cart time
            $table->timestamps();

            $table->unique(['cart_id', 'product_id', 'variant_id']);
        });

        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('order_no', 20)->unique();   // UT-2026-00001
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('vendor_id')->nullable()->constrained('vendors'); // assigned hub
            $table->string('status', 20)->default('pending'); // pending|confirmed|processing|shipped|delivered|cancelled|returned
            $table->string('payment_method', 20)->default('cod'); // cod|bkash|nagad|card|bank
            $table->string('payment_status', 20)->default('unpaid'); // unpaid|paid|refunded
            $table->decimal('subtotal', 12, 2);
            $table->decimal('discount', 12, 2)->default(0);
            $table->decimal('delivery_fee', 12, 2)->default(0);
            $table->decimal('total', 12, 2);
            $table->string('coupon_code', 40)->nullable();
            $table->decimal('commission_amount', 12, 2)->default(0);
            $table->string('customer_name');
            $table->string('customer_phone', 30);
            $table->string('customer_email')->nullable();
            $table->string('ship_division', 60);
            $table->string('ship_city', 80);
            $table->string('ship_area', 100)->nullable();
            $table->string('ship_address', 250);
            $table->string('ship_landmark', 150)->nullable();
            $table->text('note')->nullable();
            $table->timestamp('placed_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'created_at']);
            $table->index(['user_id', 'created_at']);
            $table->index(['vendor_id', 'status']);
        });

        Schema::create('order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained('orders')->cascadeOnDelete();
            $table->foreignId('product_id')->constrained('products');
            $table->foreignId('variant_id')->nullable()->constrained('product_variants');
            $table->foreignId('vendor_id')->constrained('vendors');
            $table->string('name');                      // snapshot
            $table->string('model_number', 100)->nullable();
            $table->decimal('unit_price', 12, 2);
            $table->unsignedSmallInteger('quantity');
            $table->decimal('line_total', 12, 2);
            $table->decimal('commission_amount', 12, 2)->default(0);
            $table->unsignedSmallInteger('warranty_months')->default(0);
            $table->timestamps();
        });

        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained('orders')->cascadeOnDelete();
            $table->string('method', 20);
            $table->decimal('amount', 12, 2);
            $table->string('status', 20)->default('pending'); // pending|confirmed|failed|refunded
            $table->string('reference', 100)->nullable(); // gateway trx id / manual ref
            $table->foreignId('confirmed_by')->nullable()->constrained('users');
            $table->timestamp('paid_at')->nullable();
            $table->text('note')->nullable();
            $table->timestamps();
        });

        Schema::create('shipments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained('orders')->cascadeOnDelete();
            $table->string('courier_name', 80)->nullable();
            $table->string('tracking_code', 60)->nullable();
            $table->string('status', 20)->default('pending'); // pending|shipped|in_transit|delivered|returned
            $table->timestamp('shipped_at')->nullable();
            $table->timestamp('delivered_at')->nullable();
            $table->timestamps();
        });

        Schema::create('order_status_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained('orders')->cascadeOnDelete();
            $table->string('status', 20);
            $table->string('note', 300)->nullable();
            $table->string('actor_type', 20)->nullable(); // customer|vendor|admin|system
            $table->unsignedBigInteger('actor_id')->nullable();
            $table->timestamps();
        });

        Schema::create('vendor_stock_movements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_vendor_stock_id')->constrained('product_vendor_stock')->cascadeOnDelete();
            $table->string('type', 20);                   // restock|sale|adjustment|return
            $table->integer('quantity_change');
            $table->unsignedInteger('quantity_after');
            $table->string('note', 250)->nullable();
            $table->foreignId('user_id')->nullable()->constrained('users');
            $table->timestamps();
        });

        // Add the FK that could not exist when vendor tables were created
        Schema::table('vendor_wallet_transactions', function (Blueprint $table) {
            $table->foreign('order_id')->references('id')->on('orders')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('vendor_wallet_transactions', function (Blueprint $table) {
            $table->dropForeign(['order_id']);
        });
        Schema::dropIfExists('vendor_stock_movements');
        Schema::dropIfExists('order_status_logs');
        Schema::dropIfExists('shipments');
        Schema::dropIfExists('payments');
        Schema::dropIfExists('order_items');
        Schema::dropIfExists('orders');
        Schema::dropIfExists('cart_items');
        Schema::dropIfExists('carts');
    }
};
