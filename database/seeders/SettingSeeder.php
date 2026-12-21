<?php

namespace Database\Seeders;

use App\Models\Setting;
use Illuminate\Database\Seeder;

class SettingSeeder extends Seeder
{
    public function run(): void
    {
        $defaults = [
            ['site_name', 'Universe Tech', 'general'],
            ['site_tagline', 'Your Universe of Technology', 'general'],
            ['hotline', '16793', 'general'],
            ['support_email', 'support@universetech.example', 'general'],
            ['vendor_commission_percent', '7.5', 'vendor'],
            ['delivery_charge_inside_dhaka', '60', 'delivery'],
            ['delivery_charge_outside_dhaka', '120', 'delivery'],
            ['free_delivery_min_order', '5000', 'delivery'],
            ['cod_enabled', '1', 'payment'],
            ['bkash_enabled', '0', 'payment'],
            ['nagad_enabled', '0', 'payment'],
            ['sslcommerz_enabled', '0', 'payment'],
        ];

        foreach ($defaults as [$key, $value, $group]) {
            Setting::query()->updateOrCreate(['key' => $key], ['value' => $value, 'group' => $group]);
        }
    }
}
