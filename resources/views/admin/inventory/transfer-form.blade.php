@extends('layouts.admin')
@section('title', 'New Stock Transfer — Universe Tech Admin')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/inventory.css') }}">
@endpush

@section('content')
  <a class="back-link" href="{{ route('admin.inventory.transfers') }}">
    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M15 5l-7 7 7 7"/></svg>
    Back to Stock Transfers
  </a>

  <div class="db-page-head">
    <div>
      <h1>New Stock Transfer</h1>
      <p>Save as draft first — stock only leaves the source warehouse when you Dispatch it. Completing the transfer adds stock at the destination (a warehouse, or a vendor hub's sellable stock).</p>
    </div>
  </div>

  @php
    $prefillStock = null;
    if ($prefill) {
        $prefillStock = \App\Models\WarehouseStock::query()->where('warehouse_id', $fromId)->where('product_id', $prefill->id)->value('quantity');
    }
  @endphp

  <form method="post" action="{{ route('admin.inventory.transfers.store') }}" data-inv-form data-mode="transfer" data-search-url="{{ route('admin.inventory.products.search') }}" data-currency="{{ \App\Support\Money::symbol() }}" data-transfer-form>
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
                    <th class="num">Available at source</th>
                    <th class="num">Quantity</th>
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
                      <td class="num"><input class="input inv-qty-input" type="number" name="items[0][quantity]" min="1" step="1" required value="1" aria-label="Quantity"></td>
                      <td class="num"><button type="button" class="inv-remove" data-inv-remove title="Remove line" aria-label="Remove line">×</button></td>
                    </tr>
                  @endif
                  <tr data-inv-empty>
                    <td colspan="4" class="inv-lines-empty">No lines yet — search above to add a product.</td>
                  </tr>
                </tbody>
              </table>
            </div>
          </div>
        </section>
      </div>

      <div class="inv-stack">
        <section class="db-panel">
          <div class="db-panel-head"><h2>Route</h2></div>
          <div class="db-panel-body inv-stack">
            <label>From warehouse *
              <select class="select" name="from_warehouse_id" required data-inv-warehouse style="margin-top:4px;">
                @foreach ($warehouses as $w)
                  <option value="{{ $w->id }}" @selected((int) old('from_warehouse_id', $fromId) === $w->id)>{{ $w->name }} ({{ $w->code }})</option>
                @endforeach
              </select>
              <span class="inv-hint">Available stock in the line table follows this warehouse.</span>
            </label>

            <div>
              <span style="display:block;font-size:11.5px;font-weight:700;color:#5f6874;margin-bottom:5px;">Destination *</span>
              <div class="inv-radio-row">
                <label><input type="radio" name="to_type" value="warehouse" @checked(old('to_type', 'warehouse') === 'warehouse')> Another warehouse</label>
                <label><input type="radio" name="to_type" value="vendor" @checked(old('to_type') === 'vendor')> Vendor hub (replenish)</label>
              </div>
            </div>

            <label data-inv-dest="warehouse">Destination warehouse *
              <select class="select" name="to_warehouse_id" data-inv-dest-select="warehouse" style="margin-top:4px;">
                <option value="">— Choose warehouse —</option>
                @foreach ($toWarehouses as $w)
                  <option value="{{ $w->id }}" @selected((int) old('to_warehouse_id') === $w->id)>{{ $w->name }} ({{ $w->code }})</option>
                @endforeach
              </select>
            </label>

            <label data-inv-dest="vendor" style="display:none;">Vendor hub *
              <select class="select" name="to_vendor_id" data-inv-dest-select="vendor" style="margin-top:4px;" disabled>
                <option value="">— Choose vendor hub —</option>
                @foreach ($vendors as $vendor)
                  <option value="{{ $vendor->id }}" @selected((int) old('to_vendor_id') === $vendor->id)>{{ $vendor->shop_name }}@if ($vendor->area) — {{ $vendor->area }}@endif</option>
                @endforeach
              </select>
              <span class="inv-hint">On completion the hub's sellable stock (<span class="inv-mono">product_vendor_stock</span>) goes up and a hub stock movement is recorded.</span>
            </label>

            <label>Note
              <textarea class="textarea" name="note" rows="3" maxlength="1000" placeholder="Optional note — vehicle, courier, gate pass…" style="margin-top:4px;">{{ old('note') }}</textarea>
            </label>
            <button class="btn btn-orange btn-block" type="submit">Save Draft Transfer</button>
            <span class="inv-hint">Nothing moves until you press <b>Dispatch</b> on the next screen. Insufficient stock is blocked at dispatch (unless negative stock is enabled in inventory settings).</span>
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
<script>
(function () {
  var form = document.querySelector('[data-transfer-form]');
  if (!form) return;
  var radios = form.querySelectorAll('input[name="to_type"]');
  function sync() {
    var type = 'warehouse';
    radios.forEach(function (r) { if (r.checked) type = r.value; });
    form.querySelectorAll('[data-inv-dest]').forEach(function (wrap) {
      var on = wrap.getAttribute('data-inv-dest') === type;
      wrap.style.display = on ? '' : 'none';
    });
    form.querySelectorAll('[data-inv-dest-select]').forEach(function (sel) {
      sel.disabled = sel.getAttribute('data-inv-dest-select') !== type;
      sel.required = sel.getAttribute('data-inv-dest-select') === type;
    });
  }
  radios.forEach(function (r) { r.addEventListener('change', sync); });
  sync();
})();
</script>
@endpush
