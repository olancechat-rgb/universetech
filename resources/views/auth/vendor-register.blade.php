@extends('layouts.public')
@section('title', 'Become a Vendor — Universe Tech')

@push('styles')
  <link rel="stylesheet" href="{{ asset('css/auth.css') }}">
@endpush

@section('content')
  <main class="container">
    <ol class="crumbs">
      <li><a href="{{ url('/') }}">Home</a></li>
      <li class="current">Vendor Registration</li>
    </ol>

    <div class="auth-wrap" style="grid-template-columns:1fr;">
      <section class="form-card auth-card" style="max-width:760px;margin:0 auto;width:100%;">
        <form class="form" action="{{ route('vendor.register.store') }}" method="POST">
          @csrf
          <h1 class="auth-title">Sell on Universe Tech</h1>
          <p class="auth-sub">Apply for your hub in three quick sections. Our team reviews applications within 2 working days.</p>

          <h3 style="margin:18px 0 10px;font-size:15px;">1 · Owner Account</h3>
          <div class="form-group">
            <label for="vOwner">Owner Full Name <span class="req">*</span></label>
            <input class="input" id="vOwner" type="text" name="owner_name" value="{{ old('owner_name') }}" placeholder="e.g. Mehedi Hasan" required>
            @error('owner_name')<p class="form-note" style="color:#d13438;">{{ $message }}</p>@enderror
          </div>
          <div class="form-group">
            <label for="vEmail">Email <span class="req">*</span></label>
            <input class="input" id="vEmail" type="email" name="email" value="{{ old('email') }}" placeholder="owner@yourshop.com" autocomplete="email" required>
            @error('email')<p class="form-note" style="color:#d13438;">{{ $message }}</p>@enderror
          </div>
          <div class="form-group">
            <label for="vPhone">Mobile Number <span class="req">*</span></label>
            <input class="input" id="vPhone" type="tel" name="phone" value="{{ old('phone') }}" placeholder="01XXXXXXXXX" required>
            @error('phone')<p class="form-note" style="color:#d13438;">{{ $message }}</p>@enderror
          </div>
          <div class="form-group">
            <label for="vPass">Password <span class="req">*</span></label>
            <input class="input" id="vPass" type="password" name="password" placeholder="At least 8 characters" autocomplete="new-password" required>
            @error('password')<p class="form-note" style="color:#d13438;">{{ $message }}</p>@enderror
          </div>
          <div class="form-group">
            <label for="vPass2">Confirm Password <span class="req">*</span></label>
            <input class="input" id="vPass2" type="password" name="password_confirmation" placeholder="Re-enter password" autocomplete="new-password" required>
          </div>

          <h3 style="margin:18px 0 10px;font-size:15px;">2 · Business Information</h3>
          <div class="form-group">
            <label for="vShop">Shop / Hub Name <span class="req">*</span></label>
            <input class="input" id="vShop" type="text" name="shop_name" value="{{ old('shop_name') }}" placeholder="e.g. Tech Hub BD — Dhanmondi" required>
            @error('shop_name')<p class="form-note" style="color:#d13438;">{{ $message }}</p>@enderror
          </div>
          <div class="form-group">
            <label for="vLicense">Trade License No <span class="req">*</span></label>
            <input class="input" id="vLicense" type="text" name="trade_license_no" value="{{ old('trade_license_no') }}" placeholder="e.g. TRAD/DNCC/0012345/2026" required>
            @error('trade_license_no')<p class="form-note" style="color:#d13438;">{{ $message }}</p>@enderror
          </div>
          <div class="form-group">
            <label for="vDivision">Division <span class="req">*</span></label>
            <input class="input" id="vDivision" type="text" name="division" value="{{ old('division') }}" placeholder="e.g. Dhaka" required>
            @error('division')<p class="form-note" style="color:#d13438;">{{ $message }}</p>@enderror
          </div>
          <div class="form-group">
            <label for="vCity">City <span class="req">*</span></label>
            <input class="input" id="vCity" type="text" name="city" value="{{ old('city') }}" placeholder="e.g. Dhaka" required>
            @error('city')<p class="form-note" style="color:#d13438;">{{ $message }}</p>@enderror
          </div>
          <div class="form-group">
            <label for="vArea">Area / Thana</label>
            <input class="input" id="vArea" type="text" name="area" value="{{ old('area') }}" placeholder="e.g. Dhanmondi">
            @error('area')<p class="form-note" style="color:#d13438;">{{ $message }}</p>@enderror
          </div>
          <div class="form-group">
            <label for="vAddress">Full Address <span class="req">*</span></label>
            <input class="input" id="vAddress" type="text" name="address" value="{{ old('address') }}" placeholder="House, road, landmark" required>
            @error('address')<p class="form-note" style="color:#d13438;">{{ $message }}</p>@enderror
          </div>

          <h3 style="margin:18px 0 10px;font-size:15px;">3 · Payout Details</h3>
          <div class="form-group">
            <label for="vBankName">Bank Name</label>
            <input class="input" id="vBankName" type="text" name="bank_name" value="{{ old('bank_name') }}" placeholder="e.g. Dutch-Bangla Bank">
          </div>
          <div class="form-group">
            <label for="vAccName">Account Name</label>
            <input class="input" id="vAccName" type="text" name="bank_account_name" value="{{ old('bank_account_name') }}" placeholder="e.g. Tech Hub BD">
          </div>
          <div class="form-group">
            <label for="vAccNo">Account Number</label>
            <input class="input" id="vAccNo" type="text" name="bank_account_number" value="{{ old('bank_account_number') }}" placeholder="e.g. 123.160.1234567">
          </div>
          <div class="form-group">
            <label for="vWallet">bKash / Nagad Mobile Wallet</label>
            <input class="input" id="vWallet" type="text" name="mobile_wallet_number" value="{{ old('mobile_wallet_number') }}" placeholder="01XXXXXXXXX">
          </div>

          <button class="btn btn-orange btn-lg btn-block" type="submit">Submit Vendor Application</button>

          <p class="auth-foot">Document upload (trade license scan, NID) opens right after your account is created. By applying you accept the <a href="{{ url('terms') }}">vendor terms</a>.</p>
        </form>
      </section>
    </div>
  </main>
@endsection
