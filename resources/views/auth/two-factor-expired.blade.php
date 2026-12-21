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
    body { margin: 0; min-height: 100vh; display: flex; align-items: center; justify-content: center; background: #10161f; font-family: inherit; }
    .expired-card { width: min(400px, 92vw); background: #16202e; border: 1px solid #26313f; border-radius: 16px; padding: 30px; text-align: center; }
    .expired-card h1 { color: #fff; font-size: 19px; margin: 0 0 8px; }
    .expired-card p { color: #9aa5b1; font-size: 13.5px; line-height: 1.6; margin: 0 0 18px; }
  </style>
</head>
<body>
  <div class="expired-card">
    <h1>Session expired</h1>
    <p>Your two-factor session timed out. Please sign in again.</p>
    <a class="btn btn-orange" href="{{ route('admin.login') }}" style="display:inline-flex;">Back to Admin Login</a>
  </div>
</body>
</html>
