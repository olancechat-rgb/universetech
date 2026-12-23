<?php

namespace App\Services\LiveChat;

use App\Models\Cart;
use App\Models\ChatConversation;
use App\Models\Order;
use App\Models\PaymentGateway;
use App\Models\Product;
use App\Models\ProductVendorStock;
use App\Models\Vendor;
use App\Services\OrderService;
use App\Support\Clock;
use App\Support\Money;
use Illuminate\Support\Str;

/**
 * Tools the AI may call through the JSON tool protocol:
 *   search_products · lookup_order · create_order · handover
 */
class ChatTools
{
    private const SEARCH_FILLER = [
        'the', 'a', 'an', 'for', 'with', 'and', 'or', 'under', 'below', 'above', 'best', 'cheap', 'please', 'show',
        'me', 'find', 'need', 'want', 'some', 'good', 'top', 'price', 'taka', 'of', 'in', 'on', 'to', 'i', 'my',
        'buy', 'koto', 'dam', 'দাম', 'ki', 'ekta', 'একটা', 'ache', 'আছে', 'give', 'list', 'about', 'any',
    ];

    public function run(string $tool, array $args, ChatConversation $conversation): array
    {
        return match ($tool) {
            'search_products' => $this->searchProducts($args),
            'lookup_order' => $this->lookupOrder($args),
            'create_order' => $this->createOrder($args, $conversation),
            'handover' => $this->handover($args, $conversation),
            default => ['ok' => false, 'error' => 'Unknown tool "'.$tool.'". Available tools: search_products, lookup_order, create_order, handover.'],
        };
    }

    /* ------------------------------------------------------------ search_products */

    private function searchProducts(array $args): array
    {
        $query = trim((string) ($args['query'] ?? ''));
        $limit = max(1, min(10, (int) ($args['limit'] ?? 5)));

        $tokens = [];
        foreach (preg_split('/[^\p{L}\p{N}]+/u', mb_strtolower($query), -1, PREG_SPLIT_NO_EMPTY) ?: [] as $token) {
            if (mb_strlen($token) >= 2 && ! in_array($token, self::SEARCH_FILLER, true)) {
                $tokens[$token] = true;
            }
        }
        $tokens = array_keys($tokens);

        if ($tokens === []) {
            return ['ok' => false, 'error' => 'query is empty — pass the product name or keywords, e.g. {"query":"laptop","limit":5}.'];
        }

        $products = Product::query()
            ->with('category:id,name')
            ->where('is_active', true)
            ->where(function ($outer) use ($tokens) {
                foreach ($tokens as $token) {
                    $outer->where(function ($w) use ($token) {
                        $like = '%'.$token.'%';
                        $w->where('name', 'like', $like)
                            ->orWhere('model_number', 'like', $like)
                            ->orWhere('serial_number', 'like', $like)
                            ->orWhere('short_description', 'like', $like);
                    });
                }
            })
            ->withSum(['vendorStocks as stock_total' => function ($q) {
                $q->where('is_active', true)->where('quantity', '>', 0)
                    ->whereHas('vendor', fn ($v) => $v->where('status', Vendor::STATUS_APPROVED)->whereNull('blocked_at'));
            }], 'quantity')
            ->orderByDesc('is_featured')
            ->orderByDesc('view_count')
            ->orderBy('id')
            ->limit($limit)
            ->get();

        if ($products->isEmpty()) {
            // Fallback: try a broader OR search so partial words still find something.
            $products = Product::query()
                ->with('category:id,name')
                ->where('is_active', true)
                ->where(function ($w) use ($tokens) {
                    foreach ($tokens as $token) {
                        $like = '%'.$token.'%';
                        $w->orWhere('name', 'like', $like)->orWhere('model_number', 'like', $like)->orWhere('serial_number', 'like', $like);
                    }
                })
                ->withSum(['vendorStocks as stock_total' => function ($q) {
                    $q->where('is_active', true)->where('quantity', '>', 0)
                        ->whereHas('vendor', fn ($v) => $v->where('status', Vendor::STATUS_APPROVED)->whereNull('blocked_at'));
                }], 'quantity')
                ->orderByDesc('is_featured')
                ->orderBy('id')
                ->limit($limit)
                ->get();
        }

        if ($products->isEmpty()) {
            return ['ok' => true, 'found' => 0, 'products' => [], 'message' => 'No products match "'.$query.'". Tell the customer no matching product is currently listed and suggest another keyword.'];
        }

        $rows = $products->map(function (Product $p): array {
            $stock = (int) ($p->stock_total ?? 0);

            return [
                'product_id' => $p->id,
                'name' => $p->name,
                'price' => (float) $p->price,
                'price_formatted' => Money::format($p->price),
                'old_price' => $p->old_price !== null ? (float) $p->old_price : null,
                'category' => $p->category?->name,
                'stock' => $stock,
                'in_stock' => $stock > 0,
                'warranty_months' => (int) $p->warranty_months,
                'url' => route('public.product.show', $p->slug),
                'summary' => Str::limit(trim((string) $p->short_description), 140),
            ];
        })->all();

        return ['ok' => true, 'found' => count($rows), 'products' => $rows];
    }

