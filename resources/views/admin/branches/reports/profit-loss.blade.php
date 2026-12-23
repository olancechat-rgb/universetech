@extends('layouts.admin')
@section('title', 'Branch Profit & Loss — Universe Tech Admin')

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
      <h1>Branch Profit &amp; Loss</h1>
      <p>Branch P&amp;L = <b>Sales − Sales Return − COGS − Branch Expenses − Staff Commission = Branch Profit</b>. COGS is the cost snapshot taken when the sale happened (moving-average cost); staff commission is the net staff-sales commission ledger of the branch for the period (earned POS rows minus return clawbacks).</p>
    </div>
    <div class="br-head-actions">
      <button class="btn btn-ghost btn-sm" type="button" onclick="window.print()">Print</button>
      <a class="btn btn-ghost btn-sm" href="{{ route('admin.branches.reports.sales', array_filter(['from' => $from, 'to' => $to, 'branch' => $branchId ?: null])) }}">Branch Sales</a>
      <a class="btn btn-ghost btn-sm" href="{{ route('admin.branches.expenses', array_filter(['branch' => $branchId ?: null])) }}">Branch Expenses</a>
      <a class="btn btn-ghost btn-sm" href="{{ route('admin.branches.dashboard', array_filter(['branch' => $branchId ?: null])) }}">Dashboard</a>
    </div>
  </div>

  <section class="db-panel" style="margin-bottom:16px;">
    <form class="filter-row" method="get" action="{{ route('admin.branches.reports.pl') }}" style="flex-wrap:wrap;">
      <input class="input" type="date" name="from" value="{{ $from }}" style="max-width:160px;" title="From date">
      <input class="input" type="date" name="to" value="{{ $to }}" style="max-width:160px;" title="To date">
      <select class="select" name="branch" style="max-width:230px;" aria-label="Branch">
        <option value="">All branches &amp; hubs</option>
        @foreach ($warehouses as $w)
          <option value="{{ $w->id }}" @selected($branchId === $w->id)>{{ $w->name }} ({{ $w->typeLabel() }})</option>
        @endforeach
      </select>
      <button class="btn btn-sm" type="submit">Apply</button>
      @if ($branch)
        <span class="br-muted" style="font-size:12px;">{{ $branch->typeLabel() }} · <span class="br-mono">{{ $branch->code }}</span> · {{ \Carbon\Carbon::parse($from)->format('d M Y') }} – {{ \Carbon\Carbon::parse($to)->format('d M Y') }}</span>
      @endif
    </form>
  </section>

  <div class="br-facts">
    <div class="br-fact"><span class="k">Total sales</span><span class="v blue">{{ $money($t['total_sales']) }}</span><span class="s">POS {{ $money($t['pos_sales']) }} + Online {{ $money($t['online_sales']) }}</span></div>
    <div class="br-fact"><span class="k">Net sales</span><span class="v">{{ $money($t['net_sales']) }}</span><span class="s">after {{ $money($t['returns']) }} sales return</span></div>
    <div class="br-fact"><span class="k">Gross profit</span><span class="v {{ $t['gross_profit'] >= 0 ? 'green' : 'red' }}">{{ $money($t['gross_profit']) }}</span><span class="s">net sales − COGS {{ $money($t['cogs']) }}</span></div>
    <div class="br-fact"><span class="k">Branch expenses</span><span class="v red">{{ $money($t['expenses']) }}</span><span class="s">{{ $expenses['vouchers'] }} branch-tagged vouchers</span></div>
    <div class="br-fact"><span class="k">Staff commission</span><span class="v">{{ $money($t['commission']) }}</span><span class="s">net commission ledger of the period</span></div>
    <div class="br-fact"><span class="k">Branch profit</span><span class="v {{ $t['profit'] >= 0 ? 'green' : 'red' }}">{{ $money($t['profit']) }}</span><span class="s">margin {{ number_format($t['margin'], 1) }}% of net sales</span></div>
  </div>

  <section class="db-panel" style="margin-bottom:16px;">
    <div class="db-panel-head">
      <h2>Profit &amp; Loss by Branch</h2>
      <span class="br-muted" style="font-size:12px;">{{ \Carbon\Carbon::parse($from)->format('d M Y') }} – {{ \Carbon\Carbon::parse($to)->format('d M Y') }}</span>
    </div>
    <div class="db-table-wrap">
      <table class="br-pl-table">
        <thead>
          <tr>
            <th>Branch / Hub</th>
            <th>Sales (POS)</th>
            <th>Sales (Online)</th>
            <th>Total sales</th>
            <th>Sales return</th>
            <th>Net sales</th>
            <th>COGS</th>
            <th>Gross profit</th>
            <th>Branch expenses</th>
            <th>Staff commission</th>
            <th>Branch profit</th>
            <th>Margin</th>
          </tr>
        </thead>
        <tbody>
          @foreach ($summary['warehouses'] as $w)
            @php $r = $summary['rows'][$w->id] ?? null; @endphp
            @if ($r)
              <tr>
                <td>
                  <a href="{{ route('admin.branches.reports.pl', ['from' => $from, 'to' => $to, 'branch' => $w->id]) }}"><b>{{ $w->name }}</b></a>
                  <span class="br-tag {{ $w->type }}" style="margin-left:4px;">{{ $w->typeLabel() }}</span>
                  <span class="br-sub br-mono">{{ $w->code }}</span>
                </td>
                <td>{{ $money($r['pos_sales']) }}</td>
                <td>{{ $money($r['online_sales']) }}</td>
                <td>{{ $money($r['total_sales']) }}</td>
                <td class="{{ $r['returns'] > 0 ? 'neg' : '' }}">{{ $r['returns'] > 0 ? '−'.$money($r['returns']) : $money(0) }}</td>
                <td><b>{{ $money($r['net_sales']) }}</b></td>
                <td>{{ $money($r['cogs']) }}</td>
                <td class="{{ $r['gross_profit'] >= 0 ? 'profit pos' : 'profit neg' }}">{{ $money($r['gross_profit']) }}</td>
                <td class="{{ $r['expenses'] > 0 ? 'neg' : '' }}">{{ $money($r['expenses']) }}</td>
                <td>{{ $money($r['commission']) }}</td>
                <td class="profit {{ $r['profit'] >= 0 ? 'pos' : 'neg' }}"><b>{{ $money($r['profit']) }}</b></td>
                <td>{{ number_format($r['margin'], 1) }}%</td>
              </tr>
            @endif
          @endforeach
        </tbody>
        <tfoot>
          <tr class="grand">
            <td>Total{{ $branch ? ' — '.$branch->name : '' }}</td>
            <td>{{ $money($t['pos_sales']) }}</td>
            <td>{{ $money($t['online_sales']) }}</td>
            <td>{{ $money($t['total_sales']) }}</td>
            <td class="{{ $t['returns'] > 0 ? 'neg' : '' }}">{{ $t['returns'] > 0 ? '−'.$money($t['returns']) : $money(0) }}</td>
            <td>{{ $money($t['net_sales']) }}</td>
            <td>{{ $money($t['cogs']) }}</td>
            <td class="{{ $t['gross_profit'] >= 0 ? 'profit pos' : 'profit neg' }}">{{ $money($t['gross_profit']) }}</td>
            <td class="{{ $t['expenses'] > 0 ? 'neg' : '' }}">{{ $money($t['expenses']) }}</td>
            <td>{{ $money($t['commission']) }}</td>
            <td class="profit {{ $t['profit'] >= 0 ? 'pos' : 'neg' }}">{{ $money($t['profit']) }}</td>
            <td>{{ number_format($t['margin'], 1) }}%</td>
          </tr>
        </tfoot>
      </table>
    </div>
    <p class="br-hint" style="padding:0 14px 12px;margin:0;">
      Sales: POS counter sales (order total) + online delivered orders (goods value = subtotal − discount; delivery fee is delivery income and stays out of branch sales).
      Sales return: POS returns in the period. COGS: order-items cost snapshot (qty × moving-average cost at sale) minus returned lines.
      Branch expenses: expense-account lines of vouchers tagged to the branch (void reversals cancel out; the COGS account is left out — COGS is the cost snapshot above).
    </p>
  </section>

  <div class="br-grid-2">
    <section class="db-panel">
      <div class="db-panel-head">
        <h2>Expenses by Account</h2>
        <span class="br-muted" style="font-size:12px;">branch-tagged vouchers · {{ \Carbon\Carbon::parse($from)->format('d M') }} – {{ \Carbon\Carbon::parse($to)->format('d M Y') }}</span>
      </div>
      <div class="db-table-wrap">
        <table class="db-table">
          <thead><tr><th>Expense account</th><th class="br-num">Vouchers</th><th class="br-num">Amount</th></tr></thead>
          <tbody>
            @forelse ($expenses['rows'] as $row)
              <tr>
                <td><b>{{ $row->name }}</b><span class="br-sub br-mono">{{ $row->code }}</span></td>
                <td class="br-num">{{ $row->vouchers }}</td>
                <td class="br-num"><b>{{ $money($row->amount) }}</b></td>
              </tr>
            @empty
              <tr><td colspan="3" class="br-empty">No branch expenses recorded in this period.</td></tr>
            @endforelse
          </tbody>
          @if ($expenses['rows']->isNotEmpty())
            <tfoot>
              <tr class="total-row">
                <td>Total branch expenses</td>
                <td></td>
                <td class="br-num">{{ $money($expenses['total']) }}</td>
              </tr>
            </tfoot>
          @endif
        </table>
      </div>
    </section>

    <section class="db-panel">
      <div class="db-panel-head">
        <h2>Daily Breakdown @if ($branch) — {{ $branch->name }} @endif</h2>
      </div>
      @if (! $branch)
        <div class="db-empty" style="padding:22px 16px;color:#6b7480;font-size:13px;">
          Pick a branch or hub in the filter above to see its day-by-day P&amp;L (sales, returns, COGS, expenses, profit).
        </div>
      @elseif ($daily === [])
        <div class="db-empty" style="padding:22px 16px;color:#6b7480;font-size:13px;">
          Daily breakdown supports ranges up to 92 days — narrow the date range to see it.
        </div>
      @else
        <div class="db-table-wrap" style="max-height:420px;overflow-y:auto;">
          <table class="db-table">
            <thead><tr><th>Date</th><th class="br-num">POS</th><th class="br-num">Online</th><th class="br-num">Returns</th><th class="br-num">COGS</th><th class="br-num">Expenses</th><th class="br-num">Profit</th></tr></thead>
            <tbody>
              @foreach ($daily as $d)
                @php $active = $d['pos_sales'] != 0 || $d['online_sales'] != 0 || $d['returns'] != 0 || $d['expenses'] != 0; @endphp
                <tr class="{{ $active ? '' : 'br-dim' }}">
                  <td style="white-space:nowrap;">{{ \Carbon\Carbon::parse($d['date'])->format('d M Y') }}</td>
                  <td class="br-num">{{ $money($d['pos_sales']) }}</td>
                  <td class="br-num">{{ $money($d['online_sales']) }}</td>
                  <td class="br-num {{ $d['returns'] > 0 ? 'br-minus' : '' }}">{{ $d['returns'] > 0 ? '−'.$money($d['returns']) : '—' }}</td>
                  <td class="br-num">{{ $money($d['cogs']) }}</td>
                  <td class="br-num">{{ $money($d['expenses']) }}</td>
                  <td class="br-num {{ $d['profit'] < 0 ? 'br-minus' : 'br-plus' }}"><b>{{ $money($d['profit']) }}</b></td>
                </tr>
              @endforeach
            </tbody>
          </table>
        </div>
      @endif
    </section>
  </div>
@endsection
