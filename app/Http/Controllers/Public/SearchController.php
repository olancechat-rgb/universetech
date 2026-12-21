<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SearchController extends Controller
{
    public function index(Request $request): View
    {
        $q = trim((string) $request->query('q', ''));
        $cat = trim((string) $request->query('cat', ''));

        $view = [
            'q' => $q,
            'cat' => $cat,
            'products' => collect(),
            'total' => 0,
        ];

        if (mb_strlen($q) >= 2) {
            $query = $this->searchQuery($q);

            if ($cat !== '') {
                $category = Category::query()->where('name', $cat)->first();
                if ($category) {
                    $query->whereIn('category_id', $category->descendantIds());
                }
            }

            $products = $query->withCardAggregates()
                ->with(['brand', 'category'])
                ->orderByDesc('relevance')
                ->orderByDesc('is_featured')
                ->paginate(12)
                ->withQueryString();

            $view['products'] = $products;
            $view['total'] = $products->total();
        }

        return view('public.search', $view);
    }

    public function suggest(Request $request): JsonResponse
    {
        $q = trim((string) $request->query('q', ''));
        if (mb_strlen($q) < 2) {
            return response()->json(['products' => [], 'categories' => []]);
        }

        $products = $this->searchQuery($q)
            ->with('brand', 'category')
            ->limit(8)
            ->get(['id', 'name', 'slug', 'price', 'brand_id', 'category_id', 'is_active', 'deleted_at']);

        return response()->json([
            'products' => $products->map(fn ($p) => [
                'name' => $p->name,
                'slug' => $p->slug,
                'price' => (float) $p->price,
                'brand' => $p->brand?->name,
                'category' => $p->category?->name,
                'url' => route('public.product.show', $p->slug),
            ]),
            'categories' => Category::query()
                ->where('is_active', true)
                ->where('name', 'like', $q.'%')
                ->limit(4)
                ->get(['name', 'slug'])
                ->map(fn ($c) => ['name' => $c->name, 'url' => route('public.category.show', $c->slug)]),
        ]);
    }

    private function searchQuery(string $q): \Illuminate\Database\Eloquent\Builder
    {
        $escaped = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $q);

        return Product::query()
            ->active()
            ->selectRaw('products.*, MATCH(name, short_description) AGAINST(? IN NATURAL LANGUAGE MODE) as relevance', [$q])
            ->where(function ($outer) use ($q, $escaped) {
                $outer->whereRaw('MATCH(name, short_description) AGAINST(? IN NATURAL LANGUAGE MODE)', [$q])
                    ->orWhere(function ($like) use ($escaped) {
                        $like->where('name', 'like', '%'.$escaped.'%')
                            ->orWhere('short_description', 'like', '%'.$escaped.'%');
                    });
            });
    }
}
