<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Attribute;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\Warehouse;
use App\Models\WarehouseStock;
use App\Services\Inventory\InventoryService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class ProductController extends Controller
{
    public function index(Request $request): View
    {
        $query = Product::query()->with(['brand', 'category', 'coverImage'])
            ->withSum(['warehouseStocks as network_stock' => fn ($q) => $q->whereNull('variant_id')->whereHas('warehouse', fn ($w) => $w->where('is_active', true))], 'quantity');

        $search = trim((string) $request->query('q'));
        if ($search !== '') {
            $query->where(fn ($q) => $q->where('name', 'like', '%'.$search.'%')
                ->orWhere('model_number', 'like', '%'.$search.'%')
                ->orWhere('serial_number', 'like', '%'.$search.'%')
                ->orWhereHas('brand', fn ($b) => $b->where('name', 'like', '%'.$search.'%')));
        }
        $category = $request->query('category');
        if ($category) {
            $query->where('category_id', $category);
        }

        return view('admin.products', [
            'products' => $query->latest()->paginate(15)->withQueryString(),
            'search' => $search,
            'categories' => Category::query()->whereNull('parent_id')->orderBy('name')->get(),
            'category' => $category,
        ]);
    }

    public function create(): View
    {
        $warehouses = Warehouse::query()->where('is_active', true)->orderByDesc('is_default')->orderBy('name')->get();

        return view('admin.product-form', [
            'product' => new Product(['warranty_months' => 12, 'is_active' => true]),
            'brands' => Brand::query()->orderBy('name')->get(),
            'categories' => Category::query()->whereNull('parent_id')->orderBy('name')->get(),
            'attributes' => Attribute::query()->active()->with('values')->orderBy('position')->get(),
            'warehouses' => $warehouses,
            'defaultWarehouseId' => ($warehouses->firstWhere('is_default', true) ?? $warehouses->first())?->id,
        ]);
    }

    public function edit(Product $product): View
    {
        $stockRows = WarehouseStock::query()->with('warehouse')
            ->where('product_id', $product->id)->whereNull('variant_id')->get()
            ->sortBy(fn (WarehouseStock $row) => sprintf('%d-%05d', $row->warehouse?->is_default ? 0 : 1, (int) $row->warehouse_id))
            ->values();

        return view('admin.product-form', [
            'product' => $product->load('attributeValues', 'images'),
            'brands' => Brand::query()->orderBy('name')->get(),
            'categories' => Category::query()->whereNull('parent_id')->orderBy('name')->get(),
            'attributes' => Attribute::query()->active()->with('values')->orderBy('position')->get(),
            'assignedValueIds' => $product->attributeValues->pluck('id')->all(),
            'stockRows' => $stockRows,
            'stockTotal' => (int) $stockRows->sum('quantity'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validated($request);
        $opening = $request->validate([
            'opening_stock' => ['nullable', 'integer', 'min:0', 'max:1000000'],
            'stock_warehouse_id' => ['nullable', 'integer', 'exists:warehouses,id'],
            'opening_unit_cost' => ['nullable', 'numeric', 'min:0', 'max:99999999'],
        ]);
        $validated['slug'] = $this->uniqueSlug($validated['name']);

        $product = Product::query()->create($validated);
        $this->syncAttributes($product, $request);

        // Optional opening stock typed on the Add Product form → an "Opening" stock adjustment.
        $stockNote = '';
        $qty = (int) ($opening['opening_stock'] ?? 0);
        if ($qty > 0) {
            $warehouse = Warehouse::query()->where('is_active', true)->find((int) ($opening['stock_warehouse_id'] ?? 0))
                ?? Warehouse::defaultWarehouse();
            if ($warehouse) {
                try {
                    app(InventoryService::class)->createAdjustment(
                        $warehouse,
                        'opening',
                        'Opening stock — '.Str::limit($product->name, 100, ''),
                        'Added while creating the product from the Add Product form.',
                        [[
                            'product_id' => $product->id,
                            'quantity_change' => $qty,
                            'unit_cost' => $opening['opening_unit_cost'] ?? null,
                        ]],
                        (int) auth('admin')->id()
                    );
                    $stockNote = ' with '.$qty.' opening stock at '.$warehouse->name;
                } catch (\Throwable $e) {
                    \Illuminate\Support\Facades\Log::warning('Opening stock failed for product '.$product->id.': '.$e->getMessage());
                }
            }
        }

        return redirect()->route('admin.products.edit', $product)
            ->with('success', $product->name.' created'.$stockNote.($stockNote === '' ? ' — add stock from Inventory → Stock Adjustments whenever you are ready.' : '.'));
    }

    public function update(Request $request, Product $product): RedirectResponse
    {
        $validated = $this->validated($request);

        $product->update($validated);
        $this->syncAttributes($product, $request);

        return back()->with('success', $product->name.' saved.');
    }

    private function syncAttributes(Product $product, Request $request): void
    {
        $ids = array_filter(array_map('intval', (array) $request->input('attribute_values', [])));
        $valid = \App\Models\AttributeValue::query()->whereIn('id', $ids)->pluck('id');
        $product->attributeValues()->sync($valid);
    }

    public function toggle(Product $product): RedirectResponse
    {
        $product->update(['is_active' => ! $product->is_active]);

        return back()->with('success', $product->name.' is now '.($product->is_active ? 'live' : 'hidden').' on the storefront.');
    }

    public function toggleFeatured(Product $product): RedirectResponse
    {
        $product->update(['is_featured' => ! $product->is_featured]);

        return back()->with('success', $product->name.' '.($product->is_featured ? 'added to' : 'removed from').' featured listings.');
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:180'],
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'brand_id' => ['required', 'integer', 'exists:brands,id'],
            'model_number' => ['nullable', 'string', 'max:60'],
            'serial_number' => ['nullable', 'string', 'max:100'],
            'barcode' => ['nullable', 'string', 'max:60'],
            'short_description' => ['required', 'string', 'max:200'],
            'description' => ['nullable', 'string', 'max:5000'],
            'price' => ['required', 'numeric', 'min:0'],
            'old_price' => ['nullable', 'numeric', 'min:0', 'gt:price'],
            'warranty_months' => ['required', 'integer', 'min:0', 'max:60'],
            'is_active' => ['nullable', 'boolean'],
            'is_featured' => ['nullable', 'boolean'],
        ]);
    }

    private function uniqueSlug(string $name): string
    {
        $base = Str::slug($name) ?: 'product';
        $slug = $base;
        $i = 2;
        while (Product::query()->where('slug', $slug)->exists()) {
            $slug = $base.'-'.$i++;
        }

        return $slug;
    }
}
