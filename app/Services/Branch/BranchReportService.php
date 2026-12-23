<?php

namespace App\Services\Branch;

use App\Models\Account;
use App\Models\Order;
use App\Models\User;
use App\Models\Warehouse;
use App\Models\WarehouseStock;
use App\Services\Accounts\LedgerService;
use App\Services\OrderStatusService;
use App\Support\Clock;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * BranchReportService (Phase 19) — every number behind the Branch & Hub Network pages.
 *
 * Attribution: orders.warehouse_id is the branch (POS counter) or the fulfilling hub warehouse (online).
 *
 *   Sales        POS      → order.total (every POS sale; POS returns are subtracted separately)
 *                Online   → goods value (subtotal − discount) of delivered / sale-counting orders
 *   Sales Return POS      → pos_returns.amount in the period
 *   COGS         snapshot → order_items.unit_cost × qty (POS) and orders.cost_amount (online),
 *                           minus the cost of returned POS lines
 *   Expenses              → expense-account lines of vouchers tagged branch_id (void reversals cancel out).
 *                           The COGS account is left out — auto order_sale vouchers debit COGS (vendor share),
 *                           while COGS here is the cost snapshot above (never double-counted).
 *   Staff Commission      → net staff sales commission ledger rows of the branch for the period (Phase 21):
 *                           earned POS rows minus the clawback rows of POS returns, by entry_date
 *   Branch Profit         → Net Sales − COGS − Branch Expenses − Staff Commission
 */
class BranchReportService
{
    public function __construct(private readonly OrderStatusService $statuses)
    {
    }

    /* ------------------------------------------------------------------ dates */

    /** @return array{0: string, 1: string} valid Y-m-d pair (swapped when reversed); defaults to the current month */
    public function range(?string $from, ?string $to): array
    {
        $today = Clock::now();
        $fromDate = $this->dateOr($from) ?? $today->copy()->startOfMonth()->format('Y-m-d');
        $toDate = $this->dateOr($to) ?? $today->format('Y-m-d');
        if ($fromDate > $toDate) {
            [$fromDate, $toDate] = [$toDate, $fromDate];
        }

        return [$fromDate, $toDate];
    }

    public function dateOr(?string $value): ?string
    {
        $value = is_string($value) ? trim($value) : '';

        return $value !== '' ? Clock::parseLocalDate($value)?->format('Y-m-d') : null;
    }

    /* ------------------------------------------------------------------ P&L */

    /** @return array<string, float|int> zeroed metric row */
    public function blankMetrics(): array
    {
        return [
            'pos_sales' => 0.0, 'pos_orders' => 0,
            'online_sales' => 0.0, 'online_orders' => 0,
            'total_sales' => 0.0,
            'returns' => 0.0, 'returns_count' => 0,
            'net_sales' => 0.0,
            'cogs' => 0.0,
            'gross_profit' => 0.0,
            'expenses' => 0.0,
            'commission' => 0.0,
            'profit' => 0.0,
            'margin' => 0.0,
        ];
    }

