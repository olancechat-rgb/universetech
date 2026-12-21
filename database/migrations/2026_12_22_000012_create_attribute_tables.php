<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Global attribute definitions (e.g. Color, Size, RAM) managed by super admin
        Schema::create('attributes', function (Blueprint $table) {
            $table->id();
            $table->string('name', 60);              // Color
            $table->string('slug', 60)->unique();    // color
            $table->string('input_type', 20)->default('pill'); // color | pill
            $table->unsignedInteger('position')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        // Values per attribute (e.g. White #ffffff)
        Schema::create('attribute_values', function (Blueprint $table) {
            $table->id();
            $table->foreignId('attribute_id')->constrained('attributes')->cascadeOnDelete();
            $table->string('label', 80);             // White
            $table->string('swatch', 12)->nullable(); // #ffffff (color type)
            $table->unsignedInteger('position')->default(0);
            $table->timestamps();
            $table->unique(['attribute_id', 'label']);
        });

        // Per-product assignment: which values are offered on a product
        Schema::create('attribute_value_product', function (Blueprint $table) {
            $table->id();
            $table->foreignId('attribute_value_id')->constrained('attribute_values')->cascadeOnDelete();
            $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
            $table->unsignedInteger('position')->default(0);
            $table->timestamps();
            $table->unique(['attribute_value_id', 'product_id']);
        });

        // Chosen attribute selection on the cart line / order line (JSON: {"Color":"White","Size":"M"})
        Schema::table('cart_items', function (Blueprint $table) {
            $table->text('attributes')->nullable()->after('variant_id');
        });
        Schema::table('order_items', function (Blueprint $table) {
            $table->text('attributes')->nullable()->after('variant_id');
        });
    }

    public function down(): void
    {
        Schema::table('order_items', fn (Blueprint $table) => $table->dropColumn('attributes'));
        Schema::table('cart_items', fn (Blueprint $table) => $table->dropColumn('attributes'));
        Schema::dropIfExists('attribute_value_product');
        Schema::dropIfExists('attribute_values');
        Schema::dropIfExists('attributes');
    }
};
