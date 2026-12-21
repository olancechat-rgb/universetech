@extends('layouts.admin')
@section('title', $vendor->shop_name.' — Universe Tech Admin')

@section('content')
  <a class="back-link" href="{{ route('admin.merchants') }}">
    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M15 5l-7 7 7 7"/></svg>
    Back to Vendors
  </a>

  <div class="db-page-head">
    <div>
      <h1>{{ $vendor->shop_name }}</h1>
      <p>{{ $vendor->user?->name }} · {{ $vendor->phone }} · {{ $vendor->area ? $vendor->area.', ' : '' }}{{ $vendor->city }} ·
        @if ($vendor->status === 'approved')<span class="pill success">Approved</span>
        @elseif ($vendor->status === 'pending')<span class="pill pending">Pending verification</span>
        @elseif ($vendor->status === 'rejected')<span class="pill danger">Rejected</span>
        @else<span class="pill danger">{{ ucfirst($vendor->status) }}</span>@endif
      </p>
    </div>
    <div style="display:flex;gap:8px;flex-wrap:wrap;">
      @if (in_array($vendor->status, ['pending', 'under_review', 'rejected'], true))
        <form method="post" action="{{ route('admin.merchants.approve', $vendor) }}">
          @csrf
          <button class="btn btn-orange btn-sm" type="submit">✓ Approve Vendor</button>
        </form>
        <details style="position:relative;">
          <summary class="btn btn-ghost btn-sm" style="cursor:pointer;list-style:none;color:var(--red);">Reject</summary>
          <form method="post" action="{{ route('admin.merchants.reject', $vendor) }}" style="position:absolute;right:0;top:38px;z-index:5;background:#fff;border:1px solid #e4e7ec;border-radius:10px;padding:12px;box-shadow:0 8px 24px rgba(15,21,29,.12);min-width:280px;">
            @csrf
            <label style="font-size:12.5px;font-weight:600;">Rejection reason (the vendor sees this)</label>
            <textarea class="textarea" name="reason" required maxlength="500" rows="3" style="width:100%;margin:6px 0 10px;" placeholder="e.g. trade license copy unreadable"></textarea>
            <button class="btn btn-sm" type="submit" style="color:var(--red);">Reject Application</button>
          </form>
        </details>
      @elseif ($vendor->status === 'approved')
        <form method="post" action="{{ route('admin.merchants.suspend', $vendor) }}">
          @csrf
          <button class="btn btn-ghost btn-sm" type="submit" style="color:var(--red);">Suspend</button>
        </form>
      @elseif ($vendor->status === 'suspended')
        <form method="post" action="{{ route('admin.merchants.suspend', $vendor) }}">
          @csrf
          <button class="btn btn-orange btn-sm" type="submit">Re-activate</button>
        </form>
      @endif
    </div>
  </div>

  @if ($vendor->status === 'rejected' && $vendor->rejection_reason)
    <div class="alert alert-error"><b>Rejected:</b> {{ $vendor->rejection_reason }}</div>
  @endif

  <div class="stat-grid">
    <div class="stat-card"><span class="stat-ico blue">📦</span><span><span class="stat-value">{{ $vendor->orders_count }}</span><br><span class="stat-label">Orders received</span></span></div>
    <div class="stat-card"><span class="stat-ico green">💰</span><span><span class="stat-value">{{ \App\Support\ProductCard::money($walletBalance) }}</span><br><span class="stat-label">Wallet balance</span></span></div>
    <div class="stat-card"><span class="stat-ico orange">🗂️</span><span><span class="stat-value">{{ $stockRows }}</span><br><span class="stat-label">Active stocked SKUs</span></span></div>
    <div class="stat-card"><span class="stat-ico red">%</span><span><span class="stat-value">{{ (float) ($vendor->commission_percent ?: \App\Models\Setting::get('vendor_commission_percent', 7.5)) }}</span><br><span class="stat-label">Commission %</span></span></div>
  </div>

  <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;align-items:start;">
    <section class="db-panel">
      <div class="db-panel-head"><h2>Verification Documents</h2></div>
      @if ($documents->isEmpty())
        <div class="db-panel-body" style="color:#69707c;font-size:13.5px;">No documents submitted.</div>
      @else
        <div class="db-table-wrap">
          <table class="db-table">
            <thead><tr><th>Document</th><th>File</th><th>Status</th><th>Submitted</th><th></th></tr></thead>
            <tbody>
              @foreach ($documents as $doc)
                <tr>
                  <td>{{ $doc->type === 'trade_license' ? 'Trade license' : 'NID copy' }}</td>
                  <td>{{ $doc->original_name }}</td>
                  <td><span class="pill {{ $doc->status === 'verified' ? 'success' : ($doc->status === 'rejected' ? 'danger' : 'pending') }}">{{ ucfirst($doc->status) }}</span></td>
                  <td>{{ \App\Support\Clock::display($doc->created_at, 'd M Y') }}</td>
                  <td><a class="btn btn-ghost btn-sm" href="{{ route('admin.merchants.document', [$vendor, $doc]) }}" target="_blank">Download</a></td>
                </tr>
              @endforeach
            </tbody>
          </table>
        </div>
      @endif
      <div class="db-panel-body" style="border-top:1px solid #e4e7ec;">
        <ul class="info-list">
          <li><span class="k">Trade license no</span><span class="v">{{ $vendor->trade_license_no ?? '—' }}</span></li>
          <li><span class="k">Bank account</span><span class="v">{{ $vendor->bank_name ? $vendor->bank_name.' •••• '.substr((string) $vendor->bank_account_number, -4) : '—' }}</span></li>
          <li><span class="k">Mobile wallet</span><span class="v">{{ $vendor->mobile_wallet_number ?? '—' }}</span></li>
        </ul>
      </div>
    </section>

    <section class="db-panel">
      <div class="db-panel-head"><h2>Recent Orders</h2></div>
      <div class="db-table-wrap">
        <table class="db-table">
          <thead><tr><th>Order</th><th>Total</th><th>Status</th></tr></thead>
          <tbody>
            @forelse ($orders as $order)
              <tr>
                <td><a href="{{ route('admin.orders.show', $order) }}">{{ $order->order_no }}</a></td>
                <td class="num">{{ \App\Support\ProductCard::money($order->total) }}</td>
                <td>@include('partials.account.order-status-pill', ['status' => $order->status])</td>
              </tr>
            @empty
              <tr><td colspan="3" style="text-align:center;padding:24px;color:#69707c;">No orders yet.</td></tr>
            @endforelse
          </tbody>
        </table>
      </div>
    </section>
  </div>

  <section class="db-panel" style="margin-top:16px;">
    <div class="db-panel-head"><h2>Wallet Transactions</h2></div>
    <div class="db-table-wrap">
      <table class="db-table">
        <thead><tr><th>Date</th><th>Description</th><th class="num">Amount</th><th class="num">Balance</th></tr></thead>
        <tbody>
          @forelse ($wallet as $tx)
            <tr>
              <td>{{ \App\Support\Clock::display($tx->created_at, 'd M Y') }}</td>
              <td>{{ \Illuminate\Support\Str::limit($tx->description, 60) }}</td>
              <td class="num" style="color:var(--green);font-weight:700;">+{{ \App\Support\ProductCard::money($tx->amount) }}</td>
              <td class="num">{{ \App\Support\ProductCard::money($tx->balance_after) }}</td>
            </tr>
          @empty
            <tr><td colspan="4" style="text-align:center;padding:24px;color:#69707c;">No wallet activity.</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </section>
@endsection
