@extends('layouts.admin')
@section('title', $customer->name.' — Universe Tech Admin')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/crm.css') }}">
@endpush

@section('content')
  <a class="back-link" href="{{ route('admin.customers') }}">
    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M15 5l-7 7 7 7"/></svg>
    Back to Customers
  </a>

  @include('admin.partials.generated-password')

  @if ($isImpersonating)
    <div class="crm-impersonate">
      <b>You are currently signed in as {{ $customer->name }} in the storefront.</b>
      The admin console stays signed in on this device — open the storefront in another tab to see the customer's view, and use the <b>“Return to Admin”</b> bar at the top of the storefront to switch back.
    </div>
  @endif

  <div class="db-page-head">
    <div style="display:flex;gap:14px;align-items:center;">
      <span class="crm-avatar lg">{{ $customer->initials() }}</span>
      <div>
        <h1>{{ $customer->name }}
          <span class="pill {{ $customer->is_active ? 'success' : 'danger' }}" style="vertical-align:middle;margin-left:6px;">{{ $customer->is_active ? 'Active' : 'Suspended' }}</span>
        </h1>
        <p>{{ $customer->email }} · {{ $customer->phone ?? 'no phone' }} · joined {{ \App\Support\Clock::display($customer->created_at, 'd F Y') }} · customer #{{ $customer->id }}</p>
      </div>
    </div>
    <div class="crm-actions">
      <a class="btn btn-ghost btn-sm" href="{{ route('admin.customers.edit', $customer) }}">Edit Profile</a>
      @if ($customer->is_active)
        <form method="post" action="{{ route('admin.customers.login-as', $customer) }}">
          @csrf
          <button class="btn btn-ghost btn-sm crm-login" type="submit" title="Sign in to the storefront as {{ $customer->name }}">Login as Customer</button>
        </form>
      @endif
      <form method="post" action="{{ route('admin.customers.toggle', $customer) }}">
        @csrf
        <button class="btn btn-ghost btn-sm {{ $customer->is_active ? 'crm-danger' : 'crm-ok' }}" type="submit">{{ $customer->is_active ? 'Suspend Account' : 'Activate Account' }}</button>
      </form>
    </div>
  </div>

  <div class="stat-grid">
    <div class="stat-card">
      <span class="stat-ico blue">📦</span>
      <span><span class="stat-value">{{ $orderCounts['all'] }}</span><br><span class="stat-label">Orders ({{ $orderCounts['delivered'] }} delivered · {{ $orderCounts['cancelled'] }} cancelled)</span></span>
    </div>
    <div class="stat-card">
      <span class="stat-ico green">{{ \App\Support\Money::symbol() }}</span>
      <span><span class="stat-value">{{ \App\Support\ProductCard::money($lifetime) }}</span><br><span class="stat-label">Lifetime spend</span></span>
    </div>
    <div class="stat-card">
      <span class="stat-ico orange">🎁</span>
      <span><span class="stat-value">{{ number_format((int) $customer->reward_points) }} pts</span><br><span class="stat-label">Wallet balance (≈ {{ \App\Support\ProductCard::money((float) $customer->reward_points) }})</span></span>
    </div>
    <div class="stat-card">
      <span class="stat-ico red">★</span>
      <span><span class="stat-value">{{ $customer->reviews()->count() }}</span><br><span class="stat-label">Reviews written</span></span>
    </div>
  </div>

  <div class="crm-grid">
    {{-- ------------------------------------------------ left column --}}
    <div class="crm-stack">
      <section class="db-panel">
        <div class="db-panel-head">
          <h2>Customer Profile</h2>
          <span class="pill {{ $customer->is_active ? 'success' : 'danger' }}">{{ $customer->is_active ? 'Active' : 'Suspended' }}</span>
        </div>
        <div class="db-panel-body">
          <div class="crm-info">
            <div class="item"><span class="k">Full name</span><span class="v">{{ $customer->name }}</span></div>
            <div class="item"><span class="k">Email address</span><span class="v"><a href="mailto:{{ $customer->email }}">{{ $customer->email }}</a></span></div>
            <div class="item"><span class="k">Mobile number</span><span class="v">{{ $customer->phone ?? '—' }}</span></div>
            <div class="item"><span class="k">Alternate number</span><span class="v">{{ $customer->alt_phone ?? '—' }}</span></div>
            <div class="item"><span class="k">Gender</span><span class="v">{{ $customer->gender ? ucfirst($customer->gender) : '—' }}</span></div>
            <div class="item"><span class="k">Date of birth</span><span class="v">{{ $customer->date_of_birth?->format('d F Y') ?? '—' }}@if ($customer->date_of_birth) <span class="crm-sub" style="display:inline;">({{ $customer->date_of_birth->age }} yrs)</span>@endif</span></div>
            <div class="item"><span class="k">Joined</span><span class="v">{{ \App\Support\Clock::display($customer->created_at, 'd M Y, h:i A') }}</span></div>
            <div class="item"><span class="k">Last login</span><span class="v">{{ $customer->last_login_at ? \App\Support\Clock::display($customer->last_login_at, 'd M Y, h:i A') : 'Never' }}</span></div>
            <div class="item"><span class="k">Email verified</span><span class="v">{{ $customer->email_verified_at ? \App\Support\Clock::display($customer->email_verified_at, 'd M Y') : 'Not verified' }}</span></div>
            <div class="item"><span class="k">Wallet lifetime</span><span class="v">{{ number_format($walletLifetime) }} pts earned · {{ number_format($walletUsed) }} pts used</span></div>
          </div>
          @if ($customer->admin_note)
            <div class="crm-note"><b>Internal admin note</b>{{ $customer->admin_note }}</div>
          @endif
        </div>
      </section>

      <section class="db-panel">
        <div class="db-panel-head">
          <h2>Orders</h2>
          <span class="crm-sub" style="display:inline;">{{ $orderCounts['all'] }} total · {{ $orderCounts['pending'] }} pending · {{ $orderCounts['delivered'] }} delivered · {{ $orderCounts['cancelled'] }} cancelled</span>
        </div>
        <div class="db-table-wrap">
          <table class="db-table">
            <thead><tr><th>Order</th><th>Hub</th><th>Placed</th><th class="num">Total</th><th>Status</th></tr></thead>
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
                <tr><td colspan="5" class="crm-empty-box">No orders yet.</td></tr>
              @endforelse
            </tbody>
          </table>
        </div>
        @if ($orderCounts['all'] > $orders->count())
          <div class="db-panel-body" style="padding-top:10px;">
            <a class="btn btn-ghost btn-sm" href="{{ route('admin.orders', ['q' => $customer->phone ?: $customer->email]) }}">View all {{ $orderCounts['all'] }} orders in Order Management →</a>
          </div>
        @endif
      </section>

      <section class="db-panel">
        <div class="db-panel-head"><h2>Reviews</h2><span class="pill muted">{{ $reviews->count() }}</span></div>
        <div class="db-table-wrap">
          <table class="db-table">
            <thead><tr><th>Product</th><th>Rating</th><th>Status</th><th>Written</th></tr></thead>
            <tbody>
              @forelse ($reviews as $review)
                <tr>
                  <td>{{ \Illuminate\Support\Str::limit($review->product?->name ?? '—', 34) }}</td>
                  <td style="color:#f59e0b;white-space:nowrap;">{{ str_repeat('★', (int) $review->rating) }}<span style="color:#d7dbe0;">{{ str_repeat('★', max(0, 5 - (int) $review->rating)) }}</span></td>
                  <td><span class="pill {{ $review->status === 'approved' ? 'success' : ($review->status === 'pending' ? 'pending' : 'danger') }}">{{ ucfirst($review->status) }}</span></td>
                  <td>{{ \App\Support\Clock::display($review->created_at, 'd M Y') }}</td>
                </tr>
              @empty
                <tr><td colspan="4" class="crm-empty-box">No reviews yet.</td></tr>
              @endforelse
            </tbody>
          </table>
        </div>
      </section>
    </div>

    {{-- ------------------------------------------------ right column --}}
    <div class="crm-stack">
      <section class="db-panel" id="wallet">
        <div class="db-panel-head">
          <h2>Wallet Management</h2>
          <span class="pill info">1 pt = {{ \App\Support\Money::format(1) }}</span>
        </div>
        <div class="db-panel-body">
          <div class="crm-wallet-bal">
            <div class="lbl">Current wallet balance</div>
            <div class="num">{{ number_format((int) $customer->reward_points) }} <small>pts</small></div>
            <div class="eq">≈ {{ \App\Support\ProductCard::money((float) $customer->reward_points) }} voucher value</div>
            <div class="sub">Earned {{ number_format($walletLifetime) }} pts · used {{ number_format($walletUsed) }} pts</div>
          </div>

          <form method="post" action="{{ route('admin.customers.wallet', $customer) }}" class="crm-wallet-form" id="walletForm">
            @csrf
            <div class="crm-dir" role="radiogroup" aria-label="Wallet adjustment direction">
              <label><input type="radio" name="direction" value="credit" @checked(old('direction', 'credit') === 'credit')><span class="credit">＋ Credit (add points)</span></label>
              <label><input type="radio" name="direction" value="debit" @checked(old('direction') === 'debit')><span class="debit">− Debit (deduct points)</span></label>
            </div>
            <div class="crm-wallet-row">
              <label class="crm-field">
                <span>Points *</span>
                <input class="input" type="number" name="amount" min="1" max="1000000" step="1" required value="{{ old('amount') }}" placeholder="e.g. 500">
              </label>
              <label class="crm-field">
                <span>Reason *</span>
                <input class="input" type="text" name="reason" required maxlength="200" value="{{ old('reason') }}" placeholder="e.g. Goodwill credit · refund to wallet · correction">
              </label>
            </div>
            <div class="crm-quick" aria-label="Quick amounts">
              @foreach ([100, 500, 1000, 5000] as $amt)
                <button type="button" onclick="var f=document.getElementById('walletForm'); f.amount.value='{{ $amt }}'; f.reason.focus();">{{ number_format($amt) }} pts</button>
              @endforeach
            </div>
            <div>
              <button class="btn btn-orange btn-sm" type="submit">Apply to Wallet</button>
            </div>
            <p class="crm-hint">A debit cannot exceed the current balance ({{ number_format((int) $customer->reward_points) }} pts) and both credit and debit need a reason. Each adjustment is written to the customer's wallet history with your admin account.</p>
          </form>
        </div>
      </section>

      <section class="db-panel">
        <div class="db-panel-head">
          <h2>Wallet History</h2>
          <span class="pill muted">{{ $walletEvents->count() }} recent</span>
        </div>
        <div class="db-table-wrap">
          <table class="db-table">
            <thead><tr><th>Date</th><th>Activity</th><th class="num">Pts</th></tr></thead>
            <tbody>
              @forelse ($walletEvents as $event)
                <tr>
                  <td style="white-space:nowrap;">{{ \App\Support\Clock::display($event->created_at, 'd M Y') }}<br><span class="crm-sub">{{ \App\Support\Clock::display($event->created_at, 'h:i A') }}</span></td>
                  <td>{{ \Illuminate\Support\Str::limit($event->description ?? $event->type, 52) }}<br><span class="crm-sub">{{ $event->type }}</span></td>
                  <td class="num {{ $event->points > 0 ? 'crm-pts-pos' : 'crm-pts-neg' }}">{{ $event->points > 0 ? '+'.number_format($event->points) : number_format($event->points) }}</td>
                </tr>
              @empty
                <tr><td colspan="3" class="crm-empty-box">No wallet activity yet.</td></tr>
              @endforelse
            </tbody>
          </table>
        </div>
      </section>

      <section class="db-panel">
        <div class="db-panel-head"><h2>Saved Addresses</h2><span class="pill muted">{{ $addresses->count() }}</span></div>
        <div class="db-panel-body" style="display:grid;gap:10px;">
          @forelse ($addresses as $address)
            <div style="font-size:13px;color:#454c56;line-height:1.6;">
              <b>{{ $address->label ?: 'Address' }}</b> @if ($address->is_default)<span class="pill success" style="margin-left:4px;">Default</span>@endif<br>
              {{ $address->receiver_name }} · {{ $address->phone }}<br>
              {{ $address->street }}@if ($address->area), {{ $address->area }}@endif, {{ $address->city }}@if ($address->division) ({{ $address->division }})@endif
            </div>
          @empty
            <p style="margin:0;color:#69707c;font-size:13px;">No saved addresses — the customer can add them from “My Account → Addresses”.</p>
          @endforelse
        </div>
      </section>
    </div>
  </div>
@endsection