    /**
     * Sales / returns / COGS / expenses / profit per branch (or hub) for a local date range.
     *
     * @return array{from: string, to: string, warehouses: \Illuminate\Support\Collection, rows: array<int, array<string, mixed>>, totals: array<string, mixed>}
     */
    public function summary(string $from, string $to, ?int $warehouseId = null): array
    {
        $warehouses = Warehouse::query()
            ->when($warehouseId, fn ($q) => $q->where('id', $warehouseId))
            ->orderByRaw("CASE WHEN type = 'hub' THEN 1 ELSE 0 END")
            ->orderByDesc('is_default')
            ->orderBy('name')
            ->get(['id', 'name', 'code', 'type', 'vendor_id', 'city', 'area', 'is_default', 'is_active']);

        $rows = [];
        foreach ($warehouses as $w) {
            $rows[$w->id] = $this->blankMetrics();
        }
        $ids = $warehouses->pluck('id')->all();

        if ($ids === []) {
            return ['from' => $from, 'to' => $to, 'warehouses' => $warehouses, 'rows' => [], 'totals' => $this->blankMetrics()];
        }

        $fromUtc = Clock::startOfLocalDay($from) ?? Clock::today()->utc();
        $toUtc = Clock::endOfLocalDay($to) ?? Clock::now()->utc();
        $saleKeys = $this->statuses->saleKeys();

        // POS sales — recognised in full at the moment of the sale (returns are subtracted below).
        foreach (DB::table('orders')->where('channel', Order::CHANNEL_POS)->whereIn('warehouse_id', $ids)
            ->whereBetween('placed_at', [$fromUtc, $toUtc])
            ->selectRaw('warehouse_id, COUNT(*) as c, COALESCE(SUM(total), 0) as t')->groupBy('warehouse_id')->get() as $r) {
            $rows[$r->warehouse_id]['pos_sales'] = round((float) $r->t, 2);
            $rows[$r->warehouse_id]['pos_orders'] = (int) $r->c;
        }

        // Online sales attributed to the fulfilling hub — delivered (sale-counting) statuses, goods value.
        foreach (DB::table('orders')->where('channel', '!=', Order::CHANNEL_POS)->whereIn('warehouse_id', $ids)
            ->whereIn('status', $saleKeys)->whereBetween('placed_at', [$fromUtc, $toUtc])
            ->selectRaw('warehouse_id, COUNT(*) as c, COALESCE(SUM(GREATEST(subtotal - discount, 0)), 0) as t, COALESCE(SUM(cost_amount), 0) as cogs')
            ->groupBy('warehouse_id')->get() as $r) {
            $rows[$r->warehouse_id]['online_sales'] = round((float) $r->t, 2);
            $rows[$r->warehouse_id]['online_orders'] = (int) $r->c;
            $rows[$r->warehouse_id]['cogs'] += round((float) $r->cogs, 2);
        }

        // POS returns in the period (refund amount).
        foreach (DB::table('pos_returns')->whereIn('warehouse_id', $ids)->whereBetween('returned_at', [$fromUtc, $toUtc])
            ->selectRaw('warehouse_id, COUNT(*) as c, COALESCE(SUM(amount), 0) as t')->groupBy('warehouse_id')->get() as $r) {
            $rows[$r->warehouse_id]['returns'] = round((float) $r->t, 2);
            $rows[$r->warehouse_id]['returns_count'] = (int) $r->c;
        }

        // COGS — POS: cost snapshot of the items sold minus the cost of returned lines.
        foreach (DB::table('order_items as oi')->join('orders as o', 'o.id', '=', 'oi.order_id')
            ->where('o.channel', Order::CHANNEL_POS)->whereIn('o.warehouse_id', $ids)->whereBetween('o.placed_at', [$fromUtc, $toUtc])
            ->selectRaw('o.warehouse_id, COALESCE(SUM(oi.quantity * COALESCE(oi.unit_cost, 0)), 0) as cogs')->groupBy('o.warehouse_id')->get() as $r) {
            $rows[$r->warehouse_id]['cogs'] += round((float) $r->cogs, 2);
        }
        foreach (DB::table('pos_return_items as pri')
            ->join('pos_returns as pr', 'pr.id', '=', 'pri.pos_return_id')
            ->join('order_items as oi', 'oi.id', '=', 'pri.order_item_id')
            ->whereIn('pr.warehouse_id', $ids)->whereBetween('pr.returned_at', [$fromUtc, $toUtc])
            ->selectRaw('pr.warehouse_id, COALESCE(SUM(pri.quantity * COALESCE(oi.unit_cost, 0)), 0) as cogs')->groupBy('pr.warehouse_id')->get() as $r) {
            $rows[$r->warehouse_id]['cogs'] = round($rows[$r->warehouse_id]['cogs'] - (float) $r->cogs, 2);
        }

        // Branch expenses — branch-tagged vouchers; voided originals + their reversal cancel out naturally.
        foreach ($this->expenseByBranch($from, $to, $ids) as $branchId => $amount) {
            if (isset($rows[$branchId])) {
                $rows[$branchId]['expenses'] = round($amount, 2);
            }
        }

        // Staff sales commission (Phase 21) — net ledger rows of the branch for the period
        // (earned rows minus POS-return clawback rows), attributed by entry_date (local day).
        foreach (DB::table('commission_entries')->whereIn('warehouse_id', $ids)->whereBetween('entry_date', [$from, $to])
            ->selectRaw('warehouse_id, COALESCE(SUM(commission_amount), 0) as amt')->groupBy('warehouse_id')->get() as $r) {
            if (isset($rows[$r->warehouse_id])) {
                $rows[$r->warehouse_id]['commission'] = round((float) $r->amt, 2);
            }
        }

        $totals = $this->blankMetrics();
        foreach ($rows as &$m) {
            $m['total_sales'] = round($m['pos_sales'] + $m['online_sales'], 2);
            $m['net_sales'] = round($m['total_sales'] - $m['returns'], 2);
            $m['cogs'] = round($m['cogs'], 2);
            $m['gross_profit'] = round($m['net_sales'] - $m['cogs'], 2);
            $m['commission'] = round($m['commission'], 2); // Phase 21 — staff sales commission engine
            $m['profit'] = round($m['gross_profit'] - $m['expenses'] - $m['commission'], 2);
            $m['margin'] = $m['net_sales'] > 0.004 ? round($m['profit'] / $m['net_sales'] * 100, 1) : 0.0;

            foreach (['pos_sales', 'pos_orders', 'online_sales', 'online_orders', 'total_sales', 'returns', 'returns_count', 'net_sales', 'cogs', 'gross_profit', 'expenses', 'commission', 'profit'] as $k) {
                $totals[$k] += $m[$k];
            }
        }
        unset($m);

        $totals['margin'] = $totals['net_sales'] > 0.004 ? round($totals['profit'] / $totals['net_sales'] * 100, 1) : 0.0;
        foreach (['pos_sales', 'online_sales', 'total_sales', 'returns', 'net_sales', 'cogs', 'gross_profit', 'expenses', 'commission', 'profit'] as $k) {
            $totals[$k] = round($totals[$k], 2);
        }

        return ['from' => $from, 'to' => $to, 'warehouses' => $warehouses, 'rows' => $rows, 'totals' => $totals];
    }

