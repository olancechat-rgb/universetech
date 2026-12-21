@extends('layouts.public')

@section('title', 'Pay for Order '.$order->order_no.' | Universe Tech')
@section('description', 'Complete the payment for your Universe Tech order.')

@push('styles')
<style>
    /* ---- payment page ---- */
    .pay-wrap { max-width: 1020px; margin: 0 auto; }
    .pay-head {
      background: #fff; border: 1px solid var(--line); border-radius: var(--radius-lg); box-shadow: var(--shadow-sm);
      padding: 18px 20px; margin: 12px 0 16px; display: flex; gap: 14px; align-items: center; flex-wrap: wrap;
    }
    .pay-head h1 { margin: 0; font-size: 21px; font-weight: 800; }
    .pay-head p { margin: 3px 0 0; font-size: 13px; color: var(--muted); }
    .pay-head .pay-total { margin-left: auto; text-align: right; }
    .pay-head .pay-total b { display: block; font-size: 23px; font-weight: 800; color: var(--price); line-height: 1.1; }
    .pay-head .pay-total span { font-size: 12px; color: var(--muted); }
    .pay-banner { display: flex; gap: 10px; align-items: flex-start; border-radius: 10px; padding: 12px 14px; font-size: 13.5px; margin-bottom: 14px; border: 1px solid transparent; line-height: 1.5; }
    .pay-banner.ok { background: #f0faf3; border-color: #b7e4c7; color: #166534; }
    .pay-banner.info { background: #eef4fd; border-color: #c5d9f5; color: #1c4e9c; }
    .pay-banner.warn { background: #fdf3f3; border-color: #f5c2c7; color: #a12530; }
    .pay-banner.amber { background: var(--yellow-soft); border-color: #f3e3b3; color: #7a5b12; }
    .pay-layout { display: grid; grid-template-columns: 1fr 336px; gap: 18px; align-items: start; }
    .pay-sec { background: #fff; border: 1px solid var(--line); border-radius: var(--radius-lg); box-shadow: var(--shadow-sm); margin-bottom: 16px; overflow: hidden; }
    .pay-sec-head { padding: 13px 16px; border-bottom: 1px solid var(--line); display: flex; align-items: center; justify-content: space-between; gap: 10px; }
    .pay-sec-head h2 { margin: 0; font-size: 15.5px; font-weight: 800; }
    .pay-sec-body { padding: 14px 16px; }
    .pay-tag { font-size: 10.5px; font-weight: 800; letter-spacing: .5px; padding: 1px 8px; border-radius: 5px; color: #fff; text-transform: uppercase; display: inline-block; }
    .tag-bkash { background: #d12053; }
    .tag-nagad { background: #f6921e; color: #4b1e05; }
    .tag-card { background: #1a1f71; }
    .tag-bank { background: #0b6e4f; }
    .tag-cod { background: var(--orange-600); }
    .tag-ssl { background: #1a4f8b; }
    .tag-stripe { background: #635bff; }
    .tag-paypal { background: #003087; }
    .pay-gw { border: 1px solid var(--line-strong); border-radius: 10px; margin-bottom: 11px; background: #fff; }
    .pay-gw:last-child { margin-bottom: 0; }
    .pay-gw summary { list-style: none; cursor: pointer; padding: 12px 14px; display: flex; align-items: center; gap: 9px; flex-wrap: wrap; }
    .pay-gw summary::-webkit-details-marker { display: none; }
    .pay-gw summary .gw-name { font-weight: 800; font-size: 14.5px; }
    .pay-gw summary .gw-sub { font-size: 12.5px; color: var(--muted); flex-basis: 100%; margin-top: 2px; }
    .pay-gw summary .gw-chev { margin-left: auto; color: var(--muted); transition: transform .15s; }
    .pay-gw[open] summary .gw-chev { transform: rotate(180deg); }
    .pay-gw[open] summary { border-bottom: 1px dashed var(--line); }
    .pay-gw-body { padding: 14px; }
    .pay-ins { background: var(--bg); border: 1px dashed var(--line-strong); border-radius: 9px; padding: 11px 13px; font-size: 13px; line-height: 1.65; white-space: pre-line; color: var(--text); margin-bottom: 13px; }
    .pay-form { display: grid; gap: 11px; }
    .pay-form label { font-size: 12.5px; font-weight: 700; color: #4b5563; display: block; margin-bottom: 4px; }
    .pay-form .input { width: 100%; }
    .pay-form .hint { font-size: 11.5px; color: var(--muted); margin-top: 3px; }
    .pay-or { display: flex; align-items: center; gap: 10px; font-size: 11.5px; font-weight: 800; letter-spacing: .6px; text-transform: uppercase; color: var(--muted); margin: 2px 0 10px; }
    .pay-or::before, .pay-or::after { content: ""; height: 1px; background: var(--line); flex: 1; }
    .pay-online { display: grid; gap: 9px; }
    .pay-online form { margin: 0; }
    .pay-online button { width: 100%; display: flex; align-items: center; justify-content: center; gap: 8px; }
    .pay-hist { list-style: none; margin: 0; padding: 0; display: grid; gap: 9px; }
    .pay-hist li { display: flex; gap: 8px; justify-content: space-between; align-items: flex-start; border-bottom: 1px dashed var(--line); padding-bottom: 8px; font-size: 13px; }
    .pay-hist li:last-child { border-bottom: 0; padding-bottom: 0; }
    .pay-hist .ph-note { display: block; font-size: 11.5px; color: var(--muted); margin-top: 2px; line-height: 1.45; }
    .pay-pill { display: inline-block; padding: 2px 9px; border-radius: 999px; font-size: 11.5px; font-weight: 700; white-space: nowrap; }
    .pay-pill.success { background: #e6f4ea; color: #1e8e3e; }
    .pay-pill.pending { background: #fdf3d9; color: #9a6c00; }
    .pay-pill.info { background: #e7f0fd; color: #1558b8; }
    .pay-pill.danger { background: #fce8e6; color: #d93025; }
    .pay-pill.muted { background: #eef0f3; color: #69707c; }
    .pay-items { margin: 0 0 10px; padding: 0; list-style: none; }
    .pay-items li { display: flex; justify-content: space-between; gap: 10px; align-items: flex-start; padding: 8px 0; border-bottom: 1px solid var(--line); font-size: 13px; }
    .pay-line { display: flex; justify-content: space-between; font-size: 13px; margin-bottom: 6px; color: var(--text); }
    .pay-line.total { border-top: 1px solid var(--line); padding-top: 9px; margin-top: 4px; font-weight: 800; font-size: 15px; }
    .pay-line.total .amt { color: var(--price); }
    .pay-side { position: sticky; top: 132px; }
    @media (max-width: 900px) {
      .pay-layout { grid-template-columns: 1fr; }
      .pay-side { position: static; }
      .pay-head .pay-total { margin-left: 0; text-align: left; }
    }
</style>
@endpush

@section('content')
  @php
    use App\Models\PaymentGateway;
    use App\Support\ProductCard;

    $isPaid = $order->payment_status === 'paid';
    $isRefunded = $order->payment_status === 'refunded';
    $cancelledGroup = $order->stateGroup() === 'cancelled';
    $methodLabel = PaymentGateway::label($order->payment_method);
    $chosen = PaymentGateway::findCached((string) $order->payment_method);
    $chosenType = $chosen['type'] ?? null;
    $payments = $order->payments->sortByDesc('id')->values();
    $latest = $payments->first();
    $awaiting = $payments->contains('status', 'awaiting_verification');
    $payable = ! $isPaid && ! $cancelledGroup;
    $manualTag = fn (string $code) => PaymentGateway::TAGS[$code] ?? [strtoupper($code), 'tag-card'];
  @endphp

  <div class="container">
    <ol class="crumbs">
      <li><a href="{{ url('/') }}">Home</a></li>
      <li><a href="{{ route('public.order.success', $order->order_no) }}">Order {{ $order->order_no }}</a></li>
      <li class="current">Payment</li>
    </ol>
  </div>

  <main class="container pay-wrap">
    <div class="pay-head">
      <div>
        <h1>Pay for order {{ $order->order_no }}</h1>
        <p>Placed {{ \App\Support\Clock::display($order->placed_at, 'd F Y, h:i A') }} · chosen method: <b>{{ $methodLabel }}</b> · {{ $order->items->count() }} {{ \Illuminate\Support\Str::plural('item', $order->items->count()) }}</p>
      </div>
      <div class="pay-total">
        <b>{{ ProductCard::money($payable && $outstanding > 0 ? $outstanding : $order->total) }}</b>
        <span>{{ $payable ? ($outstanding > 0 ? 'Amount payable' : 'Order total') : 'Order total' }}</span>
      </div>
    </div>

    {{-- ---------- status banners ---------- --}}
    @if ($isPaid)
      <div class="pay-banner ok">
        <span>✓</span>
        <span><b>Payment received — thank you!</b> This order is marked as paid. @if (! $cancelledGroup) We are preparing it for delivery — you can follow the status from your <a href="{{ route('public.order.success', $order->order_no) }}">order page</a>. @endif</span>
      </div>
    @elseif ($isRefunded)
      <div class="pay-banner info"><span>ℹ</span><span>This payment has been refunded. Nothing is due on this order.</span></div>
    @elseif ($cancelledGroup)
      <div class="pay-banner warn"><span>⚠</span><span><b>This order was cancelled</b> — payment is no longer needed. If you already sent money, call hotline <b>{{ \App\Models\Setting::get('hotline', '16793') }}</b> with your TrxID so we can return it.</span></div>
    @elseif ($awaiting)
      <div class="pay-banner amber"><span>⏳</span><span><b>Your payment information is awaiting verification.</b> Our team checks manual payments within 30 minutes during business hours (10 AM – 8 PM). This page will show <b>Paid</b> as soon as it is approved.</span></div>
    @elseif ($latest && in_array($latest->status, ['failed', 'cancelled'], true))
      <div class="pay-banner warn"><span>⚠</span><span>The last payment attempt was {{ $latest->status }}@if ($latest->note) — {{ $latest->note }}@endif. You can try again below.</span></div>
    @endif

    @if ($payable)
      @php
        // Show the section matching the checkout choice first (gateway → online first, otherwise manual first).
        $onlineFirst = $chosenType === PaymentGateway::TYPE_GATEWAY;
        $sections = $onlineFirst ? ['online', 'manual'] : ['manual', 'online'];
      @endphp

      <div class="pay-layout">
        <div>
          @if ($chosenType === PaymentGateway::TYPE_COD)
            <div class="pay-banner amber" style="margin-bottom:14px;">
              <span>💵</span>
              <span><b>Cash on Delivery order.</b> Pay {{ ProductCard::money($order->total) }} to the rider when the parcel arrives. Prefer to pay now instead? Use one of the options below.</span>
            </div>
          @endif

          @foreach ($sections as $section)
            @if ($section === 'manual' && count($manualGateways))
              <section class="pay-sec">
                <div class="pay-sec-head">
                  <h2>Mobile &amp; Bank — send money first</h2>
                  <span style="font-size:12px;color:var(--muted);">Manual verification</span>
                </div>
                <div class="pay-sec-body">
                  @foreach ($manualGateways as $gw)
                    @php
                      [$tag, $tagClass] = PaymentGateway::TAGS[$gw['code']] ?? [strtoupper($gw['code']), 'tag-card'];
                      $isChosen = $order->payment_method === $gw['code'];
                      $open = $isChosen || (count($manualGateways) === 1);
                    @endphp
                    <details class="pay-gw" {{ $open ? 'open' : '' }}>
                      <summary>
                        <span class="gw-name">{{ $gw['name'] }}</span>
                        <span class="pay-tag {{ $tagClass }}">{{ $tag }}</span>
                        <svg class="gw-chev" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M6 9l6 6 6-6"/></svg>
                        <span class="gw-sub">{{ $gw['description'] }}</span>
                      </summary>
                      <div class="pay-gw-body">
                        @if ($gw['instructions'])
                          <div class="pay-ins">{{ $gw['instructions'] }}</div>
                        @endif
                        <form class="pay-form" method="post" action="{{ route('public.pay.manual', $order->order_no) }}" enctype="multipart/form-data">
                          @csrf
                          <input type="hidden" name="gateway_code" value="{{ $gw['code'] }}">
                          <div>
                            <label for="sender-{{ $gw['code'] }}">Sender number / account used</label>
                            <input class="input" id="sender-{{ $gw['code'] }}" type="text" name="sender_number" value="{{ old('gateway_code') === $gw['code'] ? old('sender_number') : '' }}" maxlength="30" required placeholder="e.g. 017XXXXXXXX">
                            <div class="hint">The bKash / Nagad number (or bank account) you sent the money from.</div>
                          </div>
                          <div>
                            <label for="trx-{{ $gw['code'] }}">Transaction ID (TrxID) / Reference</label>
                            <input class="input" id="trx-{{ $gw['code'] }}" type="text" name="transaction_id" value="{{ old('gateway_code') === $gw['code'] ? old('transaction_id') : '' }}" maxlength="100" required placeholder="e.g. 9F7A2C1D5E">
                            <div class="hint">You will find it in the payment confirmation SMS or app notification.</div>
                          </div>
                          <div>
                            <label for="shot-{{ $gw['code'] }}">Screenshot (optional)</label>
                            <input id="shot-{{ $gw['code'] }}" type="file" name="screenshot" accept="image/jpeg,image/png,image/webp">
                            <div class="hint">JPG, PNG or WebP, up to 4 MB. Speeds up verification.</div>
                          </div>
                          <div>
                            <button class="btn btn-orange btn-block" type="submit">Submit Payment Info — {{ ProductCard::money($outstanding > 0 ? $outstanding : $order->total) }}</button>
                          </div>
                        </form>
                      </div>
                    </details>
                  @endforeach
                </div>
              </section>
            @endif

            @if ($section === 'online' && count($onlineGateways))
              <section class="pay-sec">
                <div class="pay-sec-head">
                  <h2>Pay online now</h2>
                  <span style="font-size:12px;color:var(--muted);">Cards · MFS · Netbanking</span>
                </div>
                <div class="pay-sec-body">
                  <div class="pay-online">
                    @foreach ($onlineGateways as $gw)
                      @php [$tag, $tagClass] = PaymentGateway::TAGS[$gw['code']] ?? [strtoupper($gw['code']), 'tag-card']; @endphp
                      <form method="post" action="{{ route('public.pay.gateway', ['orderNo' => $order->order_no, 'code' => $gw['code']]) }}">
                        @csrf
                        <button class="btn btn-orange btn-block" type="submit">
                          Pay {{ ProductCard::money($outstanding > 0 ? $outstanding : $order->total) }} with {{ $gw['name'] }}
                          <span class="pay-tag {{ $tagClass }}">{{ $tag }}</span>
                        </button>
                        @if ($gw['description'])<div style="font-size:12px;color:var(--muted);text-align:center;margin-top:5px;">{{ $gw['description'] }}</div>@endif
                      </form>
                    @endforeach
                  </div>
                  <p style="margin:12px 0 0;font-size:12px;color:var(--muted);line-height:1.5;">You will be redirected to the gateway's secure page to finish the payment, then brought back here.</p>
                </div>
              </section>
            @endif
          @endforeach
        </div>

        {{-- ---------- right: order summary + payment history ---------- --}}
        <aside class="pay-side">
          <section class="pay-sec">
            <div class="pay-sec-head"><h2>Order Summary</h2></div>
            <div class="pay-sec-body">
              <ul class="pay-items">
                @foreach ($order->items as $item)
                  <li>
                    <span>{{ $item->name }} <b style="color:var(--muted);font-weight:600;">×{{ $item->quantity }}</b></span>
                    <span style="font-weight:700;white-space:nowrap;">{{ ProductCard::money($item->line_total) }}</span>
                  </li>
                @endforeach
              </ul>
              <div class="pay-line"><span style="color:var(--muted);">Subtotal</span><span>{{ ProductCard::money($order->subtotal) }}</span></div>
              @if ((float) $order->discount > 0)
                <div class="pay-line"><span style="color:var(--muted);">Coupon {{ $order->coupon_code }}</span><span style="color:var(--green);font-weight:700;">− {{ ProductCard::money($order->discount) }}</span></div>
              @endif
              <div class="pay-line"><span style="color:var(--muted);">Delivery</span><span>{{ (float) $order->delivery_fee === 0.0 ? 'FREE' : ProductCard::money($order->delivery_fee) }}</span></div>
              <div class="pay-line total"><span>Total</span><span class="amt">{{ ProductCard::money($order->total) }}</span></div>
            </div>
          </section>

          <section class="pay-sec">
            <div class="pay-sec-head"><h2>Payment History</h2></div>
            <div class="pay-sec-body">
              @forelse ($payments as $payment)
                <ul class="pay-hist">
                  <li>
                    <span>
                      <b>{{ PaymentGateway::label($payment->gateway_code ?: $payment->method) }}</b>
                      @if ($payment->transaction_id)<span class="ph-note">Trx: {{ $payment->transaction_id }}</span>@endif
                      @if ($payment->note)<span class="ph-note">{{ $payment->note }}</span>@endif
                    </span>
                    <span style="text-align:right;">
                      <span class="pay-pill {{ $payment->statusClass() }}">{{ $payment->statusLabel() }}</span>
                      <span class="ph-note">{{ \App\Support\Clock::display($payment->created_at, 'd M, h:i A') }}</span>
                    </span>
                  </li>
                </ul>
              @empty
                <p style="margin:0;font-size:13px;color:var(--muted);">No payment attempts yet.</p>
              @endforelse
            </div>
          </section>

          <p style="font-size:12px;color:var(--muted);line-height:1.55;margin:0 0 24px;">
            Need help with a payment? Call hotline <b>{{ \App\Models\Setting::get('hotline', '16793') }}</b> or email
            <b>{{ \App\Models\Setting::get('support_email', 'support@universetech.com.bd') }}</b> with your order number <b>{{ $order->order_no }}</b>.
          </p>
        </aside>
      </div>
    @else
      {{-- paid / cancelled / refunded: just the order summary + history --}}
      <div class="pay-layout">
        <div>
          <section class="pay-sec">
            <div class="pay-sec-head"><h2>Order Summary</h2></div>
            <div class="pay-sec-body">
              <ul class="pay-items">
                @foreach ($order->items as $item)
                  <li>
                    <span>{{ $item->name }} <b style="color:var(--muted);font-weight:600;">×{{ $item->quantity }}</b></span>
                    <span style="font-weight:700;white-space:nowrap;">{{ ProductCard::money($item->line_total) }}</span>
                  </li>
                @endforeach
              </ul>
              <div class="pay-line total"><span>Total</span><span class="amt">{{ ProductCard::money($order->total) }}</span></div>
              <div style="display:flex;gap:10px;flex-wrap:wrap;margin-top:14px;">
                <a class="btn btn-outline" href="{{ route('public.order.success', $order->order_no) }}">View order</a>
                <a class="btn btn-orange" href="{{ url('/') }}">Continue Shopping</a>
              </div>
            </div>
          </section>
        </div>
        <aside class="pay-side">
          <section class="pay-sec">
            <div class="pay-sec-head"><h2>Payment History</h2></div>
            <div class="pay-sec-body">
              @forelse ($payments as $payment)
                <ul class="pay-hist">
                  <li>
                    <span>
                      <b>{{ PaymentGateway::label($payment->gateway_code ?: $payment->method) }}</b>
                      @if ($payment->transaction_id)<span class="ph-note">Trx: {{ $payment->transaction_id }}</span>@endif
                      @if ($payment->note)<span class="ph-note">{{ $payment->note }}</span>@endif
                    </span>
                    <span style="text-align:right;">
                      <span class="pay-pill {{ $payment->statusClass() }}">{{ $payment->statusLabel() }}</span>
                      <span class="ph-note">{{ \App\Support\Clock::display($payment->created_at, 'd M, h:i A') }}</span>
                    </span>
                  </li>
                </ul>
              @empty
                <p style="margin:0;font-size:13px;color:var(--muted);">No payments recorded.</p>
              @endforelse
            </div>
          </section>
        </aside>
      </div>
    @endif
  </main>
@endsection
