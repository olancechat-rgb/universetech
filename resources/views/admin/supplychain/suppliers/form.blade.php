@extends('layouts.admin')
@section('title', ($supplier->exists ? 'Edit '.$supplier->name : 'New Supplier').' — Universe Tech Admin')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/supplychain.css') }}">
@endpush

@section('content')
  <a class="back-link" href="{{ $supplier->exists ? route('admin.supplychain.suppliers.show', $supplier) : route('admin.supplychain.suppliers') }}">
    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M15 5l-7 7 7 7"/></svg>
    Back to {{ $supplier->exists ? $supplier->name : 'Supplier Directory' }}
  </a>

  <div class="db-page-head">
    <div>
      <h1>{{ $supplier->exists ? 'Edit Supplier' : 'New Supplier' }}</h1>
      <p>@if ($supplier->exists){{ $supplier->name }}@else Add a company or person you buy stock from @endif</p>
    </div>
    @if ($supplier->exists)
      <div class="sc-head-actions">
        <a class="btn btn-ghost btn-sm" href="{{ route('admin.supplychain.suppliers.show', $supplier) }}">View Statement</a>
      </div>
    @endif
  </div>

  <form method="post" action="{{ $supplier->exists ? route('admin.supplychain.suppliers.update', $supplier) : route('admin.supplychain.suppliers.store') }}">
    @csrf
    <div class="sc-form-grid">
      <div class="sc-stack">
        <section class="db-panel">
          <div class="db-panel-head"><h2>Supplier details</h2></div>
          <div class="db-panel-body" style="display:grid;grid-template-columns:1fr 1fr;gap:12px 14px;">
            <label style="grid-column:1/-1;">Name *<input class="input" type="text" name="name" required maxlength="150" value="{{ old('name', $supplier->name) }}" placeholder="e.g. Smart Technologies Ltd" style="margin-top:4px;"></label>
            <label>Contact person<input class="input" type="text" name="contact_person" maxlength="120" value="{{ old('contact_person', $supplier->contact_person) }}" style="margin-top:4px;"></label>
            <label>Phone<input class="input" type="text" name="phone" maxlength="30" value="{{ old('phone', $supplier->phone) }}" placeholder="01XXXXXXXXX" style="margin-top:4px;"></label>
            <label>Email<input class="input" type="email" name="email" maxlength="150" value="{{ old('email', $supplier->email) }}" style="margin-top:4px;"></label>
            <label>Country<input class="input" type="text" name="country" maxlength="80" value="{{ old('country', $supplier->country) }}" placeholder="e.g. China, Bangladesh" style="margin-top:4px;"></label>
            <label style="grid-column:1/-1;">Address<input class="input" type="text" name="address" maxlength="255" value="{{ old('address', $supplier->address) }}" style="margin-top:4px;"></label>
            <label>Bank account<input class="input" type="text" name="bank_account" maxlength="120" value="{{ old('bank_account', $supplier->bank_account) }}" placeholder="Bank · account name · number" style="margin-top:4px;"></label>
            <label>Mobile wallet<input class="input" type="text" name="mobile_wallet" maxlength="40" value="{{ old('mobile_wallet', $supplier->mobile_wallet) }}" placeholder="bKash / Nagad number" style="margin-top:4px;"></label>
          </div>
        </section>
      </div>

      <div class="sc-stack">
        <section class="db-panel">
          <div class="db-panel-head"><h2>Credit terms &amp; status</h2></div>
          <div class="db-panel-body sc-stack">
            <label>Payment terms (days)
              <input class="input" type="number" name="payment_terms_days" min="0" max="365" step="1" value="{{ old('payment_terms_days', $supplier->payment_terms_days ?? 0) }}" style="margin-top:4px;">
              <span class="sc-hint">Days after the bill date the payment is due — e.g. 30 makes a bill dated today due in 30 days.</span>
            </label>
            <label>Currency
              <input class="input" type="text" name="currency" maxlength="8" value="{{ old('currency', $supplier->currency ?? 'BDT') }}" style="margin-top:4px;">
              <span class="sc-hint">Reference currency for this supplier's price list (all amounts in the system are recorded in {{ \App\Support\Money::code() }}).</span>
            </label>
            <label>Opening balance ({{ \App\Support\Money::symbol() }})
              <input class="input" type="number" name="opening_balance" step="0.01" value="{{ old('opening_balance', $supplier->opening_balance ?? 0) }}" style="margin-top:4px;">
              <span class="sc-hint">What you already owed this supplier before using this system (negative = advance paid).</span>
            </label>
            <input type="hidden" name="is_active" value="0">
            <label class="sc-check"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $supplier->is_active ?? true))> Active (available on new purchase orders &amp; bills)</label>
            <label>Note
              <textarea class="textarea" name="note" rows="3" maxlength="1000" placeholder="Internal note — delivery habits, quality, contact hours…" style="margin-top:4px;">{{ old('note', $supplier->note) }}</textarea>
            </label>
            <button class="btn btn-orange btn-block" type="submit">{{ $supplier->exists ? 'Save Changes' : 'Add Supplier' }}</button>
          </div>
        </section>
      </div>
    </div>
  </form>
@endsection
