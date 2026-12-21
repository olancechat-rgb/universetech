<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderStatusLog;
use App\Models\Payment;
use App\Models\VendorStockMovement;
use App\Support\ProductCard;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class OrderController extends Controller
{
    public function index(Request $request): View
    {
        $status = $request->query('status');
        $query = Order::query()->with(['vendor', 'user'])->latest('placed_at');
        if (in_array($status, Order::STATUSES)) {
            $query->where('status', $status);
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
        ]);
    }

    public function show(Order $order): View
    {
        return view('admin.order-details', [
            'order' => $order->load(['items.product.brand', 'user', 'payments', 'shipment', 'vendor']),
            'logs' => $order->statusLogs()->reorder()->oldest()->get(),
        ]);
    }

    /** Cancel an order from the admin side (stock restored, refund note recorded). */
    public function cancel(Request $request, Order $order): RedirectResponse
    {
        $validated = $request->validate([
            'reason' => ['required', 'string', 'max:250'],
        ]);

        if ($order->status === 'cancelled' || $order->status === 'delivered') {
            return back()->with('error', ucfirst($order->status).' orders cannot be cancelled — use the return flow instead.');
        }

        \DB::transaction(function () use ($order, $validated): void {
            foreach ($order->items as $item) {
                $stock = \App\Models\ProductVendorStock::query()
                    ->where('product_id', $item->product_id)
                    ->where('vendor_id', $order->vendor_id)
                    ->first();
                if ($stock) {
                    $stock->forceFill(['quantity' => $stock->quantity + $item->quantity])->saveQuietly();
                    VendorStockMovement::query()->create([
                        'product_vendor_stock_id' => $stock->id,
                        'type' => 'return',
                        'quantity_change' => $item->quantity,
                        'quantity_after' => $stock->quantity,
                        'note' => 'Order '.$order->order_no.' cancelled by admin',
                        'user_id' => auth('admin')->id(),
                    ]);
                }
            }

            if ($order->payment_status === Order::PAYMENT_PAID) {
                Payment::query()->where('order_id', $order->id)->update([
                    'status' => Payment::STATUS_REFUNDED,
                    'note' => 'Refund initiated after admin cancellation',
                ]);
                $order->payment_status = Order::PAYMENT_REFUNDED;
            }

            $order->status = Order::STATUS_CANCELLED;
            $order->save();

            OrderStatusLog::query()->create([
                'order_id' => $order->id,
                'status' => Order::STATUS_CANCELLED,
                'note' => 'Cancelled by admin: '.$validated['reason'],
                'user_id' => auth('admin')->id(),
            ]);
        });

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
            'user_id' => auth('admin')->id(),
        ]);

        return back()->with('success', 'Order '.$order->order_no.' re-assigned to '.$vendor->shop_name.'.');
    }
}
