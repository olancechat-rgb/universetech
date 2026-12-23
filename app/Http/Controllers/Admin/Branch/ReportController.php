<?php

namespace App\Http\Controllers\Admin\Branch;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\PosReturn;
use App\Models\Warehouse;
use App\Services\Branch\BranchReportService;
use App\Services\OrderStatusService;
use App\Support\Clock;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Admin → Branch & Hub Network → Branch Sales + Branch Profit & Loss (Phase 19).
 *
 * Branch P&L:  Sales − Sales Return − COGS − Branch Expenses − Staff Commission = Branch Profit
 * (Staff Commission = net commission ledger rows of the branch for the period — Phase 21.)
 */
class ReportController extends Controller
{
    public function __construct(
        private readonly BranchReportService $reports,
        private readonly OrderStatusService $statuses,
    ) {
    }

    public function sales(Request $request): View
    {
        [$from, $to] = $this->reports->range($request->query('from'), $request->query('to'));

        $warehouses = $this->warehouseList();
        $branchId = (int) $request->query('branch', 0);
        if ($branchId > 0 && ! $warehouses->contains('id', $branchId)) {
            $branchId = 0;
        }

        $channel = (string) $request->query('channel', 'all');
        if (! in_array($channel, ['all', 'pos', 'online'], true)) {
            $channel = 'all';
        }

        $summary = $this->reports->summary($from, $to, $branchId ?: null);
        $scopeIds = $branchId > 0 ? [$branchId] : $warehouses->pluck('id')->all();
        $saleKeys = $this->statuses->saleKeys();
        $fromUtc = Clock::startOfLocalDay($from);
        $toUtc = Clock::endOfLocalDay($to);

        $query = Order::query()
            ->with(['warehouse:id,name,code,type', 'vendor:id,shop_name', 'creator:id,name'])
            ->withCount('items')
            ->whereIn('warehouse_id', $scopeIds)
            ->whereBetween('placed_at', [$fromUtc, $toUtc]);

        if ($channel === 'pos') {
            $query->where('channel', Order::CHANNEL_POS);
        } elseif ($channel === 'online') {
            $query->where('channel', '!=', Order::CHANNEL_POS)->whereIn('status', $saleKeys);
        } else {
            $query->where(function ($w) use ($saleKeys) {
                $w->where('channel', Order::CHANNEL_POS)->orWhere(function ($x) use ($saleKeys) {
                    $x->where('channel', '!=', Order::CHANNEL_POS)->whereIn('status', $saleKeys);
                });
            });
        }

        $orders = $query->orderByDesc('placed_at')->orderByDesc('id')->paginate(20)->withQueryString();

        $returns = PosReturn::query()
            ->with(['order:id,order_no', 'warehouse:id,name,code'])
            ->whereIn('warehouse_id', $scopeIds)
            ->whereBetween('returned_at', [$fromUtc, $toUtc])
            ->orderByDesc('returned_at')
            ->limit(10)
            ->get();

        return view('admin.branches.reports.sales', [
            'from' => $from,
            'to' => $to,
            'warehouses' => $warehouses,
            'branchId' => $branchId,
            'channel' => $channel,
            'summary' => $summary,
            'orders' => $orders,
            'returns' => $returns,
        ]);
    }

    public function profitLoss(Request $request): View
    {
        [$from, $to] = $this->reports->range($request->query('from'), $request->query('to'));

        $warehouses = $this->warehouseList();
        $branchId = (int) $request->query('branch', 0);
        if ($branchId > 0 && ! $warehouses->contains('id', $branchId)) {
            $branchId = 0;
        }

        $summary = $this->reports->summary($from, $to, $branchId ?: null);
        $expenses = $this->reports->expenseBreakdown($from, $to, $branchId ?: null);
        $daily = $branchId > 0 ? $this->reports->dailyBreakdown($branchId, $from, $to) : [];

        return view('admin.branches.reports.profit-loss', [
            'from' => $from,
            'to' => $to,
            'warehouses' => $warehouses,
            'branchId' => $branchId,
            'branch' => $branchId > 0 ? $warehouses->firstWhere('id', $branchId) : null,
            'summary' => $summary,
            'expenses' => $expenses,
            'daily' => $daily,
        ]);
    }

    private function warehouseList()
    {
        return Warehouse::query()
            ->orderByRaw("CASE WHEN type = 'hub' THEN 1 ELSE 0 END")
            ->orderByDesc('is_default')
            ->orderBy('name')
            ->get(['id', 'name', 'code', 'type', 'vendor_id', 'is_default']);
    }
}
