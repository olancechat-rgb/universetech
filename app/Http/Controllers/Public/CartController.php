<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\CartItem;
use App\Models\Product;
use App\Models\Vendor;
use App\Services\CartService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CartController extends Controller
{
    public function __construct(private readonly CartService $carts)
    {
    }

    public function index(Request $request): View
    {
        $cart = $this->carts->resolve($request);
        $summary = $cart ? $this->carts->summary($cart) : null;

        // Hubs that could serve each item (for the hub selector)
        $hubOptions = collect();
        if ($summary && $summary['items']->isNotEmpty()) {
            $hubOptions = Vendor::query()
                ->where('status', Vendor::STATUS_APPROVED)
                ->orderBy('shop_name')
                ->get(['id', 'shop_name', 'city'])
                ->mapWithKeys(fn ($v) => [$v->id => $v->shop_name.' — '.$v->city]);
        }

        return view('public.cart', [
            'summary' => $summary,
            'hubOptions' => $hubOptions,
        ]);
    }

    public function add(Request $request): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'product' => ['required', 'string'],
            'qty' => ['nullable', 'integer', 'between:1,99'],
            'vendor' => ['nullable', 'integer'],
            'attr' => ['nullable', 'array'],
            'attr.*' => ['nullable', 'string', 'max:80'],
        ]);

        $product = Product::query()->active()->where('slug', $validated['product'])->first();

        if (! $product) {
            return $this->reply($request, false, 'Product not found.');
        }

        $result = $this->carts->addItem(
            $request, $product, (int) ($validated['qty'] ?? 1), $validated['vendor'] ?? null,
            $validated['attr'] ?? [],
        );

        return $this->reply($request, $result['ok'], $result['message'] ?? '', $result['count'] ?? null, $result['hub'] ?? null);
    }

    public function update(Request $request, CartItem $item): JsonResponse|RedirectResponse
    {
        $this->authorizeItem($request, $item);

        $validated = $request->validate(['qty' => ['required', 'integer', 'between:0,999']]);

        if ($validated['qty'] === 0) {
            $item->delete();

            return $this->reply($request, true, 'Item removed from your cart.');
        }

        $error = $this->carts->setQty($item, $validated['qty']);

        return $this->reply($request, $error === null, $error ?? 'Cart updated.');
    }

    public function remove(Request $request, CartItem $item): JsonResponse|RedirectResponse
    {
        $this->authorizeItem($request, $item);

        $name = $item->product?->name ?? 'Item';
        $item->delete();

        return $this->reply($request, true, $name.' removed from your cart.');
    }

    public function hub(Request $request, CartItem $item): JsonResponse|RedirectResponse
    {
        $this->authorizeItem($request, $item);

        $validated = $request->validate(['vendor' => ['required', 'integer', 'exists:vendors,id']]);

        $error = $this->carts->setHub($item, (int) $validated['vendor']);

        return $this->reply($request, $error === null, $error ?? 'Fulfillment hub updated.');
    }

    public function clear(Request $request): JsonResponse|RedirectResponse
    {
        if ($cart = $this->carts->resolve($request)) {
            $cart->items()->delete();
            $cart->update(['coupon_code' => null]);
        }

        return $this->reply($request, true, 'Cart cleared.');
    }

    public function applyCoupon(Request $request): JsonResponse|RedirectResponse
    {
        $validated = $request->validate(['code' => ['required', 'string', 'max:40']]);

        $cart = $this->carts->resolve($request, true);
        $error = $this->carts->applyCoupon($cart, $validated['code']);

        return $this->reply($request, $error === null, $error ?? 'Coupon applied.');
    }

    public function removeCoupon(Request $request): JsonResponse|RedirectResponse
    {
        if ($cart = $this->carts->resolve($request)) {
            $this->carts->removeCoupon($cart);
        }

        return $this->reply($request, true, 'Coupon removed.');
    }

    /** Ensure the cart item belongs to the caller's cart. */
    private function authorizeItem(Request $request, CartItem $item): void
    {
        $cart = $this->carts->resolve($request);
        abort_unless($cart && $item->cart_id === $cart->id, 403);
    }

    private function reply(Request $request, bool $ok, string $message, ?int $count = null, ?string $hub = null): JsonResponse|RedirectResponse
    {
        $count ??= $this->carts->countForRequest($request);

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json(['ok' => $ok, 'message' => $message, 'count' => $count, 'hub' => $hub]);
        }

        return back()->with($ok ? 'success' : 'error', $message);
    }
}
