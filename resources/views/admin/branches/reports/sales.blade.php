@extends('layouts.admin')
@section('title', 'Branch Sales — Universe Tech Admin')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/branches.css') }}">
@endpush

@php
    $money = fn ($v) => \App\Support\ProductCard::money((float) $v);
    $t = $summary['totals'];
@endphp

@section('content')
  <div class="db-page-head">
    <div>
      <h1>Branch Sales</h1>
      <p>POS counter sales by branch + online orders attributed to the fulfilling hub. Returns are shown separately so net sales ties to the Branch P&amp;L.</p>
    </div>
    <div class="br-head-actions">
      <a class="btn btn-ghost btn-sm" href="{{ route('admin.branches.reports.pl', array_filter(['from' => $from, 'to' => $to, 'branch' => $branchId ?: null])) }}">Profit &amp; Loss</a>
      <a class="btn btn-ghost btn-sm" href="{{ route('admin.branches.expenses') }}">Branch Expenses</a>
      <a class="btn btn-ghost btn-sm" href="{{ route('admin.branches.dashboard', array_filter(['branch' => $branchId ?: null])) }}">Branch Dashboard</a>
    </div>
  </div>

  <section class="db-panel" style="margin-bottom:16px;">
    <form class="filter-row" method="get" action="{{ route('admin.branches.reports.sales') }}" style="flex-wrap:wrap;">
      <input class="input" type="date" name="from" value="{{ $from }}" style="max-width:160px;" title="From date">
      <input class="input" type="date" name="to" value="{{ $to }}" style="max-width:160px;" title="To date">
      <select class="select" name="branch" style="max-width:230px;" aria-label="Branch">
        <option value="">All branches &amp; hubs</option>
        @foreach ($warehouses as $w)
          <option value="{{ $w->id }}" @selected($branchId === $w->id)>{{ $w->name }} ({{ $w->typeLabel() }})</option>
        @endforeach
      </select>
      <select class="select" name="channel" style="max-width:150px;" aria-label="Channel">
        <option value="all" @selected($channel === 'all')>All channels</option>
        <option value="pos" @selected($channel === 'pos')>POS only</option>
        <option value="online" @selected($channel === 'online')>Online only</option>
      </select>
      <button class="btn btn-sm" type="submit">Apply</button>
    </form>
  </section>

  <div class="br-facts">
    <div class="br-fact"><span class="k">POS sales</span><span class="v">{{ $money($t['pos_sales']) }}</span><span class="s">{{ $t['pos_orders'] }} counter sales</span></div>
    <div class="br-fact"><span class="k">Online sales</span><span class="v">{{ $money($t['online_sales']) }}</span><span class="s">{{ $t['online_orders'] }} delivered orders (goods value)</span></div>
    <div class="br-fact"><span class="k">Sales return</span><span class="v red">{{ $money($t['returns']) }}</span><span class="s">{{ $t['returns_count'] }} POS returns</span></div>
    <div class="br-fact"><span class="k">Net sales</span><span class="v blue">{{ $money($t['net_sales']) }}</span><span class="s">sales − returns</span></div>
    <div class="br-fact"><span class="k">COGS</span><span class="v">{{ $money($t['cogs']) }}</span><span class="s">cost snapshot at the time of sale</span></div>
    <div class="br-fact"><span class="k">Gross profit</span><span class="v {{ $t['gross_profit'] >= 0 ? 'green' : 'red' }}">{{ $money($t['gross_profit']) }}</span><span class="s">net sales − COGS</span></div>
  </div>

  <section class="db-panel" style="margin-bottom:16px;">
    <div class="db-panel-head">
      <h2>Sales by Branch</h2>
      <span class="br-muted" style="font-size:12px;">{{ \Carbon\Carbon::parse($from)->format('d M Y') }} – {{ \Carbon\Carbon::parse($to)->format('d M Y') }}</span>
    </div>
    <div class="db-table-wrap">
      <table class="br-pl-table">
        <thead>
          <tr>
            <th>Branch / Hub</th>
            <th>POS sales</th>
            <th>Online sales</th>
            <th>Total sales</th>
            <th>Sales return</th>
            <th>Net sales</th>
            <th>COGS</th>
            <th>Gross profit</th>
          </tr>
        </thead>
        <tbody>
          @foreach ($summary['warehouses'] as $w)
            @php $r = $summary['rows'][$w->id] ?? null; @endphp
            @if ($r)
              <tr>
                <td>
                  <a href="{{ route('admin.branches.reports.sales', ['from' => $from, 'to' => $to, 'branch' => $w->id, 'channel' => $channel]) }}"><b>{{ $w->name }}</b></a>
                  <span class="br-tag {{ $w->type }}" style="margin-left:4px;">{{ $w->typeLabel() }}</span>
                  <span class="br-sub br-mono">{{ $w->code }}</span>
                </td>
                <td>{{ $money($r['pos_sales']) }}<span class="br-sub">{{ $r['pos_orders'] }} orders</span></td>
                <td>{{ $money($r['online_sales']) }}<span class="br-sub">{{ $r['online_orders'] }} orders</span></td>
                <td><b>{{ $money($r['total_sales']) }}</b></td>
                <td class="{{ $r['returns'] > 0 ? 'neg' : '' }}">{{ $money($r['returns']) }}</td>
                <td><b>{{ $money($r['net_sales']) }}</b></td>
                <td>{{ $money($r['cogs']) }}</td>
                <td class="profit {{ $r['gross_profit'] >= 0 ? 'pos' : 'neg' }}"><b>{{ $money($r['gross_profit']) }}</b></td>
              </tr>
            @endif
          @endforeach
        </tbody>
        <tfoot>
          <tr class="grand">
            <td>Total</td>
            <td>{{ $money($t['pos_sales']) }}</td>
            <td>{{ $money($t['online_sales']) }}</td>
            <td>{{ $money($t['total_sales']) }}</td>
            <td class="{{ $t['returns'] > 0 ? 'neg' : '' }}">{{ $money($t['returns']) }}</td>
            <td>{{ $money($t['net_sales']) }}</td>
            <td>{{ $money($t['cogs']) }}</td>
            <td class="profit {{ $t['gross_profit'] >= 0 ? 'pos' : 'neg' }}">{{ $money($t['gross_profit']) }}</td>
          </tr>
        </tfoot>
      </table>
    </div>
  </section>

  <section class="db-panel" style="margin-bottom:16px;">
    <div class="db-panel-head">
      <h2>Sales Orders in Range</h2>
      <span class="br-muted" style="font-size:12px;">{{ $orders->total() }} {{ \Illuminate\Support\Str::plural('order', $orders->total()) }} — POS sales (all) + delivered online orders</span>
    </div>
    <div class="db-table-wrap">
      <table class="db-table">
        <thead>
          <tr>
            <th>Date</th>
            <th>Order</th>
            <th>Channel</th>
            <th>Branch / Hub</th>
            <th>Customer</th>
            <th class="br-num">Items</th>
            <th class="br-num">Total</th>
            <th class="br-num">Cost</th>
            <th>Status</th>
          </tr>
        </thead>
        <tbody>
          @forelse ($orders as $o)
            <tr>
              <td style="white-space:nowrap;">{{ \App\Support\Clock::display($o->placed_at, 'd M Y, h:i A') }}</td>
              <td><b class="br-mono">{{ $o->order_no }}</b></td>
              <td><span class="pill {{ $o->isPos() ? 'info' : 'muted' }}">{{ $o->channelLabel() }}</span></td>
              <td>{{ $o->warehouse?->name ?? '—' }}<span class="br-sub br-mono">{{ $o->warehouse?->code }}</span></td>
              <td>{{ $o->customer_name }}@if ($o->creator)<span class="br-sub">Cashier: {{ $o->creator->name }}</span>@endif</td>
              <td class="br-num">{{ $o->items_count }}</td>
              <td class="br-num"><b>{{ $money($o->total) }}</b></td>
              <td class="br-num">{{ $money($o->cost_amount) }}</td>
              <td>
                @php $st = $o->statusRecord; @endphp
                <span class="pill {{ $st?->state_group === 'completed' ? ($o->status === 'returned' ? 'pending' : 'success') : ($st?->state_group === 'cancelled' ? 'danger' : 'muted') }}">{{ $st?->name ?? ucfirst($o->status) }}</span>
              </td>
            </tr>
          @empty
            <tr><td colspan="9" class="br-empty">No sales orders in this range{{ $branchId ? ' for this branch' : '' }}{{ $channel !== 'all' ? ' on this channel' : '' }}.</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
    @include('partials.pagination', ['paginator' => $orders])
  </section>

  @if ($returns->isNotEmpty())
    <section class="db-panel">
      <div class="db-panel-head"><h2>POS Returns in Range</h2></div>
      <div class="db-table-wrap">
        <table class="db-table">
          <thead><tr><th>When</th><th>Return</th><th>Order</th><th>Branch</th><th>Reason</th><th class="br-num">Refund</th></tr></thead>
          <tbody>
            @foreach ($returns as $r)
              <tr>
                <td style="white-space:nowrap;">{{ \App\Support\Clock::display($r->returned_at, 'd M Y, h:i A') }}</td>
                <td><b class="br-mono">{{ $r->return_no }}</b></td>
                <td class="br-mono">{{ $r->order?->order_no ?? '—' }}</td>
                <td>{{ $r->warehouse?->name ?? '—' }}</td>
                <td>{{ $r->reason ?: '—' }}</td>
                <td class="br-num br-minus"><b>{{ $money($r->amount) }}</b></td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>
    </section>
  @endif
@endsection
