<?php

namespace App\Http\Controllers\Admin\Courier;

use App\Http\Controllers\Controller;
use App\Models\Courier;
use App\Models\CourierApiLog;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Phase 22B — courier API call log (connection tests, bookings, tracking syncs). */
class LogController extends Controller
{
    public function index(Request $request): View
    {
        $courierCode = trim((string) $request->query('courier', ''));
        $action = trim((string) $request->query('action', ''));
        $action = in_array($action, ['test', 'create_order', 'track'], true) ? $action : '';
        $result = (string) $request->query('result', '');
        $result = in_array($result, ['ok', 'failed'], true) ? $result : '';
        $q = trim((string) $request->query('q', ''));

        $query = CourierApiLog::query()->latest('id');

        if ($courierCode !== '') {
            $query->where('courier_code', $courierCode);
        }
        if ($action !== '') {
            $query->where('action', $action);
        }
        if ($result === 'ok') {
            $query->where('ok', true);
        } elseif ($result === 'failed') {
            $query->where('ok', false);
        }
        if ($q !== '') {
            $query->where('order_no', 'like', '%'.$q.'%');
        }

        $base = CourierApiLog::query();

        return view('admin.couriers.logs', [
            'logs' => $query->paginate(25)->withQueryString(),
            'courierCode' => $courierCode,
            'action' => $action,
            'result' => $result,
            'q' => $q,
            'couriers' => Courier::query()->orderBy('sort_order')->orderBy('id')->get(),
            'stats' => [
                'total' => (clone $base)->count(),
                'ok' => (clone $base)->where('ok', true)->count(),
                'failed' => (clone $base)->where('ok', false)->count(),
                'today' => (clone $base)->whereDate('created_at', now()->toDateString())->count(),
            ],
        ]);
    }
}
