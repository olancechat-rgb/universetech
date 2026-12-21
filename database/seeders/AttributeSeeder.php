<?php

namespace Database\Seeders;

use App\Models\Attribute;
use App\Models\AttributeValue;
use App\Models\Product;
use Illuminate\Database\Seeder;

class AttributeSeeder extends Seeder
{
    public function run(): void
    {
        $definitions = [
            'Color' => ['type' => 'color', 'values' => [
                ['White', '#ffffff'], ['Black', '#101418'], ['Gray', '#9aa1a8'], ['Silver', '#d7dce2'],
                ['Blue', '#1a6ee0'], ['Green', '#3f9e5f'], ['Pink', '#f7c8d8'], ['Red', '#d13438'],
            ]],
            'Size' => ['type' => 'pill', 'values' => [
                ['S', null], ['M', null], ['L', null], ['XL', null], ['XXL', null], ['XXXL', null],
            ]],
            'RAM' => ['type' => 'pill', 'values' => [
                ['4GB', null], ['8GB', null], ['12GB', null], ['16GB', null], ['32GB', null],
            ]],
            'Storage' => ['type' => 'pill', 'values' => [
                ['256GB', null], ['512GB', null], ['1TB', null], ['2TB', null],
            ]],
        ];

        $bySlug = [];
        foreach ($definitions as $name => $def) {
            $attribute = Attribute::query()->updateOrCreate(
                ['slug' => \Illuminate\Support\Str::slug($name)],
                ['name' => $name, 'input_type' => $def['type'], 'is_active' => true],
            );
            $bySlug[$name] = $attribute;
            foreach ($def['values'] as $i => [$label, $swatch]) {
                AttributeValue::query()->updateOrCreate(
                    ['attribute_id' => $attribute->id, 'label' => $label],
                    ['swatch' => $swatch, 'position' => $i + 1],
                );
            }
        }

        // ---- assignments ----
        $valueIds = fn (string $attrName, array $labels) => AttributeValue::query()
            ->where('attribute_id', $bySlug[$attrName]->id)->whereIn('label', $labels)->pluck('id');

        // the admin-created demo laptop (Walton Tamarind H54) gets RAM + Storage options
        $laptop = Product::query()->where('slug', 'walton-tamarind-h54-core-i5')->first();
        if ($laptop) {
            $laptop->attributeValues()->syncWithoutDetaching(
                $valueIds('RAM', ['8GB', '16GB'])->merge($valueIds('Storage', ['256GB', '512GB']))->all(),
            );
        }

        // laptops in general: RAM 8/16 + Storage 512
        Product::query()->active()->whereHas('category', fn ($q) => $q->where('slug', 'laptop'))
            ->whereNull('old_price')->limit(6)->get()
            ->each(function (Product $product) use ($valueIds) {
                $product->attributeValues()->syncWithoutDetaching(
                    $valueIds('RAM', ['8GB', '16GB'])->merge($valueIds('Storage', ['512GB', '1TB']))->all(),
                );
            });

        // phones get colors
        Product::query()->active()->whereHas('category', fn ($q) => $q->where('slug', 'phone'))
            ->limit(4)->get()
            ->each(function (Product $product) use ($valueIds) {
                $product->attributeValues()->syncWithoutDetaching(
                    $valueIds('Color', ['Black', 'Blue', 'Green'])->all(),
                );
            });
    }
}
