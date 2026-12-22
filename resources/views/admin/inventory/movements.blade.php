@extends('layouts.admin')
@section('title', 'Stock Movements — Universe Tech Admin')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/inventory.css') }}">
@endpush

@section('content')
  <div class="db-page-head">
    <div>
      <h1>Stock Movements</h1>
      <p>The stock ledger — every quantity change in every warehouse, with who did it and which document it came from.</p>
    </div>
    <div class="inv-head-actions">
      <a class="btn btn-ghost btn-sm" href="{{ route('admin.inventory.stock') }}">Stock Overview</a>
      <a class="btn btn-orange btn-sm" href="{{ route('admin.inventory.adjustments.create') }}">+ Stock Adjustment</a>
    </div>
  </div>

  <section class="db-panel">
    <div class="db-panel-head">
      <h2>Ledger</h2>
      <span class="pill muted">{{ number_format((int) $summary->entries) }} {{ \Illuminate\Support\Str::plural('entry', (int) $summary->entries) }}</span>
    </div>

    <form class="filter-row" method="get" action="{{ route('admin.inventory.movements') }}" style="flex-wrap:wrap;">
      <select class="select" name="warehouse" style="max-width:220px;">
        <option value="">All warehouses</option>
        @foreach ($warehouses as $w)
          <option value="{{ $w->id }}" @selected($warehouseId === $w->id)>{{ $w->name }} ({{ $w->code }})</option>
        @endforeach
      </select>
      <select class="select" name="type" style="max-width:190px;">
        <option value="">All types</option>
        @foreach ($types as $key => $label)
          <option value="{{ $key }}" @selected($type === $key)>{{ $label }}</option>
        @endforeach
      </select>
      <input class="input" type="search" name="q" value="{{ $search }}" placeholder="Product, model, SKU or note…" style="max-width:250px;">
      <label class="inv-check" style="gap:5px;">From <input class="input" type="date" name="from" value="{{ $from }}" style="width:150px;"></label>
      <label class="inv-check" style="gap:5px;">To <input class="input" type="date" name="to" value="{{ $to }}" style="width:150px;"></label>
      <button class="btn btn-sm" type="submit">Filter</button>
      @if ($warehouseId || $type !== '' || $search !== '' || $from !== '' || $to !== '')
        <a class="btn btn-ghost btn-sm" href="{{ route('admin.inventory.movements') }}">Reset</a>
      @endif
    </form>

    <div class="db-panel-body inv-chips" style="padding-top:4px;">
      <span class="inv-chip in">Stock in <b>+{{ number_format((int) $summary->qty_in) }}</b></span>
      <span class="inv-chip out">Stock out <b>−{{ number_format((int) $summary->qty_out) }}</b></span>
      <span class="inv-chip">Net <b>{{ ((int) $summary->qty_in - (int) $summary->qty_out) >= 0 ? '+' : '−' }}{{ number_format(abs((int) $summary->qty_in - (int) $summary->qty_out)) }}</b></span>
    </div>

    <div class="db-table-wrap">
      <table class="db-table">
        <thead>
          <tr>
            <th>When</th>
            <th>Warehouse</th>
            <th>Product</th>
            <th>Type</th>
            <th class="num">Change</th>
            <th class="num">After</th>
            <th class="num">Unit cost</th>
            <th>Reference</th>
            <th>Note</th>
            <th>By</th>
          </tr>
        </thead>
        <tbody>
          @forelse ($movements as $m)
            @php
              $refLabel = null;
              $refUrl = null;
              if ($m->reference_id && $m->reference_type === 'purchase_order') {
                  $refLabel = 'Purchase order #'.$m->reference_id;
                  $refUrl = route('admin.inventory.purchase-orders.show', $m->reference_id);
              } elseif ($m->reference_id && $m->reference_type === 'stock_transfer') {
                  $refLabel = 'Transfer #'.$m->reference_id;
                  $refUrl = route('admin.inventory.transfers.show', $m->reference_id);
              } elseif ($m->reference_id && $m->reference_type === 'stock_adjustment') {
                  $refLabel = 'Adjustment #'.$m->reference_id;
                  $refUrl = route('admin.inventory.adjustments.show', $m->reference_id);
              }
            @endphp
            <tr>
              <td style="white-space:nowrap;">{{ \App\Support\Clock::display($m->occurred_at ?? $m->created_at, 'd M Y') }}<br><span class="inv-prod-meta">{{ \App\Support\Clock::display($m->occurred_at ?? $m->created_at, 'h:i A') }}</span></td>
              <td>{{ $m->warehouse?->name ?? '—' }}<br><span class="inv-prod-meta inv-mono">{{ $m->warehouse?->code }}</span></td>
              <td>
                @if ($m->product)
                  <div class="inv-prod-name">{{ \Illuminate\Support\Str::limit($m->product->name, 40) }}</div>
                  <div class="inv-prod-meta"><span class="inv-mono">{{ $m->product->sku() }}</span></div>
                @else
                  <span class="inv-prod-meta">Product #{{ $m->product_id }} (removed)</span>
                @endif
              </td>
              <td><span class="pill {{ $m->typeClass() }}">{{ $m->typeLabel() }}</span></td>
              <td class="num"><span class="inv-change {{ $m->quantity_change >= 0 ? 'plus' : 'minus' }}">{{ $m->quantity_change >= 0 ? '+' : '−' }}{{ number_format(abs($m->quantity_change)) }}</span></td>
              <td class="num"><b>{{ number_format($m->quantity_after) }}</b></td>
              <td class="num">{{ $m->unit_cost !== null ? \App\Support\ProductCard::money($m->unit_cost) : '—' }}</td>
              <td>
                @if ($refUrl)
                  <a href="{{ $refUrl }}">{{ $refLabel }}</a>
                @elseif ($refLabel)
                  {{ $refLabel }}
                @else
                  —
                @endif
                @if ($m->reference_type && ! $refUrl && $m->reference_id)<br><span class="inv-prod-meta">{{ $m->reference_type }} #{{ $m->reference_id }}</span>@endif
              </td>
              <td style="max-width:240px;">{{ $m->note ? \Illuminate\Support\Str::limit($m->note, 70) : '—' }}</td>
              <td>{{ $m->user?->name ?? 'System' }}</td>
            </tr>
          @empty
            <tr><td colspan="10" style="text-align:center;padding:30px;color:#69707c;">No stock movements match these filters.</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
    @include('partials.pagination', ['paginator' => $movements])
  </section>
@endsection
