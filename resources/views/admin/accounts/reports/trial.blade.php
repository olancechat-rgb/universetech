@extends('layouts.admin')
@section('title', 'Trial Balance — Accounts — Universe Tech Admin')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/accounts.css') }}">
@endpush

@section('content')
  <div class="no-print">
    <div class="db-page-head">
      <div>
        <h1>Trial Balance</h1>
        <p>Total debit and credit of every account as of a date — both columns must be equal.</p>
      </div>
      <div class="acc-head-actions">
        <a class="btn btn-ghost btn-sm" href="{{ route('admin.accounts.reports.bs') }}">Balance Sheet</a>
        <a class="btn btn-ghost btn-sm" href="{{ route('admin.accounts.reports.pl') }}">Profit &amp; Loss</a>
        <button class="btn btn-ghost btn-sm" type="button" onclick="window.print()">Print</button>
      </div>
    </div>

    <section class="db-panel">
      <form class="filter-row" method="get" action="{{ route('admin.accounts.reports.trial') }}" style="flex-wrap:wrap;">
        <label style="font-size:13px;color:#55606e;">As of</label>
        <input class="input" type="date" name="as_of" value="{{ $asOf }}" style="max-width:170px;">
        <button class="btn btn-sm" type="submit">Show</button>
      </form>
    </section>
  </div>

  @if ($data['balanced'])
    <div class="acc-ok-box no-print" style="margin-top:14px;">✓ Trial balance is balanced — total debit {{ \App\Support\Money::format($data['debit']) }} = total credit {{ \App\Support\Money::format($data['credit']) }}.</div>
  @else
    <div class="acc-warn-box" style="margin-top:14px;">⚠ Out of balance by {{ \App\Support\Money::format(abs($data['debit'] - $data['credit'])) }} — check opening balances (opening debit total must equal opening credit total) or unreconciled entries.</div>
  @endif

  <div class="acc-sheet">
    <div class="acc-sheet-head">
      <div class="acc-sheet-brand">
        {{ \App\Models\Setting::get('site_name', 'Universe Tech') }}
        <small>Trial Balance</small>
      </div>
      <div class="acc-sheet-title">
        <div class="t">Trial Balance</div>
        <div class="no">As of {{ \Carbon\Carbon::parse($asOf)->format('d M Y') }}</div>
      </div>
    </div>

    <div class="db-table-wrap">
      <table class="acc-report-table">
        <thead>
          <tr>
            <th style="width:84px;">Code</th>
            <th>Account</th>
            <th style="width:110px;">Type</th>
            <th class="r" style="width:150px;">Debit</th>
            <th class="r" style="width:150px;">Credit</th>
          </tr>
        </thead>
        <tbody>
          @forelse ($data['rows'] as $row)
            <tr>
              <td><span class="acc-code">{{ $row['account']->code }}</span></td>
              <td>
                @if ($row['account']->is_active)
                  <a href="{{ route('admin.accounts.reports.ledger', ['account' => $row['account']->id]) }}">{{ $row['account']->name }}</a>
                @else
                  {{ $row['account']->name }} <span class="acc-muted">(inactive)</span>
                @endif
              </td>
              <td><span class="pill {{ $row['account']->typeClass() }}">{{ $row['account']->typeLabel() }}</span></td>
              <td class="r acc-num">{{ $row['debit'] > 0 ? \App\Support\Money::format($row['debit']) : '—' }}</td>
              <td class="r acc-num">{{ $row['credit'] > 0 ? \App\Support\Money::format($row['credit']) : '—' }}</td>
            </tr>
          @empty
            <tr><td colspan="5" class="acc-empty">No balances yet — post a voucher or set opening balances in the Chart of Accounts.</td></tr>
          @endforelse
          @if (count($data['rows']) > 0)
            <tr class="total-row">
              <td colspan="3">Total</td>
              <td class="r acc-num">{{ \App\Support\Money::format($data['debit']) }}</td>
              <td class="r acc-num">{{ \App\Support\Money::format($data['credit']) }}</td>
            </tr>
          @endif
        </tbody>
      </table>
    </div>
    <p class="acc-note">Debit column = opening debit balances + all debits up to {{ \Carbon\Carbon::parse($asOf)->format('d M Y') }}; credit column = opening credit balances + all credits. Voided vouchers remain in the ledger together with their reversal voucher, so they net to zero.</p>
  </div>
@endsection
