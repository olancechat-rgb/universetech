@extends('layouts.admin')
@section('title', 'Day Book — Accounts — Universe Tech Admin')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/accounts.css') }}">
@endpush

@section('content')
  <div class="no-print">
    <div class="db-page-head">
      <div>
        <h1>Day Book</h1>
        <p>Every voucher posted on one date — {{ $vouchers->count() }} {{ \Illuminate\Support\Str::plural('voucher', $vouchers->count()) }} · total {{ \App\Support\Money::format($total) }}.</p>
      </div>
      <div class="acc-head-actions">
        <a class="btn btn-ghost btn-sm" href="{{ route('admin.accounts.vouchers') }}">All Vouchers</a>
        <a class="btn btn-ghost btn-sm" href="{{ route('admin.accounts.reports.daybook', ['date' => \Carbon\Carbon::parse($date)->subDay()->format('Y-m-d')]) }}">← Prev day</a>
        <a class="btn btn-ghost btn-sm" href="{{ route('admin.accounts.reports.daybook', ['date' => \Carbon\Carbon::parse($date)->addDay()->format('Y-m-d')]) }}">Next day →</a>
        <a class="btn btn-ghost btn-sm" href="{{ route('admin.accounts.reports.daybook', ['date' => $today]) }}">Today</a>
        <button class="btn btn-ghost btn-sm" type="button" onclick="window.print()">Print</button>
      </div>
    </div>

    <section class="db-panel">
      <form class="filter-row" method="get" action="{{ route('admin.accounts.reports.daybook') }}" style="flex-wrap:wrap;">
        <label style="font-size:13px;color:#55606e;">Date</label>
        <input class="input" type="date" name="date" value="{{ $date }}" style="max-width:170px;">
        <button class="btn btn-sm" type="submit">Show</button>
      </form>
    </section>
  </div>

  <div class="acc-sheet" style="margin-top:16px;">
    <div class="acc-sheet-head">
      <div class="acc-sheet-brand">
        {{ \App\Models\Setting::get('site_name', 'Universe Tech') }}
        <small>Day Book — all vouchers of the day</small>
      </div>
      <div class="acc-sheet-title">
        <div class="t">Day Book</div>
        <div class="no">{{ \Carbon\Carbon::parse($date)->format('l, d M Y') }}</div>
      </div>
    </div>

    @forelse ($vouchers as $voucher)
      <div style="margin-bottom:18px;{{ $voucher->status === 'void' ? 'opacity:.62;' : '' }}">
        <div style="display:flex;justify-content:space-between;gap:12px;flex-wrap:wrap;align-items:baseline;margin-bottom:4px;">
          <div>
            <a href="{{ route('admin.accounts.vouchers.show', $voucher) }}"><span class="acc-code">{{ $voucher->voucher_no }}</span></a>
            <span class="pill {{ $voucher->typeClass() }}">{{ $voucher->typeShort() }}</span>
            @if ($voucher->status === 'void')<span class="pill danger">Void</span>@endif
            @if ($voucher->void_of_id)<span class="pill pending">Reversal</span>@endif
            <span style="font-size:13px;color:#3c4654;margin-left:6px;">{{ $voucher->narration }}</span>
            @if ($voucher->reference)<span class="acc-sub" style="display:inline;margin-left:6px;">Ref: {{ $voucher->reference }}</span>@endif
          </div>
          <div style="font-size:13px;font-weight:800;color:#17355c;white-space:nowrap;">{{ \App\Support\Money::format((float) $voucher->total_amount) }}</div>
        </div>
        <div class="db-table-wrap">
          <table class="acc-report-table">
            <thead>
              <tr>
                <th>Account</th>
                <th>Memo</th>
                <th class="r" style="width:130px;">Debit</th>
                <th class="r" style="width:130px;">Credit</th>
              </tr>
            </thead>
            <tbody>
              @foreach ($voucher->lines as $line)
                <tr>
                  <td><span class="acc-code">{{ $line->account->code ?? '—' }}</span> — {{ $line->account->name ?? '—' }}</td>
                  <td class="acc-muted">{{ $line->memo ?: '—' }}</td>
                  <td class="r acc-num">{{ (float) $line->debit > 0 ? \App\Support\Money::format((float) $line->debit) : '' }}</td>
                  <td class="r acc-num">{{ (float) $line->credit > 0 ? \App\Support\Money::format((float) $line->credit) : '' }}</td>
                </tr>
              @endforeach
            </tbody>
          </table>
        </div>
      </div>
    @empty
      <div class="acc-empty">No vouchers on {{ \Carbon\Carbon::parse($date)->format('d M Y') }}.</div>
    @endforelse

    @if ($vouchers->count() > 0)
      <div style="display:flex;justify-content:space-between;border-top:2px solid #17355c;padding-top:8px;font-weight:800;color:#17355c;font-size:13.5px;">
        <span>Day total ({{ $vouchers->count() }} {{ \Illuminate\Support\Str::plural('voucher', $vouchers->count()) }})</span>
        <span>{{ \App\Support\Money::format($total) }}</span>
      </div>
    @endif
  </div>
@endsection
