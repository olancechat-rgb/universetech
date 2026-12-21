<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\PaymentGateway;
use App\Services\CartService;
use App\Services\OrderService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CheckoutController extends Controller
{
    public function __construct(
        private readonly CartService $carts,
        private readonly OrderService $orders,
    ) {
    }

    public function index(Request $request): View|RedirectResponse
    {
        $cart = $this->carts->resolve($request);
        $summary = $cart ? $this->carts->summary($cart) : null;

        if (! $summary || $summary['items']->isEmpty()) {
            return redirect()->route('public.cart.index')->with('error', 'Your cart is empty — add something before checking out.');
        }

        $user = auth('web')->user();
        $default = $user?->addresses()->where('is_default', true)->first();

        return view('public.checkout', [
            'summary' => $summary,
            'prefill' => [
                'name' => old('customer_name', $default?->receiver_name ?? $user?->name),
                'phone' => old('customer_phone', $default?->phone ?? $user?->phone),
                'email' => old('customer_email', $user?->email),
                'address' => old('ship_address', $default?->street),
                'area' => old('ship_area', $default?->area),
                'city' => old('ship_city', $default?->city),
                'division' => old('ship_division', $default?->division),
                'landmark' => old('ship_landmark', $default?->landmark),
                'note' => old('note'),
            ],
            'paymentGroups' => $this->paymentGroups(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'customer_name' => ['required', 'string', 'max:120'],
            'customer_phone' => ['required', 'string', 'max:30', 'regex:/^01[3-9]\d{8}$/'],
            'customer_email' => ['nullable', 'email', 'max:150'],
            'ship_division' => ['required', 'string', 'max:60'],
            'ship_city' => ['required', 'string', 'max:80'],
            'ship_area' => ['nullable', 'string', 'max:100'],
            'ship_address' => ['required', 'string', 'max:250'],
            'ship_landmark' => ['nullable', 'string', 'max:150'],
            'note' => ['nullable', 'string', 'max:1000'],
            'payment_method' => ['required', 'string', 'max:30'],
        ], [
            'customer_phone.regex' => 'Enter a valid 11-digit Bangladeshi mobile number (e.g. 01712345678).',
            'ship_division.required' => 'Please choose your delivery area.',
        ]);

        $cart = $this->carts->resolve($request);
        if (! $cart || $cart->items()->count() === 0) {
            return redirect()->route('public.cart.index')->with('error', 'Your cart is empty.');
        }

        try {
            $order = $this->orders->place($cart, $validated);
        } catch (\InvalidArgumentException $e) {
            return redirect()->route('public.cart.index')->with('error', $e->getMessage());
        }

        // The customer who placed the order may open the /pay/{orderNo} page (owner or session).
        $request->session()->push('orders.access', $order->order_no);

        $gateway = PaymentGateway::query()->where('code', $order->payment_method)->first();
        if ($gateway && ! $gateway->isCod()) {
            // Manual (bKash/Nagad/Bank) and online gateways continue on the payment page.
            return redirect()->route('public.pay.show', $order->order_no);
        }

        return redirect()->route('public.order.success', $order->order_no);
    }

    /**
     * Payment radio-cards, grouped from the payment_gateways dictionary (Phase 11B):
     * Cash on Delivery · Mobile & Bank (manual) · Online (hosted gateways). Disabled rows are hidden.
     *
     * @return array<int, array{key: string, label: string, items: array<int, array<string, mixed>>}>
     */
    private function paymentGroups(): array
    {
        $groups = [
            'cod' => ['key' => 'cod', 'label' => 'Cash on Delivery', 'items' => []],
            'manual' => ['key' => 'manual', 'label' => 'Mobile & Bank — pay first, then submit the details', 'items' => []],
            'gateway' => ['key' => 'gateway', 'label' => 'Cards & online banking', 'items' => []],
        ];

        foreach (PaymentGateway::enabledList() as $gateway) {
            $type = isset($groups[$gateway['type']]) ? $gateway['type'] : 'gateway';
            [$tag, $tagClass, $icon] = PaymentGateway::TAGS[$gateway['code']] ?? [strtoupper(substr((string) $gateway['code'], 0, 10)), 'tag-card', 'wallet'];

            $groups[$type]['items'][] = [
                'value' => $gateway['code'],
                'title' => $gateway['name'],
                'tag' => $tag,
                'tagClass' => $tagClass,
                'icon' => $icon,
                'sub' => $gateway['description'] ?: 'Pay securely with '.$gateway['name'].'.',
                'instructions' => $gateway['type'] === PaymentGateway::TYPE_MANUAL ? $gateway['instructions'] : null,
            ];
        }

        return array_values(array_filter($groups, fn (array $g): bool => $g['items'] !== []));
    }
}
