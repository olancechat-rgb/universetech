@extends('layouts.admin')
@section('title', 'Payment #'.$payment->id.' — Universe Tech Admin')

@section('content')
  @php
    use App\Models\Payment;
    use App\Models\PaymentGateway;
    use App\Support\ProductCard;
    use App\Support\Clock;

    $order = $payment->order;
    $locked = in_array($payment->status, [Payment::STATUS_PAID, Payment::STATUS_REFUNDED, Payment::STATUS_CANCELLED], true);
    $raw = $payment->raw_response;
    $rawJson = $raw ? json_encode($raw, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : null;
  @endphp

  <a class="back-link" href="{{ route('admin.transactions') }}">
    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M15 5l-7 7 7 7"/></svg>
    Back to Transactions
  </a>

  <div class="db-page-head">
    <div>
      <h1>Payment #{{ $payment->id }} <span class="pill {{ $payment->statusClass() }}" style="vertical-align:middle;margin-left:6px;">{{ $payment->statusLabel() }}</span></h1>
      <p>
        {{ $payment->gatewayLabel() }} · {{ ProductCard::money($payment->amount) }}
        @if ($order) · order <a href="{{ route('admin.orders.show', $order) }}"><b>{{ $order->order_no }}</b></a>@endif
        · created {{ Clock::display($payment->created_at, 'd F Y, h:i A') }}
      </p>
    </div>
    @if ($order)
      <div style="display:flex;gap:8px;flex-wrap:wrap;">
        <a class="btn btn-sm" href="{{ route('admin.orders.show', $order) }}">Open Order</a>
      </div>
    @endif
  </div>

  <div style="display:grid;grid-template-columns:1fr 340px;gap:16px;align-items:start;">
    <div class="side-stack">
      <section class="db-panel">
        <div class="db-panel-head"><h2>Payment Details</h2></div>
        <div class="db-panel-body">
          <ul class="info-list">
            <li><span class="k">Payment ID</span><span class="v">#{{ $payment->id }}</span></li>
            <li><span class="k">Order</span><span class="v">@if ($order)<a href="{{ route('admin.orders.show', $order) }}">{{ $order->order_no }}</a>@else — @endif</span></li>
            @if ($order)
              <li><span class="k">Customer</span><span class="v">{{ $order->customer_name }}<br><span style="font-weight:500;color:#69707c;font-size:12px;">{{ $order->customer_phone }}@if ($order->customer_email) · {{ $order->customer_email }}@endif</span></span></li>
              <li><span class="k">Order total</span><span class="v">{{ ProductCard::money($order->total) }} <span style="font-weight:500;color:#69707c;font-size:12px;">· {{ ucfirst($order->payment_status) }}</span></span></li>
            @endif
            <li><span class="k">Gateway</span><span class="v">{{ $payment->gatewayLabel() }} @if ($payment->gateway_code)<span style="font-weight:500;color:#69707c;font-size:12px;">({{ $payment->gateway_code }})</span>@endif</span></li>
            <li><span class="k">Amount</span><span class="v">{{ ProductCard::money($payment->amount) }}</span></li>
            <li><span class="k">Status</span><span class="v"><span class="pill {{ $payment->statusClass() }}">{{ $payment->statusLabel() }}</span></span></li>
            <li><span class="k">Transaction ID (TrxID)</span><span class="v" style="font-family:ui-monospace,Consolas,monospace;">{{ $payment->transaction_id ?: '—' }}</span></li>
            <li><span class="k">Sender number</span><span class="v">{{ $payment->sender_number ?: '—' }}</span></li>
            <li><span class="k">Gateway reference</span><span class="v">{{ $payment->reference ?: '—' }}</span></li>
            <li><span class="k">Verified by</span><span class="v">{{ $payment->verifier?->name ?? '—' }}</span></li>
            <li><span class="k">Verified at</span><span class="v">{{ $payment->verified_at ? Clock::display($payment->verified_at, 'd M Y, h:i A') : '—' }}</span></li>
            <li><span class="k">Paid at</span><span class="v">{{ $payment->paid_at ? Clock::display($payment->paid_at, 'd M Y, h:i A') : '—' }}</span></li>
            <li><span class="k">Created at</span><span class="v">{{ Clock::display($payment->created_at, 'd M Y, h:i A') }}</span></li>
            <li><span class="k">Note</span><span class="v" style="font-weight:600;max-width:60%;">{{ $payment->note ?: '—' }}</span></li>
          </ul>
        </div>
      </section>

      @if ($payment->screenshot_path)
        <section class="db-panel">
          <div class="db-panel-head"><h2>Payment Screenshot</h2></div>
          <div class="db-panel-body">
            <a href="{{ route('admin.transactions.screenshot', $payment) }}" target="_blank" rel="noopener">
              <img src="{{ route('admin.transactions.screenshot', $payment) }}" alt="Payment screenshot for #{{ $payment->id }}" style="max-width:100%;max-height:520px;border:1px solid #e4e7ec;border-radius:10px;display:block;">
            </a>
            <p style="margin:8px 0 0;font-size:12px;color:#69707c;">Click the image to open it full size. Stored privately — only admin users with payment permission can view it.</p>
          </div>
        </section>
      @endif

      @if ($rawJson)
        <section class="db-panel">
          <div class="db-panel-head"><h2>Gateway Response (raw)</h2></div>
          <div class="db-panel-body">
            <pre style="margin:0;padding:12px 14px;background:#0f151d;color:#c9d6e3;border-radius:9px;font-size:12px;line-height:1.55;overflow:auto;max-height:380px;">{{ $rawJson }}</pre>
          </div>
        </section>
      @endif
    </div>

    <div class="side-stack">
      <section class="db-panel">
        <div class="db-panel-head"><h2>{{ $locked ? 'Actions' : 'Verify Payment' }}</h2></div>
        <div class="db-panel-body">
          @if ($payment->status === Payment::STATUS_PAID)
            <div style="display:flex;gap:8px;align-items:flex-start;font-size:13px;color:#166534;background:#f0faf3;border:1px solid #b7e4c7;border-radius:9px;padding:10px 12px;line-height:1.5;">
              <span>✓</span>
              <span><b>Marked as paid.</b> @if ($payment->paid_at) {{ Clock::display($payment->paid_at, 'd M Y, h:i A') }}@if ($payment->verifier) by {{ $payment->verifier->name }}@endif.@endif @if ($order) The order's payment status is <b>{{ $order->payment_status }}</b>.@endif</span>
            </div>
          @elseif (in_array($payment->status, [Payment::STATUS_REFUNDED, Payment::STATUS_CANCELLED], true))
            <div style="font-size:13px;color:#69707c;line-height:1.55;">
              This payment is <b>{{ $payment->statusLabel() }}</b> and can no longer be approved or rejected. Ask the customer to submit a new payment from their order's payment page.
            </div>
          @else
            <form method="post" action="{{ route('admin.transactions.approve', $payment) }}" style="display:grid;gap:8px;margin-bottom:14px;">
              @csrf
              <label style="font-size:12.5px;font-weight:700;color:#4b5563;">Admin note (optional — shown on the payment &amp; order timeline)</label>
              <input class="input" type="text" name="note" maxlength="250" placeholder="e.g. Verified against bKash statement">
              <button class="btn btn-orange btn-block" type="submit">Approve — Mark as Paid</button>
              <p style="margin:0;font-size:12px;color:#69707c;line-height:1.5;">Marks this payment paid, sets the order to paid, cancels the customer's other open payment attempts and adds a timeline entry.</p>
            </form>

            <hr style="border:0;border-top:1px dashed #e2e6ea;margin:0 0 14px;">

            <form method="post" action="{{ route('admin.transactions.reject', $payment) }}" style="display:grid;gap:8px;">
              @csrf
              <label style="font-size:12.5px;font-weight:700;color:#4b5563;">Reject reason (required — the customer sees it)</label>
              <input class="input" type="text" name="note" maxlength="250" required placeholder="e.g. TrxID not found in our bKash statement">
              <button class="btn btn-ghost btn-block" type="submit" style="color:#d93025;border-color:#f0c2c0;">Reject Payment</button>
              <p style="margin:0;font-size:12px;color:#69707c;line-height:1.5;">Marks the attempt failed with “Rejected: …” and lets the customer resubmit the payment info.</p>
            </form>
          @endif
        </div>
      </section>

      @if ($gatewayRow)
        <section class="db-panel">
          <div class="db-panel-head"><h2>Gateway Config</h2></div>
          <div class="db-panel-body">
            <ul class="info-list">
              <li><span class="k">Type</span><span class="v">{{ $gatewayRow->typeLabel() }}</span></li>
              <li><span class="k">Mode</span><span class="v">{{ ucfirst($gatewayRow->mode) }}</span></li>
              <li><span class="k">Enabled</span><span class="v">{{ $gatewayRow->is_enabled ? 'Yes' : 'No' }}</span></li>
            </ul>
            <a class="btn btn-ghost btn-sm" style="margin-top:10px;" href="{{ route('admin.settings.payments') }}#gw-{{ $gatewayRow->code }}">Configure gateway</a>
          </div>
        </section>
      @endif
    </div>
  </div>
@endsection
