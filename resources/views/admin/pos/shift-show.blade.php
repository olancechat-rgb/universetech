@extends('layouts.admin')
@section('title', 'Shift '.$shift->shift_no.' — Universe Tech Admin')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/pos.css') }}">
@endpush

@section('content')
  @php
    $isOpen = $shift->isOpen();
    $expected = $isOpen ? $shift->runningExpected() : (float) $shift->expected_cash;
    $diff = $shift->difference !== null ? (float) $shift->difference : null;
  @endphp

  <div class="db-page-head">
    <div>
      <a class="back-link" href="{{ route('admin.pos.shifts') }}">&larr; All POS Shifts</a>
      <h1 class="pos-title-row">Shift {{ $shift->shift_no }}
        <span class="pill {{ $shift->statusClass() }}">{{ $shift->statusLabel() }}</span>
      </h1>
      <p>
        Cashier <b>{{ $shift->user?->name ?? '—' }}</b>
        · warehouse <b>{{ $shift->warehouse?->name ?? '—' }}</b> ({{ $shift->warehouse?->code }})
        · opened {{ \App\Support\Clock::display($shift->opened_at, 'd M Y, h:i A') }}
        @if ($shift->closed_at) · closed {{ \App\Support\Clock::display($shift->closed_at, 'd M Y, h:i A') }}@endif
      </p>
    </div>
    <div class="pos-head-actions">
      <a class="btn btn-ghost btn-sm" href="{{ route('admin.pos.sales', ['shift' => $shift->id]) }}">Sales of this shift</a>
      @if ($isOpen)
        <a class="btn btn-orange btn-sm" href="{{ route('admin.pos.terminal') }}">POS Terminal — close from here</a>
      @endif
    </div>
  </div>

  @if ($isOpen)
    <div class="pos-note-banner">This shift is still <b>open</b>. The expected drawer figure below ({{ \App\Support\Money::format($expected) }}) is live — the cashier closes the shift from the POS terminal topbar (“Close Shift”).</div>
  @endif

  <div class="inv-facts" style="margin-bottom:16px;">
    <div class="inv-fact"><span class="k">Opening cash</span><span class="v">{{ \App\Support\Money::format($shift->opening_cash) }}</span></div>
    <div class="inv-fact"><span class="k">Cash sales</span><span class="v">+ {{ \App\Support\Money::format($shift->cash_sales) }}</span></div>
    <div class="inv-fact"><span class="k">Other tenders</span><span class="v">{{ \App\Support\Money::format($shift->other_sales) }}</span></div>
    <div class="inv-fact"><span class="k">Refunds paid out</span><span class="v">− {{ \App\Support\Money::format($shift->refunds_total) }}</span></div>
    <div class="inv-fact"><span class="k">Expected in drawer</span><span class="v">{{ \App\Support\Money::format($expected) }}</span></div>
    <div class="inv-fact"><span class="k">Counted cash</span><span class="v">{{ $shift->counted_cash !== null ? \App\Support\Money::format($shift->counted_cash) : '—' }}</span></div>
    <div class="inv-fact">
      <span class="k">Difference</span>
      <span class="v">
        @if ($diff !== null)
          <span class="pos-diff {{ abs($diff) < 0.005 ? 'ok' : ($diff > 0 ? 'over' : 'short') }}">{{ $diff > 0 ? '+' : ($diff < 0 ? '−' : '') }}{{ \App\Support\Money::format(abs($diff)) }}</span>
          <span class="pos-sub" style="display:block;">{{ abs($diff) < 0.005 ? 'perfectly balanced' : ($diff > 0 ? 'over' : 'short') }}</span>
        @else
          —
        @endif
      </span>
    </div>
    <div class="inv-fact"><span class="k">Total collected</span><span class="v">{{ \App\Support\Money::format($shift->totalCollected()) }}</span></div>
  </div>

  @if ($shift->note)
    <div class="pos-note-banner" style="background:#fff;border-color:#e4e8ee;">Note: {{ $shift->note }}</div>
  @endif

  <div class="pos-two-col">
    <section class="db-panel">
      <div class="db-panel-head">
        <h2>Collected by method</h2>
        <span class="pill muted">{{ $summary['sales_count'] }} {{ \Illuminate\Support\Str::plural('sale', $summary['sales_count']) }}</span>
      </div>
      <div class="db-table-wrap">
        <table class="db-table">
          <thead><tr><th>Method</th><th class="num">Payments</th><th class="num">Amount</th></tr></thead>
          <tbody>
            @forelse ($summary['by_method'] as $method => $row)
              <tr>
                <td><b>{{ \App\Models\PaymentGateway::label($method) }}</b></td>
                <td class="num">{{ (int) $row->c }}</td>
                <td class="num"><b>{{ \App\Support\Money::format($row->total) }}</b></td>
              </tr>
            @empty
              <tr><td colspan="3" style="text-align:center;padding:18px;color:#69707c;">No payments collected in this shift yet.</td></tr>
            @endforelse
          </tbody>
        </table>
      </div>
      <div class="db-panel-body">
        <div class="totals-list">
          <div><span class="k">Gross sales (incl. discount)</span><span class="v">{{ \App\Support\Money::format($shift->totalCollected()) }}</span></div>
          <div><span class="k">Discounts given</span><span class="v">{{ \App\Support\Money::format($summary['discount']) }}</span></div>
          <div><span class="k">Net sales</span><span class="v">{{ \App\Support\Money::format($summary['gross']) }}</span></div>
          <div><span class="k">Returns processed</span><span class="v">{{ $summary['returns_count'] }} · {{ \App\Support\Money::format($summary['returns_total']) }}</span></div>
        </div>
      </div>
    </section>

    <section class="db-panel">
      <div class="db-panel-head">
        <h2>Returns processed during this shift</h2>
        <span class="pill muted">{{ $returns->count() }}</span>
      </div>
      <div class="db-table-wrap">
        <table class="db-table">
          <thead><tr><th>Return</th><th>Sale</th><th>When</th><th class="num">Refund</th></tr></thead>
          <tbody>
            @forelse ($returns as $ret)
              <tr>
                <td class="pos-mono"><b>{{ $ret->return_no }}</b><div class="pos-sub">{{ $ret->reason ?: '—' }}</div></td>
                <td>
                  @if ($ret->order)
                    <a href="{{ route('admin.pos.sales.show', ['order' => $ret->order->order_no]) }}" class="pos-mono">{{ $ret->order->order_no }}</a>
                  @else
                    —
                  @endif
                </td>
                <td style="white-space:nowrap;">{{ \App\Support\Clock::display($ret->returned_at ?? $ret->created_at, 'd M Y, h:i A') }}</td>
                <td class="num"><b>{{ \App\Support\Money::format($ret->amount) }}</b></td>
              </tr>
            @empty
              <tr><td colspan="4" style="text-align:center;padding:18px;color:#69707c;">No returns during this shift.</td></tr>
            @endforelse
          </tbody>
        </table>
      </div>
    </section>
  </div>

  <section class="db-panel">
    <div class="db-panel-head">
      <h2>Sales in this shift</h2>
      <span class="pill muted">{{ $orders->count() }} {{ \Illuminate\Support\Str::plural('sale', $orders->count()) }}</span>
    </div>
    <div class="db-table-wrap">
      <table class="db-table">
        <thead>
          <tr><th>Order</th><th>Time</th><th>Customer</th><th class="num">Items</th><th class="num">Total</th><th>Payment</th><th>Status</th><th></th></tr>
        </thead>
        <tbody>
          @forelse ($orders as $o)
            <tr>
              <td class="pos-mono"><a href="{{ route('admin.pos.sales.show', ['order' => $o->order_no]) }}"><b>{{ $o->order_no }}</b></a></td>
              <td style="white-space:nowrap;">{{ \App\Support\Clock::display($o->placed_at ?? $o->created_at, 'h:i A') }}</td>
              <td>{{ $o->customer_name }}@if ((string) $o->customer_phone !== '')<div class="pos-sub">{{ $o->customer_phone }}</div>@endif</td>
              <td class="num">{{ $o->items->sum('quantity') }}</td>
              <td class="num"><b>{{ \App\Support\Money::format($o->total) }}</b></td>
              <td><span class="pill info">{{ \App\Models\PaymentGateway::label($o->payment_method) }}</span></td>
              <td><span class="pill {{ $o->status === 'returned' ? 'danger' : 'success' }}">{{ ucfirst($o->status) }}</span></td>
              <td><a class="btn btn-ghost btn-sm" href="{{ route('admin.pos.sales.show', ['order' => $o->order_no]) }}">View</a></td>
            </tr>
          @empty
            <tr><td colspan="8" style="text-align:center;padding:22px;color:#69707c;">No sales were rung up in this shift.</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </section>
@endsection
