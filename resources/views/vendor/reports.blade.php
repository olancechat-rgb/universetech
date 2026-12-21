@extends('layouts.dashboard', ['dashSection' => 'vendor'])
@section('title', 'Sales Reports — Universe Tech Vendor')

@push('styles')
<style>
    /* ---- merchant/reports page-specific ---- */
    .range-form { display: flex; gap: 12px; flex-wrap: wrap; align-items: flex-end; }
    .range-field label { display: block; font-size: 12.5px; font-weight: 600; margin-bottom: 5px; color: #69707c; }
    .range-field .input { width: 160px; }
    .range-presets { display: flex; gap: 8px; flex-wrap: wrap; margin-left: auto; }
    .range-presets a { font-size: 12.5px; font-weight: 600; padding: 5px 13px; border-radius: 999px; border: 1px solid #d2d7de; color: #232a33; text-decoration: none; }
    .range-presets a.active, .range-presets a:hover { border-color: #1b3a57; color: #1b3a57; background: #e8eef6; }
    .cat-bars { display: grid; gap: 14px; }
    .cat-row { display: grid; grid-template-columns: 110px 1fr 92px; gap: 12px; align-items: center; font-size: 13.5px; }
    .cat-row .cat-name { font-weight: 600; }
    .cat-track { height: 16px; border-radius: 999px; background: #eef0f3; overflow: hidden; }
    .cat-fill { height: 100%; border-radius: 999px; background: linear-gradient(90deg, #1f4468, #2f6fae); }
</style>
@endpush

@section('content')
  <div class="db-page-head">
    <div>
      <h1>Sales Reports</h1>
      <p>Delivered + shipped sales for {{ \App\Support\Clock::display($from, 'd M Y') }} → {{ \App\Support\Clock::display($to, 'd M Y') }}</p>
    </div>
  </div>

  <section class="db-panel" style="margin-bottom:18px;">
    <div class="db-panel-body">
      <form class="range-form" method="get" action="{{ route('vendor.reports') }}">
        <div class="range-field">
          <label for="rFrom">From</label>
          <input class="input" type="date" id="rFrom" name="from" value="{{ \App\Support\Clock::display($from, 'Y-m-d') }}">
        </div>
        <div class="range-field">
          <label for="rTo">To</label>
          <input class="input" type="date" id="rTo" name="to" value="{{ \App\Support\Clock::display($to, 'Y-m-d') }}">
        </div>
        <button class="btn btn-sm" type="submit">Apply</button>
        <div class="range-presets">
          <a href="{{ route('vendor.reports', ['from' => \App\Support\Clock::display(now()->subDays(6), 'Y-m-d'), 'to' => \App\Support\Clock::display(now(), 'Y-m-d')]) }}">Last 7 days</a>
          <a href="{{ route('vendor.reports', ['from' => \App\Support\Clock::display(now()->startOfMonth(), 'Y-m-d'), 'to' => \App\Support\Clock::display(now(), 'Y-m-d')]) }}">This month</a>
          <a href="{{ route('vendor.reports', ['from' => \App\Support\Clock::display(now()->subDays(29), 'Y-m-d'), 'to' => \App\Support\Clock::display(now(), 'Y-m-d')]) }}" class="active">Last 30 days</a>
        </div>
      </form>
    </div>
  </section>

  <div class="stat-grid">
    <div class="stat-card"><span class="stat-ico blue">🧾</span><span><span class="stat-value">{{ $orders->count() }}</span><br><span class="stat-label">Orders in range</span></span></div>
    <div class="stat-card"><span class="stat-ico green">{{ \App\Support\Money::symbol() }}</span><span><span class="stat-value">{{ \App\Support\ProductCard::money($revenue) }}</span><br><span class="stat-label">Gross sales</span></span></div>
    <div class="stat-card"><span class="stat-ico orange">∖</span><span><span class="stat-value">{{ \App\Support\ProductCard::money($commission) }}</span><br><span class="stat-label">Platform commission</span></span></div>
    <div class="stat-card"><span class="stat-ico red">💰</span><span><span class="stat-value">{{ \App\Support\ProductCard::money($earnings) }}</span><br><span class="stat-label">Hub earnings</span></span></div>
  </div>

  <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;align-items:start;">
    <section class="db-panel">
      <div class="db-panel-head"><h2>Sales by Category</h2></div>
      <div class="db-panel-body">
        @if ($byCategory->isEmpty())
          <p style="margin:0;color:#69707c;font-size:13.5px;">No sales in this range yet.</p>
        @else
          @php $catMax = $byCategory->first(); @endphp
          <div class="cat-bars">
            @foreach ($byCategory->take(7) as $cat => $total)
              <div class="cat-row">
                <span class="cat-name">{{ $cat }}</span>
                <span class="cat-track"><span class="cat-fill" style="width: {{ max(4, round($total / $catMax * 100)) }}%;"></span></span>
                <span class="num" style="text-align:right;font-weight:600;">{{ \App\Support\ProductCard::money($total) }}</span>
              </div>
            @endforeach
          </div>
        @endif
      </div>
    </section>

    <section class="db-panel">
      <div class="db-panel-head"><h2>Top Products in Range</h2></div>
      @if ($topProducts->isEmpty())
        <div class="db-panel-body" style="color:#69707c;font-size:13.5px;">No product sales in this range.</div>
      @else
        <div class="db-table-wrap">
          <table class="db-table">
            <thead><tr><th>Product</th><th class="num">Qty</th><th class="num">Revenue</th></tr></thead>
            <tbody>
              @foreach ($topProducts as $p)
                <tr>
                  <td>{{ \Illuminate\Support\Str::limit($p['name'], 32) }}</td>
                  <td class="num">{{ $p['qty'] }}</td>
                  <td class="num"><b>{{ \App\Support\ProductCard::money($p['revenue']) }}</b></td>
                </tr>
              @endforeach
            </tbody>
          </table>
        </div>
      @endif
    </section>
  </div>

  <section class="db-panel" style="margin-top:16px;">
    <div class="db-panel-head"><h2>Orders in Range</h2><span class="pill muted">{{ $orders->count() }}</span></div>
    @if ($orders->isEmpty())
      <div class="db-panel-body" style="color:#69707c;font-size:13.5px;">No orders in this range.</div>
    @else
      <div class="db-table-wrap">
        <table class="db-table">
          <thead><tr><th>Order</th><th>Placed</th><th>Customer</th><th class="num">Total</th><th class="num">Your earnings</th><th>Status</th></tr></thead>
          <tbody>
            @foreach ($orders as $order)
              <tr>
                <td><a href="{{ route('vendor.orders.show', $order) }}"><b>{{ $order->order_no }}</b></a></td>
                <td>{{ \App\Support\Clock::display($order->placed_at, 'd M Y') }}</td>
                <td>{{ \Illuminate\Support\Str::limit($order->customer_name, 20) }}</td>
                <td class="num">{{ \App\Support\ProductCard::money($order->total) }}</td>
                <td class="num" style="color:var(--green);font-weight:700;">{{ \App\Support\ProductCard::money((float) $order->total - (float) $order->commission_amount) }}</td>
                <td>@include('partials.account.order-status-pill', ['status' => $order->status])</td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>
    @endif
  </section>
@endsection
