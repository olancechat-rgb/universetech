<?php

namespace App\Http\Controllers\Admin\Inventory;

use App\Http\Controllers\Controller;
use App\Models\InventoryMovement;
use App\Models\Product;
use App\Models\Warehouse;
use App\Support\Clock;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Admin → Inventory → Movements (stock ledger): every warehouse stock change, filterable.
 */
class MovementController extends Controller
{
    public function index(Request $request): View
    {
        $warehouses = Warehouse::query()->orderByDesc('is_default')->orderBy('name')->get(['id', 'name', 'code']);

        $warehouseId = (int) $request->query('warehouse');
        $type = (string) $request->query('type');
        if (! array_key_exists($type, InventoryMovement::TYPES)) {
            $type = '';
        }
        $q = trim((string) $request->query('q'));
        $from = (string) $request->query('from');
        $to = (string) $request->query('to');

        $query = InventoryMovement::query()
            ->with(['warehouse', 'product', 'user'])
            ->when($warehouseId, fn ($w) => $w->where('warehouse_id', $warehouseId))
            ->when($type !== '', fn ($w) => $w->where('type', $type))
            ->when($q !== '', function ($w) use ($q) {
                $w->where(function ($x) use ($q) {
                    $x->where('note', 'like', '%'.$q.'%')
                        ->orWhereHas('product', function ($p) use ($q) {
                            $p->withTrashed()->where(function ($y) use ($q) {
                                $y->where('name', 'like', '%'.$q.'%')->orWhere('model_number', 'like', '%'.$q.'%');
                            });
                        });
                    if (preg_match('/^(?:UT-)?0*(\d+)$/i', $q, $m)) {
                        $x->orWhere('product_id', (int) $m[1]);
                    } elseif (preg_match('/^(PO|TR|ADJ)-/i', $q, $m)) {
                        $x->orWhere('note', 'like', '%'.$q.'%');
                    }
                });
            });

        if ($start = Clock::startOfLocalDay($from)) {
            $query->where('occurred_at', '>=', $start);
        }
        if ($end = Clock::endOfLocalDay($to)) {
            $query->where('occurred_at', '<=', $end);
        }

        // Ledger summary for the current warehouse/type/date scope.
        $summary = (clone $query)->reorder()->selectRaw(
            "COALESCE(SUM(CASE WHEN quantity_change > 0 THEN quantity_change ELSE 0 END), 0) as qty_in, ".
            "COALESCE(SUM(CASE WHEN quantity_change < 0 THEN -quantity_change ELSE 0 END), 0) as qty_out, ".
            'COUNT(*) as entries'
        )->first();

        $movements = $query->orderByDesc('occurred_at')->orderByDesc('id')->paginate(30)->withQueryString();

        return view('admin.inventory.movements', [
            'movements' => $movements,
            'warehouses' => $warehouses,
            'warehouseId' => $warehouseId,
            'type' => $type,
            'types' => InventoryMovement::TYPES,
            'search' => $q,
            'from' => $from,
            'to' => $to,
            'summary' => $summary,
        ]);
    }
}
