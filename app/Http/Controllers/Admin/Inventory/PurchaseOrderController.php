<?php

namespace App\Http\Controllers\Admin\Inventory;

use App\Http\Controllers\Controller;
use App\Models\InventoryMovement;
use App\Models\Product;
use App\Models\PurchaseOrder;
use App\Models\Supplier;
use App\Models\SupplierBill;
use App\Models\SupplierPayment;
use App\Models\Warehouse;
use App\Services\Inventory\InventoryException;
use App\Services\Inventory\InventoryService;
use App\Services\SupplyChain\SupplierLedgerService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Admin → Inventory → Purchase Orders (Phase 12): draft → ordered → (partial) received.
 * Receiving stock goes through InventoryService::receivePurchase (stock in + moving-average cost).
 */
class PurchaseOrderController extends Controller
{
    public function __construct(
        private readonly InventoryService $inventory,
        private readonly SupplierLedgerService $supplierLedger,
    ) {
    }

    public function index(Request $request): View
    {
        $status = (string) $request->query('status');
        if (! array_key_exists($status, PurchaseOrder::STATUSES)) {
            $status = '';
        }
        $q = trim((string) $request->query('q'));

        $orders = PurchaseOrder::query()
            ->with(['supplier', 'warehouse'])
            ->withCount('items')
            ->when($status !== '', fn ($w) => $w->where('status', $status))
            ->when($q !== '', function ($w) use ($q) {
                $w->where(function ($x) use ($q) {
                    $x->where('po_no', 'like', '%'.$q.'%')
                        ->orWhereHas('supplier', fn ($s) => $s->where('name', 'like', '%'.$q.'%'));
                });
            })
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        $counts = PurchaseOrder::query()->selectRaw('status, COUNT(*) as c')->groupBy('status')->pluck('c', 'status');

        return view('admin.inventory.purchase-orders', [
            'orders' => $orders,
            'status' => $status,
            'statuses' => PurchaseOrder::STATUSES,
            'counts' => $counts,
            'search' => $q,
        ]);
    }

