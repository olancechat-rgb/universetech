<?php

namespace App\Http\Controllers\Admin\Inventory;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Product;
use App\Models\StockAdjustment;
use App\Models\Warehouse;
use App\Services\Inventory\InventoryException;
use App\Services\Inventory\InventoryService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Admin → Inventory → Stock Adjustments (Phase 12): opening stock, count corrections,
 * damage / loss write-offs and customer returns — each one is an ADJ document + stock movements.
 */
class StockAdjustmentController extends Controller
{
    public function __construct(private readonly InventoryService $inventory)
    {
    }

    public function index(Request $request): View
    {
        $type = (string) $request->query('type');
        if (! array_key_exists($type, StockAdjustment::TYPES)) {
            $type = '';
        }

        $adjustments = StockAdjustment::query()
            ->with(['warehouse', 'creator'])
            ->withCount('items')
            ->withSum('items as qty_sum', 'quantity_change')
            ->when($type !== '', fn ($q) => $q->where('type', $type))
            ->orderByDesc('id')
            ->paginate(25)
            ->withQueryString();

        $counts = StockAdjustment::query()->selectRaw('type, COUNT(*) as c')->groupBy('type')->pluck('c', 'type');

        return view('admin.inventory.adjustments', [
            'adjustments' => $adjustments,
            'type' => $type,
            'types' => StockAdjustment::TYPES,
            'counts' => $counts,
        ]);
    }

    public function create(Request $request): View
    {
        $warehouses = Warehouse::query()->where('is_active', true)->orderByDesc('is_default')->orderBy('name')->get();
        $default = $warehouses->firstWhere('is_default', true) ?? $warehouses->first();
        $warehouseId = (int) $request->query('warehouse', $default?->id);

        $prefill = null;
        if ($request->filled('product')) {
            $prefill = Product::query()->find((int) $request->query('product'));
        }

        return view('admin.inventory.adjustment-form', [
            'warehouses' => $warehouses,
            'warehouseId' => $warehouseId,
            'types' => StockAdjustment::TYPES,
            'prefill' => $prefill,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'warehouse_id' => ['required', 'integer', 'exists:warehouses,id'],
            'type' => ['required', 'string', 'in:adjustment,damage,opening,return'],
            'reason' => ['required', 'string', 'max:150'],
            'note' => ['nullable', 'string', 'max:1000'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'integer', 'exists:products,id'],
            'items.*.quantity_change' => ['required', 'integer', 'not_in:0', 'min:-1000000', 'max:1000000'],
            'items.*.unit_cost' => ['nullable', 'numeric', 'min:0', 'max:99999999'],
        ], [
            'items.required' => 'Add at least one product line to the adjustment.',
            'items.*.quantity_change.not_in' => 'Each line needs a non-zero quantity.',
        ]);

        $warehouse = Warehouse::query()->findOrFail($validated['warehouse_id']);

        try {
            $adjustment = $this->inventory->createAdjustment(
                $warehouse,
                $validated['type'],
                $validated['reason'],
                $validated['note'] ?? null,
                $validated['items'],
                auth('admin')->id(),
            );
        } catch (InventoryException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        ActivityLog::log('inventory.adjustment.posted', auth('admin')->id(), [
            'adjustment_no' => $adjustment->adjustment_no,
            'type' => $adjustment->type,
            'warehouse' => $warehouse->name,
            'lines' => $adjustment->items->count(),
            'reason' => $adjustment->reason,
        ], $request->ip());

        return redirect()->route('admin.inventory.adjustments.show', $adjustment)
            ->with('success', 'Adjustment '.$adjustment->adjustment_no.' posted — '.$adjustment->items->count().' '.\Illuminate\Support\Str::plural('line', $adjustment->items->count()).' updated at '.$warehouse->name.'.');
    }

    public function show(StockAdjustment $adjustment): View
    {
        $adjustment->load(['warehouse', 'creator', 'items.product.brand']);

        // Ledger rows written by this adjustment (to show quantity before → after).
        $movements = \App\Models\InventoryMovement::query()
            ->with('product')
            ->where('reference_type', 'stock_adjustment')
            ->where('reference_id', $adjustment->id)
            ->orderBy('id')
            ->get();

        return view('admin.inventory.adjustment-show', [
            'adjustment' => $adjustment,
            'movements' => $movements,
        ]);
    }
}
