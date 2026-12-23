<?php

namespace App\Http\Controllers\Admin\Branch;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\Warehouse;
use App\Models\WarehouseStock;
use App\Services\Branch\BranchReportService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * Admin → Branch & Hub Network → Branch Stock Matrix (Phase 19).
 *
 * Product × branch matrix over warehouse_stock (the unified ledger, hubs included):
 * quantity per location, low-stock highlight, stock value (qty × avg_cost) and totals.
 */
class StockController extends Controller
{
    public function index(Request $request, BranchReportService $reports): View
    {
        $branches = Warehouse::query()
            ->orderByRaw("CASE WHEN type = 'hub' THEN 1 ELSE 0 END")
            ->orderByDesc('is_default')
            ->orderBy('name')
            ->get(['id', 'name', 'code', 'type', 'vendor_id', 'is_default']);

        $branchId = (int) $request->query('branch', 0);
        if ($branchId > 0 && ! $branches->contains('id', $branchId)) {
            $branchId = 0;
        }
        $columns = $branchId > 0 ? $branches->where('id', $branchId)->values() : $branches;
        $columnIds = $columns->pluck('id')->all();

        $q = trim((string) $request->query('q'));
        $lowOnly = $request->boolean('low');

        $query = Product::query()
            ->whereIn('id', function ($sub) use ($columnIds) {
                $sub->select('product_id')->from('warehouse_stock')->whereIn('warehouse_id', $columnIds);
            })
            ->with('brand:id,name');

        if ($q !== '') {
            $query->where(function ($x) use ($q) {
                $x->where('name', 'like', '%'.$q.'%')->orWhere('model_number', 'like', '%'.$q.'%')->orWhere('serial_number', 'like', '%'.$q.'%')->orWhere('barcode', 'like', '%'.$q.'%');
                if (preg_match('/^(?:UT-)?0*(\d+)$/i', $q, $m)) {
                    $x->orWhere('products.id', (int) $m[1]);
                }
            });
        }
        if ($lowOnly) {
            $query->whereExists(function ($sub) use ($columnIds) {
                $sub->select(DB::raw(1))->from('warehouse_stock')
                    ->whereColumn('warehouse_stock.product_id', 'products.id')
                    ->whereIn('warehouse_stock.warehouse_id', $columnIds)
                    ->where('warehouse_stock.quantity', '>', 0)
                    ->whereColumn('warehouse_stock.quantity', '<=', 'warehouse_stock.low_stock_threshold');
            });
        }

        $products = $query->orderBy('name')->paginate(25)->withQueryString();

        $stockRows = WarehouseStock::query()
            ->whereIn('warehouse_id', $columnIds)
            ->whereIn('product_id', $products->getCollection()->pluck('id')->all())
            ->whereNull('variant_id')
            ->get()
            ->groupBy('product_id');

        $matrix = [];
        foreach ($products as $p) {
            $byWh = ($stockRows[$p->id] ?? collect())->keyBy('warehouse_id');
            $cells = [];
            $totalQty = 0;
            $totalValue = 0.0;
            $hasLow = false;
            foreach ($columns as $col) {
                $row = $byWh[$col->id] ?? null;
                $qty = (int) ($row->quantity ?? 0);
                $value = round($qty * (float) ($row->avg_cost ?? 0), 2);
                $threshold = (int) ($row->low_stock_threshold ?? 3);
                $state = $qty <= 0 ? 'out' : ($qty <= $threshold ? 'low' : 'ok');
                if ($state === 'low') {
                    $hasLow = true;
                }
                $cells[$col->id] = ['qty' => $qty, 'value' => $value, 'state' => $state, 'threshold' => $threshold];
                $totalQty += $qty;
                $totalValue += $value;
            }
            $matrix[$p->id] = ['cells' => $cells, 'qty' => $totalQty, 'value' => round($totalValue, 2), 'low' => $hasLow];
        }

        $stock = $reports->stockByWarehouse($columnIds);
        $stats = ['skus' => 0, 'units' => 0, 'value' => 0.0, 'low' => 0, 'out' => 0];
        foreach ($stock as $s) {
            $stats['skus'] += $s['skus'];
            $stats['units'] += $s['units'];
            $stats['value'] += $s['value'];
            $stats['low'] += $s['low'];
            $stats['out'] += $s['out'];
        }
        $stats['value'] = round($stats['value'], 2);

        return view('admin.branches.stock', [
            'branches' => $branches,
            'columns' => $columns,
            'branchId' => $branchId,
            'products' => $products,
            'matrix' => $matrix,
            'stock' => $stock,
            'stats' => $stats,
            'search' => $q,
            'lowOnly' => $lowOnly,
        ]);
    }
}
