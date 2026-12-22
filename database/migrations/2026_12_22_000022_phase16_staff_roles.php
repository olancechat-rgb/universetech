<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Phase 16 — Staff & Roles.
 *
 * No new tables: admin staff are `users` rows whose role has `is_admin_role = 1`,
 * and custom admin roles live in the existing `roles` / `role_permission` tables
 * (EnsureGuardRole + the admin login/2FA flow now accept any `is_admin_role` role).
 *
 * Seeds:
 *   - permissions: staff.view (view staff & roles screens) + staff.manage (create/edit/delete), group "system"
 *   - both assigned to the built-in Super Admin role (roles.key = 'admin')
 *   - re-asserts the earlier module permissions (inventory / POS / Accounts / HR) on Super Admin so
 *     every permission key in the catalog is held by the super admin after this migration.
 */
return new class extends Migration
{
    public function up(): void
    {
        $now = now();

        $permissions = [
            'staff.view' => ['View admin staff and roles', 'system'],
            'staff.manage' => ['Manage admin staff and roles', 'system'],
        ];

        // Every permission key that exists must belong to the Super Admin role
        // (covers the 13 original keys + the inventory / POS / accounts / HR keys added in later phases).
        $superAdminRoleId = DB::table('roles')->where('key', 'admin')->value('id');
        if (! $superAdminRoleId) {
            $superAdminRoleId = DB::table('roles')->where('is_admin_role', true)->orderBy('id')->value('id');
        }

        foreach ($permissions as $key => [$name, $group]) {
            $id = DB::table('permissions')->where('key', $key)->value('id');
            if ($id) {
                DB::table('permissions')->where('id', $id)->update([
                    'name' => $name,
                    'group' => $group,
                    'updated_at' => $now,
                ]);
            } else {
                $id = DB::table('permissions')->insertGetId([
                    'key' => $key,
                    'name' => $name,
                    'group' => $group,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }

            if ($superAdminRoleId && ! DB::table('role_permission')->where('role_id', $superAdminRoleId)->where('permission_id', $id)->exists()) {
                DB::table('role_permission')->insert(['role_id' => $superAdminRoleId, 'permission_id' => $id]);
            }
        }

        // Super Admin always holds the complete permission catalog.
        if ($superAdminRoleId) {
            $existing = DB::table('role_permission')->where('role_id', $superAdminRoleId)->pluck('permission_id')->all();
            $missing = DB::table('permissions')->pluck('id')->diff($existing);
            foreach ($missing as $permissionId) {
                DB::table('role_permission')->insert(['role_id' => $superAdminRoleId, 'permission_id' => $permissionId]);
            }
        }
    }

    public function down(): void
    {
        $ids = DB::table('permissions')->whereIn('key', ['staff.view'])->pluck('id');
        if ($ids->isNotEmpty()) {
            DB::table('role_permission')->whereIn('permission_id', $ids)->delete();
            DB::table('permissions')->whereIn('id', $ids)->delete();
        }

        DB::table('permissions')->where('key', 'staff.manage')->update([
            'name' => 'Manage admin staff and roles',
            'group' => 'system',
            'updated_at' => now(),
        ]);
    }
};
