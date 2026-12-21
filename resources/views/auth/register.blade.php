@extends('layouts.public')
@section('title', 'Create Account — Universe Tech')

@push('styles')
  <link rel="stylesheet" href="{{ asset('css/auth.css') }}">
@endpush

@section('content')
  <main class="container">
    <ol class="crumbs">
      <li><a href="{{ url('/') }}">Home</a></li>
      <li><a href="{{ route('login') }}">Account</a></li>
      <li class="current">Register</li>
    </ol>

    <div class="auth-wrap">
      <section class="auth-brand" aria-label="Why register">
        <div class="ab-logo">
          <img src="{{ asset('assets/logo.svg') }}" alt="" width="42" height="42">
          <span class="logo-text">Universe<b>TECH</b></span>
        </div>
        <h2>Create your<br>Universe Tech account</h2>
        <p class="ab-sub">Free forever. Register once, shop from every hub in the country.</p>
        <ul class="ab-list">
          <li>
            <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6 9 17l-5-5"/></svg>
            <span>Fast checkout with saved addresses</span>
          </li>
          <li>
            <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6 9 17l-5-5"/></svg>
            <span>Order tracking and warranty history</span>
          </li>
          <li>
            <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6 9 17l-5-5"/></svg>
            <span>Collect reward points on every review</span>
          </li>
          <li>
            <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6 9 17l-5-5"/></svg>
            <span>Members-only offers and coupons</span>
          </li>
        </ul>
        <span class="ab-promo">নতুন অ্যাকাউন্ট খুলেই পাচ্ছেন ১০০ রিওয়ার্ড পয়েন্ট ওয়েলকাম বোনাস</span>
      </section>

      <section class="form-card auth-card">
        <form class="form" action="{{ route('register.store') }}" method="POST">
          @csrf
          <h1 class="auth-title">Create Account</h1>
          <p class="auth-sub">Already registered? <a href="{{ route('login') }}">Sign in instead</a>.</p>

          <div class="form-group">
            <label for="regName">Full Name <span class="req">*</span></label>
            <input class="input" id="regName" type="text" name="name" value="{{ old('name') }}" placeholder="e.g. Sabrina Rahman" autocomplete="name" required>
            @error('name')<p class="form-note" style="color:#d13438;">{{ $message }}</p>@enderror
          </div>

          <div class="form-group">
            <label for="regEmail">Email Address <span class="req">*</span></label>
            <input class="input" id="regEmail" type="email" name="email" value="{{ old('email') }}" placeholder="you@example.com" autocomplete="email" required>
            @error('email')<p class="form-note" style="color:#d13438;">{{ $message }}</p>@enderror
          </div>

          <div class="form-group">
            <label for="regPhone">Mobile Number <span class="req">*</span></label>
            <input class="input" id="regPhone" type="tel" name="phone" value="{{ old('phone') }}" placeholder="01XXXXXXXXX" autocomplete="tel" required>
            @error('phone')<p class="form-note" style="color:#d13438;">{{ $message }}</p>@enderror
          </div>

          <div class="form-group">
            <label for="regPass">Password <span class="req">*</span></label>
            <input class="input" id="regPass" type="password" name="password" placeholder="At least 8 characters" autocomplete="new-password" required>
            @error('password')<p class="form-note" style="color:#d13438;">{{ $message }}</p>@enderror
          </div>

          <div class="form-group">
            <label for="regPass2">Confirm Password <span class="req">*</span></label>
            <input class="input" id="regPass2" type="password" name="password_confirmation" placeholder="Re-enter your password" autocomplete="new-password" required>
          </div>

          <button class="btn btn-orange btn-lg btn-block" type="submit">Create Account</button>

          <p class="auth-foot">By registering you agree to our <a href="{{ url('terms') }}">Terms &amp; Conditions</a> and <a href="{{ url('privacy') }}">Privacy Policy</a>.</p>
        </form>
      </section>
    </div>
  </main>
@endsection
