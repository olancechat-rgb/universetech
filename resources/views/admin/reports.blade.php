@extends('layouts.admin')
@section('title', 'Reports — Universe Tech Admin')

@push('styles')
<style>
    .rep-bars { display: grid; gap: 10px; }
    .rep-row { display: grid; grid-template-columns: 110px 1fr 130px; gap: 12px; align-items: center; font-size: 13.5px; }
    .rep-track { height: 14px; border-radius: 999px; background: #eef0f3; overflow: hidden; }
    .rep-fill { height: 100%; border-radius: 999px; background: linear-gradient(90deg, #1f4468, #2f6fae); display: block; }
</style>
@endpush

@php
    $orderCount = $orders->count();
    $dayMax = max(1, $byDay->max() ?? 1);
    $catMax = max(1, $byCategory->max() ?? 1);
@endphp

@section('content')
  <div class="db-page-head">
    <div>
      <h1>Reports</h1>
      <p>{{ \App\Support\Clock::display($from, 'd M Y') }} → {{ \App\Support\Clock::display($to, 'd M Y') }}</p>
    </div>
    <form method="get" action="{{ route('admin.reports') }}" style="display:flex;gap:8px;align-items:center;">
      <label style="font-size:13px;color:#69707c;">From <input class="input" type="date" name="from" value="{{ \App\Support\Clock::display($from, 'Y-m-d') }}" style="width:auto;"></label>
      <label style="font-size:13px;color:#69707c;">To <input class="input" type="date" name="to" value="{{ \App\Support\Clock::display($to, 'Y-m-d') }}" style="width:auto;"></label>
      <button class="btn btn-sm" type="submit">Apply</button>
    </form>
  </div>

  <div class="stat-grid">
    <div class="stat-card"><span class="stat-ico blue">{{ \App\Support\Money::symbol() }}</span><span><span class="stat-value">{{ \App\Support\ProductCard::money($revenue) }}</span><br><span class="stat-label">Revenue</span></span></div>
    <div class="stat-card"><span class="stat-ico green">💰</span><span><span class="stat-value">{{ \App\Support\ProductCard::money($commission) }}</span><br><span class="stat-label">Platform commission</span></span></div>
    <div class="stat-card"><span class="stat-ico orange">📦</span><span><span class="stat-value">{{ number_format($orderCount) }}</span><br><span class="stat-label">Orders</span></span></div>
    <div class="stat-card"><span class="stat-ico red">🧾</span><span><span class="stat-value">{{ $orderCount > 0 ? \App\Support\ProductCard::money($revenue / $orderCount) : \App\Support\ProductCard::money(0) }}</span><br><span class="stat-label">Avg order value</span></span></div>
  </div>

  <div style="display:grid;grid-template-columns:1.5fr 1fr;gap:14px;align-items:start;">
    <div class="side-stack">
      <section class="db-panel">
        <div class="db-panel-head"><h2>Revenue by Day</h2></div>
        <div class="db-panel-body">
          <div class="rep-bars">
            @forelse ($byDay as $day => $dayRevenue)
              <div class="rep-row">
                <span style="font-weight:600;">{{ $day }}</span>
                <span class="rep-track"><span class="rep-fill" style="width: {{ max(3, round($dayRevenue / $dayMax * 100)) }}%;"></span></span>
                <span class="num" style="text-align:right;">{{ \App\Support\ProductCard::money($dayRevenue) }}</span>
              </div>
            @empty
              <p style="margin:0;color:#69707c;font-size:13.5px;">No orders in this window.</p>
            @endforelse
          </div>
        </div>
      </section>

      <section class="db-panel">
        <div class="db-panel-head"><h2>Top Products</h2></div>
        <div class="db-table-wrap">
          <table class="db-table">
            <thead><tr><th>Product</th><th class="num">Units</th><th class="num">Revenue</th></tr></thead>
            <tbody>
              @forelse ($topProducts as $row)
                <tr>
                  <td>{{ \Illuminate\Support\Str::limit($row['name'], 34) }}</td>
                  <td class="num">{{ $row['qty'] }}</td>
                  <td class="num"><b>{{ \App\Support\ProductCard::money($row['revenue']) }}</b></td>
                </tr>
              @empty
                <tr><td colspan="3" style="text-align:center;padding:24px;color:#69707c;">No sales in this window.</td></tr>
              @endforelse
            </tbody>
          </table>
        </div>
      </section>
    </div>

    <div class="side-stack">
      <section class="db-panel">
        <div class="db-panel-head"><h2>Sales by Category</h2></div>
        <div class="db-panel-body">
          <div class="rep-bars">
            @forelse ($byCategory->take(8) as $category => $revenue2)
              <div class="rep-row">
                <span style="font-weight:600;">{{ \Illuminate\Support\Str::limit($category, 14) }}</span>
                <span class="rep-track"><span class="rep-fill" style="width: {{ max(3, round($revenue2 / $catMax * 100)) }}%;"></span></span>
                <span class="num" style="text-align:right;">{{ \App\Support\ProductCard::money($revenue2) }}</span>
              </div>
            @empty
              <p style="margin:0;color:#69707c;font-size:13.5px;">No category sales.</p>
            @endforelse
          </div>
        </div>
      </section>

      <section class="db-panel">
        <div class="db-panel-head"><h2>Sales by Hub</h2></div>
        <div class="db-table-wrap">
          <table class="db-table">
            <thead><tr><th>Hub</th><th class="num">Revenue</th></tr></thead>
            <tbody>
              @forelse ($byVendor as $vendor)
                <tr>
                  <td><a href="{{ route('admin.merchants.show', $vendor) }}">{{ \Illuminate\Support\Str::limit($vendor->shop_name, 22) }}</a></td>
                  <td class="num"><b>{{ \App\Support\ProductCard::money((float) $vendor->revenue) }}</b></td>
                </tr>
              @empty
                <tr><td colspan="2" style="text-align:center;padding:24px;color:#69707c;">No hub sales.</td></tr>
              @endforelse
            </tbody>
          </table>
        </div>
      </section>
    </div>
  </div>
@endsection
