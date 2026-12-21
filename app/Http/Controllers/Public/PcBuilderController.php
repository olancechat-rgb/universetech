<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Product;
use Illuminate\View\View;

class PcBuilderController extends Controller
{
    /** step key => [category slug, title, subtitle, icon svg, optional] */
    private const STEPS = [
        'cpu' => ['processor', 'Processor (CPU)', 'The engine — decide Intel or AMD first'],
        'mb' => ['motherboard', 'Motherboard', 'Must match your CPU socket and RAM type'],
        'ram' => ['ram', 'RAM (Memory)', 'DDR4 or DDR5 — must match the motherboard'],
        'storage' => ['storage', 'Storage', 'NVMe SSD for speed — add an HDD for bulk files'],
        'gpu' => ['graphics-card', 'Graphics Card (GPU)', 'Optional — skip if the CPU has integrated graphics'],
        'psu' => ['power-supply', 'Power Supply (PSU)', 'Leave headroom — 30% above system draw is ideal'],
        'case' => ['casing', 'Casing', 'All options fit mATX boards and ATX PSUs'],
        'monitor' => ['monitor', 'Monitor', 'Optional — pair refresh rate with your GPU class'],
    ];

    public function index(): View
    {
        $steps = [];

        foreach (self::STEPS as $key => [$slug, $title, $subtitle]) {
            $products = Product::query()
                ->active()
                ->with(['brand', 'category', 'specs'])
                ->withCardAggregates()
                ->whereHas('category', fn ($q) => $q->where('slug', $slug))
                ->orderBy('price')
                ->get();

            $steps[$key] = [
                'key' => $key,
                'title' => $title,
                'subtitle' => $subtitle,
                'products' => $products->map(fn ($p) => [
                    'product' => $p,
                    'spec' => $p->short_description,
                    'socket' => $this->specValue($p, 'Socket'),
                    'ram' => $this->specRam($p, $key),
                    'cap' => $this->psuWatts($p, $key),
                    'watt' => $this->gpuWatts($p, $key),
                ]),
            ];
        }

        return view('public.pc-builder', ['steps' => $steps]);
    }

    private function specValue(Product $product, string $label): ?string
    {
        $row = $product->specs->first(fn ($s) => mb_strtolower($s->label) === mb_strtolower($label));

        return $row?->value;
    }

    /** RAM type: from spec 'Type' (RAM category) or 'RAM Support' (motherboard). */
    private function specRam(Product $product, string $key): ?string
    {
        $value = $key === 'mb'
            ? $this->specValue($product, 'RAM Support')
            : $this->specValue($product, 'Type');

        if ($value && preg_match('/(DDR[45])/i', $value, $m)) {
            return strtoupper($m[1]);
        }

        return $value;
    }

    /** PSU capacity in watts, parsed from the 'Output' spec (550W → 550). */
    private function psuWatts(Product $product, string $key): ?string
    {
        if ($key !== 'psu') {
            return null;
        }
        $value = $this->specValue($product, 'Output');
        if ($value && preg_match('/(\d{3,4})/i', $value, $m)) {
            return $m[1];
        }

        return null;
    }

    /** Recommended system wattage for a GPU — derived from price tier (no structured TGP in demo data). */
    private function gpuWatts(Product $product, string $key): ?string
    {
        if ($key !== 'gpu') {
            return null;
        }
        $price = (float) $product->price;

        return match (true) {
            $price >= 250000 => '850',
            $price >= 140000 => '750',
            $price >= 80000 => '650',
            $price >= 60000 => '600',
            $price >= 40000 => '550',
            default => '450',
        };
    }
}
