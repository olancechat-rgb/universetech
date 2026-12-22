@extends('layouts.admin')
@section('title', $voucher->voucher_no.' — '.$voucher->typeLabel().' — Universe Tech Admin')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/accounts.css') }}">
@endpush

@section('content')
  <div class="no-print">
    <a class="back-link" href="{{ route('admin.accounts.vouchers') }}">
      <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M15 5l-7 7 7 7"/></svg>
      Back to Vouchers
    </a>

    <div class="db-page-head">
      <div>
        <h1>{{ $voucher->voucher_no }} <span class="pill {{ $voucher->statusClass() }}" style="vertical-align:middle;">{{ $voucher->statusLabel() }}</span></h1>
        <p>{{ $voucher->typeLabel() }} · {{ $voucher->date?->format('d M Y') }} · {{ $voucher->sourceLabel() }} entry · {{ \App\Support\Money::format((float) $voucher->total_amount) }}</p>
      </div>
      <div class="acc-head-actions">
        <button class="btn btn-ghost btn-sm" type="button" onclick="window.print()">Print Voucher</button>
        <a class="btn btn-ghost btn-sm" href="{{ route('admin.accounts.vouchers.create') }}">+ New Voucher</a>
      </div>
    </div>
  </div>

  @if ($voucher->status === 'void')
    <div class="acc-warn-box no-print">
      This voucher was voided on {{ $voucher->voided_at?->format('d M Y, h:i A') }}.
      @if ($voucher->reversal->first())
        Reversal voucher:
        <a href="{{ route('admin.accounts.vouchers.show', $voucher->reversal->first()) }}"><b>{{ $voucher->reversal->first()->voucher_no }}</b></a>.
      @endif
    </div>
  @elseif ($voucher->void_of_id && $voucher->voidOf)
    <div class="acc-warn-box no-print">
      This is a reversal of
      <a href="{{ route('admin.accounts.vouchers.show', $voucher->voidOf) }}"><b>{{ $voucher->voidOf->voucher_no }}</b></a>
      ({{ $voucher->voidOf->date?->format('d M Y') }}). It cancels the original voucher; nothing was deleted.
    </div>
  @endif

  <div class="acc-sheet">
    <div class="acc-sheet-head">
      <div class="acc-sheet-brand">
        {{ \App\Models\Setting::get('site_name', 'Universe Tech') }}
        <small>{{ \App\Models\Setting::get('hotline') ? 'Hotline: '.\App\Models\Setting::get('hotline') : 'Accounts Department' }}</small>
      </div>
      <div class="acc-sheet-title">
        <div class="t">{{ $voucher->typeLabel() }}</div>
        <div class="no">{{ $voucher->voucher_no }}</div>
      </div>
    </div>

    <div class="acc-meta-grid">
      <div><span class="k">Date</span><span class="v">{{ $voucher->date?->format('d M Y') }}</span></div>
      <div><span class="k">Status</span><span class="v">{{ $voucher->statusLabel() }}{{ $voucher->voided_at ? ' — '.$voucher->voided_at->format('d M Y') : '' }}</span></div>
      <div><span class="k">Reference</span><span class="v">{{ $voucher->reference ?: '—' }}</span></div>
      <div><span class="k">Source</span><span class="v">{{ $voucher->sourceLabel() }}</span></div>
      <div><span class="k">Branch</span><span class="v">{{ $voucher->branch?->name ?? '—' }}{{ $voucher->branch ? ' ('.$voucher->branch->code.')' : '' }}</span></div>
      <div><span class="k">Prepared by</span><span class="v">{{ $voucher->creator->name ?? 'System' }}</span></div>
      <div><span class="k">Posted at</span><span class="v">{{ $voucher->posted_at ? \App\Support\Clock::display($voucher->posted_at, 'd M Y, h:i A') : '—' }}</span></div>
    </div>

    <p style="margin:0 0 12px;font-size:13.5px;"><span class="acc-muted">Narration:</span> <b>{{ $voucher->narration }}</b></p>

    <div class="db-table-wrap">
      <table class="acc-report-table">
        <thead>
          <tr>
            <th style="width:34px;">#</th>
            <th>Account</th>
            <th>Memo</th>
            <th class="r" style="width:130px;">Debit</th>
            <th class="r" style="width:130px;">Credit</th>
          </tr>
        </thead>
        <tbody>
          @foreach ($voucher->lines as $i => $line)
            <tr>
              <td class="acc-muted">{{ $i + 1 }}</td>
              <td>
                <span class="acc-code">{{ $line->account->code ?? '—' }}</span> — {{ $line->account->name ?? 'Account removed' }}
                @if ($line->party_type)<span class="acc-sub">Party: {{ \App\Models\VoucherLine::PARTY_TYPES[$line->party_type] ?? $line->party_type }} #{{ $line->party_id }}</span>@endif
              </td>
              <td class="acc-muted">{{ $line->memo ?: '—' }}</td>
              <td class="r acc-num">{{ (float) $line->debit > 0 ? \App\Support\Money::format((float) $line->debit) : '' }}</td>
              <td class="r acc-num">{{ (float) $line->credit > 0 ? \App\Support\Money::format((float) $line->credit) : '' }}</td>
            </tr>
          @endforeach
          <tr class="total-row">
            <td></td>
            <td colspan="2">Total</td>
            <td class="r acc-num">{{ \App\Support\Money::format((float) $voucher->lines->sum('debit')) }}</td>
            <td class="r acc-num">{{ \App\Support\Money::format((float) $voucher->lines->sum('credit')) }}</td>
          </tr>
        </tbody>
      </table>
    </div>

    <div style="display:grid;grid-template-columns:repeat(3,1fr);gap:24px;margin-top:46px;font-size:12px;color:#69707c;">
      <div style="border-top:1px solid #98a1ad;padding-top:6px;text-align:center;">Prepared by</div>
      <div style="border-top:1px solid #98a1ad;padding-top:6px;text-align:center;">Checked by</div>
      <div style="border-top:1px solid #98a1ad;padding-top:6px;text-align:center;">Approved by</div>
    </div>
  </div>

  @if ($voucher->status !== 'void' && ! $voucher->void_of_id)
    <section class="db-panel no-print" style="max-width:980px;margin:16px auto 0;">
      <div class="db-panel-head"><h2>Void this Voucher</h2></div>
      <div class="db-panel-body">
        <p style="margin:0 0 10px;font-size:13px;color:#69707c;">Voiding never deletes anything — it posts a reversal voucher with debit and credit swapped, dated today. Use it for mistakes.</p>
        <form method="post" action="{{ route('admin.accounts.vouchers.void', $voucher) }}" style="display:flex;gap:8px;flex-wrap:wrap;align-items:center;" onsubmit="return confirm('Void {{ $voucher->voucher_no }} and post a reversal voucher?');">
          @csrf
          <input class="input" type="text" name="reason" maxlength="200" placeholder="Reason (optional) — e.g. wrong account" style="max-width:360px;">
          <button class="btn btn-sm" type="submit" style="background:#b03a2e;border-color:#b03a2e;color:#fff;">Void Voucher</button>
        </form>
      </div>
    </section>
  @endif
@endsection
