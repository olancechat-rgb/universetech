<?php

namespace App\Http\Controllers\Vendor;

use App\Http\Controllers\Controller;
use App\Services\OrderStatusService;
use App\Services\Vendor\FulfillmentService;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(
        private readonly FulfillmentService $fulfillment,
        private readonly OrderStatusService $statuses,
    ) {
    }

    public function index(): View
    {
        $vendor = auth('vendor')->user()->vendor;

        // Status keys come from the admin-editable dictionary (state groups), so custom
        // in-progress / sale-counting statuses are counted exactly like the system ones.
        $pendingKeys = $this->statuses->keysInGroup('pending');
        $progressKeys = $this->statuses->keysInGroup('in_progress');
        $saleKeys = $this->statuses->saleKeys();

        $orders = $vendor->orders()
            ->whereIn('status', array_merge($pendingKeys, $progressKeys))
            ->latest('placed_at')
            ->with('user')
            ->limit(8)
            ->get();

        $toFulfill = $vendor->orders()->whereIn('status', $pendingKeys)->count();
        $inTransit = $vendor->orders()->whereIn('status', $progressKeys)->count();
        $lifetime = (float) $vendor->orders()->whereIn('status', $saleKeys)->sum('total');

        $stockRows = $vendor->stockRows()->where('is_active', true)->get();
        $stockValue = 0.0;
        $lowStock = 0;
        $outOfStock = 0;
        foreach ($stockRows as $row) {
            $price = $row->price_override ?? $row->product?->price;
            $stockValue += (float) $price * $row->quantity;
            if ($row->quantity === 0) { $outOfStock++; }
            elseif ($row->quantity <= max(1, $row->low_stock_threshold)) { $lowStock++; }
        }

        $walletBalance = (float) \App\Models\VendorWalletTransaction::query()
            ->where('vendor_id', $vendor->id)->sum('amount');

        // last 7 days sales (delivered + shipped) — calendar days in the store timezone
        $days = collect(range(6, 0))->map(function ($d) {
            return \App\Support\Clock::today()->subDays($d);
        });
        $sales = $vendor->orders()
            ->whereIn('status', $saleKeys)
            ->where('placed_at', '>=', $days->first()->copy()->utc())
            ->get()
            ->groupBy(fn ($o) => \App\Support\Clock::display($o->placed_at, 'Y-m-d'));
        $chart = $days->map(function ($day) use ($sales) {
            return [
                'label' => $day->format('D'),
                'total' => (float) $sales->get($day->format('Y-m-d'), collect())->sum('total'),
            ];
        });

        $topProducts = \App\Models\OrderItem::query()
            ->where('vendor_id', $vendor->id)
            ->whereHas('order', fn ($q) => $q->whereIn('status', $saleKeys))
            ->selectRaw('product_id, SUM(quantity) as qty, SUM(line_total) as revenue')
            ->groupBy('product_id')
            ->with('product.brand')
            ->orderByDesc('revenue')
            ->limit(5)
            ->get();

        return view('vendor.dashboard', [
            'vendor' => $vendor,
            'orders' => $orders,
            'toFulfill' => $toFulfill,
            'inTransit' => $inTransit,
            'lifetime' => $lifetime,
            'lowStock' => $lowStock,
            'outOfStock' => $outOfStock,
            'stockValue' => $stockValue,
            'walletBalance' => $walletBalance,
            'chart' => $chart,
            'chartMax' => max(1, $chart->max('total')),
            'topProducts' => $topProducts,
        ]);
    }
}
