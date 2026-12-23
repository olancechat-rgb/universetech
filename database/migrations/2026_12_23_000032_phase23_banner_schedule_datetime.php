<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Phase 23 follow-up — banners.starts_at / expires_at were TIMESTAMP columns.
 *
 *   - TIMESTAMP can only hold dates up to 2038-01-19, so “start on 1 Jan 2099” blew up with
 *     “Incorrect datetime value” (MySQL error 1292).
 *   - TIMESTAMP values are converted through the MySQL session time zone; switching the two
 *     schedule columns to plain DATETIME keeps the UTC instant Laravel writes untouched.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('banners', function (Blueprint $table) {
            $table->dateTime('starts_at')->nullable()->change();
            $table->dateTime('expires_at')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('banners', function (Blueprint $table) {
            $table->timestamp('starts_at')->nullable()->change();
            $table->timestamp('expires_at')->nullable()->change();
        });
    }
};
