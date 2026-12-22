@extends('layouts.admin')
@section('title', 'Ledger Statement — Accounts — Universe Tech Admin')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/accounts.css') }}">
@endpush

@section('content')
  <div class="no-print">
    <div class="db-page-head">
      <div>
        <h1>Ledger Statement</h1>
        <p>Every debit and credit of one account between two dates, with opening and closing balance.</p>
      </div>
      <div class="acc-head-actions">
        <a class="btn btn-ghost btn-sm" href="{{ route('admin.accounts.accounts') }}">Chart of Accounts</a>
        @if ($account)
          <button class="btn btn-ghost btn-sm" type="button" onclick="window.print()">Print</button>
        @endif
      </div>
    </div>

    <section class="db-panel">
      <form class="filter-row" method="get" action="{{ route('admin.accounts.reports.ledger') }}" style="flex-wrap:wrap;">
        <select class="select" name="account" style="max-width:360px;">
          <option value="">— Select account —</option>
          @foreach ($accounts->groupBy('type') as $typeKey => $list)
            <optgroup label="{{ \App\Models\Account::typeMeta($typeKey)['label'] }}">
              @foreach ($list as $acc)
                <option value="{{ $acc->id }}" @selected($account && $account->id === $acc->id)>{{ $acc->code }} — {{ $acc->name }}{{ $acc->is_active ? '' : ' (inactive)' }}</option>
              @endforeach
            </optgroup>
          @endforeach
        </select>
        <input class="input" type="date" name="from" value="{{ $from }}" style="max-width:160px;">
        <input class="input" type="date" name="to" value="{{ $to }}" style="max-width:160px;">
        <button class="btn btn-sm" type="submit">Show Ledger</button>
      </form>
    </section>
  </div>

  @if (! $account)
    <div class="db-panel" style="margin-top:16px;"><div class="acc-empty">Pick an account above (or click <b>Ledger</b> next to any account in the Chart of Accounts) to open its statement.</div></div>
  @else
    <div class="acc-summary-grid" style="margin-top:16px;">
      <div class="acc-summary"><span class="k">Opening balance</span><span class="v">{{ \App\Support\Money::format(abs($statement['opening'])) }} {{ $statement['opening'] < 0 ? 'Cr' : 'Dr' }}</span><span class="s">Before {{ \Carbon\Carbon::parse($from)->format('d M Y') }}</span></div>
      <div class="acc-summary"><span class="k">Total debit</span><span class="v">{{ \App\Support\Money::format($statement['debit']) }}</span><span class="s">{{ count($statement['lines']) }} {{ \Illuminate\Support\Str::plural('entry', count($statement['lines'])) }} in range</span></div>
      <div class="acc-summary"><span class="k">Total credit</span><span class="v">{{ \App\Support\Money::format($statement['credit']) }}</span><span class="s">In range</span></div>
      <div class="acc-summary"><span class="k">Closing balance</span><span class="v {{ $statement['closing'] < 0 ? 'red' : '' }}">{{ \App\Support\Money::format(abs($statement['closing'])) }} {{ $statement['closing'] < 0 ? 'Cr' : 'Dr' }}</span><span class="s">As of {{ \Carbon\Carbon::parse($to)->format('d M Y') }}</span></div>
    </div>

    <div class="acc-sheet">
      <div class="acc-sheet-head">
        <div class="acc-sheet-brand">
          {{ \App\Models\Setting::get('site_name', 'Universe Tech') }}
          <small>Ledger Statement · {{ $account->typeLabel() }} account</small>
        </div>
        <div class="acc-sheet-title">
          <div class="t">Ledger Statement</div>
          <div class="no">{{ $account->code }} — {{ $account->name }}</div>
        </div>
      </div>
      <div class="acc-meta-grid">
        <div><span class="k">Period</span><span class="v">{{ \Carbon\Carbon::parse($from)->format('d M Y') }} – {{ \Carbon\Carbon::parse($to)->format('d M Y') }}</span></div>
        <div><span class="k">Type</span><span class="v">{{ $account->typeLabel() }}{{ $account->flagLabel() ? ' · '.$account->flagLabel() : '' }}</span></div>
      </div>

      <div class="db-table-wrap">
        <table class="acc-report-table">
          <thead>
            <tr>
              <th style="width:92px;">Date</th>
              <th style="width:118px;">Voucher</th>
              <th>Particulars</th>
              <th class="r" style="width:115px;">Debit</th>
              <th class="r" style="width:115px;">Credit</th>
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
                  @if ($v?->reference)<span class="acc-sub">Ref: {{ $v->reference }}</span>@endif
                </td>
                <td class="r acc-num">{{ $row['debit'] > 0 ? \App\Support\Money::format($row['debit']) : '' }}</td>
                <td class="r acc-num">{{ $row['credit'] > 0 ? \App\Support\Money::format($row['credit']) : '' }}</td>
                <td class="r acc-num {{ $row['balance'] < 0 ? 'acc-neg' : '' }}">{{ \App\Support\Money::format(abs($row['balance'])) }} {{ $row['balance'] < 0 ? 'Cr' : 'Dr' }}</td>
              </tr>
            @empty
              <tr><td colspan="6" class="acc-empty">No entries for this account in the selected period.</td></tr>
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
      <p class="acc-note">Dr = debit balance (asset / expense nature), Cr = credit balance (liability / equity / income nature). Balances include the account's opening balance.</p>
    </div>
  @endif
@endsection
