<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    /** The 18 top-level categories of the template's category bar, in nav order. */
    public const TOP_LEVEL = [
        'Appliance',
        'Desktop',
        'Laptop',
        'Component',
        'Monitor',
        'Power',
        'Phone',
        'Tablet',
        'Office Equipment',
        'Camera',
        'Security',
        'Networking',
        'Software',
        'Server & Storage',
        'Accessories',
        'Gadget',
        'Gaming',
        'Lifestyle',
    ];

    public function run(): void
    {
        foreach (self::TOP_LEVEL as $position => $name) {
            Category::query()->updateOrCreate(
                ['slug' => \Illuminate\Support\Str::slug($name)],
                ['name' => $name, 'parent_id' => null, 'position' => $position + 1, 'is_active' => true],
            );
        }
    }
}
