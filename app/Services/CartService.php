<?php

namespace App\Services;

use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Coupon;
use App\Models\Product;
use App\Models\Vendor;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\DB;

class CartService
{
    public const COOKIE = 'ut_cart';

    /**
     * The cart for this request: logged-in user's cart, else the guest cart.
     * Creates a guest cart row (and queues the cookie) when $create.
     */
    public function resolve(Request $request, bool $create = false): ?Cart
    {
        if ($user = auth('web')->user()) {
            $cart = Cart::query()->where('user_id', $user->id)->latest()->first();
            if (! $cart && $create) {
                $cart = Cart::query()->create(['user_id' => $user->id]);
            }

            return $cart;
        }

        $token = $this->token($request, $create);
        if (! $token) {
            return null;
        }

        $cart = Cart::query()->where('guest_token', $token)->first();
        if (! $cart && $create) {
            $cart = Cart::query()->create(['guest_token' => $token]);
        }

        return $cart;
    }

    /** Existing guest token, or a fresh one (cookie is queued when the cart is used). */
    public function token(Request $request, bool $queueCookie = false): ?string
    {
        $token = $request->cookie(self::COOKIE);

        if (! $token || ! is_string($token) || strlen($token) !== 64) {
            $token = bin2hex(random_bytes(32));
            $queueCookie = true;
        }

        if ($queueCookie) {
            Cookie::queue(self::COOKIE, $token, 60 * 24 * 60); // 60 days
        }

        return $token;
    }

    /** Total item quantity across the request's cart (badge count). */
    public function countForRequest(Request $request): int
    {
        $cart = $this->resolve($request);

        return $cart ? (int) $cart->items()->sum('quantity') : 0;
    }

    /**
     * Add a product to the cart. The hub (vendor) is chosen automatically —
     * the approved hub holding the most stock — unless $vendorId is given.
     */
    public function addItem(Request $request, Product $product, int $qty = 1, ?int $vendorId = null, array $attributes = []): array
    {
        if ($qty < 1 || $qty > 999) {
            return ['ok' => false, 'message' => 'Invalid quantity.'];
        }
        if (! $product->is_active) {
            return ['ok' => false, 'message' => 'This product is no longer available.'];
        }

        // Candidate hubs with live stock
        $stocks = $product->vendorStocks()
            ->join('vendors', 'vendors.id', '=', 'product_vendor_stock.vendor_id')
            ->where('vendors.status', Vendor::STATUS_APPROVED)
            ->whereNull('vendors.blocked_at')
            ->where('quantity', '>', 0)
            ->orderByDesc('quantity')
            ->get(['product_vendor_stock.*', 'vendors.shop_name']);

        if ($stocks->isEmpty()) {
            return ['ok' => false, 'message' => $product->name.' is out of stock at every hub right now.'];
        }

        $stock = $vendorId
            ? $stocks->firstWhere('vendor_id', $vendorId)
            : $stocks->first();

        if (! $stock) {
            return ['ok' => false, 'message' => 'That hub has no stock of this product.'];
        }

        $cart = $this->resolve($request, true);
        if (! $cart) {
            return ['ok' => false, 'message' => 'Could not start a cart session.'];
        }

        // Normalize the selection to [attribute name => value label] and keep only
        // values actually offered on this product.
        $selection = collect($attributes)
            ->map(fn ($label) => trim((string) $label))
            ->filter()
            ->all();
        if ($selection !== []) {
            $valid = $product->attributeValues()->with('attribute')->get();
            $selection = $valid
                ->filter(fn (\App\Models\AttributeValue $value) => ($selection[$value->attribute?->name] ?? null) === $value->label)
                ->mapWithKeys(fn (\App\Models\AttributeValue $value) => [$value->attribute->name => $value->label])
                ->all();
        }
        $attributesHash = $selection === [] ? null : md5(json_encode($selection));

        $item = $cart->items()
            ->where('product_id', $product->id)
            ->whereNull('variant_id')
            ->when($attributesHash, fn ($q) => $q->where('attributes', json_encode($selection)), fn ($q) => $q->whereNull('attributes'))
            ->first();

        $newQty = ($item?->quantity ?? 0) + $qty;
        if ($newQty > $stock->quantity) {
            $newQty = $stock->quantity;
            $capped = true;
        }

        if ($item) {
            $item->update([
                'vendor_id' => $stock->vendor_id,
                'quantity' => $newQty,
                'unit_price' => $product->price, // central price is authoritative
            ]);
        } else {
            $item = $cart->items()->create([
                'product_id' => $product->id,
                'variant_id' => null,
                'vendor_id' => $stock->vendor_id,
                'quantity' => $newQty,
                'unit_price' => $product->price,
                'attributes' => $selection === [] ? null : $selection,
            ]);
        }

        return [
            'ok' => true,
            'message' => ($capped ?? false)
                ? $product->name.' quantity capped at available stock ('.$stock->quantity.').'
                : $product->name.' added to your cart.',
            'count' => (int) $cart->items()->sum('quantity'),
            'hub' => $stock->shop_name,
        ];
    }

    public function setQty(CartItem $item, int $qty): ?string
    {
        if ($qty < 1) {
            return 'Quantity must be at least 1.';
        }

        $stock = $item->product->vendorStocks()
            ->where('vendor_id', $item->vendor_id)
            ->where('quantity', '>', 0)
            ->value('quantity');

        $cap = (int) $stock;
        if ($qty > $cap) {
            $item->update(['quantity' => $cap]);
            if ($cap === 0) {
                $item->delete();

                return 'This item ran out of stock and was removed from your cart.';
            }

            return 'Only '.$cap.' pcs available at your selected hub.';
        }

        $item->update(['quantity' => $qty]);

        return null;
    }

