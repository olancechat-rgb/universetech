<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\PaymentGateway;
use App\Services\Payments\PaymentException;
use App\Services\Payments\PaymentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;

/**
 * Public payment page + gateway callbacks (Phase 11B).
 *
 *   GET  /pay/{orderNo}                    → payment page (manual instructions/forms + "Pay now" gateway buttons)
 *   POST /pay/{orderNo}/manual             → submitManual (sender number, TrxID, optional screenshot)
 *   POST /pay/{orderNo}/gateway/{code}     → initiate → redirect to the gateway
 *   GET|POST /payment/{gateway}/{action}   → success | fail | cancel | ipn (CSRF-exempt, see bootstrap/app.php)
 *
 * Access: the order owner (auth:web) or the session that placed the order (orders.access list).
 */
class PaymentController extends Controller
{
    public function show(Request $request, string $orderNo, PaymentService $payments): View
    {
        $order = $this->resolveOrder($orderNo);
        $this->authorizeAccess($order);

        $gateways = PaymentGateway::enabledList();

        return view('public.pay', [
            'order' => $order,
            'manualGateways' => array_values(array_filter($gateways, fn (array $g): bool => $g['type'] === PaymentGateway::TYPE_MANUAL)),
            'onlineGateways' => array_values(array_filter($gateways, fn (array $g): bool => $g['type'] === PaymentGateway::TYPE_GATEWAY)),
            'outstanding' => $payments->outstanding($order),
        ]);
    }

    public function submitManual(Request $request, string $orderNo, PaymentService $payments): RedirectResponse
    {
        $order = $this->resolveOrder($orderNo);
        $this->authorizeAccess($order);

        $validated = $request->validate([
            'gateway_code' => ['required', 'string', 'max:30'],
            'sender_number' => ['required', 'string', 'max:30'],
            'transaction_id' => ['required', 'string', 'max:100'],
            'screenshot' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
        ], [
            'sender_number.required' => 'Enter the number you sent the money from (or the account / reference used).',
            'transaction_id.required' => 'Enter the Transaction ID (TrxID) from your payment confirmation SMS.',
            'screenshot.mimes' => 'The screenshot must be a JPG, PNG or WebP image.',
            'screenshot.max' => 'The screenshot may not be larger than 4 MB.',
        ]);

        try {
            $payments->submitManual($order, $validated);
        } catch (PaymentException $e) {
            return redirect()->route('public.pay.show', $order->order_no)->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('public.pay.show', $order->order_no)
            ->with('success', 'Payment information submitted — our team will verify it shortly.');
    }

    public function gateway(Request $request, string $orderNo, string $code, PaymentService $payments): RedirectResponse
    {
        $order = $this->resolveOrder($orderNo);
        $this->authorizeAccess($order);

        try {
            $url = $payments->initiate($order, $code);
        } catch (PaymentException $e) {
            return redirect()->route('public.pay.show', $order->order_no)->with('error', $e->getMessage());
        }

        return redirect()->away($url);
    }

    /** Gateway return / webhook endpoint: /payment/{gateway}/success|fail|cancel|ipn */
    public function callback(Request $request, string $gateway, string $action, PaymentService $payments): RedirectResponse|Response
    {
        if (! in_array($action, ['success', 'fail', 'cancel', 'ipn'], true)) {
            abort(404);
        }

        try {
            $result = $payments->verifyCallback($gateway, $action, $request);
        } catch (\Throwable $e) {
            Log::warning('Payment callback crashed ['.$gateway.'/'.$action.']: '.$e->getMessage());
            $result = ['outcome' => null, 'payment' => null, 'message' => 'Callback error.'];
        }

        // Server-to-server IPN / webhook: plain acknowledgement, no redirect.
        if ($action === 'ipn') {
            return response($result['outcome'] ? 'OK' : 'IGNORED', 200, ['Content-Type' => 'text/plain']);
        }

        $payment = $result['payment'] ?? null;
        $order = $payment?->order;
        if (! $order) {
            return redirect()->route('home')->with('error', 'We could not match that payment to an order. Please contact support if you were charged.');
        }

        // Keep the pay page reachable for this browser even if the session had been cleared.
        $access = (array) $request->session()->get('orders.access', []);
        if (! in_array($order->order_no, $access, true)) {
            $request->session()->push('orders.access', $order->order_no);
        }

        $target = redirect()->route('public.pay.show', $order->order_no);

        return match ($result['outcome']) {
            'paid' => $target->with('success', 'Payment received — thank you! This order is now marked as paid.'),
            'failed' => $target->with('error', $result['message'] ?: 'The payment failed — you can try again below.'),
            'cancelled' => $target->with('error', 'Payment cancelled — you can try again below.'),
            default => $target->with('success', $result['message'] ?: 'Payment is being processed — this page updates as soon as the gateway confirms.'),
        };
    }

    private function resolveOrder(string $orderNo): Order
    {
        return Order::query()
            ->where('order_no', $orderNo)
            ->with(['items.product', 'payments', 'vendor'])
            ->firstOrFail();
    }

    /** Only the order owner (logged-in customer) or the session that placed the order may pay/open it. */
    private function authorizeAccess(Order $order): void
    {
        $userId = auth('web')->id();
        if ($userId && (int) $order->user_id === (int) $userId) {
            return;
        }

        $access = session('orders.access', []);
        if (is_array($access) && in_array($order->order_no, $access, true)) {
            return;
        }

        abort(404);
    }
}