    /* ---------------------------------------------------------------- lookup_order */

    private function lookupOrder(array $args): array
    {
        $orderNo = strtoupper(trim((string) ($args['order_no'] ?? $args['order'] ?? '')));
        $phone = preg_replace('/[\s\-]+/', '', (string) ($args['phone'] ?? ''));

        if ($orderNo === '' && $phone === '') {
            return ['ok' => false, 'error' => 'Pass an order_no like UT-2026-00004 or the customer phone number.'];
        }

        $query = Order::query()->with('items');
        if ($orderNo !== '') {
            $query->where('order_no', $orderNo);
        }
        if ($phone !== '') {
            $query->where('customer_phone', $phone);
        }

        $orders = $query->orderByDesc('id')->limit(5)->get();

        if ($orders->isEmpty()) {
            return ['ok' => true, 'found' => 0, 'orders' => [], 'message' => 'No order found with those details. Ask the customer to double-check the order number (UT-YYYY-NNNNN) or the phone number used at checkout.'];
        }

        $rows = $orders->map(fn (Order $o): array => [
            'order_no' => $o->order_no,
            'status' => $o->status,
            'payment_method' => $o->payment_method,
            'payment_method_label' => PaymentGateway::label($o->payment_method),
            'payment_status' => $o->payment_status,
            'subtotal' => (float) $o->subtotal,
            'delivery_fee' => (float) $o->delivery_fee,
            'total' => (float) $o->total,
            'total_formatted' => Money::format($o->total),
            'can_cancel' => in_array($o->status, [Order::STATUS_PENDING, Order::STATUS_CONFIRMED], true),
            'ship_city' => $o->ship_city,
            'placed_at' => $o->placed_at ? Clock::display($o->placed_at, 'd M Y, h:i A') : null,
            'items' => $o->items->map(fn ($i) => ['name' => $i->name, 'quantity' => (int) $i->quantity, 'unit_price' => (float) $i->unit_price])->all(),
        ])->all();

        return ['ok' => true, 'found' => count($rows), 'orders' => $rows];
    }

    /* ---------------------------------------------------------------- create_order */

