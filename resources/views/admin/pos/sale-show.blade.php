@extends('layouts.admin')
@section('title', 'POS Sale '.$order->order_no.' — Universe Tech Admin')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/pos.css') }}">
@endpush

@section('content')
  <div class="db-page-head">
    <div>
      <a class="back-link" href="{{ route('admin.pos.sales') }}">&larr; All POS Sales</a>
      <h1 class="pos-title-row">{{ $order->order_no }}
        <span class="pill {{ $order->status === 'returned' ? 'danger' : 'success' }}">{{ ucfirst($order->status) }}</span>
        @if ($order->payment_status === 'refunded')
          <span class="pill danger">Refunded</span>
        @else
          <span class="pill success">Paid</span>
        @endif
      </h1>
      <p>
        {{ \App\Support\Clock::display($order->placed_at ?? $order->created_at, 'd F Y, h:i A') }}
        · cashier <b>{{ $order->creator?->name ?? '—' }}</b>
        · warehouse <b>{{ $order->warehouse?->name ?? '—' }}</b>
        @if ($order->soldByEmployee) · sold by <b>{{ $order->soldByEmployee->name }}</b>@endif
        @if ($order->posShift) · shift <a href="{{ route('admin.pos.shifts.show', $order->posShift->id) }}">{{ $order->posShift->shift_no }}</a>@endif
      </p>
    </div>
    <div class="pos-head-actions">
      <a class="btn btn-ghost btn-sm" href="{{ route('admin.orders.show', $order) }}">Open as Order</a>
      <a class="btn btn-ghost btn-sm" href="{{ route('admin.pos.receipt', ['order' => $order->order_no]) }}" target="_blank" rel="noopener">Reprint Receipt</a>
      @if ($returnable > 0)
        <a class="btn btn-orange btn-sm" href="{{ route('admin.pos.sales.return', ['order' => $order->order_no]) }}">Return / Refund</a>
      @endif
    </div>
  </div>

  <div class="inv-facts" style="margin-bottom:16px;">
    <div class="inv-fact"><span class="k">Total</span><span class="v">{{ \App\Support\Money::format($order->total) }}</span></div>
    <div class="inv-fact"><span class="k">Subtotal</span><span class="v">{{ \App\Support\Money::format($order->subtotal) }}</span></div>
    <div class="inv-fact"><span class="k">Discount</span><span class="v">{{ \App\Support\Money::format($order->discount) }}</span></div>
    <div class="inv-fact"><span class="k">Payment</span><span class="v">{{ \App\Models\PaymentGateway::label($order->payment_method) }}</span></div>
  </div>

  <section class="db-panel">
    <div class="db-panel-head">
      <h2>Items</h2>
      <span class="pill muted">{{ $order->items->count() }} {{ \Illuminate\Support\Str::plural('line', $order->items->count()) }}</span>
    </div>
    <div class="db-table-wrap">
      <table class="db-table">
        <thead>
          <tr>
            <th>Product</th>
            <th class="num">Unit price</th>
            <th class="num">Sold</th>
            <th class="num">Returned</th>
            <th class="num">Returnable</th>
            <th class="num">Line total</th>
          </tr>
        </thead>
        <tbody>
          @foreach ($order->items as $item)
            @php $done = (int) ($returned[$item->id] ?? 0); @endphp
            <tr>
              <td>
                <div class="inv-prod-name">{{ $item->name }}</div>
                @if ($item->model_number)<div class="inv-prod-meta pos-mono">{{ $item->model_number }}</div>@endif
              </td>
              <td class="num">{{ \App\Support\Money::format($item->unit_price) }}</td>
              <td class="num"><b>{{ (int) $item->quantity }}</b></td>
              <td class="num">{{ $done > 0 ? $done : '—' }}</td>
              <td class="num">{{ $remaining[$item->id] ?? 0 }}</td>
              <td class="num"><b>{{ \App\Support\Money::format($item->line_total) }}</b></td>
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>
  </section>

  <div class="pos-two-col">
    <section class="db-panel">
      <div class="db-panel-head"><h2>Payments</h2></div>
      <div class="db-table-wrap">
        <table class="db-table">
          <thead><tr><th>Method</th><th>Reference</th><th class="num">Amount</th><th>Status</th><th>Paid at</th></tr></thead>
          <tbody>
            @forelse ($order->payments as $p)
              <tr>
                <td><b>{{ \App\Models\PaymentGateway::label($p->method) }}</b></td>
                <td>{{ $p->reference ?: '—' }}</td>
                <td class="num"><b>{{ \App\Support\Money::format($p->amount) }}</b></td>
                <td><span class="pill {{ $p->status === 'paid' ? 'success' : ($p->status === 'refunded' ? 'danger' : 'pending') }}">{{ $p->statusLabel() }}</span></td>
                <td>{{ $p->paid_at ? \App\Support\Clock::display($p->paid_at, 'd M Y, h:i A') : '—' }}</td>
              </tr>
            @empty
              <tr><td colspan="5" style="text-align:center;color:#69707c;padding:18px;">No payment rows (zero-total sale).</td></tr>
            @endforelse
          </tbody>
        </table>
      </div>
      @if ($order->payments->isNotEmpty())
        <div class="db-panel-body" style="padding-top:10px;">
          <div class="totals-list">
            <div><span class="k">Tendered</span><span class="v">{{ \App\Support\Money::format($order->payments->sum('amount')) }}</span></div>
            @php $chg = max(0, (float) $order->payments->sum('amount') - (float) $order->total); @endphp
            <div><span class="k">Change given</span><span class="v">{{ \App\Support\Money::format($chg) }}</span></div>
          </div>
        </div>
      @endif
    </section>

    <section class="db-panel">
      <div class="db-panel-head"><h2>Customer &amp; Note</h2></div>
      <div class="db-panel-body">
        <ul class="info-list">
          <li><span class="k">Customer</span><span class="v">{{ $order->customer_name }}</span></li>
          <li><span class="k">Phone</span><span class="v">{{ (string) $order->customer_phone !== '' ? $order->customer_phone : '—' }}</span></li>
          <li><span class="k">Email</span><span class="v">{{ $order->customer_email ?: '—' }}</span></li>
          <li><span class="k">Linked account</span><span class="v">{{ $order->user_id ? '#'.$order->user_id : 'Walk-in (no account)' }}</span></li>
          <li><span class="k">Sold by</span><span class="v">{{ $order->soldByEmployee?->name ?? '—' }}@if ($order->soldByEmployee) <span class="pos-sub">{{ $order->soldByEmployee->employee_code }}</span>@endif</span></li>
          <li><span class="k">Note</span><span class="v">{{ $order->note ?: '—' }}</span></li>
          <li><span class="k">Sale type</span><span class="v">Store Pickup · Counter Sale</span></li>
        </ul>
      </div>
    </section>
  </div>

  @if ($order->commissionEntries->isNotEmpty())
    <section class="db-panel">
      <div class="db-panel-head">
        <h2>Staff Commission</h2>
        <span class="pill muted">{{ $order->commissionEntries->count() }} {{ \Illuminate\Support\Str::plural('entry', $order->commissionEntries->count()) }}</span>
      </div>
      <div class="db-table-wrap">
        <table class="db-table">
          <thead>
            <tr><th>Date</th><th>Staff</th><th>Product</th><th class="num">Qty</th><th class="num">Sale value</th><th>Rule</th><th class="num">Commission</th><th>Status</th></tr>
          </thead>
          <tbody>
            @foreach ($order->commissionEntries->sortBy('id') as $ce)
              <tr>
                <td style="white-space:nowrap;">{{ $ce->entry_date?->format('d M Y') }}</td>
                <td>{{ $ce->employee?->name ?? '—' }}</td>
                <td>{{ $ce->product?->name ?? 'Product #'.$ce->product_id }}</td>
                <td class="num">{{ $ce->qty > 0 ? '+' : '' }}{{ $ce->qty }}</td>
                <td class="num">{{ \App\Support\Money::format($ce->sale_amount) }}</td>
                <td>{{ $ce->rateLabel() }}@if ($ce->rule)<div class="pos-sub">{{ $ce->rule->name }}</div>@endif</td>
                <td class="num"><b>{{ \App\Support\Money::format($ce->commission_amount) }}</b></td>
                <td><span class="pill {{ $ce->pillClass() }}">{{ $ce->statusLabel() }}</span></td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>
    </section>
  @endif

  <section class="db-panel">
    <div class="db-panel-head">
      <h2>Returns &amp; Refunds</h2>
      <span class="pill muted">{{ $returns->count() }} {{ \Illuminate\Support\Str::plural('return', $returns->count()) }}</span>
    </div>
    <div class="db-table-wrap">
      <table class="db-table">
        <thead>
          <tr><th>Return</th><th>When</th><th>By</th><th>Items</th><th>Reason</th><th class="num">Refund</th><th>Shift</th></tr>
        </thead>
        <tbody>
          @forelse ($returns as $ret)
            <tr>
              <td class="pos-mono"><b>{{ $ret->return_no }}</b></td>
              <td style="white-space:nowrap;">{{ \App\Support\Clock::display($ret->returned_at ?? $ret->created_at, 'd M Y, h:i A') }}</td>
              <td>{{ $ret->creator?->name ?? '—' }}</td>
              <td>
                @foreach ($ret->items as $ri)
                  <div>{{ $ri->quantity }} × {{ $ri->orderItem?->name ?? 'Product #'.$ri->product_id }}</div>
                @endforeach
              </td>
              <td>{{ $ret->reason ?: '—' }}@if ($ret->note)<div class="pos-sub">{{ $ret->note }}</div>@endif</td>
              <td class="num"><b>{{ \App\Support\Money::format($ret->amount) }}</b></td>
              <td>{{ $ret->shift?->shift_no ?? '—' }}</td>
            </tr>
          @empty
            <tr><td colspan="7" style="text-align:center;padding:22px;color:#69707c;">Nothing returned on this sale yet.</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </section>

  <section class="db-panel">
    <div class="db-panel-head"><h2>Timeline</h2></div>
    <div class="db-panel-body">
      <div class="tl">
        @foreach ($order->statusLogs->sortBy('id') as $log)
          <div class="tl-step">
            <span class="tl-dot"></span>
            <div class="tl-text">
              <div class="tl-title">{{ ucfirst($log->status) }}</div>
              <div class="tl-date">{{ \App\Support\Clock::display($log->created_at, 'd M Y, h:i A') }} · {{ $log->actor_type ?? 'system' }}@if ($log->actor_id) #{{ $log->actor_id }}@endif</div>
              @if ($log->note)<div class="tl-note">{{ $log->note }}</div>@endif
            </div>
          </div>
        @endforeach
      </div>
    </div>
  </section>
@endsection
