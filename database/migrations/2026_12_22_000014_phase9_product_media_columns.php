<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Phase 9 — product media: storage metadata for uploaded cover/gallery images
        Schema::table('product_images', function (Blueprint $table) {
            $table->string('disk', 20)->default('public')->after('path');
            $table->unsignedInteger('size')->nullable()->after('disk');
            $table->unsignedSmallInteger('width')->nullable()->after('size');
            $table->unsignedSmallInteger('height')->nullable()->after('width');
        });

        // Phase 13 prep — barcode/SKU lookup for the POS terminal
        Schema::table('products', function (Blueprint $table) {
            $table->string('barcode', 60)->nullable()->after('model_number');
            $table->index('barcode');
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropIndex(['barcode']);
            $table->dropColumn('barcode');
        });

        Schema::table('product_images', function (Blueprint $table) {
            $table->dropColumn(['disk', 'size', 'width', 'height']);
        });
    }
};
