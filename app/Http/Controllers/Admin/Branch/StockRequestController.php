<?php

namespace App\Http\Controllers\Admin\Branch;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\StockRequest;
use App\Models\Warehouse;
use App\Models\WarehouseStock;
use App\Services\Inventory\InventoryException;
use App\Services\Inventory\StockRequestService;
use App\Support\Clock;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Admin → Branch & Hub Network → Stock Requests (Phase 20).
 *
 * A branch asks another branch to send stock: pending → approved → dispatched → received
 * (or rejected / cancelled before dispatch). Source-side actions (approve / reject / dispatch)
 * need branch.manage; raising a request, cancelling it and confirming receipt need branch.request.
 */
class StockRequestController extends Controller
{
    public function __construct(private readonly StockRequestService $requests)
    {
    }

    public function index(Request $request): View
    {
        $status = (string) $request->query('status');
        if (! array_key_exists($status, StockRequest::STATUSES)) {
            $status = '';
        }
        $q = trim((string) $request->query('q'));
        $branch = (int) $request->query('branch');

        $items = StockRequest::query()
            ->with(['fromWarehouse:id,name,code,type', 'toWarehouse:id,name,code,type', 'requester:id,name'])
            ->withCount('items')
            ->withSum('items as requested_units', 'quantity')
            ->withSum('items as approved_units', 'approved_quantity')
            ->withSum('items as dispatched_units', 'dispatched_quantity')
            ->when($status !== '', fn ($x) => $x->where('status', $status))
            ->when($branch > 0, fn ($x) => $x->where(fn ($w) => $w->where('from_warehouse_id', $branch)->orWhere('to_warehouse_id', $branch)))
            ->when($q !== '', function ($x) use ($q) {
                $x->where(function ($w) use ($q) {
                    $w->where('request_no', 'like', '%'.$q.'%')
                        ->orWhereHas('fromWarehouse', fn ($b) => $b->where('name', 'like', '%'.$q.'%')->orWhere('code', 'like', '%'.$q.'%'))
                        ->orWhereHas('toWarehouse', fn ($b) => $b->where('name', 'like', '%'.$q.'%')->orWhere('code', 'like', '%'.$q.'%'));
                });
            })
            ->orderByRaw("CASE WHEN status = 'dispatched' THEN 0 WHEN status = 'approved' THEN 1 WHEN status = 'pending' THEN 2 ELSE 3 END")
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        $counts = StockRequest::query()->selectRaw('status, COUNT(*) as c')->groupBy('status')->pluck('c', 'status');

        $receivedThisMonth = StockRequest::query()
            ->where('status', StockRequest::STATUS_RECEIVED)
            ->whereBetween('received_at', [Clock::now()->startOfMonth(), Clock::now()])
            ->count();

        $unitsInTransit = (int) StockRequest::query()
            ->where('status', StockRequest::STATUS_DISPATCHED)
            ->join('stock_request_items', 'stock_request_items.stock_request_id', '=', 'stock_requests.id')
            ->sum('stock_request_items.dispatched_quantity');

        return view('admin.branches.requests.index', [
            'requests' => $items,
            'status' => $status,
            'statuses' => StockRequest::STATUSES,
            'counts' => $counts,
            'search' => $q,
            'branch' => $branch,
            'locations' => Warehouse::query()->own()->orderBy('name')->get(['id', 'name', 'code', 'type']),
            'receivedThisMonth' => $receivedThisMonth,
            'unitsInTransit' => $unitsInTransit,
        ]);
    }

