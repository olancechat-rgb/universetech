<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\Wishlist;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class WishlistController extends Controller
{
    public function index(): View
    {
        $items = auth('web')->user()->wishlists()
            ->with(['product.brand', 'product.category', 'product.coverImage'])
            ->latest()
            ->paginate(12);

        $products = $items->getCollection()->pluck('product')->filter();
        $inStock = 0;
        $value = 0.0;
        $saved = 0.0;
        foreach ($products as $product) {
            $stock = (int) $product->vendorStocks()->sum('quantity');
            if ($stock > 0) { $inStock++; }
            $value += (float) $product->price;
            if ($product->old_price && (float) $product->old_price > (float) $product->price) {
                $saved += (float) $product->old_price - (float) $product->price;
            }
        }

        return view('account.wishlist', [
            'items' => $items,
            'total' => $products->count(),
            'inStock' => $inStock,
            'value' => $value,
            'saved' => $saved,
        ]);
    }

    /** Toggle from the public product pages (AJAX) or the wishlist table (form). */
    public function toggle(Request $request): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'product' => ['required', 'string'],
        ]);

        $product = Product::query()->active()->where('slug', $validated['product'])->first();
        if (! $product) {
            return $this->reply($request, false, 'Product not found.', null);
        }

        $existing = Wishlist::query()
            ->where('user_id', auth('web')->id())
            ->where('product_id', $product->id)
            ->first();

        if ($existing) {
            $existing->delete();
            $message = $product->name.' removed from your wishlist.';
            $added = false;
        } else {
            Wishlist::query()->create([
                'user_id' => auth('web')->id(),
                'product_id' => $product->id,
            ]);
            $message = $product->name.' saved to your wishlist.';
            $added = true;
        }

        return $this->reply($request, true, $message, $added);
    }

    private function reply(Request $request, bool $ok, string $message, ?bool $added): JsonResponse|RedirectResponse
    {
        if ($request->expectsJson()) {
            return response()->json(['ok' => $ok, 'message' => $message, 'added' => $added]);
        }

        return back()->with($ok ? 'success' : 'error', $message);
    }
}
