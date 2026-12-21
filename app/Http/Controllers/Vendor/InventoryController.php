<?php

namespace App\Http\Controllers\Vendor;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\ProductVendorStock;
use App\Models\VendorStockMovement;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class InventoryController extends Controller
{
    public function index(Request $request): View
    {
        $vendor = auth('vendor')->user()->vendor;

        $query = $vendor->stockRows()->with(['product.brand', 'product.category', 'product.coverImage'])->orderBy('product_id');
        $search = trim((string) $request->query('q'));
        if ($search !== '') {
            $query->whereHas('product', function ($q) use ($search) {
                $q->where('name', 'like', '%'.$search.'%')
                    ->orWhereHas('brand', fn ($b) => $b->where('name', 'like', '%'.$search.'%'));
            });
        }
        $filter = $request->query('filter');
        if ($filter === 'low') {
            $query->whereColumn('quantity', '<=', 'low_stock_threshold')->where('quantity', '>', 0);
        } elseif ($filter === 'out') {
            $query->where('quantity', 0);
        }

        $rows = $query->paginate(15)->withQueryString();

        $movements = VendorStockMovement::query()
            ->whereIn('product_vendor_stock_id', $vendor->stockRows()->pluck('product_vendor_stock.id'))
            ->with(['stock.product', 'user'])
            ->latest()
            ->limit(12)
            ->get();

        return view('vendor.inventory', [
            'rows' => $rows,
            'movements' => $movements,
            'search' => $search,
            'filter' => $filter,
        ]);
    }

    /** Update quantity (adjust ±) and warranty / threshold / active for one stock row. */
    public function update(Request $request, ProductVendorStock $row): RedirectResponse
    {
        $vendor = auth('vendor')->user()->vendor;
        if ((int) $row->vendor_id !== (int) $vendor->id) {
            abort(404);
        }

        $validated = $request->validate([
            'quantity' => ['required', 'integer', 'min:0', 'max:100000'],
            'warranty_months' => ['nullable', 'integer', 'min:0', 'max:60'],
            'low_stock_threshold' => ['nullable', 'integer', 'min:0', 'max:1000'],
            'is_active' => ['nullable', 'boolean'],
            'note' => ['nullable', 'string', 'max:200'],
        ]);

        $newQty = (int) $validated['quantity'];
        $delta = $newQty - (int) $row->quantity;

        $row->fill([
            'quantity' => $newQty,
            'warranty_months' => $validated['warranty_months'] ?? $row->warranty_months,
            'low_stock_threshold' => $validated['low_stock_threshold'] ?? $row->low_stock_threshold,
            'is_active' => array_key_exists('is_active', $validated) ? (bool) $validated['is_active'] : $row->is_active,
        ])->save();

        if ($delta !== 0) {
            VendorStockMovement::query()->create([
                'product_vendor_stock_id' => $row->id,
                'type' => 'adjustment',
                'quantity_change' => $delta,
                'quantity_after' => $newQty,
                'note' => $validated['note'] ?? ('Manual adjustment by '.$vendor->shop_name),
                'user_id' => auth('vendor')->id(),
            ]);
        }

        return back()->with('success', $row->product?->name.' stock saved — now '.$newQty.' pcs.');
    }

    /** Stock an existing central-catalog product at this hub. */
    public function store(Request $request): RedirectResponse
    {
        $vendor = auth('vendor')->user()->vendor;

        $validated = $request->validate([
            'product' => ['required', 'integer', 'exists:products,id'],
            'quantity' => ['required', 'integer', 'min:0', 'max:100000'],
            'warranty_months' => ['required', 'integer', 'min:0', 'max:60'],
            'low_stock_threshold' => ['nullable', 'integer', 'min:0', 'max:1000'],
        ]);

        $product = Product::query()->active()->findOrFail($validated['product']);

        $existing = $vendor->stockRows()->where('product_id', $product->id)->first();
        if ($existing) {
            return redirect()->route('vendor.inventory')
                ->with('error', $product->name.' is already in your inventory — edit the row instead.');
        }

        $row = ProductVendorStock::query()->create([
            'product_id' => $product->id,
            'vendor_id' => $vendor->id,
            'quantity' => (int) $validated['quantity'],
            'warranty_months' => (int) $validated['warranty_months'],
            'low_stock_threshold' => $validated['low_stock_threshold'] ?? 5,
            'is_active' => true,
        ]);

        if ((int) $validated['quantity'] > 0) {
            VendorStockMovement::query()->create([
                'product_vendor_stock_id' => $row->id,
                'type' => 'initial',
                'quantity_change' => (int) $validated['quantity'],
                'quantity_after' => (int) $validated['quantity'],
                'note' => 'Initial stock added by '.$vendor->shop_name,
                'user_id' => auth('vendor')->id(),
            ]);
        }

        return redirect()->route('vendor.inventory')
            ->with('success', $product->name.' added to your hub inventory.');
    }
}
