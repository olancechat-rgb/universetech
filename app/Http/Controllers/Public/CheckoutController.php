<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Setting;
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
            'paymentMethods' => $this->paymentMethods(),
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
            'payment_method' => ['required', 'string', 'max:20'],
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

        return redirect()->route('public.order.success', $order->order_no);
    }

    /** Payment radio-cards: only enabled methods are selectable. */
    private function paymentMethods(): array
    {
        $codEnabled = (bool) Setting::get('cod_enabled', true);
        $bkashEnabled = (bool) Setting::get('bkash_enabled');
        $nagadEnabled = (bool) Setting::get('nagad_enabled');

        return [
            ['value' => 'cod', 'enabled' => $codEnabled, 'title' => 'Cash on Delivery', 'tag' => 'COD', 'tagClass' => 'tag-cod',
             'sub' => 'Pay the rider in cash when your parcel arrives. Available nationwide.'],
            ['value' => 'bkash', 'enabled' => $bkashEnabled, 'title' => 'bKash', 'tag' => 'bKash', 'tagClass' => 'tag-bkash',
             'sub' => 'Pay from your bKash wallet — a verification prompt is sent to your mobile.', 'disabledNote' => 'Coming soon'],
            ['value' => 'nagad', 'enabled' => $nagadEnabled, 'title' => 'Nagad', 'tag' => 'Nagad', 'tagClass' => 'tag-nagad',
             'sub' => 'Instant wallet payment with your Nagad PIN at the payment step.', 'disabledNote' => 'Coming soon'],
            ['value' => 'card', 'enabled' => false, 'title' => 'Debit / Credit Card', 'tag' => 'VISA · MC · AMEX', 'tagClass' => 'tag-card',
             'sub' => 'VISA, Mastercard and AMEX accepted. EMI from 3 to 12 months on orders over '.\App\Support\Money::format(5000).'.', 'disabledNote' => 'Coming soon'],
            ['value' => 'bank', 'enabled' => false, 'title' => 'Bank Transfer', 'tag' => 'Bank', 'tagClass' => 'tag-bank',
             'sub' => 'Transfer or deposit to our account, then share the transaction ID on hotline 16793.', 'disabledNote' => 'Coming soon'],
        ];
    }
}
