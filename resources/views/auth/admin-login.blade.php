<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Admin Login — Universe Tech</title>
  <link rel="icon" type="image/svg+xml" href="{{ asset('assets/favicon.svg') }}">
  <link rel="stylesheet" href="{{ asset('css/style.css') }}">
  <link rel="stylesheet" href="{{ asset('css/dashboard.css') }}">
  <style>
    body { margin: 0; }
    .auth-wrap {
      min-height: 100vh;
      display: flex;
      flex-direction: column;
      align-items: center;
      justify-content: center;
      gap: 20px;
      padding: 32px 16px;
      background: #dddddd;
      font-family: inherit;
    }
    .auth-brand { display: flex; align-items: center; gap: 12px; text-decoration: none; }
    .auth-brand img { width: 44px; height: 44px; }
    .auth-brand .brand-text { font-size: 23px; font-weight: 800; color: #17191c; letter-spacing: .2px; }
    .auth-brand .brand-text b { color: #f26522; font-weight: 800; }
    .auth-card {
      width: min(420px, 100%);
      background: #ffffff;
      border: 1px solid #d0d0d0;
      border-radius: 16px;
      padding: 32px 30px 26px;
      box-shadow: 0 14px 34px rgba(23,25,28,.14);
    }
    .auth-card h1 { margin: 0 0 5px; font-size: 21px; font-weight: 800; color: #17191c; }
    .auth-card .sub { margin: 0 0 22px; font-size: 13.5px; line-height: 1.6; color: #5f656d; }
    .auth-divider { display: flex; align-items: center; gap: 10px; margin: 0 0 18px; }
    .auth-divider::before, .auth-divider::after { content: ""; flex: 1; height: 1px; background: #e2e2e2; }
    .auth-divider span { font-size: 11px; font-weight: 700; letter-spacing: 1.2px; color: #9aa0a6; text-transform: uppercase; }
    .field { margin-bottom: 16px; }
    .field label { display: block; font-size: 12.5px; font-weight: 600; color: #34383d; margin-bottom: 6px; }
    .field .req { color: #f26522; }
    .field input {
      width: 100%; box-sizing: border-box;
      border: 1px solid #c9cdd2; border-radius: 9px;
      background: #fafafa; color: #17191c;
      padding: 11px 13px; font-size: 14px; font-family: inherit;
      outline: none; transition: border-color .15s, box-shadow .15s;
    }
    .field input:focus { border-color: #17191c; box-shadow: 0 0 0 3px rgba(23,25,28,.08); background: #fff; }
    .remember-row { display: flex; align-items: center; justify-content: space-between; margin: 4px 0 18px; }
    .remember-row label { display: flex; align-items: center; gap: 8px; font-size: 12.5px; color: #5f656d; cursor: pointer; }
    .remember-row input { width: 15px; height: 15px; accent-color: #17191c; }
    .remember-row a { font-size: 12.5px; font-weight: 600; color: #454b52; text-decoration: none; }
    .remember-row a:hover { color: #f26522; }
    .form-status {
      background: #eef7ef; border: 1px solid #b7dcc0; color: #2c7a3f;
      border-radius: 9px; padding: 10px 14px; font-size: 13px; margin: 0 0 16px;
    }
    .btn-dark {
      width: 100%; border: 0; border-radius: 9px; cursor: pointer;
      background: #17191c; color: #ffffff;
      padding: 12px 16px; font-size: 14.5px; font-weight: 700; font-family: inherit;
      transition: background .15s;
    }
    .btn-dark:hover { background: #2b2f36; }
    .form-errors {
      background: #fdeeee; border: 1px solid #e5b4b4; color: #a33a3a;
      border-radius: 9px; padding: 10px 14px; font-size: 13px; margin: 0 0 16px; list-style: none;
    }
    .auth-foot { text-align: center; margin-top: 18px; font-size: 12.5px; color: #7a8087; }
    .auth-foot a { color: #454b52; text-decoration: none; font-weight: 600; }
    .auth-foot a:hover { color: #f26522; }
    .secure-note {
      display: flex; align-items: center; gap: 8px; justify-content: center;
      margin-top: 14px; font-size: 11.5px; color: #8b9096;
    }
    .secure-note svg { flex: none; }
  </style>
</head>
<body>
  <main class="auth-wrap">
    <a class="auth-brand" href="{{ url('/') }}">
      <img src="{{ asset('assets/logo.svg') }}" alt="Universe Tech logo">
      <span class="brand-text">Universe<b>Tech</b></span>
    </a>

    <section class="auth-card">
      <h1>Admin Console</h1>
      <p class="sub">Universe Tech back office — authorized staff only. Every sign-in is logged with IP and device.</p>

      @if ($errors->any())
        <ul class="form-errors">
          @foreach ($errors->all() as $error)
            <li>{{ $error }}</li>
          @endforeach
        </ul>
      @endif

      @if (session('status'))
        <div class="form-status">{{ session('status') }}</div>
      @endif

      <div class="auth-divider"><span>Sign in</span></div>

      <form method="post" action="{{ route('admin.login.attempt') }}">
        @csrf
        <div class="field">
          <label for="email">Work Email <span class="req">*</span></label>
          <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="email" placeholder="you@universetech.com">
        </div>
        <div class="field">
          <label for="password">Password <span class="req">*</span></label>
          <input id="password" type="password" name="password" required autocomplete="current-password" placeholder="••••••••">
        </div>
        <div class="remember-row">
          <label><input type="checkbox" name="remember" value="1"> Remember me on this device</label>
          <a href="{{ route('password.request', ['panel' => 'admin']) }}">Forgot password?</a>
        </div>
        <button class="btn-dark" type="submit">Sign In</button>
      </form>

      <p class="auth-foot">
        <a href="{{ url('/') }}">Back to storefront</a> &nbsp;·&nbsp;
        <a href="{{ route('public.contact') }}">Contact IT Support</a>
      </p>
      <p class="secure-note">
        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
        Protected by one-time-code verification
      </p>
    </section>
  </main>
</body>
</html>