    public function create(): View
    {
        return $this->formView(new PurchaseOrder(['status' => PurchaseOrder::STATUS_DRAFT]));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validated($request);

        try {
            $po = $this->inventory->createPurchaseOrder($validated, $validated['items'], auth('admin')->id());
        } catch (InventoryException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('admin.inventory.purchase-orders.show', $po)
            ->with('success', 'Purchase order '.$po->po_no.' saved as draft.');
    }

    public function show(PurchaseOrder $purchaseOrder): View
    {
        $purchaseOrder->load(['supplier', 'warehouse', 'creator', 'items.product.brand']);

        $movements = InventoryMovement::query()
            ->with('user')
            ->where('reference_type', 'purchase_order')
            ->where('reference_id', $purchaseOrder->id)
            ->orderBy('id')
            ->get();

        // Supply Chain (Phase 18) — supplier bills + payments raised against this PO.
        $bills = SupplierBill::query()
            ->where('purchase_order_id', $purchaseOrder->id)
            ->orderBy('bill_date')
            ->orderBy('id')
            ->get();
        $payments = SupplierPayment::query()
            ->where('purchase_order_id', $purchaseOrder->id)
            ->whereNull('voided_at')
            ->with('bill:id,bill_no')
            ->orderBy('date')
            ->orderBy('id')
            ->get();
        $receivedValue = $this->supplierLedger->receivedValue($purchaseOrder);
        $billedTotal = round((float) $bills->sum('amount'), 2);

        return view('admin.inventory.purchase-order-show', [
            'po' => $purchaseOrder,
            'movements' => $movements,
            'bills' => $bills,
            'payments' => $payments,
            'receivedValue' => $receivedValue,
            'billedTotal' => $billedTotal,
            'unbilled' => round(max(0.0, $receivedValue - $billedTotal), 2),
        ]);
    }

    public function edit(PurchaseOrder $purchaseOrder): View|RedirectResponse
    {
        if (! $purchaseOrder->isEditable()) {
            return redirect()->route('admin.inventory.purchase-orders.show', $purchaseOrder)
                ->with('error', 'Only draft purchase orders can be edited — '.$purchaseOrder->po_no.' is '.$purchaseOrder->statusLabel().'.');
        }

        return $this->formView($purchaseOrder->load('items'));
    }

    public function update(Request $request, PurchaseOrder $purchaseOrder): RedirectResponse
    {
        $validated = $this->validated($request);

        try {
            $po = $this->inventory->updatePurchaseOrder($purchaseOrder, $validated, $validated['items']);
        } catch (InventoryException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('admin.inventory.purchase-orders.show', $po)
            ->with('success', 'Purchase order '.$po->po_no.' updated.');
    }

    /** 'order' → draft becomes ordered; 'cancel' → draft / ordered / partial becomes cancelled. */
    public function changeStatus(Request $request, PurchaseOrder $purchaseOrder): RedirectResponse
    {
        $validated = $request->validate(['action' => ['required', 'string', 'in:order,cancel']]);

        try {
            $po = $this->inventory->setPurchaseOrderStatus($purchaseOrder, $validated['action']);
        } catch (InventoryException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', $validated['action'] === 'order'
            ? 'Purchase order '.$po->po_no.' marked as ordered — receive stock when the goods arrive.'
            : 'Purchase order '.$po->po_no.' cancelled.');
    }

    public function receive(Request $request, PurchaseOrder $purchaseOrder): RedirectResponse
    {
        $validated = $request->validate([
            'received' => ['nullable', 'array'],
            'received.*' => ['nullable', 'integer', 'min:0', 'max:1000000'],
        ]);

        try {
            $po = $this->inventory->receivePurchase($purchaseOrder, $validated['received'] ?? [], auth('admin')->id());
        } catch (InventoryException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        $receivedNow = 0;
        foreach ($validated['received'] ?? [] as $qty) {
            $receivedNow += max(0, (int) $qty);
        }

        return redirect()->route('admin.inventory.purchase-orders.show', $po)->with('success', sprintf(
            'Received %d %s against %s — status is now %s.',
            $receivedNow, \Illuminate\Support\Str::plural('unit', $receivedNow), $po->po_no, $po->statusLabel()
        ));
    }

    /** Shared create/edit form view. */
    private function formView(PurchaseOrder $po): View
    {
        $suppliers = Supplier::query()
            ->when(! $po->supplier_id, fn ($q) => $q->where('is_active', true))
            ->orderBy('name')->get(['id', 'name', 'is_active']);
        $warehouses = Warehouse::query()
            ->where('type', '!=', 'hub') // Phase 19 — purchase orders receive into company warehouses, not vendor hubs
            ->when(! $po->warehouse_id, fn ($q) => $q->where('is_active', true))
            ->orderByDesc('is_default')->orderBy('name')->get(['id', 'name', 'code', 'is_active']);

        $defaultWarehouse = $warehouses->firstWhere('is_default', true) ?? $warehouses->first();

        return view('admin.inventory.purchase-order-form', [
            'po' => $po,
            'suppliers' => $suppliers,
            'warehouses' => $warehouses,
            'defaultWarehouseId' => $defaultWarehouse?->id,
        ]);
    }

    /** @return array<string, mixed> */
    private function validated(Request $request): array
    {
        return $request->validate([
            'supplier_id' => ['required', 'integer', 'exists:suppliers,id'],
            'warehouse_id' => ['required', 'integer', Rule::exists('warehouses', 'id')->where('type', '!=', 'hub')],
            'expected_at' => ['nullable', 'date'],
            'discount' => ['nullable', 'numeric', 'min:0', 'max:99999999'],
            'transport_cost' => ['nullable', 'numeric', 'min:0', 'max:99999999'],
            'note' => ['nullable', 'string', 'max:1000'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'integer', 'distinct', 'exists:products,id'],
            'items.*.quantity_ordered' => ['required', 'integer', 'min:1', 'max:1000000'],
            'items.*.unit_cost' => ['required', 'numeric', 'min:0', 'max:99999999'],
        ], [
            'items.required' => 'Add at least one product line to the purchase order.',
            'items.*.product_id.distinct' => 'The same product appears twice — keep one line per product.',
            'items.*.unit_cost.required' => 'Enter the unit cost for every line.',
        ]);
    }
}
