<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Two-Factor Setup â€” Universe Tech</title>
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
      width: min(470px, 100%);
      background: #16202e;
      border: 1px solid #26313f;
      border-radius: 16px;
      padding: 28px;
      box-shadow: 0 18px 50px rgba(0,0,0,.4);
    }
    .login-card h1 { color: #fff; font-size: 20px; margin: 0 0 6px; }
    .login-card p.lead { color: #9aa5b1; font-size: 13.5px; line-height: 1.6; margin: 0 0 18px; }
    .step { display: flex; gap: 12px; margin-bottom: 16px; }
    .step-num { flex: none; width: 26px; height: 26px; border-radius: 999px; background: #1a6ee0; color: #fff; font-size: 13px; font-weight: 700; display: flex; align-items: center; justify-content: center; }
    .step-text { color: #c6cdd6; font-size: 13.5px; line-height: 1.55; }
    .step-text b { color: #fff; }
    .secret-box {
      display: flex; gap: 10px; align-items: center; justify-content: space-between;
      background: #0d141d; border: 1px dashed #3a4859; border-radius: 10px; padding: 12px 14px; margin: 4px 0 14px;
    }
    .secret-key { font-family: ui-monospace, monospace; font-size: 13px; color: #f2a466; letter-spacing: 1.5px; word-break: break-all; }
    .copy-btn { flex: none; background: #1a6ee0; border: 0; color: #fff; border-radius: 8px; padding: 7px 12px; font-size: 12.5px; font-weight: 700; cursor: pointer; }
    .otp-link { color: #7fb3ef; font-size: 12.5px; word-break: break-all; }
    .code-row { display: flex; gap: 10px; margin-top: 6px; }
    .code-input { flex: 1; letter-spacing: 6px; font-size: 18px; text-align: center; font-weight: 700; }
    .form-errors { background: #3a1c1c; border: 1px solid #7a2e2e; color: #ffb3b3; border-radius: 10px; padding: 10px 14px; font-size: 13px; margin-bottom: 14px; list-style: none; }
    .footnote { color: #6d7987; font-size: 12px; text-align: center; margin-top: 16px; }
    .footnote a { color: #9aa5b1; }
  </style>
</head>
<body>
  <main class="admin-login">
    <a class="login-brand" href="{{ url('/') }}">
      <img src="{{ asset('assets/logo.svg') }}" alt="Universe Tech logo">
      <span class="logo-text">Universe<b>Tech</b></span>
    </a>

    <section class="login-card">
      <h1>Secure your admin console</h1>
      <p class="lead">Two-factor authentication is required for every Universe Tech admin. Set it up once â€” it protects payouts, catalog and customer data.</p>

      @if ($errors->any())
        <ul class="form-errors">
          @foreach ($errors->all() as $error)
            <li>{{ $error }}</li>
          @endforeach
        </ul>
      @endif

      <div class="step">
        <span class="step-num">1</span>
        <span class="step-text">Install <b>Google Authenticator</b>, <b>Authy</b> or any TOTP app on your phone.</span>
      </div>
      <div class="step">
        <span class="step-num">2</span>
        <span class="step-text">Add an account â†’ <b>Enter a setup key</b>, then paste this key (or tap the link on your phone):</span>
      </div>

      <div class="secret-box">
        <span class="secret-key" id="tf-secret">{{ $secret }}</span>
        <button type="button" class="copy-btn" id="tf-copy">Copy</button>
      </div>
      <a class="otp-link" href="{{ $otpauth }}">{{ $otpauth }}</a>

      <div class="step" style="margin-top:16px;">
        <span class="step-num">3</span>
        <span class="step-text">Enter the <b>6-digit code</b> the app shows now:</span>
      </div>

      <form method="post" action="{{ route('admin.two-factor.confirm') }}">
        @csrf
        <div class="code-row">
          <input class="code-input" type="text" name="code" inputmode="numeric" pattern="[0-9]*" maxlength="6" autocomplete="one-time-code" autofocus required placeholder="â€¢â€¢â€¢â€¢â€¢â€¢">
          <button class="btn btn-orange" type="submit">Verify &amp; Enable</button>
        </div>
      </form>

      <p class="footnote">
        Signing in as <b style="color:#c6cdd6;">{{ $user->email }}</b> Â·
        <form method="post" action="{{ route('admin.two-factor.cancel') }}" style="display:inline;">@csrf<button type="submit" style="all:unset;cursor:pointer;color:#9aa5b1;text-decoration:underline;font-size:12px;">cancel and go back</button></form>
      </p>
    </section>
  </main>

  <script>
    document.getElementById('tf-copy').addEventListener('click', function () {
      var key = document.getElementById('tf-secret').textContent;
      if (navigator.clipboard) { navigator.clipboard.writeText(key); }
      this.textContent = 'Copied âœ“';
    });
  </script>
</body>
</html>
