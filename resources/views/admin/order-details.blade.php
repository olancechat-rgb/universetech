@extends('layouts.admin')
@section('title', 'Order '.$order->order_no.' — Universe Tech Admin')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/courier.css') }}">
@endpush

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

          {{-- Phase 22B — courier consignments + book a parcel --}}
          @if ($canViewCourier ?? false)
            @if ($consignments->count())
              <div class="cr-book">
                <h3>Courier Consignments</h3>
                @foreach ($consignments as $c)
                  <div class="cr-cons">
                    <div class="cr-cons-top">
                      <b>{{ $c->courier_name }} · <span class="cr-code">{{ $c->trackingLabel() }}</span></b>
                      <span class="pill {{ $c->statusTone() }}">{{ $c->statusLabel() }}</span>
                    </div>
                    <span class="cr-sub">
                      Booked {{ \App\Support\Clock::display($c->booked_at ?? $c->created_at, 'd M Y, H:i') }}@if ($c->courier_status) · courier says “{{ $c->courier_status }}”@endif @if ($c->last_synced_at) · synced {{ \App\Support\Clock::display($c->last_synced_at, 'd M H:i') }}@endif
                    </span>
                    <div class="cr-actions">
                      <a class="btn btn-ghost btn-sm" href="{{ route('admin.couriers.consignments.show', $c) }}">Open consignment</a>
                      @if ($canBookCourier && $c->isOpen() && $c->courier?->isApi())
                        <form method="post" action="{{ route('admin.couriers.consignments.sync', $c) }}">
                          @csrf
                          <button class="btn btn-ghost btn-sm" type="submit">⟳ Sync now</button>
                        </form>
                      @endif
                    </div>
                  </div>
                @endforeach
              </div>
            @endif

            @if ($canBookCourier && $canBookNow)
              <div class="cr-book">
                <h3>Book Courier</h3>
                @if ($couriers->isEmpty())
                  <p class="cr-hint" style="margin:0;">No active courier — <a href="{{ route('admin.couriers.index') }}">activate a courier</a> first.</p>
                @else
                  <form method="post" action="{{ route('admin.orders.courier.book', $order) }}" autocomplete="off">
                    @csrf
                    <div class="cr-book-row">
                      <label class="full">Courier *
                        <select class="select" name="courier_id" required>
                          <option value="">— Choose courier —</option>
                          @foreach ($couriers as $cr)
                            <option value="{{ $cr->id }}" @selected((string) old('courier_id') === (string) $cr->id)>{{ $cr->name }} — {{ $cr->isApi() ? 'API · '.$cr->modeLabel() : 'manual' }}</option>
                          @endforeach
                        </select>
                      </label>
                      <label>Cash on delivery (৳)
                        <input class="input" type="number" name="cod_amount" min="0" step="0.01" value="{{ old('cod_amount', $order->payment_status === 'paid' ? 0 : $order->total) }}">
                      </label>
                      <label>Weight (kg)
                        <input class="input" type="number" name="weight" min="0.1" max="100" step="0.01" value="{{ old('weight', 0.5) }}">
                      </label>
                      <label class="full">Instruction / note (optional)
                        <input class="input" type="text" name="note" maxlength="180" value="{{ old('note') }}" placeholder="e.g. Call before delivery">
                      </label>
                      <label class="full">Tracking / receipt number (manual couriers only)
                        <input class="input" type="text" name="tracking_code" maxlength="80" value="{{ old('tracking_code') }}" placeholder="Leave blank for API couriers — they return the tracking number">
                      </label>
                    </div>
                    <details style="margin-top:8px;">
                      <summary style="cursor:pointer;font-size:12px;font-weight:700;color:#1c4f9c;">Delivery-area overrides for Pathao / RedX (optional)</summary>
                      <div class="cr-book-row">
                        <label>Area ID<input class="input" type="text" name="area_id" maxlength="20" value="{{ old('area_id') }}" placeholder="RedX area id"></label>
                        <label>Area name<input class="input" type="text" name="area_name" maxlength="80" value="{{ old('area_name') }}" placeholder="e.g. Dhanmondi"></label>
                        <label>City ID<input class="input" type="text" name="city_id" maxlength="20" value="{{ old('city_id') }}" placeholder="Pathao city id"></label>
                        <label>Zone ID<input class="input" type="text" name="zone_id" maxlength="20" value="{{ old('zone_id') }}" placeholder="Pathao zone id"></label>
                      </div>
                      <p class="cr-hint" style="margin-top:4px;">Leave blank to use the defaults saved in the courier's configuration.</p>
                    </details>
                    <div style="margin-top:10px;display:flex;gap:10px;align-items:center;flex-wrap:wrap;">
                      <input type="hidden" name="mark_shipped" value="0">
                      <label class="cr-check"><input type="checkbox" name="mark_shipped" value="1" @checked(old('mark_shipped', '1') === '1')> Move the order to Shipped when booked</label>
                    </div>
                    <div style="margin-top:10px;">
                      <button class="btn btn-orange btn-sm" type="submit">Book parcel</button>
                    </div>
                    <p class="cr-hint" style="margin-top:6px;">API couriers (Pathao, Steadfast, RedX) are called immediately and their tracking number is stored here and on the order's Shipment record. A failed API call is shown above and logged under Courier Management → API Logs.</p>
                  </form>
                @endif
              </div>
            @elseif ($canBookCourier && ! $canBookNow && $order->channel !== \App\Models\Order::CHANNEL_POS && ! $consignments->contains(fn ($c) => $c->isOpen()))
              <p class="cr-hint" style="margin-top:12px;">This order is closed ({{ $order->status }}) — a courier parcel cannot be booked for it.</p>
            @endif
          @endif
        </div>
      </section>
    </div>
  </div>
@endsection
