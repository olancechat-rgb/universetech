@extends('layouts.public')
@section('title', 'Sign In — Universe Tech')

@push('styles')
  <link rel="stylesheet" href="{{ asset('css/auth.css') }}">
@endpush

@section('content')
  <main class="container">
    <ol class="crumbs">
      <li><a href="{{ url('/') }}">Home</a></li>
      <li><a href="{{ url('login') }}">Account</a></li>
      <li class="current">Login</li>
    </ol>

    <div class="auth-wrap">
      <!-- ===== Brand panel ===== -->
      <section class="auth-brand" aria-label="Why sign in">
        <div class="ab-logo">
          <img src="{{ asset('assets/logo.svg') }}" alt="" width="42" height="42">
          <span class="logo-text">Universe<b>TECH</b></span>
        </div>
        <h2>Welcome back to<br>your tech universe</h2>
        <p class="ab-sub">One account for orders, wishlist, reviews and EMI — across every Universe Tech hub.</p>
        <ul class="ab-list">
          <li>
            <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6 9 17l-5-5"/></svg>
            <span>Track every parcel from warehouse to your doorstep</span>
          </li>
          <li>
            <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6 9 17l-5-5"/></svg>
            <span>Members-only coupons released every Friday</span>
          </li>
          <li>
            <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6 9 17l-5-5"/></svg>
            <span>Save builds in PC Builder and reuse them anytime</span>
          </li>
          <li>
            <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6 9 17l-5-5"/></svg>
            <span>Wallet refunds land instantly on returns</span>
          </li>
        </ul>
        <span class="ab-promo">শীত উৎসব ২০২৬ — সাইন-ইন করে শুধু সদস্যদের জন্য এক্সক্লুসিভ কুপনগুলো দেখুন</span>
        <svg class="ab-art" viewBox="0 0 200 170" aria-hidden="true">
          <circle cx="100" cy="85" r="70" fill="none" stroke="rgba(255,255,255,.4)" stroke-width="2" stroke-dasharray="4 7"/>
          <ellipse cx="100" cy="85" rx="86" ry="26" fill="none" stroke="rgba(255,255,255,.5)" stroke-width="3" transform="rotate(-16 100 85)"/>
          <circle cx="100" cy="85" r="32" fill="rgba(255,255,255,.14)"/>
          <circle cx="100" cy="85" r="14" fill="rgba(255,255,255,.3)"/>
          <circle cx="160" cy="40" r="6" fill="#f9ab00"/>
          <g fill="#fff" opacity=".7">
            <circle cx="34" cy="34" r="3"/><circle cx="168" cy="124" r="2.5"/><circle cx="26" cy="128" r="2.5"/><circle cx="146" cy="16" r="2.5"/>
          </g>
        </svg>
      </section>

      <!-- ===== Login form card ===== -->
      <section class="form-card auth-card">
        <form class="form" action="{{ route('login.attempt') }}" method="POST">
          @csrf
          <h1 class="auth-title">Sign In</h1>
          <p class="auth-sub">New customer? <a href="{{ route('register') }}">Create an account</a> — it takes under a minute.</p>

          <div class="form-group">
            <label for="loginEmail">Email Address <span class="req">*</span></label>
            <input class="input" id="loginEmail" type="email" name="email" value="{{ old('email') }}" placeholder="you@example.com" autocomplete="email" required>
            @error('email')<p class="form-note" style="color:#d13438;">{{ $message }}</p>@enderror
          </div>

          <div class="form-group">
            <label for="loginPass">Password <span class="req">*</span></label>
            <input class="input" id="loginPass" type="password" name="password" placeholder="Enter your password" autocomplete="current-password" required>
            @error('password')<p class="form-note" style="color:#d13438;">{{ $message }}</p>@enderror
          </div>

          <div class="auth-row">
            <label class="checkline">
              <input type="checkbox" name="remember" {{ old('remember') ? 'checked' : '' }}>
              <span>Remember me on this device</span>
            </label>
            <a href="{{ route('password.request') }}" style="font-size:13.5px;font-weight:600;">Forgot password?</a>
          </div>

          <button class="btn btn-orange btn-lg btn-block" type="submit">Sign In</button>
        </form>

        <div class="auth-divider">or continue with</div>
        <div class="social-row">
          <a class="social-btn" href="#" onclick="return false;" aria-disabled="true" title="Coming with a later phase">
            <svg width="19" height="19" viewBox="0 0 48 48" aria-hidden="true">
              <path fill="#FFC107" d="M43.6 20.1H42V20H24v8h11.3c-1.6 4.7-6.1 8-11.3 8-6.6 0-12-5.4-12-12s5.4-12 12-12c3.1 0 5.9 1.2 8 3.1l5.7-5.7C34 6.1 29.3 4 24 4 13 4 4 13 4 24s9 20 20 20 20-9 20-20c0-1.3-.1-2.6-.4-3.9z"/>
              <path fill="#FF3D00" d="M6.3 14.7l6.6 4.8C14.7 15.1 19 12 24 12c3.1 0 5.9 1.2 8 3.1l5.7-5.7C34 6.1 29.3 4 24 4 16.3 4 9.7 8.3 6.3 14.7z"/>
              <path fill="#4CAF50" d="M24 44c5.2 0 9.9-2 13.4-5.2l-6.2-5.2C29.2 35.1 26.7 36 24 36c-5.2 0-9.6-3.3-11.3-7.9l-6.5 5C9.5 39.6 16.2 44 24 44z"/>
              <path fill="#1976D2" d="M43.6 20.1H42V20H24v8h11.3c-.8 2.3-2.3 4.3-4.1 5.7l6.2 5.2C36.9 39.2 44 34 44 24c0-1.3-.1-2.6-.4-3.9z"/>
            </svg>
            <span>Google</span>
          </a>
          <a class="social-btn" href="#" onclick="return false;" aria-disabled="true" title="Coming with a later phase">
            <svg width="19" height="19" viewBox="0 0 24 24" aria-hidden="true">
              <path fill="#1877F2" d="M24 12.07C24 5.4 18.63 0 12 0S0 5.4 0 12.07C0 18.1 4.39 23.1 10.13 24v-8.44H7.08v-3.49h3.05V9.41c0-3.02 1.79-4.7 4.53-4.7 1.31 0 2.69.24 2.69.24v2.97h-1.52c-1.49 0-1.96.93-1.96 1.89v2.26h3.33l-.53 3.49h-2.8V24C19.61 23.1 24 18.1 24 12.07z"/>
              <path fill="#fff" d="M16.67 14.06l.53-3.49h-3.33V8.31c0-.96.47-1.89 1.96-1.89h1.52V3.45s-1.38-.24-2.69-.24c-2.74 0-4.53 1.68-4.53 4.7v2.66H7.08v3.49h3.05V24c.61.1 1.24.15 1.87.15s1.26-.05 1.87-.15v-8.44h2.8z"/>
            </svg>
            <span>Facebook</span>
          </a>
        </div>

        <p class="auth-foot">Selling on Universe Tech? <a href="{{ route('vendor.register') }}" style="font-weight:700;">Open a vendor account</a>. Trouble signing in? Call hotline <b>16793</b>, 9:00 AM – 9:00 PM.</p>
      </section>
    </div>
  </main>
@endsection
