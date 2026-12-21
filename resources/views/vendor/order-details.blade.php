@extends('layouts.dashboard', ['dashSection' => 'vendor'])
@section('title', 'Order '.$order->order_no.' — Universe Tech Vendor')

@section('content')
  <a class="back-link" href="{{ route('vendor.orders') }}">
    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M15 5l-7 7 7 7"/></svg>
    Back to Orders
  </a>

  <div class="db-page-head">
    <div>
      <h1>Order {{ $order->order_no }}</h1>
      <p>Placed {{ \App\Support\Clock::display($order->placed_at, 'd F Y, h:i A') }} · {{ $order->items->count() }} items · {{ \App\Models\PaymentGateway::label($order->payment_method) }} · @include('partials.account.order-status-pill', ['status' => $order->status])</p>
    </div>
    @if ($canAdvance)
      <div class="fulfil-box" style="min-width:320px;">
        @if ($nextStatus === 'shipped')
          <form method="post" action="{{ route('vendor.orders.advance', $order) }}" style="display:grid;gap:10px;">
            @csrf
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;">
              <div class="fg" style="margin:0;">
                <label for="courier" style="font-size:12.5px;font-weight:600;">Courier / Rider</label>
                <input class="input" id="courier" name="courier" placeholder="Universe Tech Rider" maxlength="80">
              </div>
              <div class="fg" style="margin:0;">
                <label for="tracking" style="font-size:12.5px;font-weight:600;">Tracking code (optional)</label>
                <input class="input" id="tracking" name="tracking" placeholder="auto-generated" maxlength="60">
              </div>
            </div>
            <button class="btn btn-orange" type="submit">Ship Order →</button>
          </form>
        @elseif ($nextStatus === 'confirmed')
          <form method="post" action="{{ route('vendor.orders.advance', $order) }}">
            @csrf
            <button class="btn btn-orange" type="submit">Confirm Order — Reserve Stock</button>
          </form>
        @elseif ($nextStatus === 'processing')
          <form method="post" action="{{ route('vendor.orders.advance', $order) }}">
            @csrf
            <button class="btn btn-orange" type="submit">Mark Packed &amp; Checked</button>
          </form>
        @elseif ($nextStatus === 'delivered')
          <form method="post" action="{{ route('vendor.orders.advance', $order) }}" onsubmit="return confirm('Mark {{ $order->order_no }} delivered? COD amount is confirmed and your wallet is credited.');">
            @csrf
            <button class="btn btn-orange" type="submit">Mark Delivered {{ $order->payment_method === 'cod' && $order->payment_status !== 'paid' ? '— Collect '.\App\Support\ProductCard::money($order->total) : '' }}</button>
          </form>
        @endif
      </div>
    @else
      @if ($order->status === 'delivered')
        <span class="pill success">Fulfillment complete</span>
      @else
        @include('partials.account.order-status-pill', ['status' => $order->status])
      @endif
    @endif
  </div>

  <div class="detail-grid" style="display:grid;grid-template-columns:1fr 320px;gap:16px;align-items:start;">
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
                  <span class="tl-date">{{ \App\Support\Clock::display($log->created_at, 'd M Y, h:i A') }}</span>
                  @if ($log->note)<span class="tl-note">{{ $log->note }}</span>@endif
                </span>
              </li>
            @endforeach
          </ol>
        </div>
      </section>

      <section class="db-panel">
        <div class="db-panel-head">
          <h2>Items to Fulfill</h2>
          <span class="pill muted">{{ $order->items->count() }} items</span>
        </div>
        <div class="db-table-wrap">
          <table class="db-table">
            <thead><tr><th>Product</th><th>Warranty</th><th>Unit</th><th>Qty</th><th>Total</th></tr></thead>
            <tbody>
              @foreach ($order->items as $item)
                <tr>
                  <td>
                    <div class="item-cell">
                      @if ($item->product?->imageUrl('thumb'))
                        <img src="{{ $item->product->imageUrl('thumb') }}" alt="{{ $item->product->coverImage?->alt ?: $item->name }}" loading="lazy">
                      @else
                      <img data-ph="{{ $item->name }}" data-tone="{{ ($item->id % 6) + 1 }}" data-mode="{{ $item->product ? \App\Support\ProductCard::mode($item->product) : 'generic' }}" data-w="116" data-h="88" alt="">
                      @endif
                      <span>
                        <span class="item-brand">{{ $item->product?->brand?->name ?? 'Universe Tech' }}</span><br>
                        @if ($item->product)<a class="item-name" href="{{ route('public.product.show', $item->product->slug) }}">{{ $item->name }}</a>@else<span class="item-name">{{ $item->name }}</span>@endif
                        @if ($item->attributes)
                          <br><span style="font-size:12.5px;color:var(--muted);">
                            @foreach ($item->attributes as $k => $v)
                              <b>{{ $k }}:</b> {{ $v }}@if (! $loop->last) · @endif
                            @endforeach
                          </span>
                        @endif
                      </span>
                    </div>
                  </td>
                  <td>{{ $item->warranty_months }} mo</td>
                  <td class="num">{{ \App\Support\ProductCard::money($item->unit_price) }}</td>
                  <td>{{ $item->quantity }}</td>
                  <td class="num"><b>{{ \App\Support\ProductCard::money($item->line_total) }}</b></td>
                </tr>
              @endforeach
            </tbody>
          </table>
        </div>
        <div class="db-panel-body" style="border-top:1px solid #e4e7ec;">
          <ul class="totals-list">
            <li><span>Subtotal</span><b class="num">{{ \App\Support\ProductCard::money($order->subtotal) }}</b></li>
            @if ((float) $order->discount > 0)<li><span>Coupon</span><b class="num" style="color:var(--green);">− {{ \App\Support\ProductCard::money($order->discount) }}</b></li>@endif
            <li><span>Delivery</span><b class="num">{{ (float) $order->delivery_fee === 0.0 ? 'FREE' : \App\Support\ProductCard::money($order->delivery_fee) }}</b></li>
            <li><span>Platform commission</span><b class="num" style="color:var(--red);">− {{ \App\Support\ProductCard::money($order->commission_amount) }}</b></li>
            <li class="grand"><span>{{ $order->payment_status === 'paid' ? 'Collected' : ($order->payment_status === 'refunded' ? 'Refunded' : 'To collect') }}</span><span class="num">{{ \App\Support\ProductCard::money($order->total) }}</span></li>
          </ul>
        </div>
      </section>
    </div>

    <div class="side-stack">
      <section class="db-panel">
        <div class="db-panel-head"><h2>Customer</h2></div>
        <div class="db-panel-body">
          <ul class="info-list">
            <li><span class="k">Name</span><span class="v">{{ $order->customer_name }}</span></li>
            <li><span class="k">Phone</span><span class="v">{{ $order->customer_phone }}</span></li>
            <li><span class="k">Email</span><span class="v">{{ $order->customer_email ?: '—' }}</span></li>
            <li><span class="k">Ship to</span><span class="v" style="max-width:200px;">{{ $order->ship_address }}@if($order->ship_area), {{ $order->ship_area }}@endif, {{ $order->ship_city }}</span></li>
            @if ($order->note)<li><span class="k">Note</span><span class="v" style="max-width:200px;">{{ $order->note }}</span></li>@endif
          </ul>
        </div>
      </section>

      <section class="db-panel">
        <div class="db-panel-head"><h2>Shipment</h2></div>
        <div class="db-panel-body">
          @if ($order->shipment)
            <ul class="info-list">
              <li><span class="k">Courier</span><span class="v">{{ $order->shipment->courier_name }}</span></li>
              <li><span class="k">Tracking</span><span class="v" style="font-weight:700;color:#1b3a57;">{{ $order->shipment->tracking_code }}</span></li>
              <li><span class="k">Shipped</span><span class="v">{{ \App\Support\Clock::display($order->shipment->shipped_at, 'd M, h:i A') }}</span></li>
              <li><span class="k">Delivered</span><span class="v">{{ ($order->shipment->delivered_at ? \App\Support\Clock::display($order->shipment->delivered_at, 'd M, h:i A') : '—') }}</span></li>
            </ul>
          @else
            <p style="margin:0;font-size:13.5px;color:#69707c;">Courier details appear when the order is shipped.</p>
          @endif
        </div>
      </section>

      <section class="db-panel">
        <div class="db-panel-head"><h2>Payment</h2></div>
        <div class="db-panel-body">
          <ul class="info-list">
            <li><span class="k">Method</span><span class="v">{{ \App\Models\PaymentGateway::label($order->payment_method) }}</span></li>
            @foreach ($order->payments->sortByDesc('id') as $payment)
              <li><span class="k">{{ $payment->gatewayLabel() }}</span><span class="v" style="max-width:220px;">{{ \App\Support\ProductCard::money($payment->amount) }} · <span class="pill {{ $payment->statusClass() }}">{{ $payment->statusLabel() }}</span>@if ($payment->transaction_id)<br><span style="font-size:12px;font-weight:500;color:#69707c;">Trx: {{ $payment->transaction_id }}</span>@endif</span></li>
            @endforeach
          </ul>
        </div>
      </section>
    </div>
  </div>
@endsection
