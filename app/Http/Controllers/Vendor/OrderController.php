<?php

namespace App\Http\Controllers\Vendor;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\Vendor\FulfillmentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class OrderController extends Controller
{
    public function __construct(private readonly FulfillmentService $fulfillment)
    {
    }

    public function index(Request $request): View
    {
        $vendor = auth('vendor')->user()->vendor;

        $status = $request->query('status');
        $query = $vendor->orders()->with(['user', 'items'])->latest('placed_at');
        if (in_array($status, Order::STATUSES)) {
            $query->where('status', $status);
        }

        $counts = $vendor->orders()
            ->selectRaw('status, COUNT(*) as c')
            ->groupBy('status')
            ->pluck('c', 'status');

        return view('vendor.orders', [
            'orders' => $query->paginate(15)->withQueryString(),
            'status' => $status,
            'counts' => $counts,
        ]);
    }

    public function show(Order $order): View
    {
        $this->authorizeOrder($order);

        return view('vendor.order-details', [
            'order' => $order->load(['items.product.brand', 'items.product.coverImage', 'user', 'payments', 'shipment']),
            'logs' => $order->statusLogs()->reorder()->oldest()->get(),
            'nextStatus' => $this->fulfillment->nextStatus($order),
            'canAdvance' => $this->fulfillment->canAdvance($order),
        ]);
    }

    /** Advance the order one fulfillment step (confirm / pack / ship / deliver). */
    public function advance(Request $request, Order $order): RedirectResponse
    {
        $this->authorizeOrder($order);

        $validated = $request->validate([
            'courier' => ['nullable', 'string', 'max:80'],
            'tracking' => ['nullable', 'string', 'max:60'],
        ]);

        if (! $this->fulfillment->canAdvance($order)) {
            return back()->with('error', 'This order cannot move forward from '.ucfirst($order->status).'.');
        }

        $this->fulfillment->advance(
            $order,
            $validated['courier'] ?? null,
            $validated['tracking'] ?? null,
        );

        $next = $this->fulfillment->nextStatus($order) ?? $order->status;

        return back()->with('success', match ($order->status) {
            'delivered' => 'Order marked delivered — COD collected and wallet credited.',
            'shipped' => 'Order handed over for delivery with tracking.',
            'processing' => 'Order packed and quality-checked.',
            default => 'Order confirmed — stock reserved for the customer.',
        }.' (Next: '.ucfirst($next === $order->status ? 'done' : $next).')');
    }

    private function authorizeOrder(Order $order): void
    {
        $vendor = auth('vendor')->user()->vendor;
        if ((int) $order->vendor_id !== (int) $vendor->id) {
            abort(404);
        }
    }
}
