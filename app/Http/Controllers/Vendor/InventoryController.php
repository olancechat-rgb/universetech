<?php

namespace App\Http\Controllers\Vendor;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\ProductVendorStock;
use App\Models\VendorStockMovement;
use App\Models\WarehouseStock;
use App\Services\Inventory\HubStockService;
use App\Services\Inventory\InventoryService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * Vendor portal → Hub inventory.
 *
 * Phase 19: the vendor hub is a real warehouse row (type = hub). Stock lives in warehouse_stock and
 * every change goes through InventoryService::apply() — which mirrors product_vendor_stock
 * (+ vendor_stock_movements) so the online storefront, cart and vendor portal always agree.
 */
class InventoryController extends Controller
{
    public function __construct(
        private readonly InventoryService $inventory,
        private readonly HubStockService $hubs,
    ) {
    }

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
        $note = trim((string) ($validated['note'] ?? ''));

        DB::transaction(function () use ($vendor, $row, $validated, $newQty, $note): void {
            $hub = $this->hubs->forVendor($vendor);
            if (! $hub) {
                throw new \RuntimeException('Hub warehouse not found.');
            }

            // warehouse_stock is the source of truth — adjust the hub ledger; the mirror follows.
            $stockRow = $this->hubs->lockRow($hub, (int) $row->product_id, $row->variant_id);
            $delta = $newQty - (int) $stockRow->quantity;

            if ($delta !== 0) {
                $this->inventory->apply($hub, (int) $row->product_id, $delta, $delta > 0 ? 'adjustment_in' : 'adjustment_out', [
                    'variant_id' => $row->variant_id,
                    'reference_type' => 'vendor_stock',
                    'reference_id' => $row->id,
                    'note' => $note !== '' ? $note : 'Manual adjustment by '.$vendor->shop_name,
                    'user_id' => auth('vendor')->id(),
                ]);
            }

            $threshold = max(0, (int) ($validated['low_stock_threshold'] ?? $row->low_stock_threshold));

            $row->refresh()->fill([
                'warranty_months' => $validated['warranty_months'] ?? $row->warranty_months,
                'low_stock_threshold' => $threshold,
                'is_active' => array_key_exists('is_active', $validated) ? (bool) $validated['is_active'] : $row->is_active,
            ])->save();

            WarehouseStock::query()
                ->where('warehouse_id', $hub->id)
                ->where('product_id', $row->product_id)
                ->when($row->variant_id === null, fn ($q) => $q->whereNull('variant_id'), fn ($q) => $q->where('variant_id', $row->variant_id))
                ->update(['low_stock_threshold' => $threshold]);
        });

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

        $qty = (int) $validated['quantity'];
        $warranty = (int) $validated['warranty_months'];
        $threshold = max(0, (int) ($validated['low_stock_threshold'] ?? 5));

        DB::transaction(function () use ($vendor, $product, $qty, $warranty, $threshold): void {
            $hub = $this->hubs->forVendor($vendor);
            if (! $hub) {
                throw new \RuntimeException('Hub warehouse not found.');
            }

            if ($qty > 0) {
                $this->inventory->apply($hub, (int) $product->id, $qty, 'adjustment_in', [
                    'variant_id' => null,
                    'reference_type' => 'vendor_stock',
                    'reference_id' => null,
                    'note' => 'Initial stock added by '.$vendor->shop_name,
                    'user_id' => auth('vendor')->id(),
                    'mirror_movement_type' => 'initial',
                ]);
            } else {
                // Zero opening stock: make sure both ledgers carry the row (quantity 0).
                $stockRow = $this->hubs->lockRow($hub, (int) $product->id, null);
                $stockRow->forceFill(['low_stock_threshold' => $threshold])->save();

                ProductVendorStock::query()->createOrFirst(
                    ['product_id' => $product->id, 'vendor_id' => $vendor->id, 'variant_id' => null],
                    ['quantity' => 0, 'low_stock_threshold' => $threshold, 'warranty_months' => $warranty, 'is_active' => true]
                );
            }

            $row = $vendor->stockRows()->where('product_id', $product->id)->first();
            if ($row) {
                $row->fill(['warranty_months' => $warranty, 'low_stock_threshold' => $threshold, 'is_active' => true])->save();
            }

            WarehouseStock::query()
                ->where('warehouse_id', $hub->id)
                ->where('product_id', $product->id)
                ->whereNull('variant_id')
                ->update(['low_stock_threshold' => $threshold]);
        });

        return redirect()->route('vendor.inventory')
            ->with('success', $product->name.' added to your hub inventory.');
    }
}
