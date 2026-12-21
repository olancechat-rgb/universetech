@extends('layouts.admin')
@section('title', $customer->name.' — Universe Tech Admin')

@section('content')
  <a class="back-link" href="{{ route('admin.customers') }}">
    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M15 5l-7 7 7 7"/></svg>
    Back to Customers
  </a>

  <div class="db-page-head">
    <div>
      <h1>{{ $customer->name }}</h1>
      <p>{{ $customer->email }} · {{ $customer->phone ?? 'no phone' }} · joined {{ \App\Support\Clock::display($customer->created_at, 'd F Y') }}</p>
    </div>
    <form method="post" action="{{ route('admin.customers.toggle', $customer) }}">
      @csrf
      <button class="btn btn-ghost btn-sm" type="submit" style="{{ $customer->is_active ? 'color:var(--red);' : 'color:var(--green);' }}">{{ $customer->is_active ? 'Suspend Account' : 'Activate Account' }}</button>
    </form>
  </div>

  <div class="stat-grid">
    <div class="stat-card"><span class="stat-ico blue">📦</span><span><span class="stat-value">{{ $customer->orders()->count() }}</span><br><span class="stat-label">Orders</span></span></div>
    <div class="stat-card"><span class="stat-ico green">{{ \App\Support\Money::symbol() }}</span><span><span class="stat-value">{{ \App\Support\ProductCard::money($lifetime) }}</span><br><span class="stat-label">Lifetime spend</span></span></div>
    <div class="stat-card"><span class="stat-ico orange">★</span><span><span class="stat-value">{{ $customer->reviews()->count() }}</span><br><span class="stat-label">Reviews</span></span></div>
    <div class="stat-card"><span class="stat-ico red">🎁</span><span><span class="stat-value">{{ number_format($customer->reward_points) }}</span><br><span class="stat-label">Reward points</span></span></div>
  </div>

  <div style="display:grid;grid-template-columns:1.5fr 1fr;gap:16px;align-items:start;">
    <div class="side-stack">
      <section class="db-panel">
        <div class="db-panel-head"><h2>Orders</h2><span class="pill muted">{{ $orders->count() }}</span></div>
        <div class="db-table-wrap">
          <table class="db-table">
            <thead><tr><th>Order</th><th>Hub</th><th>Placed</th><th>Total</th><th>Status</th></tr></thead>
            <tbody>
              @forelse ($orders as $order)
                <tr>
                  <td><a href="{{ route('admin.orders.show', $order) }}"><b>{{ $order->order_no }}</b></a></td>
                  <td>{{ \Illuminate\Support\Str::limit($order->vendor?->shop_name ?? '—', 22) }}</td>
                  <td>{{ \App\Support\Clock::display($order->placed_at, 'd M Y') }}</td>
                  <td class="num">{{ \App\Support\ProductCard::money($order->total) }}</td>
                  <td>@include('partials.account.order-status-pill', ['status' => $order->status])</td>
                </tr>
              @empty
                <tr><td colspan="5" style="text-align:center;padding:24px;color:#69707c;">No orders yet.</td></tr>
              @endforelse
            </tbody>
          </table>
        </div>
      </section>

      <section class="db-panel">
        <div class="db-panel-head"><h2>Reviews</h2></div>
        <div class="db-table-wrap">
          <table class="db-table">
            <thead><tr><th>Product</th><th>Rating</th><th>Status</th><th>Written</th></tr></thead>
            <tbody>
              @forelse ($reviews as $review)
                <tr>
                  <td>{{ \Illuminate\Support\Str::limit($review->product?->name ?? '—', 30) }}</td>
                  <td>{{ str_repeat('★', $review->rating) }}</td>
                  <td><span class="pill {{ $review->status === 'approved' ? 'success' : ($review->status === 'pending' ? 'pending' : 'danger') }}">{{ ucfirst($review->status) }}</span></td>
                  <td>{{ \App\Support\Clock::display($review->created_at, 'd M Y') }}</td>
                </tr>
              @empty
                <tr><td colspan="4" style="text-align:center;padding:24px;color:#69707c;">No reviews yet.</td></tr>
              @endforelse
            </tbody>
          </table>
        </div>
      </section>
    </div>

    <div class="side-stack">
      <section class="db-panel">
        <div class="db-panel-head"><h2>Saved Addresses</h2></div>
        <div class="db-panel-body" style="display:grid;gap:10px;">
          @forelse ($addresses as $address)
            <div style="font-size:13px;color:#454c56;line-height:1.6;">
              <b>{{ $address->label ?: 'Address' }}</b> @if ($address->is_default)<span class="pill success" style="margin-left:4px;">Default</span>@endif<br>
              {{ $address->receiver_name }} · {{ $address->phone }}<br>
              {{ $address->street }}, {{ $address->city }}
            </div>
          @empty
            <p style="margin:0;color:#69707c;font-size:13.5px;">No saved addresses.</p>
          @endforelse
        </div>
      </section>

      <section class="db-panel">
        <div class="db-panel-head"><h2>Reward History</h2></div>
        <div class="db-table-wrap">
          <table class="db-table">
            <thead><tr><th>Date</th><th>Activity</th><th class="num">Pts</th></tr></thead>
            <tbody>
              @forelse ($rewardEvents as $event)
                <tr>
                  <td>{{ \App\Support\Clock::display($event->created_at, 'd M') }}</td>
                  <td>{{ \Illuminate\Support\Str::limit($event->description ?? $event->type, 28) }}</td>
                  <td class="num" style="color:var(--green);font-weight:700;">+{{ $event->points }}</td>
                </tr>
              @empty
                <tr><td colspan="3" style="text-align:center;padding:20px;color:#69707c;">No events.</td></tr>
              @endforelse
            </tbody>
          </table>
        </div>
      </section>
    </div>
  </div>
@endsection
