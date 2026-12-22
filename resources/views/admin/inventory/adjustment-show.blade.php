@extends('layouts.admin')
@section('title', $adjustment->adjustment_no.' — Stock Adjustment — Universe Tech Admin')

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
      <h1><span class="inv-mono">{{ $adjustment->adjustment_no }}</span> <span class="pill {{ $adjustment->typeClass() }}" style="vertical-align:middle;">{{ $adjustment->typeLabel() }}</span></h1>
      <p>{{ $adjustment->warehouse?->name }} ({{ $adjustment->warehouse?->code }}) · posted {{ \App\Support\Clock::display($adjustment->adjusted_at, 'd M Y, h:i A') }}</p>
    </div>
    <div class="inv-head-actions">
      <a class="btn btn-ghost btn-sm" href="{{ route('admin.inventory.stock', ['warehouse' => $adjustment->warehouse_id]) }}">View Stock</a>
      <a class="btn btn-ghost btn-sm" href="{{ route('admin.inventory.movements', ['warehouse' => $adjustment->warehouse_id]) }}">Stock Ledger</a>
    </div>
  </div>

  @php
    $net = (int) $adjustment->items->sum('quantity_change');
    $movesByProduct = $movements->keyBy('product_id');
  @endphp

  <div class="inv-facts" style="margin-bottom:16px;">
    <div class="inv-fact"><span class="k">Warehouse</span><span class="v small">{{ $adjustment->warehouse?->name }}</span></div>
    <div class="inv-fact"><span class="k">Lines</span><span class="v">{{ $adjustment->items->count() }}</span></div>
    <div class="inv-fact"><span class="k">Net qty change</span><span class="v"><span class="inv-change {{ $net >= 0 ? 'plus' : 'minus' }}">{{ $net >= 0 ? '+' : '−' }}{{ number_format(abs($net)) }}</span></span></div>
    <div class="inv-fact"><span class="k">Posted by</span><span class="v small">{{ $adjustment->creator?->name ?? 'System' }}</span></div>
  </div>

  <div class="side-stack">
    <section class="db-panel">
      <div class="db-panel-head">
        <h2>Reason</h2>
        <span class="pill {{ $adjustment->typeClass() }}">{{ $adjustment->typeShort() }}</span>
      </div>
      <div class="db-panel-body inv-stack">
        <div class="inv-note-box"><b>{{ $adjustment->reason }}</b>@if ($adjustment->note)<br>{{ $adjustment->note }}@endif</div>
      </div>
    </section>

    <section class="db-panel">
      <div class="db-panel-head">
        <h2>Lines &amp; stock effect</h2>
        <span class="pill muted">{{ $adjustment->items->count() }} {{ \Illuminate\Support\Str::plural('line', $adjustment->items->count()) }}</span>
      </div>
      <div class="db-table-wrap">
        <table class="db-table">
          <thead>
            <tr>
              <th>Product</th>
              <th class="num">Qty change</th>
              <th class="num">Unit cost</th>
              <th class="num">Stock before</th>
              <th class="num">Stock after</th>
              <th>Movement</th>
            </tr>
          </thead>
          <tbody>
            @foreach ($adjustment->items as $item)
              @php
                $product = $item->product;
                $move = $movesByProduct->get($item->product_id);
                $change = (int) $item->quantity_change;
              @endphp
              <tr>
                <td>
                  @if ($product)
                    <div class="inv-prod-name">{{ $product->name }}</div>
                    <div class="inv-prod-meta"><span class="inv-mono">{{ $product->sku() }}</span>@if ($product->model_number) · {{ $product->model_number }}@endif</div>
                  @else
                    <span class="inv-prod-meta">Product #{{ $item->product_id }} (removed)</span>
                  @endif
                </td>
                <td class="num"><span class="inv-change {{ $change >= 0 ? 'plus' : 'minus' }}">{{ $change >= 0 ? '+' : '−' }}{{ number_format(abs($change)) }}</span></td>
                <td class="num">{{ $item->unit_cost !== null ? \App\Support\ProductCard::money($item->unit_cost) : '—' }}</td>
                <td class="num">{{ $move ? number_format($move->quantity_after - $move->quantity_change) : '—' }}</td>
                <td class="num"><b>{{ $move ? number_format($move->quantity_after) : '—' }}</b></td>
                <td>@if ($move)<span class="pill {{ $move->typeClass() }}">{{ $move->typeLabel() }}</span>@else — @endif</td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>
    </section>
  </div>
@endsection
