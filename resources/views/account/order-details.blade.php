@extends('layouts.dashboard', ['dashSection' => 'account'])
@section('title', 'Order '.$order->order_no.' — Universe Tech')

@section('content')
  <a class="back-link" href="{{ route('account.orders') }}">
    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M15 5l-7 7 7 7"/></svg>
    Back to My Orders
  </a>

  <div class="db-page-head">
    <div>
      <h1>Order {{ $order->order_no }}</h1>
      <p>Placed {{ \App\Support\Clock::display($order->placed_at, 'd F Y, h:i A') }} · Fulfilling hub: <b>{{ $order->vendor?->shop_name ?? 'to be assigned' }}</b> · Paid with {{ \App\Models\PaymentGateway::label($order->payment_method) }}</p>
    </div>
    <div style="display:flex;gap:8px;flex-wrap:wrap;">
      @if ($order->payment_status !== 'paid' && $order->payment_status !== 'refunded' && $order->stateGroup() !== 'cancelled' && $order->payment_method !== 'cod')
        <a class="btn btn-orange btn-sm" href="{{ route('public.pay.show', $order->order_no) }}">Pay Now — {{ \App\Support\ProductCard::money($order->total) }}</a>
      @endif
      @if ($order->canBeCancelled())
        <form method="post" action="{{ route('account.orders.cancel', $order) }}" onsubmit="return confirm('Cancel order {{ $order->order_no }}? Stock returns to the hub — this cannot be undone.');">
          @csrf
          <button class="btn btn-ghost btn-sm" type="submit" style="color:var(--red);">Cancel Order</button>
        </form>
      @endif
      <a class="btn btn-orange btn-sm" href="{{ route('public.category.show', $order->items->first()?->product?->category?->slug ?? 'laptop') }}">Buy These Again</a>
    </div>
  </div>

  <!-- ==== order meta ==== -->
  <div class="order-meta">
    <div class="meta-cell"><div class="meta-label">Order Number</div><div class="meta-value">{{ $order->order_no }}</div></div>
    <div class="meta-cell"><div class="meta-label">Placed On</div><div class="meta-value">{{ \App\Support\Clock::display($order->placed_at, 'd M Y') }}</div></div>
    <div class="meta-cell"><div class="meta-label">Order Total</div><div class="meta-value">{{ \App\Support\ProductCard::money($order->total) }}</div></div>
    <div class="meta-cell"><div class="meta-label">Payment</div><div class="meta-value">{{ \App\Models\PaymentGateway::label($order->payment_method) }} · <span class="pill {{ $order->payment_status === 'paid' ? 'success' : ($order->payment_status === 'refunded' ? 'danger' : 'pending') }}">{{ ucfirst($order->payment_status) }}</span></div></div>
  </div>

  <!-- ==== status timeline ==== -->
  <section class="db-panel" style="margin-bottom:18px;">
    <div class="db-panel-head">
      <h2>Order Status</h2>
      @include('partials.account.order-status-pill', ['status' => $order->status])
    </div>
    <div class="db-panel-body">
      <ol class="tl">
        @forelse ($logs as $log)
          @php $logBadge = app(\App\Services\OrderStatusService::class)->badge($log->status); @endphp
          <li class="tl-step done">
            <span class="tl-dot" style="background: {{ $logBadge['color'] }}; border-color: {{ $logBadge['color'] }}; color: #fff;">
              <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6 9 17l-5-5"/></svg>
            </span>
            <span class="tl-text">
              <span class="tl-title">{{ $logBadge['name'] }}</span>
              <span class="tl-date">{{ \App\Support\Clock::display($log->created_at, 'd M Y, h:i A') }}</span>
              @if ($log->note)<span class="tl-note">{{ $log->note }}</span>@endif
            </span>
          </li>
        @empty
          <li class="tl-step"><span class="tl-dot"></span><span class="tl-text"><span class="tl-title">No status yet</span></span></li>
        @endforelse
        @if ($order->stateGroup() !== 'completed' && $order->stateGroup() !== 'cancelled')
          @foreach ($statuses as $st)
            @if ($st['state_group'] === 'in_progress' || ($st['state_group'] === 'completed' && $st['counts_as_sale']))
              @if (! $logs->contains('status', $st['key']))
                <li class="tl-step">
                  <span class="tl-dot"></span>
                  <span class="tl-text"><span class="tl-title">{{ $st['name'] }}</span><span class="tl-date">Expected soon</span></span>
                </li>
              @endif
            @endif
          @endforeach
        @endif
      </ol>
    </div>
  </section>

  <!-- ==== items + info cards ==== -->
  <div class="detail-grid">
    <section class="db-panel">
      <div class="db-panel-head">
        <h2>Items in This Order</h2>
        <span class="pill muted">{{ $order->items->count() }} items</span>
      </div>
      <div class="db-table-wrap">
        <table class="db-table" id="itemsTable">
          <thead>
            <tr><th>Product</th><th>Unit Price</th><th>Qty</th><th>Subtotal</th></tr>
          </thead>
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
                      @if ($item->product)
                        <a class="item-name" href="{{ route('public.product.show', $item->product->slug) }}">{{ $item->name }}</a>
                      @else
                        <span class="item-name">{{ $item->name }}</span>
                      @endif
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
                <td class="num">{{ \App\Support\ProductCard::money($item->unit_price) }}</td>
                <td>{{ $item->quantity }}</td>
                <td class="num">{{ \App\Support\ProductCard::money($item->line_total) }}</td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>
      <div class="db-panel-body" style="border-top:1px solid #e4e7ec;">
        <ul class="totals-list">
          <li><span>Subtotal ({{ $order->items->count() }} items)</span><b class="num">{{ \App\Support\ProductCard::money($order->subtotal) }}</b></li>
          @if ((float) $order->discount > 0)
            <li><span>Coupon {{ $order->coupon_code }}</span><b class="num" style="color:var(--green);">− {{ \App\Support\ProductCard::money($order->discount) }}</b></li>
          @endif
          <li><span>Delivery — {{ str_contains(mb_strtolower($order->ship_city), 'dhaka') ? 'inside Dhaka' : $order->ship_city }}</span><b class="num">{{ (float) $order->delivery_fee === 0.0 ? 'FREE' : \App\Support\ProductCard::money($order->delivery_fee) }}</b></li>
          <li class="grand"><span>Total {{ $order->payment_status === 'paid' ? 'Paid' : ($order->payment_status === 'refunded' ? 'Refunded' : 'Payable') }}</span><span class="num">{{ \App\Support\ProductCard::money($order->total) }}</span></li>
        </ul>
      </div>
    </section>

    <div class="side-stack">
      <section class="db-panel">
        <div class="db-panel-head"><h2>Delivery Info</h2></div>
        <div class="db-panel-body">
          <ul class="info-list">
            <li><span class="k">Recipient</span><span class="v">{{ $order->customer_name }}</span></li>
            <li><span class="k">Phone</span><span class="v">{{ $order->customer_phone }}</span></li>
            <li><span class="k">Address</span><span class="v" style="max-width:200px;">{{ $order->ship_address }}@if($order->ship_area), {{ $order->ship_area }}@endif, {{ $order->ship_city }}</span></li>
            <li><span class="k">Hub</span><span class="v">{{ $order->vendor?->shop_name ?? '—' }}</span></li>
            @if ($order->shipment)
              <li><span class="k">Courier</span><span class="v">{{ $order->shipment->courier_name ?? '—' }}</span></li>
              <li><span class="k">Tracking ID</span><span class="v">{{ $order->shipment->tracking_code ?? '—' }}</span></li>
            @endif
            @if ($order->note)
              <li><span class="k">Your note</span><span class="v" style="max-width:200px;">{{ $order->note }}</span></li>
            @endif
          </ul>
        </div>
      </section>

      <section class="db-panel">
        <div class="db-panel-head"><h2>Payment</h2></div>
        <div class="db-panel-body">
          <ul class="info-list">
            <li><span class="k">Method</span><span class="v">{{ \App\Models\PaymentGateway::label($order->payment_method) }}</span></li>
            @foreach ($order->payments->sortByDesc('id') as $payment)
              <li>
                <span class="k">{{ $payment->gatewayLabel() }}</span>
                <span class="v" style="max-width:220px;">
                  {{ \App\Support\ProductCard::money($payment->amount) }} · <span class="pill {{ $payment->statusClass() }}">{{ $payment->statusLabel() }}</span>
                  @if ($payment->transaction_id)<br><span style="font-size:12px;font-weight:500;color:#69707c;">Trx: {{ $payment->transaction_id }}</span>@endif
                  @if ($payment->sender_number)<br><span style="font-size:12px;font-weight:500;color:#69707c;">Sender: {{ $payment->sender_number }}</span>@endif
                  @if ($payment->note)<br><span style="font-size:12px;font-weight:500;color:#69707c;">{{ $payment->note }}</span>@endif
                </span>
              </li>
            @endforeach
            <li><span class="k">Reward points</span><span class="v">+{{ (int) floor($order->total / 100) }} pts</span></li>
          </ul>
          @if ($order->payment_status !== 'paid' && $order->payment_status !== 'refunded' && $order->stateGroup() !== 'cancelled' && $order->payment_method !== 'cod')
            <a class="btn btn-orange btn-block" style="margin-top:12px;" href="{{ route('public.pay.show', $order->order_no) }}">Pay Now — {{ \App\Support\ProductCard::money($order->total) }}</a>
          @endif
        </div>
      </section>
    </div>
  </div>
@endsection
