<?php

namespace App\Http\Controllers\Admin\Inventory;

use App\Http\Controllers\Controller;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\Warehouse;
use App\Models\WarehouseStock;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Admin → Inventory → Stock Overview (Phase 12): per-warehouse stock levels, valuation,
 * low-stock / out-of-stock highlights and the product lookup used by the stock documents.
 */
class StockController extends Controller
{
    public function index(Request $request): View
    {
        $warehouses = Warehouse::query()->orderByDesc('is_default')->orderBy('name')->get();
        $default = $warehouses->firstWhere('is_default', true) ?? $warehouses->first();

        // warehouse filter: omitted → default warehouse, "all" → every warehouse
        $whParam = $request->query('warehouse');
        if ($whParam === 'all') {
            $warehouseId = null;
        } elseif ($whParam !== null && $whParam !== '') {
            $warehouseId = (int) $whParam;
            if (! $warehouses->contains('id', $warehouseId)) {
                $warehouseId = $default?->id;
            }
        } else {
            $warehouseId = $default?->id;
        }

        $q = trim((string) $request->query('q'));
        $categoryId = (int) $request->query('category');
        $brandId = (int) $request->query('brand');
        $lowOnly = $request->boolean('low');
        $outOnly = $request->boolean('out');

        $query = WarehouseStock::query()
            ->with(['product.brand', 'product.category', 'product.coverImage', 'warehouse'])
            ->whereHas('product')
            ->when($warehouseId, fn ($w) => $w->where('warehouse_id', $warehouseId));

        if ($q !== '') {
            $query->whereHas('product', function ($p) use ($q) {
                $p->where(function ($x) use ($q) {
                    $x->where('name', 'like', '%'.$q.'%')
                        ->orWhere('model_number', 'like', '%'.$q.'%')
                        ->orWhere('serial_number', 'like', '%'.$q.'%')
                        ->orWhere('barcode', 'like', '%'.$q.'%');
                    if (preg_match('/^(?:UT-)?0*(\d+)$/i', $q, $m)) {
                        $x->orWhere('products.id', (int) $m[1]);
                    }
                });
            });
        }
        if ($categoryId) {
            $query->whereHas('product', fn ($p) => $p->where('category_id', $categoryId));
        }
        if ($brandId) {
            $query->whereHas('product', fn ($p) => $p->where('brand_id', $brandId));
        }
        if ($lowOnly) {
            $query->where('quantity', '>', 0)->whereColumn('quantity', '<=', 'low_stock_threshold');
        }
        if ($outOnly) {
            $query->where('quantity', '<=', 0);
        }

        $rows = $query
            ->orderByRaw('CASE WHEN quantity <= 0 THEN 0 WHEN quantity <= low_stock_threshold THEN 1 ELSE 2 END')
            ->orderByDesc('updated_at')
            ->orderByDesc('id')
            ->paginate(25)
            ->withQueryString();

        // Header stats for the selected warehouse scope (all filters except low/out/search).
        $statBase = fn () => WarehouseStock::query()->whereHas('product')
            ->when($warehouseId, fn ($w) => $w->where('warehouse_id', $warehouseId));

        $stats = [
            'skus' => $statBase()->count(),
            'units' => (int) $statBase()->sum('quantity'),
            'value' => round((float) $statBase()->selectRaw('COALESCE(SUM(quantity * COALESCE(avg_cost, 0)), 0) as v')->value('v'), 2),
            'low' => $statBase()->where('quantity', '>', 0)->whereColumn('quantity', '<=', 'low_stock_threshold')->count(),
            'out' => $statBase()->where('quantity', '<=', 0)->count(),
        ];

        return view('admin.inventory.stock', [
            'rows' => $rows,
            'warehouses' => $warehouses,
            'warehouseId' => $warehouseId,
            'warehouse' => $warehouseId ? $warehouses->firstWhere('id', $warehouseId) : null,
            'categories' => Category::query()->orderBy('name')->get(['id', 'name']),
            'brands' => Brand::query()->orderBy('name')->get(['id', 'name']),
            'search' => $q,
            'categoryId' => $categoryId,
            'brandId' => $brandId,
            'lowOnly' => $lowOnly,
            'outOnly' => $outOnly,
            'stats' => $stats,
        ]);
    }

    /** JSON product lookup for the stock documents (adjustments / transfers / purchase orders). */
    public function searchProducts(Request $request): JsonResponse
    {
        $q = trim((string) $request->query('q'));
        if ($q === '') {
            return response()->json([]);
        }

        $query = Product::query()->active()->with('brand');

        $query->where(function ($x) use ($q) {
            $x->where('name', 'like', '%'.$q.'%')
                ->orWhere('model_number', 'like', '%'.$q.'%')
                ->orWhere('serial_number', 'like', '%'.$q.'%')
                ->orWhere('barcode', 'like', '%'.$q.'%');
            if (preg_match('/^(?:UT-)?0*(\d+)$/i', $q, $m)) {
                $x->orWhere('products.id', (int) $m[1]);
            }
        });

        $products = $query->orderBy('name')->limit(12)->get();

        $warehouseId = (int) $request->query('warehouse_id');
        $stockMap = $warehouseId
            ? WarehouseStock::query()->where('warehouse_id', $warehouseId)->whereIn('product_id', $products->pluck('id'))->pluck('quantity', 'product_id')
            : collect();

        return response()->json($products->map(fn (Product $p): array => [
            'id' => $p->id,
            'name' => $p->name,
            'sku' => $p->sku(),
            'model' => $p->model_number,
            'brand' => $p->brand?->name,
            'price' => (float) $p->price,
            'stock' => $stockMap->has($p->id) ? (int) $stockMap[$p->id] : null,
        ])->values());
    }
}
