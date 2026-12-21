@extends('layouts.dashboard', ['dashSection' => 'account'])
@section('title', 'My Account Dashboard — Universe Tech')
@section('content')
      <div class="db-page-head">
        <h1>My Account</h1>
        <p>Orders, wishlist, reward points and returns at a glance.</p>
      </div>

      <div style="background:#fff;border:1px solid #e4e7ec;border-radius:12px;padding:42px 32px;text-align:center;">
        <div style="font-size:38px;line-height:1;margin-bottom:12px;">📦</div>
        <h2 style="margin:0 0 8px;font-size:20px;">Customer dashboard arrives in Phase 4</h2>
        <p style="margin:0 auto;max-width:560px;color:#69707c;font-size:14px;">
          The shell you see — sidebar, topbar, layout — is the final one from the Universe Tech template.
          Real data (orders, wishlist, returns, reward wallet) gets wired here in Phase 4 of the
          development plan.
        </p>
        <p style="margin:16px 0 0;font-size:13px;color:#9aa1ac;">Phase 0 — foundation verified ✓</p>
      </div>
@endsection
