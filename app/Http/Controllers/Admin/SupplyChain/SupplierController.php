<?php

namespace App\Http\Controllers\Admin\SupplyChain;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\PurchaseOrder;
use App\Models\Supplier;
use App\Models\SupplierBill;
use App\Models\SupplierPayment;
use App\Models\SupplierProduct;
use App\Services\SupplyChain\SupplierLedgerService;
use App\Support\Clock;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Admin → Supply Chain → Supplier Directory + Supplier 360 (Phase 18).
 *
 * The 360 page has tabs: ledger (running statement), bills, payments, products & prices, purchase orders.
 */
class SupplierController extends Controller
{
    public function __construct(private readonly SupplierLedgerService $ledger)
    {
    }

    public function index(Request $request): View
    {
        $q = trim((string) $request->query('q'));
        $status = (string) $request->query('status');
        if (! in_array($status, ['active', 'inactive'], true)) {
            $status = '';
        }

        $suppliers = Supplier::query()
            ->when($q !== '', function ($w) use ($q) {
                $w->where(function ($x) use ($q) {
                    $x->where('name', 'like', '%'.$q.'%')
                        ->orWhere('contact_person', 'like', '%'.$q.'%')
                        ->orWhere('phone', 'like', '%'.$q.'%')
                        ->orWhere('email', 'like', '%'.$q.'%')
                        ->orWhere('country', 'like', '%'.$q.'%');
                });
            })
            ->when($status === 'active', fn ($w) => $w->where('is_active', true))
            ->when($status === 'inactive', fn ($w) => $w->where('is_active', false))
            ->orderByDesc('is_active')
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString();

        $summaries = $this->ledger->summariesFor($suppliers->getCollection());

        // Headline numbers across every supplier (not just this page).
        $all = $this->ledger->summariesFor(Supplier::query()->get(['id', 'opening_balance']));
        $totals = [
            'suppliers' => count($all),
            'billed' => round(array_sum(array_column($all, 'billed')), 2),
            'paid' => round(array_sum(array_column($all, 'paid')), 2),
            'due' => round(array_sum(array_map(fn (array $s): float => max(0.0, $s['balance']), $all)), 2),
            'advance' => round(array_sum(array_column($all, 'advance')), 2),
            'overdue' => round(array_sum(array_column($all, 'overdue')), 2),
        ];

        return view('admin.supplychain.suppliers.index', [
            'suppliers' => $suppliers,
            'summaries' => $summaries,
            'totals' => $totals,
            'search' => $q,
            'status' => $status,
        ]);
    }

