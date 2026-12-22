@extends('layouts.admin')
@section('title', 'Branch Expenses — Universe Tech Admin')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/branches.css') }}">
@endpush

@php
    $money = fn ($v) => \App\Support\Money::format((float) $v);
    $canManage = (bool) auth('admin')->user()?->role?->hasPermission('branch.manage');
@endphp

@section('content')
  <div class="db-page-head">
    <div>
      <h1>Branch Expenses</h1>
      <p>Branch &amp; hub expenses — every entry posts a payment voucher tagged to the branch (<b>Dr</b> expense account, <b>Cr</b> cash / bank) and flows straight into Branch Profit &amp; Loss.</p>
    </div>
    <div class="br-head-actions">
      <a class="btn btn-ghost btn-sm" href="{{ route('admin.branches.reports.pl') }}">Branch P&amp;L</a>
      <a class="btn btn-ghost btn-sm" href="{{ route('admin.accounts.expenses') }}">All Expenses (Accounts)</a>
      <a class="btn btn-ghost btn-sm" href="{{ route('admin.accounts.vouchers', ['type' => 'payment']) }}">Payment Vouchers</a>
    </div>
  </div>

  <div class="br-facts">
    <div class="br-fact"><span class="k">Branch expenses this month</span><span class="v red">{{ $money($monthTotal) }}</span><span class="s">{{ \App\Support\Clock::now()->format('M Y') }}{{ $branchId ? ' · selected branch' : ' · all branches' }}</span></div>
    <div class="br-fact"><span class="k">Selected range</span><span class="v red">{{ $money($rangeTotal) }}</span><span class="s">{{ \Carbon\Carbon::parse($from)->format('d M Y') }} – {{ \Carbon\Carbon::parse($to)->format('d M Y') }}</span></div>
    <div class="br-fact"><span class="k">Expense vouchers shown</span><span class="v">{{ $expenses->total() }}</span><span class="s">branch-tagged payment vouchers</span></div>
    <div class="br-fact"><span class="k">Locations</span><span class="v">{{ $branches->count() }}</span><span class="s">branches + vendor hubs</span></div>
  </div>

  @if ($canManage)
    <section class="db-panel" style="margin-bottom:16px;">
      <div class="db-panel-head"><h2>Record a Branch Expense</h2></div>
      <div class="db-panel-body">
        @if ($expenseAccounts->isEmpty() || $payFrom->isEmpty())
          <div class="br-warn">Add an active expense account and a cash / bank account in the <a href="{{ route('admin.accounts.accounts') }}">Chart of Accounts</a> first.</div>
        @else
          <form method="post" action="{{ route('admin.branches.expenses.store') }}" style="display:grid;gap:12px;">
            @csrf
            <div style="display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:12px;">
              <label>Date *
                <input class="input" type="date" name="date" required value="{{ old('date', $today) }}" style="margin-top:4px;">
              </label>
              <label>Branch / Hub *
                <select class="select" name="branch_id" required style="margin-top:4px;">
                  <option value="">— Select branch —</option>
                  @foreach ($branches as $br)
                    <option value="{{ $br->id }}" @selected((int) old('branch_id', $branchId) === $br->id)>{{ $br->name }} ({{ $br->typeLabel() }})</option>
                  @endforeach
                </select>
              </label>
              <label>Expense account * <span class="br-muted">(what was it spent on?)</span>
                <select class="select" name="account_id" required style="margin-top:4px;">
                  <option value="">— Select expense account —</option>
                  @foreach ($expenseAccounts as $acc)
                    <option value="{{ $acc->id }}" @selected((int) old('account_id', $accountId) === $acc->id)>{{ $acc->code }} — {{ $acc->name }}</option>
                  @endforeach
                </select>
              </label>
              <label>Amount *
                <input class="input" type="number" name="amount" required step="0.01" min="0.01" value="{{ old('amount') }}" placeholder="0.00" style="margin-top:4px;">
              </label>
            </div>
            <div style="display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:12px;">
              <label>Paid from * <span class="br-muted">(cash or bank)</span>
                <select class="select" name="paid_from" required style="margin-top:4px;">
                  @foreach ($payFrom as $acc)
                    <option value="{{ $acc->id }}" @selected((int) old('paid_from', $payFrom->first()->id) === $acc->id)>{{ $acc->code }} — {{ $acc->name }} ({{ $acc->is_cash ? 'Cash' : 'Bank' }})</option>
                  @endforeach
                </select>
              </label>
              <label>Reference
                <input class="input" type="text" name="reference" maxlength="80" value="{{ old('reference') }}" placeholder="Receipt / bill no" style="margin-top:4px;">
              </label>
              <label style="grid-column:span 2;">Note
                <input class="input" type="text" name="note" maxlength="250" value="{{ old('note') }}" placeholder="Short description — e.g. Uttara branch November rent" style="margin-top:4px;">
              </label>
            </div>
            <div>
              <button class="btn btn-orange" type="submit">Record Branch Expense</button>
            </div>
          </form>
        @endif
      </div>
    </section>
  @endif

  <section class="db-panel">
    <div class="db-panel-head">
      <h2>Branch Expense Vouchers</h2>
    </div>
    <form class="filter-row" method="get" action="{{ route('admin.branches.expenses') }}" style="flex-wrap:wrap;">
      <select class="select" name="branch" style="max-width:200px;" aria-label="Branch">
        <option value="">All branches &amp; hubs</option>
        @foreach ($branches as $br)
          <option value="{{ $br->id }}" @selected($branchId === $br->id)>{{ $br->name }}</option>
        @endforeach
      </select>
      <select class="select" name="account" style="max-width:200px;" aria-label="Expense account">
        <option value="">All expense accounts</option>
        @foreach ($expenseAccounts as $acc)
          <option value="{{ $acc->id }}" @selected($accountId === $acc->id)>{{ $acc->code }} — {{ $acc->name }}</option>
        @endforeach
      </select>
      <input class="input" type="date" name="from" value="{{ $from }}" style="max-width:150px;">
      <input class="input" type="date" name="to" value="{{ $to }}" style="max-width:150px;">
      <button class="btn btn-sm" type="submit">Apply</button>
      @if ($branchId > 0 || $accountId > 0)
        <a class="btn btn-ghost btn-sm" href="{{ route('admin.branches.expenses', ['from' => $from, 'to' => $to]) }}">Reset</a>
      @endif
    </form>
    <div class="db-table-wrap">
      <table class="db-table">
        <thead>
          <tr>
            <th>Date</th>
            <th>Voucher</th>
            <th>Branch / Hub</th>
            <th>Expense</th>
            <th>Paid from</th>
            <th class="br-num">Amount</th>
          </tr>
        </thead>
        <tbody>
          @forelse ($expenses as $voucher)
            @php
              $expLines = $voucher->lines->filter(fn ($l) => $l->account && $l->account->type === 'expense' && (int) $l->account_id !== (int) ($cogsAccountId ?? 0) && ($accountId === 0 || (int) $l->account_id === $accountId));
              $expAmount = round((float) $expLines->sum(fn ($l) => (float) $l->debit - (float) $l->credit), 2);
              $creditLine = $voucher->lines->first(fn ($l) => (float) $l->credit > 0 && $l->account && $l->account->type !== 'expense');
              $isReversal = (bool) $voucher->void_of_id;
            @endphp
            <tr class="{{ $voucher->status === 'void' || $isReversal ? 'br-dim' : '' }}">
              <td style="white-space:nowrap;">{{ $voucher->date?->format('d M Y') }}</td>
              <td>
                <a href="{{ route('admin.accounts.vouchers.show', $voucher) }}"><span class="br-mono">{{ $voucher->voucher_no }}</span></a>
                @if ($voucher->status === 'void')<span class="pill danger" style="margin-left:3px;">Void</span>@endif
                @if ($isReversal)<span class="pill pending" style="margin-left:3px;">Reversal</span>@endif
              </td>
              <td>
                <a href="{{ route('admin.branches.expenses', ['branch' => $voucher->branch_id]) }}">{{ $voucher->branch?->name ?? '—' }}</a>
                <span class="br-sub br-mono">{{ $voucher->branch?->code }}</span>
              </td>
              <td>
                {{ $expLines->map(fn ($l) => $l->account->name)->unique()->implode(', ') ?: '—' }}
                <span class="br-sub">{{ \Illuminate\Support\Str::limit($voucher->narration, 70) }}@if ($voucher->reference) · Ref: {{ $voucher->reference }}@endif</span>
              </td>
              <td>{{ $creditLine?->account?->name ?? '—' }}</td>
              <td class="br-num {{ $expAmount < 0 ? 'br-minus' : '' }}"><b>{{ $money($expAmount) }}</b></td>
            </tr>
          @empty
            <tr><td colspan="6" class="br-empty">No branch-tagged expenses in this period{{ $branchId ? ' for this branch' : '' }} — record one with the form above.</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
    @include('partials.pagination', ['paginator' => $expenses])
  </section>
@endsection
