@extends('layouts.admin')
@section('title', 'POS Shifts — Universe Tech Admin')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/pos.css') }}">
@endpush

@section('content')
  <div class="db-page-head">
    <div>
      <h1>POS Shifts</h1>
      <p>Every cash drawer session — opening cash, sales taken, refunds paid out, expected vs counted cash and the difference.</p>
    </div>
    <div class="pos-head-actions">
      <a class="btn btn-ghost btn-sm" href="{{ route('admin.pos.sales') }}">POS Sales</a>
      <a class="btn btn-orange btn-sm" href="{{ route('admin.pos.terminal') }}">Open POS Terminal</a>
    </div>
  </div>

  <section class="db-panel">
    <div class="db-panel-head">
      <h2>Shift History</h2>
      <span class="pill muted">{{ number_format($shifts->total()) }} {{ \Illuminate\Support\Str::plural('shift', $shifts->total()) }}</span>
    </div>

    <form class="filter-row" method="get" action="{{ route('admin.pos.shifts') }}" style="flex-wrap:wrap;">
      <select class="select" name="status" style="max-width:150px;">
        <option value="">Any status</option>
        <option value="open" @selected($filters['status'] === 'open')>Open</option>
        <option value="closed" @selected($filters['status'] === 'closed')>Closed</option>
      </select>
      <select class="select" name="cashier" style="max-width:190px;">
        <option value="">All cashiers</option>
        @foreach ($cashiers as $c)
          <option value="{{ $c->id }}" @selected($filters['cashier'] === $c->id)>{{ $c->name }}</option>
        @endforeach
      </select>
      <select class="select" name="warehouse" style="max-width:210px;">
        <option value="">All warehouses</option>
        @foreach ($warehouses as $w)
          <option value="{{ $w->id }}" @selected($filters['warehouse'] === $w->id)>{{ $w->name }} ({{ $w->code }})</option>
        @endforeach
      </select>
      <label class="pos-filter-lbl">From <input class="input" type="date" name="from" value="{{ $filters['from'] }}" style="width:150px;"></label>
      <label class="pos-filter-lbl">To <input class="input" type="date" name="to" value="{{ $filters['to'] }}" style="width:150px;"></label>
      <button class="btn btn-sm" type="submit">Filter</button>
      @if ($hasFilter)
        <a class="btn btn-ghost btn-sm" href="{{ route('admin.pos.shifts') }}">Reset</a>
      @endif
    </form>

    <div class="db-table-wrap">
      <table class="db-table">
        <thead>
          <tr>
            <th>Shift</th>
            <th>Status</th>
            <th>Cashier</th>
            <th>Warehouse</th>
            <th>Opened</th>
            <th>Closed</th>
            <th class="num">Opening</th>
            <th class="num">Cash sales</th>
            <th class="num">Other</th>
            <th class="num">Refunds</th>
            <th class="num">Expected</th>
            <th class="num">Counted</th>
            <th class="num">Difference</th>
            <th class="num">Sales</th>
            <th></th>
          </tr>
        </thead>
        <tbody>
          @forelse ($shifts as $s)
            @php
              $isOpen = $s->isOpen();
              $expected = $isOpen ? $s->runningExpected() : (float) $s->expected_cash;
              $diff = $s->difference !== null ? (float) $s->difference : null;
            @endphp
            <tr>
              <td class="pos-mono"><a href="{{ route('admin.pos.shifts.show', $s->id) }}"><b>{{ $s->shift_no }}</b></a></td>
              <td><span class="pill {{ $s->statusClass() }}">{{ $s->statusLabel() }}</span></td>
              <td>{{ $s->user?->name ?? '—' }}</td>
              <td>{{ $s->warehouse?->name ?? '—' }}<div class="pos-sub pos-mono">{{ $s->warehouse?->code }}</div></td>
              <td style="white-space:nowrap;">{{ \App\Support\Clock::display($s->opened_at, 'd M Y') }}<div class="pos-sub">{{ \App\Support\Clock::display($s->opened_at, 'h:i A') }}</div></td>
              <td style="white-space:nowrap;">
                @if ($s->closed_at)
                  {{ \App\Support\Clock::display($s->closed_at, 'd M Y') }}<div class="pos-sub">{{ \App\Support\Clock::display($s->closed_at, 'h:i A') }}</div>
                @else
                  —
                @endif
              </td>
              <td class="num">{{ \App\Support\Money::format($s->opening_cash) }}</td>
              <td class="num">{{ \App\Support\Money::format($s->cash_sales) }}</td>
              <td class="num">{{ \App\Support\Money::format($s->other_sales) }}</td>
              <td class="num">{{ (float) $s->refunds_total > 0 ? '− '.\App\Support\Money::format($s->refunds_total) : '—' }}</td>
              <td class="num"><b>{{ \App\Support\Money::format($expected) }}</b>@if ($isOpen)<div class="pos-sub">live</div>@endif</td>
              <td class="num">{{ $s->counted_cash !== null ? \App\Support\Money::format($s->counted_cash) : '—' }}</td>
              <td class="num">
                @if ($diff !== null)
                  <span class="pos-diff {{ abs($diff) < 0.005 ? 'ok' : ($diff > 0 ? 'over' : 'short') }}">{{ $diff > 0 ? '+' : ($diff < 0 ? '−' : '') }}{{ \App\Support\Money::format(abs($diff)) }}</span>
                @else
                  —
                @endif
              </td>
              <td class="num">{{ (int) $s->orders_count }}@if ((int) $s->returns_count > 0)<div class="pos-sub">{{ (int) $s->returns_count }} {{ \Illuminate\Support\Str::plural('return', (int) $s->returns_count) }}</div>@endif</td>
              <td><a class="btn btn-ghost btn-sm" href="{{ route('admin.pos.shifts.show', $s->id) }}">View</a></td>
            </tr>
          @empty
            <tr><td colspan="15" style="text-align:center;padding:30px;color:#69707c;">No shifts match these filters.</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
    @include('partials.pagination', ['paginator' => $shifts])
  </section>
@endsection
