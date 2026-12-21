<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Product;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class CompareController extends Controller
{
    private const MAX = 4;

    private const KEY = 'compare_ids';

    public function index(): View
    {
        $products = $this->sessionProducts();

        // Union of all spec rows (group => label), preserving first-seen order
        $rows = [];
        $specsByProduct = [];
        foreach ($products as $product) {
            $specsByProduct[$product->id] = $product->specsByGroup();
            foreach ($specsByProduct[$product->id] as $group => $pairs) {
                foreach ($pairs as $pair) {
                    $rows[$group.'·'.$pair['label']] ??= ['group' => $group, 'label' => $pair['label']];
                }
            }
        }

        return view('public.compare', [
            'products' => $products,
            'specsByProduct' => $specsByProduct,
            'rows' => array_values($rows),
        ]);
    }

    public function add(string $slug): RedirectResponse
    {
        $product = Product::query()->active()->where('slug', $slug)->firstOrFail();

        $ids = session(self::KEY, []);

        if (in_array($product->id, $ids, true)) {
            return redirect()->route('public.compare.index')
                ->with('info', $product->name.' is already on the compare table.');
        }

        if (count($ids) >= self::MAX) {
            return redirect()->route('public.compare.index')
                ->with('error', 'The compare table holds '.self::MAX.' products — remove one first.');
        }

        $ids[] = $product->id;
        session([self::KEY => $ids]);

        return redirect()->route('public.compare.index')
            ->with('success', $product->name.' added to compare.');
    }

    public function remove(int $id): RedirectResponse
    {
        $ids = array_values(array_diff(session(self::KEY, []), [$id]));
        session([self::KEY => $ids]);

        return redirect()->route('public.compare.index')->with('success', 'Product removed from compare.');
    }

    public function clear(): RedirectResponse
    {
        session()->forget(self::KEY);

        return redirect()->route('public.compare.index')->with('success', 'Compare table cleared.');
    }

    /** @return \Illuminate\Support\Collection<Product> */
    private function sessionProducts(): \Illuminate\Support\Collection
    {
        $ids = session(self::KEY, []);
        if (! $ids) {
            return collect();
        }

        return Product::query()
            ->active()
            ->whereIn('id', $ids)
            ->with(['brand', 'category', 'specs'])
            ->withCardAggregates()
            ->get()
            ->sortBy(fn ($p) => array_search($p->id, $ids, true))
            ->values();
    }
}
