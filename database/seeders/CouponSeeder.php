<?php

namespace Database\Seeders;

use App\Models\Coupon;
use Illuminate\Database\Seeder;

class CouponSeeder extends Seeder
{
    public function run(): void
    {
        $coupons = [
            // code, type, value, min order, max discount, usage limit, per user, expires
            ['WINTER2500', 'fixed', 2500, 20000, null, 500, 2, now()->addMonths(2)],
            ['FREESHIP', 'freeship', 0, 2000, null, 1000, 5, now()->addMonths(2)],
            ['NEWUSER10', 'percent', 10, 5000, 2000, 500, 1, now()->addMonths(6)],
        ];

        foreach ($coupons as [$code, $type, $value, $min, $max, $limit, $perUser, $expires]) {
            Coupon::query()->updateOrCreate(
                ['code' => $code],
                [
                    'type' => $type,
                    'value' => $value,
                    'min_order_amount' => $min,
                    'max_discount' => $max,
                    'usage_limit' => $limit,
                    'per_user_limit' => $perUser,
                    'starts_at' => now()->subDay(),
                    'expires_at' => $expires,
                    'is_active' => true,
                ],
            );
        }
    }
}
