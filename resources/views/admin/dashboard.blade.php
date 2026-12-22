@extends('layouts.admin')
@section('title', 'Super Admin Dashboard — Universe Tech Admin')

@php
    use App\Support\ProductCard;

    $payMethodLabels = [
        'cod' => 'COD',
        'bkash' => 'bKash',
        'nagad' => 'Nagad',
        'rocket' => 'Rocket',
        'card' => 'Card',
        'bank' => 'Bank',
    ];
@endphp

@section('content')
  {{-- ===== Page head ===== --}}
  <div class="ad-page-head" id="ad-overview">
    <div>
      <h1>Super Admin Dashboard</h1>
      <p>Complete overview of Universe Tech e-commerce — orders, vendors, catalog and support operations</p>
    </div>
    <div class="ad-head-actions">
      <a class="ad-btn ad-btn-navy" href="{{ route('admin.orders') }}">All Orders</a>
      <a class="ad-btn ad-btn-green" href="{{ route('admin.products.create') }}">+ Add New Product</a>
    </div>
  </div>

  {{-- ===== 4 coloured KPI cards ===== --}}
  <div class="ad-kpi-grid">
    <a class="ad-kpi ad-kpi-teal" href="{{ route('admin.orders') }}">
      <div class="ad-kpi-body">
        <div class="ad-kpi-value">{{ number_format($ordersToday) }}</div>
        <div class="ad-kpi-label">Today's Total New Orders</div>
      </div>
      <span class="ad-kpi-ico">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><circle cx="9" cy="21" r="1.5"/><circle cx="19" cy="21" r="1.5"/><path d="M2.5 3h2.2l2.3 12.4a2 2 0 0 0 2 1.6h9.4a2 2 0 0 0 2-1.6L22 7H6"/></svg>
      </span>
    </a>

    <a class="ad-kpi ad-kpi-blue" href="{{ route('admin.orders', ['status' => 'shipped']) }}">
      <div class="ad-kpi-body">
        <div class="ad-kpi-value">{{ number_format($shippedCount) }}</div>
        <div class="ad-kpi-label">Parcels Dispatched to Courier</div>
      </div>
      <span class="ad-kpi-ico">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M1 4h13v12H1z"/><path d="M14 8h4l3 4v4h-7z"/><circle cx="5.5" cy="18.5" r="2"/><circle cx="17.5" cy="18.5" r="2"/></svg>
      </span>
    </a>

    <a class="ad-kpi ad-kpi-orange" href="{{ route('admin.reports') }}">
      <div class="ad-kpi-body">
        <div class="ad-kpi-value">{{ ProductCard::money($revenueToday) }}</div>
        <div class="ad-kpi-label">Today's Total Sales Collection</div>
      </div>
      <span class="ad-kpi-ico">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="6" width="20" height="12" rx="2"/><circle cx="12" cy="12" r="2.6"/><path d="M6 12h.01M18 12h.01"/></svg>
      </span>
    </a>

    <a class="ad-kpi ad-kpi-red" href="{{ route('admin.reviews', ['status' => 'pending']) }}">
      <div class="ad-kpi-body">
        <div class="ad-kpi-value">{{ str_pad((string) $alertsTotal, 2, '0', STR_PAD_LEFT) }}</div>
        <div class="ad-kpi-label">Pending Admin Alerts</div>
      </div>
      <span class="ad-kpi-ico">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M10.3 3.6 1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.6a2 2 0 0 0-3.4 0z"/><path d="M12 9v4M12 17h.01"/></svg>
      </span>
    </a>
  </div>

  {{-- ===== 4 white stat cards ===== --}}
  <div class="ad-stat-grid">
    <a class="ad-stat" href="{{ route('admin.customers') }}">
      <div class="ad-stat-label">Registered Customers</div>
      <div class="ad-stat-value">{{ number_format($customers) }} <small>Customers</small></div>
    </a>
    <a class="ad-stat" href="{{ route('admin.orders', ['status' => 'pending']) }}">
      <div class="ad-stat-label">COD Pending Balance</div>
      <div class="ad-stat-value">{{ ProductCard::money($codPending) }}</div>
    </a>
    <a class="ad-stat" href="{{ route('admin.orders', ['status' => 'delivered']) }}">
      <div class="ad-stat-label">Completed Deliveries This Month</div>
      <div class="ad-stat-value">{{ number_format($deliveredThisMonth) }} <small>Parcels</small></div>
    </a>
    <a class="ad-stat" href="{{ route('admin.products') }}">
      <div class="ad-stat-label">Total Inventory &amp; Stock Value</div>
      <div class="ad-stat-value">{{ ProductCard::money($stockValue) }} <small>· {{ number_format($stockUnits) }} units</small></div>
    </a>
  </div>

  {{-- ===== Live operations widgets (Phase 16) ===== --}}
  <div class="ad-widgets" id="ad-widgets">
    @foreach ($widgets as $w)
      <a class="ad-widget ad-widget-{{ $w['tone'] }}" href="{{ $w['url'] }}" id="{{ $w['key'] }}">
        <span class="ad-widget-label">{{ $w['label'] }}</span>
        <b class="ad-widget-value">{{ $w['value'] }}</b>
        <span class="ad-widget-sub">{{ $w['sub'] }}</span>
      </a>
    @endforeach
  </div>

  {{-- ===== Row 1: Category sales table + Recent orders ===== --}}
  <div class="ad-two-col" id="ad-sales">
    <section class="ad-panel">
      <div class="ad-panel-head">
        <h2>Category &amp; Business Unit Sales &amp; Stock Today</h2>
        <a class="ad-panel-link" href="{{ route('admin.reports') }}">View All Ledgers →</a>
      </div>
      <div class="ad-table-wrap">
        <table class="ad-table">
          <thead>
            <tr>
              <th>Department / Product Category</th>
              <th>Today's Orders</th>
              <th>Today's Sales</th>
              <th>Status</th>
              <th>Action</th>
            </tr>
          </thead>
          <tbody>
            @forelse ($categoryRows as $row)
              <tr>
                <td>
                  <span class="ad-cat-name">{{ $row->name }}</span>
                  <span class="ad-cat-sub">{{ $row->products }} products · {{ number_format($row->stock) }} units in stock</span>
                </td>
                <td>{{ $row->orders }} Orders</td>
                <td class="ad-num"><b>{{ ProductCard::money($row->sales) }}</b></td>
                <td><span class="pill {{ $row->tone }}">{{ $row->status }}</span></td>
                <td><a class="ad-mini-btn" href="{{ route('admin.products', ['category' => $row->id]) }}">View Products</a></td>
              </tr>
            @empty
              <tr><td colspan="5" class="ad-empty">No catalog categories yet.</td></tr>
            @endforelse
          </tbody>
        </table>
      </div>
    </section>

    <section class="ad-panel" id="ad-recent-orders">
      <div class="ad-panel-head">
        <h2>Recent Orders &amp; Payment Status</h2>
        <a class="ad-panel-link" href="{{ route('admin.orders') }}">All Orders →</a>
      </div>
      <div class="ad-order-list">
        @forelse ($recentOrders as $order)
          @php
              $methodLabel = $payMethodLabels[$order->payment_method] ?? \App\Models\PaymentGateway::label($order->payment_method);
              [$payTone, $payLabel] = match (true) {
                  $order->payment_status === 'paid' => ['success', 'Verified ('.$methodLabel.')'],
                  $order->payment_status === 'refunded' => ['danger', 'Refunded'],
                  $order->payment_method === 'cod' => ['info', 'COD · Unpaid'],
                  default => ['pending', 'Awaiting Payment'],
              };
          @endphp
          <div class="ad-order-row">
            <div class="ad-order-main">
              <b>#{{ $order->order_no }}</b>
              <span>{{ $order->customer_name }} ({{ $order->ship_city ?: '—' }} • {{ \App\Models\PaymentGateway::label($order->payment_method) }})</span>
            </div>
            <div class="ad-order-amt">{{ ProductCard::money($order->total) }}</div>
            <div><span class="pill {{ $payTone }}">{{ $payLabel }}</span></div>
            <a class="ad-mini-btn" href="{{ route('admin.orders.show', $order) }}">View Order</a>
          </div>
        @empty
          <div class="ad-empty">No orders yet.</div>
        @endforelse
      </div>
    </section>
  </div>

  {{-- ===== Row 2: Payment summary + Quick actions ===== --}}
  <div class="ad-two-col ad-two-col-even">
    <section class="ad-panel">
      <div class="ad-panel-head">
        <h2>Payment Method &amp; Collection Summary</h2>
        <a class="ad-panel-link" href="{{ route('admin.orders') }}">Payment Ledger →</a>
      </div>
      <div class="ad-table-wrap">
        <table class="ad-table">
          <thead>
            <tr>
              <th>Channel / Gateway</th>
              <th>Transactions (30d)</th>
              <th>Total Collection</th>
              <th>Status</th>
            </tr>
          </thead>
          <tbody>
            @forelse ($paymentRows as $row)
              <tr>
                <td><b>{{ $row->name }}</b></td>
                <td>{{ $row->tx }} {{ $row->tx === 1 ? 'Payment' : 'Payments' }}</td>
                <td class="ad-num"><b>{{ ProductCard::money($row->collection) }}</b></td>
                <td><span class="pill {{ $row->tone }}">{{ $row->status }}</span></td>
              </tr>
            @empty
              <tr><td colspan="4" class="ad-empty">No payments collected in the last 30 days.</td></tr>
            @endforelse
          </tbody>
        </table>
      </div>
    </section>

    <section class="ad-panel">
      <div class="ad-panel-head">
        <h2>Quick Actions &amp; Module Shortcuts</h2>
        <span class="ad-panel-note">One-Click Access</span>
      </div>
      <div class="ad-quick-grid">
        <a class="ad-quick-btn" href="{{ route('admin.products.create') }}">+ Add New Product</a>
        <a class="ad-quick-btn" href="{{ route('admin.reviews', ['status' => 'pending']) }}">
          Moderate Reviews @if ($counts['pendingReviews'] > 0)<span class="ad-quick-count">{{ $counts['pendingReviews'] }}</span>@endif
        </a>
        <a class="ad-quick-btn" href="{{ route('admin.rmas') }}">
          RMA / Returns @if ($counts['openRmas'] > 0)<span class="ad-quick-count">{{ $counts['openRmas'] }}</span>@endif
        </a>
        <a class="ad-quick-btn" href="{{ route('admin.inbox') }}">
          Messages Inbox @if ($counts['unreadMessages'] > 0)<span class="ad-quick-count">{{ $counts['unreadMessages'] }}</span>@endif
        </a>
        <a class="ad-quick-btn" href="{{ route('admin.tickets') }}">
          Service Tickets @if ($counts['openTickets'] > 0)<span class="ad-quick-count">{{ $counts['openTickets'] }}</span>@endif
        </a>
        <a class="ad-quick-btn" href="{{ route('admin.reports') }}">Reports &amp; Ledgers</a>
      </div>
    </section>
  </div>
@endsection
