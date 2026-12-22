@extends('layouts.admin')
@section('title', 'Branch Dashboard — Universe Tech Admin')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/branches.css') }}">
@endpush

@php
    $t = $month['totals'];
    $td = $today['totals'];
    $money = fn ($v) => \App\Support\ProductCard::money((float) $v);
@endphp

@section('content')
  <div class="db-page-head">
    <div>
      <h1>Branch Dashboard @if ($branch)<span class="br-muted" style="font-weight:600;font-size:15px;">— {{ $branch->name }}</span>@endif</h1>
      <p>
        @if ($branch)
          {{ $branch->typeLabel() }} · <span class="br-mono">{{ $branch->code }}</span>{{ $branch->city ? ' · '.$branch->city : '' }} — today &amp; this month at a glance.
        @else
          Network overview — sales, stock and profitability of every branch, showroom and vendor hub.
        @endif
      </p>
    </div>
    <div class="br-head-actions">
      <form method="get" action="{{ route('admin.branches.dashboard') }}" style="display:flex;gap:6px;align-items:center;">
        <select class="select" name="branch" style="max-width:230px;" onchange="this.form.submit()" aria-label="Branch">
          <option value="">All branches &amp; hubs (network)</option>
          @foreach ($warehouses as $w)
            <option value="{{ $w->id }}" @selected($branch && $branch->id === $w->id)>{{ $w->name }} ({{ $w->typeLabel() }})</option>
          @endforeach
        </select>
      </form>
      <a class="btn btn-ghost btn-sm" href="{{ route('admin.branches.stock', $branch ? ['branch' => $branch->id] : []) }}">Stock Matrix</a>
      <a class="btn btn-ghost btn-sm" href="{{ route('admin.branches.reports.pl', $branch ? ['branch' => $branch->id] : []) }}">Profit &amp; Loss</a>
    </div>
  </div>

  <div class="br-facts">
    <div class="br-fact"><span class="k">Sales today</span><span class="v">{{ $money($td['total_sales'] - $td['returns']) }}</span><span class="s">{{ $td['pos_orders'] + $td['online_orders'] }} orders · net of {{ $money($td['returns']) }} returns</span></div>
    <div class="br-fact"><span class="k">Sales this month</span><span class="v blue">{{ $money($t['total_sales']) }}</span><span class="s">POS {{ $money($t['pos_sales']) }} · Online {{ $money($t['online_sales']) }}</span></div>
    <div class="br-fact"><span class="k">Net sales (month)</span><span class="v">{{ $money($t['net_sales']) }}</span><span class="s">after {{ $money($t['returns']) }} sales return</span></div>
    <div class="br-fact"><span class="k">Branch profit (month)</span><span class="v {{ $t['profit'] >= 0 ? 'green' : 'red' }}">{{ $money($t['profit']) }}</span><span class="s">COGS {{ $money($t['cogs']) }} · expenses {{ $money($t['expenses']) }}</span></div>
    <div class="br-fact"><span class="k">Stock value</span><span class="v blue">{{ $money($stockTotals['value']) }}</span><span class="s">{{ number_format($stockTotals['units']) }} pcs · {{ $stockTotals['skus'] }} SKUs</span></div>
    <div class="br-fact"><span class="k">Low / out of stock</span><span class="v {{ ($stockTotals['low'] + $stockTotals['out']) > 0 ? 'orange' : 'green' }}">{{ $stockTotals['low'] }} low · {{ $stockTotals['out'] }} out</span><span class="s">needs replenishment</span></div>
    <div class="br-fact"><span class="k">Pending stock requests</span><span class="v">{{ $pendingRequests }}</span><span class="s">{{ $pendingRequests === 0 ? 'inter-branch requests — Phase 20' : 'awaiting approval' }}</span></div>
  </div>

  @if (! $branch)
    <section class="db-panel" style="margin-bottom:16px;">
      <div class="db-panel-head">
        <h2>Branch Performance — this month</h2>
        <span class="br-muted" style="font-size:12px;">{{ \Carbon\Carbon::parse($monthStart)->format('d M Y') }} – {{ \Carbon\Carbon::parse($todayDate)->format('d M Y') }}</span>
      </div>
      <div class="db-table-wrap">
        <table class="br-pl-table">
          <thead>
            <tr>
              <th>Branch / Hub</th>
              <th>POS sales</th>
              <th>Online sales</th>
              <th>Sales return</th>
              <th>Net sales</th>
              <th>COGS</th>
              <th>Expenses</th>
              <th>Profit</th>
              <th>Stock value</th>
            </tr>
          </thead>
          <tbody>
            @foreach ($month['warehouses'] as $w)
              @php $r = $month['rows'][$w->id] ?? null; $s = $stock[$w->id] ?? ['value' => 0]; @endphp
              @if ($r)
                <tr>
                  <td>
                    <a href="{{ route('admin.branches.dashboard', ['branch' => $w->id]) }}"><b>{{ $w->name }}</b></a>
                    <span class="br-tag {{ $w->type }}" style="margin-left:4px;">{{ $w->typeLabel() }}</span>
                    <span class="br-sub br-mono">{{ $w->code }}</span>
                  </td>
                  <td>{{ $money($r['pos_sales']) }}</td>
                  <td>{{ $money($r['online_sales']) }}</td>
                  <td class="{{ $r['returns'] > 0 ? 'neg' : '' }}">{{ $money($r['returns']) }}</td>
                  <td><b>{{ $money($r['net_sales']) }}</b></td>
                  <td>{{ $money($r['cogs']) }}</td>
                  <td>{{ $money($r['expenses']) }}</td>
                  <td class="profit {{ $r['profit'] >= 0 ? 'pos' : 'neg' }}"><b>{{ $money($r['profit']) }}</b></td>
                  <td>{{ $money($s['value']) }}</td>
                </tr>
              @endif
            @endforeach
          </tbody>
          <tfoot>
            <tr class="grand">
              <td>Network total</td>
              <td>{{ $money($t['pos_sales']) }}</td>
              <td>{{ $money($t['online_sales']) }}</td>
              <td class="{{ $t['returns'] > 0 ? 'neg' : '' }}">{{ $money($t['returns']) }}</td>
              <td>{{ $money($t['net_sales']) }}</td>
              <td>{{ $money($t['cogs']) }}</td>
              <td>{{ $money($t['expenses']) }}</td>
              <td class="profit {{ $t['profit'] >= 0 ? 'pos' : 'neg' }}">{{ $money($t['profit']) }}</td>
              <td>{{ $money($stockTotals['value']) }}</td>
            </tr>
          </tfoot>
        </table>
      </div>
    </section>
  @endif

  <div class="br-grid-2" style="margin-bottom:16px;">
    <section class="db-panel">
      <div class="db-panel-head">
        <h2>Top Products — this month</h2>
        <span class="br-muted" style="font-size:12px;">by quantity sold (POS + online)</span>
      </div>
      <div class="db-table-wrap">
        <table class="db-table">
          <thead><tr><th>Product</th><th class="br-num">Qty sold</th><th class="br-num">Sales value</th></tr></thead>
          <tbody>
            @forelse ($topProducts as $p)
              <tr>
                <td><b>{{ \Illuminate\Support\Str::limit($p->name, 70) }}</b><span class="br-sub">Product #{{ $p->product_id }}</span></td>
                <td class="br-num"><b>{{ number_format((int) $p->qty) }}</b></td>
                <td class="br-num">{{ $money($p->amount) }}</td>
              </tr>
            @empty
              <tr><td colspan="3" class="br-empty">No sales in this month yet.</td></tr>
            @endforelse
          </tbody>
        </table>
      </div>
    </section>

    <section class="db-panel">
      <div class="db-panel-head">
        <h2>Staff Performance — POS this month</h2>
        <span class="br-muted" style="font-size:12px;">counter sales by cashier</span>
      </div>
      <div class="db-table-wrap">
        <table class="db-table">
          <thead><tr><th>Staff</th><th class="br-num">Orders</th><th class="br-num">Sales</th></tr></thead>
          <tbody>
            @forelse ($staff as $s)
              <tr>
                <td><b>{{ $s->name }}</b></td>
                <td class="br-num">{{ $s->orders }}</td>
                <td class="br-num">{{ $money($s->sales) }}</td>
              </tr>
            @empty
              <tr><td colspan="3" class="br-empty">No POS sales in this month yet.</td></tr>
            @endforelse
          </tbody>
        </table>
      </div>
    </section>
  </div>

  <div class="br-grid-2">
    <section class="db-panel">
      <div class="db-panel-head">
        <h2>Low / Out of Stock</h2>
        <a class="btn btn-ghost btn-sm" href="{{ route('admin.branches.stock', array_filter(['branch' => $branch?->id, 'low' => 1])) }}">View in Stock Matrix</a>
      </div>
      <div class="db-table-wrap">
        <table class="db-table">
          <thead><tr><th>Product</th><th>Location</th><th class="br-num">Qty</th><th>Status</th></tr></thead>
          <tbody>
            @forelse ($lowStock as $row)
              <tr>
                <td><b>{{ \Illuminate\Support\Str::limit($row->product?->name ?? '—', 55) }}</b></td>
                <td>{{ $row->warehouse?->name ?? '—' }}<span class="br-sub br-mono">{{ $row->warehouse?->code }}</span></td>
                <td class="br-num"><b>{{ (int) $row->quantity }}</b> <span class="br-muted">/ {{ (int) $row->low_stock_threshold }}</span></td>
                <td><span class="pill {{ $row->statusClass() }}">{{ $row->statusLabel() }}</span></td>
              </tr>
            @empty
              <tr><td colspan="4" class="br-empty">Stock levels are healthy — nothing low or out.</td></tr>
            @endforelse
          </tbody>
        </table>
      </div>
    </section>

    <section class="db-panel">
      <div class="db-panel-head">
        <h2>Recent Stock Movements</h2>
        <a class="btn btn-ghost btn-sm" href="{{ route('admin.inventory.movements', array_filter(['warehouse' => $branch?->id])) }}">All Movements</a>
      </div>
      <div class="db-table-wrap">
        <table class="db-table">
          <thead><tr><th>When</th><th>Location</th><th>Product</th><th>Type</th><th class="br-num">Qty</th></tr></thead>
          <tbody>
            @forelse ($recentMovements as $m)
              <tr>
                <td style="white-space:nowrap;">{{ \App\Support\Clock::display($m->occurred_at ?? $m->created_at, 'd M, h:i A') }}</td>
                <td>{{ $m->warehouse?->name ?? '—' }}<span class="br-sub br-mono">{{ $m->warehouse?->code }}</span></td>
                <td>{{ \Illuminate\Support\Str::limit($m->product?->name ?? '—', 42) }}</td>
                <td><span class="pill {{ $m->typeClass() }}">{{ $m->typeLabel() }}</span></td>
                <td class="br-num {{ $m->quantity_change >= 0 ? 'br-plus' : 'br-minus' }}">{{ $m->quantity_change >= 0 ? '+' : '' }}{{ (int) $m->quantity_change }}</td>
              </tr>
            @empty
              <tr><td colspan="5" class="br-empty">No stock movements yet.</td></tr>
            @endforelse
          </tbody>
        </table>
      </div>
    </section>
  </div>
@endsection
