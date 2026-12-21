<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            SettingSeeder::class,
            CategorySeeder::class,
            RolePermissionSeeder::class,
            SuperAdminSeeder::class,
            CatalogSeeder::class,
            CouponSeeder::class,
            CmsSeeder::class,
        ]);
    }
}
