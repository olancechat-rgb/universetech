@extends('layouts.admin')
@section('title', ($warehouse->exists ? 'Edit '.$warehouse->name : 'New Warehouse').' — Universe Tech Admin')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/inventory.css') }}">
@endpush

@section('content')
  <a class="back-link" href="{{ route('admin.inventory.warehouses') }}">
    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M15 5l-7 7 7 7"/></svg>
    Back to Warehouses
  </a>

  <div class="db-page-head">
    <div>
      <h1>{{ $warehouse->exists ? 'Edit Warehouse' : 'New Warehouse' }}</h1>
      <p>@if ($warehouse->exists){{ $warehouse->code }} — adjust details, manager and availability @else Add a stock location to your warehouse network @endif</p>
    </div>
    @if ($warehouse->exists)
      <div class="inv-head-actions">
        <a class="btn btn-ghost btn-sm" href="{{ route('admin.inventory.stock', ['warehouse' => $warehouse->id]) }}">View Stock</a>
      </div>
    @endif
  </div>

  <form method="post" action="{{ $warehouse->exists ? route('admin.inventory.warehouses.update', $warehouse) : route('admin.inventory.warehouses.store') }}">
    @csrf
    <div class="inv-form-grid">
      <div class="inv-stack">
        <section class="db-panel">
          <div class="db-panel-head"><h2>Warehouse Details</h2></div>
          <div class="db-panel-body" style="display:grid;grid-template-columns:1fr 1fr;gap:12px 14px;">
            <label style="grid-column:1/-1;">Name *<input class="input" type="text" name="name" required maxlength="120" value="{{ old('name', $warehouse->name) }}" placeholder="e.g. Uttara Branch" style="margin-top:4px;"></label>
            <label>Code *<input class="input inv-mono" type="text" name="code" required maxlength="30" value="{{ old('code', $warehouse->code) }}" placeholder="WH-DHK-03" style="margin-top:4px;text-transform:uppercase;" pattern="[A-Za-z0-9][A-Za-z0-9\-_]*">
              <span class="inv-hint">Unique short code — capital letters, numbers, dashes (e.g. WH-DHK-03).</span>
            </label>
            <label>Type *
              <select class="select" name="type" required style="margin-top:4px;">
                @foreach ($types as $key => $label)
                  <option value="{{ $key }}" @selected(old('type', $warehouse->type) === $key)>{{ $label }}</option>
                @endforeach
              </select>
            </label>
            <label>Division
              <select class="select" name="division" style="margin-top:4px;">
                <option value="">— Select division —</option>
                @foreach ($divisions as $division)
                  <option value="{{ $division }}" @selected(old('division', $warehouse->division) === $division)>{{ $division }}</option>
                @endforeach
              </select>
            </label>
            <label>City<input class="input" type="text" name="city" maxlength="80" value="{{ old('city', $warehouse->city) }}" placeholder="e.g. Dhaka" style="margin-top:4px;"></label>
            <label>Area / Thana<input class="input" type="text" name="area" maxlength="100" value="{{ old('area', $warehouse->area) }}" placeholder="e.g. Uttara" style="margin-top:4px;"></label>
            <label>Phone<input class="input" type="text" name="phone" maxlength="30" value="{{ old('phone', $warehouse->phone) }}" placeholder="01XXXXXXXXX" style="margin-top:4px;"></label>
            <label style="grid-column:1/-1;">Street address<input class="input" type="text" name="address" maxlength="255" value="{{ old('address', $warehouse->address) }}" placeholder="House, road, landmark" style="margin-top:4px;"></label>
          </div>
        </section>
      </div>

      <div class="inv-stack">
        <section class="db-panel">
          <div class="db-panel-head"><h2>Management</h2></div>
          <div class="db-panel-body inv-stack">
            <label>Manager
              <select class="select" name="manager_id" style="margin-top:4px;">
                <option value="">— Not assigned —</option>
                @foreach ($managers as $manager)
                  <option value="{{ $manager->id }}" @selected((int) old('manager_id', $warehouse->manager_id) === $manager->id)>{{ $manager->name }} ({{ $manager->email }})</option>
                @endforeach
              </select>
            </label>
            <input type="hidden" name="is_default" value="0">
            <label class="inv-check"><input type="checkbox" name="is_default" value="1" @checked(old('is_default', $warehouse->is_default))> Default warehouse</label>
            <span class="inv-hint">Only one warehouse is the default. Making this one default removes the flag from the current default.</span>
            <input type="hidden" name="is_active" value="0">
            <label class="inv-check"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $warehouse->is_active ?? true))> Active (available for stock documents)</label>
            <label>Note
              <textarea class="textarea" name="note" rows="4" maxlength="1000" placeholder="Internal note — gate code, opening hours…" style="margin-top:4px;">{{ old('note', $warehouse->note) }}</textarea>
            </label>
            <button class="btn btn-orange btn-block" type="submit">{{ $warehouse->exists ? 'Save Changes' : 'Create Warehouse' }}</button>
          </div>
        </section>
      </div>
    </div>
  </form>
@endsection
