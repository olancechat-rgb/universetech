@extends('layouts.admin')
@section('title', 'Customers — Universe Tech Admin')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/crm.css') }}">
@endpush

@section('content')
  <div class="db-page-head">
    <div>
      <h1>Customers</h1>
      <p>{{ number_format($stats['total']) }} registered customers · {{ number_format($stats['active']) }} active · {{ number_format($stats['suspended']) }} suspended</p>
    </div>
    <div class="crm-actions">
      <a class="btn btn-ghost btn-sm" href="{{ route('admin.customers', ['status' => 'suspended']) }}">Suspended accounts</a>
      <a class="btn btn-orange btn-sm" href="{{ route('admin.customers.create') }}">+ Add Customer</a>
    </div>
  </div>

  @include('admin.partials.generated-password')

  <div class="stat-grid">
    <div class="stat-card">
      <span class="stat-ico blue">👥</span>
      <span><span class="stat-value">{{ number_format($stats['total']) }}</span><br><span class="stat-label">Total customers</span></span>
    </div>
    <div class="stat-card">
      <span class="stat-ico green">✓</span>
      <span><span class="stat-value">{{ number_format($stats['active']) }}</span><br><span class="stat-label">Active accounts</span></span>
    </div>
    <div class="stat-card">
      <span class="stat-ico red">⛔</span>
      <span><span class="stat-value">{{ number_format($stats['suspended']) }}</span><br><span class="stat-label">Suspended</span></span>
    </div>
    <div class="stat-card">
      <span class="stat-ico orange">🎁</span>
      <span><span class="stat-value">{{ number_format($stats['wallet']) }}</span><br><span class="stat-label">Wallet points (≈ {{ \App\Support\ProductCard::money((float) $stats['wallet']) }})</span></span>
    </div>
    <div class="stat-card">
      <span class="stat-ico blue">{{ \App\Support\Money::symbol() }}</span>
      <span><span class="stat-value">{{ \App\Support\ProductCard::money($stats['lifetime']) }}</span><br><span class="stat-label">Lifetime spend (non-cancelled)</span></span>
    </div>
  </div>

  <section class="db-panel">
    <form class="crm-toolbar" method="get" action="{{ route('admin.customers') }}">
      <div class="crm-search-wrap">
        <span class="crm-search-ico">
          <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="7"/><path d="M20 20l-3.6-3.6"/></svg>
        </span>
        <input class="input" id="crmSearch" type="search" name="q" value="{{ $search }}" placeholder="Quick search — name, phone or email…" autocomplete="off" aria-label="Search customers" aria-controls="crmSearchResults">
        <div class="crm-search-results" id="crmSearchResults" role="listbox" hidden></div>
      </div>
      <select class="select" name="status" onchange="this.form.submit()" aria-label="Filter by status" style="flex:0 0 auto;width:auto;min-width:150px;">
        <option value="">All statuses</option>
        <option value="active" @selected($status === 'active')>Active only</option>
        <option value="suspended" @selected($status === 'suspended')>Suspended only</option>
      </select>
      <button class="btn btn-sm" type="submit">Search</button>
      @if ($search !== '' || $status !== '')
        <a class="btn btn-ghost btn-sm" href="{{ route('admin.customers') }}">Clear</a>
      @endif
      <span class="crm-hint" style="margin-left:auto;">Tip: results appear as you type — press Enter to open the first match.</span>
    </form>

    <div class="db-table-wrap">
      <table class="db-table">
        <thead>
          <tr>
            <th>Customer</th>
            <th>Contact</th>
            <th>Joined</th>
            <th>Orders</th>
            <th>Lifetime spend</th>
            <th>Wallet</th>
            <th>Status</th>
            <th>Actions</th>
          </tr>
        </thead>
        <tbody>
          @forelse ($customers as $customer)
            <tr>
              <td>
                <div class="crm-cust">
                  <span class="crm-avatar">{{ $customer->initials() }}</span>
                  <span style="min-width:0;">
                    <a href="{{ route('admin.customers.show', $customer) }}"><b>{{ $customer->name }}</b></a>
                    <span class="crm-sub">#{{ $customer->id }} · {{ $customer->gender ? ucfirst($customer->gender) : '—' }}</span>
                  </span>
                </div>
              </td>
              <td>
                <a href="mailto:{{ $customer->email }}" style="color:#1f2937;text-decoration:none;">{{ $customer->email }}</a>
                <span class="crm-sub">{{ $customer->phone ?? '—' }}@if ($customer->alt_phone) · {{ $customer->alt_phone }}@endif</span>
              </td>
              <td>{{ \App\Support\Clock::display($customer->created_at, 'd M Y') }}</td>
              <td>{{ $customer->orders_count }}</td>
              <td class="num">{{ \App\Support\ProductCard::money((float) $customer->lifetime) }}</td>
              <td><b>{{ number_format((int) $customer->reward_points) }}</b> <span class="crm-sub" style="display:inline;">pts</span></td>
              <td><span class="pill {{ $customer->is_active ? 'success' : 'danger' }}">{{ $customer->is_active ? 'Active' : 'Suspended' }}</span></td>
              <td>
                <div class="crm-actions">
                  <a class="btn btn-ghost btn-sm" href="{{ route('admin.customers.show', $customer) }}">View</a>
                  <a class="btn btn-ghost btn-sm" href="{{ route('admin.customers.edit', $customer) }}">Edit</a>
                  @if ($customer->is_active)
                    <form method="post" action="{{ route('admin.customers.login-as', $customer) }}">
                      @csrf
                      <button class="btn btn-ghost btn-sm crm-login" type="submit" title="Sign in to the storefront as {{ $customer->name }}">Login as</button>
                    </form>
                  @endif
                  <form method="post" action="{{ route('admin.customers.toggle', $customer) }}">
                    @csrf
                    <button class="btn btn-ghost btn-sm {{ $customer->is_active ? 'crm-danger' : 'crm-ok' }}" type="submit">{{ $customer->is_active ? 'Suspend' : 'Activate' }}</button>
                  </form>
                </div>
              </td>
            </tr>
          @empty
            <tr>
              <td colspan="8" class="crm-empty-box">
                @if ($search !== '' || $status !== '')
                  No customers match “{{ $search }}”{{ $status !== '' ? ' ('.$status.')' : '' }}. <a href="{{ route('admin.customers') }}">Clear the filters</a> or <a href="{{ route('admin.customers.create') }}">add a customer</a>.
                @else
                  No customers yet — <a href="{{ route('admin.customers.create') }}">add the first customer</a>.
                @endif
              </td>
            </tr>
          @endforelse
        </tbody>
      </table>
    </div>
    @include('partials.pagination', ['paginator' => $customers, 'noun' => 'customers'])
  </section>
@endsection

@push('scripts')
<script>window.CRM_SEARCH_URL = @json(route('admin.customers.search'));</script>
<script src="{{ asset('js/crm.js') }}" defer></script>
@endpush
