<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="robots" content="noindex,nofollow">
  <title>Email Verification — Universe Tech</title>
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
      width: min(440px, 100%);
      background: #ffffff;
      border: 1px solid #d0d0d0;
      border-radius: 16px;
      padding: 30px 30px 24px;
      box-shadow: 0 14px 34px rgba(23,25,28,.14);
    }
    .mail-badge {
      width: 46px; height: 46px; border-radius: 12px;
      background: #fdeadd; color: #f26522;
      display: flex; align-items: center; justify-content: center;
      margin: 0 0 14px;
    }
    .auth-card h1 { margin: 0 0 6px; font-size: 21px; font-weight: 800; color: #17191c; }
    .auth-card .sub { margin: 0 0 20px; font-size: 13.5px; line-height: 1.65; color: #5f656d; }
    .auth-card .sub b { color: #17191c; }

    .form-errors {
      background: #fdeeee; border: 1px solid #e5b4b4; color: #a33a3a;
      border-radius: 9px; padding: 10px 14px; font-size: 13px; margin: 0 0 16px; list-style: none;
    }
    .form-status {
      background: #eef7ef; border: 1px solid #b7dcc0; color: #2c7a3f;
      border-radius: 9px; padding: 10px 14px; font-size: 13px; margin: 0 0 16px;
    }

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
      white-space: nowrap;
    }
    .btn-dark:hover { background: #2b2f36; }
    .btn-ghost {
      border: 1px solid #c9cdd2; border-radius: 9px; cursor: pointer; background: #ffffff; color: #17191c;
      padding: 9px 14px; font-size: 13px; font-weight: 700; font-family: inherit; transition: border-color .15s, background .15s;
    }
    .btn-ghost:hover { border-color: #17191c; background: #fafafa; }
    .btn-ghost:disabled { color: #9aa0a6; border-color: #e2e2e2; cursor: not-allowed; background: #fafafa; }

    .help-row {
      display: flex; align-items: center; justify-content: space-between; gap: 10px;
      margin-top: 18px; padding-top: 16px; border-top: 1px solid #ececec;
    }
    .help-row form { display: inline; margin: 0; }
    .help-row .link-btn {
      all: unset; cursor: pointer; font-size: 13px; font-weight: 700; color: #454b52;
    }
    .help-row .link-btn:hover { color: #f26522; }
    .help-hint { margin: 14px 0 0; font-size: 12px; line-height: 1.6; color: #8b9096; }
    .auth-foot { text-align: center; margin-top: 18px; font-size: 12.5px; color: #7a8087; }
    .auth-foot a { color: #454b52; font-weight: 600; }
    .auth-foot a:hover { color: #f26522; }
  </style>
</head>
<body>
  <main class="auth-wrap">
    <a class="auth-brand" href="{{ url('/') }}">
      <img src="{{ asset('assets/logo.svg') }}" alt="Universe Tech logo">
      <span class="brand-text">Universe<b>Tech</b></span>
    </a>

    <section class="auth-card">
      <div class="mail-badge">
        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="4" width="20" height="16" rx="2"/><path d="m2 7 10 6L22 7"/></svg>
      </div>
      <h1>Check your email</h1>
      <p class="sub">We emailed a 6-digit verification code to <b>{{ $maskedEmail }}</b>. Enter the code below to finish signing in — it expires in 10 minutes.</p>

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

      <form method="post" action="{{ $verifyUrl }}" autocomplete="off">
        @csrf
        <div class="code-field">
          <input type="text" name="code" inputmode="numeric" pattern="[0-9]*" maxlength="6" autocomplete="one-time-code" placeholder="••••••" aria-label="6-digit verification code" required autofocus>
          <button class="btn-dark" type="submit">Verify</button>
        </div>
      </form>

      <div class="help-row">
        <form method="post" action="{{ $sendUrl }}">
          @csrf
          <button class="btn-ghost" type="submit" id="resend-btn">Resend code</button>
        </form>
        <form method="post" action="{{ $cancelUrl }}">
          @csrf
          <button class="link-btn" type="submit">Use a different account</button>
        </form>
      </div>

      <p class="help-hint">Can't find it? Check the Spam / Promotions folder of <b>{{ $maskedEmail }}</b> and make sure the code you enter is the newest one.</p>
    </section>

    <p class="auth-foot">Trouble signing in? Call hotline <b>16793</b>, 9:00 AM – 9:00 PM &nbsp;·&nbsp; <a href="{{ $loginUrl }}">Back to sign in</a></p>
  </main>

  <script>
    // digits only in the code box
    document.querySelectorAll('.code-field input').forEach(function (input) {
      input.addEventListener('input', function () {
        var clean = input.value.replace(/\D/g, '').slice(0, 6);
        if (clean !== input.value) { input.value = clean; }
      });
    });
  </script>
</body>
</html>
