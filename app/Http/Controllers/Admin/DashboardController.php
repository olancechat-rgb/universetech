<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\RmaRequest;
use App\Models\Review;
use App\Models\Vendor;
use App\Models\VendorPayout;
use App\Support\ProductCard;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $today = now()->startOfDay();
        $weekAgo = now()->subDays(6)->startOfDay();

        $revenue = fn ($from) => (float) Order::query()
            ->whereNotIn('status', ['cancelled', 'returned'])
            ->when($from, fn ($q) => $q->where('placed_at', '>=', $from))
            ->sum('total');

        $ordersToday = Order::query()->where('placed_at', '>=', $today)->count();
        $ordersWeek = Order::query()->where('placed_at', '>=', $weekAgo)->count();
        $customers = \App\Models\User::query()->whereHas('role', fn ($q) => $q->where('key', 'customer'))->count();
        $commission = (float) Order::query()->where('status', 'delivered')->sum('commission_amount');

        // alerts — everything waiting on an admin decision
        $alerts = [
            ['label' => 'Reviews awaiting moderation', 'count' => Review::query()->where('status', 'pending')->count(), 'url' => route('admin.reviews', ['status' => 'pending']), 'tone' => 'orange'],
            ['label' => 'Open RMA requests', 'count' => RmaRequest::query()->whereIn('status', ['requested', 'approved'])->count(), 'url' => route('admin.rmas'), 'tone' => 'red'],
            ['label' => 'Vendors awaiting verification', 'count' => Vendor::query()->whereIn('status', ['pending', 'under_review'])->count(), 'url' => route('admin.merchants', ['status' => 'pending']), 'tone' => 'blue'],
            ['label' => 'Payout requests', 'count' => VendorPayout::query()->where('status', 'requested')->count(), 'url' => route('admin.payouts'), 'tone' => 'green'],
        ];

        $recentOrders = Order::query()->with(['vendor', 'user'])->latest('placed_at')->limit(8)->get();

        // sales by division (last 30 days)
        $byDivision = Order::query()
            ->whereNotIn('status', ['cancelled', 'returned'])
            ->where('placed_at', '>=', now()->subDays(29)->startOfDay())
            ->selectRaw('ship_division, COUNT(*) as orders, SUM(total) as revenue')
            ->groupBy('ship_division')
            ->orderByDesc('revenue')
            ->get();
        $divMax = (float) $byDivision->max?->revenue ?: 1;

        // top vendors by delivered revenue
        $topVendors = Vendor::query()
            ->withSum(['orders as revenue' => fn ($q) => $q->whereNotIn('status', ['cancelled', 'returned'])], 'total')
            ->withCount('orders')
            ->orderByDesc('revenue')
            ->limit(5)
            ->get();

        return view('admin.dashboard', [
            'revenueToday' => $revenue($today),
            'revenueWeek' => $revenue($weekAgo),
            'revenueLifetime' => $revenue(null),
            'ordersToday' => $ordersToday,
            'ordersWeek' => $ordersWeek,
            'customers' => $customers,
            'commission' => $commission,
            'alerts' => $alerts,
            'recentOrders' => $recentOrders,
            'byDivision' => $byDivision,
            'divMax' => $divMax,
            'topVendors' => $topVendors,
        ]);
    }
}
