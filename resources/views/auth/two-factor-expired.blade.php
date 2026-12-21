<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="robots" content="noindex">
  <title>Session Expired — Universe Tech Admin</title>
  <link rel="icon" type="image/svg+xml" href="{{ asset('assets/favicon.svg') }}">
  <link rel="stylesheet" href="{{ asset('css/style.css') }}">
  <style>
    body { margin: 0; min-height: 100vh; display: flex; align-items: center; justify-content: center; background: #dddddd; font-family: inherit; }
    .expired-card {
      width: min(400px, 92vw); background: #ffffff; border: 1px solid #d0d0d0;
      border-radius: 16px; padding: 32px; text-align: center;
      box-shadow: 0 14px 34px rgba(23,25,28,.14);
    }
    .expired-ico { width: 48px; height: 48px; border-radius: 12px; background: #f0f0f0; color: #5f656d; display: flex; align-items: center; justify-content: center; margin: 0 auto 14px; }
    .expired-card h1 { color: #17191c; font-size: 19px; margin: 0 0 8px; }
    .expired-card p { color: #5f656d; font-size: 13.5px; line-height: 1.6; margin: 0 0 20px; }
    .btn-dark {
      display: inline-flex; border: 0; border-radius: 9px; cursor: pointer; text-decoration: none;
      background: #17191c; color: #ffffff; padding: 11px 20px; font-size: 13.5px; font-weight: 700; font-family: inherit;
    }
    .btn-dark:hover { background: #2b2f36; }
  </style>
</head>
<body>
  <div class="expired-card">
    <div class="expired-ico">
      <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 3"/></svg>
    </div>
    <h1>Session expired</h1>
    <p>Your verification session timed out. Please sign in again to get a fresh code.</p>
    <a class="btn-dark" href="{{ route('admin.login') }}">Back to Admin Login</a>
  </div>
</body>
</html>
