<?php

namespace App\Http\Controllers\Admin\Pos;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Payment;
use App\Models\PosReturn;
use App\Models\PosShift;
use App\Models\User;
use App\Models\Warehouse;
use App\Services\Pos\PosSaleService;
use App\Support\Clock;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * POS Shifts (Phase 13) — cashier shift history with opening/closing figures and difference.
 */
class PosShiftController extends Controller
{
    public function index(Request $request): View
    {
        $filters = [
            'status' => trim((string) $request->query('status', '')),
            'cashier' => (int) $request->query('cashier', 0),
            'warehouse' => (int) $request->query('warehouse', 0),
            'from' => trim((string) $request->query('from', '')),
            'to' => trim((string) $request->query('to', '')),
        ];

        $query = PosShift::query()->with(['user:id,name', 'warehouse:id,name,code'])->withCount(['orders', 'returns']);

        if (in_array($filters['status'], PosShift::STATUSES, true)) {
            $query->where('status', $filters['status']);
        }
        if ($filters['cashier'] > 0) {
            $query->where('user_id', $filters['cashier']);
        }
        if ($filters['warehouse'] > 0) {
            $query->where('warehouse_id', $filters['warehouse']);
        }
        if ($filters['from'] !== '' && ($start = Clock::startOfLocalDay($filters['from']))) {
            $query->where('opened_at', '>=', $start);
        }
        if ($filters['to'] !== '' && ($end = Clock::endOfLocalDay($filters['to']))) {
            $query->where('opened_at', '<=', $end);
        }

        $shifts = $query->orderByDesc('id')->paginate(15)->withQueryString();

        $cashiers = User::query()
            ->whereIn('id', PosShift::query()->distinct()->pluck('user_id'))
            ->orderBy('name')
            ->get(['id', 'name']);

        return view('admin.pos.shifts', [
            'shifts' => $shifts,
            'filters' => $filters,
            'cashiers' => $cashiers,
            'warehouses' => Warehouse::query()->orderBy('name')->get(['id', 'name', 'code']),
            'hasFilter' => $filters['status'] !== '' || $filters['cashier'] > 0 || $filters['warehouse'] > 0 || $filters['from'] !== '' || $filters['to'] !== '',
        ]);
    }

    public function show(PosShift $shift, PosSaleService $pos): View
    {
        $shift->load(['user:id,name', 'warehouse']);

        $orders = Order::query()
            ->where('pos_shift_id', $shift->id)
            ->with(['items', 'creator:id,name'])
            ->orderBy('id')
            ->get();

        $payments = Payment::query()
            ->whereIn('order_id', $orders->pluck('id'))
            ->orderBy('id')
            ->get();

        $returns = PosReturn::query()
            ->where('pos_shift_id', $shift->id)
            ->with(['order:id,order_no', 'items', 'creator:id,name'])
            ->orderBy('id')
            ->get();

        return view('admin.pos.shift-show', [
            'shift' => $shift,
            'summary' => $pos->summary($shift),
            'orders' => $orders,
            'payments' => $payments,
            'returns' => $returns,
        ]);
    }
}
