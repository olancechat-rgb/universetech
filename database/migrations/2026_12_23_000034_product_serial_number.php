<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Product serial number — an admin-entered identifier shown on the product
     * form (create/edit), the storefront product page and searchable in admin/POS.
     */
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->string('serial_number', 100)->nullable()->after('model_number');
            $table->index('serial_number');
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropIndex(['serial_number']);
            $table->dropColumn('serial_number');
        });
    }
};
