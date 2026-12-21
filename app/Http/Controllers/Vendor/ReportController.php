<?php

namespace App\Http\Controllers\Vendor;

use App\Http\Controllers\Controller;
use App\Models\OrderItem;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ReportController extends Controller
{
    public function index(Request $request): View
    {
        $vendor = auth('vendor')->user()->vendor;

        $from = $request->query('from') ? now()->parse($request->query('from'))->startOfDay() : now()->subDays(29)->startOfDay();
        $to = $request->query('to') ? now()->parse($request->query('to'))->endOfDay() : now()->endOfDay();

        $items = OrderItem::query()
            ->where('vendor_id', $vendor->id)
            ->whereHas('order', fn ($q) => $q->whereIn('status', ['delivered', 'shipped'])->whereBetween('placed_at', [$from, $to]))
            ->with(['product.category', 'product.brand', 'order'])
            ->get();

        $orders = $vendor->orders()
            ->whereIn('status', ['delivered', 'shipped'])
            ->whereBetween('placed_at', [$from, $to])
            ->get();

        $revenue = (float) $items->sum('line_total');
        $commission = (float) $items->sum('commission_amount');
        $earnings = $revenue - $commission;

        $byCategory = $items->filter(fn ($i) => $i->product?->category)
            ->groupBy(fn ($i) => $i->product->category->name)
            ->map(fn ($group) => (float) $group->sum('line_total'))
            ->sortDesc();

        $byDay = $orders->groupBy(fn ($o) => $o->placed_at?->format('d M'));

        $topProducts = $items->groupBy('product_id')->map(function ($group) {
            return [
                'name' => $group->first()->product?->name ?? '—',
                'qty' => $group->sum('quantity'),
                'revenue' => (float) $group->sum('line_total'),
            ];
        })->sortByDesc('revenue')->take(8);

        return view('vendor.reports', [
            'from' => $from,
            'to' => $to,
            'orders' => $orders,
            'items' => $items,
            'revenue' => $revenue,
            'commission' => $commission,
            'earnings' => $earnings,
            'byCategory' => $byCategory,
            'byDay' => $byDay,
            'topProducts' => $topProducts,
        ]);
    }
}
