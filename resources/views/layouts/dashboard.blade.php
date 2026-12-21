<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>@yield('title', 'Dashboard — Universe Tech')</title>
  <link rel="icon" type="image/svg+xml" href="{{ asset('assets/favicon.svg') }}">
  <link rel="stylesheet" href="{{ asset('css/style.css') }}">
  <link rel="stylesheet" href="{{ asset('css/dashboard.css') }}">
  @stack('styles')
</head>
<body class="dash-body">

  @include('partials.dashboard.sidebar-'.$dashSection)
  <div class="db-backdrop"></div>

  <div class="db-main">
    @include('partials.dashboard.topbar')

    <main class="db-content">
      @include('partials.public.alerts')
      @yield('content')
    </main>
  </div>

  <script src="{{ asset('js/placeholder.js') }}" defer></script>
  <script src="{{ asset('js/dashboard.js') }}" defer></script>
  @stack('scripts')
</body>
</html>
