@extends('layouts.admin')
@section('title', 'Expenses — Accounts — Universe Tech Admin')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/accounts.css') }}">
@endpush

@section('content')
  <div class="db-page-head">
    <div>
      <h1>Expenses</h1>
      <p>Record a daily expense in one step — it posts a payment voucher: <b>Dr</b> expense account, <b>Cr</b> cash / bank account.</p>
    </div>
    <div class="acc-head-actions">
      <a class="btn btn-ghost btn-sm" href="{{ route('admin.accounts.vouchers') }}">All Vouchers</a>
      <a class="btn btn-ghost btn-sm" href="{{ route('admin.accounts.cash-bank') }}">Cash &amp; Bank Book</a>
    </div>
  </div>

  <div class="acc-summary-grid">
    <div class="acc-summary"><span class="k">Expenses this month</span><span class="v red">{{ \App\Support\Money::format($monthTotal) }}</span><span class="s">All expense accounts · {{ \App\Support\Clock::now()->format('M Y') }}</span></div>
    <div class="acc-summary"><span class="k">Selected range</span><span class="v red">{{ \App\Support\Money::format($rangeTotal) }}</span><span class="s">{{ \Carbon\Carbon::parse($from)->format('d M Y') }} – {{ \Carbon\Carbon::parse($to)->format('d M Y') }}</span></div>
    <div class="acc-summary"><span class="k">Expense vouchers in range</span><span class="v">{{ $expenses->total() }}</span><span class="s">Payment vouchers touching expense accounts</span></div>
    <div class="acc-summary"><span class="k">Expense accounts</span><span class="v">{{ $expenseAccounts->count() }}</span><span class="s">Pick one in the quick form</span></div>
  </div>

  <div class="acc-form-grid">
    <section class="db-panel">
      <div class="db-panel-head"><h2>Record an Expense</h2></div>
      <div class="db-panel-body">
        @if ($expenseAccounts->isEmpty() || $payFrom->isEmpty())
          <div class="acc-warn-box">Add an active expense account and a cash/bank account in the <a href="{{ route('admin.accounts.accounts') }}">Chart of Accounts</a> first.</div>
        @else
          <form method="post" action="{{ route('admin.accounts.expenses.store') }}" style="display:grid;gap:12px;">
            @csrf
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;">
              <label>Date *
                <input class="input" type="date" name="date" required value="{{ old('date', $today) }}" style="margin-top:4px;">
              </label>
              <label>Amount *
                <input class="input" type="number" name="amount" required step="0.01" min="0.01" value="{{ old('amount') }}" placeholder="0.00" style="margin-top:4px;">
              </label>
            </div>
            <label>Expense account * <span class="acc-muted">(what was it spent on?)</span>
              <select class="select" name="account_id" required style="margin-top:4px;">
                <option value="">— Select expense account —</option>
                @foreach ($expenseAccounts as $acc)
                  <option value="{{ $acc->id }}" @selected((int) old('account_id') === $acc->id)>{{ $acc->code }} — {{ $acc->name }}</option>
                @endforeach
              </select>
            </label>
            <label>Paid from * <span class="acc-muted">(cash or bank)</span>
              <select class="select" name="paid_from" required style="margin-top:4px;">
                @foreach ($payFrom as $acc)
                  <option value="{{ $acc->id }}" @selected((int) old('paid_from', $payFrom->first()->id) === $acc->id)>{{ $acc->code }} — {{ $acc->name }} ({{ $acc->is_cash ? 'Cash' : 'Bank' }})</option>
                @endforeach
              </select>
            </label>
            <label>Branch / Hub <span class="acc-muted">(optional — feeds branch P&amp;L)</span>
              <select class="select" name="branch_id" style="margin-top:4px;">
                <option value="">— Company-wide (no branch) —</option>
                @foreach ($branches as $br)
                  <option value="{{ $br->id }}" @selected((int) old('branch_id') === $br->id)>{{ $br->name }} ({{ $br->code }})</option>
                @endforeach
              </select>
            </label>
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;">
              <label>Reference
                <input class="input" type="text" name="reference" maxlength="80" value="{{ old('reference') }}" placeholder="Receipt / bill no" style="margin-top:4px;">
              </label>
              <label>Note
                <input class="input" type="text" name="note" maxlength="250" value="{{ old('note') }}" placeholder="Short description" style="margin-top:4px;">
              </label>
            </div>
            <div class="acc-actions">
              <button class="btn btn-orange" type="submit">Record Expense</button>
            </div>
          </form>
        @endif
      </div>
    </section>

    <section class="db-panel">
      <div class="db-panel-head">
        <h2>Expense Vouchers</h2>
        <a class="btn btn-ghost btn-sm" href="{{ route('admin.accounts.vouchers.create', ['type' => 'payment']) }}">+ Payment Voucher</a>
      </div>
      <form class="filter-row" method="get" action="{{ route('admin.accounts.expenses') }}" style="flex-wrap:wrap;">
        <select class="select" name="account" style="max-width:190px;">
          <option value="">All expense accounts</option>
          @foreach ($expenseAccounts as $acc)
            <option value="{{ $acc->id }}" @selected($accountId === $acc->id)>{{ $acc->code }} — {{ $acc->name }}</option>
          @endforeach
        </select>
        <select class="select" name="branch" style="max-width:170px;">
          <option value="">Any branch / hub</option>
          @foreach ($branches as $br)
            <option value="{{ $br->id }}" @selected($branchId === $br->id)>{{ $br->name }}</option>
          @endforeach
        </select>
        <input class="input" type="date" name="from" value="{{ $from }}" style="max-width:150px;">
        <input class="input" type="date" name="to" value="{{ $to }}" style="max-width:150px;">
        <button class="btn btn-sm" type="submit">Apply</button>
      </form>
      <div class="db-table-wrap">
        <table class="db-table">
          <thead>
            <tr>
              <th>Date</th>
              <th>Voucher</th>
              <th>Expense</th>
              <th>Paid from</th>
              <th>Branch</th>
              <th class="acc-num">Amount</th>
            </tr>
          </thead>
          <tbody>
            @forelse ($expenses as $voucher)
              @php
                $debitLine = $voucher->lines->first(fn ($l) => (float) $l->debit > 0 && $l->account && $l->account->type === 'expense');
                $creditLine = $voucher->lines->first(fn ($l) => (float) $l->credit > 0);
              @endphp
              <tr>
                <td style="white-space:nowrap;">{{ $voucher->date?->format('d M Y') }}</td>
                <td>
                  <a href="{{ route('admin.accounts.vouchers.show', $voucher) }}"><span class="acc-code">{{ $voucher->voucher_no }}</span></a>
                  @if ($voucher->status === 'void')<span class="pill danger" style="margin-left:3px;">Void</span>@endif
                </td>
                <td>
                  {{ $debitLine->account->name ?? '—' }}
                  <span class="acc-sub">{{ \Illuminate\Support\Str::limit($voucher->narration, 60) }}@if ($voucher->reference) · Ref: {{ $voucher->reference }}@endif</span>
                </td>
                <td>{{ $creditLine->account->name ?? '—' }}</td>
                <td>{{ $voucher->branch?->name ?? '—' }}</td>
                <td class="acc-num"><b>{{ \App\Support\Money::format((float) $voucher->total_amount) }}</b></td>
              </tr>
            @empty
              <tr><td colspan="6" class="acc-empty">No expenses in this period — record one with the form.</td></tr>
            @endforelse
          </tbody>
        </table>
      </div>
    </section>
  </div>

  <div style="margin-top:14px;">
    @include('partials.pagination', ['paginator' => $expenses])
  </div>
@endsection
