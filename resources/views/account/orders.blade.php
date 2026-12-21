@extends('layouts.dashboard', ['dashSection' => 'account'])
@section('title', 'My Orders — Universe Tech')

@section('content')
  <div class="db-page-head">
    <div>
      <h1>My Orders</h1>
      <p>{{ $orders->total() }} lifetime orders · tap any order for the full status timeline</p>
    </div>
    <div class="db-filter" style="display:flex;gap:8px;flex-wrap:wrap;">
      <a class="btn btn-sm {{ $status === null ? 'btn-orange' : 'btn-ghost' }}" href="{{ route('account.orders') }}">All</a>
      @foreach (['pending' => 'Pending', 'processing' => 'Processing', 'shipped' => 'Shipped', 'delivered' => 'Delivered', 'cancelled' => 'Cancelled'] as $key => $label)
        <a class="btn btn-sm {{ $status === $key ? 'btn-orange' : 'btn-ghost' }}" href="{{ route('account.orders', ['status' => $key]) }}">{{ $label }}</a>
      @endforeach
    </div>
  </div>

  @if ($orders->isEmpty())
    <section class="db-panel">
      <div class="db-panel-body" style="text-align:center;padding:42px 20px;">
        <div style="font-size:36px;margin-bottom:10px;">📦</div>
        <p style="margin:0;font-weight:700;font-size:15px;">@if ($status) No {{ $status }} orders @else No orders yet @endif</p>
        <p style="color:#69707c;font-size:13.5px;margin:6px 0 14px;">@if ($status) Orders in this state will appear here. @else Place your first order — it lands here instantly. @endif</p>
        <a class="btn btn-orange" href="{{ route('public.category.show', 'laptop') }}">Start Shopping</a>
      </div>
    </section>
  @else
    <section class="db-panel">
      <div class="db-table-wrap">
        <table class="db-table" id="ordersTable">
          <thead>
            <tr><th>Order</th><th>Placed</th><th>Hub</th><th>Items</th><th>Total</th><th>Payment</th><th>Status</th><th></th></tr>
          </thead>
          <tbody>
            @foreach ($orders as $order)
              <tr>
                <td><a href="{{ route('account.orders.show', $order) }}"><b>{{ $order->order_no }}</b></a></td>
                <td>{{ \App\Support\Clock::display($order->placed_at, 'd M Y, h:i A') }}</td>
                <td>{{ $order->vendor?->shop_name ?? '—' }}</td>
                <td>{{ $order->items()->count() }}</td>
                <td class="num"><b>{{ \App\Support\ProductCard::money($order->total) }}</b></td>
                <td>{{ strtoupper($order->payment_method) }}<br><span class="pill {{ $order->payment_status === 'paid' ? 'success' : 'pending' }}">{{ ucfirst($order->payment_status) }}</span></td>
                <td>@include('partials.account.order-status-pill', ['status' => $order->status])</td>
                <td><a class="btn btn-ghost btn-sm" href="{{ route('account.orders.show', $order) }}">Details</a></td>
              </tr>
            @endforeach
          </tbody>
          <tfoot>
            <tr><td colspan="8">Showing {{ $orders->firstItem() }}–{{ $orders->lastItem() }} of {{ $orders->total() }} orders</td></tr>
          </tfoot>
        </table>
      </div>
    </section>

    @include('partials.pagination', ['paginator' => $orders])
  @endif
@endsection
