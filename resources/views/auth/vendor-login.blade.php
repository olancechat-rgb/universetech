@extends('layouts.public')
@section('title', 'Vendor Sign In — Universe Tech')

@push('styles')
  <link rel="stylesheet" href="{{ asset('css/auth.css') }}">
@endpush

@section('content')
  <main class="container">
    <ol class="crumbs">
      <li><a href="{{ url('/') }}">Home</a></li>
      <li class="current">Vendor Console</li>
    </ol>

    <div class="auth-wrap">
      <section class="auth-brand" aria-label="Why sell with us">
        <div class="ab-logo">
          <img src="{{ asset('assets/logo.svg') }}" alt="" width="42" height="42">
          <span class="logo-text">Universe<b>TECH</b></span>
        </div>
        <h2>Your hub,<br>our platform</h2>
        <p class="ab-sub">Sell through the Universe Tech network — central catalog, nationwide customers, weekly payouts.</p>
        <ul class="ab-list">
          <li>
            <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6 9 17l-5-5"/></svg>
            <span>Reach customers in 64 districts</span>
          </li>
          <li>
            <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6 9 17l-5-5"/></svg>
            <span>Weekly settlement to bank or bKash</span>
          </li>
          <li>
            <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6 9 17l-5-5"/></svg>
            <span>Order fulfillment from your own dashboard</span>
          </li>
        </ul>
        <span class="ab-promo">সারা দেশের টেক ক্রেতাদের কাছে পৌঁছে যান আজই — ভেন্ডর হয়ে যান</span>
      </section>

      <section class="form-card auth-card">
        <form class="form" action="{{ route('vendor.login.attempt') }}" method="POST">
          @csrf
          <h1 class="auth-title">Vendor Sign In</h1>
          <p class="auth-sub">New hub? <a href="{{ route('vendor.register') }}">Apply as a vendor</a> — reviewed within 2 working days.</p>

          <div class="form-group">
            <label for="vEmail">Vendor Email <span class="req">*</span></label>
            <input class="input" id="vEmail" type="email" name="email" value="{{ old('email') }}" placeholder="owner@yourshop.com" autocomplete="email" required>
            @error('email')<p class="form-note" style="color:#d13438;">{{ $message }}</p>@enderror
          </div>

          <div class="form-group">
            <label for="vPass">Password <span class="req">*</span></label>
            <input class="input" id="vPass" type="password" name="password" placeholder="Enter your password" autocomplete="current-password" required>
            @error('password')<p class="form-note" style="color:#d13438;">{{ $message }}</p>@enderror
          </div>

          <div class="auth-row">
            <label class="checkline">
              <input type="checkbox" name="remember" {{ old('remember') ? 'checked' : '' }}>
              <span>Remember me on this device</span>
            </label>
            <a href="{{ route('password.request', ['panel' => 'vendor']) }}" style="font-size:13.5px;font-weight:600;">Forgot password?</a>
          </div>

          <button class="btn btn-orange btn-lg btn-block" type="submit">Sign In to Vendor Console</button>
        </form>

        <p class="auth-foot">Shopping instead? <a href="{{ route('login') }}" style="font-weight:700;">Customer sign-in</a> is here.</p>
      </section>
    </div>
  </main>
@endsection
