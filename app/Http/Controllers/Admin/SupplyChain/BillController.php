<?php

namespace App\Http\Controllers\Admin\SupplyChain;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\PurchaseOrder;
use App\Models\Supplier;
use App\Models\SupplierBill;
use App\Services\SupplyChain\SupplierLedgerService;
use App\Services\SupplyChain\SupplyChainException;
use App\Support\Clock;
use App\Support\ProductCard;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Admin → Supply Chain → Supplier Bills (Phase 18).
 *
 * PO-linked bills bill the value of goods already received against a purchase order.
 * Direct bills (no PO) post their own journal voucher Dr Inventory / Cr Accounts Payable (supplier).
 */
class BillController extends Controller
{
    public function __construct(private readonly SupplierLedgerService $ledger)
    {
    }

    public function index(Request $request): View
    {
        $status = (string) $request->query('status');
        if (! in_array($status, ['unpaid', 'partial', 'paid', 'overdue'], true)) {
            $status = '';
        }
        $supplierId = (int) $request->query('supplier_id');
        $q = trim((string) $request->query('q'));

        $base = SupplierBill::query()
            ->when($supplierId > 0, fn ($w) => $w->where('supplier_id', $supplierId))
            ->when($q !== '', function ($w) use ($q) {
                $w->where(function ($x) use ($q) {
                    $x->where('bill_no', 'like', '%'.$q.'%')
                        ->orWhereHas('supplier', fn ($s) => $s->where('name', 'like', '%'.$q.'%'))
                        ->orWhereHas('purchaseOrder', fn ($p) => $p->where('po_no', 'like', '%'.$q.'%'));
                });
            });

        if ($status === 'overdue') {
            $base->whereIn('status', [SupplierBill::STATUS_UNPAID, SupplierBill::STATUS_PARTIAL])
                ->whereNotNull('due_date')
                ->whereDate('due_date', '<', Clock::today()->format('Y-m-d'));
        } elseif (in_array($status, [SupplierBill::STATUS_UNPAID, SupplierBill::STATUS_PARTIAL, SupplierBill::STATUS_PAID], true)) {
            $base->where('status', $status);
        }

        $totals = (clone $base)->selectRaw('COUNT(*) as c, COALESCE(SUM(amount), 0) as billed, COALESCE(SUM(paid_amount), 0) as paid, COALESCE(SUM(amount - paid_amount), 0) as due')->first();

        $bills = (clone $base)
            ->with(['supplier:id,name', 'purchaseOrder:id,po_no'])
            ->withCount('payments')
            ->orderByRaw("CASE WHEN status IN ('unpaid', 'partial') THEN 0 ELSE 1 END")
            ->orderBy('due_date')
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        $counts = SupplierBill::query()->selectRaw('status, COUNT(*) as c')->groupBy('status')->pluck('c', 'status');
        $overdueCount = SupplierBill::query()
            ->whereIn('status', [SupplierBill::STATUS_UNPAID, SupplierBill::STATUS_PARTIAL])
            ->whereNotNull('due_date')
            ->whereDate('due_date', '<', Clock::today()->format('Y-m-d'))
            ->count();

        return view('admin.supplychain.bills.index', [
            'bills' => $bills,
            'status' => $status,
            'supplierId' => $supplierId,
            'search' => $q,
            'suppliers' => Supplier::query()->orderBy('name')->get(['id', 'name']),
            'counts' => $counts,
            'overdueCount' => $overdueCount,
            'totals' => [
                'count' => (int) ($totals->c ?? 0),
                'billed' => round((float) ($totals->billed ?? 0), 2),
                'paid' => round((float) ($totals->paid ?? 0), 2),
                'due' => round((float) ($totals->due ?? 0), 2),
            ],
        ]);
    }

    public function create(Request $request): View
    {
        $poOptions = $this->billablePurchaseOrders();

        $selectedPo = null;
        if ($request->filled('po')) {
            $selectedPo = $poOptions->first(fn (array $row): bool => (int) $row['po']->id === (int) $request->query('po'));
        }

        $selectedSupplierId = (int) old('supplier_id', $request->query('supplier_id', $selectedPo['po']->supplier_id ?? 0));

        return view('admin.supplychain.bills.create', [
            'suppliers' => Supplier::query()->orderByDesc('is_active')->orderBy('name')->get(['id', 'name', 'is_active', 'payment_terms_days']),
            'poOptions' => $poOptions,
            'selectedPo' => $selectedPo,
            'selectedSupplierId' => $selectedSupplierId,
            'today' => Clock::today()->format('Y-m-d'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'supplier_id' => ['required', 'integer', 'exists:suppliers,id'],
            'purchase_order_id' => ['nullable', 'integer', 'exists:purchase_orders,id'],
            'bill_no' => ['nullable', 'string', 'max:40'],
            'bill_date' => ['required', 'date'],
            'due_date' => ['nullable', 'date', 'after_or_equal:bill_date'],
            'amount' => ['required', 'numeric', 'min:0.01', 'max:999999999'],
            'note' => ['nullable', 'string', 'max:300'],
        ], [
            'amount.min' => 'Enter a bill amount greater than zero.',
            'due_date.after_or_equal' => 'The due date cannot be earlier than the bill date.',
        ]);

        try {
            $bill = $this->ledger->createBill($data, auth('admin')->id());
        } catch (SupplyChainException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        ActivityLog::log('supplychain.bill.created', auth('admin')->id(), [
            'bill_no' => $bill->bill_no, 'supplier' => $bill->supplier?->name, 'amount' => (float) $bill->amount,
        ]);

        $message = 'Bill '.$bill->bill_no.' recorded for '.$bill->supplier?->name.' — '.ProductCard::money($bill->amount)
            .' due '.$bill->due_date?->format('d M Y').'.';

        if ($bill->purchase_order_id) {
            return redirect()->route('admin.inventory.purchase-orders.show', $bill->purchase_order_id)->with('success', $message);
        }

        return redirect()->route('admin.supplychain.bills')->with('success', $message);
    }

    public function destroy(Request $request, SupplierBill $bill): RedirectResponse
    {
        $billNo = $bill->bill_no;

        try {
            $this->ledger->deleteBill($bill, auth('admin')->id());
        } catch (SupplyChainException $e) {
            return back()->with('error', $e->getMessage());
        }

        ActivityLog::log('supplychain.bill.deleted', auth('admin')->id(), ['bill_no' => $billNo, 'supplier_id' => $bill->supplier_id]);

        return back()->with('success', 'Bill '.$billNo.' deleted.');
    }

    /**
     * Purchase orders that still have received value waiting to be billed.
     *
     * @return \Illuminate\Support\Collection<int, array{po: PurchaseOrder, received: float, unbilled: float}>
     */
    private function billablePurchaseOrders()
    {
        return PurchaseOrder::query()
            ->whereIn('status', [PurchaseOrder::STATUS_ORDERED, PurchaseOrder::STATUS_PARTIAL, PurchaseOrder::STATUS_RECEIVED])
            ->with(['supplier:id,name', 'items'])
            ->withSum('bills as billed_total', 'amount')
            ->orderByDesc('id')
            ->get()
            ->map(function (PurchaseOrder $po): array {
                $received = $this->ledger->receivedValue($po);

                return [
                    'po' => $po,
                    'received' => $received,
                    'unbilled' => round($received - (float) ($po->billed_total ?? 0), 2),
                ];
            })
            ->filter(fn (array $row): bool => $row['unbilled'] > 0.004)
            ->values();
    }
}
