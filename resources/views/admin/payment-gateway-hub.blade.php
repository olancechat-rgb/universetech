@extends('layouts.admin')
@section('title', 'Payment Gateway Management — Universe Tech Admin')

@push('styles')
<style>
    .pgh-actions { display: flex; gap: 8px; flex-wrap: wrap; align-items: center; }
    .pgh-note { background: #eef4fd; border: 1px solid #c5d9f5; color: #1c4e9c; border-radius: 10px; padding: 11px 14px; font-size: 13px; line-height: 1.6; margin-bottom: 16px; }
    .pgh-note b { color: #143b78; }
    .pgh-code { font-family: ui-monospace, Consolas, monospace; font-size: 12px; color: #69707c; background: #f1f3f5; padding: 2px 7px; border-radius: 6px; }
    .pgh-gw { display: flex; align-items: center; gap: 10px; min-width: 0; }
    .pgh-gw b { display: block; line-height: 1.25; }
    .pgh-sub { display: block; font-size: 12px; color: #6b7280; line-height: 1.45; }
    .pgh-tag { display: inline-flex; align-items: center; justify-content: center; min-width: 46px; padding: 4px 9px; border-radius: 8px; font-size: 11px; font-weight: 800; letter-spacing: .2px; background: #eef1f5; color: #334155; flex: none; }
    .pgh-tag.t-bkash { background: #fde7f0; color: #b1085b; }
    .pgh-tag.t-nagad { background: #fdeceb; color: #c0392b; }
    .pgh-tag.t-bank { background: #e8eefc; color: #2458d6; }
    .pgh-tag.t-cod { background: #e6f4ea; color: #1e8e3e; }
    .pgh-tag.t-ssl { background: #e7f0fd; color: #1558b8; }
    .pgh-tag.t-stripe { background: #ede9fe; color: #5b21b6; }
    .pgh-tag.t-paypal { background: #e0f2fe; color: #0369a1; }
    .pgh-tag.t-card { background: #eef1f5; color: #334155; }
    .pgh-tag.t-wallet { background: #eef1f5; color: #334155; }
    .pgh-actions form { display: inline-flex; margin: 0; }
    .pgh-empty { text-align: center; padding: 26px 16px; color: #69707c; font-size: 13px; }
    .pgh-num { text-align: right; white-space: nowrap; font-variant-numeric: tabular-nums; }
    .pgh-shot { display: inline-flex; align-items: center; gap: 4px; font-size: 11.5px; font-weight: 700; color: #166534; }
    .pgh-live { display: inline-flex; align-items: center; gap: 5px; font-size: 11.5px; font-weight: 700; }
    .pgh-live .dot { width: 7px; height: 7px; border-radius: 50%; background: #1e8e3e; display: inline-block; }
    .pgh-live.off .dot { background: #b6bdc7; }
</style>
@endpush

@section('content')
  @php
    $toneClass = ['success' => 'success', 'pending' => 'pending', 'danger' => 'danger', 'muted' => 'muted', 'info' => 'info'];
  @endphp

  <div class="db-page-head">
    <div>
      <h1>Payment Gateway Management</h1>
      <p>Which payment methods are live on the checkout, the payment proofs customers send (sender number, TrxID, screenshot) waiting for your verification, and the latest gateway activity. The checkout integration itself is unchanged — this is the control room for it.</p>
    </div>
    <div class="pgh-actions">
      <a class="btn btn-orange btn-sm" href="{{ route('admin.settings.payments') }}">Payment Gateway Configure</a>
      <a class="btn btn-ghost btn-sm" href="{{ route('admin.transactions', ['status' => 'awaiting_verification']) }}">Payment Gateway Proof</a>
      <a class="btn btn-ghost btn-sm" href="{{ route('admin.transactions') }}">All Transactions</a>
    </div>
  </div>

  <div class="pgh-note">
    <b>How the flow works:</b> a customer picks an enabled method at checkout →
    <b>Cash on Delivery</b> needs nothing; <b>Manual</b> methods (bKash / Nagad Personal, Bank Transfer) show your instructions, then the customer submits the sender number + TrxID + screenshot on the payment page and the proof appears in <b>Payment Gateway Proof</b> below for you to approve or reject;
    <b>Online gateways</b> (SSLCommerz, bKash PGW, Nagad PGW, Stripe, PayPal) redirect to the hosted page and confirm automatically. Configure credentials and sandbox/live mode under <a href="{{ route('admin.settings.payments') }}">Payment Gateway Configure</a>.
  </div>

  <div class="stat-grid">
    <div class="stat-card">
      <span class="stat-ico blue">💳</span>
      <span><span class="stat-value">{{ $stats['enabled'] }} <span style="font-size:14px;font-weight:600;color:#69707c;">/ {{ $stats['total_gateways'] }}</span></span><br><span class="stat-label">Gateways enabled on checkout</span></span>
    </div>
    <div class="stat-card">
      <span class="stat-ico orange">🧾</span>
      <span><span class="stat-value">{{ $stats['awaiting_count'] }}</span><br><span class="stat-label">Proofs awaiting verification ({{ \App\Support\ProductCard::money($stats['awaiting_sum']) }})</span></span>
    </div>
    <div class="stat-card">
      <span class="stat-ico green">✓</span>
      <span><span class="stat-value">{{ \App\Support\ProductCard::money($stats['paid_today_sum']) }}</span><br><span class="stat-label">Paid today · {{ $stats['paid_today_count'] }} payment{{ $stats['paid_today_count'] === 1 ? '' : 's' }} (all time {{ \App\Support\ProductCard::money($stats['paid_total_sum']) }})</span></span>
    </div>
    <div class="stat-card">
      <span class="stat-ico red">↩</span>
      <span><span class="stat-value">{{ $stats['refunded_count'] }}</span><br><span class="stat-label">Refunded ({{ \App\Support\ProductCard::money($stats['refunded_sum']) }}) · {{ $stats['failed_count'] }} failed/cancelled</span></span>
    </div>
  </div>

  <section class="db-panel" style="margin-bottom:16px;">
    <div class="db-panel-head">
      <h2>Gateways</h2>
      <span class="pill muted">{{ $stats['total_gateways'] }} methods · {{ $stats['enabled'] }} live</span>
    </div>
    <div class="db-table-wrap">
      <table class="db-table">
        <thead>
          <tr><th>Gateway</th><th>Type</th><th>Mode</th><th>Checkout</th><th class="pgh-num">Payments</th><th class="pgh-num">Paid</th><th class="pgh-num">Awaiting proofs</th><th></th></tr>
        </thead>
        <tbody>
          @foreach ($gateways as $gw)
            @php
              [$tag, $tagClass] = $gw->tag();
              $tagClass = str_replace('tag-', 't-', $tagClass);
              $nums = $perGateway[$gw->code] ?? null;
            @endphp
            <tr>
              <td>
                <div class="pgh-gw">
                  <span class="pgh-tag {{ $tagClass }}">{{ $tag }}</span>
                  <span style="min-width:0;">
                    <b>{{ $gw->name }}</b>
                    <span class="pgh-sub"><span class="pgh-code">{{ $gw->code }}</span></span>
                  </span>
                </div>
              </td>
              <td>{{ $gw->typeLabel() }}</td>
              <td>{{ $gw->isGateway() ? ucfirst((string) $gw->mode) : '—' }}</td>
              <td>
                @if ($gw->is_enabled)
                  <span class="pgh-live"><span class="dot"></span> Live on checkout</span>
                @else
                  <span class="pgh-live off"><span class="dot"></span> Not shown</span>
                @endif
              </td>
              <td class="pgh-num">{{ $nums ? number_format((int) $nums->total) : 0 }}</td>
              <td class="pgh-num">{{ $nums ? number_format((int) $nums->paid_count) : 0 }}<span class="pgh-sub">{{ $nums ? \App\Support\ProductCard::money((float) $nums->paid_sum) : '—' }}</span></td>
              <td class="pgh-num">
                @if ($nums && (int) $nums->awaiting_count > 0)
                  <a href="{{ route('admin.transactions', ['gateway' => $gw->code, 'status' => 'awaiting_verification']) }}"><span class="pill pending">{{ (int) $nums->awaiting_count }} to verify</span></a>
                @else
                  <span style="color:#9aa1ab;">0</span>
                @endif
              </td>
              <td>
                <div class="pgh-actions">
                  <a class="btn btn-ghost btn-sm" href="{{ route('admin.settings.payments') }}#gw-{{ $gw->code }}">Configure</a>
                  <a class="btn btn-ghost btn-sm" href="{{ route('admin.transactions', ['gateway' => $gw->code]) }}">Transactions</a>
                </div>
              </td>
            </tr>
          @endforeach
          @foreach ($unknownCodes as $code)
            @php $nums = $perGateway[$code]; @endphp
            <tr>
              <td>
                <div class="pgh-gw">
                  <span class="pgh-tag">{{ strtoupper(substr($code, 0, 6)) }}</span>
                  <span style="min-width:0;">
                    <b>{{ \App\Models\PaymentGateway::label($code) }}</b>
                    <span class="pgh-sub"><span class="pgh-code">{{ $code }}</span> · legacy / offline record</span>
                  </span>
                </div>
              </td>
              <td>Legacy</td>
              <td>—</td>
              <td><span class="pgh-live off"><span class="dot"></span> Not on checkout</span></td>
              <td class="pgh-num">{{ number_format((int) $nums->total) }}</td>
              <td class="pgh-num">{{ number_format((int) $nums->paid_count) }}<span class="pgh-sub">{{ \App\Support\ProductCard::money((float) $nums->paid_sum) }}</span></td>
              <td class="pgh-num">{{ (int) $nums->awaiting_count }}</td>
              <td><a class="btn btn-ghost btn-sm" href="{{ route('admin.transactions', ['gateway' => $code]) }}">Transactions</a></td>
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>
  </section>

  <div style="display:grid;grid-template-columns:1.35fr 1fr;gap:16px;align-items:start;">
    <section class="db-panel">
      <div class="db-panel-head">
        <h2>Payment Proofs — Awaiting Verification</h2>
        <a class="btn btn-orange btn-sm" href="{{ route('admin.transactions', ['status' => 'awaiting_verification']) }}">Open verifying queue ({{ $stats['awaiting_count'] }}) →</a>
      </div>
      <div class="db-table-wrap">
        <table class="db-table">
          <thead><tr><th>Submitted</th><th>Order / customer</th><th>Method</th><th class="pgh-num">Amount</th><th>Sender / TrxID / proof</th><th></th></tr></thead>
          <tbody>
            @forelse ($awaiting as $p)
              <tr>
                <td style="white-space:nowrap;">{{ \App\Support\Clock::display($p->created_at, 'd M Y') }}<span class="pgh-sub">{{ \App\Support\Clock::display($p->created_at, 'H:i') }}</span></td>
                <td>
                  @if ($p->order)
                    <a href="{{ route('admin.orders.show', $p->order) }}"><b>{{ $p->order->order_no }}</b></a>
                    <span class="pgh-sub">{{ $p->order->customer_name }} · {{ $p->order->customer_phone }}</span>
                  @else
                    <span style="color:#69707c;">Order removed</span>
                  @endif
                </td>
                <td>{{ $p->gatewayLabel() }}</td>
                <td class="pgh-num"><b>{{ \App\Support\ProductCard::money($p->amount) }}</b></td>
                <td>
                  {{ $p->sender_number ?: '—' }}<span class="pgh-sub">{{ $p->transaction_id ?: 'no TrxID' }}</span>
                  @if ($p->screenshot_path)<span class="pgh-shot">📎 screenshot attached</span>@endif
                </td>
                <td><a class="btn btn-ghost btn-sm" href="{{ route('admin.transactions.show', $p) }}">Review</a></td>
              </tr>
            @empty
              <tr><td colspan="6" class="pgh-empty">Nothing is waiting for verification right now. New manual payment proofs (bKash / Nagad / bank) will appear here the moment a customer submits them.</td></tr>
            @endforelse
          </tbody>
        </table>
      </div>
    </section>

    <section class="db-panel">
      <div class="db-panel-head">
        <h2>Recent Gateway Activity</h2>
        <a class="btn btn-ghost btn-sm" href="{{ route('admin.transactions') }}">All →</a>
      </div>
      <div class="db-table-wrap">
        <table class="db-table">
          <thead><tr><th>When</th><th>Order</th><th>Method</th><th class="pgh-num">Amount</th><th>Status</th></tr></thead>
          <tbody>
            @forelse ($recent as $p)
              <tr>
                <td style="white-space:nowrap;">{{ \App\Support\Clock::display($p->created_at, 'd M') }}<span class="pgh-sub">{{ \App\Support\Clock::display($p->created_at, 'H:i') }}</span></td>
                <td>
                  @if ($p->order)
                    <a href="{{ route('admin.transactions.show', $p) }}"><b>{{ $p->order->order_no }}</b></a>
                  @else
                    <span style="color:#69707c;">#{{ $p->id }}</span>
                  @endif
                </td>
                <td>{{ $p->gatewayLabel() }}</td>
                <td class="pgh-num">{{ \App\Support\ProductCard::money($p->amount) }}</td>
                <td><span class="pill {{ $toneClass[$p->statusClass()] ?? 'muted' }}">{{ $p->statusLabel() }}</span></td>
              </tr>
            @empty
              <tr><td colspan="5" class="pgh-empty">No gateway activity yet — failed, cancelled, refunded and awaiting payments will be listed here.</td></tr>
            @endforelse
          </tbody>
        </table>
      </div>
    </section>
  </div>
@endsection
