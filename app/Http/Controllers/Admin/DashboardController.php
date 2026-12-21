<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\ContactMessage;
use App\Models\Order;
use App\Models\Product;
use App\Models\Review;
use App\Models\RmaRequest;
use App\Models\ServiceRequest;
use App\Models\Vendor;
use App\Models\VendorPayout;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        // Calendar days are resolved in the store timezone (Settings → Timezone), then expressed as UTC bounds
        // because every timestamp column is stored in UTC.
        $today = \App\Support\Clock::today()->utc();
        $weekAgo = \App\Support\Clock::today()->subDays(6)->utc();

        $revenue = fn ($from) => (float) Order::query()
            ->whereNotIn('status', ['cancelled', 'returned'])
            ->when($from, fn ($q) => $q->where('placed_at', '>=', $from))
            ->sum('total');

        $ordersToday = Order::query()->where('placed_at', '>=', $today)->count();
        $ordersWeek = Order::query()->where('placed_at', '>=', $weekAgo)->count();
        $customers = \App\Models\User::query()->whereHas('role', fn ($q) => $q->where('key', 'customer'))->count();
        $commission = (float) Order::query()->where('status', 'delivered')->sum('commission_amount');

        // pending admin work — everything waiting on a decision
        $counts = [
            'pendingReviews' => Review::query()->where('status', 'pending')->count(),
            'openRmas' => RmaRequest::query()->whereIn('status', ['requested', 'approved'])->count(),
            'pendingVendors' => Vendor::query()->whereIn('status', ['pending', 'under_review'])->count(),
            'pendingPayouts' => VendorPayout::query()->where('status', 'requested')->count(),
            'unreadMessages' => ContactMessage::query()->where('is_read', false)->count(),
            'openTickets' => ServiceRequest::query()->whereIn('status', ['new', 'in_progress'])->count(),
        ];

        $alerts = [
            ['label' => 'Reviews awaiting moderation', 'count' => $counts['pendingReviews'], 'url' => route('admin.reviews', ['status' => 'pending']), 'tone' => 'orange'],
            ['label' => 'Open RMA requests', 'count' => $counts['openRmas'], 'url' => route('admin.rmas'), 'tone' => 'red'],
            ['label' => 'Vendors awaiting verification', 'count' => $counts['pendingVendors'], 'url' => route('admin.merchants', ['status' => 'pending']), 'tone' => 'blue'],
            ['label' => 'Payout requests', 'count' => $counts['pendingPayouts'], 'url' => route('admin.payouts'), 'tone' => 'green'],
        ];
        $alertsTotal = array_sum(array_column($alerts, 'count'));

        $recentOrders = Order::query()->with(['vendor', 'user'])->latest('placed_at')->limit(6)->get();

        // ---- KPI extras ----------------------------------------------------
        $shippedCount = Order::query()->where('status', 'shipped')->count();

        $codPending = (float) Order::query()
            ->where('payment_method', 'cod')
            ->where('payment_status', 'unpaid')
            ->whereNotIn('status', ['cancelled', 'returned'])
            ->sum('total');

        $deliveredThisMonth = Order::query()
            ->where('status', 'delivered')
            ->where('placed_at', '>=', \App\Support\Clock::today()->startOfMonth()->utc())
            ->count();

        $stockAgg = DB::table('product_vendor_stock as s')
            ->join('products as p', 'p.id', '=', 's.product_id')
            ->where('s.is_active', 1)
            ->selectRaw('COALESCE(SUM(s.quantity), 0) as units, COALESCE(SUM(s.quantity * COALESCE(s.price_override, p.price)), 0) as value')
            ->first();
        $stockUnits = (int) ($stockAgg->units ?? 0);
        $stockValue = (float) ($stockAgg->value ?? 0);

        // ---- Category & Business Unit Sales & Stock Today -------------------
        $todaySales = DB::table('order_items as oi')
            ->join('orders as o', 'o.id', '=', 'oi.order_id')
            ->join('products as p', 'p.id', '=', 'oi.product_id')
            ->where('o.placed_at', '>=', $today)
            ->whereNotIn('o.status', ['cancelled', 'returned'])
            ->selectRaw('p.category_id, COUNT(DISTINCT o.id) as orders, SUM(oi.line_total) as sales')
            ->groupBy('p.category_id')
            ->get()->keyBy('category_id');

        $catProductCounts = Product::query()
            ->selectRaw('category_id, COUNT(*) as c')
            ->groupBy('category_id')
            ->pluck('c', 'category_id');

        $catStock = DB::table('product_vendor_stock as s')
            ->join('products as p', 'p.id', '=', 's.product_id')
            ->where('s.is_active', 1)
            ->selectRaw('p.category_id, SUM(s.quantity) as units')
            ->groupBy('p.category_id')
            ->pluck('units', 'category_id');

        $categoryRows = Category::query()->whereNull('parent_id')->orderBy('name')->get()
            ->map(function (Category $cat) use ($todaySales, $catProductCounts, $catStock) {
                $sold = $todaySales->get($cat->id);
                $orders = (int) ($sold->orders ?? 0);
                $sales = (float) ($sold->sales ?? 0);
                $stock = (int) ($catStock[$cat->id] ?? 0);

                [$tone, $label] = match (true) {
                    $orders > 0 => ['success', 'Active'],
                    $stock === 0 => ['danger', 'Out of Stock'],
                    $stock <= 50 => ['danger', 'Low Stock Alert'],
                    default => ['info', 'In Stock'],
                };

                return (object) [
                    'id' => $cat->id,
                    'name' => $cat->name,
                    'orders' => $orders,
                    'sales' => $sales,
                    'products' => (int) ($catProductCounts[$cat->id] ?? 0),
                    'stock' => $stock,
                    'tone' => $tone,
                    'status' => $label,
                ];
            })
            ->filter(fn ($row) => $row->products > 0 || $row->sales > 0)
            ->sortBy([['sales', 'desc'], ['stock', 'asc']])
            ->take(5)
            ->values();

        // ---- Payment Method & Collection Summary (last 30 days) -------------
        $payLabels = [
            'cod' => 'Cash on Delivery (COD)',
            'bkash' => 'bKash',
            'nagad' => 'Nagad',
            'rocket' => 'Rocket',
            'card' => 'Card / EMI',
            'bank' => 'Bank Transfer',
        ];
        $paymentRows = Order::query()
            ->where('placed_at', '>=', \App\Support\Clock::today()->subDays(29)->utc())
            ->whereNotIn('status', ['cancelled', 'returned'])
            ->selectRaw("payment_method, COUNT(*) as tx, SUM(total) as collection, SUM(CASE WHEN payment_status = 'paid' THEN 1 ELSE 0 END) as paid")
            ->groupBy('payment_method')
            ->orderByDesc('collection')
            ->get()
            ->map(function ($row) use ($payLabels) {
                $tx = (int) $row->tx;
                $paid = (int) $row->paid;
                $allPaid = $tx > 0 && $paid === $tx;

                [$tone, $label] = match (true) {
                    $allPaid => ['success', 'Auto-Settled'],
                    $row->payment_method === 'cod' => ['pending', 'In Transit'],
                    default => ['pending', 'Pending'],
                };

                return (object) [
                    'method' => $row->payment_method,
                    'name' => $payLabels[$row->payment_method] ?? ucfirst((string) $row->payment_method),
                    'tx' => $tx,
                    'collection' => (float) $row->collection,
                    'tone' => $tone,
                    'status' => $label,
                ];
            });

        // ---- sales by division (last 30 days) — kept for Reports-style widgets
        $byDivision = Order::query()
            ->whereNotIn('status', ['cancelled', 'returned'])
            ->where('placed_at', '>=', \App\Support\Clock::today()->subDays(29)->utc())
            ->selectRaw('ship_division, COUNT(*) as orders, SUM(total) as revenue')
            ->groupBy('ship_division')
            ->orderByDesc('revenue')
            ->get();
        $divMax = (float) $byDivision->max?->revenue ?: 1;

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
            'alertsTotal' => $alertsTotal,
            'counts' => $counts,
            'recentOrders' => $recentOrders,
            'shippedCount' => $shippedCount,
            'codPending' => $codPending,
            'deliveredThisMonth' => $deliveredThisMonth,
            'stockUnits' => $stockUnits,
            'stockValue' => $stockValue,
            'categoryRows' => $categoryRows,
            'paymentRows' => $paymentRows,
            'byDivision' => $byDivision,
            'divMax' => $divMax,
            'topVendors' => $topVendors,
        ]);
    }
}
