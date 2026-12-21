<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Vendor;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ReportController extends Controller
{
    public function index(Request $request): View
    {
        $from = $request->query('from') ? now()->parse($request->query('from'))->startOfDay() : now()->subDays(29)->startOfDay();
        $to = $request->query('to') ? now()->parse($request->query('to'))->endOfDay() : now()->endOfDay();

        $orders = Order::query()
            ->whereNotIn('status', ['cancelled', 'returned'])
            ->whereBetween('placed_at', [$from, $to])
            ->get();
        $items = OrderItem::query()
            ->whereHas('order', fn ($q) => $q->whereNotIn('status', ['cancelled', 'returned'])->whereBetween('placed_at', [$from, $to]))
            ->with(['product.category', 'product.brand'])
            ->get();

        $revenue = (float) $orders->sum('total');
        $commission = (float) $orders->sum('commission_amount');

        $byDay = $orders->groupBy(fn ($o) => $o->placed_at?->format('d M'))->map(fn ($g) => (float) $g->sum('total'));
        $byCategory = $items->filter(fn ($i) => $i->product?->category)
            ->groupBy(fn ($i) => $i->product->category->name)
            ->map(fn ($g) => (float) $g->sum('line_total'))
            ->sortDesc();
        $byVendor = Vendor::query()
            ->withSum(['orders as revenue' => fn ($q) => $q->whereNotIn('status', ['cancelled', 'returned'])->whereBetween('placed_at', [$from, $to])], 'total')
            ->get()
            ->filter(fn ($v) => (float) $v->revenue > 0)
            ->sortByDesc('revenue');
        $topProducts = $items->groupBy('product_id')->map(function ($group) {
            return [
                'name' => $group->first()->product?->name ?? '—',
                'qty' => $group->sum('quantity'),
                'revenue' => (float) $group->sum('line_total'),
            ];
        })->sortByDesc('revenue')->take(10);

        return view('admin.reports', [
            'from' => $from,
            'to' => $to,
            'orders' => $orders,
            'revenue' => $revenue,
            'commission' => $commission,
            'byDay' => $byDay,
            'byCategory' => $byCategory,
            'byVendor' => $byVendor,
            'topProducts' => $topProducts,
        ]);
    }
}
