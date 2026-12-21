@extends('layouts.dashboard', ['dashSection' => 'account'])
@section('title', 'My Account Dashboard — Universe Tech')
@section('description', 'Your Universe Tech account — orders, wishlist, reward points and returns at a glance.')

@section('content')
  @php $u = auth('web')->user(); @endphp
  <div class="db-page-head">
    <div>
      <h1>Welcome back, {{ \Illuminate\Support\Str::before($u->name, ' ') }} 👋</h1>
      <p>Everything about your shopping in one place — member since {{ \App\Support\Clock::display($u->created_at, 'F Y') }}.</p>
    </div>
    <a class="btn btn-orange" href="{{ route('public.category.show', 'laptop') }}">Start Shopping</a>
  </div>

  {{-- ==== welcome banner ==== --}}
  <div class="acc-banner" style="background:linear-gradient(115deg,#1f4468,#173753);color:#fff;border-radius:10px;padding:20px 24px;margin-bottom:18px;display:flex;gap:16px;align-items:center;flex-wrap:wrap;">
    <span style="flex:1;font-size:15px;font-weight:600;">আপনার একাউন্টে <b>{{ number_format($points) }}</b> রিওয়ার্ড পয়েন্ট জমে আছে — প্রতি {{ \App\Support\Money::symbol() }}১০০ কেনাকাটায় ১ পয়েন্ট!</span>
    <a href="{{ route('account.wallet') }}" class="btn btn-sm" style="background:#fff;color:#1b3a57;border:0;">Wallet দেখুন</a>
  </div>

  {{-- ==== stat cards ==== --}}
  <div class="stat-grid">
    <div class="stat-card">
      <span class="stat-ico blue">
        <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M21 8l-9-5-9 5v8l9 5 9-5V8z"/><path d="M3 8l9 5 9-5"/><path d="M12 13v8"/></svg>
      </span>
      <span><span class="stat-value">{{ $orderCount }}</span><br><span class="stat-label">Orders placed</span></span>
    </div>
    <div class="stat-card">
      <span class="stat-ico orange">
        <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="6" width="20" height="14" rx="2"/><path d="M2 10h20"/><path d="M16 15h2"/></svg>
      </span>
      <span><span class="stat-value">{{ $openOrders }}</span><br><span class="stat-label">Open deliveries</span></span>
    </div>
    <div class="stat-card">
      <span class="stat-ico green">
        <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3l2.7 5.6 6.1.9-4.4 4.3 1 6.1-5.4-2.9-5.4 2.9 1-6.1L3.2 9.5l6.1-.9L12 3z"/></svg>
      </span>
      <span><span class="stat-value">{{ \App\Support\ProductCard::money($lifetimeSpend) }}</span><br><span class="stat-label">Lifetime spend</span></span>
    </div>
    <div class="stat-card">
      <span class="stat-ico red">
        <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M20.8 6.6a5 5 0 0 0-8.8-1.6A5 5 0 0 0 3.2 6.6C1.9 9.2 3 12.4 5.5 14.7L12 20.5l6.5-5.8c2.5-2.3 3.6-5.5 2.3-8.1z"/></svg>
      </span>
      <span><span class="stat-value">{{ $wishlistCount }}</span><br><span class="stat-label">Wishlist items</span></span>
    </div>
  </div>

  {{-- ==== recent orders ==== --}}
  <section class="db-panel" style="margin-bottom:18px;">
    <div class="db-panel-head">
      <h2>Recent Orders</h2>
      <a class="btn btn-ghost btn-sm" href="{{ route('account.orders') }}">All Orders →</a>
    </div>
    @if ($orders->isEmpty())
      <div class="db-panel-body" style="text-align:center;padding:36px 20px;">
        <div style="font-size:34px;margin-bottom:10px;">📦</div>
        <p style="margin:0;font-weight:700;font-size:15px;">No orders yet</p>
        <p style="color:#69707c;font-size:13.5px;margin:6px 0 14px;">Your first order will appear here the moment it is placed.</p>
        <a class="btn btn-orange btn-sm" href="{{ route('public.category.show', 'laptop') }}">Browse Laptops</a>
      </div>
    @else
      <div class="db-table-wrap">
        <table class="db-table">
          <thead>
            <tr><th>Order</th><th>Placed</th><th>Items</th><th>Total</th><th>Payment</th><th>Status</th><th></th></tr>
          </thead>
          <tbody>
            @foreach ($orders as $order)
              <tr>
                <td><a href="{{ route('account.orders.show', $order) }}"><b>{{ $order->order_no }}</b></a></td>
                <td>{{ \App\Support\Clock::display($order->placed_at, 'd M Y') }}</td>
                <td>{{ $order->items->count() }}</td>
                <td class="num"><b>{{ \App\Support\ProductCard::money($order->total) }}</b></td>
                <td>{{ \App\Models\PaymentGateway::label($order->payment_method) }} · <span class="pill {{ $order->payment_status === 'paid' ? 'success' : ($order->payment_status === 'refunded' ? 'danger' : 'pending') }}">{{ ucfirst($order->payment_status) }}</span></td>
                <td>@include('partials.account.order-status-pill', ['status' => $order->status])</td>
                <td><a class="btn btn-ghost btn-sm" href="{{ route('account.orders.show', $order) }}">Details</a></td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>
    @endif
  </section>

  {{-- ==== quick links ==== --}}
  <div class="quick-grid" style="display:grid;grid-template-columns:repeat(auto-fill,minmax(180px,1fr));gap:12px;">
    <a href="{{ route('account.wishlist') }}" class="db-quick" style="background:#fff;border:1px solid #e4e7ec;border-radius:12px;padding:16px;display:flex;gap:12px;align-items:center;color:var(--text);text-decoration:none;">
      <span class="stat-ico red" style="position:static;">♥</span><span><b>Wishlist</b><br><span style="font-size:12.5px;color:#69707c;">{{ $wishlistCount }} saved</span></span></a>
    <a href="{{ route('account.reviews') }}" class="db-quick" style="background:#fff;border:1px solid #e4e7ec;border-radius:12px;padding:16px;display:flex;gap:12px;align-items:center;color:var(--text);text-decoration:none;">
      <span class="stat-ico green" style="position:static;">★</span><span><b>My Reviews</b><br><span style="font-size:12.5px;color:#69707c;">{{ $reviewCount }} written</span></span></a>
    <a href="{{ route('account.returns') }}" class="db-quick" style="background:#fff;border:1px solid #e4e7ec;border-radius:12px;padding:16px;display:flex;gap:12px;align-items:center;color:var(--text);text-decoration:none;">
      <span class="stat-ico orange" style="position:static;">⟲</span><span><b>Returns</b><br><span style="font-size:12.5px;color:#69707c;">Track or request</span></span></a>
    <a href="{{ route('account.profile') }}" class="db-quick" style="background:#fff;border:1px solid #e4e7ec;border-radius:12px;padding:16px;display:flex;gap:12px;align-items:center;color:var(--text);text-decoration:none;">
      <span class="stat-ico blue" style="position:static;">✎</span><span><b>Profile</b><br><span style="font-size:12.5px;color:#69707c;">Details & password</span></span></a>
  </div>
@endsection
