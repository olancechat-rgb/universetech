<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\RmaRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ReturnController extends Controller
{
    /** Orders whose items can be returned: delivered, or shipped long enough ago. */
    private function eligibleOrders()
    {
        return auth('web')->user()->orders()
            ->whereIn('status', [Order::STATUS_DELIVERED, Order::STATUS_SHIPPED, Order::STATUS_CONFIRMED])
            ->with('items.product')
            ->latest('placed_at')
            ->take(20)
            ->get();
    }

    public function index(Request $request): View
    {
        $rmas = auth('web')->user()->hasMany(RmaRequest::class)
            ->with(['order', 'product', 'orderItem'])
            ->latest()
            ->paginate(10)
            ->withQueryString();

        $existing = auth('web')->user()->hasMany(RmaRequest::class)->pluck('order_item_id')->all();

        return view('account.returns', [
            'rmas' => $rmas,
            'orders' => $this->eligibleOrders(),
            'existing' => $existing,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'order_item' => ['required', 'integer'],
            'type' => ['required', 'in:return,warranty,replacement'],
            'reason' => ['required', 'string', 'max:1000'],
        ], [
            'order_item.required' => 'Pick the item you want to return.',
            'reason.required' => 'Please describe the problem so our RMA team can act on it.',
        ]);

        $item = \App\Models\OrderItem::query()
            ->whereKey($validated['order_item'])
            ->whereHas('order', fn ($q) => $q->where('user_id', auth('web')->id()))
            ->first();

        if (! $item) {
            return back()->with('error', 'That order item was not found on your account.');
        }

        $already = RmaRequest::query()
            ->where('order_item_id', $item->id)
            ->where('status', '!=', RmaRequest::STATUS_REJECTED)
            ->exists();

        if ($already) {
            return back()->with('error', 'A request for this item is already open — track it in the table below.');
        }

        $rma = RmaRequest::query()->create([
            'rma_no' => 'TMP-'.uniqid(),
            'user_id' => auth('web')->id(),
            'order_id' => $item->order_id,
            'order_item_id' => $item->id,
            'product_id' => $item->product_id,
            'type' => $validated['type'],
            'reason' => $validated['reason'],
            'status' => RmaRequest::STATUS_REQUESTED,
        ]);
        $rma->update(['rma_no' => sprintf('RA-%s-%05d', now()->format('Y'), $rma->id)]);

        return redirect()->route('account.returns')
            ->with('success', 'Return request '.$rma->rma_no.' submitted. Our RMA team calls you within one working day to schedule the pickup.');
    }
}
