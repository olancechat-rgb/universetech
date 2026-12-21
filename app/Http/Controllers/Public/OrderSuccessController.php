<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Order;
use Illuminate\View\View;

class OrderSuccessController extends Controller
{
    public function show(string $orderNo): View
    {
        $order = Order::query()
            ->where('order_no', $orderNo)
            ->with(['items.product', 'vendor', 'statusLogs' => fn ($q) => $q->oldest()])
            ->firstOrFail();

        return view('public.order-success', ['order' => $order]);
    }
}
