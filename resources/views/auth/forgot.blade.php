@extends('layouts.public')
@section('title', 'Forgot Password — Universe Tech')

@push('styles')
  <link rel="stylesheet" href="{{ asset('css/auth.css') }}">
@endpush

@section('content')
  @php
    $panelKey = $panel ?? 'customer';
    $loginUrl = match ($panelKey) {
        'admin' => route('admin.login'),
        'vendor' => route('vendor.login'),
        default => route('login'),
    };
    $loginLabel = match ($panelKey) {
        'admin' => 'Admin Console',
        'vendor' => 'Vendor Console',
        default => 'Account',
    };
  @endphp
  <main class="container">
    <ol class="crumbs">
      <li><a href="{{ url('/') }}">Home</a></li>
      <li><a href="{{ $loginUrl }}">{{ $loginLabel }}</a></li>
      <li class="current">Forgot Password</li>
    </ol>

    <div class="auth-wrap">
      <section class="auth-brand" aria-label="Reset help">
        <div class="ab-logo">
          <img src="{{ asset('assets/logo.svg') }}" alt="" width="42" height="42">
          <span class="logo-text">Universe<b>TECH</b></span>
        </div>
        <h2>Forgot your<br>password? No worries</h2>
        <p class="ab-sub">Enter your account email and we will send you a secure reset link.</p>
        <ul class="ab-list">
          <li>
            <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6 9 17l-5-5"/></svg>
            <span>Reset links expire in 60 minutes</span>
          </li>
          <li>
            <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6 9 17l-5-5"/></svg>
            <span>Hotline 16793 can verify you manually</span>
          </li>
        </ul>
      </section>

      <section class="form-card auth-card">
        <form class="form" action="{{ route('password.email') }}" method="POST">
          @csrf
          <h1 class="auth-title">Reset Password</h1>
          <p class="auth-sub">Step 1 of 2 — tell us the email of your account.</p>

          <div class="form-group">
            <label for="fpEmail">Email Address <span class="req">*</span></label>
            <input class="input" id="fpEmail" type="email" name="email" value="{{ old('email') }}" placeholder="you@example.com" autocomplete="email" required>
            @error('email')<p class="form-note" style="color:#d13438;">{{ $message }}</p>@enderror
          </div>

          <button class="btn btn-orange btn-lg btn-block" type="submit">Send Reset Link</button>
        </form>

        <p class="auth-foot">Remembered it? <a href="{{ $loginUrl }}" style="font-weight:700;">Back to sign in</a>.</p>
      </section>
    </div>
  </main>
@endsection
