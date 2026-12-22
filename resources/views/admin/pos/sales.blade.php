@extends('layouts.admin')
@section('title', 'POS Sales — Universe Tech Admin')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/pos.css') }}">
@endpush

@section('content')
  <div class="db-page-head">
    <div>
      <h1>POS Sales</h1>
      <p>Counter sales rung up at the POS terminal — every sale is also a normal order with channel <b>POS</b>.</p>
    </div>
    <div class="pos-head-actions">
      <a class="btn btn-ghost btn-sm" href="{{ route('admin.pos.shifts') }}">Shifts</a>
      <a class="btn btn-orange btn-sm" href="{{ route('admin.pos.terminal') }}">Open POS Terminal</a>
    </div>
  </div>

  <section class="db-panel">
    <div class="db-panel-head">
      <h2>Counter Sales</h2>
      <span class="pill muted">{{ number_format((int) $summary->c) }} {{ \Illuminate\Support\Str::plural('sale', (int) $summary->c) }} · {{ \App\Support\Money::format($summary->total) }} gross</span>
    </div>

    <form class="filter-row" method="get" action="{{ route('admin.pos.sales') }}" style="flex-wrap:wrap;">
      <input class="input" type="search" name="q" value="{{ $filters['q'] }}" placeholder="Order no, customer, phone…" style="max-width:220px;">
      <label class="pos-filter-lbl">From <input class="input" type="date" name="from" value="{{ $filters['from'] }}" style="width:150px;"></label>
      <label class="pos-filter-lbl">To <input class="input" type="date" name="to" value="{{ $filters['to'] }}" style="width:150px;"></label>
      <select class="select" name="cashier" style="max-width:180px;">
        <option value="">All cashiers</option>
        @foreach ($cashiers as $c)
          <option value="{{ $c->id }}" @selected($filters['cashier'] === $c->id)>{{ $c->name }}</option>
        @endforeach
      </select>
      <select class="select" name="shift" style="max-width:170px;">
        <option value="">All shifts</option>
        @foreach ($shifts as $s)
          <option value="{{ $s->id }}" @selected($filters['shift'] === $s->id)>{{ $s->shift_no }}</option>
        @endforeach
      </select>
      <select class="select" name="status" style="max-width:150px;">
        <option value="">Any status</option>
        @foreach (\App\Models\Order::STATUSES as $st)
          <option value="{{ $st }}" @selected($filters['status'] === $st)>{{ ucfirst($st) }}</option>
        @endforeach
      </select>
      <button class="btn btn-sm" type="submit">Filter</button>
      @if ($hasFilter)
        <a class="btn btn-ghost btn-sm" href="{{ route('admin.pos.sales') }}">Reset</a>
      @endif
    </form>

    <div class="db-panel-body pos-chips" style="padding-top:4px;">
      <span class="pos-chip">Sales <b>{{ number_format((int) $summary->c) }}</b></span>
      <span class="pos-chip">Subtotal <b>{{ \App\Support\Money::format($summary->subtotal) }}</b></span>
      <span class="pos-chip">Discount <b>{{ \App\Support\Money::format($summary->discount) }}</b></span>
      <span class="pos-chip accent">Collected <b>{{ \App\Support\Money::format($summary->total) }}</b></span>
    </div>

    <div class="db-table-wrap">
      <table class="db-table">
        <thead>
          <tr>
            <th>Order</th>
            <th>Date &amp; time</th>
            <th>Customer</th>
            <th>Cashier</th>
            <th>Shift</th>
            <th class="num">Items</th>
            <th class="num">Total</th>
            <th>Payment</th>
            <th>Status</th>
            <th></th>
          </tr>
        </thead>
        <tbody>
          @forelse ($sales as $sale)
            <tr>
              <td>
                <a href="{{ route('admin.pos.sales.show', ['order' => $sale->order_no]) }}" class="pos-mono"><b>{{ $sale->order_no }}</b></a>
                <div class="pos-sub">#{{ $sale->id }}</div>
              </td>
              <td style="white-space:nowrap;">
                {{ \App\Support\Clock::display($sale->placed_at ?? $sale->created_at, 'd M Y') }}
                <div class="pos-sub">{{ \App\Support\Clock::display($sale->placed_at ?? $sale->created_at, 'h:i A') }}</div>
              </td>
              <td>
                {{ $sale->customer_name }}
                @if ((string) $sale->customer_phone !== '')<div class="pos-sub">{{ $sale->customer_phone }}</div>@endif
              </td>
              <td>{{ $sale->creator?->name ?? '—' }}</td>
              <td>
                @if ($sale->posShift)
                  <a href="{{ route('admin.pos.shifts.show', $sale->posShift->id) }}" class="pos-mono">{{ $sale->posShift->shift_no }}</a>
                @else
                  —
                @endif
                <div class="pos-sub">{{ $sale->warehouse?->name }}</div>
              </td>
              <td class="num">{{ (int) $sale->items_count }}</td>
              <td class="num"><b>{{ \App\Support\Money::format($sale->total) }}</b>@if ((float) $sale->discount > 0)<div class="pos-sub">− {{ \App\Support\Money::format($sale->discount) }}</div>@endif</td>
              <td><span class="pill info">{{ \App\Models\PaymentGateway::label($sale->payment_method) }}</span></td>
              <td><span class="pill {{ $sale->status === 'returned' ? 'danger' : 'success' }}">{{ ucfirst($sale->status) }}</span></td>
              <td>
                <div class="inv-actions">
                  <a class="btn btn-ghost btn-sm" href="{{ route('admin.pos.sales.show', ['order' => $sale->order_no]) }}">View</a>
                  <a class="btn btn-ghost btn-sm" href="{{ route('admin.pos.receipt', ['order' => $sale->order_no]) }}" target="_blank" rel="noopener">Receipt</a>
                </div>
              </td>
            </tr>
          @empty
            <tr><td colspan="10" style="text-align:center;padding:30px;color:#69707c;">No POS sales match these filters. Ring up the first one in the <a href="{{ route('admin.pos.terminal') }}">POS Terminal</a>.</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
    @include('partials.pagination', ['paginator' => $sales])
  </section>
@endsection