    public function create(): View
    {
        return view('admin.supplychain.suppliers.form', [
            'supplier' => new Supplier([
                'is_active' => true,
                'opening_balance' => 0,
                'payment_terms_days' => 0,
                'currency' => 'BDT',
            ]),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $supplier = Supplier::query()->create($this->validated($request));

        ActivityLog::log('supplychain.supplier.created', auth('admin')->id(), ['supplier' => $supplier->name]);

        return redirect()->route('admin.supplychain.suppliers.show', $supplier)
            ->with('success', 'Supplier '.$supplier->name.' added.');
    }

    public function show(Request $request, Supplier $supplier): View
    {
        $tab = (string) $request->query('tab', 'ledger');
        if (! in_array($tab, ['ledger', 'bills', 'payments', 'products', 'orders'], true)) {
            $tab = 'ledger';
        }

        $summary = $this->ledger->summary($supplier);

        $data = [
            'supplier' => $supplier,
            'summary' => $summary,
            'tab' => $tab,
            'from' => null,
            'to' => null,
            'ledgerData' => null,
            'bills' => null,
            'payments' => null,
            'products' => null,
            'orders' => null,
            'counts' => [
                'bills' => $summary['bills'],
                'payments' => SupplierPayment::query()->where('supplier_id', $supplier->id)->whereNull('voided_at')->count(),
                'products' => SupplierProduct::query()->where('supplier_id', $supplier->id)->count(),
                'orders' => PurchaseOrder::query()->where('supplier_id', $supplier->id)->count(),
            ],
        ];

        if ($tab === 'ledger') {
            $from = $this->dateOr($request->query('from'));
            $to = $this->dateOr($request->query('to'));
            if ($from !== null && $to !== null && $from > $to) {
                [$from, $to] = [$to, $from];
            }
            $data['from'] = $from;
            $data['to'] = $to;
            $data['ledgerData'] = $this->ledger->ledger($supplier, $from, $to);
        } elseif ($tab === 'bills') {
            $data['bills'] = SupplierBill::query()
                ->where('supplier_id', $supplier->id)
                ->withCount('payments')
                ->orderByDesc('bill_date')
                ->orderByDesc('id')
                ->paginate(10)
                ->withQueryString();
        } elseif ($tab === 'payments') {
            $data['payments'] = SupplierPayment::query()
                ->where('supplier_id', $supplier->id)
                ->with(['bill:id,bill_no', 'voucher:id,voucher_no'])
                ->orderByDesc('date')
                ->orderByDesc('id')
                ->paginate(10)
                ->withQueryString();
        } elseif ($tab === 'products') {
            $data['products'] = SupplierProduct::query()
                ->where('supplier_id', $supplier->id)
                ->with('product.brand')
                ->orderByDesc('is_preferred')
                ->orderByDesc('id')
                ->get();
        } elseif ($tab === 'orders') {
            $data['orders'] = PurchaseOrder::query()
                ->where('supplier_id', $supplier->id)
                ->with('warehouse:id,name,code')
                ->orderByDesc('id')
                ->paginate(10)
                ->withQueryString();
        }

        return view('admin.supplychain.suppliers.show', $data);
    }

    public function edit(Supplier $supplier): View
    {
        return view('admin.supplychain.suppliers.form', [
            'supplier' => $supplier,
        ]);
    }

    public function update(Request $request, Supplier $supplier): RedirectResponse
    {
        $supplier->update($this->validated($request));

        ActivityLog::log('supplychain.supplier.updated', auth('admin')->id(), ['supplier' => $supplier->name]);

        return redirect()->route('admin.supplychain.suppliers.show', $supplier)
            ->with('success', 'Supplier '.$supplier->name.' updated.');
    }

    public function toggle(Supplier $supplier): RedirectResponse
    {
        $supplier->update(['is_active' => ! $supplier->is_active]);

        return back()->with('success', $supplier->name.' is now '.($supplier->is_active ? 'active' : 'inactive').'.');
    }

    /** Add a product + agreed price to the supplier's price list. */
    public function storeProduct(Request $request, Supplier $supplier): RedirectResponse
    {
        $data = $request->validate([
            'product_id' => ['required', 'integer', 'exists:products,id'],
            'purchase_price' => ['nullable', 'numeric', 'min:0', 'max:99999999'],
            'lead_time_days' => ['nullable', 'integer', 'min:0', 'max:365'],
            'moq' => ['nullable', 'integer', 'min:1', 'max:1000000'],
            'is_preferred' => ['nullable', 'boolean'],
            'note' => ['nullable', 'string', 'max:250'],
        ], [
            'product_id.required' => 'Search and pick a product to add to the price list.',
        ]);

        if (SupplierProduct::query()->where('supplier_id', $supplier->id)->where('product_id', $data['product_id'])->exists()) {
            return back()->withInput()->with('error', 'That product is already in '.$supplier->name.'’s price list.');
        }

        $sp = SupplierProduct::query()->create([
            'supplier_id' => $supplier->id,
            'product_id' => (int) $data['product_id'],
            'purchase_price' => isset($data['purchase_price']) && $data['purchase_price'] !== '' ? round((float) $data['purchase_price'], 2) : null,
            'lead_time_days' => $data['lead_time_days'] ?? null,
            'moq' => $data['moq'] ?? null,
            'is_preferred' => $request->boolean('is_preferred'),
            'note' => ($data['note'] ?? null) ?: null,
        ]);

        ActivityLog::log('supplychain.supplier.product.added', auth('admin')->id(), ['supplier' => $supplier->name, 'product_id' => $sp->product_id]);

        return redirect()->route('admin.supplychain.suppliers.show', ['supplier' => $supplier, 'tab' => 'products'])
            ->with('success', 'Product added to '.$supplier->name.'’s price list.');
    }

    public function destroyProduct(Supplier $supplier, SupplierProduct $supplierProduct): RedirectResponse
    {
        abort_unless((int) $supplierProduct->supplier_id === (int) $supplier->id, 404);

        $supplierProduct->delete();

        ActivityLog::log('supplychain.supplier.product.removed', auth('admin')->id(), ['supplier' => $supplier->name, 'product_id' => $supplierProduct->product_id]);

        return redirect()->route('admin.supplychain.suppliers.show', ['supplier' => $supplier, 'tab' => 'products'])
            ->with('success', 'Product removed from the price list.');
    }

    /** @return array<string, mixed> */
    private function validated(Request $request): array
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'contact_person' => ['nullable', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:150'],
            'address' => ['nullable', 'string', 'max:255'],
            'country' => ['nullable', 'string', 'max:80'],
            'payment_terms_days' => ['nullable', 'integer', 'min:0', 'max:365'],
            'currency' => ['nullable', 'string', 'max:8'],
            'bank_account' => ['nullable', 'string', 'max:120'],
            'mobile_wallet' => ['nullable', 'string', 'max:40'],
            'opening_balance' => ['nullable', 'numeric', 'min:-99999999', 'max:99999999'],
            'is_active' => ['nullable', 'boolean'],
            'note' => ['nullable', 'string', 'max:1000'],
        ]);

        $validated['payment_terms_days'] = max(0, (int) ($validated['payment_terms_days'] ?? 0));
        $validated['currency'] = strtoupper(trim((string) ($validated['currency'] ?? ''))) ?: 'BDT';
        $validated['opening_balance'] = round((float) ($validated['opening_balance'] ?? 0), 2);
        $validated['is_active'] = $request->boolean('is_active');

        return $validated;
    }

    private function dateOr(mixed $value): ?string
    {
        $value = is_string($value) ? trim($value) : '';

        return $value !== '' ? Clock::parseLocalDate($value)?->format('Y-m-d') : null;
    }
}
