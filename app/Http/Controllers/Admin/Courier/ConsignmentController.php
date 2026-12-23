<?php

namespace App\Http\Controllers\Admin\Courier;

use App\Http\Controllers\Controller;
use App\Models\Courier;
use App\Models\CourierConsignment;
use App\Models\Order;
use App\Services\Courier\CourierException;
use App\Services\Courier\CourierService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;

/**
 * Phase 22B — courier consignments: booking a parcel for an order, tracking sync
 * (single + sync all), manual status updates for manual couriers and cancellation.
 */
class ConsignmentController extends Controller
{
    public function index(Request $request): View
    {
        $status = (string) $request->query('status', '');
        $status = array_key_exists($status, CourierConsignment::STATUSES) ? $status : '';
        $courierCode = trim((string) $request->query('courier', ''));
        $q = trim((string) $request->query('q', ''));

        $query = CourierConsignment::query()->with(['courier', 'order'])->latest('id');

        if ($status !== '') {
            $query->where('status', $status);
        }
        if ($courierCode !== '') {
            $query->where('courier_code', $courierCode);
        }
        if ($q !== '') {
            $query->where(function ($w) use ($q) {
                $w->where('tracking_code', 'like', '%'.$q.'%')
                    ->orWhere('consignment_id', 'like', '%'.$q.'%')
                    ->orWhere('recipient_name', 'like', '%'.$q.'%')
                    ->orWhere('recipient_phone', 'like', '%'.$q.'%')
                    ->orWhereHas('order', fn ($o) => $o->where('order_no', 'like', '%'.$q.'%'));
            });
        }

        $counts = CourierConsignment::query()->selectRaw('status, COUNT(*) as c')->groupBy('status')->pluck('c', 'status');

        return view('admin.couriers.consignments', [
            'consignments' => $query->paginate(20)->withQueryString(),
            'status' => $status,
            'courierCode' => $courierCode,
            'q' => $q,
            'counts' => $counts,
            'total' => (int) $counts->sum(),
            'couriers' => Courier::query()->orderBy('sort_order')->orderBy('id')->get(),
            'autoStatus' => app(CourierService::class)->autoStatusEnabled(),
        ]);
    }

    public function show(CourierConsignment $consignment): View
    {
        $consignment->load(['courier', 'order', 'booker']);

        $logs = \App\Models\CourierApiLog::query()
            ->where('courier_id', $consignment->courier_id)
            ->where(function ($q) use ($consignment) {
                $q->where('order_no', $consignment->order?->order_no)
                    ->orWhere('action', 'test');
            })
            ->latest('id')
            ->limit(15)
            ->get();

        return view('admin.couriers.consignment-show', [
            'consignment' => $consignment,
            'logs' => $logs,
            'autoStatus' => app(CourierService::class)->autoStatusEnabled(),
        ]);
    }

    /** Book a parcel for an order from the admin order page / consignment list. */
    public function book(Request $request, Order $order, CourierService $service): RedirectResponse
    {
        $data = $request->validate([
            'courier_id' => ['required', 'integer', 'exists:couriers,id'],
            'cod_amount' => ['nullable', 'numeric', 'min:0', 'max:10000000'],
            'weight' => ['nullable', 'numeric', 'min:0.1', 'max:100'],
            'note' => ['nullable', 'string', 'max:180'],
            'tracking_code' => ['nullable', 'string', 'max:80'],
            'area_id' => ['nullable', 'string', 'max:20'],
            'area_name' => ['nullable', 'string', 'max:80'],
            'city_id' => ['nullable', 'string', 'max:20'],
            'zone_id' => ['nullable', 'string', 'max:20'],
            'mark_shipped' => ['nullable', 'boolean'],
        ], [
            'courier_id.required' => 'Choose the courier that will carry this parcel.',
            'courier_id.exists' => 'That courier no longer exists — pick another one.',
        ]);

        $courier = Courier::query()->findOrFail((int) $data['courier_id']);

        try {
            $consignment = $service->book($order, $courier, [
                'cod_amount' => $data['cod_amount'] ?? 0,
                'weight' => $data['weight'] ?? 0.5,
                'note' => $data['note'] ?? null,
                'tracking_code' => $data['tracking_code'] ?? null,
                'area_id' => $data['area_id'] ?? null,
                'area_name' => $data['area_name'] ?? null,
                'city_id' => $data['city_id'] ?? null,
                'zone_id' => $data['zone_id'] ?? null,
                'mark_shipped' => $request->boolean('mark_shipped'),
            ], auth('admin')->id());
        } catch (CourierException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        } catch (\Throwable $e) {
            Log::error('Courier booking error: '.$e->getMessage());

            return back()->withInput()->with('error', 'Courier booking failed: '.$e->getMessage());
        }

        return redirect()->route('admin.couriers.consignments.show', $consignment)
            ->with('success', 'Parcel booked with '.$consignment->courier_name.' — '.$consignment->trackingLabel().'.');
    }

    public function sync(CourierConsignment $consignment, CourierService $service): RedirectResponse
    {
        $result = $service->sync($consignment, auth('admin')->id());

        if ($result['ok']) {
            return back()->with($result['changed'] ? 'success' : 'status', $result['message']);
        }

        return back()->with('error', $result['message']);
    }

    /** Sync every open consignment of the API couriers. */
    public function syncAll(CourierService $service): RedirectResponse
    {
        $result = $service->syncAll(auth('admin')->id());

        if ($result['synced'] === 0) {
            return back()->with('status', 'No open API consignments to sync right now.');
        }

        $summary = 'Synced '.$result['synced'].' open consignment'.($result['synced'] === 1 ? '' : 's').' — '.$result['changed'].' status change'.($result['changed'] === 1 ? '' : 's').'.';
        if ($result['failed'] > 0) {
            $summary .= ' '.$result['failed'].' failed: '.implode(' · ', array_slice($result['errors'], 0, 3));
        }

        return back()->with($result['failed'] > 0 && $result['changed'] === 0 ? 'error' : 'success', $summary);
    }

    /** Manual courier: move the consignment status by hand. */
    public function status(Request $request, CourierConsignment $consignment, CourierService $service): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', 'string', 'in:booked,in_transit,hold,delivered,returned,cancelled'],
            'note' => ['nullable', 'string', 'max:200'],
        ]);

        $orderBefore = \App\Models\Order::query()->whereKey($consignment->order_id)->value('status');

        try {
            $service->updateManualStatus($consignment, $data['status'], $data['note'] ?? null, auth('admin')->id());
        } catch (CourierException $e) {
            return back()->with('error', $e->getMessage());
        }

        $orderAfter = \App\Models\Order::query()->whereKey($consignment->order_id)->value('status');
        $moved = ($orderAfter && $orderAfter !== $orderBefore) ? ' Order moved to '.$orderAfter.'.' : '';

        return back()->with('success', 'Consignment status changed to '.$consignment->fresh()->statusLabel().'.'.$moved);
    }

    public function cancel(CourierConsignment $consignment, CourierService $service): RedirectResponse
    {
        try {
            $service->cancel($consignment, auth('admin')->id());
        } catch (CourierException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Consignment cancelled — the order can now be booked with another courier.');
    }
}
