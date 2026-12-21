<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderStatusLog;
use App\Models\ProductVendorStock;
use App\Models\VendorStockMovement;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class OrderController extends Controller
{
    public function index(Request $request): View
    {
        $status = $request->query('status');
        $valid = in_array($status, Order::STATUSES, true) ? $status : null;

        $orders = auth('web')->user()->orders()
            ->with('vendor')
            ->when($valid, fn ($q) => $q->where('status', $valid))
            ->latest('placed_at')
            ->paginate(10)
            ->withQueryString();

        return view('account.orders', [
            'orders' => $orders,
            'status' => $valid,
            'counts' => auth('web')->user()->orders()
                ->selectRaw('status, count(*) as n')
                ->groupBy('status')
                ->pluck('n', 'status'),
        ]);
    }

    public function show(Order $order): View
    {
        $this->authorizeOrder($order);

        $order->load(['items.product.coverImage', 'vendor', 'payments', 'shipment']);

        return view('account.order-details', [
            'order' => $order,
            'logs' => $order->statusLogs()->reorder()->oldest()->get(),
        ]);
    }

    public function cancel(Request $request, Order $order): RedirectResponse
    {
        $this->authorizeOrder($order);

        if (! $order->canBeCancelled()) {
            return back()->with('error', 'This order has already progressed too far to cancel online. Call hotline 16793 for help.');
        }

        \DB::transaction(function () use ($order) {
            // Restock each item at its hub
            foreach ($order->items as $item) {
                $stock = ProductVendorStock::query()
                    ->where('product_id', $item->product_id)
                    ->where('vendor_id', $item->vendor_id)
                    ->lockForUpdate()
                    ->first();

                if ($stock) {
                    $stock->forceFill(['quantity' => $stock->quantity + $item->quantity])->saveQuietly();
                    VendorStockMovement::query()->create([
                        'product_vendor_stock_id' => $stock->id,
                        'type' => 'return',
                        'quantity_change' => $item->quantity,
                        'quantity_after' => $stock->quantity,
                        'note' => 'Order '.$order->order_no.' cancelled by customer',
                        'user_id' => $order->user_id,
                    ]);
                }
            }

            $order->update(['status' => Order::STATUS_CANCELLED]);
            OrderStatusLog::query()->create([
                'order_id' => $order->id,
                'status' => Order::STATUS_CANCELLED,
                'note' => 'Cancelled by the customer from the account dashboard. Stock returned to the hub.',
                'actor_type' => 'customer',
                'actor_id' => $order->user_id,
            ]);
        });

        return back()->with('success', 'Order '.$order->order_no.' cancelled. If you already paid online, the refund starts automatically.');
    }

    private function authorizeOrder(Order $order): void
    {
        abort_unless($order->user_id === auth('web')->id(), 404);
    }
}
