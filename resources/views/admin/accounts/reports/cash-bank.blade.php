@extends('layouts.admin')
@section('title', 'Cash & Bank Book — Accounts — Universe Tech Admin')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/accounts.css') }}">
@endpush

@section('content')
  <div class="no-print">
    <div class="db-page-head">
      <div>
        <h1>Cash &amp; Bank Book</h1>
        <p>Money in (debit) and money out (credit) of every cash and bank account, with a running balance.</p>
      </div>
      <div class="acc-head-actions">
        <a class="btn btn-ghost btn-sm" href="{{ route('admin.accounts.reports.ledger') }}">Ledger Statement</a>
        <button class="btn btn-ghost btn-sm" type="button" onclick="window.print()">Print</button>
      </div>
    </div>

    <div class="acc-summary-grid">
      @foreach ($accounts as $acc)
        @php $bal = round((float) ($balances[$acc->id] ?? 0), 2); @endphp
        <div class="acc-summary" style="{{ $account && $account->id === $acc->id ? 'border-color:#17355c;box-shadow:0 0 0 1px #17355c inset;' : '' }}">
          <span class="k">{{ $acc->is_cash ? 'Cash' : 'Bank' }} · {{ $acc->code }}</span>
          <span class="v {{ $bal < 0 ? 'red' : '' }}">{{ \App\Support\Money::format(abs($bal)) }} {{ $bal < 0 ? 'Cr' : 'Dr' }}</span>
          <span class="s">{{ $acc->name }}</span>
        </div>
      @endforeach
    </div>

    <section class="db-panel">
      <form class="filter-row" method="get" action="{{ route('admin.accounts.cash-bank') }}" style="flex-wrap:wrap;">
        <select class="select" name="account" style="max-width:280px;">
          @foreach ($accounts as $acc)
            <option value="{{ $acc->id }}" @selected($account && $account->id === $acc->id)>{{ $acc->code }} — {{ $acc->name }} ({{ $acc->is_cash ? 'Cash' : 'Bank' }})</option>
          @endforeach
        </select>
        <input class="input" type="date" name="from" value="{{ $from }}" style="max-width:160px;">
        <input class="input" type="date" name="to" value="{{ $to }}" style="max-width:160px;">
        <button class="btn btn-sm" type="submit">Show Book</button>
      </form>
    </section>
  </div>

  @if (! $account || ! $statement)
    <div class="db-panel"><div class="acc-empty">No cash or bank account is flagged yet — mark an account as Cash / Bank in the <a href="{{ route('admin.accounts.accounts') }}">Chart of Accounts</a>.</div></div>
  @else
    <div class="acc-sheet" style="margin-top:16px;">
      <div class="acc-sheet-head">
        <div class="acc-sheet-brand">
          {{ \App\Models\Setting::get('site_name', 'Universe Tech') }}
          <small>{{ $account->is_cash ? 'Cash Book' : 'Bank Book' }} · {{ $account->code }} — {{ $account->name }}</small>
        </div>
        <div class="acc-sheet-title">
          <div class="t">{{ $account->is_cash ? 'Cash Book' : 'Bank Book' }}</div>
          <div class="no">{{ \Carbon\Carbon::parse($from)->format('d M Y') }} – {{ \Carbon\Carbon::parse($to)->format('d M Y') }}</div>
        </div>
      </div>

      <div class="db-table-wrap">
        <table class="acc-report-table">
          <thead>
            <tr>
              <th style="width:92px;">Date</th>
              <th style="width:118px;">Voucher</th>
              <th>Narration / Reference</th>
              <th class="r" style="width:115px;">Receipt (Dr)</th>
              <th class="r" style="width:115px;">Payment (Cr)</th>
              <th class="r" style="width:125px;">Balance</th>
            </tr>
          </thead>
          <tbody>
            <tr class="opening-row">
              <td>{{ \Carbon\Carbon::parse($from)->format('d M Y') }}</td>
              <td>—</td>
              <td>Opening balance</td>
              <td class="r">—</td>
              <td class="r">—</td>
              <td class="r acc-num">{{ \App\Support\Money::format(abs($statement['opening'])) }} {{ $statement['opening'] < 0 ? 'Cr' : 'Dr' }}</td>
            </tr>
            @forelse ($statement['lines'] as $row)
              @php $v = $row['line']->voucher; @endphp
              <tr class="{{ $v && $v->status === 'void' ? 'void-row' : '' }}">
                <td style="white-space:nowrap;">{{ $v?->date?->format('d M Y') }}</td>
                <td>
                  @if ($v)
                    <a href="{{ route('admin.accounts.vouchers.show', $v->id) }}" class="acc-code">{{ $v->voucher_no }}</a>
                    <span class="acc-sub">{{ $v->typeShort() }}{{ $v->void_of_id ? ' · reversal' : '' }}</span>
                  @endif
                </td>
                <td>
                  {{ $v?->narration }}
                  @if ($row['line']->memo)<span class="acc-sub">{{ $row['line']->memo }}</span>@endif
                </td>
                <td class="r acc-num">{{ $row['debit'] > 0 ? \App\Support\Money::format($row['debit']) : '' }}</td>
                <td class="r acc-num">{{ $row['credit'] > 0 ? \App\Support\Money::format($row['credit']) : '' }}</td>
                <td class="r acc-num {{ $row['balance'] < 0 ? 'acc-neg' : '' }}">{{ \App\Support\Money::format(abs($row['balance'])) }} {{ $row['balance'] < 0 ? 'Cr' : 'Dr' }}</td>
              </tr>
            @empty
              <tr><td colspan="6" class="acc-empty">No entries in this period.</td></tr>
            @endforelse
            <tr class="sub-row">
              <td colspan="3">Period totals</td>
              <td class="r acc-num">{{ \App\Support\Money::format($statement['debit']) }}</td>
              <td class="r acc-num">{{ \App\Support\Money::format($statement['credit']) }}</td>
              <td></td>
            </tr>
            <tr class="closing-row">
              <td>{{ \Carbon\Carbon::parse($to)->format('d M Y') }}</td>
              <td>—</td>
              <td>Closing balance</td>
              <td class="r">—</td>
              <td class="r">—</td>
              <td class="r acc-num">{{ \App\Support\Money::format(abs($statement['closing'])) }} {{ $statement['closing'] < 0 ? 'Cr' : 'Dr' }}</td>
            </tr>
          </tbody>
        </table>
      </div>
      <p class="acc-note">Balance = opening + receipts (debit) − payments (credit). Debit balance is money held; credit balance means the book is overdrawn / owes more than it holds.</p>
    </div>
  @endif
@endsection
