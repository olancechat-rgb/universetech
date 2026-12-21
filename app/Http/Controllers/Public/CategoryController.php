<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CategoryController extends Controller
{
    private const SORTS = ['featured', 'price-asc', 'price-desc', 'name', 'newest'];

    private const PER_PAGE = 12;

    public function show(Request $request, string $slug): View
    {
        $category = Category::query()
            ->where('slug', $slug)
            ->where('is_active', true)
            ->with('children')
            ->firstOrFail();

        $ids = $category->descendantIds();

        $filters = [
            'brands' => array_filter((array) $request->query('brand', [])),
            'min' => (int) $request->query('min', 0) ?: null,
            'max' => (int) $request->query('max', 0) ?: null,
            'stock' => $request->query('stock') === 'in' ? 'in' : null,
            'sort' => in_array($request->query('sort'), self::SORTS, true) ? $request->query('sort') : 'featured',
        ];

        $query = Product::query()
            ->active()
            ->withCardAggregates()
            ->with(['brand', 'category'])
            ->whereIn('category_id', $ids);

        // Only show subcategory chips for the Component parent
        if ($category->parent_id === null && $category->children->isNotEmpty()) {
            $activeSub = $request->query('sub');
            if ($activeSub && $category->children->contains('slug', $activeSub)) {
                $sub = $category->children->firstWhere('slug', $activeSub);
                $query->whereIn('category_id', [$sub->id]);
                $ids = [$sub->id];
            }
        }

        if ($filters['brands']) {
            $query->whereHas('brand', fn ($q) => $q->whereIn('slug', $filters['brands']));
        }
        if ($filters['min'] !== null) {
            $query->where('price', '>=', $filters['min']);
        }
        if ($filters['max'] !== null) {
            $query->where('price', '<=', $filters['max']);
        }
        if ($filters['stock'] === 'in') {
            $query->whereHas('vendorStocks', fn ($q) => $q->where('quantity', '>', 0));
        }

        $query->orderByDesc('is_featured')
            ->when($filters['sort'] === 'price-asc', fn ($q) => $q->orderBy('price'))
            ->when($filters['sort'] === 'price-desc', fn ($q) => $q->orderByDesc('price'))
            ->when($filters['sort'] === 'name', fn ($q) => $q->orderBy('name'))
            ->when($filters['sort'] === 'newest', fn ($q) => $q->orderByDesc('created_at'))
            ->when($filters['sort'] === 'featured', fn ($q) => $q->orderByDesc('id'));

        $products = $query->paginate(self::PER_PAGE)->withQueryString();

        // Brand facet counts (over the full unfiltered category scope)
        $brandFacets = Brand::query()
            ->select('brands.id', 'brands.name', 'brands.slug')
            ->selectRaw('count(*) as products_count')
            ->join('products', 'products.brand_id', '=', 'brands.id')
            ->where('products.is_active', true)
            ->whereIn('products.category_id', $ids)
            ->groupBy('brands.id', 'brands.name', 'brands.slug')
            ->orderByDesc('products_count')
            ->get();

        $priceRange = Product::query()
            ->active()
            ->whereIn('category_id', $ids)
            ->selectRaw('min(price) as pmin, max(price) as pmax')
            ->first();

        $inStockCount = Product::query()
            ->active()
            ->whereIn('category_id', $ids)
            ->whereHas('vendorStocks', fn ($q) => $q->where('quantity', '>', 0))
            ->count();

        return view('public.category', [
            'category' => $category,
            'products' => $products,
            'filters' => $filters,
            'brandFacets' => $brandFacets,
            'priceRange' => $priceRange,
            'total' => $products->total(),
            'inStockCount' => $inStockCount,
        ]);
    }
}
