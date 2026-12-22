@extends('layouts.admin')
@section('title', 'Stock Overview — Universe Tech Admin')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/inventory.css') }}">
@endpush

@section('content')
  <div class="db-page-head">
    <div>
      <h1>Stock Overview</h1>
      <p>Live stock levels across warehouses — {{ $warehouse ? $warehouse->name : 'all warehouses' }} · low-stock and out-of-stock rows are highlighted.</p>
    </div>
    <div class="inv-head-actions">
      <a class="btn btn-ghost btn-sm" href="{{ route('admin.inventory.movements') }}">Stock Ledger</a>
      <a class="btn btn-ghost btn-sm" href="{{ route('admin.inventory.transfers.create') }}">New Transfer</a>
      <a class="btn btn-orange btn-sm" href="{{ route('admin.inventory.adjustments.create', array_filter(['warehouse' => $warehouseId])) }}">+ Stock Adjustment</a>
    </div>
  </div>

  <div class="stat-grid" style="margin-bottom:16px;">
    <div class="stat-card"><span class="stat-ico blue">📦</span><span><span class="stat-value">{{ number_format($stats['skus']) }}</span><br><span class="stat-label">Total SKUs</span></span></div>
    <div class="stat-card"><span class="stat-ico green">🧮</span><span><span class="stat-value">{{ number_format($stats['units']) }}</span><br><span class="stat-label">Units on hand</span></span></div>
    <div class="stat-card"><span class="stat-ico orange">{{ \App\Support\Money::symbol() }}</span><span><span class="stat-value">{{ number_format($stats['value'], 0) }}</span><br><span class="stat-label">Stock value (avg cost)</span></span></div>
    <div class="stat-card"><span class="stat-ico red">⚠️</span><span><span class="stat-value">{{ number_format($stats['low']) }}</span><br><span class="stat-label">Low stock</span></span></div>
    <div class="stat-card"><span class="stat-ico red">🚫</span><span><span class="stat-value">{{ number_format($stats['out']) }}</span><br><span class="stat-label">Out of stock</span></span></div>
  </div>

  <section class="db-panel">
    <div class="db-panel-head">
      <h2>{{ $warehouse ? $warehouse->name.' — stock' : 'All warehouses' }}</h2>
      @if ($warehouse)
        <span class="pill muted"><span class="inv-mono">{{ $warehouse->code }}</span></span>
      @endif
    </div>

    <form class="filter-row" method="get" action="{{ route('admin.inventory.stock') }}" style="flex-wrap:wrap;">
      <select class="select" name="warehouse" style="max-width:230px;">
        <option value="all" @selected($warehouseId === null)>All warehouses</option>
        @foreach ($warehouses as $w)
          <option value="{{ $w->id }}" @selected($warehouseId === $w->id)>{{ $w->name }} ({{ $w->code }})</option>
        @endforeach
      </select>
      <select class="select" name="category" style="max-width:180px;">
        <option value="">All categories</option>
        @foreach ($categories as $cat)
          <option value="{{ $cat->id }}" @selected($categoryId === $cat->id)>{{ $cat->name }}</option>
        @endforeach
      </select>
      <select class="select" name="brand" style="max-width:170px;">
        <option value="">All brands</option>
        @foreach ($brands as $brand)
          <option value="{{ $brand->id }}" @selected($brandId === $brand->id)>{{ $brand->name }}</option>
        @endforeach
      </select>
      <input class="input" type="search" name="q" value="{{ $search }}" placeholder="Name, model, barcode or SKU (UT-00036)…" style="max-width:270px;">
      <label class="inv-check"><input type="checkbox" name="low" value="1" @checked($lowOnly)> Low only</label>
      <label class="inv-check"><input type="checkbox" name="out" value="1" @checked($outOnly)> Out only</label>
      <button class="btn btn-sm" type="submit">Apply</button>
      @if ($search !== '' || $categoryId || $brandId || $lowOnly || $outOnly)
        <a class="btn btn-ghost btn-sm" href="{{ route('admin.inventory.stock', $warehouseId ? ['warehouse' => $warehouseId] : ['warehouse' => 'all']) }}">Reset</a>
      @endif
    </form>

    <div class="db-table-wrap">
      <table class="db-table">
        <thead>
          <tr>
            <th>Product</th>
            <th>Warehouse</th>
            <th class="num">Qty</th>
            <th class="num">Threshold</th>
            <th class="num">Avg cost</th>
            <th class="num">Value</th>
            <th>Status</th>
            <th></th>
          </tr>
        </thead>
        <tbody>
          @forelse ($rows as $row)
            @php
              $product = $row->product;
              $statusKey = $row->statusKey();
              $rowClass = $statusKey === 'out' ? 'inv-row-out' : ($statusKey === 'low' ? 'inv-row-low' : '');
            @endphp
            <tr class="{{ $rowClass }}">
              <td>
                <div class="inv-prod">
                  @if ($product->imageUrl('thumb'))
                    <img class="inv-thumb" src="{{ $product->imageUrl('thumb') }}" alt="" loading="lazy">
                  @else
                    <img class="inv-thumb" data-ph="{{ $product->name }}" data-tone="{{ \App\Support\ProductCard::tone($product) }}" data-mode="{{ \App\Support\ProductCard::mode($product) }}" data-w="44" data-h="44" alt="">
                  @endif
                  <div>
                    <div class="inv-prod-name">{{ $product->name }}</div>
                    <div class="inv-prod-meta"><span class="inv-mono">{{ $product->sku() }}</span>@if ($product->model_number) · {{ $product->model_number }}@endif @if ($row->bin_code) · Bin {{ $row->bin_code }}@endif</div>
                  </div>
                </div>
              </td>
              <td>{{ $row->warehouse?->name }}<br><span class="inv-prod-meta inv-mono">{{ $row->warehouse?->code }}</span></td>
              <td class="num"><span class="inv-qty {{ $statusKey }}">{{ number_format($row->quantity) }}</span></td>
              <td class="num">{{ $row->low_stock_threshold }}</td>
              <td class="num">{{ $row->avg_cost !== null ? \App\Support\ProductCard::money($row->avg_cost) : '—' }}</td>
              <td class="num"><b>{{ \App\Support\ProductCard::money($row->stockValue()) }}</b></td>
              <td><span class="pill {{ $row->statusClass() }}">{{ $row->statusLabel() }}</span></td>
              <td>
                <div class="inv-actions">
                  <a class="btn btn-ghost btn-sm" href="{{ route('admin.inventory.adjustments.create', ['warehouse' => $row->warehouse_id, 'product' => $row->product_id]) }}">Adjust</a>
                  <a class="btn btn-ghost btn-sm" href="{{ route('admin.inventory.transfers.create', ['from' => $row->warehouse_id, 'product' => $row->product_id]) }}">Transfer</a>
                </div>
              </td>
            </tr>
          @empty
            <tr>
              <td colspan="8" style="text-align:center;padding:30px;color:#69707c;">
                @if ($search !== '' || $categoryId || $brandId || $lowOnly || $outOnly)
                  No stock rows match the current filters.
                @else
                  No stock recorded for this warehouse yet. Use <a href="{{ route('admin.inventory.adjustments.create') }}">Stock Adjustment → Opening stock</a> or receive a <a href="{{ route('admin.inventory.purchase-orders.create') }}">Purchase Order</a> to add stock.
                @endif
              </td>
            </tr>
          @endforelse
        </tbody>
      </table>
    </div>
    @include('partials.pagination', ['paginator' => $rows])
  </section>
@endsection
