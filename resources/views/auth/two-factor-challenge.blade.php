<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Login Verification — Universe Tech</title>
  <link rel="icon" type="image/svg+xml" href="{{ asset('assets/favicon.svg') }}">
  <link rel="stylesheet" href="{{ asset('css/style.css') }}">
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
      width: min(460px, 100%);
      background: #ffffff;
      border: 1px solid #d0d0d0;
      border-radius: 16px;
      padding: 30px 30px 24px;
      box-shadow: 0 14px 34px rgba(23,25,28,.14);
    }
    .auth-card h1 { margin: 0 0 5px; font-size: 21px; font-weight: 800; color: #17191c; }
    .auth-card .sub { margin: 0 0 20px; font-size: 13.5px; line-height: 1.6; color: #5f656d; }

    /* method tabs */
    .method-tabs { display: flex; gap: 6px; background: #ededed; border-radius: 11px; padding: 5px; margin-bottom: 20px; }
    .method-tab {
      flex: 1; border: 0; background: transparent; border-radius: 8px; cursor: pointer;
      padding: 9px 6px; font-size: 12.5px; font-weight: 700; font-family: inherit; color: #5f656d;
      display: flex; align-items: center; justify-content: center; gap: 6px;
      transition: background .15s, color .15s, box-shadow .15s;
    }
    .method-tab svg { flex: none; }
    .method-tab.active { background: #ffffff; color: #17191c; box-shadow: 0 2px 6px rgba(23,25,28,.12); }
    .method-panel { display: none; }
    .method-panel.active { display: block; }
    .panel-hint { font-size: 13px; color: #5f656d; line-height: 1.6; margin: 0 0 14px; }
    .panel-hint b { color: #17191c; }

    .code-field { display: flex; gap: 10px; }
    .code-field input {
      flex: 1; box-sizing: border-box; border: 1px solid #c9cdd2; border-radius: 9px;
      background: #fafafa; color: #17191c; padding: 11px 13px;
      font-size: 19px; font-weight: 700; letter-spacing: 7px; text-align: center; font-family: ui-monospace, monospace;
      outline: none; transition: border-color .15s, box-shadow .15s;
    }
    .code-field input:focus { border-color: #17191c; box-shadow: 0 0 0 3px rgba(23,25,28,.08); background: #fff; }
    .btn-dark {
      border: 0; border-radius: 9px; cursor: pointer; background: #17191c; color: #ffffff;
      padding: 12px 18px; font-size: 14px; font-weight: 700; font-family: inherit; transition: background .15s;
    }
    .btn-dark:hover { background: #2b2f36; }
    .btn-dark:disabled { background: #b9bdc2; cursor: not-allowed; }
    .btn-ghost {
      border: 1px solid #c9cdd2; border-radius: 9px; cursor: pointer; background: #ffffff; color: #17191c;
      padding: 10px 16px; font-size: 13.5px; font-weight: 700; font-family: inherit; transition: border-color .15s, background .15s;
    }
    .btn-ghost:hover { border-color: #17191c; background: #fafafa; }
    .send-row { display: flex; gap: 10px; margin-bottom: 16px; }
    .send-row .btn-ghost { flex: none; }

    /* demo mode code box */
    .demo-box {
      display: flex; align-items: center; gap: 12px;
      border: 1.5px dashed #f26522; border-radius: 10px;
      background: #fff8f4; padding: 12px 16px; margin: 0 0 16px;
    }
    .demo-label { font-size: 10.5px; font-weight: 800; letter-spacing: 1.1px; text-transform: uppercase; color: #c9531b; margin-bottom: 3px; }
    .demo-code { font-family: ui-monospace, monospace; font-size: 24px; font-weight: 700; letter-spacing: 5px; color: #17191c; }
    .demo-copy {
      margin-left: auto; flex: none; border: 0; border-radius: 8px; cursor: pointer;
      background: #f26522; color: #fff; padding: 8px 14px; font-size: 12.5px; font-weight: 700; font-family: inherit;
    }
    .demo-copy:hover { background: #d5541a; }
    .demo-note { font-size: 11.5px; color: #9aa0a6; margin: -10px 0 16px; }

    .form-errors {
      background: #fdeeee; border: 1px solid #e5b4b4; color: #a33a3a;
      border-radius: 9px; padding: 10px 14px; font-size: 13px; margin: 0 0 16px; list-style: none;
    }
    .form-status {
      background: #eef7ef; border: 1px solid #b7dcc0; color: #2c7a3f;
      border-radius: 9px; padding: 10px 14px; font-size: 13px; margin: 0 0 16px;
    }

    /* authenticator enrollment (optional) */
    .enroll { border-top: 1px solid #e6e6e6; margin-top: 20px; padding-top: 18px; }
    .enroll-toggle { display: flex; align-items: center; gap: 8px; cursor: pointer; background: none; border: 0; padding: 0; font-family: inherit; font-size: 13.5px; font-weight: 700; color: #454b52; }
    .enroll-toggle:hover { color: #17191c; }
    .enroll-body { display: none; margin-top: 14px; }
    .enroll-body.open { display: block; }
    .enroll-body p { font-size: 13px; color: #5f656d; line-height: 1.6; margin: 0 0 12px; }
    .secret-box {
      display: flex; gap: 10px; align-items: center; justify-content: space-between;
      background: #f4f4f4; border: 1px dashed #b9bdc2; border-radius: 10px; padding: 12px 14px; margin: 0 0 10px;
    }
    .secret-key { font-family: ui-monospace, monospace; font-size: 12.5px; color: #17191c; letter-spacing: 1.2px; word-break: break-all; }
    .mini-copy { flex: none; border: 0; border-radius: 8px; cursor: pointer; background: #17191c; color: #fff; padding: 6px 11px; font-size: 12px; font-weight: 700; font-family: inherit; }
    .mini-copy:hover { background: #2b2f36; }
    .otp-link { color: #6b7280; font-size: 11.5px; word-break: break-all; }

    .auth-foot { text-align: center; margin-top: 18px; font-size: 12.5px; color: #7a8087; }
    .auth-foot form { display: inline; }
    .auth-foot button { all: unset; cursor: pointer; color: #454b52; text-decoration: underline; font-size: 12.5px; font-weight: 600; }
    .auth-foot button:hover { color: #f26522; }
  </style>
</head>
<body>
  <main class="auth-wrap">
    <a class="auth-brand" href="{{ url('/') }}">
      <img src="{{ asset('assets/logo.svg') }}" alt="Universe Tech logo">
      <span class="brand-text">Universe<b>Tech</b></span>
    </a>

    <section class="auth-card">
      <h1>Verify it's you</h1>
      <p class="sub">Pick any one method below to receive your one-time login code.</p>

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

      <div class="method-tabs" role="tablist">
        <button type="button" class="method-tab active" data-tab="email">
          <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="4" width="20" height="16" rx="2"/><path d="m2 7 10 6L22 7"/></svg>
          Email
        </button>
        <button type="button" class="method-tab {{ $hasPhone ? '' : 'disabled' }}" data-tab="sms" {{ $hasPhone ? '' : 'disabled title="No mobile number on file"' }}>
          <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="6" y="2" width="12" height="20" rx="2"/><path d="M11 18h2"/></svg>
          Mobile SMS
        </button>
        <button type="button" class="method-tab" data-tab="totp">
          <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3a9 9 0 0 1 9 9h-4a5 5 0 0 0-5-5V3z"/><path d="M12 7V3a9 9 0 0 0-9 9h4a5 5 0 0 1 5-5z"/><path d="M7 12H3a9 9 0 0 0 9 9v-4a5 5 0 0 1-5-5z"/><circle cx="12" cy="12" r="2"/></svg>
          Authenticator
        </button>
      </div>

      @php
        $maskedEmail = substr($user->email, 0, 2).'***'.substr($user->email, (int) strpos($user->email, '@'));
        $maskedPhone = $user->phone ? substr($user->phone, 0, 5).'***'.substr($user->phone, -3) : null;
      @endphp

      {{-- EMAIL --}}
      <div class="method-panel active" data-panel="email">
        <p class="panel-hint">We'll send a 6-digit code to <b>{{ $maskedEmail }}</b>. It expires in 10 minutes.</p>

        @if ($demoOtp && $demoOtpChannel === 'email')
          <div class="demo-box">
            <div>
              <div class="demo-label">Demo mode — email code</div>
              <div class="demo-code js-copy-target">{{ $demoOtp }}</div>
            </div>
            <button type="button" class="demo-copy js-copy">Copy</button>
          </div>
          <p class="demo-note">Development only: the code is shown here instead of being emailed. Disable with OTP_DEMO_MODE=false.</p>
        @endif

        <form method="post" action="{{ route('admin.two-factor.send') }}" class="send-row">
          @csrf
          <input type="hidden" name="channel" value="email">
          <button class="btn-ghost" type="submit">{{ $demoOtp && $demoOtpChannel === 'email' ? 'Send a new code' : 'Send code to email' }}</button>
        </form>

        <form method="post" action="{{ route('admin.two-factor.verify') }}">
          @csrf
          <div class="code-field">
            <input type="text" name="code" inputmode="numeric" pattern="[0-9]*" maxlength="6" autocomplete="one-time-code" placeholder="••••••" required>
            <button class="btn-dark" type="submit">Verify</button>
          </div>
        </form>
      </div>

      {{-- SMS --}}
      <div class="method-panel" data-panel="sms">
        @if ($hasPhone)
          <p class="panel-hint">We'll text a 6-digit code to <b>{{ $maskedPhone }}</b>. It expires in 10 minutes.</p>

          @if ($demoOtp && $demoOtpChannel === 'sms')
            <div class="demo-box">
              <div>
                <div class="demo-label">Demo mode — SMS code</div>
                <div class="demo-code js-copy-target">{{ $demoOtp }}</div>
              </div>
              <button type="button" class="demo-copy js-copy">Copy</button>
            </div>
            <p class="demo-note">Development only: the code is shown here instead of being texted. Disable with OTP_DEMO_MODE=false.</p>
          @endif

          <form method="post" action="{{ route('admin.two-factor.send') }}" class="send-row">
            @csrf
            <input type="hidden" name="channel" value="sms">
            <button class="btn-ghost" type="submit">{{ $demoOtp && $demoOtpChannel === 'sms' ? 'Send a new code' : 'Send code by SMS' }}</button>
          </form>

          <form method="post" action="{{ route('admin.two-factor.verify') }}">
            @csrf
            <div class="code-field">
              <input type="text" name="code" inputmode="numeric" pattern="[0-9]*" maxlength="6" autocomplete="one-time-code" placeholder="••••••" required>
              <button class="btn-dark" type="submit">Verify</button>
            </div>
          </form>
        @else
          <p class="panel-hint">No mobile number is on file for this account. Use the <b>email</b> or <b>authenticator</b> option instead, or add a phone number to your admin profile first.</p>
        @endif
      </div>

      {{-- AUTHENTICATOR --}}
      <div class="method-panel" data-panel="totp">
        @if ($totpEnrolled)
          <p class="panel-hint">Open <b>Google Authenticator</b> (or any TOTP app) and enter the 6-digit code it shows for Universe Tech. A recovery code works too.</p>

          @if ($demoMode && $demoTotp)
            <div class="demo-box">
              <div>
                <div class="demo-label">Demo mode — current authenticator code</div>
                <div class="demo-code js-copy-target">{{ $demoTotp }}</div>
              </div>
              <button type="button" class="demo-copy js-copy">Copy</button>
            </div>
            <p class="demo-note">Development only: the live TOTP code is shown here. It refreshes every 30 seconds. Disable with OTP_DEMO_MODE=false.</p>
          @endif
        @else
          <p class="panel-hint">Google Authenticator isn't set up for this account yet. You can still sign in with the <b>email</b> code above — or connect the app below (optional, works offline).</p>
        @endif

        @if ($totpEnrolled)
          <form method="post" action="{{ route('admin.two-factor.verify') }}">
            @csrf
            <div class="code-field">
              <input type="text" name="code" maxlength="12" autocomplete="one-time-code" placeholder="••••••" required>
              <button class="btn-dark" type="submit">Verify</button>
            </div>
          </form>
        @else
          <div class="enroll">
            <button type="button" class="enroll-toggle" id="enroll-toggle">
              <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 5v14M5 12h14"/></svg>
              Set up Google Authenticator
            </button>
            <div class="enroll-body" id="enroll-body">
              <p><b>1.</b> Install Google Authenticator, Authy or any TOTP app on your phone.<br>
                 <b>2.</b> Add an account → <b>Enter a setup key</b>, then paste this key (or tap the link on your phone):</p>
              <div class="secret-box">
                <span class="secret-key" id="tf-secret">{{ $enrollmentSecret }}</span>
                <button type="button" class="mini-copy" id="tf-copy">Copy</button>
              </div>
              <a class="otp-link" href="{{ $enrollmentOtpauth }}">{{ $enrollmentOtpauth }}</a>
              <p style="margin-top:14px;"><b>3.</b> Enter the 6-digit code the app shows now to connect it:</p>
              @if ($demoMode && isset($demoEnrollTotp))
                <div class="demo-box">
                  <div>
                    <div class="demo-label">Demo mode — current code for this key</div>
                    <div class="demo-code js-copy-target">{{ $demoEnrollTotp }}</div>
                  </div>
                  <button type="button" class="demo-copy js-copy">Copy</button>
                </div>
              @endif
              <form method="post" action="{{ route('admin.two-factor.confirm') }}">
                @csrf
                <div class="code-field">
                  <input type="text" name="code" inputmode="numeric" pattern="[0-9]*" maxlength="6" autocomplete="one-time-code" placeholder="••••••" required>
                  <button class="btn-dark" type="submit">Connect App</button>
                </div>
              </form>
            </div>
          </div>
        @endif
      </div>

      <p class="auth-foot">
        Signing in as <b style="color:#454b52;">{{ $maskedEmail }}</b> &nbsp;·&nbsp;
        <form method="post" action="{{ route('admin.two-factor.cancel') }}">@csrf<button type="submit">cancel and go back</button></form>
      </p>
    </section>
  </main>

  <script>
    // method tabs
    document.querySelectorAll('.method-tab').forEach(function (tab) {
      tab.addEventListener('click', function () {
        document.querySelectorAll('.method-tab').forEach(function (t) { t.classList.remove('active'); });
        document.querySelectorAll('.method-panel').forEach(function (p) { p.classList.remove('active'); });
        tab.classList.add('active');
        document.querySelector('[data-panel="' + tab.dataset.tab + '"]').classList.add('active');
      });
    });

    // optional authenticator enrollment
    var et = document.getElementById('enroll-toggle');
    if (et) {
      et.addEventListener('click', function () {
        document.getElementById('enroll-body').classList.toggle('open');
      });
    }

    // secret copy
    var sc = document.getElementById('tf-copy');
    if (sc) {
      sc.addEventListener('click', function () {
        if (navigator.clipboard) { navigator.clipboard.writeText(document.getElementById('tf-secret').textContent); }
        sc.textContent = 'Copied';
      });
    }

    // demo code copy
    document.querySelectorAll('.js-copy').forEach(function (btn) {
      btn.addEventListener('click', function () {
        var code = btn.closest('.demo-box').querySelector('.js-copy-target').textContent;
        if (navigator.clipboard) { navigator.clipboard.writeText(code); }
        btn.textContent = 'Copied';
      });
    });
  </script>
</body>
</html>
