@extends('layouts.admin')
@section('title', 'New Stock Request — Universe Tech Admin')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/inventory.css') }}">
<link rel="stylesheet" href="{{ asset('css/branches.css') }}">
@endpush

@section('content')
  <a class="back-link" href="{{ route('admin.branches.requests.index') }}">
    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M15 5l-7 7 7 7"/></svg>
    Back to Stock Requests
  </a>

  <div class="db-page-head">
    <div>
      <h1>New Stock Request</h1>
      <p>Ask another branch to send you stock. The source branch reviews the request (and may adjust quantities), then dispatches — you confirm receipt when the stock arrives.</p>
    </div>
  </div>

  <form method="post" action="{{ route('admin.branches.requests.store') }}" data-inv-form data-mode="transfer" data-search-url="{{ route('admin.branches.requests.products.search') }}" data-currency="{{ \App\Support\Money::symbol() }}">
    @csrf
    <div class="inv-form-grid">
      <div class="inv-stack">
        <section class="db-panel">
          <div class="db-panel-head">
            <h2>Products &amp; quantities you need</h2>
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
                    <th class="num">Quantity needed</th>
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
                      <td class="num"><input class="input inv-qty-input" type="number" name="items[0][quantity]" min="1" step="1" required value="{{ old('items.0.quantity', 1) }}" aria-label="Quantity needed"></td>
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
          <div class="db-panel-head"><h2>Route &amp; details</h2></div>
          <div class="db-panel-body inv-stack">
            <label>Deliver to (requesting branch) *
              <select class="select" name="to_warehouse_id" required style="margin-top:4px;">
                @foreach ($warehouses as $w)
                  <option value="{{ $w->id }}" @selected((int) old('to_warehouse_id', $toId) === $w->id)>{{ $w->name }} ({{ $w->code }})</option>
                @endforeach
              </select>
              <span class="inv-hint">Stock arrives here when this branch confirms receipt.</span>
            </label>

            <label>Fulfil from (source branch) *
              <select class="select" name="from_warehouse_id" required data-inv-warehouse style="margin-top:4px;">
                @foreach ($warehouses as $w)
                  <option value="{{ $w->id }}" @selected((int) old('from_warehouse_id', $fromId) === $w->id)>{{ $w->name }} ({{ $w->code }})</option>
                @endforeach
              </select>
              <span class="inv-hint">The branch that reviews and sends the stock. “Available at source” follows this branch.</span>
            </label>

            <div>
              <span style="display:block;font-size:11.5px;font-weight:700;color:#5f6874;margin-bottom:5px;">Priority</span>
              <div class="inv-radio-row">
                @foreach ($priorities as $key => $label)
                  <label><input type="radio" name="priority" value="{{ $key }}" @checked(old('priority', 'normal') === $key)> {{ $label }}</label>
                @endforeach
              </div>
            </div>

            <label>Needed by
              <input class="input" type="date" name="needed_by" value="{{ old('needed_by') }}" style="margin-top:4px;">
            </label>

            <label>Note for the source branch
              <textarea class="textarea" name="note" rows="3" maxlength="1000" placeholder="Why you need it, when you can receive it…" style="margin-top:4px;">{{ old('note') }}</textarea>
            </label>

            <button class="btn btn-orange btn-block" type="submit">Submit Stock Request</button>
            <span class="inv-hint">Nothing moves yet — the source branch has to approve and dispatch first. You can cancel any time before dispatch.</span>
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
