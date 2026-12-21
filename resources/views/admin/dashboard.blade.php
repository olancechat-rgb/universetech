@extends('layouts.dashboard', ['dashSection' => 'admin'])
@section('title', 'Admin Dashboard — Universe Tech')

@push('styles')
<style>
    .alert-strip { display: grid; grid-template-columns: repeat(4, 1fr); gap: 12px; margin-bottom: 18px; }
    .alert-card { background: #fff; border: 1px solid #e4e7ec; border-radius: 12px; padding: 14px 16px; display: flex; align-items: center; gap: 12px; text-decoration: none; color: var(--text); }
    .alert-card:hover { border-color: #d5541a; }
    .alert-num { font-size: 24px; font-weight: 800; line-height: 1; }
    .alert-label { font-size: 12.5px; color: #69707c; }
    .tone-blue { color: #1558b8; } .tone-green { color: #1e8e3e; } .tone-orange { color: #c2660a; } .tone-red { color: #d93025; }
    .cat-bars { display: grid; gap: 12px; }
    .div-row { display: grid; grid-template-columns: 110px 1fr 120px; gap: 12px; align-items: center; font-size: 13.5px; }
    .div-track { height: 16px; border-radius: 999px; background: #eef0f3; overflow: hidden; }
    .div-fill { height: 100%; border-radius: 999px; background: linear-gradient(90deg, #1a6ee0, #4b93ee); display: block; }
    @media (max-width: 992px) { .alert-strip { grid-template-columns: repeat(2, 1fr); } }
</style>
@endpush

@section('content')
  <div class="db-page-head">
    <div>
      <h1>Universe Tech Admin</h1>
      <p>Today {{ $ordersToday }} orders · {{ $ordersWeek }} this week · live store data</p>
    </div>
    <div style="display:flex;gap:8px;flex-wrap:wrap;">
      <a class="btn btn-ghost btn-sm" href="{{ route('admin.orders') }}">All Orders</a>
      <a class="btn btn-orange btn-sm" href="{{ route('admin.reviews', ['status' => 'pending']) }}">Moderate Reviews</a>
    </div>
  </div>

  {{-- ==== action alerts ==== --}}
  <div class="alert-strip">
    @foreach ($alerts as $alert)
      <a class="alert-card" href="{{ $alert['url'] }}">
        <span class="alert-num tone-{{ $alert['tone'] }}">{{ $alert['count'] }}</span>
        <span class="alert-label">{{ $alert['label'] }}</span>
      </a>
    @endforeach
  </div>

  <div class="stat-grid">
    <div class="stat-card">
      <span class="stat-ico blue">৳</span>
      <span><span class="stat-value">{{ \App\Support\ProductCard::money($revenueToday) }}</span><br><span class="stat-label">Revenue today</span></span>
    </div>
    <div class="stat-card">
      <span class="stat-ico green">📈</span>
      <span><span class="stat-value">{{ \App\Support\ProductCard::money($revenueWeek) }}</span><br><span class="stat-label">Revenue — last 7 days</span></span>
    </div>
    <div class="stat-card">
      <span class="stat-ico orange">🧾</span>
      <span><span class="stat-value">{{ \App\Support\ProductCard::money($revenueLifetime) }}</span><br><span class="stat-label">Lifetime revenue (excl. cancelled)</span></span>
    </div>
    <div class="stat-card">
      <span class="stat-ico red">💰</span>
      <span><span class="stat-value">{{ \App\Support\ProductCard::money($commission) }}</span><br><span class="stat-label">Platform commission (delivered)</span></span>
    </div>
    <div class="stat-card">
      <span class="stat-ico blue">📦</span>
      <span><span class="stat-value">{{ $ordersWeek }}</span><br><span class="stat-label">Orders this week</span></span>
    </div>
    <div class="stat-card">
      <span class="stat-ico green">👥</span>
      <span><span class="stat-value">{{ number_format($customers) }}</span><br><span class="stat-label">Registered customers</span></span>
    </div>
    <div class="stat-card">
      <span class="stat-ico orange">🏬</span>
      <span><span class="stat-value">{{ \App\Models\Vendor::approved()->count() }}</span><br><span class="stat-label">Active hubs</span></span>
    </div>
    <div class="stat-card">
      <span class="stat-ico red">🗂️</span>
      <span><span class="stat-value">{{ number_format(\App\Models\Product::count()) }}</span><br><span class="stat-label">Catalog products</span></span>
    </div>
  </div>

  <div style="display:grid;grid-template-columns:1.4fr 1fr;gap:16px;align-items:start;">
    <div class="side-stack">
      {{-- ==== region chart ==== --}}
      <section class="db-panel">
        <div class="db-panel-head">
          <h2>Sales by Division — Last 30 Days</h2>
        </div>
        <div class="db-panel-body">
          @forelse ($byDivision as $row)
            <div class="div-row">
              <span style="font-weight:600;">{{ $row->ship_division ?: 'Unknown' }}</span>
              <span class="div-track"><span class="div-fill" style="width: {{ max(4, round((float) $row->revenue / $divMax * 100)) }}%;"></span></span>
              <span class="num" style="text-align:right;">{{ \App\Support\ProductCard::money((float) $row->revenue) }}<br><span style="font-size:11.5px;color:#69707c;">{{ $row->orders }} orders</span></span>
            </div>
          @empty
            <p style="margin:0;color:#69707c;font-size:13.5px;">No sales in the last 30 days.</p>
          @endforelse
        </div>
      </section>

      {{-- ==== recent orders ==== --}}
      <section class="db-panel">
        <div class="db-panel-head">
          <h2>Recent Orders</h2>
          <a class="btn btn-ghost btn-sm" href="{{ route('admin.orders') }}">All →</a>
        </div>
        <div class="db-table-wrap">
          <table class="db-table">
            <thead><tr><th>Order</th><th>Customer</th><th>Hub</th><th>Total</th><th>Payment</th><th>Status</th></tr></thead>
            <tbody>
              @foreach ($recentOrders as $order)
                <tr>
                  <td><a href="{{ route('admin.orders.show', $order) }}"><b>{{ $order->order_no }}</b></a></td>
                  <td>{{ \Illuminate\Support\Str::limit($order->customer_name, 18) }}</td>
                  <td>{{ \Illuminate\Support\Str::limit($order->vendor?->shop_name ?? '—', 20) }}</td>
                  <td class="num"><b>{{ \App\Support\ProductCard::money($order->total) }}</b></td>
                  <td><span class="pill {{ $order->payment_status === 'paid' ? 'success' : ($order->payment_status === 'refunded' ? 'danger' : 'pending') }}">{{ ucfirst($order->payment_status) }}</span></td>
                  <td>@include('partials.account.order-status-pill', ['status' => $order->status])</td>
                </tr>
              @endforeach
            </tbody>
          </table>
        </div>
      </section>
    </div>

    {{-- ==== top vendors ==== --}}
    <section class="db-panel">
      <div class="db-panel-head">
        <h2>Top Hubs by Revenue</h2>
        <a class="btn btn-ghost btn-sm" href="{{ route('admin.merchants') }}">Vendors →</a>
      </div>
      <div class="db-panel-body" style="display:grid;gap:12px;">
        @forelse ($topVendors as $vendor)
          <div style="display:flex;gap:12px;align-items:center;">
            <a href="{{ route('admin.merchants.show', $vendor) }}" style="flex:1;min-width:0;text-decoration:none;color:var(--text);">
              <b style="font-size:14px;">{{ \Illuminate\Support\Str::limit($vendor->shop_name, 24) }}</b><br>
              <span style="font-size:12.5px;color:#69707c;">{{ $vendor->orders_count }} orders · {{ $vendor->city }}</span>
            </a>
            <b class="num">{{ \App\Support\ProductCard::money((float) $vendor->revenue) }}</b>
          </div>
        @empty
          <p style="margin:0;color:#69707c;font-size:13.5px;">No vendor sales yet.</p>
        @endforelse
      </div>
    </section>
  </div>
@endsection
