@extends('layouts.admin')
@section('title', ($account->exists ? 'Edit '.$account->name : 'New Account').' — Chart of Accounts — Universe Tech Admin')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/accounts.css') }}">
@endpush

@section('content')
  <a class="back-link" href="{{ route('admin.accounts.accounts') }}">
    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M15 5l-7 7 7 7"/></svg>
    Back to Chart of Accounts
  </a>

  <div class="db-page-head">
    <div>
      <h1>{{ $account->exists ? 'Edit Account' : 'New Account' }}</h1>
      <p>@if ($account->exists){{ $account->code }} — {{ $account->typeLabel() }} account @if ($account->is_system)· system account (code, type &amp; flags are locked)@endif @else Add a ledger account to your chart of accounts @endif</p>
    </div>
    @if ($account->exists && $account->is_active)
      <div class="acc-head-actions">
        <a class="btn btn-ghost btn-sm" href="{{ route('admin.accounts.reports.ledger', ['account' => $account->id]) }}">View Ledger</a>
      </div>
    @endif
  </div>

  @if ($errors->any())
    <div class="acc-warn-box">
      @foreach ($errors->all() as $err)
        <div>{{ $err }}</div>
      @endforeach
    </div>
  @endif

  <form method="post" action="{{ $account->exists ? route('admin.accounts.accounts.update', $account) : route('admin.accounts.accounts.store') }}">
    @csrf
    <div class="acc-form-grid">
      <section class="db-panel">
        <div class="db-panel-head"><h2>Account Details</h2></div>
        <div class="db-panel-body" style="display:grid;grid-template-columns:1fr 1fr;gap:12px 14px;">
          <label>Account code *
            @if ($account->is_system)
              <input class="input acc-locked acc-mono" type="text" value="{{ $account->code }}" readonly>
              <span class="acc-sub">System accounts keep their code locked.</span>
            @else
              <input class="input acc-mono" type="text" name="code" required maxlength="20" value="{{ old('code', $account->code) }}" placeholder="e.g. 6400" style="margin-top:4px;text-transform:uppercase;">
              <span class="acc-sub">Unique ledger code — numbers (e.g. 6400) or letters/dashes.</span>
            @endif
          </label>
          <label>Account name *
            <input class="input" type="text" name="name" required maxlength="120" value="{{ old('name', $account->name) }}" placeholder="e.g. Transport Expense" style="margin-top:4px;">
          </label>
          <label>Type *
            @if ($account->is_system)
              <input class="input acc-locked" type="text" value="{{ $account->typeLabel() }}" readonly>
              <span class="acc-sub">Type is locked on system accounts.</span>
            @else
              <select class="select" name="type" required style="margin-top:4px;">
                @foreach ($types as $key => $meta)
                  <option value="{{ $key }}" @selected(old('type', $account->type) === $key)>{{ $meta['single'] }}</option>
                @endforeach
              </select>
              <span class="acc-sub">Assets &amp; expenses grow on debit; liabilities, equity &amp; income on credit.</span>
            @endif
          </label>
          <label>Parent account
            <select class="select" name="parent_id" style="margin-top:4px;">
              <option value="">— None (top level) —</option>
              @foreach ($parents as $parent)
                <option value="{{ $parent->id }}" @selected((int) old('parent_id', $account->parent_id) === $parent->id)>{{ $parent->code }} — {{ $parent->name }}</option>
              @endforeach
            </select>
            <span class="acc-sub">Optional grouping — a parent account only for the tree.</span>
          </label>
        </div>
      </section>

      <div style="display:grid;gap:16px;">
        <section class="db-panel">
          <div class="db-panel-head"><h2>Opening Balance</h2></div>
          <div class="db-panel-body" style="display:grid;grid-template-columns:1fr 1fr;gap:12px 14px;">
            <label>Opening balance
              <input class="input" type="number" name="opening_balance" step="0.01" min="0" value="{{ old('opening_balance', (float) $account->opening_balance) }}" style="margin-top:4px;">
            </label>
            <label>Side
              <select class="select" name="opening_type" style="margin-top:4px;">
                <option value="debit" @selected(old('opening_type', $account->opening_type ?? 'debit') === 'debit')>Debit (Dr)</option>
                <option value="credit" @selected(old('opening_type', $account->opening_type ?? 'debit') === 'credit')>Credit (Cr)</option>
              </select>
            </label>
            <span class="acc-sub" style="grid-column:1/-1;">Opening balances are the starting figures of the books — set them once (e.g. opening cash in hand, capital). They appear in the trial balance before any voucher.</span>
          </div>
        </section>

        <section class="db-panel">
          <div class="db-panel-head"><h2>Flags &amp; Note</h2></div>
          <div class="db-panel-body" style="display:grid;gap:10px;">
            <input type="hidden" name="is_active" value="0">
            <label class="acc-check-row"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $account->is_active) == 1)> Active — usable on new vouchers</label>
            @if (! $account->is_system)
              <input type="hidden" name="is_cash" value="0">
              <label class="acc-check-row"><input type="checkbox" name="is_cash" value="1" @checked(old('is_cash', $account->is_cash) == 1)> Cash account — appears in Cash &amp; Bank book</label>
              <input type="hidden" name="is_bank" value="0">
              <label class="acc-check-row"><input type="checkbox" name="is_bank" value="1" @checked(old('is_bank', $account->is_bank) == 1)> Bank account — appears in Cash &amp; Bank book</label>
            @else
              @if ($account->is_cash || $account->is_bank)
                <span class="acc-sub">Flagged as {{ $account->flagLabel() }} — used by the Cash &amp; Bank book and automatic postings.</span>
              @endif
            @endif
            <label>Note
              <input class="input" type="text" name="note" maxlength="250" value="{{ old('note', $account->note) }}" placeholder="Optional description" style="margin-top:4px;">
            </label>
          </div>
        </section>

        <div class="acc-actions">
          <button class="btn btn-orange" type="submit">{{ $account->exists ? 'Save Changes' : 'Add Account' }}</button>
          <a class="btn btn-ghost" href="{{ route('admin.accounts.accounts') }}">Cancel</a>
        </div>
      </div>
    </div>
  </form>

  @if ($account->exists)
    <form method="post" action="{{ route('admin.accounts.accounts.toggle', $account) }}" style="margin-top:14px;">
      @csrf
      <button class="btn btn-ghost btn-sm" type="submit">{{ $account->is_active ? 'Deactivate Account' : 'Activate Account' }}</button>
      <span class="acc-sub" style="display:inline;margin-left:8px;">Inactive accounts stay in reports but cannot take new voucher lines.</span>
    </form>
  @endif
@endsection
