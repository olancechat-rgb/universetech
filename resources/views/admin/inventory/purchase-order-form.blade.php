@extends('layouts.admin')
@section('title', ($po->exists ? 'Edit '.$po->po_no : 'New Purchase Order').' — Universe Tech Admin')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/inventory.css') }}">
@endpush

@section('content')
  <a class="back-link" href="{{ $po->exists ? route('admin.inventory.purchase-orders.show', $po) : route('admin.inventory.purchase-orders') }}">
    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M15 5l-7 7 7 7"/></svg>
    {{ $po->exists ? 'Back to '.$po->po_no : 'Back to Purchase Orders' }}
  </a>

  <div class="db-page-head">
    <div>
      <h1>{{ $po->exists ? 'Edit Purchase Order' : 'New Purchase Order' }}</h1>
      <p>@if ($po->exists){{ $po->po_no }} — draft only. Totals recalculate automatically as you edit lines. @else Pick the supplier and receiving warehouse, add the lines, then save as draft. @endif</p>
    </div>
  </div>

  @php
    $oldItems = old('items');
    $rows = [];
    if (is_array($oldItems)) {
        $rows = $oldItems;
    } elseif ($po->exists) {
        foreach ($po->items as $item) {
            $rows[] = ['product_id' => $item->product_id, 'quantity_ordered' => $item->quantity_ordered, 'unit_cost' => $item->unit_cost, '_product' => $item->product];
        }
    }
    $subtotalStart = 0.0;
    foreach ($rows as $r) { $subtotalStart += ((float) ($r['quantity_ordered'] ?? 0)) * ((float) ($r['unit_cost'] ?? 0)); }
  @endphp

  <form method="post" action="{{ $po->exists ? route('admin.inventory.purchase-orders.update', $po) : route('admin.inventory.purchase-orders.store') }}" data-inv-form data-mode="po" data-search-url="{{ route('admin.inventory.products.search') }}" data-currency="{{ \App\Support\Money::symbol() }}">
    @csrf
    <div class="inv-form-grid">
      <div class="inv-stack">
        <section class="db-panel">
          <div class="db-panel-head">
            <h2>Order lines</h2>
            <span class="pill muted">Search → add product → set qty &amp; cost</span>
          </div>
          <div class="db-panel-body">
            <div class="inv-picker" style="margin-bottom:12px;">
              <input class="input" type="search" data-inv-search placeholder="Search product by name, model, barcode or SKU (UT-00036)…" autocomplete="off" aria-label="Search product to add">
              <div class="inv-results" data-inv-results hidden></div>
            </div>

            <div class="inv-lines-wrap">
              <table class="inv-lines">
                <thead>
                  <tr>
                    <th>Product</th>
                    <th class="num">Quantity</th>
                    <th class="num">Unit cost ({{ \App\Support\Money::symbol() }})</th>
                    <th class="num">Line total</th>
                    <th></th>
                  </tr>
                </thead>
                <tbody data-inv-rows>
                  @foreach ($rows as $i => $row)
                    @php
                      $pid = (int) ($row['product_id'] ?? 0);
                      $rowProduct = $row['_product'] ?? ($pid ? \App\Models\Product::withTrashed()->find($pid) : null);
                      $rowQty = (float) ($row['quantity_ordered'] ?? 1);
                      $rowCost = (float) ($row['unit_cost'] ?? 0);
                    @endphp
                    <tr data-inv-row="{{ $i }}" data-product-id="{{ $pid }}">
                      <td>
                        <div class="inv-prod">
                          <div>
                            <div class="inv-prod-name">{{ $rowProduct?->name ?? 'Product #'.$pid }}</div>
                            <div class="inv-prod-meta">{{ $rowProduct?->sku() ?? '' }}@if ($rowProduct?->model_number) · {{ $rowProduct->model_number }}@endif</div>
                          </div>
                        </div>
                        <input type="hidden" name="items[{{ $i }}][product_id]" value="{{ $pid }}">
                      </td>
                      <td class="num"><input class="input inv-qty-input" type="number" name="items[{{ $i }}][quantity_ordered]" min="1" step="1" required value="{{ old('items.'.$i.'.quantity_ordered', (int) $rowQty) }}" aria-label="Quantity ordered"></td>
                      <td class="num"><input class="input inv-cost-input" type="number" name="items[{{ $i }}][unit_cost]" min="0" step="0.01" required value="{{ old('items.'.$i.'.unit_cost', number_format($rowCost, 2, '.', '')) }}" aria-label="Unit cost"></td>
                      <td class="num inv-line-total" data-inv-line-total>{{ \App\Support\ProductCard::money($rowQty * $rowCost) }}</td>
                      <td class="num"><button type="button" class="inv-remove" data-inv-remove title="Remove line" aria-label="Remove line">×</button></td>
                    </tr>
                  @endforeach
                  <tr data-inv-empty>
                    <td colspan="5" class="inv-lines-empty">No lines yet — search above to add a product.</td>
                  </tr>
                </tbody>
              </table>
            </div>

            <div class="inv-totals">
              <div class="inv-totals-row"><span>Subtotal</span><span class="num" data-inv-subtotal>{{ \App\Support\ProductCard::money($subtotalStart) }}</span></div>
              <div class="inv-totals-row"><span>Discount</span><span class="num" data-inv-discount-view>− {{ \App\Support\ProductCard::money((float) old('discount', $po->discount ?? 0)) }}</span></div>
              <div class="inv-totals-row"><span>Transport cost</span><span class="num" data-inv-transport-view>+ {{ \App\Support\ProductCard::money((float) old('transport_cost', $po->transport_cost ?? 0)) }}</span></div>
              <div class="inv-totals-row grand"><span>Total</span><span class="num" data-inv-total>{{ \App\Support\ProductCard::money($po->total ?? $subtotalStart) }}</span></div>
            </div>
          </div>
        </section>
      </div>

      <div class="inv-stack">
        <section class="db-panel">
          <div class="db-panel-head"><h2>Order details</h2></div>
          <div class="db-panel-body inv-stack">
            <label>Supplier *
              <select class="select" name="supplier_id" required style="margin-top:4px;">
                <option value="">— Choose supplier —</option>
                @foreach ($suppliers as $supplier)
                  <option value="{{ $supplier->id }}" @selected((int) old('supplier_id', $po->supplier_id) === $supplier->id)>{{ $supplier->name }}@if (! $supplier->is_active) (inactive)@endif</option>
                @endforeach
              </select>
            </label>
            <label>Receive into warehouse *
              <select class="select" name="warehouse_id" required style="margin-top:4px;">
                <option value="">— Choose warehouse —</option>
                @foreach ($warehouses as $w)
                  <option value="{{ $w->id }}" @selected((int) old('warehouse_id', $po->warehouse_id ?? $defaultWarehouseId) === $w->id)>{{ $w->name }} ({{ $w->code }})@if (! $w->is_active) (inactive)@endif</option>
                @endforeach
              </select>
            </label>
            <label>Expected delivery date
              <input class="input" type="date" name="expected_at" value="{{ old('expected_at', $po->expected_at?->format('Y-m-d')) }}" style="margin-top:4px;">
            </label>
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;">
              <label>Discount ({{ \App\Support\Money::symbol() }})
                <input class="input" type="number" name="discount" min="0" step="0.01" value="{{ old('discount', $po->discount ?? 0) }}" data-inv-discount style="margin-top:4px;">
              </label>
              <label>Transport cost ({{ \App\Support\Money::symbol() }})
                <input class="input" type="number" name="transport_cost" min="0" step="0.01" value="{{ old('transport_cost', $po->transport_cost ?? 0) }}" data-inv-transport style="margin-top:4px;">
              </label>
            </div>
            <label>Paid amount ({{ \App\Support\Money::symbol() }})
              <input class="input" type="number" name="paid_amount" min="0" step="0.01" value="{{ old('paid_amount', $po->paid_amount ?? 0) }}" style="margin-top:4px;">
              <span class="inv-hint">Advance / partial payment already made to the supplier — the rest shows as balance due.</span>
            </label>
            <label>Note
              <textarea class="textarea" name="note" rows="3" maxlength="1000" placeholder="Optional note for this order" style="margin-top:4px;">{{ old('note', $po->note) }}</textarea>
            </label>
            <button class="btn btn-orange btn-block" type="submit">{{ $po->exists ? 'Save Changes' : 'Save Draft Purchase Order' }}</button>
            <span class="inv-hint">Stock only moves when you receive the order — after saving, press <b>Mark as Ordered</b>, then enter received quantities.</span>
          </div>
        </section>
      </div>
    </div>
  </form>
@endsection

@push('scripts')
<script>window.UT = window.UT || {}; window.UT.currency = @json(\App\Support\Money::jsConfig());</script>
<script src="{{ asset('js/money.js') }}"></script>
<script src="{{ asset('js/inventory.js') }}"></script>
@endpush
