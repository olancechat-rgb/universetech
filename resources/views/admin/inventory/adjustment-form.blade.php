@extends('layouts.admin')
@section('title', 'New Stock Adjustment — Universe Tech Admin')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/inventory.css') }}">
@endpush

@section('content')
  <a class="back-link" href="{{ route('admin.inventory.adjustments') }}">
    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M15 5l-7 7 7 7"/></svg>
    Back to Stock Adjustments
  </a>

  <div class="db-page-head">
    <div>
      <h1>New Stock Adjustment</h1>
      <p>Post stock in or out of one warehouse with a reason — the lines hit the ledger immediately, and nothing can take stock below zero.</p>
    </div>
  </div>

  @php
    $prefillStock = null;
    if ($prefill) {
        $prefillStock = \App\Models\WarehouseStock::query()->where('warehouse_id', $warehouseId)->where('product_id', $prefill->id)->value('quantity');
    }
  @endphp

  <form method="post" action="{{ route('admin.inventory.adjustments.store') }}" data-inv-form data-mode="adjustment" data-search-url="{{ route('admin.inventory.products.search') }}" data-currency="{{ \App\Support\Money::symbol() }}">
    @csrf
    <div class="inv-form-grid">
      <div class="inv-stack">
        <section class="db-panel">
          <div class="db-panel-head">
            <h2>Products &amp; quantities</h2>
            <span class="pill muted">Add lines with the search box</span>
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
                    <th class="num">Current stock</th>
                    <th class="num">Qty change (±)</th>
                    <th class="num">Unit cost</th>
                    <th></th>
                  </tr>
                </thead>
                <tbody data-inv-rows>
                  @if ($prefill)
                    <tr data-inv-row="0" data-product-id="{{ $prefill->id }}">
                      <td>
                        <div class="inv-prod">
                          <div>
                            <div class="inv-prod-name">{{ $prefill->name }}</div>
                            <div class="inv-prod-meta">{{ $prefill->sku() }}@if ($prefill->model_number) · {{ $prefill->model_number }}@endif</div>
                          </div>
                        </div>
                        <input type="hidden" name="items[0][product_id]" value="{{ $prefill->id }}">
                      </td>
                      <td class="num" data-inv-cur-stock>{{ $prefillStock !== null ? (int) $prefillStock : '—' }}</td>
                      <td class="num"><input class="input inv-qty-input" type="number" name="items[0][quantity_change]" step="1" required placeholder="+ / −" aria-label="Quantity change"></td>
                      <td class="num"><input class="input inv-cost-input" type="number" name="items[0][unit_cost]" min="0" step="0.01" placeholder="optional" aria-label="Unit cost"></td>
                      <td class="num"><button type="button" class="inv-remove" data-inv-remove title="Remove line" aria-label="Remove line">×</button></td>
                    </tr>
                  @endif
                  <tr data-inv-empty>
                    <td colspan="5" class="inv-lines-empty">No lines yet — search above to add a product.</td>
                  </tr>
                </tbody>
              </table>
            </div>
          </div>
        </section>
      </div>

      <div class="inv-stack">
        <section class="db-panel">
          <div class="db-panel-head"><h2>Adjustment details</h2></div>
          <div class="db-panel-body inv-stack">
            <label>Warehouse *
              <select class="select" name="warehouse_id" required data-inv-warehouse style="margin-top:4px;">
                @foreach ($warehouses as $w)
                  <option value="{{ $w->id }}" @selected((int) old('warehouse_id', $warehouseId) === $w->id)>{{ $w->name }} ({{ $w->code }})</option>
                @endforeach
              </select>
              <span class="inv-hint">Current stock in the line table follows this warehouse.</span>
            </label>
            <label>Type *
              <select class="select" name="type" required data-inv-type style="margin-top:4px;">
                @foreach ($types as $key => $label)
                  <option value="{{ $key }}" @selected(old('type', 'adjustment') === $key)>{{ $label }}</option>
                @endforeach
              </select>
            </label>
            <span class="inv-hint" data-inv-mode-hint></span>
            <label>Reason *
              <input class="input" type="text" name="reason" required maxlength="150" value="{{ old('reason') }}" placeholder="e.g. Opening stock, physical count, damaged in transit" style="margin-top:4px;">
            </label>
            <label>Note
              <textarea class="textarea" name="note" rows="3" maxlength="1000" placeholder="Optional internal note" style="margin-top:4px;">{{ old('note') }}</textarea>
            </label>
            <button class="btn btn-orange btn-block" type="submit">Post Adjustment</button>
            <span class="inv-hint">Unit cost moves the warehouse average cost (used for stock valuation) — leave blank to keep the average unchanged.</span>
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
