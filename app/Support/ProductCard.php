<?php

namespace App\Support;

use App\Models\Product;

/**
 * Presentation helpers for the public catalog: placeholder image mode/tone and
 * money formatting (delegates to Money, driven by Settings → Currency).
 */
class ProductCard
{
    public static function mode(Product $product): string
    {
        $name = mb_strtolower($product->name);
        if (str_contains($name, 'mouse')) { return 'mouse'; }
        if (str_contains($name, 'keyboard')) { return 'keyboard'; }
        if (str_contains($name, 'headset') || str_contains($name, 'buds')) { return 'headset'; }
        if (str_contains($name, 'printer') || str_contains($name, 'scanner') || str_contains($name, 'copier')) { return 'printer'; }

        return match ($product->category?->slug) {
            'laptop' => 'laptop',
            'desktop' => 'desktop',
            'monitor' => 'monitor',
            'phone', 'tablet' => 'phone',
            'camera' => 'camera',
            'networking' => 'router',
            'appliance' => 'appliance',
            default => 'generic',
        };
    }

    public static function tone(Product $product): int
    {
        return ($product->id % 6) + 1;
    }

    /** Placeholder mode straight from a category slug (featured grid tiles). */
    public static function modeName(string $categorySlug): string
    {
        return match ($categorySlug) {
            'laptop' => 'laptop',
            'desktop' => 'desktop',
            'monitor' => 'monitor',
            'phone', 'tablet' => 'phone',
            'camera' => 'camera',
            'networking' => 'router',
            'appliance' => 'appliance',
            default => 'generic',
        };
    }

    public static function money(float|int|string $amount): string
    {
        return \App\Support\Money::format((float) $amount);
    }
}
