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
    .login-brand:hover .logo-text { color: #fff; }
    .login-card {
      width: min(430px, 100%);
      background: #16202e;
      border: 1px solid rgba(255,255,255,.10);
      border-radius: 16px;
      padding: 30px 30px 24px;
      box-shadow: 0 18px 50px rgba(0,0,0,.45);
    }
    .login-title { margin: 0 0 4px; font-size: 21px; font-weight: 800; color: #fff; }
    .login-sub { margin: 0 0 22px; font-size: 13.5px; color: #8d99a8; }
    .login-card .form-group { margin-bottom: 16px; }
    .login-card label { display: block; font-size: 12.5px; font-weight: 600; color: #b7c1cd; margin-bottom: 6px; letter-spacing: .3px; }
    .login-card .req { color: #f26522; }
    .login-card .input {
      background: #0f1621;
      border-color: #2c3849;
      color: #e8edf3;
    }
    .login-card .input::placeholder { color: #5d6a79; }
    .login-card .input:focus {
      border-color: #f26522;
      box-shadow: 0 0 0 3px rgba(242,101,34,.22);
      background: #0c1219;
    }
    .login-card .checkline { color: #b7c1cd; font-size: 13px; margin: 2px 0 18px; }
    .login-card .checkline input { accent-color: #f26522; }
    .login-error {
      border: 1px solid rgba(245,90,100,.5);
      background: rgba(245,90,100,.12);
      color: #ff9aa2;
      border-radius: 8px;
      padding: 10px 12px;
      font-size: 13px;
      margin-bottom: 16px;
    }
    .login-links { display: flex; justify-content: space-between; gap: 10px; flex-wrap: wrap; margin-top: 16px; font-size: 13px; }
    .login-links a { color: #9fb3c8; }
    .login-links a:hover { color: #f26522; }
    .login-foot { font-size: 12px; color: #5d6a79; text-align: center; }
    .login-foot a { color: #8d99a8; }
    @media (max-width: 576px) { .login-card { padding: 24px 18px 18px; } }
  </style>
</head>
<body class="dash-body">

  <main class="admin-login">
    <a class="login-brand" href="{{ url('/') }}" aria-label="Universe Tech home">
      <img src="{{ asset('assets/logo.svg') }}" alt="Universe Tech logo" width="46" height="46">
      <span class="logo-text">Universe<b>TECH</b></span>
    </a>

    <section class="login-card">
      <h1 class="login-title">Admin Console</h1>
      <p class="login-sub">Universe Tech back office — authorized staff only. All sign-ins are logged with IP and device.</p>

      @if ($errors->any())
        <div class="login-error">
          @foreach ($errors->all() as $message)
            <div>{{ $message }}</div>
          @endforeach
        </div>
      @endif
      @if (session('error'))
        <div class="login-error">{{ session('error') }}</div>
      @endif

      <form action="{{ route('admin.login.attempt') }}" method="POST">
        @csrf
        <div class="form-group">
          <label for="adminEmail">Work Email <span class="req">*</span></label>
          <input class="input" type="email" id="adminEmail" name="email" value="{{ old('email') }}" placeholder="admin@universetech.com" autocomplete="username" required>
        </div>

        <div class="form-group">
          <label for="adminPass">Password <span class="req">*</span></label>
          <input class="input" type="password" id="adminPass" name="password" placeholder="••••••••" autocomplete="current-password" required>
        </div>

        <label class="checkline">
          <input type="checkbox" name="remember" value="1">
          <span>Remember me on this device.</span>
        </label>

        <button class="btn btn-orange btn-block" type="submit">Sign In to Dashboard</button>

        <div class="login-links">
          <a href="{{ url('contact') }}">Contact IT Support</a>
          <a href="{{ url('/') }}">Back to storefront</a>
        </div>
      </form>
    </section>

    <p class="login-foot">© 2026 Universe Tech · Hotline 16793</p>
  </main>

</body>
</html>
