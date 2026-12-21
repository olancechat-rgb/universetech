@extends('layouts.dashboard', ['dashSection' => 'admin'])
@section('title', 'Admin Dashboard — Universe Tech')
@section('content')
      @php $u = auth('admin')->user(); @endphp
      <div class="db-page-head">
        <h1>Admin Dashboard</h1>
        <p>Platform KPIs, catalog control, vendors and orders.</p>
      </div>

      <div style="background:#fff;border:1px solid #e4e7ec;border-radius:12px;padding:42px 32px;text-align:center;">
        <div style="font-size:38px;line-height:1;margin-bottom:12px;">🛠️</div>
        <h2 style="margin:0 0 8px;font-size:20px;">Super admin panel arrives in Phase 6</h2>
        <p style="margin:0 auto;max-width:560px;color:#69707c;font-size:14px;">
          Signed in as <b>{{ $u->name }}</b> ({{ $u->role?->name }}) · {{ $u->email }}.
          Full catalog control, vendor verification, order oversight, coupons, banners, CMS and
          reports get wired here in Phase 6 — on this exact layout.
        </p>
        <p style="margin:16px 0 0;font-size:13px;color:#9aa1ac;">Phase 1 — admin authentication verified ✓</p>
      </div>
@endsection
