@extends('layouts.admin')
@section('title', 'Order '.$order->order_no.' — Universe Tech Admin')

@section('content')
  <a class="back-link" href="{{ route('admin.orders') }}">
    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M15 5l-7 7 7 7"/></svg>
    Back to Orders
  </a>

  <div class="db-page-head">
    <div>
      <h1>Order {{ $order->order_no }}</h1>
      <p>{{ $order->customer_name }} · {{ $order->customer_phone }} · placed {{ \App\Support\Clock::display($order->placed_at, 'd F Y, h:i A') }} · hub <b>{{ $order->vendor?->shop_name ?? 'unassigned' }}</b> · @include('partials.account.order-status-pill', ['status' => $order->status])</p>
    </div>
    <div style="display:flex;gap:8px;flex-wrap:wrap;">
      @if ($order->status === \App\Models\Order::STATUS_PENDING)
        <details style="position:relative;">
          <summary class="btn btn-ghost btn-sm" style="cursor:pointer;list-style:none;">Re-assign Hub</summary>
          <form method="post" action="{{ route('admin.orders.reassign', $order) }}" style="position:absolute;right:0;top:38px;z-index:5;background:#fff;border:1px solid #e4e7ec;border-radius:10px;padding:12px;box-shadow:0 8px 24px rgba(15,21,29,.12);min-width:240px;">
            @csrf
            <label style="font-size:12.5px;font-weight:600;">Assign to approved hub</label>
            <select class="select" name="vendor" required style="width:100%;margin:6px 0 10px;">
              @foreach (\App\Models\Vendor::approved()->get() as $vendor)
                <option value="{{ $vendor->id }}" {{ $vendor->id === $order->vendor_id ? 'selected' : '' }}>{{ $vendor->shop_name }}</option>
              @endforeach
            </select>
            <button class="btn btn-sm btn-orange" type="submit">Re-assign</button>
          </form>
        </details>
      @endif
      @if (! in_array($order->stateGroup(), ['completed', 'cancelled'], true))
        <details style="position:relative;">
          <summary class="btn btn-ghost btn-sm" style="cursor:pointer;list-style:none;color:var(--red);">Cancel Order</summary>
          <form method="post" action="{{ route('admin.orders.cancel', $order) }}" style="position:absolute;right:0;top:38px;z-index:5;background:#fff;border:1px solid #e4e7ec;border-radius:10px;padding:12px;box-shadow:0 8px 24px rgba(15,21,29,.12);min-width:260px;">
            @csrf
            <label style="font-size:12.5px;font-weight:600;">Reason (shown to the customer)</label>
            <input class="input" type="text" name="reason" required maxlength="250" placeholder="e.g. stock unavailable at hub" style="width:100%;margin:6px 0 10px;">
            <button class="btn btn-sm" type="submit" style="color:var(--red);">Cancel &amp; Restore Stock</button>
          </form>
        </details>
      @endif
    </div>
  </div>

  <div style="display:grid;grid-template-columns:1fr 330px;gap:16px;align-items:start;">
    <div class="side-stack">
      <section class="db-panel">
        <div class="db-panel-head"><h2>Status Timeline</h2></div>
        <div class="db-panel-body">
          <ol class="tl">
            @foreach ($logs as $log)
              @php $logBadge = app(\App\Services\OrderStatusService::class)->badge($log->status); @endphp
              <li class="tl-step done">
                <span class="tl-dot" style="background: {{ $logBadge['color'] }}; border-color: {{ $logBadge['color'] }}; color: #fff;"><svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6 9 17l-5-5"/></svg></span>
                <span class="tl-text">
                  <span class="tl-title">{{ $logBadge['name'] }}</span>
                  <span class="tl-date">{{ \App\Support\Clock::display($log->created_at, 'd M Y, h:i A') }}@if ($log->actor_type) · by {{ $log->actor_type }}@endif</span>
                  @if ($log->note)<span class="tl-note">{{ $log->note }}</span>@endif
                </span>
              </li>
            @endforeach
          </ol>
        </div>
      </section>

      <section class="db-panel">
        <div class="db-panel-head"><h2>Items</h2><span class="pill muted">{{ $order->items->count() }}</span></div>
        <div class="db-table-wrap">
          <table class="db-table">
            <thead><tr><th>Product</th><th>Unit</th><th>Qty</th><th>Total</th><th>Commission</th><th>Warranty</th></tr></thead>
            <tbody>
              @foreach ($order->items as $item)
                <tr>
                  <td>
                    @if ($item->product)
                      <a href="{{ route('public.product.show', $item->product->slug) }}">{{ $item->name }}</a>
                    @else
                      {{ $item->name }}
                    @endif
                    @if ($item->attributes)
                      <br><span style="font-size:12.5px;color:#69707c;">
                        @foreach ($item->attributes as $k => $v)
                          <b>{{ $k }}:</b> {{ $v }}@if (! $loop->last) · @endif
                        @endforeach
                      </span>
                    @endif
                  </td>
                  <td class="num">{{ \App\Support\ProductCard::money($item->unit_price) }}</td>
                  <td>{{ $item->quantity }}</td>
                  <td class="num">{{ \App\Support\ProductCard::money($item->line_total) }}</td>
                  <td class="num" style="color:var(--green);">{{ \App\Support\ProductCard::money($item->commission_amount) }}</td>
                  <td>{{ $item->warranty_months }} mo</td>
                </tr>
              @endforeach
            </tbody>
          </table>
        </div>
        <div class="db-panel-body" style="border-top:1px solid #e4e7ec;">
          <ul class="totals-list">
            <li><span>Subtotal</span><b class="num">{{ \App\Support\ProductCard::money($order->subtotal) }}</b></li>
            @if ((float) $order->discount > 0)<li><span>Coupon {{ $order->coupon_code }}</span><b class="num" style="color:var(--green);">− {{ \App\Support\ProductCard::money($order->discount) }}</b></li>@endif
            <li><span>Delivery</span><b class="num">{{ (float) $order->delivery_fee === 0.0 ? 'FREE' : \App\Support\ProductCard::money($order->delivery_fee) }}</b></li>
            <li><span>Platform commission</span><b class="num" style="color:var(--green);">{{ \App\Support\ProductCard::money($order->commission_amount) }}</b></li>
            <li class="grand"><span>Total</span><span class="num">{{ \App\Support\ProductCard::money($order->total) }}</span></li>
          </ul>
        </div>
      </section>
    </div>

    <div class="side-stack">
      <section class="db-panel">
        <div class="db-panel-head"><h2>Update Status</h2></div>
        <div class="db-panel-body">
          <form method="post" action="{{ route('admin.orders.status', $order) }}" style="display:grid;gap:10px;">
            @csrf
            <div>
              <label style="display:block;font-size:12px;font-weight:700;color:#5f6874;margin-bottom:5px;">New status</label>
              <select class="select" name="status" required style="width:100%;">
                @foreach ($statuses as $st)
                  <option value="{{ $st['key'] }}" style="color: {{ $st['color'] }};" @selected($order->status === $st['key'])>● {{ $st['name'] }}</option>
                @endforeach
              </select>
            </div>
            <div>
              <label style="display:block;font-size:12px;font-weight:700;color:#5f6874;margin-bottom:5px;">Note for the timeline (optional)</label>
              <input class="input" type="text" name="note" maxlength="300" placeholder="e.g. Rider picked up at 4 pm" style="width:100%;">
            </div>
            <button class="btn btn-orange" type="submit" style="width:100%;">Update Status</button>
            <p style="margin:0;font-size:11.5px;color:#7b8490;line-height:1.5;">Cancelled group → stock returned &amp; paid orders refunded. Completed + counts as sale → COD collected and hub wallet credited.</p>
          </form>
        </div>
      </section>

      <section class="db-panel">
        <div class="db-panel-head"><h2>Customer</h2></div>
        <div class="db-panel-body">
          <ul class="info-list">
            @if ($order->user)
              <li><span class="k">Account</span><span class="v"><a href="{{ route('admin.customers.show', $order->user) }}">{{ $order->user->name }}</a></span></li>
            @else
              <li><span class="k">Account</span><span class="v">Guest</span></li>
            @endif
            <li><span class="k">Phone</span><span class="v">{{ $order->customer_phone }}</span></li>
            <li><span class="k">Email</span><span class="v">{{ $order->customer_email ?: '—' }}</span></li>
            <li><span class="k">Ship to</span><span class="v" style="max-width:210px;">{{ $order->ship_address }}@if($order->ship_area), {{ $order->ship_area }}@endif, {{ $order->ship_city }}</span></li>
            @if ($order->note)<li><span class="k">Note</span><span class="v" style="max-width:210px;">{{ $order->note }}</span></li>@endif
          </ul>
        </div>
      </section>

      <section class="db-panel">
        <div class="db-panel-head">
          <h2>Payment</h2>
          <span class="pill {{ $order->payment_status === 'paid' ? 'success' : ($order->payment_status === 'refunded' ? 'danger' : 'pending') }}">{{ ucfirst($order->payment_status) }}</span>
        </div>
        <div class="db-panel-body">
          <ul class="info-list" style="margin-bottom:12px;">
            <li><span class="k">Chosen method</span><span class="v">{{ \App\Models\PaymentGateway::label($order->payment_method) }}</span></li>
            <li><span class="k">Order total</span><span class="v">{{ \App\Support\ProductCard::money($order->total) }}</span></li>
          </ul>

          @forelse ($order->payments->sortByDesc('id') as $payment)
            @php $pLocked = in_array($payment->status, [\App\Models\Payment::STATUS_PAID, \App\Models\Payment::STATUS_REFUNDED, \App\Models\Payment::STATUS_CANCELLED], true); @endphp
            <div style="border:1px solid #e4e7ec;border-radius:10px;padding:11px 12px;margin-bottom:9px;background:#fafbfc;">
              <div style="display:flex;justify-content:space-between;gap:8px;align-items:center;flex-wrap:wrap;">
                <span style="font-weight:800;font-size:13.5px;">#{{ $payment->id }} · {{ $payment->gatewayLabel() }} · {{ \App\Support\ProductCard::money($payment->amount) }}</span>
                <span class="pill {{ $payment->statusClass() }}">{{ $payment->statusLabel() }}</span>
              </div>
              @if ($payment->transaction_id || $payment->sender_number || $payment->reference)
                <div style="font-size:12px;color:#69707c;margin-top:5px;line-height:1.55;">
                  @if ($payment->transaction_id)<span>Trx: <b style="color:#232a33;">{{ $payment->transaction_id }}</b></span>@endif
                  @if ($payment->sender_number)<span> · Sender: <b style="color:#232a33;">{{ $payment->sender_number }}</b></span>@endif
                  @if ($payment->reference)<span> · Ref: <b style="color:#232a33;">{{ $payment->reference }}</b></span>@endif
                </div>
              @endif
              @if ($payment->note)<div style="font-size:12px;color:#69707c;margin-top:4px;line-height:1.5;">{{ $payment->note }}</div>@endif
              <div style="display:flex;gap:8px;flex-wrap:wrap;margin-top:8px;align-items:center;">
                <a class="btn btn-ghost btn-sm" href="{{ route('admin.transactions.show', $payment) }}">View payment</a>
                @if (! $pLocked)
                  <form method="post" action="{{ route('admin.transactions.approve', $payment) }}" style="margin:0;">
                    @csrf
                    <button class="btn btn-orange btn-sm" type="submit">Approve — Mark as Paid</button>
                  </form>
                @endif
              </div>
            </div>
          @empty
            <p style="margin:0 0 10px;font-size:13px;color:#69707c;">No payment attempt recorded yet.</p>
          @endforelse

          @if (in_array($order->stateGroup(), ['completed', 'cancelled'], true) && $order->payment_status !== 'paid')
            <p style="margin:10px 0 0;font-size:12px;color:#8a919d;">This order is already {{ $order->status }} — record a payment only if money was actually collected.</p>
          @endif

          <details style="margin-top:10px;" {{ $order->payment_status !== 'paid' ? 'open' : '' }}>
            <summary style="cursor:pointer;font-weight:700;font-size:13px;color:#1558b8;list-style:none;">＋ Record Payment / Mark as Paid</summary>
            <form method="post" action="{{ route('admin.orders.payments.store', $order) }}" style="display:grid;gap:8px;margin-top:10px;border-top:1px dashed #e2e6ea;padding-top:10px;">
              @csrf
              <div style="display:grid;grid-template-columns:1fr 1fr;gap:8px;">
                <label style="font-size:12px;font-weight:700;color:#4b5563;">Method
                  <select class="select" name="method" style="margin-top:3px;">
                    <option value="cash">Cash</option>
                    <option value="bkash">bKash</option>
                    <option value="bank">Bank transfer</option>
                    <option value="other">Other</option>
                  </select>
                </label>
                <label style="font-size:12px;font-weight:700;color:#4b5563;">Amount ({{ \App\Support\Money::symbol() }})
                  <input class="input" type="number" name="amount" value="{{ (float) $order->total }}" min="1" step="0.01" required style="margin-top:3px;">
                </label>
              </div>
              <label style="font-size:12px;font-weight:700;color:#4b5563;">Reference (receipt no, TrxID…)
                <input class="input" type="text" name="reference" maxlength="100" placeholder="optional" style="margin-top:3px;">
              </label>
              <label style="font-size:12px;font-weight:700;color:#4b5563;">Note
                <input class="input" type="text" name="note" maxlength="250" placeholder="e.g. Cash received at Banani hub" style="margin-top:3px;">
              </label>
              <button class="btn btn-orange btn-block" type="submit">Mark as Paid</button>
              <p style="margin:0;font-size:11.5px;color:#8a919d;line-height:1.5;">Creates a paid offline payment, sets this order to paid, cancels other open attempts and logs “Payment confirmed” on the timeline.</p>
            </form>
          </details>
        </div>
      </section>

      <section class="db-panel">
        <div class="db-panel-head"><h2>Shipment</h2></div>
        <div class="db-panel-body">
          @if ($order->shipment)
            <ul class="info-list">
              <li><span class="k">Courier</span><span class="v">{{ $order->shipment->courier_name }}</span></li>
              <li><span class="k">Tracking</span><span class="v" style="font-weight:700;color:#d5541a;">{{ $order->shipment->tracking_code }}</span></li>
              <li><span class="k">Shipped</span><span class="v">{{ \App\Support\Clock::display($order->shipment->shipped_at, 'd M, h:i A') }}</span></li>
              <li><span class="k">Delivered</span><span class="v">{{ ($order->shipment->delivered_at ? \App\Support\Clock::display($order->shipment->delivered_at, 'd M, h:i A') : '—') }}</span></li>
            </ul>
          @else
            <p style="margin:0;font-size:13.5px;color:#69707c;">Not shipped yet.</p>
          @endif
        </div>
      </section>
    </div>
  </div>
@endsection