    /** COGS account id — excluded from branch operating expenses (auto order_sale vouchers debit it). */
    public function cogsAccountId(): ?int
    {
        try {
            return (int) app(LedgerService::class)->accountFor('cogs')->id;
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * Expense amounts per branch: expense-account lines of vouchers tagged to a branch.
     *
     * @param  array<int, int>  $branchIds
     * @return array<int, float>  [branch_id => amount]
     */
    private function expenseByBranch(string $from, string $to, array $branchIds): array
    {
        $cogsId = $this->cogsAccountId();

        return DB::table('voucher_lines as l')
            ->join('vouchers as v', 'v.id', '=', 'l.voucher_id')
            ->join('accounts as a', 'a.id', '=', 'l.account_id')
            ->whereNotNull('v.branch_id')
            ->whereIn('v.branch_id', $branchIds)
            ->where('a.type', Account::TYPE_EXPENSE)
            ->when($cogsId, fn ($q) => $q->where('a.id', '!=', $cogsId))
            ->whereBetween('v.date', [$from, $to])
            ->selectRaw('v.branch_id, COALESCE(SUM(l.debit - l.credit), 0) as amt')
            ->groupBy('v.branch_id')
            ->pluck('amt', 'branch_id')
            ->map(fn ($v) => (float) $v)
            ->all();
    }

    /**
     * Expense breakdown (by expense account) for branch-tagged vouchers in a period.
     *
     * @return array{rows: \Illuminate\Support\Collection, total: float, vouchers: int}
     */
    public function expenseBreakdown(string $from, string $to, ?int $branchId = null): array
    {
        $cogsId = $this->cogsAccountId();

        $base = fn () => DB::table('voucher_lines as l')
            ->join('vouchers as v', 'v.id', '=', 'l.voucher_id')
            ->join('accounts as a', 'a.id', '=', 'l.account_id')
            ->whereNotNull('v.branch_id')
            ->where('a.type', Account::TYPE_EXPENSE)
            ->when($cogsId, fn ($q) => $q->where('a.id', '!=', $cogsId))
            ->whereBetween('v.date', [$from, $to])
            ->when($branchId, fn ($q) => $q->where('v.branch_id', $branchId));

        $rows = $base()
            ->selectRaw('a.id, a.code, a.name, COALESCE(SUM(l.debit - l.credit), 0) as amount, COUNT(DISTINCT v.id) as vouchers')
            ->groupBy('a.id', 'a.code', 'a.name')
            ->orderBy('a.code')
            ->get()
            ->filter(fn ($r) => abs((float) $r->amount) > 0.004)
            ->values();

        return [
            'rows' => $rows,
            'total' => round((float) $rows->sum(fn ($r) => (float) $r->amount), 2),
            'vouchers' => (int) $base()->distinct()->count('v.id'),
        ];
    }

    /**
     * Day-by-day P&L for one branch (max 92 days — longer ranges return an empty array).
     *
     * @return array<int, array<string, mixed>>
     */
    public function dailyBreakdown(int $warehouseId, string $from, string $to): array
    {
        $start = Carbon::parse($from)->startOfDay();
        $end = Carbon::parse($to)->startOfDay();
        if ($start->gt($end) || $start->diffInDays($end) > 92) {
            return [];
        }

        $days = [];
        for ($d = $start->copy(); $d->lte($end); $d->addDay()) {
            $days[$d->format('Y-m-d')] = [
                'date' => $d->format('Y-m-d'),
                'pos_sales' => 0.0, 'online_sales' => 0.0, 'returns' => 0.0,
                'net_sales' => 0.0, 'cogs' => 0.0, 'expenses' => 0.0, 'profit' => 0.0,
            ];
        }

        $fromUtc = Clock::startOfLocalDay($from);
        $toUtc = Clock::endOfLocalDay($to);
        $saleKeys = $this->statuses->saleKeys();

        $orders = DB::table('orders')->where('warehouse_id', $warehouseId)
            ->whereBetween('placed_at', [$fromUtc, $toUtc])
            ->get(['placed_at', 'channel', 'status', 'total', 'subtotal', 'discount', 'cost_amount']);

        foreach ($orders as $o) {
            $key = Clock::display($o->placed_at, 'Y-m-d');
            if (! isset($days[$key])) {
                continue;
            }
            if ($o->channel === Order::CHANNEL_POS) {
                $days[$key]['pos_sales'] += (float) $o->total;
                $days[$key]['cogs'] += (float) $o->cost_amount;
            } elseif (in_array($o->status, $saleKeys, true)) {
                $days[$key]['online_sales'] += max(0.0, (float) $o->subtotal - (float) $o->discount);
                $days[$key]['cogs'] += (float) $o->cost_amount;
            }
        }

        $returns = DB::table('pos_returns')->where('warehouse_id', $warehouseId)
            ->whereBetween('returned_at', [$fromUtc, $toUtc])->get(['returned_at', 'amount']);
        foreach ($returns as $r) {
            $key = Clock::display($r->returned_at, 'Y-m-d');
            if (isset($days[$key])) {
                $days[$key]['returns'] += (float) $r->amount;
            }
        }

        $retCogs = DB::table('pos_return_items as pri')
            ->join('pos_returns as pr', 'pr.id', '=', 'pri.pos_return_id')
            ->join('order_items as oi', 'oi.id', '=', 'pri.order_item_id')
            ->where('pr.warehouse_id', $warehouseId)->whereBetween('pr.returned_at', [$fromUtc, $toUtc])
            ->get(['pr.returned_at', DB::raw('pri.quantity * COALESCE(oi.unit_cost, 0) as cogs')]);
        foreach ($retCogs as $rc) {
            $key = Clock::display($rc->returned_at, 'Y-m-d');
            if (isset($days[$key])) {
                $days[$key]['cogs'] -= (float) $rc->cogs;
            }
        }

        $cogsId = $this->cogsAccountId();
        $expenses = DB::table('voucher_lines as l')
            ->join('vouchers as v', 'v.id', '=', 'l.voucher_id')
            ->join('accounts as a', 'a.id', '=', 'l.account_id')
            ->where('v.branch_id', $warehouseId)
            ->where('a.type', Account::TYPE_EXPENSE)
            ->when($cogsId, fn ($q) => $q->where('a.id', '!=', $cogsId))
            ->whereBetween('v.date', [$from, $to])
            ->get(['v.date', DB::raw('l.debit - l.credit as amt')]);
        foreach ($expenses as $e) {
            $key = Carbon::parse($e->date)->format('Y-m-d');
            if (isset($days[$key])) {
                $days[$key]['expenses'] += (float) $e->amt;
            }
        }

        foreach ($days as &$day) {
            $day['net_sales'] = round($day['pos_sales'] + $day['online_sales'] - $day['returns'], 2);
            $day['cogs'] = round($day['cogs'], 2);
            $day['profit'] = round($day['net_sales'] - $day['cogs'] - $day['expenses'], 2);
            foreach (['pos_sales', 'online_sales', 'returns', 'expenses'] as $k) {
                $day[$k] = round($day[$k], 2);
            }
        }
        unset($day);

        return array_values($days);
    }

    /* ------------------------------------------------------------------ stock */

    /**
     * Stock summary per warehouse: units, value (qty × avg_cost), skus, low & out counts.
     *
     * @param  array<int, int>|null  $ids  limit to these warehouse ids (null = all)
     * @return array<int, array{skus: int, units: int, value: float, low: int, out: int}>
     */
    public function stockByWarehouse(?array $ids = null): array
    {
        $rows = DB::table('warehouse_stock')
            ->when($ids !== null, fn ($q) => $q->whereIn('warehouse_id', $ids))
            ->selectRaw('warehouse_id, COUNT(*) as skus, COALESCE(SUM(quantity), 0) as units, COALESCE(SUM(quantity * COALESCE(avg_cost, 0)), 0) as value, '
                .'SUM(CASE WHEN quantity > 0 AND quantity <= low_stock_threshold THEN 1 ELSE 0 END) as low, '
                .'SUM(CASE WHEN quantity <= 0 THEN 1 ELSE 0 END) as out_count')
            ->groupBy('warehouse_id')
            ->get()
            ->keyBy('warehouse_id');

        $out = [];
        foreach ($rows as $id => $r) {
            $out[(int) $id] = [
                'skus' => (int) $r->skus,
                'units' => (int) $r->units,
                'value' => round((float) $r->value, 2),
                'low' => (int) $r->low,
                'out' => (int) $r->out_count,
            ];
        }

        return $out;
    }

    /* ------------------------------------------------------------------ dashboard helpers */

    /**
     * Best-selling products in a period across the given warehouses.
     *
     * @param  array<int, int>  $warehouseIds
     * @return \Illuminate\Support\Collection<int, object{product_id:int, name:string, qty:int, amount:float}>
     */
    public function topProducts(array $warehouseIds, string $from, string $to, int $limit = 5)
    {
        if ($warehouseIds === []) {
            return collect();
        }
        $fromUtc = Clock::startOfLocalDay($from);
        $toUtc = Clock::endOfLocalDay($to);
        $saleKeys = $this->statuses->saleKeys();

        return DB::table('order_items as oi')
            ->join('orders as o', 'o.id', '=', 'oi.order_id')
            ->whereIn('o.warehouse_id', $warehouseIds)
            ->where(function ($w) use ($saleKeys) {
                $w->where('o.channel', Order::CHANNEL_POS)->orWhereIn('o.status', $saleKeys);
            })
            ->whereBetween('o.placed_at', [$fromUtc, $toUtc])
            ->groupBy('oi.product_id', 'oi.name')
            ->selectRaw('oi.product_id, oi.name, SUM(oi.quantity) as qty, COALESCE(SUM(oi.line_total), 0) as amount')
            ->orderByDesc('qty')
            ->limit($limit)
            ->get();
    }

    /**
     * POS sales by cashier (staff performance) in a period.
     *
     * @param  array<int, int>  $warehouseIds
     * @return \Illuminate\Support\Collection<int, object{name:string, orders:int, sales:float}>
     */
    public function staffPerformance(array $warehouseIds, string $from, string $to, int $limit = 8)
    {
        if ($warehouseIds === []) {
            return collect();
        }
        $fromUtc = Clock::startOfLocalDay($from);
        $toUtc = Clock::endOfLocalDay($to);

        $rows = DB::table('orders')
            ->where('channel', Order::CHANNEL_POS)
            ->whereNotNull('created_by')
            ->whereIn('warehouse_id', $warehouseIds)
            ->whereBetween('placed_at', [$fromUtc, $toUtc])
            ->groupBy('created_by')
            ->selectRaw('created_by, COUNT(*) as orders, COALESCE(SUM(total), 0) as sales')
            ->orderByDesc('sales')
            ->limit($limit)
            ->get();

        $names = User::query()->whereIn('id', $rows->pluck('created_by'))->pluck('name', 'id');

        return $rows->map(fn ($r) => (object) [
            'name' => $names[$r->created_by] ?? 'Staff #'.$r->created_by,
            'orders' => (int) $r->orders,
            'sales' => round((float) $r->sales, 2),
        ]);
    }

    /** Inter-branch stock requests awaiting action (Phase 20) — 0 until that module lands. */
    public function pendingRequests(): int
    {
        return Schema::hasTable('stock_requests')
            ? (int) DB::table('stock_requests')->where('status', 'pending')->count()
            : 0;
    }

    /** Stock rows that are out or under their low-stock threshold. */
    public function lowStockItems(?int $warehouseId = null, int $limit = 8)
    {
        return WarehouseStock::query()
            ->with(['product:id,name', 'warehouse:id,name,code'])
            ->whereHas('product')
            ->when($warehouseId, fn ($q) => $q->where('warehouse_id', $warehouseId))
            ->where(function ($w) {
                $w->where('quantity', '<=', 0)->orWhereColumn('quantity', '<=', 'low_stock_threshold');
            })
            ->orderByRaw('CASE WHEN quantity <= 0 THEN 0 ELSE 1 END')
            ->orderBy('quantity')
            ->limit($limit)
            ->get();
    }
}
