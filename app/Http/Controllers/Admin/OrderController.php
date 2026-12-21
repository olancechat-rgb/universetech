<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderStatusLog;
use App\Services\OrderStatusService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class OrderController extends Controller
{
    public function index(Request $request, OrderStatusService $statuses): View
    {
        $status = $request->query('status');
        $activeKeys = $statuses->keys();
        $query = Order::query()->with(['vendor', 'user'])->latest('placed_at');
        if (is_string($status) && in_array($status, $activeKeys, true)) {
            $query->where('status', $status);
        } else {
            $status = null;
        }
        $search = trim((string) $request->query('q'));
        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('order_no', 'like', '%'.$search.'%')
                    ->orWhere('customer_name', 'like', '%'.$search.'%')
                    ->orWhere('customer_phone', 'like', '%'.$search.'%');
            });
        }

        $counts = Order::query()->selectRaw('status, COUNT(*) as c')->groupBy('status')->pluck('c', 'status');

        return view('admin.orders', [
            'orders' => $query->paginate(15)->withQueryString(),
            'status' => $status,
            'search' => $search,
            'counts' => $counts,
            'statuses' => $statuses->activeList(),
        ]);
    }

    public function show(Order $order, OrderStatusService $statuses): View
    {
        return view('admin.order-details', [
            'order' => $order->load(['items.product.brand', 'user', 'payments', 'shipment', 'vendor', 'statusRecord']),
            'logs' => $order->statusLogs()->reorder()->oldest()->get(),
            'statuses' => $statuses->activeList(),
        ]);
    }

    /** Move an order to any active status through the Order Status Engine (Update Status card). */
    public function updateStatus(Request $request, Order $order, OrderStatusService $statuses): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'string', 'max:30'],
            'note' => ['nullable', 'string', 'max:300'],
        ]);

        $changed = $statuses->change($order, $validated['status'], $validated['note'] ?? null, 'admin', auth('admin')->id());
        $name = $statuses->badge($validated['status'])['name'];

        if (! $changed) {
            return back()->with('status', 'Order '.$order->order_no.' is already '.$name.'.');
        }

        return back()->with('success', 'Order '.$order->order_no.' moved to '.$name.'.');
    }

    /** Cancel an order from the admin side — delegates to the cancelled-group hook (stock restored, refund note recorded). */
    public function cancel(Request $request, Order $order, OrderStatusService $statuses): RedirectResponse
    {
        $validated = $request->validate([
            'reason' => ['required', 'string', 'max:250'],
        ]);

        if ($order->status === 'cancelled' || $statuses->badge($order->status)['state_group'] === 'completed') {
            return back()->with('error', ucfirst($order->status).' orders cannot be cancelled — use the return flow instead.');
        }

        $statuses->change($order, 'cancelled', 'Cancelled by admin: '.$validated['reason'], 'admin', auth('admin')->id());

        return back()->with('success', 'Order '.$order->order_no.' cancelled — stock restored to the hub.');
    }

    /** Re-assign a pending order to a different hub. */
    public function reassign(Request $request, Order $order): RedirectResponse
    {
        $validated = $request->validate([
            'vendor' => ['required', 'integer', 'exists:vendors,id'],
        ]);

        if ($order->status !== Order::STATUS_PENDING) {
            return back()->with('error', 'Only pending orders can be re-assigned.');
        }

        $vendor = \App\Models\Vendor::query()->approved()->findOrFail($validated['vendor']);
        $order->update(['vendor_id' => $vendor->id]);

        OrderStatusLog::query()->create([
            'order_id' => $order->id,
            'status' => Order::STATUS_PENDING,
            'note' => 'Re-assigned to '.$vendor->shop_name.' by admin',
            'actor_type' => 'admin',
            'actor_id' => auth('admin')->id(),
        ]);

        return back()->with('success', 'Order '.$order->order_no.' re-assigned to '.$vendor->shop_name.'.');
    }
}
