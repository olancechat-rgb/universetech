@extends('layouts.admin')
@section('title', ($supplier->exists ? 'Edit '.$supplier->name : 'New Supplier').' — Universe Tech Admin')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/inventory.css') }}">
@endpush

@section('content')
  <a class="back-link" href="{{ route('admin.inventory.suppliers') }}">
    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M15 5l-7 7 7 7"/></svg>
    Back to Suppliers
  </a>

  <div class="db-page-head">
    <div>
      <h1>{{ $supplier->exists ? 'Edit Supplier' : 'New Supplier' }}</h1>
      <p>@if ($supplier->exists){{ $supplier->name }} @else Add a company or person you buy stock from @endif</p>
    </div>
  </div>

  <form method="post" action="{{ $supplier->exists ? route('admin.inventory.suppliers.update', $supplier) : route('admin.inventory.suppliers.store') }}">
    @csrf
    <div class="inv-form-grid">
      <div class="inv-stack">
        <section class="db-panel">
          <div class="db-panel-head"><h2>Supplier details</h2></div>
          <div class="db-panel-body" style="display:grid;grid-template-columns:1fr 1fr;gap:12px 14px;">
            <label style="grid-column:1/-1;">Name *<input class="input" type="text" name="name" required maxlength="150" value="{{ old('name', $supplier->name) }}" placeholder="e.g. Smart Technologies Ltd" style="margin-top:4px;"></label>
            <label>Contact person<input class="input" type="text" name="contact_person" maxlength="120" value="{{ old('contact_person', $supplier->contact_person) }}" style="margin-top:4px;"></label>
            <label>Phone<input class="input" type="text" name="phone" maxlength="30" value="{{ old('phone', $supplier->phone) }}" placeholder="01XXXXXXXXX" style="margin-top:4px;"></label>
            <label>Email<input class="input" type="email" name="email" maxlength="150" value="{{ old('email', $supplier->email) }}" style="margin-top:4px;"></label>
            <label>Opening balance ({{ \App\Support\Money::symbol() }})<input class="input" type="number" name="opening_balance" step="0.01" value="{{ old('opening_balance', $supplier->opening_balance ?? 0) }}" style="margin-top:4px;">
              <span class="inv-hint">What you already owed this supplier before using purchase orders (negative = advance paid).</span>
            </label>
            <label style="grid-column:1/-1;">Address<input class="input" type="text" name="address" maxlength="255" value="{{ old('address', $supplier->address) }}" style="margin-top:4px;"></label>
          </div>
        </section>
      </div>

      <div class="inv-stack">
        <section class="db-panel">
          <div class="db-panel-head"><h2>Status &amp; note</h2></div>
          <div class="db-panel-body inv-stack">
            <input type="hidden" name="is_active" value="0">
            <label class="inv-check"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $supplier->is_active ?? true))> Active (available on new purchase orders)</label>
            <label>Note
              <textarea class="textarea" name="note" rows="4" maxlength="1000" placeholder="Internal note — payment terms, lead time…" style="margin-top:4px;">{{ old('note', $supplier->note) }}</textarea>
            </label>
            <button class="btn btn-orange btn-block" type="submit">{{ $supplier->exists ? 'Save Changes' : 'Add Supplier' }}</button>
          </div>
        </section>
      </div>
    </div>
  </form>
@endsection
