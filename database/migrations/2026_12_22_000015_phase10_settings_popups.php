<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Phase 10 — marketing popups (§2.7 of the modules master plan)
        Schema::create('popups', function (Blueprint $table) {
            $table->id();
            $table->string('title', 150);
            $table->text('body')->nullable();
            $table->string('image_path', 255)->nullable();
            $table->string('button_text', 60)->nullable();
            $table->string('button_url', 500)->nullable();
            $table->boolean('new_tab')->default(false);
            $table->string('trigger_type', 20)->default('delay');       // delay | on_load | exit_intent | scroll
            $table->unsignedInteger('trigger_value')->default(3);        // seconds (delay) or percent (scroll)
            $table->string('frequency', 20)->default('once_session');    // always | once_session | once_day | once_week | once_user
            $table->string('page_scope', 20)->default('all');            // all | home | category | product | cart | checkout | custom
            $table->text('page_paths')->nullable();                      // custom scope: one path/wildcard per line
            $table->dateTime('start_at')->nullable();
            $table->dateTime('end_at')->nullable();
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->unsignedInteger('impressions')->default(0);
            $table->unsignedInteger('clicks')->default(0);
            $table->timestamps();
            $table->index(['is_active', 'sort_order']);
        });

        // "once_user" frequency memory: one row per popup + logged-in customer who has seen it
        Schema::create('popup_views', function (Blueprint $table) {
            $table->id();
            $table->foreignId('popup_id')->constrained('popups')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->dateTime('viewed_at');
            $table->unique(['popup_id', 'user_id']);
        });

        // popups.manage permission (marketing) granted to the super admin role
        $now = now();
        $permissionId = DB::table('permissions')->where('key', 'popups.manage')->value('id');
        if (! $permissionId) {
            $permissionId = DB::table('permissions')->insertGetId([
                'key' => 'popups.manage',
                'name' => 'Manage marketing popups',
                'group' => 'marketing',
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
        $adminRoleId = DB::table('roles')->where('key', 'admin')->value('id');
        if ($adminRoleId && ! DB::table('role_permission')->where('role_id', $adminRoleId)->where('permission_id', $permissionId)->exists()) {
            DB::table('role_permission')->insert(['role_id' => $adminRoleId, 'permission_id' => $permissionId]);
        }

        // Settings → Currency (group "currency") + Settings → Timezone (group "general")
        $defaults = [
            ['currency_code', 'BDT', 'currency'],
            ['currency_symbol', '৳', 'currency'],
            ['currency_position', 'before', 'currency'],
            ['currency_decimals', '0', 'currency'],
            ['currency_thousand_sep', ',', 'currency'],
            ['currency_grouping', 'south_asian', 'currency'],
            ['app_timezone', 'Asia/Dhaka', 'general'],
        ];
        foreach ($defaults as [$key, $value, $group]) {
            if (! DB::table('settings')->where('key', $key)->exists()) {
                DB::table('settings')->insert([
                    'key' => $key,
                    'value' => $value,
                    'group' => $group,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('popup_views');
        Schema::dropIfExists('popups');

        $permissionId = DB::table('permissions')->where('key', 'popups.manage')->value('id');
        if ($permissionId) {
            DB::table('role_permission')->where('permission_id', $permissionId)->delete();
            DB::table('permissions')->where('id', $permissionId)->delete();
        }

        DB::table('settings')->whereIn('key', [
            'currency_code', 'currency_symbol', 'currency_position', 'currency_decimals',
            'currency_thousand_sep', 'currency_grouping', 'app_timezone',
        ])->delete();
    }
};
