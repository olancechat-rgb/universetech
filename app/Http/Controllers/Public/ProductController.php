<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\Review;
use App\Models\Vendor;
use App\Services\CartService;
use Illuminate\Http\Request;

class ProductController extends Controller
{
    public function show(string $slug)
    {
        $product = Product::query()
            ->active()
            ->where('slug', $slug)
            ->with(['brand', 'category', 'specs', 'images'])
            ->withCardAggregates()
            ->firstOrFail();

        $product->forceFill(['view_count' => $product->view_count + 1])->saveQuietly();

        // Hub-level stock from approved (and not blocked) vendors only
        $hubStock = $product->vendorStocks()
            ->join('vendors', 'vendors.id', '=', 'product_vendor_stock.vendor_id')
            ->where('vendors.status', Vendor::STATUS_APPROVED)
            ->whereNull('vendors.blocked_at')
            ->where('quantity', '>', 0)
            ->orderByDesc('quantity')
            ->get(['product_vendor_stock.*', 'vendors.shop_name', 'vendors.city', 'vendors.area']);

        $reviews = $product->approvedReviews()
            ->with('user')
            ->orderByDesc('helpful_count')
            ->orderByDesc('created_at')
            ->take(10)
            ->get();

        $ratingBars = $product->approvedReviews()
            ->selectRaw('rating, count(*) as n')
            ->groupBy('rating')
            ->pluck('n', 'rating');

        $related = Product::query()
            ->active()
            ->withCardAggregates()
            ->with(['brand', 'category'])
            ->where('category_id', $product->category_id)
            ->whereKeyNot($product->id)
            ->orderByDesc('is_featured')
            ->orderByDesc('id')
            ->take(10)
            ->get();

        return view('public.product', [
            'product' => $product,
            'hubStock' => $hubStock,
            'reviews' => $reviews,
            'ratingBars' => $ratingBars,
            'related' => $related,
        ]);
    }

    /** OpenCart-style Buy Now: add the item (with chosen attributes) and jump to checkout. */
    public function buy(Request $request, string $slug)
    {
        $validated = $request->validate([
            'qty' => ['nullable', 'integer', 'between:1,99'],
            'attr' => ['nullable', 'array'],
            'attr.*' => ['nullable', 'string', 'max:80'],
        ]);

        $product = Product::query()->active()->where('slug', $slug)->first();

        if (! $product) {
            return redirect()->route('public.search')->with('error', 'Product not found.');
        }

        $result = app(CartService::class)->addItem(
            $request, $product, (int) ($validated['qty'] ?? 1), null, $validated['attr'] ?? [],
        );

        if (! $result['ok']) {
            return back()->with('error', $result['message']);
        }

        return redirect()->route('public.checkout.index');
    }

    public function storeReview(Request $request, string $slug)
    {
        $product = Product::query()->active()->where('slug', $slug)->firstOrFail();

        $validated = $request->validate([
            'rating' => ['required', 'integer', 'between:1,5'],
            'title' => ['nullable', 'string', 'max:150'],
            'body' => ['required', 'string', 'min:20', 'max:3000'],
        ]);

        $existing = Review::query()
            ->where('product_id', $product->id)
            ->where('user_id', auth('web')->id())
            ->exists();

        if ($existing) {
            return back()->withErrors(['body' => 'You have already reviewed this product.']);
        }

        Review::query()->create([
            'product_id' => $product->id,
            'user_id' => auth('web')->id(),
            'rating' => $validated['rating'],
            'title' => $validated['title'],
            'body' => $validated['body'],
            'status' => Review::STATUS_PENDING,
        ]);

        return back()->with('success', 'Thank you! Your review has been submitted and will appear once our team approves it.');
    }
}
