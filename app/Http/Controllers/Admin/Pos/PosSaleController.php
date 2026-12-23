<?php

namespace App\Http\Controllers\Admin\Pos;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Order;
use App\Models\PosReturn;
use App\Models\PosShift;
use App\Models\User;
use App\Services\Pos\PosException;
use App\Services\Pos\PosSaleService;
use App\Support\Clock;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * POS Sales (Phase 13) — list / detail of POS orders + Return & Refund.
 */
class PosSaleController extends Controller
{
    public const RETURN_REASONS = [
        'Customer changed mind',
        'Defective / faulty item',
        'Wrong item delivered',
        'Warranty replacement',
        'Other',
    ];

    public function index(Request $request): View
    {
        $filters = [
            'q' => trim((string) $request->query('q', '')),
            'from' => trim((string) $request->query('from', '')),
            'to' => trim((string) $request->query('to', '')),
            'cashier' => (int) $request->query('cashier', 0),
            'shift' => (int) $request->query('shift', 0),
            'status' => trim((string) $request->query('status', '')),
        ];

        $apply = function ($query) use ($filters) {
            $query->where('channel', Order::CHANNEL_POS);

            if ($filters['q'] !== '') {
                $q = $filters['q'];
                $query->where(function ($x) use ($q) {
                    $x->where('order_no', 'like', '%'.$q.'%')
                        ->orWhere('customer_name', 'like', '%'.$q.'%')
                        ->orWhere('customer_phone', 'like', '%'.$q.'%');
                });
            }
            if ($filters['from'] !== '' && ($start = Clock::startOfLocalDay($filters['from']))) {
                $query->where('placed_at', '>=', $start);
            }
            if ($filters['to'] !== '' && ($end = Clock::endOfLocalDay($filters['to']))) {
                $query->where('placed_at', '<=', $end);
            }
            if ($filters['cashier'] > 0) {
                $query->where('created_by', $filters['cashier']);
            }
            if ($filters['shift'] > 0) {
                $query->where('pos_shift_id', $filters['shift']);
            }
            if (in_array($filters['status'], Order::STATUSES, true)) {
                $query->where('status', $filters['status']);
            }

            return $query;
        };

        $summary = $apply(Order::query())
            ->selectRaw('COUNT(*) as c, COALESCE(SUM(total), 0) as total, COALESCE(SUM(discount), 0) as discount, COALESCE(SUM(subtotal), 0) as subtotal')
            ->toBase()
            ->first();

        $sales = $apply(Order::query())
            ->with(['creator:id,name', 'warehouse:id,name', 'posShift:id,shift_no'])
            ->withCount('items')
            ->orderByDesc('placed_at')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        $cashiers = User::query()
            ->whereIn('id', Order::query()->where('channel', Order::CHANNEL_POS)->whereNotNull('created_by')->distinct()->pluck('created_by'))
            ->orderBy('name')
            ->get(['id', 'name']);

        $shifts = PosShift::query()->orderByDesc('id')->limit(100)->get(['id', 'shift_no']);

        return view('admin.pos.sales', [
            'sales' => $sales,
            'filters' => $filters,
            'summary' => $summary,
            'cashiers' => $cashiers,
            'shifts' => $shifts,
            'hasFilter' => $filters['q'] !== '' || $filters['from'] !== '' || $filters['to'] !== '' || $filters['cashier'] > 0 || $filters['shift'] > 0 || $filters['status'] !== '',
        ]);
    }

    public function show(Order $order, PosSaleService $pos): View
    {
        abort_unless($order->channel === Order::CHANNEL_POS, 404);

        $order->load(['items', 'payments', 'warehouse', 'creator', 'posShift', 'statusLogs', 'statusRecord', 'soldByEmployee', 'commissionEntries.product', 'commissionEntries.employee']);

        $returns = PosReturn::query()
            ->where('order_id', $order->id)
            ->with(['items', 'creator:id,name', 'shift:id,shift_no'])
            ->orderBy('id')
            ->get();

        $returned = $pos->returnedQuantities($order);
        $remaining = [];
        foreach ($order->items as $item) {
            $remaining[$item->id] = max(0, (int) $item->quantity - (int) ($returned[$item->id] ?? 0));
        }
        $returnable = array_sum($remaining);

        return view('admin.pos.sale-show', [
            'order' => $order,
            'returns' => $returns,
            'returned' => $returned,
            'remaining' => $remaining,
            'returnable' => $returnable,
        ]);
    }

    public function returnForm(Order $order, PosSaleService $pos): View|RedirectResponse
    {
        abort_unless($order->channel === Order::CHANNEL_POS, 404);

        $order->load(['items', 'warehouse', 'creator:id,name']);
        $returned = $pos->returnedQuantities($order);
        $remaining = [];
        foreach ($order->items as $item) {
            $remaining[$item->id] = max(0, (int) $item->quantity - (int) ($returned[$item->id] ?? 0));
        }

        if (array_sum($remaining) <= 0) {
            return redirect()->route('admin.pos.sales.show', ['order' => $order->order_no])
                ->with('error', 'Every item on '.$order->order_no.' has already been returned.');
        }

        $returns = PosReturn::query()->where('order_id', $order->id)->with('items')->orderBy('id')->get();

        return view('admin.pos.sale-return', [
            'order' => $order,
            'returned' => $returned,
            'remaining' => $remaining,
            'returns' => $returns,
            'reasons' => self::RETURN_REASONS,
        ]);
    }

    public function returnStore(Request $request, Order $order, PosSaleService $pos): RedirectResponse
    {
        abort_unless($order->channel === Order::CHANNEL_POS, 404);

        $data = $request->validate([
            'qty' => ['required', 'array'],
            'qty.*' => ['nullable', 'integer', 'min:0', 'max:9999'],
            'reason' => ['nullable', 'string', 'max:150'],
            'note' => ['nullable', 'string', 'max:500'],
        ], [
            'qty.required' => 'Enter a return quantity for at least one item.',
        ]);

        try {
            $result = $pos->returnSale($order, $data['qty'], (int) auth('admin')->id(), $data['reason'] ?? null, $data['note'] ?? null);
        } catch (PosException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        ActivityLog::log('pos.sale.returned', auth('admin')->id(), [
            'order_no' => $order->order_no,
            'return_no' => $result['return']->return_no,
            'amount' => (float) $result['refund'],
        ]);

        return redirect()->route('admin.pos.sales.show', ['order' => $order->order_no])
            ->with('success', 'Return '.$result['return']->return_no.' processed — refund '.number_format((float) $result['refund'], 2).' paid out and stock restocked.');
    }
}