    /** Move an item to a different hub (the cart page hub selector). */
    public function setHub(CartItem $item, int $vendorId): ?string
    {
        $stock = $item->product->vendorStocks()
            ->join('vendors', 'vendors.id', '=', 'product_vendor_stock.vendor_id')
            ->where('vendors.status', Vendor::STATUS_APPROVED)
            ->whereNull('vendors.blocked_at')
            ->where('vendor_id', $vendorId)
            ->where('quantity', '>', 0)
            ->first(['product_vendor_stock.*']);

        if (! $stock) {
            return 'That hub has no stock of this product.';
        }
        if ($stock->quantity < $item->quantity) {
            return 'That hub only has '.$stock->quantity.' pcs of this product.';
        }

        $item->update(['vendor_id' => $vendorId]);

        return null;
    }

    /** Validated coupon for the cart's current subtotal, or error string. */
    public function applyCoupon(Cart $cart, string $code): ?string
    {
        $code = strtoupper(trim($code));
        $coupon = Coupon::query()->where('code', $code)->first();

        if (! $coupon || ! $coupon->isValidNow()) {
            return 'This coupon is not valid or has expired.';
        }

        $subtotal = $cart->subtotal();
        if ($coupon->min_order_amount && $subtotal < (float) $coupon->min_order_amount) {
            return 'This coupon needs a minimum order of '.\App\Support\ProductCard::money($coupon->min_order_amount).'.';
        }

        if ($coupon->per_user_limit && $cart->user_id) {
            $used = (int) DB::table('coupon_redemptions')
                ->where('coupon_id', $coupon->id)
                ->where('user_id', $cart->user_id)
                ->count();
            if ($used >= $coupon->per_user_limit) {
                return 'You have already used this coupon.';
            }
        }

        $cart->update(['coupon_code' => $code]);

        return null;
    }

    public function removeCoupon(Cart $cart): void
    {
        $cart->update(['coupon_code' => null]);
    }

    /** Move a guest cart into the user's cart at login/registration. */
    public function mergeGuestCart(Request $request, int $userId): void
    {
        $token = $request->cookie(self::COOKIE);
        if (! is_string($token) || strlen($token) !== 64) {
            return;
        }

        $guestCart = Cart::query()->whereNull('user_id')->where('guest_token', $token)->first();
        if (! $guestCart || $guestCart->items()->count() === 0) {
            if ($guestCart) { $guestCart->delete(); }

            return;
        }

        $userCart = Cart::query()->where('user_id', $userId)->latest()->first();

        if (! $userCart) {
            // Promote the guest cart itself
            $guestCart->update(['user_id' => $userId, 'guest_token' => null]);

            return;
        }

        foreach ($guestCart->items as $item) {
            $existing = $userCart->items()
                ->where('product_id', $item->product_id)
                ->whereNull('variant_id')
                ->first();

            if ($existing) {
                $existing->update(['quantity' => min(999, $existing->quantity + $item->quantity)]);
                $item->delete();
            } else {
                $item->update(['cart_id' => $userCart->id]);
            }
        }

        if (! $userCart->coupon_code) {
            $userCart->update(['coupon_code' => $guestCart->coupon_code]);
        }

        $guestCart->delete();
    }

    /** Cart totals: subtotal, coupon discount, delivery estimate, total. */
    public function summary(Cart $cart, ?string $city = null): array
    {
        $items = $cart->items()->with(['product.brand', 'product.category', 'vendor'])->get();
        $subtotal = $items->sum(fn ($i) => (float) $i->unit_price * $i->quantity);

        $discount = 0.0;
        $freeDelivery = false;
        $coupon = $cart->coupon_code ? Coupon::query()->where('code', $cart->coupon_code)->first() : null;

        if ($coupon && $coupon->isValidNow() && $subtotal >= (float) ($coupon->min_order_amount ?? 0)) {
            if ($coupon->type === Coupon::TYPE_FREESHIP) {
                $freeDelivery = true;
            } else {
                $discount = $coupon->discountFor($subtotal);
            }
        }

        $delivery = null; // unknown until a city is chosen; cart page shows the inside-Dhaka estimate
        if ($city !== null) {
            $delivery = $this->deliveryFee($city, max(0.0, $subtotal - $discount), $freeDelivery);
        } else {
            $delivery = $freeDelivery ? 0.0 : (float) \App\Models\Setting::get('delivery_charge_inside_dhaka', 60);
        }

        return [
            'items' => $items,
            'itemCount' => (int) $items->sum('quantity'),
            'subtotal' => $subtotal,
            'discount' => $discount,
            'coupon' => ($coupon && $coupon->isValidNow()) ? $coupon : null,
            'freeDelivery' => $freeDelivery,
            'delivery' => $delivery,
            'total' => max(0.0, $subtotal - $discount) + $delivery,
        ];
    }

    /** Delivery charge for a destination city (freeship coupon / big orders waive it inside Dhaka). */
    public function deliveryFee(string $city, float $payable, bool $freeDelivery = false): float
    {
        $isDhaka = str_contains(mb_strtolower($city), 'dhaka');

        if ($freeDelivery) {
            return 0.0;
        }

        $inside = (float) \App\Models\Setting::get('delivery_charge_inside_dhaka', 60);
        $outside = (float) \App\Models\Setting::get('delivery_charge_outside_dhaka', 120);

        if (! $isDhaka) {
            return $outside;
        }

        $freeOver = (float) \App\Models\Setting::get('free_delivery_min_order', 0);

        return ($freeOver > 0 && $payable >= $freeOver) ? 0.0 : $inside;
    }
}
