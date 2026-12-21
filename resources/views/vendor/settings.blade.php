@extends('layouts.dashboard', ['dashSection' => 'vendor'])
@section('title', 'Store Settings — Universe Tech Vendor')

@push('styles')
<style>
    /* ---- merchant/settings page-specific ---- */
    .set-grid { display: grid; grid-template-columns: 7fr 5fr; gap: 16px; align-items: start; }
    .set-col { display: grid; gap: 16px; }
    .area-list { margin: 0; padding: 0; list-style: none; }
    .area-list li { display: flex; align-items: center; gap: 10px; padding: 10px 0; border-bottom: 1px dashed #eef0f3; font-size: 13.5px; }
    .area-list li:last-child { border-bottom: 0; }
    .area-name { font-weight: 600; }
    .area-meta { color: #69707c; font-size: 12.5px; }
    @media (max-width: 992px) { .set-grid { grid-template-columns: 1fr; } }
</style>
@endpush

@section('content')
  <div class="db-page-head">
    <div>
      <h1>Store Settings</h1>
      <p>Hub profile, payout account and delivery areas</p>
    </div>
  </div>

  <div class="set-grid">
    <div class="set-col">
      @if ($errors->any())
        <div class="alert alert-error">@foreach ($errors->all() as $err)<div>{{ $err }}</div>@endforeach</div>
      @endif

      <section class="db-panel">
        <div class="db-panel-head"><h2>Hub Profile</h2></div>
        <div class="db-panel-body">
          <form action="{{ route('vendor.settings.update') }}" method="post">
            @csrf
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:14px;">
              <div class="fg">
                <label for="stShop">Shop Name <span class="req">*</span></label>
                <input class="input" id="stShop" type="text" name="shop_name" value="{{ old('shop_name', $vendor->shop_name) }}" required maxlength="120">
              </div>
              <div class="fg">
                <label for="stPhone">Phone <span class="req">*</span></label>
                <input class="input" id="stPhone" type="tel" name="phone" value="{{ old('phone', $vendor->phone) }}" required maxlength="30">
              </div>
              <div class="fg">
                <label for="stEmail">Email</label>
                <input class="input" id="stEmail" type="email" name="email" value="{{ old('email', $vendor->email) }}" maxlength="150">
              </div>
              <div class="fg">
                <label for="stDivision">Division <span class="req">*</span></label>
                <select class="select" id="stDivision" name="division" required>
                  @foreach (['Dhaka', 'Chattogram', 'Sylhet', 'Khulna', 'Rajshahi', 'Barishal', 'Rangpur', 'Mymensingh'] as $division)
                    <option value="{{ $division }}" {{ old('division', $vendor->division) === $division ? 'selected' : '' }}>{{ $division }}</option>
                  @endforeach
                </select>
              </div>
              <div class="fg">
                <label for="stCity">City <span class="req">*</span></label>
                <input class="input" id="stCity" type="text" name="city" value="{{ old('city', $vendor->city) }}" required maxlength="80">
              </div>
              <div class="fg">
                <label for="stArea">Area</label>
                <input class="input" id="stArea" type="text" name="area" value="{{ old('area', $vendor->area) }}" maxlength="100">
              </div>
              <div class="fg" style="grid-column:1/-1;">
                <label for="stAddress">Street Address <span class="req">*</span></label>
                <input class="input" id="stAddress" type="text" name="address" value="{{ old('address', $vendor->address) }}" required maxlength="250">
              </div>
            </div>
            <button class="btn btn-orange" type="submit" style="margin-top:6px;">Save Profile</button>
          </form>
        </div>
      </section>

      <section class="db-panel">
        <div class="db-panel-head">
          <h2>Payout Account</h2>
          <span class="pill muted">used for withdrawals</span>
        </div>
        <div class="db-panel-body">
          <form action="{{ route('vendor.settings.payout') }}" method="post">
            @csrf
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:14px;">
              <div class="fg">
                <label for="bkName">Account Holder</label>
                <input class="input" id="bkName" type="text" name="bank_account_name" value="{{ old('bank_account_name', $vendor->bank_account_name) }}" maxlength="120">
              </div>
              <div class="fg">
                <label for="bkNumber">Account Number</label>
                <input class="input" id="bkNumber" type="text" name="bank_account_number" value="{{ old('bank_account_number', $vendor->bank_account_number) }}" maxlength="40">
              </div>
              <div class="fg">
                <label for="bkBank">Bank</label>
                <input class="input" id="bkBank" type="text" name="bank_name" value="{{ old('bank_name', $vendor->bank_name) }}" maxlength="120">
              </div>
              <div class="fg">
                <label for="bkBranch">Branch</label>
                <input class="input" id="bkBranch" type="text" name="bank_branch" value="{{ old('bank_branch', $vendor->bank_branch) }}" maxlength="120">
              </div>
              <div class="fg">
                <label for="bkRouting">Routing Number</label>
                <input class="input" id="bkRouting" type="text" name="bank_routing_no" value="{{ old('bank_routing_no', $vendor->bank_routing_no) }}" maxlength="20">
              </div>
              <div class="fg">
                <label for="bkWallet">bKash / Mobile Wallet</label>
                <input class="input" id="bkWallet" type="tel" name="mobile_wallet_number" value="{{ old('mobile_wallet_number', $vendor->mobile_wallet_number) }}" maxlength="30">
              </div>
            </div>
            <button class="btn" type="submit" style="margin-top:6px;">Save Payout Account</button>
            <p class="form-note">Payout method must be filled before requesting withdrawals — field-by-field save is safe, empty fields are simply stored as empty.</p>
          </form>
        </div>
      </section>
    </div>

    <div class="set-col">
      <section class="db-panel">
        <div class="db-panel-head">
          <h2>Delivery Areas</h2>
          <span class="pill muted">{{ $areas->count() }}</span>
        </div>
        <div class="db-panel-body">
          @if ($areas->isEmpty())
            <p style="margin:0;color:#69707c;font-size:13.5px;">No delivery areas yet — add the zones your riders cover.</p>
          @else
            <ul class="area-list">
              @foreach ($areas as $area)
                <li>
                  <span style="flex:1;">
                    <span class="area-name">{{ $area->area }}, {{ $area->city }}</span><br>
                    <span class="area-meta">{{ \App\Support\Money::format($area->delivery_fee) }} · ~{{ $area->estimated_hours }}h delivery</span>
                  </span>
                  @if ($area->is_active)<span class="pill success">Active</span>@else<span class="pill muted">Paused</span>@endif
                  <form method="post" action="{{ route('vendor.settings.areas.toggle', $area) }}">
                    @csrf
                    <button class="btn btn-ghost btn-sm" type="submit">{{ $area->is_active ? 'Pause' : 'Enable' }}</button>
                  </form>
                </li>
              @endforeach
            </ul>
          @endif
        </div>
        <div class="db-panel-body" style="border-top:1px solid #e4e7ec;">
          <form action="{{ route('vendor.settings.areas') }}" method="post">
            @csrf
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;">
              <div class="fg" style="margin:0;">
                <label for="arCity">City <span class="req">*</span></label>
                <input class="input" id="arCity" type="text" name="city" value="{{ old('ar.city', 'Dhaka') }}" required maxlength="80">
              </div>
              <div class="fg" style="margin:0;">
                <label for="arArea">Area / Thana <span class="req">*</span></label>
                <input class="input" id="arArea" type="text" name="area" value="{{ old('ar.area') }}" required maxlength="100" placeholder="e.g. Dhanmondi">
              </div>
              <div class="fg" style="margin:0;">
                <label for="arFee">Delivery Fee ({{ \App\Support\Money::symbol() }}) <span class="req">*</span></label>
                <input class="input" id="arFee" type="number" name="delivery_fee" value="{{ old('ar.fee', 60) }}" required min="0" max="2000">
              </div>
              <div class="fg" style="margin:0;">
                <label for="arHours">Est. Hours <span class="req">*</span></label>
                <input class="input" id="arHours" type="number" name="estimated_hours" value="{{ old('ar.hours', 24) }}" required min="1" max="96">
              </div>
            </div>
            <button class="btn btn-orange" type="submit" style="margin-top:10px;">Add Delivery Area</button>
          </form>
        </div>
      </section>
    </div>
  </div>
@endsection
