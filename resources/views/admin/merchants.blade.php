@extends('layouts.admin')
@section('title', 'Merchants — Universe Tech Admin')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/crm.css') }}">
<link rel="stylesheet" href="{{ asset('css/merchants.css') }}">
@endpush

@section('content')
  <div class="db-page-head">
    <div>
      <h1>Merchants</h1>
      <p>Vendors &amp; hubs — accounts, sales, wallet and access. {{ number_format($stats['total']) }} merchants · {{ number_format($stats['approved']) }} approved · {{ number_format($stats['pending']) }} awaiting review · {{ number_format($stats['blocked']) }} blocked</p>
    </div>
    <div class="crm-actions">
      <a class="btn btn-ghost btn-sm" href="{{ route('admin.payouts') }}">Payout Requests</a>
      <a class="btn btn-ghost btn-sm" href="{{ route('admin.merchants', ['status' => 'blocked']) }}">Blocked accounts</a>
      <a class="btn btn-orange btn-sm" href="{{ route('admin.merchants.create') }}">+ Add Merchant</a>
    </div>
  </div>

  @include('admin.partials.generated-password')

  <div class="stat-grid mrc-stats">
    <div class="stat-card">
      <span class="stat-ico blue">🏬</span>
      <span><span class="stat-value">{{ number_format($stats['total']) }}</span><br><span class="stat-label">Total merchants</span></span>
    </div>
    <div class="stat-card">
      <span class="stat-ico green">✓</span>
      <span><span class="stat-value">{{ number_format($stats['approved']) }}</span><br><span class="stat-label">Approved &amp; selling @if ($stats['suspended'] > 0) · {{ $stats['suspended'] }} suspended @endif</span></span>
    </div>
    <div class="stat-card">
      <span class="stat-ico orange">⏳</span>
      <span><span class="stat-value">{{ number_format($stats['pending']) }}</span><br><span class="stat-label">Awaiting review</span></span>
    </div>
    <div class="stat-card">
      <span class="stat-ico red">⛔</span>
      <span><span class="stat-value">{{ number_format($stats['blocked']) }}</span><br><span class="stat-label">Blocked accounts</span></span>
    </div>
    <div class="stat-card">
      <span class="stat-ico blue">{{ \App\Support\Money::symbol() }}</span>
      <span><span class="stat-value">{{ \App\Support\ProductCard::money($stats['sales']) }}</span><br><span class="stat-label">Lifetime sales · {{ \App\Support\ProductCard::money($stats['commission']) }} commission</span></span>
    </div>
  </div>

  <section class="db-panel">
    <div class="db-tabs">
      <a class="{{ $status === '' ? 'active' : '' }}" href="{{ route('admin.merchants', array_filter(['q' => $search])) }}">All <span class="mrc-tab-n">{{ $stats['total'] }}</span></a>
      @foreach (['pending' => 'Pending', 'under_review' => 'Under review', 'approved' => 'Approved', 'rejected' => 'Rejected', 'suspended' => 'Suspended', 'blocked' => 'Blocked'] as $key => $label)
        <a class="{{ $status === $key ? 'active' : '' }}" href="{{ route('admin.merchants', array_filter(['status' => $key, 'q' => $search])) }}">{{ $label }} <span class="mrc-tab-n">{{ (int) ($counts[$key] ?? 0) }}</span></a>
      @endforeach
    </div>

    <form class="crm-toolbar" method="get" action="{{ route('admin.merchants') }}">
      @if ($status !== '')
        <input type="hidden" name="status" value="{{ $status }}">
      @endif
      <div class="crm-search-wrap">
        <span class="crm-search-ico">
          <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="7"/><path d="M20 20l-3.6-3.6"/></svg>
        </span>
        <input class="input" type="search" name="q" value="{{ $search }}" placeholder="Search shop, owner, email, phone or trade license…" autocomplete="off" aria-label="Search merchants">
      </div>
      <button class="btn btn-sm" type="submit">Search</button>
      @if ($search !== '' || $status !== '')
        <a class="btn btn-ghost btn-sm" href="{{ route('admin.merchants') }}">Clear</a>
      @endif
      @if ($search !== '')
        <span class="crm-hint" style="margin-left:auto;">{{ $vendors->total() }} {{ \Illuminate\Support\Str::plural('merchant', $vendors->total()) }} matching “{{ $search }}”</span>
      @endif
    </form>

    <div class="db-table-wrap">
      <table class="db-table">
        <thead>
          <tr>
            <th>Merchant</th>
            <th>Owner &amp; contact</th>
            <th class="num">Orders</th>
            <th class="num">Sales</th>
            <th class="num">Comm.</th>
            <th class="num">Wallet</th>
            <th>Status</th>
            <th>Actions</th>
          </tr>
        </thead>
        <tbody>
          @forelse ($vendors as $vendor)
            @php
              $owner = $vendor->user;
              $effectiveCommission = (float) ($vendor->commission_percent ?: \App\Models\Setting::get('vendor_commission_percent', '7.5'));
            @endphp
            <tr>
              <td>
                <div class="crm-cust">
                  <span class="crm-avatar {{ $vendor->isBlocked() ? 'is-blocked' : '' }}">{{ $vendor->initials() }}</span>
                  <span style="min-width:0;">
                    <a href="{{ route('admin.merchants.show', $vendor) }}"><b>{{ $vendor->shop_name }}</b></a>
                    <span class="crm-sub">#{{ $vendor->id }} · {{ $vendor->area ? $vendor->area.', ' : '' }}{{ $vendor->city }}@if ($vendor->warehouse) · <span class="mrc-hub">Hub: {{ $vendor->warehouse->code }}</span>@endif</span>
                  </span>
                </div>
              </td>
              <td>
                {{ $owner?->name ?? '—' }}
                <span class="crm-sub">{{ $vendor->email ?? $owner?->email ?? '—' }}</span>
                <span class="crm-sub">{{ $vendor->phone ?? $owner?->phone ?? '—' }}</span>
              </td>
              <td class="num">{{ number_format((int) $vendor->orders_count) }}</td>
              <td class="num">{{ \App\Support\ProductCard::money((float) ($vendor->sales_total ?? 0)) }}</td>
              <td class="num">{{ rtrim(rtrim(number_format($effectiveCommission, 2, '.', ''), '0'), '.') }}%</td>
              <td class="num">{{ \App\Support\ProductCard::money((float) ($vendor->wallet_balance ?? 0)) }}</td>
              <td>
                <span class="pill {{ $vendor->statusPill() }}">{{ $vendor->statusLabel() }}</span>
                @if ($vendor->isBlocked() && $vendor->blocked_reason)
                  <span class="crm-sub mrc-reason" title="{{ $vendor->blocked_reason }}">{{ \Illuminate\Support\Str::limit($vendor->blocked_reason, 34) }}</span>
                @endif
              </td>
              <td>
                <div class="mrc-row-actions">
                  <a class="btn btn-ghost btn-sm" href="{{ route('admin.merchants.show', $vendor) }}">Manage</a>
                  @if (! $vendor->isBlocked() && $owner && $owner->is_active && $owner->role?->key === 'vendor')
                    <form method="post" action="{{ route('admin.merchants.login-as', $vendor) }}">
                      @csrf
                      <button class="btn btn-ghost btn-sm crm-login" type="submit" title="Sign in to the vendor console as {{ $vendor->shop_name }}">Login as</button>
                    </form>
                  @endif
                </div>
              </td>
            </tr>
          @empty
            <tr>
              <td colspan="8" style="text-align:center;padding:30px;color:#69707c;">
                @if ($search !== '' || $status !== '')
                  No merchants match this filter. <a href="{{ route('admin.merchants') }}">Show all merchants</a>
                @else
                  No merchants yet — <a href="{{ route('admin.merchants.create') }}">add the first merchant</a> or share the public registration link.
                @endif
              </td>
            </tr>
          @endforelse
        </tbody>
      </table>
    </div>
    @include('partials.pagination', ['paginator' => $vendors, 'noun' => 'merchants'])
  </section>
@endsection
