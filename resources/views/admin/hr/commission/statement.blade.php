@extends('layouts.admin')
@section('title', 'Staff Sales Statement — HR — Universe Tech Admin')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/hr.css') }}">
@endpush

@section('content')
  <div class="db-page-head">
    <div>
      <h1>Staff Sales Statement — {{ $month_label }}</h1>
      <p>POS sales leaderboard for {{ $month_label }} ({{ \Carbon\Carbon::parse($start)->format('d M Y') }} → \Carbon\Carbon::parse($end)->format('d M Y') }}). <b>Commission</b> is the net ledger value of the month (earned rows minus return clawbacks); <b>Outstanding</b> is every unpaid row up to the month end — exactly what the next payroll run will pull in.</p>
    </div>
    <div class="hr-actions">
      <a class="btn btn-ghost btn-sm" href="{{ route('admin.hr.commission.entries') }}">Commission Entries</a>
      <a class="btn btn-ghost btn-sm" href="{{ route('admin.hr.commission.rules') }}">Commission Rules</a>
    </div>
  </div>

  <section class="db-panel">
    <div class="db-panel-head">
      <h2>Month</h2>
      <div class="hr-actions">
        <a class="btn btn-ghost btn-sm" href="{{ route('admin.hr.commission.statement', ['month' => $prevMonth]) }}">&larr; {{ \App\Models\Payroll::monthLabel($prevMonth) }}</a>
        <a class="btn btn-ghost btn-sm" href="{{ route('admin.hr.commission.statement', ['month' => $nextMonth]) }}">{{ \App\Models\Payroll::monthLabel($nextMonth) }} &rarr;</a>
      </div>
    </div>
    <div class="db-panel-body">
      <form class="hr-inline-form" method="get" action="{{ route('admin.hr.commission.statement') }}">
        <label>Month
          <input class="input" type="month" name="month" value="{{ $month }}" style="width:170px;">
        </label>
        <button class="btn btn-orange btn-sm" type="submit">Show Statement</button>
        <a class="btn btn-ghost btn-sm" href="{{ route('admin.hr.commission.statement') }}">This Month</a>
      </form>
    </div>
  </section>

  <div class="hr-totbar">
    <div class="hr-tot"><span class="k">Staff with sales</span><span class="v">{{ count($rows) }}</span></div>
    <div class="hr-tot"><span class="k">Net units sold</span><span class="v">{{ number_format($totals['units']) }}</span></div>
    <div class="hr-tot"><span class="k">Sales value</span><span class="v">{{ \App\Support\Money::format($totals['sales']) }}</span></div>
    <div class="hr-tot"><span class="k">Commission (month)</span><span class="v">{{ \App\Support\Money::format($totals['commission']) }}</span></div>
    <div class="hr-tot"><span class="k">Paid (month)</span><span class="v green">{{ \App\Support\Money::format($totals['paid']) }}</span></div>
    <div class="hr-tot primary"><span class="k">Outstanding (unpaid to date)</span><span class="v">{{ \App\Support\Money::format($totals['outstanding']) }}</span></div>
  </div>

  <section class="db-panel">
    <div class="db-panel-head">
      <h2>Leaderboard — {{ $month_label }}</h2>
      <span class="pill muted">{{ count($rows) }} {{ \Illuminate\Support\Str::plural('staff member', count($rows)) }}</span>
    </div>
    <div class="db-table-wrap">
      <table class="db-table">
        <thead>
          <tr>
            <th>#</th>
            <th>Staff</th>
            <th>Branch</th>
            <th class="hr-num">Units</th>
            <th class="hr-num">Returned</th>
            <th class="hr-num">Sales value</th>
            <th class="hr-num">Commission</th>
            <th class="hr-num">Paid</th>
            <th class="hr-num">Unpaid (month)</th>
            <th class="hr-num">Outstanding</th>
            <th></th>
          </tr>
        </thead>
        <tbody>
          @forelse ($rows as $row)
            <tr>
              <td>
                @if ($row['rank'] <= 3)
                  <span class="pill {{ $row['rank'] === 1 ? 'success' : 'info' }}">#{{ $row['rank'] }}</span>
                @else
                  <b>{{ $row['rank'] }}</b>
                @endif
              </td>
              <td>
                <b>{{ $row['name'] }}</b>
                <span class="hr-sub"><span class="hr-mono">{{ $row['code'] }}</span></span>
              </td>
              <td>{{ $row['warehouse'] }}</td>
              <td class="hr-num">{{ number_format(is_int($row['units']) ? $row['units'] : (int) $row['units']) }}</td>
              <td class="hr-num">{{ $row['returned_units'] > 0 ? '−'.number_format($row['returned_units']) : '—' }}</td>
              <td class="hr-num">{{ \App\Support\Money::format($row['sales']) }}</td>
              <td class="hr-num"><b>{{ \App\Support\Money::format($row['commission']) }}</b></td>
              <td class="hr-num">{{ \App\Support\Money::format($row['paid']) }}</td>
              <td class="hr-num">{{ \App\Support\Money::format($row['pending']) }}</td>
              <td class="hr-num"><b>{{ \App\Support\Money::format($row['outstanding']) }}</b></td>
              <td>
                <a class="btn btn-ghost btn-sm" href="{{ route('admin.hr.commission.entries', ['employee_id' => $row['employee_id'], 'from' => $start, 'to' => $end]) }}">Entries</a>
              </td>
            </tr>
          @empty
            <tr><td colspan="11" class="hr-empty">No sales commission in {{ $month_label }} yet. Commission rows appear when a POS sale is completed with a “Sold by” staff member.</td></tr>
          @endforelse
        </tbody>
        @if (count($rows))
          <tfoot>
            <tr>
              <td colspan="3">Totals ({{ count($rows) }} staff)</td>
              <td class="hr-num">{{ number_format($totals['units']) }}</td>
              <td class="hr-num">{{ $totals['returned_units'] > 0 ? '−'.number_format($totals['returned_units']) : '—' }}</td>
              <td class="hr-num">{{ \App\Support\Money::format($totals['sales']) }}</td>
              <td class="hr-num">{{ \App\Support\Money::format($totals['commission']) }}</td>
              <td class="hr-num">{{ \App\Support\Money::format($totals['paid']) }}</td>
              <td class="hr-num">{{ \App\Support\Money::format($totals['pending']) }}</td>
              <td class="hr-num">{{ \App\Support\Money::format($totals['outstanding']) }}</td>
              <td></td>
            </tr>
          </tfoot>
        @endif
      </table>
    </div>
  </section>
@endsection
