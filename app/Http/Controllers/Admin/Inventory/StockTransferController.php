<?php

namespace App\Http\Controllers\Admin\Inventory;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\StockTransfer;
use App\Models\Vendor;
use App\Models\Warehouse;
use App\Models\WarehouseStock;
use App\Services\Inventory\InventoryException;
use App\Services\Inventory\InventoryService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Admin → Inventory → Stock Transfers (Phase 12): warehouse → warehouse or warehouse → vendor hub.
 * Draft → Dispatch (source stock out) → Complete (destination stock in / hub stock top-up).
 */
class StockTransferController extends Controller
{
    public function __construct(private readonly InventoryService $inventory)
    {
    }

    public function index(Request $request): View
    {
        $status = (string) $request->query('status');
        if (! array_key_exists($status, StockTransfer::STATUSES)) {
            $status = '';
        }

        $transfers = StockTransfer::query()
            ->with(['fromWarehouse', 'toWarehouse', 'toVendor', 'creator'])
            ->withCount('items')
            ->withSum('items as units', 'quantity')
            ->when($status !== '', fn ($q) => $q->where('status', $status))
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        $counts = StockTransfer::query()->selectRaw('status, COUNT(*) as c')->groupBy('status')->pluck('c', 'status');

        return view('admin.inventory.transfers', [
            'transfers' => $transfers,
            'status' => $status,
            'statuses' => StockTransfer::STATUSES,
            'counts' => $counts,
        ]);
    }

    public function create(Request $request): View
    {
        // Phase 19 — vendor hubs have their own "transfer to hub" destination (to_vendor_id); company warehouses only here.
        $warehouses = Warehouse::query()->where('is_active', true)->where('type', '!=', 'hub')->orderByDesc('is_default')->orderBy('name')->get();
        $default = $warehouses->firstWhere('is_default', true) ?? $warehouses->first();
        $fromId = (int) $request->query('from', $default?->id);
        $vendors = Vendor::query()->approved()->orderBy('shop_name')->get(['id', 'shop_name', 'city', 'area']);
        $toWarehouses = $warehouses->where('id', '!=', $fromId)->values();

        $prefill = null;
        if ($request->filled('product')) {
            $prefill = Product::query()->find((int) $request->query('product'));
        }

        return view('admin.inventory.transfer-form', [
            'warehouses' => $warehouses,
            'toWarehouses' => $toWarehouses,
            'vendors' => $vendors,
            'fromId' => $fromId,
            'prefill' => $prefill,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'from_warehouse_id' => ['required', 'integer', 'exists:warehouses,id'],
            'to_type' => ['required', 'string', 'in:warehouse,vendor'],
            'to_warehouse_id' => ['nullable', 'required_if:to_type,warehouse', 'integer', 'exists:warehouses,id'],
            'to_vendor_id' => ['nullable', 'required_if:to_type,vendor', 'integer', 'exists:vendors,id'],
            'note' => ['nullable', 'string', 'max:1000'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'integer', 'exists:products,id'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:1000000'],
        ], [
            'items.required' => 'Add at least one product line to the transfer.',
            'to_warehouse_id.required_if' => 'Choose the destination warehouse.',
            'to_vendor_id.required_if' => 'Choose the destination vendor hub.',
        ]);

        $data = [
            'from_warehouse_id' => $validated['from_warehouse_id'],
            'to_warehouse_id' => $validated['to_type'] === 'warehouse' ? ($validated['to_warehouse_id'] ?? null) : null,
            'to_vendor_id' => $validated['to_type'] === 'vendor' ? ($validated['to_vendor_id'] ?? null) : null,
            'note' => $validated['note'] ?? null,
        ];

        try {
            $transfer = $this->inventory->createTransfer($data, $validated['items'], auth('admin')->id());
        } catch (InventoryException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('admin.inventory.transfers.show', $transfer)
            ->with('success', 'Transfer '.$transfer->transfer_no.' saved as draft — review the lines, then Dispatch it.');
    }

    public function show(StockTransfer $transfer): View
    {
        $transfer->load(['fromWarehouse', 'toWarehouse', 'toVendor', 'creator', 'items.product.brand']);

        // Current source stock so the reviewer can see if there is enough before dispatching.
        $sourceStock = WarehouseStock::query()
            ->where('warehouse_id', $transfer->from_warehouse_id)
            ->whereIn('product_id', $transfer->items->pluck('product_id'))
            ->pluck('quantity', 'product_id');

        return view('admin.inventory.transfer-show', [
            'transfer' => $transfer,
            'sourceStock' => $sourceStock,
        ]);
    }

    public function dispatch(StockTransfer $transfer): RedirectResponse
    {
        try {
            $this->inventory->dispatchTransfer($transfer, auth('admin')->id());
        } catch (InventoryException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Transfer '.$transfer->transfer_no.' dispatched — stock left '.$transfer->fromWarehouse?->name.'.');
    }

    public function complete(StockTransfer $transfer): RedirectResponse
    {
        try {
            $done = $this->inventory->completeTransfer($transfer, auth('admin')->id());
        } catch (InventoryException $e) {
            return back()->with('error', $e->getMessage());
        }

        $dest = $done->to_warehouse_id ? ($done->toWarehouse?->name ?? 'the warehouse') : ($done->toVendor?->shop_name ?? 'the hub');

        return back()->with('success', 'Transfer '.$done->transfer_no.' completed — stock received at '.$dest.'.');
    }

    public function cancel(StockTransfer $transfer): RedirectResponse
    {
        $wasInTransit = $transfer->status === StockTransfer::STATUS_IN_TRANSIT;

        try {
            $this->inventory->cancelTransfer($transfer, auth('admin')->id());
        } catch (InventoryException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Transfer '.$transfer->transfer_no.' cancelled.'.($wasInTransit ? ' The dispatched stock was returned to '.$transfer->fromWarehouse?->name.'.' : ''));
    }
}
