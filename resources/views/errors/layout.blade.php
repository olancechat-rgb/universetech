<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="robots" content="noindex,follow">
  <title>@yield('title', 'Page not found — Universe Tech')</title>
  <link rel="icon" type="image/svg+xml" href="{{ asset('assets/favicon.svg') }}">
  <style>
    *, *::before, *::after { box-sizing: border-box; }
    html { -webkit-text-size-adjust: 100%; }
    body {
      margin: 0;
      min-height: 100vh;
      font-family: 'Segoe UI', Arial, Helvetica, sans-serif;
      font-size: 15px;
      line-height: 1.55;
      color: #232a33;
      background:
        radial-gradient(1100px 520px at 85% -10%, rgba(242,101,34,.10), transparent 60%),
        radial-gradient(900px 480px at -10% 110%, rgba(22,32,46,.10), transparent 55%),
        #f4f5f7;
    }
    a { text-decoration: none; }
    img { max-width: 100%; display: block; }

    .err-shell { min-height: 100vh; display: flex; flex-direction: column; }
    .err-top {
      width: 100%; max-width: 1120px; margin: 0 auto;
      padding: 22px 24px; display: flex; align-items: center; justify-content: space-between; gap: 16px;
    }
    .err-brand { display: inline-flex; align-items: center; gap: 11px; }
    .err-brand-text { font-size: 22px; font-weight: 800; color: #16202e; letter-spacing: .2px; }
    .err-brand-text b { color: #f26522; font-weight: 800; }
    .err-top-link {
      font-size: 13.5px; font-weight: 700; color: #16202e;
      padding: 8px 14px; border: 1px solid #d2d7de; border-radius: 9px; background: #ffffff;
      transition: border-color .15s, color .15s;
    }
    .err-top-link:hover { border-color: #16202e; color: #f26522; }

    .err-main { flex: 1; display: flex; align-items: center; justify-content: center; padding: 10px 20px 30px; }
    .err-card {
      width: 100%; max-width: 720px; text-align: center;
      background: #ffffff; border: 1px solid #e4e7ec; border-radius: 22px;
      padding: 42px 44px 38px;
      box-shadow: 0 22px 60px rgba(15,21,29,.10), 0 2px 6px rgba(15,21,29,.05);
    }
    .err-art { display: flex; flex-direction: column; align-items: center; gap: 6px; margin-bottom: 10px; }
    .err-badge {
      display: inline-flex; align-items: center; gap: 7px;
      font-size: 11px; font-weight: 800; letter-spacing: 1.6px; text-transform: uppercase;
      color: #c9531b; background: #fdeadd; border-radius: 999px; padding: 6px 13px;
    }
    .err-badge::before { content: ""; width: 6px; height: 6px; border-radius: 50%; background: #f26522; }
    .err-ghost {
      font-size: clamp(92px, 21vw, 158px); font-weight: 900; line-height: .95; letter-spacing: -4px;
      background: linear-gradient(122deg, #16202e 32%, #33475f 58%, #f26522 100%);
      -webkit-background-clip: text; background-clip: text; color: transparent;
      padding: 0 6px;
    }
    .err-card h1 { margin: 4px 0 0; font-size: clamp(22px, 3.4vw, 28px); font-weight: 800; color: #16202e; letter-spacing: -.2px; }
    .err-lead { margin: 12px auto 24px; max-width: 54ch; font-size: 15px; line-height: 1.7; color: #5f656d; }

    .err-search { display: flex; gap: 8px; max-width: 460px; margin: 0 auto 16px; }
    .err-search input {
      flex: 1; min-width: 0; padding: 12px 14px; font: inherit; font-size: 14px; color: #16202e;
      background: #fafafa; border: 1px solid #c9cdd2; border-radius: 10px; outline: none;
      transition: border-color .15s, box-shadow .15s, background .15s;
    }
    .err-search input:focus { border-color: #16202e; background: #fff; box-shadow: 0 0 0 3px rgba(22,32,46,.08); }
    .err-search button {
      flex: none; border: 0; cursor: pointer; border-radius: 10px; padding: 12px 18px;
      background: #16202e; color: #fff; font: inherit; font-size: 14px; font-weight: 700;
      transition: background .15s;
    }
    .err-search button:hover { background: #2b3f55; }

    .err-links { display: flex; flex-wrap: wrap; justify-content: center; gap: 6px 18px; margin: 0 0 24px; font-size: 13.5px; font-weight: 600; }
    .err-links a { color: #454b52; }
    .err-links a:hover { color: #f26522; }

    .err-actions { display: flex; flex-wrap: wrap; justify-content: center; gap: 10px; }
    .err-btn {
      display: inline-flex; align-items: center; justify-content: center; gap: 8px;
      padding: 12px 22px; border-radius: 10px; font-size: 14px; font-weight: 700;
      background: #ffffff; color: #16202e; border: 1px solid #d2d7de;
      transition: border-color .15s, background .15s, transform .15s;
    }
    .err-btn:hover { border-color: #16202e; background: #fafafa; }
    .err-btn-primary { background: #f26522; border-color: #f26522; color: #ffffff; }
    .err-btn-primary:hover { background: #d5541a; border-color: #d5541a; }

    .err-foot { text-align: center; padding: 6px 20px 28px; font-size: 12.5px; color: #8b9096; }
    .err-foot a { color: #454b52; font-weight: 600; }
    .err-foot a:hover { color: #f26522; }

    @media (max-width: 560px) {
      .err-card { padding: 30px 20px 28px; border-radius: 18px; }
      .err-ghost { letter-spacing: -2px; }
      .err-search { flex-direction: column; }
      .err-search button { width: 100%; }
      .err-top { padding: 16px 16px; }
    }
  </style>
</head>
<body>
  <div class="err-shell">
    <header class="err-top">
      <a class="err-brand" href="{{ url('/') }}">
        <img src="{{ asset('assets/logo.svg') }}" alt="Universe Tech" width="40" height="40">
        <span class="err-brand-text">Universe<b>Tech</b></span>
      </a>
      <a class="err-top-link" href="{{ url('/') }}">Home</a>
    </header>

    <main class="err-main">
      <section class="err-card">
        <div class="err-art">
          <span class="err-badge">@yield('badge', 'Error')</span>
          <span class="err-ghost" aria-hidden="true">@yield('code', '404')</span>
        </div>
        <h1>@yield('heading', 'Page not found')</h1>
        <p class="err-lead">@yield('message', 'The page you are looking for does not exist or has been moved.')</p>

        @yield('extra')

        <div class="err-actions">
          <a class="err-btn err-btn-primary" href="{{ url('/') }}">Back to Home</a>
          <a class="err-btn" href="{{ url('/contact') }}">Contact Support</a>
        </div>
      </section>
    </main>

    <footer class="err-foot">
      Need a hand? Hotline <b>16793</b> &nbsp;·&nbsp; <a href="mailto:support@universetech.com.bd">support@universetech.com.bd</a>
    </footer>
  </div>
</body>
</html>
