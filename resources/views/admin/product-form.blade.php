@extends('layouts.admin')
@section('title', ($product->exists ? 'Edit '.$product->name : 'New Product').' — Universe Tech Admin')

@push('styles')
<style>
    .form-grid { display: grid; grid-template-columns: repeat(2, 1fr); gap: 14px; }
    .form-grid .full { grid-column: 1 / -1; }
    .id-row { display: grid; grid-template-columns: repeat(4, 1fr); gap: 14px; align-items: end; }
    @media (max-width: 1350px) { .id-row { grid-template-columns: repeat(2, 1fr); } }
    .spec-table input { margin-bottom: 6px; }
</style>
@endpush

@section('content')
  <a class="back-link" href="{{ route('admin.products') }}">
    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M15 5l-7 7 7 7"/></svg>
    Back to Products
  </a>

  <div class="db-page-head">
    <div>
      <h1>{{ $product->exists ? 'Edit Product' : 'New Product' }}</h1>
      <p>@if ($product->exists){{ $product->name }} · total stock {{ (int) ($stockTotal ?? 0) }} pcs across all warehouses @else Add a product to the central catalog @endif</p>
    </div>
    @if ($product->exists)<a class="btn btn-ghost btn-sm" href="{{ route('public.product.show', $product->slug) }}" target="_blank">View on site ↗</a>@endif
  </div>

  <form method="post" action="{{ $product->exists ? route('admin.products.update', $product) : route('admin.products.store') }}">
    @csrf
    <div style="display:grid;grid-template-columns:1.6fr 1fr;gap:16px;align-items:start;">
      <div class="side-stack">
        <section class="db-panel">
          <div class="db-panel-head"><h2>Product Info</h2></div>
          <div class="db-panel-body form-grid">
            <label class="full">Name *<input class="input" type="text" name="name" required maxlength="180" value="{{ old('name', $product->name) }}" style="margin-top:4px;"></label>
            <div class="full id-row">
              <label>Slug {{ $product->exists ? '(immutable)' : '' }}<input class="input" type="text" name="slug" maxlength="180" value="{{ old('slug', $product->slug) }}" placeholder="auto-generated from name" {{ $product->exists ? 'readonly' : '' }} style="margin-top:4px;"></label>
              <label>Model number<input class="input" type="text" name="model_number" maxlength="80" value="{{ old('model_number', $product->model_number) }}" style="margin-top:4px;"></label>
              <label>Serial number<input class="input" type="text" name="serial_number" maxlength="100" value="{{ old('serial_number', $product->serial_number) }}" placeholder="e.g. SN-000123" style="margin-top:4px;"></label>
              <label>Barcode / SKU (POS)<input class="input" type="text" name="barcode" maxlength="60" value="{{ old('barcode', $product->barcode) }}" placeholder="e.g. 8940001234567" style="margin-top:4px;"></label>
            </div>
            <label class="full">Short description (card + listing)<textarea class="textarea" name="short_description" rows="2" maxlength="300" style="margin-top:4px;">{{ old('short_description', $product->short_description) }}</textarea></label>
            <label class="full">Full description (product page)<textarea class="textarea" name="description" rows="8" style="margin-top:4px;">{{ old('description', $product->description) }}</textarea></label>
            <label>Meta title<input class="input" type="text" name="meta_title" maxlength="120" value="{{ old('meta_title', $product->meta_title) }}" style="margin-top:4px;"></label>
            <label>Meta description<input class="input" type="text" name="meta_description" maxlength="220" value="{{ old('meta_description', $product->meta_description) }}" style="margin-top:4px;"></label>
          </div>
        </section>

        @include('partials.admin.product-images')

        @if ($product->exists)
          <section class="db-panel">
            <div class="db-panel-head"><h2>Stock by warehouse (read-only)</h2></div>
            <div class="db-table-wrap">
              <table class="db-table">
                <thead><tr><th>Warehouse</th><th class="num">Qty</th><th class="num">Avg cost</th></tr></thead>
                <tbody>
                  @forelse (($stockRows ?? collect()) as $row)
                    <tr>
                      <td>{{ $row->warehouse?->name }} @if ($row->warehouse?->type === 'hub')<span class="pill info">Hub</span>@endif</td>
                      <td class="num"><b>{{ (int) $row->quantity }}</b></td>
                      <td class="num">{{ \App\Support\ProductCard::money($row->avg_cost ?? 0) }}</td>
                    </tr>
                  @empty
                    <tr><td colspan="3" style="text-align:center;padding:18px;color:#69707c;">No stock yet for this product.</td></tr>
                  @endforelse
                </tbody>
                @if (($stockRows ?? collect())->isNotEmpty())
                  <tfoot><tr><th>Total</th><th class="num">{{ (int) ($stockTotal ?? 0) }}</th><th></th></tr></tfoot>
                @endif
              </table>
            </div>
            <div class="db-panel-body" style="padding-top:12px;font-size:12.5px;color:#69707c;">
              Stock is added through Inventory —
              <a href="{{ route('admin.inventory.adjustments.create', ['warehouse' => ($defaultStockWh ?? \App\Models\Warehouse::defaultWarehouse()?->id), 'product' => $product->id]) }}">Stock Adjustment</a>
              or <a href="{{ route('admin.inventory.transfers.create', ['from' => ($defaultStockWh ?? \App\Models\Warehouse::defaultWarehouse()?->id), 'product' => $product->id]) }}">Stock Transfer</a>.
              POS sells this stock from any warehouse.
            </div>
          </section>
        @endif
      </div>

      <div class="side-stack">
        <section class="db-panel">
          <div class="db-panel-head"><h2>Organization &amp; Price</h2></div>
          <div class="db-panel-body form-grid" style="grid-template-columns:1fr;">
            <label>Category *
              <select class="select" name="category_id" required style="margin-top:4px;">
                <option value="">— select —</option>
                @foreach ($categories as $category)
                  <option value="{{ $category->id }}" {{ (int) old('category_id', $product->category_id) === $category->id ? 'selected' : '' }}>{{ $category->parent?->name ? $category->parent->name.' › ' : '' }}{{ $category->name }}</option>
                @endforeach
              </select>
            </label>
            <label>Brand
              <select class="select" name="brand_id" style="margin-top:4px;">
                <option value="">— none —</option>
                @foreach ($brands as $brand)
                  <option value="{{ $brand->id }}" {{ (int) old('brand_id', $product->brand_id) === $brand->id ? 'selected' : '' }}>{{ $brand->name }}</option>
                @endforeach
              </select>
            </label>
            <label>Price ({{ \App\Support\Money::symbol() }}) *<input class="input" type="number" name="price" required min="0" step="0.01" value="{{ old('price', $product->price) }}" style="margin-top:4px;"></label>
            <label>Old price ({{ \App\Support\Money::symbol() }}) (strikethrough)<input class="input" type="number" name="old_price" min="0" step="0.01" value="{{ old('old_price', $product->old_price) }}" style="margin-top:4px;"></label>
            <label>Warranty (months)<input class="input" type="number" name="warranty_months" min="0" max="120" value="{{ old('warranty_months', $product->warranty_months ?? 12) }}" style="margin-top:4px;"></label>
          </div>
        </section>

        <section class="db-panel">
          <div class="db-panel-head"><h2>Status</h2></div>
          <div class="db-panel-body" style="display:grid;gap:10px;">
            <label style="display:flex;gap:10px;align-items:center;font-size:14px;">
              <input type="checkbox" name="is_active" value="1" {{ old('is_active', $product->exists ? $product->is_active : true) ? 'checked' : '' }} style="width:17px;height:17px;"> Active (visible on site)
            </label>
            <label style="display:flex;gap:10px;align-items:center;font-size:14px;">
              <input type="checkbox" name="is_featured" value="1" {{ old('is_featured', $product->is_featured) ? 'checked' : '' }} style="width:17px;height:17px;"> Featured on home page
            </label>
            <button class="btn btn-orange" type="submit">{{ $product->exists ? 'Save Changes' : 'Create Product' }}</button>
          </div>
        </section>

        @unless ($product->exists)
          <section class="db-panel">
            <div class="db-panel-head"><h2>Opening Stock (optional)</h2></div>
            <div class="db-panel-body form-grid">
              <label class="full">Warehouse
                <select class="select" name="stock_warehouse_id" style="margin-top:4px;">
                  @foreach (($warehouses ?? []) as $wh)
                    <option value="{{ $wh->id }}" {{ (int) old('stock_warehouse_id', $defaultWarehouseId ?? 0) === (int) $wh->id ? 'selected' : '' }}>{{ $wh->name }}{{ $wh->type === 'hub' ? ' (hub)' : '' }}{{ $wh->is_default ? ' — default' : '' }}</option>
                  @endforeach
                </select>
              </label>
              <label>Quantity<input class="input" type="number" name="opening_stock" min="0" max="1000000" step="1" value="{{ old('opening_stock') }}" placeholder="0" style="margin-top:4px;"></label>
              <label>Unit cost ({{ \App\Support\Money::symbol() }})<input class="input" type="number" name="opening_unit_cost" min="0" step="0.01" value="{{ old('opening_unit_cost') }}" placeholder="optional" style="margin-top:4px;"></label>
              <p class="full" style="margin:0;font-size:12px;color:#8a919d;">Starting stock for this new product — saved as an “Opening” stock adjustment so it shows in POS and on the storefront right away. Leave quantity 0 to add stock later.</p>
            </div>
          </section>
        @endunless

        @if ($attributes->isNotEmpty())
          <section class="db-panel">
            <div class="db-panel-head"><h2>Options (Attributes)</h2></div>
            <div class="db-panel-body" style="display:grid;gap:12px;">
              @php $assigned = old('attribute_values', $assignedValueIds ?? []); @endphp
              @foreach ($attributes as $attribute)
                <div style="border:1px solid #eef0f3;border-radius:10px;padding:10px 12px;">
                  <span style="font-size:13.5px;font-weight:700;">{{ $attribute->name }}</span>
                  <span class="pill muted" style="margin-left:6px;">{{ $attribute->input_type === 'color' ? 'swatches' : 'pills' }}</span>
                  <div style="display:flex;gap:8px;flex-wrap:wrap;margin-top:8px;">
                    @foreach ($attribute->values as $value)
                      <label style="display:inline-flex;gap:6px;align-items:center;border:1px solid #e4e7ec;border-radius:8px;padding:5px 10px;font-size:12.5px;cursor:pointer;">
                        <input type="checkbox" name="attribute_values[]" value="{{ $value->id }}" {{ in_array($value->id, $assigned) ? 'checked' : '' }} style="width:14px;height:14px;">
                        @if ($attribute->input_type === 'color')<span style="width:14px;height:14px;border-radius:50%;display:inline-block;border:1px solid #d5d9df;background:{{ $value->swatch ?: '#e4e7ec' }};"></span>@endif
                        {{ $value->label }}
                      </label>
                    @endforeach
                  </div>
                </div>
              @endforeach
              <p style="margin:0;font-size:12px;color:#8a919d;">Only the checked values show on this product's page — unchecked attributes never appear.</p>
            </div>
          </section>
        @endif
      </div>
    </div>
  </form>
@endsection
