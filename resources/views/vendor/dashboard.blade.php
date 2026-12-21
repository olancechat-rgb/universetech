@extends('layouts.dashboard', ['dashSection' => 'vendor'])
@section('title', 'Vendor Dashboard — Universe Tech')
@section('content')
      @php
          $u = auth('vendor')->user();
          $vendor = $u->vendor;
          $status = $vendor?->status ?? 'pending';
          $statusBadge = match ($status) {
              'approved' => ['bg' => '#e6f6ec', 'color' => '#166534', 'text' => 'Approved hub ✓'],
              'rejected' => ['bg' => '#fdf0f0', 'color' => '#a12530', 'text' => 'Rejected'],
              'under_review' => ['bg' => '#fff7e0', 'color' => '#8a6100', 'text' => 'Under review'],
              'suspended' => ['bg' => '#fdf0f0', 'color' => '#a12530', 'text' => 'Suspended'],
              default => ['bg' => '#eef2f7', 'color' => '#334155', 'text' => 'Pending review'],
          };
      @endphp
      <div class="db-page-head">
        <h1>{{ $vendor?->shop_name ?? 'Vendor Dashboard' }}</h1>
        <p>Sales, orders, stock and payouts for your hub.</p>
      </div>

      <div style="background:#fff;border:1px solid #e4e7ec;border-radius:12px;padding:34px 30px;">
        <div style="display:flex;align-items:center;gap:12px;margin-bottom:18px;">
          <span style="background:{{ $statusBadge['bg'] }};color:{{ $statusBadge['color'] }};font-weight:700;font-size:13px;border-radius:999px;padding:6px 14px;">{{ $statusBadge['text'] }}</span>
          <span style="font-size:13px;color:#69707c;">Owner: {{ $u->name }} · {{ $u->email }}</span>
        </div>

        @if ($status === 'pending' || $status === 'under_review')
          <div style="text-align:center;padding:18px 0 6px;">
            <div style="font-size:36px;line-height:1;margin-bottom:10px;">🕒</div>
            <h2 style="margin:0 0 8px;font-size:19px;">Your application is being reviewed</h2>
            <p style="margin:0 auto;max-width:560px;color:#69707c;font-size:14px;">
              We verify every new hub before it goes live — trade license, address and payout details.
              Document upload opens on this page shortly; stock, orders and payouts unlock the moment your hub is approved
              (usually within 2 working days).
            </p>
          </div>
        @elseif ($status === 'rejected')
          <div style="text-align:center;padding:18px 0 6px;">
            <div style="font-size:36px;line-height:1;margin-bottom:10px;">❌</div>
            <h2 style="margin:0 0 8px;font-size:19px;">Application rejected</h2>
            <p style="margin:0 auto;max-width:560px;color:#69707c;font-size:14px;">Reason: {{ $vendor->rejection_reason ?? 'not specified' }}. Contact vendor support at hotline 16793 to appeal.</p>
          </div>
        @else
          <div style="text-align:center;padding:18px 0 6px;">
            <h2 style="margin:0 0 8px;font-size:19px;">Full vendor toolkit arrives in Phase 5</h2>
            <p style="margin:0 auto;max-width:560px;color:#69707c;font-size:14px;">Stock, order fulfillment, payouts and reports get wired here in Phase 5 — on this exact layout.</p>
          </div>
        @endif

        <p style="margin:16px 0 0;font-size:13px;color:#9aa1ac;text-align:center;">Phase 1 — vendor authentication &amp; onboarding verified ✓</p>
      </div>
@endsection
