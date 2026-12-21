@extends('layouts.dashboard', ['dashSection' => 'account'])
@section('title', 'Saved Addresses — Universe Tech')

@push('styles')
<style>
    /* ---- page-specific: addresses ---- */
    .addr-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 16px; }
    .addr-card { background: #fff; border: 1px solid #e4e7ec; border-radius: 12px; padding: 18px; display: flex; flex-direction: column; gap: 10px; box-shadow: 0 1px 2px rgba(15,21,29,.05); position: relative; }
    .addr-card.is-default { border-color: #1e8e3e; box-shadow: 0 0 0 1px #1e8e3e inset; }
    .addr-head { display: flex; align-items: center; gap: 10px; }
    .addr-head svg { color: #d5541a; flex: none; }
    .addr-head b { font-size: 15.5px; }
    .addr-type { margin-left: auto; }
    .addr-body { font-size: 13.5px; color: #454c56; line-height: 1.65; margin: 0; }
    .addr-body b { color: #232a33; }
    .addr-phone { font-size: 13px; color: #69707c; display: flex; align-items: center; gap: 6px; }
    .addr-actions { display: flex; gap: 8px; margin-top: auto; padding-top: 6px; flex-wrap: wrap; }
    .addr-actions .btn { flex: 1; }
    @media (max-width: 992px) { .addr-grid { grid-template-columns: repeat(2, 1fr); } }
    @media (max-width: 576px) { .addr-grid { grid-template-columns: 1fr; } }
</style>
@endpush

@section('content')
  <div class="db-page-head">
    <div>
      <h1>Saved Addresses</h1>
      <p>Default delivery address is used to pre-fill checkout</p>
    </div>
  </div>

  @if ($addresses->isEmpty())
    <section class="db-panel">
      <div class="db-panel-body" style="text-align:center;padding:42px 20px;">
        <div style="font-size:36px;margin-bottom:10px;">📍</div>
        <p style="margin:0;font-weight:700;font-size:15px;">No saved addresses</p>
        <p style="color:#69707c;font-size:13.5px;margin:6px 0 14px;">Add one below — the first address automatically becomes your default.</p>
      </div>
    </section>
  @else
    <div class="addr-grid">
      @foreach ($addresses as $address)
        <div class="addr-card {{ $address->is_default ? 'is-default' : '' }}">
          <div class="addr-head">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><path d="M12 21s7-6.1 7-11a7 7 0 1 0-14 0c0 4.9 7 11 7 11z"/><circle cx="12" cy="10" r="2.5"/></svg>
            <b>{{ $address->label ?: 'Address' }}</b>
            <span class="addr-type">{!! $address->is_default ? '<span class="pill success">Default</span>' : '<span class="pill muted">Saved</span>' !!}</span>
          </div>
          <p class="addr-body">
            <b>{{ $address->receiver_name }}</b><br>
            {{ $address->street }}@if($address->area), {{ $address->area }}@endif<br>
            {{ $address->city }}, {{ $address->division }}@if($address->postcode) {{ $address->postcode }}@endif
            @if($address->landmark)<br>Landmark: {{ $address->landmark }}@endif
          </p>
          <div class="addr-phone">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round"><path d="M22 16.9v3a2 2 0 0 1-2.2 2 19.8 19.8 0 0 1-8.6-3.1 19.5 19.5 0 0 1-6-6A19.8 19.8 0 0 1 2.1 4.2 2 2 0 0 1 4.1 2h3a2 2 0 0 1 2 1.7c.1 1 .4 2 .7 2.9a2 2 0 0 1-.5 2.1L8 10a16 16 0 0 0 6 6l1.3-1.3a2 2 0 0 1 2.1-.5c.9.3 1.9.6 2.9.7a2 2 0 0 1 1.7 2z"/></svg>
            {{ $address->phone }}
          </div>
          <div class="addr-actions">
            @unless ($address->is_default)
              <form method="post" action="{{ route('account.addresses.default', $address) }}">
                @csrf
                <button class="btn btn-sm btn-ghost" type="submit">Make Default</button>
              </form>
            @endunless
            <form method="post" action="{{ route('account.addresses.delete', $address) }}" onsubmit="return confirm('Remove this address?');">
              @csrf
              <button class="btn btn-sm btn-ghost" type="submit" style="color:var(--red);">Delete</button>
            </form>
          </div>
        </div>
      @endforeach
    </div>
  @endif

  <!-- ==== add / edit address ==== -->
  <section class="db-panel" style="margin-top:18px;">
    <div class="db-panel-head">
      <h2>Add a New Address</h2>
      <span class="pill muted">Used at checkout</span>
    </div>
    <div class="db-panel-body">
      @if ($errors->any())
        <div class="alert alert-error" style="margin-bottom:12px;">@foreach ($errors->all() as $err)<div>{{ $err }}</div>@endforeach</div>
      @endif
      <form action="{{ route('account.addresses.store') }}" method="post">
        @csrf
        <div class="two-panel" style="display:grid;grid-template-columns:1fr 1fr;gap:14px;">
          <div class="fg">
            <label for="adLabel">Label</label>
            <input class="input" id="adLabel" type="text" name="label" value="{{ old('label') }}" placeholder="Home, Office, Bari…">
          </div>
          <div class="fg">
            <label for="adReceiver">Receiver Name <span class="req">*</span></label>
            <input class="input" id="adReceiver" type="text" name="receiver_name" value="{{ old('receiver_name', auth('web')->user()->name) }}" required>
          </div>
          <div class="fg">
            <label for="adPhone">Phone <span class="req">*</span></label>
            <input class="input" id="adPhone" type="tel" name="phone" value="{{ old('phone', auth('web')->user()->phone) }}" inputmode="tel" required>
          </div>
          <div class="fg">
            <label for="adDivision">Division <span class="req">*</span></label>
            <select class="select" id="adDivision" name="division" required>
              @foreach (['Dhaka', 'Chattogram', 'Sylhet', 'Khulna', 'Rajshahi', 'Barishal', 'Rangpur', 'Mymensingh'] as $division)
                <option value="{{ $division }}" {{ old('division', 'Dhaka') === $division ? 'selected' : '' }}>{{ $division }}</option>
              @endforeach
            </select>
          </div>
          <div class="fg">
            <label for="adCity">City / District <span class="req">*</span></label>
            <input class="input" id="adCity" type="text" name="city" value="{{ old('city') }}" placeholder="e.g. Dhaka, Cumilla" required>
          </div>
          <div class="fg">
            <label for="adArea">Area / Thana</label>
            <input class="input" id="adArea" type="text" name="area" value="{{ old('area') }}" placeholder="e.g. Banani, Zindabazar">
          </div>
          <div class="fg" style="grid-column:1/-1;">
            <label for="adStreet">Street / House Details <span class="req">*</span></label>
            <input class="input" id="adStreet" type="text" name="street" value="{{ old('street') }}" placeholder="House 34, Road 11, Block C" required>
          </div>
          <div class="fg">
            <label for="adLandmark">Landmark</label>
            <input class="input" id="adLandmark" type="text" name="landmark" value="{{ old('landmark') }}" placeholder="Near…">
          </div>
          <div class="fg">
            <label for="adPostcode">Postcode</label>
            <input class="input" id="adPostcode" type="text" name="postcode" value="{{ old('postcode') }}" inputmode="numeric" placeholder="1213">
          </div>
        </div>
        <button class="btn btn-orange" type="submit" style="margin-top:6px;">Save Address</button>
      </form>
    </div>
  </section>
@endsection
