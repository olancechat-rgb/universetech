@extends('layouts.dashboard', ['dashSection' => 'vendor'])
@section('title', 'Vendor Dashboard — Universe Tech')

@push('styles')
<style>
    /* ---- merchant/dashboard page-specific ---- */
    .m-grid { display: grid; grid-template-columns: 2fr 1fr; gap: 16px; align-items: start; margin-bottom: 18px; }
    .chart-ph { display: flex; align-items: flex-end; gap: 10px; height: 180px; padding: 26px 10px 0; }
    .chart-ph .bar { position: relative; flex: none; width: 100%; background: linear-gradient(180deg, #2f6fae, #1f4468); border-radius: 6px 6px 0 0; min-height: 4px; }
    .chart-ph .bar.zero { background: #eef0f3; }
    .chart-ph .bar b { position: absolute; top: -20px; left: 50%; transform: translateX(-50%); font-size: 10.5px; font-weight: 600; color: #69707c; white-space: nowrap; }
    .chart-legend { display: grid; grid-template-columns: repeat(7, 1fr); justify-items: center; padding: 10px 8% 2px; font-size: 11.5px; color: #9aa1ac; }
    .chart-total { margin: 0; font-size: 13px; color: #69707c; }
    .chart-total b { color: #232a33; }
    .top-list { margin: 0; padding: 0; list-style: none; }
    .top-list li { display: flex; align-items: center; gap: 12px; padding: 10px 18px; border-bottom: 1px solid #eef0f3; }
    .top-list li:last-child { border-bottom: 0; }
    .top-name { font-size: 13.5px; font-weight: 600; }
    .top-meta { font-size: 12px; color: #69707c; }
    .top-rank { flex: none; width: 22px; height: 22px; border-radius: 6px; background: #f2f4f6; color: #69707c; font-size: 12px; font-weight: 700; display: flex; align-items: center; justify-content: center; }
    @media (max-width: 992px) { .m-grid { grid-template-columns: 1fr; } }
</style>
@endpush

@section('content')
  <div class="db-page-head">
    <div>
      <h1>{{ $vendor->shop_name }}</h1>
      <p>Sales, fulfillment and stock at a glance — hub since {{ ($vendor->approved_at ? \App\Support\Clock::display($vendor->approved_at, 'F Y') : 'recently') }}</p>
    </div>
    <a class="btn btn-orange" href="{{ route('vendor.orders', ['status' => 'pending']) }}">Fulfill Orders ({{ $toFulfill }})</a>
  </div>

  <div class="stat-grid">
    <div class="stat-card">
      <span class="stat-ico blue">📦</span>
      <span><span class="stat-value">{{ $toFulfill }}</span><br><span class="stat-label">New orders to confirm</span></span>
    </div>
    <div class="stat-card">
      <span class="stat-ico orange">🚚</span>
      <span><span class="stat-value">{{ $inTransit }}</span><br><span class="stat-label">In fulfillment</span></span>
    </div>
    <div class="stat-card">
      <span class="stat-ico green">{{ \App\Support\Money::symbol() }}</span>
      <span><span class="stat-value">{{ \App\Support\ProductCard::money($lifetime) }}</span><br><span class="stat-label">Lifetime hub sales</span></span>
    </div>
    <div class="stat-card">
      <span class="stat-ico red">⚠</span>
      <span><span class="stat-value">{{ $lowStock + $outOfStock }}</span><br><span class="stat-label">Stock alerts ({{ $outOfStock }} out)</span></span>
    </div>
  </div>

  <div class="m-grid">
    <section class="db-panel">
      <div class="db-panel-head">
        <h2>Sales — Last 7 Days</h2>
        <p class="chart-total">Total <b>{{ \App\Support\ProductCard::money($chart->sum('total')) }}</b> · placed orders shipped+delivered</p>
      </div>
      <div class="db-panel-body">
        <div class="chart-ph">
          @foreach ($chart as $day)
            <div class="bar {{ $day['total'] > 0 ? '' : 'zero' }}" style="height: {{ max(2, round($day['total'] / $chartMax * 100)) }}%">
              @if ($day['total'] > 0)<b>{{ number_format($day['total'] / 1000, 0) }}k</b>@endif
            </div>
          @endforeach
        </div>
        <div class="chart-legend">
          @foreach ($chart as $day)<span>{{ $day['label'] }}</span>@endforeach
        </div>
      </div>
    </section>

    <section class="db-panel">
      <div class="db-panel-head">
        <h2>Wallet</h2>
        <a class="btn btn-ghost btn-sm" href="{{ route('vendor.payouts') }}">Payouts →</a>
      </div>
      <div class="db-panel-body" style="display:grid;gap:12px;">
        <div>
          <div class="k" style="font-size:12px;color:#69707c;letter-spacing:1px;text-transform:uppercase;">Available balance</div>
          <div style="font-size:30px;font-weight:800;line-height:1.2;">{{ \App\Support\ProductCard::money($walletBalance) }}</div>
        </div>
        <ul class="info-list">
          <li><span class="k">Stock value</span><span class="v">{{ \App\Support\ProductCard::money($stockValue) }}</span></li>
          <li><span class="k">Active SKUs</span><span class="v">{{ $vendor->stocks()->where('is_active', true)->count() }}</span></li>
          <li><span class="k">Commission</span><span class="v">{{ (float) ($vendor->commission_percent ?: 7.5) }}%</span></li>
        </ul>
      </div>
    </section>
  </div>

  <div class="m-grid">
    <section class="db-panel">
      <div class="db-panel-head">
        <h2>Recent Orders</h2>
        <a class="btn btn-ghost btn-sm" href="{{ route('vendor.orders') }}">All Orders →</a>
      </div>
      @if ($orders->isEmpty())
        <div class="db-panel-body" style="text-align:center;padding:36px 20px;">
          <p style="margin:0;font-weight:700;">No orders to fulfill right now</p>
          <p style="color:#69707c;font-size:13px;margin:4px 0 0;">New orders land here the moment a customer checks out with your hub.</p>
        </div>
      @else
        <div class="db-table-wrap">
          <table class="db-table">
            <thead><tr><th>Order</th><th>Customer</th><th>Placed</th><th>Total</th><th>Status</th><th></th></tr></thead>
            <tbody>
              @foreach ($orders as $order)
                <tr>
                  <td><a href="{{ route('vendor.orders.show', $order) }}"><b>{{ $order->order_no }}</b></a></td>
                  <td><b>{{ \Illuminate\Support\Str::limit($order->customer_name, 18) }}</b><br><span style="font-size:12px;color:#69707c;">{{ $order->customer_phone }}</span></td>
                  <td>{{ \App\Support\Clock::display($order->placed_at, 'd M, h:i A') }}</td>
                  <td class="num"><b>{{ \App\Support\ProductCard::money($order->total) }}</b></td>
                  <td>@include('partials.account.order-status-pill', ['status' => $order->status])</td>
                  <td><a class="btn btn-ghost btn-sm" href="{{ route('vendor.orders.show', $order) }}">Manage</a></td>
                </tr>
              @endforeach
            </tbody>
          </table>
        </div>
      @endif
    </section>

    <section class="db-panel">
      <div class="db-panel-head"><h2>Top Products (delivered)</h2></div>
      @if ($topProducts->isEmpty())
        <div class="db-panel-body" style="text-align:center;padding:30px 16px;color:#69707c;font-size:13.5px;">
          No delivered sales yet — top products appear after your first delivery.
        </div>
      @else
        <ul class="top-list">
          @foreach ($topProducts as $i => $item)
            <li>
              <span class="top-rank">{{ $i + 1 }}</span>
              <span style="flex:1;min-width:0;">
                <span class="top-name">{{ \Illuminate\Support\Str::limit($item->product?->name ?? '—', 26) }}</span><br>
                <span class="top-meta">{{ $item->qty }} sold · {{ $item->product?->brand?->name }}</span>
              </span>
              <b class="num">{{ \App\Support\ProductCard::money($item->revenue) }}</b>
            </li>
          @endforeach
        </ul>
      @endif
    </section>
  </div>
@endsection