    private function createOrder(array $args, ChatConversation $conversation): array
    {
        if (! LiveChatConfig::bool('livechat_allow_order_create')) {
            return ['ok' => false, 'error' => 'Order creation from chat is turned off by the store. Explain the checkout steps or call handover.'];
        }

        $errors = [];
        $productId = (int) ($args['product_id'] ?? 0);
        $quantity = (int) ($args['quantity'] ?? 1);
        $name = trim((string) ($args['customer_name'] ?? ''));
        $phone = preg_replace('/[\s\-]+/', '', (string) ($args['customer_phone'] ?? ''));
        $email = trim((string) ($args['customer_email'] ?? ''));
        $division = trim((string) ($args['ship_division'] ?? ''));
        $city = trim((string) ($args['ship_city'] ?? ''));
        $area = trim((string) ($args['ship_area'] ?? ''));
        $address = trim((string) ($args['ship_address'] ?? ''));
        $landmark = trim((string) ($args['ship_landmark'] ?? ''));
        $note = trim((string) ($args['note'] ?? ''));
        $paymentMethod = strtolower(trim((string) ($args['payment_method'] ?? 'cod'))) ?: 'cod';

        if ($productId <= 0) {
            $errors[] = 'product_id is required — call search_products first to get the real product_id.';
        }
        if ($quantity < 1 || $quantity > 20) {
            $errors[] = 'quantity must be between 1 and 20.';
        }
        if (mb_strlen($name) < 2 || mb_strlen($name) > 120) {
            $errors[] = 'customer_name is required (2-120 characters).';
        }
        if (! preg_match('/^01[3-9]\d{8}$/', $phone)) {
            $errors[] = 'customer_phone must be a valid 11-digit Bangladeshi mobile number like 01712345678.';
        }
        if ($email !== '' && ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'customer_email is not a valid email address.';
        }
        if ($division === '') {
            $errors[] = 'ship_division is required (e.g. Dhaka, Chattogram, Sylhet, Rajshahi, Khulna).';
        }
        if ($city === '') {
            $errors[] = 'ship_city is required.';
        }
        if (mb_strlen($address) < 5) {
            $errors[] = 'ship_address is required — full house, road and area.';
        }

        if ($errors !== []) {
            return ['ok' => false, 'error' => 'Order not created: '.implode(' ', $errors).' Ask the customer for the missing or corrected details.'];
        }

        $product = Product::query()->where('is_active', true)->find($productId);
        if (! $product) {
            return ['ok' => false, 'error' => 'Product #'.$productId.' was not found or is not available. Call search_products to find the right product_id.'];
        }

        $gateway = PaymentGateway::query()->where('code', $paymentMethod)->where('is_enabled', true)->first();
        if (! $gateway || $gateway->isGateway()) {
            $enabled = collect(PaymentGateway::enabledList())->reject(fn ($g) => $g['type'] === PaymentGateway::TYPE_GATEWAY)
                ->map(fn ($g) => $g['code'].' ('.$g['name'].')')->implode(', ');

            return ['ok' => false, 'error' => 'payment_method "'.$paymentMethod.'" is not available for chat orders. Use one of: '.$enabled.'.'];
        }

        $stocks = ProductVendorStock::query()
            ->where('product_id', $product->id)
            ->whereNull('variant_id')
            ->where('is_active', true)
            ->whereHas('vendor', fn ($v) => $v->where('status', Vendor::STATUS_APPROVED)->whereNull('blocked_at'))
            ->orderByDesc('quantity')
            ->get();

        $stock = $stocks->first(fn (ProductVendorStock $s) => $s->quantity >= $quantity);
        if (! $stock) {
            $max = (int) $stocks->max('quantity');

            return ['ok' => false, 'error' => 'Not enough stock for '.$product->name.' — only '.$max.' pcs available right now. Offer the customer a lower quantity or another product.'];
        }

        $cart = Cart::query()->create([
            'user_id' => $conversation->user_id,
            'guest_token' => bin2hex(random_bytes(32)),
        ]);
        $cart->items()->create([
            'product_id' => $product->id,
            'variant_id' => null,
            'vendor_id' => $stock->vendor_id,
            'quantity' => $quantity,
            'unit_price' => $product->price,
            'attributes' => null,
        ]);

        $data = [
            'customer_name' => $name,
            'customer_phone' => $phone,
            'customer_email' => $email !== '' ? $email : ($conversation->visitor_email ?: null),
            'ship_division' => $division,
            'ship_city' => $city,
            'ship_area' => $area !== '' ? $area : null,
            'ship_address' => $address,
            'ship_landmark' => $landmark !== '' ? $landmark : null,
            'note' => $note !== '' ? $note : 'Placed via Live Chat (conversation #'.$conversation->id.')',
            'payment_method' => $gateway->code,
        ];

        try {
            /** @var OrderService $orders */
            $orders = app(OrderService::class);
            $order = $orders->place($cart, $data);
        } catch (\InvalidArgumentException $e) {
            $cart->items()->delete();
            $cart->delete();

            return ['ok' => false, 'error' => 'Order not created: '.$e->getMessage()];
        } catch (\Throwable $e) {
            $cart->items()->delete();
            $cart->delete();

            return ['ok' => false, 'error' => 'Order could not be placed right now ('.$e->getMessage().'). Apologise and call handover.'];
        }

        $order->load('items');
        $conversation->forceFill([
            'order_id' => $order->id,
            'visitor_name' => trim((string) $conversation->visitor_name) !== '' ? $conversation->visitor_name : $name,
            'visitor_phone' => trim((string) $conversation->visitor_phone) !== '' ? $conversation->visitor_phone : $phone,
            'visitor_email' => trim((string) $conversation->visitor_email) !== '' ? $conversation->visitor_email : ($email !== '' ? $email : null),
        ])->save();

        $payUrl = $gateway->isCod() ? null : url('/pay/'.$order->order_no);

        return [
            'ok' => true,
            'order_no' => $order->order_no,
            'status' => $order->status,
            'payment_status' => $order->payment_status,
            'payment_method' => $order->payment_method,
            'payment_method_label' => $gateway->name,
            'subtotal' => (float) $order->subtotal,
            'delivery_fee' => (float) $order->delivery_fee,
            'total' => (float) $order->total,
            'total_formatted' => Money::format($order->total),
            'items' => $order->items->map(fn ($i) => [
                'name' => $i->name,
                'quantity' => (int) $i->quantity,
                'unit_price' => (float) $i->unit_price,
                'line_total' => (float) $i->line_total,
            ])->all(),
            'pay_url' => $payUrl,
            'next_step' => $gateway->isCod()
                ? 'Cash on Delivery — the customer pays the rider when the parcel arrives.'
                : 'The customer must complete the '.$gateway->name.' payment on the payment page: '.$payUrl,
            'message' => 'Order created successfully. Share the order number, items, total and next step with the customer.',
        ];
    }

    /* -------------------------------------------------------------------- handover */

    private function handover(array $args, ChatConversation $conversation): array
    {
        $conversation->forceFill(['ai_active' => false, 'needs_human' => true])->save();

        return [
            'ok' => true,
            'handover' => true,
            'reason' => Str::limit(trim((string) ($args['reason'] ?? 'Customer asked for a human agent')), 180),
            'message' => LiveChatConfig::get('livechat_handover_message'),
        ];
    }
}
