@extends('layouts.admin')
@section('title', 'Balance Sheet — Accounts — Universe Tech Admin')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/accounts.css') }}">
@endpush

@section('content')
  <div class="no-print">
    <div class="db-page-head">
      <div>
        <h1>Balance Sheet</h1>
        <p>What the business owns (assets) against what it owes (liabilities) and the owner's stake (equity + profit) — as of a date.</p>
      </div>
      <div class="acc-head-actions">
        <a class="btn btn-ghost btn-sm" href="{{ route('admin.accounts.reports.trial') }}">Trial Balance</a>
        <a class="btn btn-ghost btn-sm" href="{{ route('admin.accounts.reports.pl') }}">Profit &amp; Loss</a>
        <button class="btn btn-ghost btn-sm" type="button" onclick="window.print()">Print</button>
      </div>
    </div>

    <section class="db-panel">
      <form class="filter-row" method="get" action="{{ route('admin.accounts.reports.bs') }}" style="flex-wrap:wrap;">
        <label style="font-size:13px;color:#55606e;">As of</label>
        <input class="input" type="date" name="as_of" value="{{ $asOf }}" style="max-width:170px;">
        <button class="btn btn-sm" type="submit">Show</button>
      </form>
    </section>
  </div>

  @if ($data['balanced'])
    <div class="acc-ok-box no-print" style="margin-top:14px;">✓ Balanced — assets {{ \App\Support\Money::format($data['total_asset']) }} = liabilities + equity {{ \App\Support\Money::format($data['total_liability_equity']) }}.</div>
  @else
    <div class="acc-warn-box" style="margin-top:14px;">⚠ Balance sheet difference: {{ \App\Support\Money::format(abs($data['total_asset'] - $data['total_liability_equity'])) }}. Usually caused by opening balances that do not balance (opening debit ≠ opening credit).</div>
  @endif

  <div class="acc-sheet">
    <div class="acc-sheet-head">
      <div class="acc-sheet-brand">
        {{ \App\Models\Setting::get('site_name', 'Universe Tech') }}
        <small>Balance Sheet</small>
      </div>
      <div class="acc-sheet-title">
        <div class="t">Balance Sheet</div>
        <div class="no">As of {{ \Carbon\Carbon::parse($asOf)->format('d M Y') }}</div>
      </div>
    </div>

    <div class="db-table-wrap">
      <table class="acc-report-table">
        <tbody>
          <tr class="section-row"><td colspan="2">Assets</td></tr>
          @forelse ($data['asset'] as $row)
            <tr>
              <td><span class="acc-code">{{ $row['account']->code }}</span> &nbsp;{{ $row['account']->name }}</td>
              <td class="r acc-num {{ $row['amount'] < 0 ? 'acc-neg' : '' }}" style="width:180px;">{{ \App\Support\Money::format($row['amount']) }}</td>
            </tr>
          @empty
            <tr><td colspan="2" class="acc-muted">No asset balances yet.</td></tr>
          @endforelse
          <tr class="sub-row"><td>Total Assets</td><td class="r acc-num">{{ \App\Support\Money::format($data['total_asset']) }}</td></tr>

          <tr class="section-row"><td colspan="2">Liabilities</td></tr>
          @forelse ($data['liability'] as $row)
            <tr>
              <td><span class="acc-code">{{ $row['account']->code }}</span> &nbsp;{{ $row['account']->name }}</td>
              <td class="r acc-num {{ $row['amount'] < 0 ? 'acc-neg' : '' }}">{{ \App\Support\Money::format($row['amount']) }}</td>
            </tr>
          @empty
            <tr><td colspan="2" class="acc-muted">No liabilities yet.</td></tr>
          @endforelse
          <tr class="sub-row"><td>Total Liabilities</td><td class="r acc-num">{{ \App\Support\Money::format($data['total_liability']) }}</td></tr>

          <tr class="section-row"><td colspan="2">Equity</td></tr>
          @foreach ($data['equity'] as $row)
            <tr>
              <td><span class="acc-code">{{ $row['account']->code }}</span> &nbsp;{{ $row['account']->name }}</td>
              <td class="r acc-num {{ $row['amount'] < 0 ? 'acc-neg' : '' }}">{{ \App\Support\Money::format($row['amount']) }}</td>
            </tr>
          @endforeach
          <tr>
            <td>Current Period Profit (all income − all expenses up to date)</td>
            <td class="r acc-num {{ $data['profit'] < 0 ? 'acc-neg' : '' }}">{{ \App\Support\Money::format($data['profit']) }}</td>
          </tr>
          <tr class="sub-row"><td>Total Equity</td><td class="r acc-num">{{ \App\Support\Money::format($data['total_equity'] + $data['profit']) }}</td></tr>

          <tr class="total-row"><td>Total Liabilities &amp; Equity</td><td class="r acc-num">{{ \App\Support\Money::format($data['total_liability_equity']) }}</td></tr>
        </tbody>
      </table>
    </div>
    <p class="acc-note">Balances include opening balances and every posted voucher (with its reversal if voided) up to {{ \Carbon\Carbon::parse($asOf)->format('d M Y') }}.</p>
  </div>
@endsection
