<?php

namespace App\Http\Controllers\Vendor;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Support\ProductCard;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Central catalog browser for hubs: find a product, then stock it in Inventory. */
class ProductController extends Controller
{
    public function index(Request $request): View
    {
        $vendor = auth('vendor')->user()->vendor;

        $query = Product::query()->active()->with(['brand', 'category', 'coverImage'])
            ->withSum(['vendorStocks as total_stock' => fn ($q) => $q->where('is_active', true)], 'quantity');

        $search = trim((string) $request->query('q'));
        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', '%'.$search.'%')
                    ->orWhereHas('brand', fn ($b) => $b->where('name', 'like', '%'.$search.'%'));
            });
        }
        $category = $request->query('category');
        if ($category) {
            $query->where('category_id', $category);
        }

        $products = $query->orderBy('name')->paginate(15)->withQueryString();

        $stockedIds = $vendor->stocks()->pluck('product_id')->all();

        return view('vendor.products', [
            'products' => $products,
            'stockedIds' => $stockedIds,
            'search' => $search,
            'categories' => \App\Models\Category::query()->whereNull('parent_id')->orderBy('name')->get(),
            'category' => $category,
            'money' => fn ($p) => ProductCard::money($p->price),
        ]);
    }
}
