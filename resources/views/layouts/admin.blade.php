<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>@yield('title', 'Super Admin Dashboard — Universe Tech')</title>
  <link rel="icon" type="{{ \App\Support\SiteAppearance::faviconType() }}" href="{{ \App\Support\SiteAppearance::faviconUrl() }}">
  <meta name="csrf-token" content="{{ csrf_token() }}">
  <link rel="stylesheet" href="{{ asset('css/style.css') }}">
  <link rel="stylesheet" href="{{ asset('css/dashboard.css') }}">
  <link rel="stylesheet" href="{{ asset('css/admin.css') }}">
  @stack('styles')
</head>
<body class="dash-body admin-shell">

  @include('partials.admin.header')
  @include('partials.admin.sidebar')
  <div class="db-backdrop"></div>

  <div class="ad-main">
    <main class="ad-content">
      @if (session('two_factor_recovery_codes'))
        <div style="background:#fff;border:1px solid #d9dde2;border-left:4px solid #1e8e3e;border-radius:9px;padding:16px 18px;margin-bottom:16px;">
          <b style="font-size:15px;">Two-factor enabled ✓ — save these recovery codes now</b>
          <p style="margin:6px 0 10px;font-size:13px;color:#69707c;">Each code works once if you ever lose your authenticator. They will not be shown again.</p>
          <div style="display:grid;grid-template-columns:repeat(4,1fr);gap:8px;max-width:460px;">
            @foreach (session('two_factor_recovery_codes') as $rc)
              <code style="background:#f6f8fa;border:1px solid #e4e7ec;border-radius:6px;padding:6px 8px;font-weight:700;text-align:center;letter-spacing:1px;">{{ $rc }}</code>
            @endforeach
          </div>
        </div>
      @endif
      @include('partials.public.alerts')
      @yield('content')
    </main>
  </div>

  <script src="{{ asset('js/placeholder.js') }}" defer></script>
  <script src="{{ asset('js/dashboard.js') }}" defer></script>
  <script src="{{ asset('js/admin.js') }}" defer></script>
  @stack('scripts')
</body>
</html>
