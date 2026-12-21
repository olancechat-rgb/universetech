<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\OrderStatusService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class OrderController extends Controller
{
    public function __construct(private readonly OrderStatusService $statuses)
    {
    }

    public function index(Request $request): View
    {
        $status = $request->query('status');
        $valid = is_string($status) && in_array($status, $this->statuses->keys(), true) ? $status : null;

        $orders = auth('web')->user()->orders()
            ->with(['vendor', 'statusRecord'])
            ->when($valid, fn ($q) => $q->where('status', $valid))
            ->latest('placed_at')
            ->paginate(10)
            ->withQueryString();

        return view('account.orders', [
            'orders' => $orders,
            'status' => $valid,
            'statuses' => $this->statuses->activeList(),
            'counts' => auth('web')->user()->orders()
                ->selectRaw('status, count(*) as n')
                ->groupBy('status')
                ->pluck('n', 'status'),
        ]);
    }

    public function show(Order $order): View
    {
        $this->authorizeOrder($order);

        $order->load(['items.product.coverImage', 'vendor', 'payments', 'shipment', 'statusRecord']);

        return view('account.order-details', [
            'order' => $order,
            'logs' => $order->statusLogs()->reorder()->oldest()->get(),
            'statuses' => $this->statuses->activeList(),
        ]);
    }

    public function cancel(Request $request, Order $order): RedirectResponse
    {
        $this->authorizeOrder($order);

        if (! $order->canBeCancelled()) {
            return back()->with('error', 'This order has already progressed too far to cancel online. Call hotline 16793 for help.');
        }

        // Stock return + refund happen inside the cancelled-group hook of the status engine.
        $this->statuses->change(
            $order,
            'cancelled',
            'Cancelled by the customer from the account dashboard. Stock returned to the hub.',
            'customer',
            auth('web')->id(),
        );

        return back()->with('success', 'Order '.$order->order_no.' cancelled. If you already paid online, the refund starts automatically.');
    }

    private function authorizeOrder(Order $order): void
    {
        abort_unless($order->user_id === auth('web')->id(), 404);
    }
}
