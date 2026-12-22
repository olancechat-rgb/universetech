<?php

namespace App\Http\Controllers\Admin\SupplyChain;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Supplier;
use App\Models\SupplierBill;
use App\Models\SupplierPayment;
use App\Services\SupplyChain\SupplierLedgerService;
use App\Services\SupplyChain\SupplyChainException;
use App\Support\Clock;
use App\Support\ProductCard;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Admin → Supply Chain → Supplier Payments (Phase 18).
 *
 * Recording a payment posts a payment voucher Dr Accounts Payable (supplier) / Cr Cash or Bank.
 * Paying a bill updates the bill's paid amount + status and the purchase order's paid amount.
 * Voiding a payment reverses its voucher (rows are kept for the audit trail).
 */
class PaymentController extends Controller
{
    public function __construct(private readonly SupplierLedgerService $ledger)
    {
    }

    public function index(Request $request): View
    {
        $supplierId = (int) $request->query('supplier_id');
        $method = (string) $request->query('method');
        if (! array_key_exists($method, SupplierPayment::METHODS)) {
            $method = '';
        }
        $state = (string) $request->query('state');
        if (! in_array($state, ['active', 'void'], true)) {
            $state = '';
        }
        $from = $this->dateOr($request->query('from'));
        $to = $this->dateOr($request->query('to'));
        if ($from !== null && $to !== null && $from > $to) {
            [$from, $to] = [$to, $from];
        }
        $q = trim((string) $request->query('q'));

        $base = SupplierPayment::query()
            ->when($supplierId > 0, fn ($w) => $w->where('supplier_id', $supplierId))
            ->when($method !== '', fn ($w) => $w->where('method', $method))
            ->when($state === 'active', fn ($w) => $w->whereNull('voided_at'))
            ->when($state === 'void', fn ($w) => $w->whereNotNull('voided_at'))
            ->when($from !== null, fn ($w) => $w->whereDate('date', '>=', $from))
            ->when($to !== null, fn ($w) => $w->whereDate('date', '<=', $to))
            ->when($q !== '', function ($w) use ($q) {
                $w->where(function ($x) use ($q) {
                    $x->where('payment_no', 'like', '%'.$q.'%')
                        ->orWhere('reference', 'like', '%'.$q.'%')
                        ->orWhereHas('supplier', fn ($s) => $s->where('name', 'like', '%'.$q.'%'))
                        ->orWhereHas('bill', fn ($b) => $b->where('bill_no', 'like', '%'.$q.'%'));
                });
            });

        $totals = (clone $base)->selectRaw('COUNT(*) as c, COALESCE(SUM(CASE WHEN voided_at IS NULL THEN amount ELSE 0 END), 0) as paid, SUM(CASE WHEN voided_at IS NULL THEN 1 ELSE 0 END) as active_count')->first();

        $payments = (clone $base)
            ->with(['supplier:id,name', 'bill:id,bill_no', 'purchaseOrder:id,po_no', 'voucher:id,voucher_no'])
            ->orderByDesc('date')
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        return view('admin.supplychain.payments.index', [
            'payments' => $payments,
            'supplierId' => $supplierId,
            'method' => $method,
            'state' => $state,
            'from' => $from,
            'to' => $to,
            'search' => $q,
            'methods' => SupplierPayment::METHODS,
            'suppliers' => Supplier::query()->orderBy('name')->get(['id', 'name']),
            'totals' => [
                'count' => (int) ($totals->c ?? 0),
                'active_count' => (int) ($totals->active_count ?? 0),
                'paid' => round((float) ($totals->paid ?? 0), 2),
            ],
        ]);
    }

    public function create(Request $request): View
    {
        $openBills = SupplierBill::query()
            ->whereIn('status', [SupplierBill::STATUS_UNPAID, SupplierBill::STATUS_PARTIAL])
            ->with('supplier:id,name')
            ->orderBy('due_date')
            ->orderBy('id')
            ->get();

        $selectedSupplierId = (int) old('supplier_id', $request->query('supplier_id', 0));
        $selectedBillId = (int) old('supplier_bill_id', $request->query('bill_id', 0));
        if ($selectedBillId > 0) {
            $bill = $openBills->firstWhere('id', $selectedBillId);
            if ($bill) {
                $selectedSupplierId = $selectedSupplierId ?: (int) $bill->supplier_id;
            } else {
                $selectedBillId = 0;
            }
        }

        return view('admin.supplychain.payments.create', [
            'suppliers' => Supplier::query()->orderByDesc('is_active')->orderBy('name')->get(['id', 'name', 'is_active']),
            'openBills' => $openBills,
            'selectedSupplierId' => $selectedSupplierId,
            'selectedBillId' => $selectedBillId,
            'methods' => SupplierPayment::METHODS,
            'today' => Clock::today()->format('Y-m-d'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'supplier_id' => ['required', 'integer', 'exists:suppliers,id'],
            'supplier_bill_id' => ['nullable', 'integer', 'exists:supplier_bills,id'],
            'date' => ['required', 'date'],
            'amount' => ['required', 'numeric', 'min:0.01', 'max:999999999'],
            'method' => ['required', 'string', 'in:'.implode(',', array_keys(SupplierPayment::METHODS))],
            'reference' => ['nullable', 'string', 'max:80'],
            'note' => ['nullable', 'string', 'max:300'],
        ], [
            'amount.min' => 'Enter a payment amount greater than zero.',
            'method.in' => 'Pick a payment method from the list.',
        ]);

        try {
            $payment = $this->ledger->recordPayment($data, auth('admin')->id());
        } catch (SupplyChainException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        ActivityLog::log('supplychain.payment.recorded', auth('admin')->id(), [
            'payment_no' => $payment->payment_no, 'supplier' => $payment->supplier?->name, 'amount' => (float) $payment->amount,
            'method' => $payment->method, 'bill' => $payment->bill?->bill_no,
        ]);

        return redirect()->route('admin.supplychain.suppliers.show', ['supplier' => $payment->supplier_id, 'tab' => 'payments'])
            ->with('success', 'Payment '.$payment->payment_no.' recorded — '.ProductCard::money($payment->amount).' paid to '.$payment->supplier?->name.'.');
    }

    public function void(Request $request, SupplierPayment $payment): RedirectResponse
    {
        $data = $request->validate([
            'reason' => ['nullable', 'string', 'max:200'],
        ]);

        try {
            $this->ledger->voidPayment($payment, auth('admin')->id(), $data['reason'] ?? null);
        } catch (SupplyChainException $e) {
            return back()->with('error', $e->getMessage());
        }

        ActivityLog::log('supplychain.payment.voided', auth('admin')->id(), [
            'payment_no' => $payment->payment_no, 'supplier_id' => $payment->supplier_id, 'amount' => (float) $payment->amount,
        ]);

        return back()->with('success', 'Payment '.$payment->payment_no.' voided — the voucher was reversed and the bill / PO paid amounts recalculated.');
    }

    private function dateOr(mixed $value): ?string
    {
        $value = is_string($value) ? trim($value) : '';

        return $value !== '' ? Clock::parseLocalDate($value)?->format('Y-m-d') : null;
    }
}
