<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class RolePermissionSeeder extends Seeder
{
    public const ADMIN_PERMISSIONS = [
        ['catalog.manage', 'Manage categories, brands, products', 'catalog'],
        ['orders.manage', 'View and manage all orders', 'sales'],
        ['payments.manage', 'View and verify payments', 'sales'],
        ['orders.refund', 'Issue refunds and cancel orders', 'sales'],
        ['vendors.manage', 'Verify and manage vendors', 'vendors'],
        ['payouts.manage', 'Approve vendor payouts', 'vendors'],
        ['customers.manage', 'View and manage customers', 'people'],
        ['coupons.manage', 'Manage coupons', 'marketing'],
        ['banners.manage', 'Manage banners', 'marketing'],
        ['cms.manage', 'Manage blog, pages', 'marketing'],
        ['popups.manage', 'Manage marketing popups', 'marketing'],
        ['reviews.moderate', 'Moderate reviews', 'marketing'],
        ['reports.view', 'View reports', 'reports'],
        ['settings.manage', 'Change site settings', 'system'],
        ['staff.manage', 'Manage admin staff and roles', 'system'],
    ];

    public function run(): void
    {
        $customer = Role::query()->updateOrCreate(['key' => 'customer'], ['name' => 'Customer', 'is_admin_role' => false]);
        $vendor = Role::query()->updateOrCreate(['key' => 'vendor'], ['name' => 'Vendor', 'is_admin_role' => false]);
        $admin = Role::query()->updateOrCreate(['key' => 'admin'], ['name' => 'Super Admin', 'is_admin_role' => true]);

        $permissionIds = [];
        foreach (self::ADMIN_PERMISSIONS as [$key, $name, $group]) {
            $permissionIds[] = Permission::query()->updateOrCreate(
                ['key' => $key],
                ['name' => $name, 'group' => $group],
            )->id;
        }

        // Super admin: all permissions. Customer/vendor granular permissions arrive with their phases.
        DB::table('role_permission')->where('role_id', $admin->id)->delete();
        foreach ($permissionIds as $permissionId) {
            DB::table('role_permission')->insert(['role_id' => $admin->id, 'permission_id' => $permissionId]);
        }

        // No-op sync to keep IDEs happy about unused vars in future seeds
        unset($customer, $vendor);
    }
}
