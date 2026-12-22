<?php

namespace App\Http\Controllers\Admin\Branch;

use App\Http\Controllers\Controller;
use App\Models\InventoryMovement;
use App\Models\Warehouse;
use App\Services\Branch\BranchReportService;
use App\Support\Clock;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Admin → Branch & Hub Network → Branch Dashboard (Phase 19).
 *
 * Network-wide by default; pick a branch (?branch=ID) for a single location's numbers.
 * Today + this month sales, stock value, low stock, top products, staff (POS) performance,
 * recent stock movements and pending inter-branch requests (Phase 20).
 */
class DashboardController extends Controller
{
    public function __construct(private readonly BranchReportService $reports)
    {
    }

    public function index(Request $request): View
    {
        $warehouses = Warehouse::query()
            ->with('vendor:id,shop_name')
            ->orderByRaw("CASE WHEN type = 'hub' THEN 1 ELSE 0 END")
            ->orderByDesc('is_default')
            ->orderBy('name')
            ->get();

        $branchId = (int) $request->query('branch', 0);
        $branch = $branchId > 0 ? $warehouses->firstWhere('id', $branchId) : null;
        if (! $branch) {
            $branchId = 0;
        }

        $today = Clock::now()->format('Y-m-d');
        $monthStart = Clock::now()->startOfMonth()->format('Y-m-d');

        $month = $this->reports->summary($monthStart, $today, $branch ? $branch->id : null);
        $todaySummary = $this->reports->summary($today, $today, $branch ? $branch->id : null);

        $scopeWarehouses = $branch ? collect([$branch]) : $warehouses;
        $scopeIds = $scopeWarehouses->pluck('id')->all();

        $stock = $this->reports->stockByWarehouse($scopeIds);
        $stockTotals = ['skus' => 0, 'units' => 0, 'value' => 0.0, 'low' => 0, 'out' => 0];
        foreach ($stock as $s) {
            $stockTotals['skus'] += $s['skus'];
            $stockTotals['units'] += $s['units'];
            $stockTotals['value'] += $s['value'];
            $stockTotals['low'] += $s['low'];
            $stockTotals['out'] += $s['out'];
        }
        $stockTotals['value'] = round($stockTotals['value'], 2);

        $topProducts = $this->reports->topProducts($scopeIds, $monthStart, $today, 5);
        $staff = $this->reports->staffPerformance($scopeIds, $monthStart, $today, 8);
        $lowStock = $this->reports->lowStockItems($branch ? $branch->id : null, 8);
        $recentMovements = InventoryMovement::query()
            ->with(['product:id,name', 'warehouse:id,name,code', 'user:id,name'])
            ->when($scopeIds !== [], fn ($q) => $q->whereIn('warehouse_id', $scopeIds))
            ->orderByDesc('occurred_at')
            ->orderByDesc('id')
            ->limit(10)
            ->get();

        return view('admin.branches.dashboard', [
            'warehouses' => $warehouses,
            'branch' => $branch,
            'month' => $month,
            'today' => $todaySummary,
            'stock' => $stock,
            'stockTotals' => $stockTotals,
            'topProducts' => $topProducts,
            'staff' => $staff,
            'lowStock' => $lowStock,
            'recentMovements' => $recentMovements,
            'pendingRequests' => $this->reports->pendingRequests(),
            'monthStart' => $monthStart,
            'todayDate' => $today,
        ]);
    }
}
