@extends('layouts.admin')
@section('title', 'Orders — Universe Tech Admin')

@section('content')
  <div class="db-page-head">
    <div>
      <h1>Orders</h1>
      <p>Every order across all hubs — {{ $counts->sum() }} total</p>
    </div>
    <div style="display:flex;gap:8px;flex-wrap:wrap;">
      <a class="btn btn-sm" href="{{ route('admin.orders', ['status' => 'pending']) }}">Pending Orders @if (($counts['pending'] ?? 0) > 0)<span class="ad-quick-count" style="margin-left:6px;">{{ $counts['pending'] }}</span>@endif</a>
      <a class="btn btn-orange btn-sm" href="{{ route('admin.rmas') }}">RMA / Returns</a>
    </div>
  </div>

  @if ($vendor)
    <div class="crm-impersonate" style="display:flex;align-items:center;justify-content:space-between;gap:10px;flex-wrap:wrap;">
      <span><b>Filtered by hub:</b> {{ $vendor->shop_name }} — showing only this merchant's orders.</span>
      <a class="btn btn-ghost btn-sm" href="{{ route('admin.orders') }}">Clear filter ×</a>
    </div>
  @endif

  <section class="db-panel">
    <div class="db-tabs">
      <a class="{{ $status === null ? 'active' : '' }}" href="{{ route('admin.orders', array_filter(['vendor' => $vendor?->id])) }}">All <span class="badge-count">{{ $counts->sum() }}</span></a>
      @foreach ($statuses as $st)
        <a class="{{ $status === $st['key'] ? 'active' : '' }}" href="{{ route('admin.orders', array_filter(['status' => $st['key'], 'vendor' => $vendor?->id])) }}"><span style="display:inline-block;width:8px;height:8px;border-radius:50%;background:{{ $st['color'] }};margin-right:5px;vertical-align:middle;"></span>{{ $st['name'] }} @if (($counts[$st['key']] ?? 0) > 0)<span class="badge-count">{{ $counts[$st['key']] }}</span>@endif</a>
      @endforeach
    </div>

    <form class="filter-row" method="get" action="{{ route('admin.orders') }}">
      @if ($status)<input type="hidden" name="status" value="{{ $status }}">@endif
      @if ($vendor)<input type="hidden" name="vendor" value="{{ $vendor->id }}">@endif
      <input class="input" type="search" name="q" value="{{ $search }}" placeholder="Search order no, customer name or phone…">
      <button class="btn btn-sm" type="submit">Search</button>
      @if ($search || $status || $vendor)
        <a class="btn btn-ghost btn-sm" href="{{ route('admin.orders') }}">Reset</a>
      @endif
    </form>

    <div class="db-table-wrap">
      <table class="db-table">
        <thead><tr><th>Order</th><th>Customer</th><th>Hub</th><th>Placed</th><th>Items</th><th>Total</th><th>Commission</th><th>Payment</th><th>Status</th></tr></thead>
        <tbody>
          @forelse ($orders as $order)
            <tr>
              <td><a href="{{ route('admin.orders.show', $order) }}"><b>{{ $order->order_no }}</b></a></td>
              <td>{{ \Illuminate\Support\Str::limit($order->customer_name, 18) }}<br><span style="font-size:12px;color:#69707c;">{{ $order->customer_phone }}</span></td>
              <td>{{ \Illuminate\Support\Str::limit($order->vendor?->shop_name ?? '—', 20) }}</td>
              <td>{{ \App\Support\Clock::display($order->placed_at, 'd M, h:i A') }}</td>
              <td>{{ $order->items()->count() }}</td>
              <td class="num"><b>{{ \App\Support\ProductCard::money($order->total) }}</b></td>
              <td class="num" style="color:var(--green);">{{ \App\Support\ProductCard::money($order->commission_amount) }}</td>
              <td><span class="pill {{ $order->payment_status === 'paid' ? 'success' : ($order->payment_status === 'refunded' ? 'danger' : 'pending') }}">{{ ucfirst($order->payment_status) }}</span> {{ \App\Models\PaymentGateway::label($order->payment_method) }}</td>
              <td>@include('partials.account.order-status-pill', ['status' => $order->status])</td>
            </tr>
          @empty
            <tr><td colspan="9" style="text-align:center;padding:30px;color:#69707c;">No orders match.</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
    @include('partials.pagination', ['paginator' => $orders])
  </section>
@endsection