    public function create(Request $request): View
    {
        $warehouses = Warehouse::query()->where('is_active', true)->own()->orderByDesc('is_default')->orderBy('name')->get();

        $default = $warehouses->firstWhere('is_default', true) ?? $warehouses->first();
        $fromId = (int) $request->query('from', $default?->id);
        if (! $warehouses->contains('id', $fromId)) {
            $fromId = $default?->id ?? 0;
        }

        $toId = (int) $request->query('to');
        if ($toId === $fromId || ! $warehouses->contains('id', $toId)) {
            $toId = (int) ($warehouses->firstWhere('id', '!=', $fromId)?->id ?? 0);
        }

        $prefill = $request->filled('product') ? Product::query()->find((int) $request->query('product')) : null;
        $prefillStock = null;
        if ($prefill) {
            $prefillStock = WarehouseStock::query()->where('warehouse_id', $fromId)->where('product_id', $prefill->id)->value('quantity');
        }

        return view('admin.branches.requests.form', [
            'warehouses' => $warehouses,
            'fromId' => $fromId,
            'toId' => $toId,
            'prefill' => $prefill,
            'prefillStock' => $prefillStock,
            'priorities' => StockRequest::PRIORITIES,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'from_warehouse_id' => ['required', 'integer', 'exists:warehouses,id'],
            'to_warehouse_id' => ['required', 'integer', 'exists:warehouses,id'],
            'priority' => ['nullable', 'string', 'in:normal,urgent'],
            'needed_by' => ['nullable', 'date'],
            'note' => ['nullable', 'string', 'max:1000'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'integer', 'exists:products,id'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:1000000'],
        ], [
            'items.required' => 'Add at least one product line to the request.',
            'items.min' => 'Add at least one product line to the request.',
            'items.*.quantity.min' => 'Every line needs a quantity of at least 1.',
            'to_warehouse_id.required' => 'Choose the branch that needs the stock.',
            'from_warehouse_id.required' => 'Choose the branch that will send the stock.',
        ]);

        try {
            $sr = $this->requests->create([
                'from_warehouse_id' => $validated['from_warehouse_id'],
                'to_warehouse_id' => $validated['to_warehouse_id'],
                'priority' => $validated['priority'] ?? 'normal',
                'needed_by' => $validated['needed_by'] ?? null,
                'note' => $validated['note'] ?? null,
            ], $validated['items'], auth('admin')->id());
        } catch (InventoryException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('admin.branches.requests.show', $sr)
            ->with('success', 'Stock request '.$sr->request_no.' submitted — '.$sr->fromWarehouse?->name.' will review it.');
    }

    public function show(StockRequest $stockRequest): View
    {
        $stockRequest->load([
            'fromWarehouse', 'toWarehouse', 'requester', 'reviewer', 'dispatcher', 'receiver', 'canceller',
            'items.product.brand',
        ]);

        $sourceStock = WarehouseStock::query()
            ->where('warehouse_id', $stockRequest->from_warehouse_id)
            ->whereIn('product_id', $stockRequest->items->pluck('product_id'))
            ->pluck('quantity', 'product_id');

        $role = auth('admin')->user()?->role;
        $canManage = (bool) $role?->hasPermission('branch.manage');
        $canRequest = $canManage || (bool) $role?->hasPermission('branch.request');

        return view('admin.branches.requests.show', [
            'sr' => $stockRequest,
            'sourceStock' => $sourceStock,
            'canManage' => $canManage,
            'canRequest' => $canRequest,
        ]);
    }

    public function approve(Request $request, StockRequest $stockRequest): RedirectResponse
    {
        $validated = $request->validate([
            'approved' => ['nullable', 'array'],
            'approved.*' => ['nullable', 'integer', 'min:0', 'max:1000000'],
            'review_note' => ['nullable', 'string', 'max:500'],
        ], [
            'approved.*.integer' => 'Approved quantities must be whole numbers.',
            'approved.*.min' => 'Approved quantity cannot be negative.',
        ]);

        try {
            $sr = $this->requests->approve($stockRequest, $validated['approved'] ?? [], $validated['review_note'] ?? null, auth('admin')->id());
        } catch (InventoryException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('admin.branches.requests.show', $sr)
            ->with('success', 'Stock request '.$sr->request_no.' approved — '.$sr->unitsApproved().' of '.$sr->unitsRequested().' units. Dispatch it when the stock leaves '.$sr->fromWarehouse?->name.'.');
    }

    public function reject(Request $request, StockRequest $stockRequest): RedirectResponse
    {
        $validated = $request->validate([
            'reason' => ['required', 'string', 'min:3', 'max:500'],
        ], [
            'reason.required' => 'Say why the request is rejected so the requesting branch knows.',
            'reason.min' => 'Say why the request is rejected so the requesting branch knows.',
        ]);

        try {
            $sr = $this->requests->reject($stockRequest, $validated['reason'], auth('admin')->id());
        } catch (InventoryException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('admin.branches.requests.show', $sr)
            ->with('success', 'Stock request '.$sr->request_no.' rejected — the requesting branch has been notified.');
    }

    public function dispatch(StockRequest $stockRequest): RedirectResponse
    {
        try {
            $sr = $this->requests->dispatch($stockRequest, auth('admin')->id());
        } catch (InventoryException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Stock request '.$sr->request_no.' dispatched — '.$sr->unitsDispatched().' units left '.$sr->fromWarehouse?->name.'. '.$sr->toWarehouse?->name.' confirms receipt when the stock arrives.');
    }

    public function receive(StockRequest $stockRequest): RedirectResponse
    {
        try {
            $sr = $this->requests->receive($stockRequest, auth('admin')->id());
        } catch (InventoryException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Stock request '.$sr->request_no.' received — '.$sr->unitsReceived().' units added to '.$sr->toWarehouse?->name.'.');
    }

    public function cancel(Request $request, StockRequest $stockRequest): RedirectResponse
    {
        $validated = $request->validate([
            'cancel_note' => ['nullable', 'string', 'max:500'],
        ]);

        try {
            $sr = $this->requests->cancel($stockRequest, $validated['cancel_note'] ?? null, auth('admin')->id());
        } catch (InventoryException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Stock request '.$sr->request_no.' cancelled — no stock moved.');
    }
}
