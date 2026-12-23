@extends('layouts.admin')
@section('title', $vendor->shop_name.' — Universe Tech Admin')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/crm.css') }}">
<link rel="stylesheet" href="{{ asset('css/merchants.css') }}">
@endpush

@section('content')
  <a class="back-link" href="{{ route('admin.merchants') }}">
    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M15 5l-7 7 7 7"/></svg>
    Back to Merchants
  </a>

  @include('admin.partials.generated-password')

  @if ($isImpersonating)
    <div class="crm-impersonate">
      <b>You are currently signed in as {{ $vendor->shop_name }} in the vendor console.</b>
      The admin console stays signed in on this device — open the vendor console in another tab to see the merchant's view, and use the <b>“Return to Admin”</b> bar at the top to switch back.
    </div>
  @endif

  @if ($vendor->isBlocked())
    <div class="mrc-blocked-banner" role="alert">
      <div>
        <b>⛔ This merchant account is blocked.</b>
        Blocked {{ \App\Support\Clock::display($vendor->blocked_at, 'd M Y, h:i A') }}@if ($vendor->blocked_reason) — “{{ $vendor->blocked_reason }}”@endif.
        The owner <b>cannot sign in</b> to the vendor console and the shop is hidden from the storefront. Order history, wallet and payouts stay intact.
      </div>
      <form method="post" action="{{ route('admin.merchants.unblock', $vendor) }}">
        @csrf
        <button class="btn btn-orange btn-sm" type="submit">Unblock Account</button>
      </form>
    </div>
  @endif

  @if ($vendor->status === \App\Models\Vendor::STATUS_REJECTED && $vendor->rejection_reason && ! $vendor->isBlocked())
    <div class="mrc-rejected-banner">
      <b>Application rejected</b> {{ $vendor->rejected_at ? \App\Support\Clock::display($vendor->rejected_at, 'd M Y') : '' }} — “{{ $vendor->rejection_reason }}”
    </div>
  @endif

  <div class="db-page-head">
    <div style="display:flex;gap:14px;align-items:center;">
      <span class="crm-avatar lg {{ $vendor->isBlocked() ? 'is-blocked' : '' }}">{{ $vendor->initials() }}</span>
      <div>
        <h1>{{ $vendor->shop_name }}
          <span class="pill {{ $vendor->statusPill() }}" style="vertical-align:middle;margin-left:6px;">{{ $vendor->statusLabel() }}</span>
        </h1>
        <p>
          Merchant #{{ $vendor->id }} · {{ $owner?->name ?? 'no owner account' }} · {{ $vendor->email ?? $owner?->email }} · {{ $vendor->phone ?? $owner?->phone ?? 'no phone' }}
          · joined {{ \App\Support\Clock::display($vendor->created_at, 'd F Y') }}
        </p>
      </div>
    </div>
    <div class="crm-actions">
      <a class="btn btn-ghost btn-sm" href="{{ route('admin.merchants.edit', $vendor) }}">Edit Profile</a>
      @if (! $vendor->isBlocked() && $owner && $owner->is_active && $owner->role?->key === 'vendor')
        <form method="post" action="{{ route('admin.merchants.login-as', $vendor) }}">
          @csrf
          <button class="btn btn-ghost btn-sm crm-login" type="submit" title="Sign in to the vendor console as {{ $vendor->shop_name }}">Login as Merchant</button>
        </form>
      @endif
      @if ($vendor->status !== \App\Models\Vendor::STATUS_APPROVED && ! $vendor->isBlocked())
        <form method="post" action="{{ route('admin.merchants.approve', $vendor) }}">
          @csrf
          <button class="btn btn-orange btn-sm" type="submit">✓ Approve Merchant</button>
        </form>
      @endif
    </div>
  </div>

  {{-- ------------------------------------------------------------ stat cards --}}
  <div class="stat-grid">
    <div class="stat-card">
      <span class="stat-ico blue">📦</span>
      <span>
        <span class="stat-value">{{ number_format($orderStats['all']) }}</span><br>
        <span class="stat-label">Orders — {{ $orderStats['pending'] }} pending · {{ $orderStats['progress'] }} in progress · {{ $orderStats['sales'] }} delivered · {{ $orderStats['cancelled'] }} cancelled</span>
      </span>
    </div>
    <div class="stat-card">
      <span class="stat-ico green">{{ \App\Support\Money::symbol() }}</span>
      <span>
        <span class="stat-value">{{ \App\Support\ProductCard::money($salesTotal) }}</span><br>
        <span class="stat-label">Sales ({{ $orderStats['sales'] }} delivered) · commission {{ \App\Support\ProductCard::money($commissionTotal) }} · net {{ \App\Support\ProductCard::money($netTotal) }}</span>
      </span>
    </div>
    <div class="stat-card">
      <span class="stat-ico orange">👛</span>
      <span>
        <span class="stat-value">{{ \App\Support\ProductCard::money($walletAvailable) }}</span><br>
        <span class="stat-label">Available to withdraw · wallet balance {{ \App\Support\ProductCard::money($walletCredited) }} · pending payouts {{ \App\Support\ProductCard::money($payoutPending) }}</span>
      </span>
    </div>
    <div class="stat-card">
      <span class="stat-ico red">🏷️</span>
      <span>
        <span class="stat-value">{{ number_format($stock['skus']) }} SKUs</span><br>
        <span class="stat-label">{{ number_format($stock['units']) }} units · {{ \App\Support\ProductCard::money($stock['value']) }} stock value · {{ $stock['low'] }} low · {{ $stock['out'] }} out</span>
      </span>
    </div>
  </div>

  <div class="crm-grid">
    {{-- ================================================= left column --}}
    <div class="crm-stack">

      <section class="db-panel">
        <div class="db-panel-head">
          <h2>Merchant Profile</h2>
          <span class="pill {{ $vendor->statusPill() }}">{{ $vendor->statusLabel() }}</span>
        </div>
        <div class="db-panel-body">
          <div class="crm-info">
            <div class="item"><span class="k">Shop / hub name</span><span class="v">{{ $vendor->shop_name }}</span></div>
            <div class="item"><span class="k">Storefront slug</span><span class="v"><code>{{ $vendor->slug }}</code></span></div>
            <div class="item"><span class="k">Trade license</span><span class="v">{{ $vendor->trade_license_no ?: '—' }}</span></div>
            <div class="item"><span class="k">Owner</span><span class="v">{{ $owner?->name ?? '—' }} <span class="crm-sub" style="display:inline;">(#{{ $vendor->user_id }})</span></span></div>
            <div class="item"><span class="k">Owner email</span><span class="v"><a href="mailto:{{ $vendor->email ?? $owner?->email }}">{{ $vendor->email ?? $owner?->email ?? '—' }}</a></span></div>
            <div class="item"><span class="k">Mobile number</span><span class="v">{{ $vendor->phone ?? $owner?->phone ?? '—' }}</span></div>
            <div class="item"><span class="k">Location</span><span class="v">{{ collect([$vendor->area, $vendor->city, $vendor->division])->filter()->implode(', ') ?: '—' }}</span></div>
            <div class="item"><span class="k">Address</span><span class="v">{{ $vendor->address ?: '—' }}</span></div>
            <div class="item"><span class="k">Commission rate</span><span class="v">{{ rtrim(rtrim(number_format($effectiveCommission, 2, '.', ''), '0'), '.') }}% @if ($vendor->commission_percent === null)<span class="crm-sub" style="display:inline;">(platform default)</span>@else<span class="crm-sub" style="display:inline;">(custom rate)</span>@endif</span></div>
            <div class="item"><span class="k">Hub warehouse</span><span class="v">@if ($vendor->warehouse)<a href="{{ route('admin.branches.edit', $vendor->warehouse) }}">{{ $vendor->warehouse->name }} ({{ $vendor->warehouse->code }})</a>@else <span class="pill muted">Not bound</span>@endif</span></div>
            <div class="item"><span class="k">Registered</span><span class="v">{{ \App\Support\Clock::display($vendor->created_at, 'd M Y, h:i A') }}</span></div>
            <div class="item"><span class="k">Approved</span><span class="v">{{ $vendor->approved_at ? \App\Support\Clock::display($vendor->approved_at, 'd M Y, h:i A') : '—' }}</span></div>
            <div class="item"><span class="k">Last login</span><span class="v">{{ $owner?->last_login_at ? \App\Support\Clock::display($owner->last_login_at, 'd M Y, h:i A') : 'Never' }}</span></div>
            <div class="item"><span class="k">Login access</span><span class="v">@if ($vendor->isBlocked()) <span class="pill danger">Blocked — sign-in refused</span>@elseif ($owner && ! $owner->is_active) <span class="pill danger">Owner account inactive</span>@else <span class="pill success">Active — can sign in</span>@endif</span></div>
            <div class="item"><span class="k">Email verified</span><span class="v">{{ $owner?->email_verified_at ? \App\Support\Clock::display($owner->email_verified_at, 'd M Y') : 'Not verified' }}</span></div>
          </div>
          @if ($vendor->admin_note)
            <div class="crm-note"><b>Internal admin note</b>{{ $vendor->admin_note }}</div>
          @endif
        </div>
      </section>

      {{-- Orders --}}
      <section class="db-panel" id="orders">
        <div class="db-panel-head">
          <h2>Orders &amp; Sales</h2>
          <span class="crm-sub" style="display:inline;">{{ $orderStats['all'] }} total · {{ $orderStats['sales'] }} delivered · {{ $orderStats['cancelled'] }} cancelled</span>
        </div>
        <div class="db-table-wrap">
          <table class="db-table">
            <thead><tr><th>Order</th><th>Customer</th><th>Placed</th><th class="num">Total</th><th class="num">Commission</th><th>Status</th><th>Payment</th></tr></thead>
            <tbody>
              @forelse ($orders as $order)
                <tr>
                  <td><a href="{{ route('admin.orders.show', $order) }}"><b>{{ $order->order_no }}</b></a><br><span class="crm-sub">{{ $order->channel === 'pos' ? 'POS' : 'Online' }}</span></td>
                  <td>{{ \Illuminate\Support\Str::limit($order->user?->name ?? $order->customer_name ?? '—', 20) }}</td>
                  <td style="white-space:nowrap;">{{ \App\Support\Clock::display($order->placed_at, 'd M Y') }}</td>
                  <td class="num">{{ \App\Support\ProductCard::money($order->total) }}</td>
                  <td class="num">{{ \App\Support\ProductCard::money($order->commission_amount) }}</td>
                  <td>@include('partials.account.order-status-pill', ['status' => $order->status])</td>
                  <td><span class="pill {{ $order->payment_status === 'paid' ? 'success' : ($order->payment_status === 'refunded' ? 'muted' : 'pending') }}">{{ ucfirst($order->payment_status) }}</span></td>
                </tr>
              @empty
                <tr><td colspan="7" class="crm-empty-box">No orders for this merchant yet.</td></tr>
              @endforelse
            </tbody>
          </table>
        </div>
        @if ($orders->hasPages())
          <div class="db-panel-body" style="padding-top:6px;">
            @include('partials.pagination', ['paginator' => $orders, 'noun' => 'orders'])
          </div>
        @endif
        @if ($orderStats['all'] > 0)
          <div class="db-panel-body" style="padding-top:10px;">
            <a class="btn btn-ghost btn-sm" href="{{ route('admin.orders', ['vendor' => $vendor->id]) }}">View all {{ $orderStats['all'] }} orders in Order Management →</a>
          </div>
        @endif
      </section>

      {{-- Stock --}}
      <section class="db-panel" id="stock">
        <div class="db-panel-head">
          <h2>Hub Stock</h2>
          <span class="crm-sub" style="display:inline;">{{ number_format($stock['skus']) }} active SKUs · {{ number_format($stock['units']) }} units · {{ \App\Support\ProductCard::money($stock['value']) }} value · {{ $stock['low'] }} low · {{ $stock['out'] }} out of stock</span>
        </div>
        <div class="db-table-wrap">
          <table class="db-table">
            <thead><tr><th>Product</th><th class="num">Price</th><th class="num">Stock</th><th class="num">Threshold</th><th>State</th></tr></thead>
            <tbody>
              @forelse ($stockRows as $row)
                @php
                  $qty = (int) $row->quantity;
                  $low = max(1, (int) $row->low_stock_threshold);
                  $stateKey = $qty <= 0 ? 'out' : ($qty <= $low ? 'low' : 'ok');
                @endphp
                <tr>
                  <td>
                    <b>{{ \Illuminate\Support\Str::limit($row->product?->name ?? 'Product removed', 40) }}</b>
                    <span class="crm-sub">{{ $row->product?->sku() ?? '—' }}@if ($row->product?->brand) · {{ $row->product->brand->name }}@endif @if (! $row->is_active) · <span class="pill muted">Inactive</span>@endif</span>
                  </td>
                  <td class="num">{{ \App\Support\ProductCard::money((float) ($row->price_override ?? $row->product?->price ?? 0)) }}@if ($row->price_override !== null)<br><span class="crm-sub">override</span>@endif</td>
                  <td class="num">{{ number_format($qty) }}</td>
                  <td class="num">{{ number_format($low) }}</td>
                  <td>
                    @if ($stateKey === 'out') <span class="pill danger">Out of stock</span>
                    @elseif ($stateKey === 'low') <span class="pill pending">Low stock</span>
                    @else <span class="pill success">In stock</span>@endif
                  </td>
                </tr>
              @empty
                <tr><td colspan="5" class="crm-empty-box">No stock rows — the merchant has not added products to the hub yet.</td></tr>
              @endforelse
            </tbody>
          </table>
        </div>
        @if ($stockRows->hasPages())
          <div class="db-panel-body" style="padding-top:6px;">
            @include('partials.pagination', ['paginator' => $stockRows, 'noun' => 'stock rows'])
          </div>
        @endif
      </section>
    </div>

    {{-- ================================================= right column --}}
    <div class="crm-stack">

      {{-- Access & account actions --}}
      <section class="db-panel" id="access">
        <div class="db-panel-head">
          <h2>Account Access</h2>
          <span class="pill {{ $vendor->statusPill() }}">{{ $vendor->statusLabel() }}</span>
        </div>
        <div class="db-panel-body mrc-access">
          @if ($vendor->isBlocked())
            <p class="crm-hint" style="margin:0;">The account is blocked — sign-in is refused for the owner. Unblock to restore access; then you can suspend or reactivate the verification status.</p>
          @else
            <div class="mrc-access-row">
              <div>
                <b>Suspend / re-activate</b>
                <span class="crm-sub">Suspending hides the hub from new orders; the owner can still sign in. Only approved or suspended merchants can be toggled.</span>
              </div>
              @if (in_array($vendor->status, [\App\Models\Vendor::STATUS_APPROVED, \App\Models\Vendor::STATUS_SUSPENDED], true))
                <form method="post" action="{{ route('admin.merchants.suspend', $vendor) }}">
                  @csrf
                  <button class="btn btn-ghost btn-sm {{ $vendor->status === \App\Models\Vendor::STATUS_APPROVED ? 'crm-danger' : 'crm-ok' }}" type="submit">{{ $vendor->status === \App\Models\Vendor::STATUS_APPROVED ? 'Suspend' : 'Re-activate' }}</button>
                </form>
              @else
                <span class="pill muted">Approve first</span>
              @endif
            </div>

            @if ($vendor->status !== \App\Models\Vendor::STATUS_APPROVED)
              <div class="mrc-access-row">
                <div>
                  <b>Approve application</b>
                  <span class="crm-sub">Marks the documents verified and opens the hub for selling.</span>
                </div>
                <form method="post" action="{{ route('admin.merchants.approve', $vendor) }}">
                  @csrf
                  <button class="btn btn-orange btn-sm" type="submit">✓ Approve</button>
                </form>
              </div>
              @if ($vendor->status !== \App\Models\Vendor::STATUS_SUSPENDED)
                <form method="post" action="{{ route('admin.merchants.reject', $vendor) }}" class="mrc-reject-form">
                  @csrf
                  <label class="crm-field">
                    <span>Reject reason * <span class="crm-sub" style="display:inline;">(shown to the merchant)</span></span>
                    <textarea class="input" name="reason" rows="2" maxlength="500" required placeholder="e.g. Trade license copy is unreadable — re-upload a clear photo."></textarea>
                  </label>
                  <button class="btn btn-ghost btn-sm crm-danger" type="submit">Reject Application</button>
                </form>
              @endif
            @endif
          @endif

          <div class="mrc-access-row">
            <div>
              <b>Reset owner password</b>
              <span class="crm-sub">Generates a fresh 12-character password shown once on this page. The merchant signs in with it at {{ url('vendor/login') }}.</span>
            </div>
            <form method="post" action="{{ route('admin.merchants.reset-password', $vendor) }}" onsubmit="return confirm('Reset the password for {{ $vendor->email }}?');">
              @csrf
              <button class="btn btn-ghost btn-sm" type="submit">Reset Password</button>
            </form>
          </div>

          @if (! $vendor->isBlocked())
            <form method="post" action="{{ route('admin.merchants.block', $vendor) }}" class="mrc-block-form" onsubmit="return confirm('Block {{ addslashes($vendor->shop_name) }}? The owner will no longer be able to sign in.');">
              @csrf
              <div>
                <b>⛔ Block account</b>
                <span class="crm-sub">Blocks sign-in completely (reason required — the owner sees it when they try to log in). The shop is hidden from the storefront. Order, wallet and payout records stay untouched.</span>
              </div>
              <label class="crm-field">
                <span>Block reason *</span>
                <input class="input" type="text" name="reason" maxlength="300" required placeholder="e.g. Repeated policy violations — under investigation (case #123).">
              </label>
              <button class="btn btn-ghost btn-sm crm-danger" type="submit">Block Account</button>
            </form>
          @endif
        </div>
      </section>

      {{-- Payout account details --}}
      <section class="db-panel" id="payout">
        <div class="db-panel-head">
          <h2>Payout Account</h2>
          @if ($vendor->bank_account_number || $vendor->mobile_wallet_number)
            <span class="pill success">Details on file</span>
          @else
            <span class="pill muted">Not added yet</span>
          @endif
        </div>
        <div class="db-panel-body">
          <div class="crm-info crm-info-2">
            <div class="item"><span class="k">Bank account name</span><span class="v">{{ $vendor->bank_account_name ?: '—' }}</span></div>
            <div class="item"><span class="k">Bank account number</span><span class="v">{{ $vendor->bank_account_number ?: '—' }}</span></div>
            <div class="item"><span class="k">Bank name</span><span class="v">{{ $vendor->bank_name ?: '—' }}</span></div>
            <div class="item"><span class="k">Bank branch</span><span class="v">{{ $vendor->bank_branch ?: '—' }}</span></div>
            <div class="item"><span class="k">Routing number</span><span class="v">{{ $vendor->bank_routing_no ?: '—' }}</span></div>
            <div class="item"><span class="k">bKash / mobile wallet</span><span class="v">{{ $vendor->mobile_wallet_number ?: '—' }}</span></div>
          </div>
          <div class="mrc-payout-totals">
            <div><span>Wallet balance</span><b>{{ \App\Support\ProductCard::money($walletCredited) }}</b></div>
            <div><span>Pending payouts</span><b>{{ \App\Support\ProductCard::money($payoutPending) }}</b></div>
            <div><span>Paid out</span><b>{{ \App\Support\ProductCard::money($payoutPaid) }}</b></div>
            <div><span>Available</span><b>{{ \App\Support\ProductCard::money($walletAvailable) }}</b></div>
          </div>
          <a class="btn btn-ghost btn-sm" href="{{ route('admin.payouts') }}">Open Payout Requests →</a>
        </div>
      </section>

      {{-- Wallet management --}}
      <section class="db-panel" id="wallet">
        <div class="db-panel-head">
          <h2>Wallet Management</h2>
          <span class="pill info">Merchant earnings ledger</span>
        </div>
        <div class="db-panel-body">
          <div class="crm-wallet-bal">
            <div class="lbl">Wallet balance (lifetime credited)</div>
            <div class="num">{{ \App\Support\ProductCard::money($walletCredited) }}</div>
            <div class="eq">Available after payouts: {{ \App\Support\ProductCard::money($walletAvailable) }}</div>
            <div class="sub">{{ \App\Support\ProductCard::money($payoutPending) }} pending payout · {{ \App\Support\ProductCard::money($payoutPaid) }} paid out</div>
          </div>

          <form method="post" action="{{ route('admin.merchants.wallet', $vendor) }}" class="crm-wallet-form" id="walletForm">
            @csrf
            <div class="crm-dir" role="radiogroup" aria-label="Wallet adjustment direction">
              <label><input type="radio" name="direction" value="credit" @checked(old('direction', 'credit') === 'credit')><span class="credit">＋ Credit (add to wallet)</span></label>
              <label><input type="radio" name="direction" value="debit" @checked(old('direction') === 'debit')><span class="debit">− Debit (deduct from wallet)</span></label>
            </div>
            <div class="crm-wallet-row">
              <label class="crm-field">
                <span>Amount ({{ \App\Support\Money::symbol() }}) *</span>
                <input class="input" type="number" name="amount" min="1" max="1000000" step="0.01" required value="{{ old('amount') }}" placeholder="e.g. 500">
              </label>
              <label class="crm-field">
                <span>Reason *</span>
                <input class="input" type="text" name="reason" required maxlength="200" value="{{ old('reason') }}" placeholder="e.g. Goodwill credit · adjustment · penalty">
              </label>
            </div>
            <div class="crm-quick" aria-label="Quick amounts">
              @foreach ([500, 1000, 5000, 10000] as $amt)
                <button type="button" onclick="var f=document.getElementById('walletForm'); f.amount.value='{{ $amt }}'; f.reason.focus();">{{ number_format($amt) }}</button>
              @endforeach
            </div>
            <div>
              <button class="btn btn-orange btn-sm" type="submit">Apply to Wallet</button>
            </div>
            <p class="crm-hint">A debit cannot exceed the wallet balance ({{ \App\Support\ProductCard::money($walletCredited) }}) and both credit and debit need a reason. Every adjustment is written to the wallet history below and to the activity log.</p>
          </form>
        </div>
      </section>

      {{-- Wallet history --}}
      <section class="db-panel" id="transactions">
        <div class="db-panel-head">
          <h2>Wallet Transactions</h2>
          <span class="pill muted">{{ $walletTxns->total() }} total</span>
        </div>
        <div class="db-table-wrap">
          <table class="db-table">
            <thead><tr><th>Date</th><th>Activity</th><th class="num">Amount</th><th class="num">Balance</th></tr></thead>
            <tbody>
              @forelse ($walletTxns as $txn)
                <tr>
                  <td style="white-space:nowrap;">{{ \App\Support\Clock::display($txn->created_at, 'd M Y') }}<br><span class="crm-sub">{{ \App\Support\Clock::display($txn->created_at, 'h:i A') }}</span></td>
                  <td>
                    {{ \Illuminate\Support\Str::limit($txn->description ?? $txn->type, 58) }}
                    <span class="crm-sub">{{ str_replace('_', ' ', $txn->type) }}@if ($txn->order) · <a href="{{ route('admin.orders.show', $txn->order) }}">{{ $txn->order->order_no }}</a>@endif</span>
                  </td>
                  <td class="num {{ $txn->amount > 0 ? 'crm-pts-pos' : 'crm-pts-neg' }}">{{ $txn->amount > 0 ? '+' : '−' }}{{ \App\Support\ProductCard::money(abs((float) $txn->amount)) }}</td>
                  <td class="num">{{ \App\Support\ProductCard::money($txn->balance_after) }}</td>
                </tr>
              @empty
                <tr><td colspan="4" class="crm-empty-box">No wallet transactions yet — the wallet is credited when a delivered order is completed.</td></tr>
              @endforelse
            </tbody>
          </table>
        </div>
        @if ($walletTxns->hasPages())
          <div class="db-panel-body" style="padding-top:6px;">
            @include('partials.pagination', ['paginator' => $walletTxns, 'noun' => 'transactions'])
          </div>
        @endif
      </section>

      {{-- Payouts --}}
      <section class="db-panel" id="payouts">
        <div class="db-panel-head">
          <h2>Payout Requests</h2>
          <span class="pill muted">{{ $payouts->count() }} shown</span>
        </div>
        <div class="db-table-wrap">
          <table class="db-table">
            <thead><tr><th>Date</th><th>Method</th><th class="num">Amount</th><th>Status</th></tr></thead>
            <tbody>
              @forelse ($payouts as $payout)
                <tr>
                  <td style="white-space:nowrap;">{{ \App\Support\Clock::display($payout->created_at, 'd M Y') }}<br><span class="crm-sub">#{{ $payout->id }}</span></td>
                  <td>
                    {{ $payout->method === 'bank' ? 'Bank transfer' : 'Mobile wallet' }}
                    @if ($payout->reference)<span class="crm-sub">Ref: {{ $payout->reference }}</span>@endif
                    @if ($payout->note)<span class="crm-sub">{{ \Illuminate\Support\Str::limit($payout->note, 40) }}</span>@endif
                  </td>
                  <td class="num">{{ \App\Support\ProductCard::money($payout->amount) }}</td>
                  <td><span class="pill {{ $payout->status === 'paid' ? 'success' : ($payout->status === 'approved' ? 'info' : ($payout->status === 'rejected' ? 'danger' : 'pending')) }}">{{ ucfirst($payout->status) }}</span></td>
                </tr>
              @empty
                <tr><td colspan="4" class="crm-empty-box">No payout requests from this merchant.</td></tr>
              @endforelse
            </tbody>
          </table>
        </div>
        <div class="db-panel-body" style="padding-top:10px;">
          <a class="btn btn-ghost btn-sm" href="{{ route('admin.payouts') }}">Manage payouts in Payout Requests →</a>
        </div>
      </section>

      {{-- Documents --}}
      <section class="db-panel" id="documents">
        <div class="db-panel-head">
          <h2>Verification Documents</h2>
          <span class="pill {{ $pendingDocs > 0 ? 'pending' : 'muted' }}">{{ $documents->count() }} {{ \Illuminate\Support\Str::plural('document', $documents->count()) }}@if ($pendingDocs > 0) · {{ $pendingDocs }} pending @endif</span>
        </div>
        <div class="db-table-wrap">
          <table class="db-table">
            <thead><tr><th>Document</th><th>Type</th><th>Status</th><th>Uploaded</th><th></th></tr></thead>
            <tbody>
              @forelse ($documents as $doc)
                <tr>
                  <td>{{ $doc->original_name }}</td>
                  <td>{{ $doc->type === 'trade_license' ? 'Trade license' : ($doc->type === 'nid' ? 'NID copy' : ucfirst(str_replace('_', ' ', $doc->type))) }}</td>
                  <td><span class="pill {{ $doc->status === 'verified' ? 'success' : ($doc->status === 'rejected' ? 'danger' : 'pending') }}">{{ ucfirst($doc->status) }}</span></td>
                  <td style="white-space:nowrap;">{{ \App\Support\Clock::display($doc->created_at, 'd M Y') }}</td>
                  <td><a class="btn btn-ghost btn-sm" href="{{ route('admin.merchants.document', [$vendor, $doc]) }}" target="_blank">Download</a></td>
                </tr>
              @empty
                <tr><td colspan="5" class="crm-empty-box">No verification documents submitted yet.</td></tr>
              @endforelse
            </tbody>
          </table>
        </div>
      </section>

      {{-- Delivery areas --}}
      <section class="db-panel" id="areas">
        <div class="db-panel-head">
          <h2>Delivery Areas</h2>
          <span class="pill muted">{{ $areas->count() }}</span>
        </div>
        <div class="db-table-wrap">
          <table class="db-table">
            <thead><tr><th>Area</th><th class="num">Fee</th><th class="num">ETA</th><th>State</th></tr></thead>
            <tbody>
              @forelse ($areas as $area)
                <tr>
                  <td><b>{{ $area->area ?: $area->city }}</b><span class="crm-sub">{{ $area->city }}, {{ $area->division }}</span></td>
                  <td class="num">{{ \App\Support\ProductCard::money($area->delivery_fee) }}</td>
                  <td class="num">{{ $area->estimated_hours ? $area->estimated_hours.' h' : '—' }}</td>
                  <td><span class="pill {{ $area->is_active ? 'success' : 'muted' }}">{{ $area->is_active ? 'Active' : 'Paused' }}</span></td>
                </tr>
              @empty
                <tr><td colspan="4" class="crm-empty-box">No delivery areas configured by the merchant.</td></tr>
              @endforelse
            </tbody>
          </table>
        </div>
      </section>

      {{-- Admin activity --}}
      <section class="db-panel" id="activity">
        <div class="db-panel-head">
          <h2>Merchant Activity Log</h2>
          <span class="pill muted">{{ $activity->count() }} recent</span>
        </div>
        <div class="db-panel-body">
          @forelse ($activity as $log)
            <div class="mrc-log-row">
              <span class="mrc-log-dot"></span>
              <div>
                <b>{{ $log->action }}</b>
                <span class="crm-sub">{{ \App\Support\Clock::display($log->created_at, 'd M Y, h:i A') }}@if ($log->user) · by {{ $log->user->name }}@endif</span>
              </div>
            </div>
          @empty
            <p style="margin:0;color:#69707c;font-size:13px;">No admin actions recorded for this merchant yet.</p>
          @endforelse
        </div>
      </section>
    </div>
  </div>
@endsection
