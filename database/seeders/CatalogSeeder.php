<?php

namespace Database\Seeders;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductSpec;
use App\Models\ProductVendorStock;
use App\Models\Review;
use App\Models\Role;
use App\Models\SpecGroup;
use App\Models\User;
use App\Models\Vendor;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class CatalogSeeder extends Seeder
{
    /** @var \App\Models\Vendor[] */
    private array $hubs = [];

    /** Deterministic pseudo-random so reseeds stay stable. */
    private function rand(int $min, int $max): int
    {
        static $seeded = false;
        if (! $seeded) { mt_srand(20261221); $seeded = true; }

        return mt_rand($min, $max);
    }

    public function run(): void
    {
        $this->seedSpecGroups();
        $this->seedBrands();
        $this->seedSubcategories();
        $this->seedHubs();
        $this->seedProducts();
        $this->seedReviews();
    }

    private function seedSpecGroups(): void
    {
        $groups = [
            'Processor', 'Memory', 'Storage', 'Display', 'Graphics',
            'Connectivity', 'Physical', 'Power', 'Audio', 'Input', 'General',
        ];
        foreach ($groups as $i => $name) {
            SpecGroup::query()->updateOrCreate(['name' => $name], ['position' => $i + 1]);
        }
    }

    private function seedBrands(): void
    {
        $brands = [
            'Intel', 'AMD', 'Asus', 'Lenovo', 'HP', 'Dell', 'Acer', 'MSI',
            'Gigabyte', 'Logitech', 'Samsung', 'Walton', 'Apple', 'Xiaomi',
            'Razer', 'SteelSeries', 'Corsair', 'TP-Link', 'Canon', 'Epson',
            'Hikvision', 'APC', 'GameSir', 'Havit', 'Lian Li', 'LG', 'BenQ',
        ];
        foreach ($brands as $name) {
            Brand::query()->updateOrCreate(['slug' => Str::slug($name)], ['name' => $name, 'is_active' => true]);
        }
    }

    private function seedSubcategories(): void
    {
        $component = Category::query()->where('slug', 'component')->firstOrFail();
        $subs = [
            'Processor', 'Motherboard', 'RAM', 'Storage', 'Graphics Card',
            'Power Supply', 'Casing', 'CPU Cooler',
        ];
        foreach ($subs as $i => $name) {
            Category::query()->updateOrCreate(
                ['slug' => Str::slug($name)],
                ['name' => $name, 'parent_id' => $component->id, 'position' => $i + 1, 'is_active' => true],
            );
        }
    }

    private function seedHubs(): void
    {
        $vendorRole = Role::query()->where('key', 'vendor')->firstOrFail();

        $hubs = [
            ['Universe Hub — Dhanmondi', 'Dhaka', 'Dhaka', 'Dhanmondi'],
            ['Universe Hub — Agrabad', 'Chattogram', 'Chattogram', 'Agrabad'],
            ['Universe Hub — Zindabazar', 'Sylhet', 'Sylhet', 'Zindabazar'],
        ];

        foreach ($hubs as [$shop, $division, $city, $area]) {
            $email = Str::slug(Str::before($shop, '—')).'.'.Str::slug($city).'@universetech.com';
            $user = User::query()->updateOrCreate(
                ['email' => $email],
                [
                    'name' => 'Owner of '.$shop,
                    'password' => \Hash::make('Hub1234!x'),
                    'role_id' => $vendorRole->id,
                    'phone' => '017'.$this->rand(10000000, 99999999),
                    'email_verified_at' => now(),
                ],
            );

            $vendor = Vendor::query()->updateOrCreate(
                ['slug' => Str::slug($shop)],
                [
                    'user_id' => $user->id,
                    'shop_name' => $shop,
                    'division' => $division,
                    'city' => $city,
                    'area' => $area,
                    'address' => 'Universe Tech partner hub, '.$area.', '.$city,
                    'phone' => '02'.$this->rand(1000000, 9999999),
                    'email' => $email,
                    'status' => Vendor::STATUS_APPROVED,
                    'approved_at' => now(),
                ],
            );
            $this->hubs[] = $vendor;
        }
    }

    private function product(string $categorySlug, string $name, float $price, ?float $old, string $brand, array $specs, bool $featured = false): void
    {
        // Slugs are globally unique (top-level and Component subcategories never collide)
        $category = Category::query()->where('slug', $categorySlug)->first();

        if (! $category) {
            return; // unknown category — skip silently
        }

        $short = collect($specs)->take(3)->map(fn ($s) => $s[2])->implode(' · ');
        $brandId = Brand::query()->where('slug', Str::slug($brand))->value('id');

        $product = Product::query()->updateOrCreate(
            ['slug' => Str::slug($name)],
            [
                'category_id' => $category->id,
                'brand_id' => $brandId,
                'name' => $name,
                'model_number' => 'UT-'.$this->rand(100000, 999999),
                'short_description' => $short,
                'description' => "The {$name} is part of the Universe Tech catalog — checked by our engineers, "
                    ."carrying warranty from your nearest Universe Tech hub. Visit any hub or order online "
                    ."with fast delivery across Bangladesh.",
                'price' => $price,
                'old_price' => $old,
                'warranty_months' => 12,
                'is_active' => true,
                'is_featured' => $featured,
            ],
        );

        ProductSpec::query()->where('product_id', $product->id)->delete();
        foreach ($specs as $i => [$group, $label, $value]) {
            $groupId = SpecGroup::query()->where('name', $group)->value('id');
            ProductSpec::query()->create([
                'product_id' => $product->id,
                'spec_group_id' => $groupId,
                'label' => $label,
                'value' => $value,
                'position' => $i + 1,
            ]);
        }

        // Stock at 1-3 approved hubs (some products intentionally out of stock)
        $hubCount = $this->rand(1, 3);
        $chosen = array_slice($this->hubs, 0, $hubCount);
        foreach ($chosen as $hub) {
            ProductVendorStock::query()->updateOrCreate(
                ['product_id' => $product->id, 'vendor_id' => $hub->id, 'variant_id' => null],
                [
                    'quantity' => $this->rand(0, 18),
                    'warranty_months' => $this->rand(12, 36),
                    'is_active' => true,
                ],
            );
        }
    }

    private function seedProducts(): void
    {
        $laptops = [
            // name, price, old, brand, cpu, ram, storage, display, extra
            ['Asus VivoBook 15 X1504VA Core i5 13th Gen', 72500, 76000, 'Asus', 'Core i5-1335U', '8GB DDR4', '512GB NVMe SSD', '15.6" FHD 60Hz'],
            ['Asus VivoBook 16 X1605VA Core i5 13th Gen', 84900, null, 'Asus', 'Core i5-1335U', '16GB DDR4', '512GB NVMe SSD', '16" FHD+ 60Hz'],
            ['Asus TUF Gaming F15 FX507ZV4 RTX 4060', 152000, 162000, 'Asus', 'Core i5-12500H', '16GB DDR5', '512GB NVMe SSD', '15.6" FHD 144Hz'],
            ['Asus ROG Strix G16 G614JVR RTX 4070', 219000, null, 'Asus', 'Core i7-13650HX', '16GB DDR5', '1TB NVMe SSD', '16" QHD+ 165Hz'],
            ['Asus Zenbook 14 OLED UX3405MA Core Ultra 5', 119000, null, 'Asus', 'Core Ultra 5 125H', '16GB LPDDR5', '512GB NVMe SSD', '14" 3K OLED 120Hz'],
            ['Lenovo IdeaPad Slim 3 15ABR8 Ryzen 5', 64900, 68900, 'Lenovo', 'Ryzen 5 7520U', '8GB LPDDR5', '512GB NVMe SSD', '15.6" FHD 60Hz'],
            ['Lenovo IdeaPad Slim 5 14IRL8 Core i5 13th Gen', 92000, null, 'Lenovo', 'Core i5-13420H', '16GB DDR4', '512GB NVMe SSD', '14" WUXGA 60Hz'],
            ['Lenovo LOQ 15IRX9 RTX 4050', 128500, 135000, 'Lenovo', 'Core i5-13450HX', '16GB DDR5', '512GB NVMe SSD', '15.6" FHD 144Hz'],
            ['Lenovo Legion Pro 5 RTX 4070', 205000, null, 'Lenovo', 'Ryzen 7 7840HX', '16GB DDR5', '1TB NVMe SSD', '16" WQXGA 165Hz'],
            ['Lenovo ThinkPad E14 Gen 6 Core i5', 105000, null, 'Lenovo', 'Core i5-1335U', '16GB DDR4', '512GB NVMe SSD', '14" WUXGA 60Hz'],
            ['HP 15s-fq5xxx Core i3 12th Gen', 52400, 55900, 'HP', 'Core i3-1215U', '8GB DDR4', '256GB NVMe SSD', '15.6" FHD 60Hz'],
            ['HP Pavilion 15-eg3xxx Core i5 12th Gen', 98500, null, 'HP', 'Core i5-1240P', '16GB DDR4', '512GB NVMe SSD', '15.6" FHD 60Hz'],
            ['HP Victus 15-fa2xxx RTX 3050', 109000, 115000, 'HP', 'Core i5-12450H', '16GB DDR4', '512GB NVMe SSD', '15.6" FHD 144Hz'],
            ['HP Omen 16-RTX 4070', 212000, null, 'HP', 'Core i7-13700HX', '16GB DDR5', '1TB NVMe SSD', '16.1" QHD 165Hz'],
            ['Dell Inspiron 15 3520 Core i5 12th Gen', 75000, null, 'Dell', 'Core i5-1235U', '8GB DDR4', '512GB NVMe SSD', '15.6" FHD 120Hz'],
            ['Dell Inspiron 14 5430 Core i7 13th Gen', 118000, 124000, 'Dell', 'Core i7-1355U', '16GB DDR4', '1TB NVMe SSD', '14" FHD+ 60Hz'],
            ['Dell Latitude 5440 Core i5 13th Gen', 102000, null, 'Dell', 'Core i5-1345U', '16GB DDR4', '512GB NVMe SSD', '14" FHD 60Hz'],
            ['Dell G15 5530 RTX 4050', 132000, null, 'Dell', 'Core i5-13450HX', '16GB DDR5', '512GB NVMe SSD', '15.6" FHD 120Hz'],
            ['Dell Alienware m16 RTX 4080', 349000, null, 'Dell', 'Core i9-13900HX', '32GB DDR5', '2TB NVMe SSD', '16" QHD+ 240Hz'],
            ['Acer Aspire 5 A515-58M Core i5 13th Gen', 89500, null, 'Acer', 'Core i5-13420H', '16GB DDR4', '512GB NVMe SSD', '15.6" FHD 60Hz'],
            ['Acer Aspire Vero 15 Core i7 13th Gen', 124000, 129900, 'Acer', 'Core i7-1355U', '16GB DDR4', '1TB NVMe SSD', '15.6" FHD 60Hz'],
            ['Acer Nitro V 15 RTX 4050', 116000, null, 'Acer', 'Core i5-13420H', '16GB DDR5', '512GB NVMe SSD', '15.6" FHD 144Hz'],
            ['Acer Predator Helios Neo 16 RTX 4060', 178000, null, 'Acer', 'Core i7-13650HX', '16GB DDR5', '1TB NVMe SSD', '16" WQXGA 165Hz'],
            ['MSI Modern 14 C13M Core i5 13th Gen', 66500, 69900, 'MSI', 'Core i5-1335U', '8GB DDR4', '512GB NVMe SSD', '14" FHD 60Hz'],
            ['MSI Thin 15 B13UC RTX 2050', 89000, null, 'MSI', 'Core i5-13420H', '16GB DDR4', '512GB NVMe SSD', '15.6" FHD 144Hz'],
            ['MSI Katana 15 B13V RTX 4060', 149000, 155000, 'MSI', 'Core i7-13620H', '16GB DDR5', '1TB NVMe SSD', '15.6" FHD 144Hz'],
            ['MSI Raider GE78 HX RTX 4080', 365000, null, 'MSI', 'Core i9-13980HX', '32GB DDR5', '2TB NVMe SSD', '17" QHD+ 240Hz'],
            ['Apple MacBook Air M2 8GB 256GB', 118000, 124900, 'Apple', 'Apple M2 8-core', '8GB Unified', '256GB SSD', '13.6" Liquid Retina'],
            ['Apple MacBook Air M3 16GB 512GB', 172000, null, 'Apple', 'Apple M3 10-core', '16GB Unified', '512GB SSD', '15.3" Liquid Retina'],
            ['Apple MacBook Pro 14 M3 Pro', 265000, null, 'Apple', 'Apple M3 Pro 11-core', '18GB Unified', '512GB SSD', '14.2" Liquid Retina XDR'],
            ['Gigabyte Aorus 15 BMF RTX 4050', 125000, null, 'Gigabyte', 'Core i5-13500H', '16GB DDR5', '512GB NVMe SSD', '15.6" FHD 144Hz'],
            ['Gigabyte G5 KF RTX 4060', 138000, 142000, 'Gigabyte', 'Core i5-12500H', '16GB DDR4', '512GB NVMe SSD', '15.6" FHD 144Hz'],
            ['Samsung Galaxy Book4 15 Core i5', 96500, null, 'Samsung', 'Core i5-1335U', '8GB DDR4', '256GB NVMe SSD', '15.6" FHD 60Hz'],
            ['Xiaomi RedmiBook 15 Ryzen 5', 58900, 62900, 'Xiaomi', 'Ryzen 5 5500U', '8GB DDR4', '512GB NVMe SSD', '15.6" FHD 60Hz'],
            ['Walton Tamarind H54 Core i5', 59900, null, 'Walton', 'Core i5-1135G7', '8GB DDR4', '512GB NVMe SSD', '15.6" FHD 60Hz'],
            ['MSI Cyborg 15 RTX 4050', 121000, null, 'MSI', 'Core i5-13420H', '16GB DDR5', '512GB NVMe SSD', '15.6" FHD 144Hz'],
        ];

        foreach ($laptops as $i => [$name, $price, $old, $brand, $cpu, $ram, $storage, $display]) {
            $this->product('laptop', $name, $price, $old, $brand, [
                ['Processor', 'Processor', $cpu],
                ['Memory', 'RAM', $ram],
                ['Storage', 'Storage', $storage],
                ['Display', 'Display', $display],
                ['General', 'Operating System', str_contains($name, 'MacBook') ? 'macOS' : 'Windows 11 Home'],
            ], $i % 7 === 0);
        }

        $desktops = [
            ['Universe Entry PC Core i3 12th Gen', 38500, null, 'Intel', 'Core i3-12100F', '8GB DDR4', '256GB NVMe SSD', 'Intel UHD 730'],
            ['Universe Office PC Ryzen 5 5600G', 56000, 59900, 'AMD', 'Ryzen 5 5600G', '16GB DDR4', '512GB NVMe SSD', 'Radeon Vega 7'],
            ['Universe Gaming PC Core i5 RTX 3050', 95000, 99000, 'Intel', 'Core i5-12400F', '16GB DDR4', '512GB NVMe SSD', 'RTX 3050 8GB'],
            ['Universe Creator PC Ryzen 7 RTX 4060', 145000, null, 'AMD', 'Ryzen 7 7700', '32GB DDR5', '1TB NVMe SSD', 'RTX 4060 8GB'],
            ['Universe Streaming PC Core i5 14400F', 128000, null, 'Intel', 'Core i5-14400F', '32GB DDR5', '1TB NVMe SSD', 'RTX 4060 Ti 16GB'],
            ['HP ProDesk 400 G9 Micro Core i3', 58000, null, 'HP', 'Core i3-12100T', '8GB DDR4', '256GB NVMe SSD', 'Intel UHD 730'],
            ['Dell OptiPlex 7010 SFF Core i5 13th Gen', 88000, 92000, 'Dell', 'Core i5-13500', '8GB DDR4', '256GB NVMe SSD', 'Intel UHD 770'],
            ['Lenovo ThinkCentre M70q Tiny Core i5', 72000, null, 'Lenovo', 'Core i5-12400T', '16GB DDR4', '512GB NVMe SSD', 'Intel UHD 730'],
            ['Apple Mac Mini M2 8GB 256GB', 118000, null, 'Apple', 'Apple M2 8-core', '8GB Unified', '256GB SSD', '10-core GPU'],
            ['MSI Cubi 5 Mini PC Core i5', 66500, null, 'MSI', 'Core i5-1155G7', '8GB DDR4', '256GB NVMe SSD', 'Iris Xe'],
            ['Universe Home PC Ryzen 3 5300G', 42500, 45900, 'AMD', 'Ryzen 3 5300G', '8GB DDR4', '256GB NVMe SSD', 'Radeon Vega 6'],
            ['Universe Pro Workstation Ryzen 9 RTX 4070', 235000, null, 'AMD', 'Ryzen 9 7900X', '64GB DDR5', '2TB NVMe SSD', 'RTX 4070 12GB'],
        ];

        foreach ($desktops as $i => [$name, $price, $old, $brand, $cpu, $ram, $storage, $gpu]) {
            $this->product('desktop', $name, $price, $old, $brand, [
                ['Processor', 'Processor', $cpu],
                ['Memory', 'RAM', $ram],
                ['Storage', 'Storage', $storage],
                ['Graphics', 'Graphics', $gpu],
            ], $i === 2);
        }

        $monitors = [
            ['Dell SE2222H 22" FHD 75Hz', 13500, null, 'Dell', '21.45" VA', '1920×1080', '75Hz', 'HDMI + VGA'],
            ['Dell S2421HN 24" FHD IPS', 19500, 21500, 'Dell', '24" IPS', '1920×1080', '60Hz', '2× HDMI'],
            ['Dell S2721D 27" QHD IPS', 34500, null, 'Dell', '27" IPS', '2560×1440', '60Hz', 'HDMI + DP'],
            ['LG 22MK400H 22" FHD', 12400, null, 'LG', '21.5" TN', '1920×1080', '75Hz', 'HDMI + VGA'],
            ['LG 27UL500 27" 4K UHD IPS', 42500, 45900, 'LG', '27" IPS', '3840×2160', '60Hz', '2× HDMI + DP'],
            ['Samsung LS24R350 24" FHD', 17800, null, 'Samsung', '24" IPS', '1920×1080', '75Hz', 'HDMI + D-Sub'],
            ['Samsung Odyssey G5 27" QHD 165Hz', 46900, null, 'Samsung', '27" VA', '2560×1440', '165Hz', 'HDMI 2.0 + DP 1.4'],
            ['BenQ GW2480 24" FHD IPS', 18900, 20400, 'BenQ', '24" IPS', '1920×1080', '60Hz', 'HDMI + VGA + DP'],
            ['BenQ MOBIUZ EX2510 25" FHD 144Hz', 31500, null, 'BenQ', '25" IPS', '1920×1080', '144Hz', '2× HDMI + DP'],
            ['Asus VA24EHE 24" FHD IPS', 17900, null, 'Asus', '23.8" IPS', '1920×1080', '75Hz', 'HDMI + VGA + DP'],
            ['Asus TUF VG249Q 24" FHD 144Hz', 27500, 29500, 'Asus', '23.8" IPS', '1920×1080', '144Hz', '2× HDMI + DP'],
            ['Asus ROG Swift PG279Q 27" QHD 165Hz', 68000, null, 'Asus', '27" IPS', '2560×1440', '165Hz', 'HDMI + DP'],
            ['MSI PRO MP251 25" FHD 100Hz', 16500, null, 'MSI', '25" IPS', '1920×1080', '100Hz', 'HDMI + DP + VGA'],
            ['Gigabyte G24F 24" FHD 165Hz', 23500, null, 'Gigabyte', '24" IPS', '1920×1080', '165Hz', '2× HDMI + DP'],
            ['MSI MAG 274QRF 27" QHD 180Hz', 44900, 47900, 'MSI', '27" Rapid IPS', '2560×1440', '180Hz', '2× HDMI + DP'],
            ['Walton WM24G1 24" FHD', 14200, null, 'Walton', '23.8" IPS', '1920×1080', '75Hz', 'HDMI + VGA'],
        ];

        foreach ($monitors as $i => [$name, $price, $old, $brand, $panel, $res, $hz, $ports]) {
            $this->product('monitor', $name, $price, $old, $brand, [
                ['Display', 'Panel', $panel],
                ['Display', 'Resolution', $res],
                ['Display', 'Refresh Rate', $hz],
                ['Connectivity', 'Ports', $ports],
            ], $i === 6);
        }

        $cpus = [
            ['Intel Core i3-12100F', 8900, null, 'Intel', '4C/8T', '4.3GHz Boost', '58W', 'LGA1700'],
            ['Intel Core i5-12400F', 14200, null, 'Intel', '6C/12T', '4.4GHz Boost', '65W', 'LGA1700'],
            ['Intel Core i5-13400F', 19400, 20900, 'Intel', '10C/16T', '4.6GHz Boost', '65W', 'LGA1700'],
            ['Intel Core i7-13700F', 33500, null, 'Intel', '16C/24T', '5.2GHz Boost', '65W', 'LGA1700'],
            ['Intel Core i9-13900KF', 58000, null, 'Intel', '24C/32T', '5.8GHz Boost', '125W', 'LGA1700'],
            ['Intel Core i5-14400F', 21200, null, 'Intel', '10C/16T', '4.7GHz Boost', '65W', 'LGA1700'],
            ['AMD Ryzen 5 5600', 13900, null, 'AMD', '6C/12T', '4.4GHz Boost', '65W', 'AM4'],
            ['AMD Ryzen 5 5600G', 16500, 17900, 'AMD', '6C/12T', '4.4GHz Boost', '65W', 'AM4'],
            ['AMD Ryzen 7 5700X', 21500, null, 'AMD', '8C/16T', '4.6GHz Boost', '65W', 'AM4'],
            ['AMD Ryzen 5 7600', 26900, null, 'AMD', '6C/12T', '5.1GHz Boost', '65W', 'AM5'],
            ['AMD Ryzen 7 7700X', 38500, 41000, 'AMD', '8C/16T', '5.4GHz Boost', '105W', 'AM5'],
            ['AMD Ryzen 9 7900X', 52000, null, 'AMD', '12C/24T', '5.6GHz Boost', '170W', 'AM5'],
        ];

        foreach ($cpus as $i => [$name, $price, $old, $brand, $cores, $boost, $tdp, $socket]) {
            $this->product('processor', $name, $price, $old, $brand, [
                ['Processor', 'Cores / Threads', $cores],
                ['Processor', 'Boost Clock', $boost],
                ['Power', 'TDP', $tdp],
                ['General', 'Socket', $socket],
            ], $i === 1);
        }

        $gpus = [
            ['Asus Dual RTX 3050 8GB OC', 26500, 28900, 'Asus', 'RTX 3050', '8GB GDDR6', '1807MHz Boost', '1× HDMI, 1× DP'],
            ['Gigabyte RTX 4060 Eagle OC 8GB', 42500, null, 'Gigabyte', 'RTX 4060', '8GB GDDR6', '2460MHz Boost', '2× HDMI, 2× DP'],
            ['MSI RTX 4060 Ti Ventus 2X 16GB', 62900, null, 'MSI', 'RTX 4060 Ti', '16GB GDDR6', '2535MHz Boost', '1× HDMI, 3× DP'],
            ['Asus TUF RTX 4070 Super 12GB', 89900, 94500, 'Asus', 'RTX 4070 Super', '12GB GDDR6X', '2640MHz Boost', '3× DP, 1× HDMI'],
            ['Sapphire Pulse RX 7600 8GB', 34500, null, 'AMD', 'RX 7600', '8GB GDDR6', '2655MHz Boost', '3× DP, 1× HDMI'],
            ['MSI RX 7800 XT Gaming Trio 16GB', 84500, null, 'AMD', 'RX 7800 XT', '16GB GDDR6', '2430MHz Boost', '3× DP, 1× HDMI'],
            ['Gigabyte RTX 4080 Super Gaming OC 16GB', 159000, null, 'Gigabyte', 'RTX 4080 Super', '16GB GDDR6X', '2550MHz Boost', '3× DP, 1× HDMI'],
            ['Asus ROG RTX 4090 Strix 24GB', 289000, 299000, 'Asus', 'RTX 4090', '24GB GDDR6X', '2520MHz Boost', '3× DP, 1× HDMI'],
            ['Intel Arc A750 Challenger 8GB', 24500, null, 'Intel', 'Arc A750', '8GB GDDR6', '2050MHz', '3× DP, 1× HDMI'],
            ['Gigabyte RTX 4060 Windforce 8GB', 41500, 43900, 'Gigabyte', 'RTX 4060', '8GB GDDR6', '2460MHz Boost', '2× HDMI, 2× DP'],
        ];

        foreach ($gpus as $i => [$name, $price, $old, $brand, $chip, $vram, $clock, $ports]) {
            $this->product('graphics-card', $name, $price, $old, $brand, [
                ['Graphics', 'GPU', $chip],
                ['Graphics', 'VRAM', $vram],
                ['Graphics', 'Clock', $clock],
                ['Connectivity', 'Ports', $ports],
            ], $i === 3);
        }

        $rams = [
            ['Corsair Vengeance LPX 8GB DDR4 3200', 2450, null, 'Corsair', '8GB', 'DDR4', '3200MHz', 'CL16'],
            ['Corsair Vengeance LPX 16GB DDR4 3200', 4650, 4990, 'Corsair', '16GB', 'DDR4', '3200MHz', 'CL16'],
            ['Gigabyte Aorus 16GB DDR4 3600 RGB', 5950, null, 'Gigabyte', '16GB', 'DDR4', '3600MHz', 'CL18'],
            ['Kingston Fury Beast 32GB DDR4 3200', 8900, null, 'Corsair', '32GB (2×16GB)', 'DDR4', '3200MHz', 'CL16'],
            ['Corsair Vengeance 32GB DDR5 6000', 12900, null, 'Corsair', '32GB (2×16GB)', 'DDR5', '6000MHz', 'CL30'],
            ['Gigabyte Aorus 32GB DDR5 6000 RGB', 14500, 15900, 'Gigabyte', '32GB (2×16GB)', 'DDR5', '6000MHz', 'CL30'],
            ['Kingston Fury Beast 64GB DDR5 5600', 24500, null, 'Corsair', '64GB (2×32GB)', 'DDR5', '5600MHz', 'CL40'],
            ['Walton 8GB DDR4 2666', 1850, null, 'Walton', '8GB', 'DDR4', '2666MHz', 'CL19'],
            ['Corsair Dominator 64GB DDR5 6400 RGB', 31900, null, 'Corsair', '64GB (2×32GB)', 'DDR5', '6400MHz', 'CL32'],
            ['Gigabyte 16GB DDR5 5600', 6250, null, 'Gigabyte', '16GB', 'DDR5', '5600MHz', 'CL36'],
        ];

        foreach ($rams as $i => [$name, $price, $old, $brand, $cap, $type, $speed, $cas]) {
            $this->product('ram', $name, $price, $old, $brand, [
                ['Memory', 'Capacity', $cap],
                ['Memory', 'Type', $type],
                ['Memory', 'Speed', $speed],
                ['Memory', 'Latency', $cas],
            ], $i === 4);
        }

        $storages = [
            ['WD Blue 500GB SATA SSD', 4250, null, 'Corsair', '500GB', 'SATA III', '560MB/s Read', '2.5-inch'],
            ['Kingston NV2 1TB NVMe Gen4', 7900, 8500, 'Corsair', '1TB', 'NVMe PCIe 4.0', '3500MB/s Read', 'M.2 2280'],
            ['Samsung 980 Pro 1TB NVMe Gen4', 11200, null, 'Samsung', '1TB', 'NVMe PCIe 4.0', '7000MB/s Read', 'M.2 2280'],
            ['Samsung 990 Pro 2TB NVMe Gen4', 22900, 23900, 'Samsung', '2TB', 'NVMe PCIe 4.0', '7450MB/s Read', 'M.2 2280'],
            ['WD Black SN850X 2TB NVMe Gen4', 21500, null, 'Corsair', '2TB', 'NVMe PCIe 4.0', '7300MB/s Read', 'M.2 2280'],
            ['Seagate Barracuda 2TB HDD', 5900, null, 'Corsair', '2TB', 'SATA III', '7200RPM', '3.5-inch'],
            ['WD Purple 4TB Surveillance HDD', 12900, null, 'Corsair', '4TB', 'SATA III', '5640RPM', '3.5-inch'],
            ['Samsung 870 EVO 1TB SATA SSD', 8900, null, 'Samsung', '1TB', 'SATA III', '560MB/s Read', '2.5-inch'],
            ['Kingston NV3 2TB NVMe Gen4', 13900, null, 'Corsair', '2TB', 'NVMe PCIe 4.0', '6000MB/s Read', 'M.2 2280'],
            ['Crucial P3 Plus 4TB NVMe', 27500, 28900, 'Corsair', '4TB', 'NVMe PCIe 4.0', '5000MB/s Read', 'M.2 2280'],
            ['WD Blue 1TB SATA SSD', 6450, null, 'Corsair', '1TB', 'SATA III', '560MB/s Read', '2.5-inch'],
            ['Seagate IronWolf 8TB NAS HDD', 26900, null, 'Corsair', '8TB', 'SATA III', '7200RPM', '3.5-inch'],
        ];

        foreach ($storages as $i => [$name, $price, $old, $brand, $cap, $type, $speed, $form]) {
            $this->product('storage', $name, $price, $old, $brand, [
                ['Storage', 'Capacity', $cap],
                ['Storage', 'Interface', $type],
                ['Storage', 'Performance', $speed],
                ['Physical', 'Form Factor', $form],
            ], $i === 2);
        }

        $motherboards = [
            ['Asus PRIME H610M-E D4', 11900, null, 'Asus', 'H610', 'LGA1700', 'DDR4', 'mATX'],
            ['MSI PRO B760M-A WiFi DDR4', 17900, 19200, 'MSI', 'B760', 'LGA1700', 'DDR4', 'mATX'],
            ['Asus TUF Gaming B650M-Plus WiFi', 21500, null, 'Asus', 'B650', 'AM5', 'DDR5', 'mATX'],
            ['Gigabyte B650 AORUS Elite AX', 26400, null, 'Gigabyte', 'B650', 'AM5', 'DDR5', 'ATX'],
            ['MSI MAG B550 Tomahawk', 19500, null, 'MSI', 'B550', 'AM4', 'DDR4', 'ATX'],
            ['Asus ROG STRIX Z790-E Gaming', 52900, 55900, 'Asus', 'Z790', 'LGA1700', 'DDR5', 'ATX'],
            ['Gigabyte A520M K V2', 6900, null, 'Gigabyte', 'A520', 'AM4', 'DDR4', 'mATX'],
            ['MSI PRO H610M-B DDR4', 9450, null, 'MSI', 'H610', 'LGA1700', 'DDR4', 'mATX'],
        ];

        foreach ($motherboards as $i => [$name, $price, $old, $brand, $chipset, $socket, $ram, $form]) {
            $this->product('motherboard', $name, $price, $old, $brand, [
                ['General', 'Chipset', $chipset],
                ['General', 'Socket', $socket],
                ['Memory', 'RAM Support', $ram],
                ['Physical', 'Form Factor', $form],
            ], $i === 3);
        }

        $psus = [
            ['Corsair CV550 550W Bronze', 6200, null, 'Corsair', '550W', '80+ Bronze', 'Non-modular', '120mm Fan'],
            ['Cooler Master MWE 650 V2 Bronze', 7900, 8400, 'Corsair', '650W', '80+ Bronze', 'Non-modular', '120mm Fan'],
            ['Corsair RM650e 650W Gold Modular', 11200, null, 'Corsair', '650W', '80+ Gold', 'Fully modular', '140mm Fan'],
            ['Thermaltake Toughpower GX2 750W', 10900, null, 'Corsair', '750W', '80+ Gold', 'Non-modular', '140mm Fan'],
            ['Corsair RM850x 850W Gold', 17900, null, 'Corsair', '850W', '80+ Gold', 'Fully modular', '135mm Fan'],
            ['Seasonic Focus GX-1000 1000W', 22900, 23900, 'Corsair', '1000W', '80+ Gold', 'Fully modular', '135mm Fan'],
        ];

        foreach ($psus as $i => [$name, $price, $old, $brand, $watt, $eff, $mod, $fan]) {
            $this->product('power-supply', $name, $price, $old, $brand, [
                ['Power', 'Output', $watt],
                ['Power', 'Efficiency', $eff],
                ['Power', 'Cables', $mod],
                ['General', 'Cooling', $fan],
            ]);
        }

        $cases = [
            ['Lian Li Lancool 216 Black', 12900, null, 'Lian Li', 'Mid Tower', 'ATX / mATX', '2× 160mm Front', 'Mesh'],
            ['Corsair 4000D Airflow Black', 10900, 11500, 'Corsair', 'Mid Tower', 'ATX / mATX', '1× 120mm Front', 'Mesh'],
            ['MSI MAG Forge 100M', 6450, null, 'MSI', 'Mid Tower', 'ATX / mATX', '1× 120mm Front', 'Tempered Glass'],
            ['Antec NX410 Mid Tower', 5950, null, 'Corsair', 'Mid Tower', 'ATX / mATX', '4× 120mm', 'Tempered Glass'],
            ['Lian Li O11 Dynamic EVO', 23500, null, 'Lian Li', 'Mid Tower', 'ATX / mATX', '3× 120mm Side', 'Dual Chamber Glass'],
        ];

        foreach ($cases as $i => [$name, $price, $old, $brand, $type, $size, $fans, $panel]) {
            $this->product('casing', $name, $price, $old, $brand, [
                ['Physical', 'Type', $type],
                ['Physical', 'Motherboard Support', $size],
                ['General', 'Fan Support', $fans],
                ['Physical', 'Panel', $panel],
            ]);
        }

        $coolers = [
            ['Deepcool AK400 Air Cooler', 4950, null, 'Corsair', 'Air', '120mm', '220W TDP', 'AM4/AM5/LGA1700'],
            ['Deepcool AK620 Dual Tower', 8900, 9500, 'Corsair', 'Air', '2× 120mm', '260W TDP', 'AM4/AM5/LGA1700'],
            ['Corsair H100i Elite Capellix AIO 240mm', 16900, null, 'Corsair', 'Liquid AIO', '240mm', '240W TDP', 'AM4/AM5/LGA1700'],
            ['Arctic Liquid Freezer III 360', 18500, null, 'Corsair', 'Liquid AIO', '360mm', '350W TDP', 'AM4/AM5/LGA1700'],
        ];

        foreach ($coolers as $i => [$name, $price, $old, $brand, $type, $size, $tdp, $sockets]) {
            $this->product('cpu-cooler', $name, $price, $old, $brand, [
                ['General', 'Type', $type],
                ['General', 'Size', $size],
                ['Power', 'Cooling Capacity', $tdp],
                ['General', 'Sockets', $sockets],
            ]);
        }

        $phones = [
            ['Samsung Galaxy A15 6GB 128GB', 18999, 19999, 'Samsung', '6.5" AMOLED', 'Helio G81', '5000mAh', '50MP OIS'],
            ['Samsung Galaxy A35 8GB 256GB', 36999, null, 'Samsung', '6.6" Super AMOLED', 'Exynos 1380', '5000mAh', '50MP OIS'],
            ['Samsung Galaxy S24 8GB 256GB', 89999, 94999, 'Samsung', '6.2" Dynamic AMOLED 2X', 'Exynos 2400', '4000mAh', '50MP + 12MP + 10MP'],
            ['Samsung Galaxy S24 Ultra 12GB 512GB', 164999, null, 'Samsung', '6.8" QHD+ AMOLED', 'Snapdragon 8 Gen 3', '5000mAh', '200MP Quad'],
            ['Xiaomi Redmi Note 13 8GB 256GB', 27999, 28999, 'Xiaomi', '6.67" AMOLED', 'Snapdragon 685', '5100mAh', '108MP'],
            ['Xiaomi Redmi Note 13 Pro 12GB 512GB', 42999, null, 'Xiaomi', '6.67" AMOLED', 'Helio G99', '5100mAh', '200MP OIS'],
            ['Xiaomi 14 12GB 512GB', 99999, null, 'Xiaomi', '6.36" LTPO AMOLED', 'Snapdragon 8 Gen 3', '4610mAh', '50MP Leica Triple'],
            ['Walton Symphony X100 8GB 256GB', 15999, null, 'Walton', '6.8" IPS', 'Helio G99', '5000mAh', '108MP'],
            ['Samsung Galaxy A05s 4GB 128GB', 13999, 14999, 'Samsung', '6.7" PLS', 'Snapdragon 680', '5000mAh', '50MP'],
            ['Xiaomi Poco X6 Pro 12GB 512GB', 46999, null, 'Xiaomi', '6.67" Flow AMOLED', 'Dimensity 8300', '5000mAh', '64MP OIS'],
            ['Apple iPhone 15 128GB', 129900, null, 'Apple', '6.1" Super Retina XDR', 'A16 Bionic', '3349mAh', '48MP Dual'],
            ['Apple iPhone 15 Pro Max 256GB', 189900, 194900, 'Apple', '6.7" Super Retina XDR', 'A17 Pro', '4422mAh', '48MP Triple'],
            ['Samsung Galaxy M15 5G 6GB 128GB', 21999, null, 'Samsung', '6.5" sAMOLED', 'Dimensity 6100+', '6000mAh', '50MP'],
            ['Xiaomi Redmi 13C 6GB 128GB', 16999, 17999, 'Xiaomi', '6.74" IPS', 'Helio G85', '5000mAh', '50MP'],
            ['Walton Primo RX9 8GB 256GB', 18999, null, 'Walton', '6.67" AMOLED', 'Snapdragon 695', '5000mAh', '64MP OIS'],
            ['Samsung Galaxy Z Flip6 256GB', 149999, null, 'Samsung', '6.7" Foldable AMOLED', 'Snapdragon 8 Gen 3', '4000mAh', '50MP Dual'],
        ];

        foreach ($phones as $i => [$name, $price, $old, $brand, $display, $chip, $battery, $cam]) {
            $this->product('phone', $name, $price, $old, $brand, [
                ['Display', 'Display', $display],
                ['Processor', 'Chipset', $chip],
                ['Power', 'Battery', $battery],
                ['General', 'Camera', $cam],
            ], $i === 3);
        }

        $others = [
            // category, name, price, old, brand, specs
            ['gadget', 'Xiaomi Smart Band 8', 3499, 3799, 'Xiaomi', [['Display', 'Display', '1.62" AMOLED'], ['Power', 'Battery', '190mAh 16 days'], ['Physical', 'Water Resistance', '5ATM']]],
            ['gadget', 'Samsung Galaxy Fit3', 6999, null, 'Samsung', [['Display', 'Display', '1.6" AMOLED'], ['Power', 'Battery', '208mAh 13 days'], ['General', 'GPS', 'Built-in']]],
            ['gadget', 'Apple AirPods Pro 2 USB-C', 24900, 25900, 'Apple', [['Audio', 'Driver', 'Custom dynamic driver'], ['Audio', 'ANC', 'Active Noise Cancellation'], ['Power', 'Battery', '6h + 24h case']]],
            ['gadget', 'Xiaomi Pad 6 8GB 256GB', 32999, null, 'Xiaomi', [['Display', 'Display', '11" 144Hz LCD'], ['Processor', 'Chipset', 'Snapdragon 870'], ['Storage', 'Storage', '256GB']]],
            ['tablet', 'Samsung Galaxy Tab S6 Lite 2024', 33999, 35999, 'Samsung', [['Display', 'Display', '10.4" TFT'], ['Processor', 'Chipset', 'Snapdragon 720G'], ['General', 'S Pen', 'Included']]],
            ['tablet', 'Apple iPad 10 64GB WiFi', 38900, null, 'Apple', [['Display', 'Display', '10.9" Liquid Retina'], ['Processor', 'Chipset', 'A14 Bionic'], ['Storage', 'Storage', '64GB']]],
            ['tablet', 'Xiaomi Redmi Pad SE 6GB 128GB', 19999, 21499, 'Xiaomi', [['Display', 'Display', '11" 90Hz'], ['Processor', 'Chipset', 'Snapdragon 680'], ['Power', 'Battery', '8000mAh']]],
            ['networking', 'TP-Link Archer C6 AC1200 Router', 2450, null, 'TP-Link', [['Connectivity', 'Wi-Fi', 'AC1200 Dual Band'], ['Connectivity', 'Ports', '4× LAN Gigabit'], ['General', 'Antennas', '4× External']]],
            ['networking', 'TP-Link Archer AX23 AX1800 Router', 4450, 4750, 'TP-Link', [['Connectivity', 'Wi-Fi', 'AX1800 Wi-Fi 6'], ['Connectivity', 'Ports', '4× LAN Gigabit'], ['General', 'Antennas', '4× High Gain']]],
            ['networking', 'TP-Link TL-SG1008D 8-Port Switch', 1650, null, 'TP-Link', [['Connectivity', 'Ports', '8× Gigabit'], ['General', 'Type', 'Unmanaged'], ['Power', 'Power', 'Green Ethernet']]],
            ['networking', 'TP-Link Deco X20 AX1800 Mesh (2-pack)', 11900, null, 'TP-Link', [['Connectivity', 'Wi-Fi', 'AX1800 Mesh'], ['General', 'Coverage', 'Up to 4000 sq ft'], ['General', 'Units', '2']]],
            ['networking', 'TP-Link TL-WA850RE Range Extender', 1650, 1850, 'TP-Link', [['Connectivity', 'Wi-Fi', 'N300'], ['General', 'Type', 'Wall Plug Extender'], ['Connectivity', 'Ports', '1× Ethernet']]],
            ['office-equipment', 'Canon Pixma G3020 Ink Tank Printer', 16500, 17400, 'Canon', [['General', 'Type', 'Ink Tank All-in-One'], ['General', 'Print Speed', '11 ipm B/W'], ['Connectivity', 'Ports', 'USB + WiFi']]],
            ['office-equipment', 'Epson L3250 Ink Tank Printer', 18900, null, 'Epson', [['General', 'Type', 'Ink Tank All-in-One'], ['General', 'Print Speed', '33 ppm Draft'], ['Connectivity', 'Ports', 'USB + WiFi']]],
            ['office-equipment', 'Canon imageCLASS LBP6030w Laser Printer', 18500, null, 'Canon', [['General', 'Type', 'Mono Laser'], ['General', 'Print Speed', '19 ppm'], ['Connectivity', 'Ports', 'USB + WiFi']]],
            ['office-equipment', 'Epson L8050 A3 Photo Printer', 62900, 65900, 'Epson', [['General', 'Type', 'A3 Ink Tank'], ['General', 'Print Speed', '37 ppm Draft'], ['General', 'Ink', '6-color']]],
            ['office-equipment', 'Brother HL-1210W Laser Printer', 14500, null, 'Canon', [['General', 'Type', 'Mono Laser'], ['General', 'Print Speed', '20 ppm'], ['Connectivity', 'Ports', 'USB + WiFi']]],
            ['office-equipment', 'Canon LiDE 300 Flatbed Scanner', 11900, null, 'Canon', [['General', 'Type', 'Flatbed Scanner'], ['General', 'Resolution', '2400×4800 dpi'], ['Connectivity', 'Ports', 'USB-C']]],
            ['office-equipment', 'Epson DS-410 Document Scanner', 42900, null, 'Epson', [['General', 'Type', 'Sheet-fed Scanner'], ['General', 'Resolution', '600 dpi'], ['General', 'Speed', '26 ppm']]],
            ['office-equipment', 'Walton Multipurpose Copier WMC-330', 32900, 34900, 'Walton', [['General', 'Type', 'Copier + Printer'], ['General', 'Print Speed', '33 ppm'], ['Connectivity', 'Ports', 'USB + LAN']]],
            ['camera', 'Canon EOS 3000D 18-55mm Kit', 38900, 40900, 'Canon', [['General', 'Sensor', '18MP APS-C CMOS'], ['General', 'Video', 'Full HD 1080p'], ['Connectivity', 'Ports', 'WiFi + NFC']]],
            ['camera', 'Canon EOS 2000D 18-55mm Kit', 45900, null, 'Canon', [['General', 'Sensor', '24.1MP APS-C CMOS'], ['General', 'Video', 'Full HD 1080p'], ['Connectivity', 'Ports', 'WiFi + NFC']]],
            ['camera', 'Nikon D3500 18-55mm Kit', 46900, null, 'Canon', [['General', 'Sensor', '24.2MP APS-C CMOS'], ['General', 'Video', 'Full HD 1080p'], ['Power', 'Battery', '1550 shots']]],
            ['camera', 'Canon EOS R50 18-45mm Kit', 89900, 93500, 'Canon', [['General', 'Sensor', '24.2MP APS-C CMOS'], ['General', 'Video', '4K 30p'], ['Connectivity', 'Ports', 'WiFi + Bluetooth']]],
            ['camera', 'GoPro Hero 12 Black', 54900, null, 'Canon', [['General', 'Sensor', '27MP + 5.3K Video'], ['Physical', 'Waterproof', '10m'], ['Power', 'Battery', '1720mAh']]],
            ['camera', 'DJI Osmo Action 4 Standard', 42900, 44900, 'Canon', [['General', 'Sensor', '1/1.3" 4K/120'], ['Physical', 'Waterproof', '18m'], ['Power', 'Battery', '1770mAh']]],
            ['security', 'Hikvision DS-2CE1AD0T-IR 2MP Dome Camera', 1850, null, 'Hikvision', [['General', 'Resolution', '2MP 1080p'], ['General', 'Night Vision', '20m IR'], ['General', 'Type', 'Analog HD Dome']]],
            ['security', 'Hikvision 4-Channel 2MP DVR Kit (2 cams)', 14500, 15900, 'Hikvision', [['General', 'Channels', '4ch DVR + 2× 2MP cams'], ['Storage', 'Storage', '1TB HDD Included'], ['General', 'Night Vision', '20m IR']]],
            ['security', 'Hikvision 8-Channel 5MP IP Kit (4 cams)', 42900, null, 'Hikvision', [['General', 'Channels', '8ch NVR + 4× 5MP cams'], ['Storage', 'Storage', '2TB HDD Included'], ['General', 'Night Vision', '30m IR']]],
            ['security', 'TP-Link VIGI C420 4MP Outdoor Camera', 5950, null, 'TP-Link', [['General', 'Resolution', '4MP'], ['General', 'Night Vision', 'ColorPro 30m'], ['Connectivity', 'Ports', 'PoE + WiFi']]],
            ['security', 'Hikvision DS-2CD1043G2 4MP IP Bullet', 4450, 4750, 'Hikvision', [['General', 'Resolution', '4MP'], ['General', 'Night Vision', '30m IR'], ['Connectivity', 'Ports', 'PoE']]],
            ['security', 'APC Back-UPS 650VA', 5450, null, 'APC', [['Power', 'Capacity', '650VA / 390W'], ['Power', 'Backup', '~10-15 min'], ['Connectivity', 'Ports', '3× Universal']]],
            ['power', 'APC Back-UPS Pro 1500VA', 18900, 19900, 'APC', [['Power', 'Capacity', '1500VA / 900W'], ['Power', 'Backup', '~20-30 min'], ['Connectivity', 'Ports', '6× + USB']]],
            ['power', 'APC Smart-UPS 2200VA Rack', 62900, null, 'APC', [['Power', 'Capacity', '2200VA / 1980W'], ['General', 'Topology', 'Line Interactive'], ['Connectivity', 'Ports', 'Network Card']]],
            ['power', 'Walton 1200VA Line Interactive UPS', 6950, null, 'Walton', [['Power', 'Capacity', '1200VA / 720W'], ['Power', 'Backup', '~15 min'], ['Connectivity', 'Ports', '4× Universal']]],
            ['gaming', 'Logitech G Pro X Superlight 2 Mouse', 12900, null, 'Logitech', [['Input', 'Sensor', 'HERO 2 32K DPI'], ['Physical', 'Weight', '60g'], ['Connectivity', 'Ports', 'LIGHTSPEED Wireless']]],
            ['gaming', 'Razer BlackWidow V4 Keyboard', 15500, 16400, 'Razer', [['Input', 'Switches', 'Razer Green Mechanical'], ['General', 'Lighting', 'Per-key RGB'], ['Connectivity', 'Ports', 'USB Passthrough']]],
            ['gaming', 'SteelSeries Arctis Nova 5 Headset', 9800, null, 'SteelSeries', [['Audio', 'Driver', '40mm Neodymium'], ['Audio', 'Microphone', 'Detachable ClearCast'], ['General', 'Platform', 'Multi-platform']]],
            ['gaming', 'MSI Vigor GK320 Keyboard', 5300, 5700, 'MSI', [['Input', 'Switches', 'Mechanical Blue'], ['General', 'Lighting', 'RGB Backlight'], ['Connectivity', 'Ports', 'USB Braided Cable']]],
            ['gaming', 'Logitech G502 HERO Gaming Mouse', 6200, null, 'Logitech', [['Input', 'Sensor', 'HERO 25K DPI'], ['General', 'Buttons', '11 Programmable'], ['Physical', 'Weight', '121g + Tuning']]],
            ['gaming', 'Corsair HS65 Surround Headset', 8900, 9400, 'Corsair', [['Audio', 'Driver', '50mm Neodymium'], ['Audio', 'Microphone', 'Noise-cancelling'], ['General', 'Audio', '7.1 Surround']]],
            ['gaming', 'Razer Basilisk V3 Mouse', 7400, null, 'Razer', [['Input', 'Sensor', 'Focus Pro 26K DPI'], ['General', 'Buttons', '11 + HyperScroll'], ['General', 'Lighting', '11-zone RGB']]],
            ['gaming', 'Universe Ergo Gaming Chair Pro', 18500, 19900, 'Corsair', [['Physical', 'Type', 'Reclining Ergonomic'], ['General', 'Support', 'Lumbar + Headrest'], ['Physical', 'Material', 'Breathable Mesh']]],
            ['gaming', 'GameSir T4 Cyclone Wireless Controller', 5600, null, 'GameSir', [['Input', 'Type', 'PC / Android'], ['Input', 'Sticks', 'Hall Effect'], ['Power', 'Battery', '20h Rechargeable']]],
            ['gaming', 'Havit KB487L Keyboard Mouse Combo', 3900, 4250, 'Havit', [['Input', 'Type', 'Membrane + Optical Mouse'], ['General', 'Lighting', 'Rainbow Backlight'], ['Connectivity', 'Ports', 'USB Wired']]],
            ['gaming', 'Logitech G733 LIGHTSPEED Headset', 15900, null, 'Logitech', [['Audio', 'Driver', '40mm + Blue Voice'], ['General', 'Lighting', 'Front-facing RGB'], ['Power', 'Battery', '20h Wireless']]],
            ['gaming', 'Razer Kraken V4 Headset', 11800, 12400, 'Razer', [['Audio', 'Driver', '50mm TriForce'], ['General', 'Audio', 'THX Spatial'], ['Physical', 'Weight', '300g']]],
            ['gaming', 'MSI Clutch GM41 Lightweight Mouse', 4800, null, 'MSI', [['Input', 'Sensor', 'PAW-3370 16K DPI'], ['Physical', 'Weight', '65g'], ['Connectivity', 'Ports', 'USB Wired']]],
            ['gaming', 'Corsair K70 PRO RGB Keyboard', 16900, null, 'Corsair', [['Input', 'Switches', 'CHERRY MX Red'], ['General', 'Lighting', 'Per-key RGB'], ['Physical', 'Frame', 'Aircraft-grade Aluminum']]],
            ['gaming', 'Logitech G304 LIGHTSPEED Mouse', 4450, 4750, 'Logitech', [['Input', 'Sensor', 'HERO 12K DPI'], ['Power', 'Battery', '250h 1× AA'], ['Physical', 'Weight', '99g']]],
            ['gaming', 'Razer Enki X Gaming Chair', 21500, null, 'Razer', [['Physical', 'Type', 'All-day Ergonomic'], ['General', 'Recline', '152°'], ['Physical', 'Material', 'PU Leather']]],
            ['accessories', 'Logitech MX Master 3S Mouse', 11900, 12400, 'Logitech', [['Input', 'Sensor', '8K DPI Darkfield'], ['Power', 'Battery', '70 days USB-C'], ['General', 'Connectivity', 'Bolt + Bluetooth']]],
            ['accessories', 'Logitech K380 Multi-Device Keyboard', 4450, null, 'Logitech', [['Input', 'Type', 'Scissor-switch'], ['Connectivity', 'Ports', '3 Devices Bluetooth'], ['Power', 'Battery', '24 months 2× AAA']]],
            ['accessories', 'Havit HV-H2262U 2.0 Speakers', 1450, 1650, 'Havit', [['Audio', 'Output', '10W RMS'], ['Connectivity', 'Ports', 'USB Power + 3.5mm'], ['General', 'Type', '2.0 Desktop']]],
            ['accessories', 'Logitech C920 HD Pro Webcam', 8900, null, 'Logitech', [['General', 'Resolution', '1080p 30fps'], ['Audio', 'Microphone', 'Dual Stereo'], ['Connectivity', 'Ports', 'USB-A']]],
            ['accessories', 'Havit Laptop Cooling Pad 4-Fan', 1850, null, 'Havit', [['General', 'Fans', '4× Quiet 110mm'], ['General', 'Lighting', 'Blue LED'], ['Connectivity', 'Ports', 'USB Powered']]],
            ['accessories', 'SanDisk Ultra Dual 128GB USB-C Flash Drive', 2450, 2650, 'Corsair', [['Storage', 'Capacity', '128GB'], ['Connectivity', 'Ports', 'USB-C + USB-A'], ['Storage', 'Speed', '150MB/s Read']]],
            ['accessories', 'Anker 737 Power Bank 24000mAh 140W', 18900, null, 'Corsair', [['Power', 'Capacity', '24000mAh 140W'], ['Connectivity', 'Ports', '2× USB-C + USB-A'], ['Display', 'Display', 'Smart Digital']]],
            ['accessories', 'Havit Mechanical Feel Keyboard GK35', 2250, null, 'Havit', [['Input', 'Type', 'Mechanical Feel'], ['General', 'Lighting', 'RGB Rainbow'], ['Connectivity', 'Ports', 'USB Wired']]],
            ['accessories', 'Logitech Pebble 2 Combo', 7900, 8400, 'Logitech', [['Input', 'Type', 'Slim Keyboard + Mouse'], ['General', 'Connectivity', 'Bluetooth + Logi Bolt'], ['Power', 'Battery', '24 / 12 months']]],
            ['accessories', 'Samsung T7 Shield 1TB Portable SSD', 12500, null, 'Samsung', [['Storage', 'Capacity', '1TB'], ['Storage', 'Speed', '1050MB/s'], ['Physical', 'Durability', 'IP65 Rugged']]],
            ['software', 'Windows 11 Home Retail USB', 15500, null, 'Intel', [['General', 'Type', 'Operating System'], ['General', 'License', 'Retail 1 PC'], ['General', 'Delivery', 'USB 3.0']]],
            ['software', 'MS Office 2021 Home & Student', 14900, 15900, 'Intel', [['General', 'Type', 'Productivity Suite'], ['General', 'License', '1 PC Lifetime'], ['General', 'Apps', 'Word Excel PPT']]],
            ['software', 'Kaspersky Total Security 1 Year 3 Device', 2950, null, 'Intel', [['General', 'Type', 'Security Suite'], ['General', 'License', '1 Year 3 Devices'], ['General', 'Platform', 'Win Mac Android']]],
            ['software', 'Bitdefender Total Security 2027 5 Device', 3450, 3750, 'Intel', [['General', 'Type', 'Security Suite'], ['General', 'License', '1 Year 5 Devices'], ['General', 'Platform', 'Multi-platform']]],
            ['server-storage', 'Synology DS223j 2-Bay NAS', 32900, null, 'Corsair', [['General', 'Bays', '2× 3.5-inch'], ['Processor', 'Chipset', 'Realtek RTD1619B'], ['Connectivity', 'Ports', '2× 1GbE LAN']]],
            ['server-storage', 'WD My Cloud EX2 Ultra 2-Bay', 44900, 46900, 'Corsair', [['General', 'Bays', '2× 3.5-inch'], ['Processor', 'Chipset', 'Marvell Armada 385'], ['Connectivity', 'Ports', '1× 1GbE LAN']]],
            ['server-storage', 'Synology DS923+ 4-Bay NAS', 89900, null, 'Corsair', [['General', 'Bays', '4× 3.5-inch'], ['Processor', 'Chipset', 'AMD Ryzen R1600'], ['Connectivity', 'Ports', '2× 1GbE + 10GbE option']]],
            ['server-storage', 'Qnap TS-262 2-Bay NAS 4GB', 38900, null, 'Corsair', [['General', 'Bays', '2× 3.5-inch'], ['Processor', 'Chipset', 'Intel Celeron N4505'], ['Connectivity', 'Ports', '2× 2.5GbE + HDMI']]],
            ['appliance', 'Walton WNH-3F5-2312 Non-Frost Refrigerator', 62900, 65900, 'Walton', [['General', 'Type', 'Non-Frost'], ['General', 'Capacity', '16 cu ft'], ['Power', 'Power', 'Energy Efficient']]],
            ['appliance', 'Walton Split AC 1.5 Ton WSD-1812-BR24', 58900, null, 'Walton', [['General', 'Type', 'Split Inverter'], ['Power', 'Capacity', '1.5 Ton 18000 BTU'], ['General', 'Warranty', '10y Compressor']]],
            ['appliance', 'Samsung WA19T6260WW Washing Machine', 42900, 44900, 'Samsung', [['General', 'Type', 'Top Load'], ['General', 'Capacity', '19kg'], ['General', 'Features', 'Wobble Technology']]],
            ['appliance', 'Walton Microwave Oven 25L WMO-25S', 12900, null, 'Walton', [['General', 'Capacity', '25L'], ['General', 'Type', 'Solo Microwave'], ['Power', 'Power', '900W']]],
            ['appliance', 'Samsung CQ138T Microwave 28L', 24900, 25900, 'Samsung', [['General', 'Capacity', '28L'], ['General', 'Type', 'Convection'], ['Power', 'Power', '900W']]],
            ['appliance', 'Vision Electric Kettle 1.8L', 1650, 1850, 'Walton', [['General', 'Capacity', '1.8L'], ['Power', 'Power', '1800W'], ['General', 'Body', 'Stainless Steel']]],
            ['appliance', 'Walton Rice Cooker 2.8L WRC-2800', 2650, null, 'Walton', [['General', 'Capacity', '2.8L'], ['Power', 'Power', '1100W'], ['General', 'Type', 'Non-stick Inner Pot']]],
            ['appliance', 'Samsung AR12TYHQBWSK 1 Ton Inverter AC', 78900, 81900, 'Samsung', [['General', 'Type', 'Split Inverter'], ['Power', 'Capacity', '1 Ton 12000 BTU'], ['General', 'Warranty', '10y Compressor']]],
            ['lifestyle', 'Xiaomi Electric Scooter 4 Lite', 64900, null, 'Xiaomi', [['General', 'Speed', '25 km/h'], ['Power', 'Battery', '20-25km Range'], ['Physical', 'Weight', '14.9kg Foldable']]],
            ['lifestyle', 'Samsung Galaxy Buds FE', 8900, 9400, 'Samsung', [['Audio', 'Driver', 'Dual Dynamic'], ['Audio', 'ANC', 'Active ANC'], ['Power', 'Battery', '6h + 21h case']]],
            ['lifestyle', 'Walton Smart LED TV 43" W43D10', 44900, 46900, 'Walton', [['Display', 'Display', '43" FHD'], ['General', 'Smart', 'Android TV'], ['Connectivity', 'Ports', '3× HDMI + 2× USB']]],
            ['lifestyle', 'Samsung 55" Crystal UHD 4K TU8000', 89900, null, 'Samsung', [['Display', 'Display', '55" 4K UHD'], ['General', 'Smart', 'Tizen OS'], ['Connectivity', 'Ports', '3× HDMI + 2× USB']]],
        ];

        foreach ($others as $i => [$cat, $name, $price, $old, $brand, $specs]) {
            $this->product($cat, $name, $price, $old, $brand, $specs, $i % 9 === 0);
        }
    }

    private function seedReviews(): void
    {
        $customerRole = Role::query()->where('key', 'customer')->firstOrFail();

        $reviewers = [
            ['Nusrat Jahan', 'nusrat.jahan@example.com'],
            ['Tanvir Hasan', 'tanvir.hasan@example.com'],
            ['Farhana Akter', 'farhana.akter@example.com'],
        ];
        foreach ($reviewers as [$name, $email]) {
            User::query()->updateOrCreate(
                ['email' => $email],
                [
                    'name' => $name,
                    'password' => \Hash::make('Customer123!x'),
                    'role_id' => $customerRole->id,
                    'phone' => '016'.$this->rand(10000000, 99999999),
                    'email_verified_at' => now(),
                ],
            );
        }

        $reviews = [
            ['asus-tuf-gaming-f15-fx507zv4-rtx-4060', 'nusrat.jahan@example.com', 5, 'Beast for the price', 'Running every 2026 title at high settings. Thermals stay under 85°C in this Dhaka heat. Delivery from Dhanmondi hub was next morning.'],
            ['asus-tuf-gaming-f15-fx507zv4-rtx-4060', 'tanvir.hasan@example.com', 4, 'Solid gaming machine', 'RTX 4060 handles 1440p too if you lower some settings. Battery is average, but that is expected on a gaming laptop.'],
            ['lenovo-ideapad-slim-3-15abr8-ryzen-5', 'farhana.akter@example.com', 5, 'Perfect student laptop', 'Light, quiet, and the Ryzen 5 handles my classes plus light Photoshop easily. Got 10% EMI discount too.'],
            ['dell-s2421hn-24-fhd-ips', 'nusrat.jahan@example.com', 4, 'Great value IPS', 'Colors are accurate out of the box. Stand feels a bit wobbly, wall mount fixed that.'],
            ['samsung-odyssey-g5-27-qhd-165hz', 'tanvir.hasan@example.com', 5, '165Hz changes everything', 'Moving from 60Hz, the difference in FPS games is night and day. No dead pixels, hub staff even let me check before taking it.'],
            ['intel-core-i5-12400f', 'farhana.akter@example.com', 5, 'Best budget gaming CPU', 'Paired with an RTX 3050 and 16GB RAM — 100+ fps in most esports titles.'],
            ['kingston-nv2-1tb-nvme-gen4', 'nusrat.jahan@example.com', 4, 'Fast and cheap', 'Boot times cut in half. Benchmarks a bit below Samsung but for the price, unbeatable.'],
            ['logitech-g-pro-x-superlight-2-mouse', 'tanvir.hasan@example.com', 5, 'Featherweight champion', '60g with zero rattles. Aim improved instantly in Valorant.'],
            ['samsung-galaxy-s24-ultra-12gb-512gb', 'farhana.akter@example.com', 5, 'Camera phone of the year', '200MP shots are incredible. The S-pen gets used more than I expected for note-taking.'],
            ['walton-split-ac-15-ton-wsd-1812-br24', 'nusrat.jahan@example.com', 4, 'Cool and quiet', 'Cools my 220 sq ft room in 10 minutes. Inverter savings visible on the bill already.'],
        ];

        foreach ($reviews as [$slug, $email, $rating, $title, $body]) {
            $product = Product::query()->where('slug', $slug)->first();
            $user = User::query()->where('email', $email)->first();
            if (! $product || ! $user) { continue; }

            $review = Review::query()->updateOrCreate(
                ['product_id' => $product->id, 'user_id' => $user->id],
                ['rating' => $rating, 'title' => $title, 'body' => $body, 'status' => Review::STATUS_APPROVED],
            );
            $review->forceFill(['helpful_count' => $this->rand(0, 14)])->saveQuietly();
        }
    }
}
