<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Two-Factor Check â€” Universe Tech</title>
  <link rel="icon" type="image/svg+xml" href="{{ asset('assets/favicon.svg') }}">
  <link rel="stylesheet" href="{{ asset('css/style.css') }}">
  <link rel="stylesheet" href="{{ asset('css/dashboard.css') }}">
  <style>
    .admin-login {
      min-height: 100vh;
      display: flex;
      flex-direction: column;
      align-items: center;
      justify-content: center;
      gap: 18px;
      padding: 28px 16px;
      background:
        radial-gradient(900px 420px at 15% -10%, rgba(242,101,34,.16), transparent 60%),
        radial-gradient(700px 380px at 110% 110%, rgba(26,110,224,.14), transparent 60%),
        #10161f;
    }
    .login-brand { display: flex; align-items: center; gap: 12px; color: #fff; text-decoration: none; }
    .login-brand img { width: 46px; height: 46px; }
    .login-brand .logo-text { font-size: 24px; color: #fff; }
    .login-card {
      width: min(430px, 100%);
      background: #16202e;
      border: 1px solid #26313f;
      border-radius: 16px;
      padding: 28px;
      box-shadow: 0 18px 50px rgba(0,0,0,.4);
    }
    .login-card h1 { color: #fff; font-size: 20px; margin: 0 0 6px; }
    .login-card p.lead { color: #9aa5b1; font-size: 13.5px; line-height: 1.6; margin: 0 0 18px; }
    .tf-ico { width: 52px; height: 52px; border-radius: 14px; background: #1a6ee0; color: #fff; display: flex; align-items: center; justify-content: center; margin-bottom: 14px; }
    .code-input { width: 100%; letter-spacing: 6px; font-size: 18px; text-align: center; font-weight: 700; }
    .form-errors { background: #3a1c1c; border: 1px solid #7a2e2e; color: #ffb3b3; border-radius: 10px; padding: 10px 14px; font-size: 13px; margin-bottom: 14px; list-style: none; }
    .footnote { color: #6d7987; font-size: 12px; text-align: center; margin-top: 16px; line-height: 1.7; }
    .footnote button { all: unset; cursor: pointer; color: #9aa5b1; text-decoration: underline; font-size: 12px; }
  </style>
</head>
<body>
  <main class="admin-login">
    <a class="login-brand" href="{{ url('/') }}">
      <img src="{{ asset('assets/logo.svg') }}" alt="Universe Tech logo">
      <span class="logo-text">Universe<b>Tech</b></span>
    </a>

    <section class="login-card">
      <div class="tf-ico">
        <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
      </div>
      <h1>Two-factor check</h1>
      <p class="lead">Enter the 6-digit code from your authenticator app, or one of your recovery codes.</p>

      @if ($errors->any())
        <ul class="form-errors">
          @foreach ($errors->all() as $error)
            <li>{{ $error }}</li>
          @endforeach
        </ul>
      @endif

      <form method="post" action="{{ route('admin.two-factor.verify') }}">
        @csrf
        <input class="code-input" type="text" name="code" maxlength="12" autocomplete="one-time-code" autofocus required placeholder="123-456">
        <button class="btn btn-orange" type="submit" style="width:100%;margin-top:12px;">Verify &amp; Sign In</button>
      </form>

      <p class="footnote">
        Signing in as <b style="color:#c6cdd6;">{{ $user->email }}</b><br>
        <form method="post" action="{{ route('admin.two-factor.cancel') }}">@csrf<button type="submit">cancel and go back</button></form>
      </p>
    </section>
  </main>
</body>
</html>
