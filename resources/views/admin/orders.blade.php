@extends('layouts.dashboard', ['dashSection' => 'admin'])
@section('title', 'Orders — Universe Tech Admin')

@push('styles')
<style>
    .db-tabs { display: flex; gap: 2px; padding: 0 12px; border-bottom: 1px solid #e4e7ec; overflow-x: auto; }
    .db-tabs a { padding: 12px 16px; font-size: 13.5px; font-weight: 600; color: #69707c; text-decoration: none; white-space: nowrap; border-bottom: 2px solid transparent; }
    .db-tabs a.active { color: #d5541a; border-bottom-color: #d5541a; }
    .db-tabs .badge-count { margin-left: 6px; }
    .filter-row { display: flex; gap: 10px; flex-wrap: wrap; align-items: center; padding: 14px 18px; border-bottom: 1px solid #eef0f3; }
    .filter-row .input { flex: 1; min-width: 200px; max-width: 320px; }
</style>
@endpush

@section('content')
  <div class="db-page-head">
    <div>
      <h1>Orders</h1>
      <p>Every order across all hubs — {{ $counts->sum() }} total</p>
    </div>
  </div>

  <section class="db-panel">
    <div class="db-tabs">
      <a class="{{ $status === null ? 'active' : '' }}" href="{{ route('admin.orders') }}">All <span class="badge-count">{{ $counts->sum() }}</span></a>
      @foreach (['pending' => 'Pending', 'confirmed' => 'Confirmed', 'processing' => 'Packing', 'shipped' => 'Shipped', 'delivered' => 'Delivered', 'cancelled' => 'Cancelled', 'returned' => 'Returned'] as $key => $label)
        <a class="{{ $status === $key ? 'active' : '' }}" href="{{ route('admin.orders', ['status' => $key]) }}">{{ $label }} @if (($counts[$key] ?? 0) > 0)<span class="badge-count">{{ $counts[$key] }}</span>@endif</a>
      @endforeach
    </div>

    <form class="filter-row" method="get" action="{{ route('admin.orders') }}">
      @if ($status)<input type="hidden" name="status" value="{{ $status }}">@endif
      <input class="input" type="search" name="q" value="{{ $search }}" placeholder="Search order no, customer name or phone…">
      <button class="btn btn-sm" type="submit">Search</button>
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
              <td>{{ $order->placed_at?->format('d M, h:i A') }}</td>
              <td>{{ $order->items()->count() }}</td>
              <td class="num"><b>{{ \App\Support\ProductCard::money($order->total) }}</b></td>
              <td class="num" style="color:var(--green);">{{ \App\Support\ProductCard::money($order->commission_amount) }}</td>
              <td><span class="pill {{ $order->payment_status === 'paid' ? 'success' : ($order->payment_status === 'refunded' ? 'danger' : 'pending') }}">{{ ucfirst($order->payment_status) }}</span> {{ strtoupper($order->payment_method) }}</td>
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
