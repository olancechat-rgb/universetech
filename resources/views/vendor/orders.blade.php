@extends('layouts.dashboard', ['dashSection' => 'vendor'])
@section('title', 'Orders — '.$vendor->shop_name.' — Universe Tech')

@push('styles')
<style>
    /* ---- merchant/orders page-specific ---- */
    .cell-cust b { display: block; font-size: 14px; }
    .cell-cust span { display: block; font-size: 12.5px; color: #69707c; }
    .pay-tag { display: inline-block; padding: 2px 9px; border-radius: 999px; font-size: 12px; font-weight: 600; }
    .pay-tag.cod { background: #eef0f3; color: #69707c; }
    .db-tabs { display: flex; gap: 2px; padding: 0 12px; border-bottom: 1px solid #e4e7ec; overflow-x: auto; }
    .db-tabs a { padding: 12px 16px; font-size: 13.5px; font-weight: 600; color: #69707c; text-decoration: none; white-space: nowrap; border-bottom: 2px solid transparent; }
    .db-tabs a.active { color: #d5541a; border-bottom-color: #d5541a; }
    .db-tabs a:hover { color: #232a33; }
    .db-tabs .badge-count { margin-left: 6px; }
</style>
@endpush

@section('content')
  @php $vendor = auth('vendor')->user()->vendor; @endphp
  <div class="db-page-head">
    <div>
      <h1>Orders</h1>
      <p>Every order assigned to {{ $vendor->shop_name }} — confirm, pack, ship and deliver from the details page</p>
    </div>
  </div>

  <section class="db-panel">
    <div class="db-tabs">
      <a class="{{ $status === null ? 'active' : '' }}" href="{{ route('vendor.orders') }}">All <span class="badge-count">{{ $counts->sum() }}</span></a>
      @foreach (['pending' => 'New', 'confirmed' => 'Confirmed', 'processing' => 'Packing', 'shipped' => 'Shipped', 'delivered' => 'Delivered', 'cancelled' => 'Cancelled'] as $key => $label)
        <a class="{{ $status === $key ? 'active' : '' }}" href="{{ route('vendor.orders', ['status' => $key]) }}">{{ $label }} @if (($counts[$key] ?? 0) > 0)<span class="badge-count">{{ $counts[$key] }}</span>@endif</a>
      @endforeach
    </div>

    @if ($orders->isEmpty())
      <div class="db-panel-body" style="text-align:center;padding:42px 20px;">
        <div style="font-size:34px;margin-bottom:8px;">📦</div>
        <p style="margin:0;font-weight:700;">No {{ $status ? $status : '' }} orders</p>
        <p style="color:#69707c;font-size:13.5px;margin:4px 0 0;">When a customer checks out with your hub as the fulfillment center, the order appears here.</p>
      </div>
    @else
      <div class="db-table-wrap">
        <table class="db-table">
          <thead><tr><th>Order</th><th>Customer</th><th>Placed</th><th>Items</th><th>Total</th><th>Payment</th><th>Status</th><th></th></tr></thead>
          <tbody>
            @foreach ($orders as $order)
              <tr>
                <td><a href="{{ route('vendor.orders.show', $order) }}"><b>{{ $order->order_no }}</b></a></td>
                <td class="cell-cust"><b>{{ \Illuminate\Support\Str::limit($order->customer_name, 20) }}</b><span>{{ $order->customer_phone }}</span></td>
                <td>{{ $order->placed_at?->format('d M, h:i A') }}</td>
                <td>{{ $order->items->count() }}</td>
                <td class="num"><b>{{ \App\Support\ProductCard::money($order->total) }}</b></td>
                <td><span class="pay-tag {{ $order->payment_method }}">{{ strtoupper($order->payment_method) }}</span><br><span class="pill {{ $order->payment_status === 'paid' ? 'success' : 'pending' }}">{{ ucfirst($order->payment_status) }}</span></td>
                <td>@include('partials.account.order-status-pill', ['status' => $order->status])</td>
                <td><a class="btn btn-ghost btn-sm" href="{{ route('vendor.orders.show', $order) }}">Manage</a></td>
              </tr>
            @endforeach
          </tbody>
          <tfoot><tr><td colspan="8">Showing {{ $orders->firstItem() }}–{{ $orders->lastItem() }} of {{ $orders->total() }}</td></tr></tfoot>
        </table>
      </div>
    @endif
  </section>

  @include('partials.pagination', ['paginator' => $orders])
@endsection
