<?php

namespace App\Http\Controllers\Admin\Inventory;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Product;
use App\Models\PurchaseOrder;
use App\Models\Supplier;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Admin → Inventory → Suppliers (Phase 12).
 */
class SupplierController extends Controller
{
    public function index(Request $request): View
    {
        $q = trim((string) $request->query('q'));

        $suppliers = Supplier::query()
            ->withCount('purchaseOrders')
            ->withSum('purchaseOrders as po_total', 'total')
            ->when($q !== '', function ($w) use ($q) {
                $w->where(function ($x) use ($q) {
                    $x->where('name', 'like', '%'.$q.'%')
                        ->orWhere('contact_person', 'like', '%'.$q.'%')
                        ->orWhere('phone', 'like', '%'.$q.'%')
                        ->orWhere('email', 'like', '%'.$q.'%');
                });
            })
            ->orderByDesc('is_active')
            ->orderBy('name')
            ->paginate(25)
            ->withQueryString();

        return view('admin.inventory.suppliers', [
            'suppliers' => $suppliers,
            'search' => $q,
        ]);
    }

    public function create(): View
    {
        return view('admin.inventory.supplier-form', [
            'supplier' => new Supplier(['is_active' => true, 'opening_balance' => 0]),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $supplier = Supplier::query()->create($this->validated($request));

        ActivityLog::log('inventory.supplier.created', auth('admin')->id(), ['supplier' => $supplier->name]);

        return redirect()->route('admin.inventory.suppliers')->with('success', 'Supplier '.$supplier->name.' added.');
    }

    public function edit(Supplier $supplier): View
    {
        return view('admin.inventory.supplier-form', [
            'supplier' => $supplier,
        ]);
    }

    public function update(Request $request, Supplier $supplier): RedirectResponse
    {
        $supplier->update($this->validated($request));

        ActivityLog::log('inventory.supplier.updated', auth('admin')->id(), ['supplier' => $supplier->name]);

        return redirect()->route('admin.inventory.suppliers')->with('success', 'Supplier '.$supplier->name.' updated.');
    }

    public function toggle(Supplier $supplier): RedirectResponse
    {
        $supplier->update(['is_active' => ! $supplier->is_active]);

        return back()->with('success', $supplier->name.' is now '.($supplier->is_active ? 'active' : 'inactive').'.');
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
            'opening_balance' => ['nullable', 'numeric', 'min:-99999999', 'max:99999999'],
            'is_active' => ['nullable', 'boolean'],
            'note' => ['nullable', 'string', 'max:1000'],
        ]);

        $validated['opening_balance'] = round((float) ($validated['opening_balance'] ?? 0), 2);
        $validated['is_active'] = $request->boolean('is_active');

        return $validated;
    }
}
