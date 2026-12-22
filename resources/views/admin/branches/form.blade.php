@extends('layouts.admin')
@section('title', ($warehouse->exists ? 'Edit '.$warehouse->name : 'New Branch / Hub').' — Universe Tech Admin')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/branches.css') }}">
@endpush

@php
    $isHub = $warehouse->exists && $warehouse->isHub();
    $selectedType = old('type', $warehouse->type ?? 'branch');
@endphp

@section('content')
  <a class="back-link" href="{{ route('admin.branches.index') }}">
    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M15 5l-7 7 7 7"/></svg>
    Back to Branches &amp; Hubs
  </a>

  <div class="db-page-head">
    <div>
      <h1>{{ $warehouse->exists ? 'Edit '.($isHub ? 'Hub' : 'Branch') : 'New Branch / Hub' }}</h1>
      <p>
        @if ($warehouse->exists)
          {{ $warehouse->code }} — update details, type and availability.
        @else
          Add a company branch / showroom, or register a vendor hub (a warehouse row linked to one vendor — its stock lives in the warehouse ledger).
        @endif
      </p>
    </div>
    @if ($warehouse->exists)
      <div class="br-head-actions">
        <a class="btn btn-ghost btn-sm" href="{{ route('admin.branches.dashboard', ['branch' => $warehouse->id]) }}">Dashboard</a>
        <a class="btn btn-ghost btn-sm" href="{{ route('admin.branches.stock', ['branch' => $warehouse->id]) }}">Stock</a>
      </div>
    @endif
  </div>

  @if ($isHub)
    <div class="br-warn" style="margin-bottom:14px;">
      This is a vendor hub — the location type and vendor link are locked (hub stock and the online storefront mirror depend on them).
    </div>
  @endif

  <form method="post" action="{{ $warehouse->exists ? route('admin.branches.update', $warehouse) : route('admin.branches.store') }}">
    @csrf
    <div class="br-form-grid">
      <div class="br-stack">
        <section class="db-panel">
          <div class="db-panel-head"><h2>Location Details</h2></div>
          <div class="db-panel-body" style="display:grid;grid-template-columns:1fr 1fr;gap:12px 14px;">
            <label style="grid-column:1/-1;">Name *
              <input class="input" type="text" name="name" required maxlength="120" value="{{ old('name', $warehouse->name) }}" placeholder="e.g. Uttara Branch, Universe Hub — Mirpur" style="margin-top:4px;">
            </label>
            <label>Code *
              <input class="input br-mono" type="text" name="code" required maxlength="30" value="{{ old('code', $warehouse->code) }}" placeholder="WH-DHK-03 / HUB-005" style="margin-top:4px;text-transform:uppercase;" pattern="[A-Za-z0-9][A-Za-z0-9\-_]*">
              <span class="br-hint">Unique short code — capital letters, numbers, dashes (HUB-005 style for hubs).</span>
            </label>
            <label>Type *
              <select class="select" name="type" id="brType" required style="margin-top:4px;" @disabled($isHub)>
                @foreach ($types as $key => $label)
                  <option value="{{ $key }}" @selected($selectedType === $key)>{{ $label }}</option>
                @endforeach
              </select>
              @if ($isHub)<input type="hidden" name="type" value="hub">@endif
            </label>

            <label id="brVendorRow" style="grid-column:1/-1;">Vendor <span class="br-hint" style="display:inline;">(hub only — one hub per vendor)</span>
              <select class="select" name="vendor_id" style="margin-top:4px;" @disabled($isHub)>
                <option value="">— Select vendor —</option>
                @foreach ($vendors as $v)
                  <option value="{{ $v->id }}" @selected((int) old('vendor_id', $warehouse->vendor_id) === $v->id)>{{ $v->shop_name }} · {{ $v->status }} · {{ collect([$v->city, $v->area])->filter()->implode(', ') }}</option>
                @endforeach
              </select>
              @if ($isHub)<input type="hidden" name="vendor_id" value="{{ $warehouse->vendor_id }}">@endif
            </label>

            <label>Division
              <select class="select" name="division" style="margin-top:4px;">
                <option value="">— Select division —</option>
                @foreach ($divisions as $division)
                  <option value="{{ $division }}" @selected(old('division', $warehouse->division) === $division)>{{ $division }}</option>
                @endforeach
              </select>
            </label>
            <label>City
              <input class="input" type="text" name="city" maxlength="80" value="{{ old('city', $warehouse->city) }}" placeholder="e.g. Dhaka" style="margin-top:4px;">
            </label>
            <label>Area / Thana
              <input class="input" type="text" name="area" maxlength="100" value="{{ old('area', $warehouse->area) }}" placeholder="e.g. Uttara" style="margin-top:4px;">
            </label>
            <label>Phone
              <input class="input" type="text" name="phone" maxlength="30" value="{{ old('phone', $warehouse->phone) }}" placeholder="01XXXXXXXXX" style="margin-top:4px;">
            </label>
            <label style="grid-column:1/-1;">Street address
              <input class="input" type="text" name="address" maxlength="255" value="{{ old('address', $warehouse->address) }}" placeholder="House, road, landmark" style="margin-top:4px;">
            </label>
          </div>
        </section>
      </div>

      <div class="br-stack">
        <section class="db-panel">
          <div class="db-panel-head"><h2>Management</h2></div>
          <div class="db-panel-body br-stack" style="gap:12px;">
            @if ($isHub)
              <div class="br-hint">A vendor hub's manager is the vendor owner — set automatically when the hub is saved.</div>
            @else
              <label>Manager
                <select class="select" name="manager_id" style="margin-top:4px;">
                  <option value="">— Not assigned —</option>
                  @foreach ($managers as $manager)
                    <option value="{{ $manager->id }}" @selected((int) old('manager_id', $warehouse->manager_id) === $manager->id)>{{ $manager->name }} ({{ $manager->email }})</option>
                  @endforeach
                </select>
              </label>
            @endif
            <input type="hidden" name="is_default" value="0">
            @unless ($isHub)
              <label class="br-check"><input type="checkbox" name="is_default" value="1" @checked(old('is_default', $warehouse->is_default))> Default warehouse</label>
              <span class="br-hint">Only one location is the default (the warehouse new stock documents start from).</span>
            @endunless
            <input type="hidden" name="is_active" value="0">
            <label class="br-check"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $warehouse->is_active ?? true))> Active (available for stock documents &amp; sales)</label>
            <label>Note
              <textarea class="textarea" name="note" rows="4" maxlength="1000" placeholder="Internal note — opening hours, gate code…" style="margin-top:4px;">{{ old('note', $warehouse->note) }}</textarea>
            </label>
            <button class="btn btn-orange btn-block" type="submit">{{ $warehouse->exists ? 'Save Changes' : 'Create Location' }}</button>
          </div>
        </section>
      </div>
    </div>
  </form>
@endsection

@push('scripts')
<script>
  (function () {
    var type = document.getElementById('brType');
    var vendorRow = document.getElementById('brVendorRow');
    if (!type || !vendorRow) return;
    function sync() {
      var isHub = type.value === 'hub';
      vendorRow.style.display = isHub ? '' : 'none';
    }
    type.addEventListener('change', sync);
    sync();
  })();
</script>
@endpush
