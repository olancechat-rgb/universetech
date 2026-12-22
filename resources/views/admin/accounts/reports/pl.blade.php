@extends('layouts.admin')
@section('title', 'Profit & Loss — Accounts — Universe Tech Admin')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/accounts.css') }}">
@endpush

@section('content')
  <div class="no-print">
    <div class="db-page-head">
      <div>
        <h1>Profit &amp; Loss</h1>
        <p>Income minus expenses for a period — Sales Revenue, Delivery Income and others against every expense account.</p>
      </div>
      <div class="acc-head-actions">
        <a class="btn btn-ghost btn-sm" href="{{ route('admin.accounts.reports.trial') }}">Trial Balance</a>
        <a class="btn btn-ghost btn-sm" href="{{ route('admin.accounts.reports.bs') }}">Balance Sheet</a>
        <button class="btn btn-ghost btn-sm" type="button" onclick="window.print()">Print</button>
      </div>
    </div>

    <section class="db-panel">
      <form class="filter-row" method="get" action="{{ route('admin.accounts.reports.pl') }}" style="flex-wrap:wrap;">
        <label style="font-size:13px;color:#55606e;">From</label>
        <input class="input" type="date" name="from" value="{{ $from }}" style="max-width:170px;">
        <label style="font-size:13px;color:#55606e;">To</label>
        <input class="input" type="date" name="to" value="{{ $to }}" style="max-width:170px;">
        <button class="btn btn-sm" type="submit">Show</button>
      </form>
    </section>
  </div>

  <div class="acc-summary-grid" style="margin-top:16px;">
    <div class="acc-summary"><span class="k">Total income</span><span class="v green">{{ \App\Support\Money::format($data['total_income']) }}</span><span class="s">{{ count($data['income']) }} income {{ \Illuminate\Support\Str::plural('account', count($data['income'])) }}</span></div>
    <div class="acc-summary"><span class="k">Total expenses</span><span class="v red">{{ \App\Support\Money::format($data['total_expense']) }}</span><span class="s">{{ count($data['expense']) }} expense {{ \Illuminate\Support\Str::plural('account', count($data['expense'])) }}</span></div>
    <div class="acc-summary"><span class="k">{{ $data['net_profit'] >= 0 ? 'Net profit' : 'Net loss' }}</span><span class="v {{ $data['net_profit'] >= 0 ? 'green' : 'red' }}">{{ \App\Support\Money::format(abs($data['net_profit'])) }}</span><span class="s">{{ \Carbon\Carbon::parse($from)->format('d M Y') }} – {{ \Carbon\Carbon::parse($to)->format('d M Y') }}</span></div>
    <div class="acc-summary"><span class="k">Margin</span><span class="v">{{ $data['total_income'] > 0 ? number_format($data['net_profit'] / $data['total_income'] * 100, 1).'%' : '—' }}</span><span class="s">Net profit ÷ total income</span></div>
  </div>

  <div class="acc-sheet">
    <div class="acc-sheet-head">
      <div class="acc-sheet-brand">
        {{ \App\Models\Setting::get('site_name', 'Universe Tech') }}
        <small>Profit &amp; Loss Statement</small>
      </div>
      <div class="acc-sheet-title">
        <div class="t">Profit &amp; Loss</div>
        <div class="no">{{ \Carbon\Carbon::parse($from)->format('d M Y') }} – {{ \Carbon\Carbon::parse($to)->format('d M Y') }}</div>
      </div>
    </div>

    <div class="db-table-wrap">
      <table class="acc-report-table">
        <tbody>
          <tr class="section-row"><td colspan="3">Income</td></tr>
          @forelse ($data['income'] as $row)
            <tr>
              <td style="width:84px;"><span class="acc-code">{{ $row['account']->code }}</span></td>
              <td><a href="{{ route('admin.accounts.reports.ledger', ['account' => $row['account']->id, 'from' => $from, 'to' => $to]) }}">{{ $row['account']->name }}</a></td>
              <td class="r acc-num {{ $row['amount'] < 0 ? 'acc-neg' : '' }}" style="width:160px;">{{ \App\Support\Money::format($row['amount']) }}</td>
            </tr>
          @empty
            <tr><td colspan="3" class="acc-muted">No income recorded in this period.</td></tr>
          @endforelse
          <tr class="sub-row"><td colspan="2">Total Income</td><td class="r acc-num">{{ \App\Support\Money::format($data['total_income']) }}</td></tr>

          <tr class="section-row"><td colspan="3">Expenses</td></tr>
          @forelse ($data['expense'] as $row)
            <tr>
              <td><span class="acc-code">{{ $row['account']->code }}</span></td>
              <td><a href="{{ route('admin.accounts.reports.ledger', ['account' => $row['account']->id, 'from' => $from, 'to' => $to]) }}">{{ $row['account']->name }}</a></td>
              <td class="r acc-num {{ $row['amount'] < 0 ? 'acc-neg' : '' }}">{{ \App\Support\Money::format($row['amount']) }}</td>
            </tr>
          @empty
            <tr><td colspan="3" class="acc-muted">No expenses recorded in this period.</td></tr>
          @endforelse
          <tr class="sub-row"><td colspan="2">Total Expenses</td><td class="r acc-num">{{ \App\Support\Money::format($data['total_expense']) }}</td></tr>

          <tr class="total-row">
            <td colspan="2">{{ $data['net_profit'] >= 0 ? 'Net Profit' : 'Net Loss' }} for the period</td>
            <td class="r acc-num {{ $data['net_profit'] < 0 ? 'acc-neg' : '' }}">{{ \App\Support\Money::format(abs($data['net_profit'])) }}</td>
          </tr>
        </tbody>
      </table>
    </div>
    <p class="acc-note">Contra accounts (Sales Return &amp; Refunds, Purchase Discount) show as negative amounts and reduce their section total. Opening balances are not part of Profit &amp; Loss.</p>
  </div>
@endsection
