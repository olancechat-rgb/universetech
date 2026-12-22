@extends('layouts.admin')
@section('title', 'Branch Stock Matrix — Universe Tech Admin')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/branches.css') }}">
@endpush

@php
    $money = fn ($v) => \App\Support\ProductCard::money((float) $v);
@endphp

@section('content')
  <div class="db-page-head">
    <div>
      <h1>Branch Stock Matrix</h1>
      <p>One ledger for every location — branches, showrooms, the central warehouse and vendor hubs. Quantity per location, low-stock highlights and stock value (qty × moving-average cost).</p>
    </div>
    <div class="br-head-actions">
      <a class="btn btn-ghost btn-sm" href="{{ route('admin.branches.dashboard', array_filter(['branch' => $branchId ?: null])) }}">Branch Dashboard</a>
      <a class="btn btn-ghost btn-sm" href="{{ route('admin.inventory.stock') }}">Warehouse Stock</a>
    </div>
  </div>

  <div class="br-facts">
    <div class="br-fact"><span class="k">SKUs tracked</span><span class="v">{{ number_format($stats['skus']) }}</span><span class="s">{{ $branchId ? 'in the selected location' : 'stock rows across all locations' }}</span></div>
    <div class="br-fact"><span class="k">Units on hand</span><span class="v">{{ number_format($stats['units']) }}</span><span class="s">pcs in scope</span></div>
    <div class="br-fact"><span class="k">Stock value</span><span class="v blue">{{ $money($stats['value']) }}</span><span class="s">qty × avg cost</span></div>
    <div class="br-fact"><span class="k">Low stock</span><span class="v {{ $stats['low'] > 0 ? 'orange' : 'green' }}">{{ $stats['low'] }}</span><span class="s">at or under threshold</span></div>
    <div class="br-fact"><span class="k">Out of stock</span><span class="v {{ $stats['out'] > 0 ? 'red' : 'green' }}">{{ $stats['out'] }}</span><span class="s">zero on hand</span></div>
  </div>

  <section class="db-panel">
    <form class="filter-row" method="get" action="{{ route('admin.branches.stock') }}" style="flex-wrap:wrap;">
      <input class="input" type="search" name="q" value="{{ $search }}" placeholder="Search product, model, barcode or ID…" style="max-width:280px;">
      <select class="select" name="branch" style="max-width:240px;" aria-label="Location">
        <option value="">All branches &amp; hubs (full matrix)</option>
        @foreach ($branches as $b)
          <option value="{{ $b->id }}" @selected($branchId === $b->id)>{{ $b->name }} ({{ $b->typeLabel() }})</option>
        @endforeach
      </select>
      <label class="br-check" style="font-weight:600;"><input type="checkbox" name="low" value="1" @checked($lowOnly)> Low stock only</label>
      <button class="btn btn-sm" type="submit">Apply</button>
      @if ($search !== '' || $branchId > 0 || $lowOnly)
        <a class="btn btn-ghost btn-sm" href="{{ route('admin.branches.stock') }}">Reset</a>
      @endif
    </form>

    <div class="br-matrix-wrap">
      <table class="br-matrix">
        <thead>
          <tr>
            <th style="text-align:left;">Product</th>
            <th class="branch-col" style="text-align:right;">Total<small>all shown locations</small></th>
            @foreach ($columns as $col)
              <th class="branch-col {{ $col->type === 'hub' ? 'is-hub' : '' }}">
                {{ $col->name }}
                <small>{{ $col->code }} · {{ $col->typeLabel() }}</small>
              </th>
            @endforeach
          </tr>
        </thead>
        <tbody>
          @forelse ($products as $p)
            @php $mx = $matrix[$p->id] ?? ['cells' => [], 'qty' => 0, 'value' => 0.0, 'low' => false]; @endphp
            <tr>
              <td class="prod-cell">
                <b>{{ \Illuminate\Support\Str::limit($p->name, 70) }}</b>
                <span class="br-sub">{{ $p->brand?->name ?? '—' }}{{ $p->model_number ? ' · '.$p->model_number : '' }} · #{{ $p->id }}</span>
              </td>
              <td class="cell" style="text-align:right;">
                <span class="qty" style="color:{{ $mx['qty'] > 0 ? '#17355c' : '#b6bec9' }};">{{ number_format($mx['qty']) }}</span>
                <span class="val">{{ $money($mx['value']) }}</span>
              </td>
              @foreach ($columns as $col)
                @php $c = $mx['cells'][$col->id] ?? ['qty' => 0, 'value' => 0.0, 'state' => 'out', 'threshold' => 3]; @endphp
                <td class="cell {{ $c['state'] }}" title="{{ $c['state'] === 'low' ? 'Low stock — at or under threshold ('.$c['threshold'].')' : ($c['state'] === 'out' ? 'Out of stock' : 'In stock') }}">
                  <span class="qty">{{ number_format($c['qty']) }}</span>
                  @if ($c['qty'] > 0)
                    <span class="val">{{ $money($c['value']) }}</span>
                  @endif
                </td>
              @endforeach
            </tr>
          @empty
            <tr>
              <td colspan="{{ 2 + $columns->count() }}" class="br-empty">
                {{ $search !== '' || $lowOnly ? 'No product matches this filter.' : 'No stock in warehouse_stock for this selection yet — receive a purchase order or add stock at a hub.' }}
              </td>
            </tr>
          @endforelse
        </tbody>
        @if ($products->count() > 0)
          <tfoot>
            <tr>
              <td>Total in scope</td>
              <td class="cell" style="text-align:right;"><span class="qty">{{ number_format($stats['units']) }}</span><small>{{ $money($stats['value']) }}</small></td>
              @foreach ($columns as $col)
                @php $s = $stock[$col->id] ?? ['units' => 0, 'value' => 0.0, 'skus' => 0, 'low' => 0, 'out' => 0]; @endphp
                <td class="cell">
                  <span class="qty" style="color:#17355c;">{{ number_format($s['units']) }}</span>
                  <small>{{ $money($s['value']) }}</small>
                </td>
              @endforeach
            </tr>
          </tfoot>
        @endif
      </table>
    </div>
    <div class="br-legend">
      <span><span class="sw ok"></span> In stock</span>
      <span><span class="sw low"></span> Low stock (qty ≤ threshold)</span>
      <span><span class="sw out"></span> Out of stock</span>
      <span>Value = quantity × moving-average cost (avg_cost; 0 until a purchase sets the cost).</span>
    </div>
    <div style="padding:0 14px 12px;">
      @include('partials.pagination', ['paginator' => $products])
    </div>
  </section>
@endsection
