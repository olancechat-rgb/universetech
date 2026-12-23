@extends('layouts.public')
@section('title', 'Set New Password — Universe Tech')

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
      <li class="current">Set New Password</li>
    </ol>

    <div class="auth-wrap">
      <section class="auth-brand" aria-label="Reset info">
        <div class="ab-logo">
          <img src="{{ asset('assets/logo.svg') }}" alt="" width="42" height="42">
          <span class="logo-text">Universe<b>TECH</b></span>
        </div>
        <h2>Set your<br>new password</h2>
        <p class="ab-sub">Pick a strong password you have not used on other shopping sites.</p>
        <ul class="ab-list">
          <li>
            <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6 9 17l-5-5"/></svg>
            <span>Minimum 8 characters</span>
          </li>
          <li>
            <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6 9 17l-5-5"/></svg>
            <span>Mix letters, numbers and symbols</span>
          </li>
        </ul>
      </section>

      <section class="form-card auth-card">
        <form class="form" action="{{ route('password.store') }}" method="POST">
          @csrf
          <input type="hidden" name="token" value="{{ $token }}">
          <input type="hidden" name="panel" value="{{ $panelKey }}">
          <h1 class="auth-title">New Password</h1>
          <p class="auth-sub">Step 2 of 2 — the link is valid, choose a new password.</p>

          <div class="form-group">
            <label for="rpEmail">Email Address <span class="req">*</span></label>
            <input class="input" id="rpEmail" type="email" name="email" value="{{ old('email', $email ?? '') }}" placeholder="you@example.com" autocomplete="email" required>
            @error('email')<p class="form-note" style="color:#d13438;">{{ $message }}</p>@enderror
          </div>

          <div class="form-group">
            <label for="rpPass">New Password <span class="req">*</span></label>
            <input class="input" id="rpPass" type="password" name="password" placeholder="At least 8 characters" autocomplete="new-password" required>
            @error('password')<p class="form-note" style="color:#d13438;">{{ $message }}</p>@enderror
          </div>

          <div class="form-group">
            <label for="rpPass2">Confirm New Password <span class="req">*</span></label>
            <input class="input" id="rpPass2" type="password" name="password_confirmation" placeholder="Re-enter new password" autocomplete="new-password" required>
          </div>

          <button class="btn btn-orange btn-lg btn-block" type="submit">Save New Password</button>
        </form>
      </section>
    </div>
  </main>
@endsection
