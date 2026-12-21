@extends('layouts.public')

@php
    $eta = \App\Support\Clock::display(now()->addDays(2), 'd F') . ' – ' . \App\Support\Clock::display(now()->addDays(4), 'd F Y');
@endphp

@section('title', 'Order '.$order->order_no.' Placed | Universe Tech')
@section('description', 'Your Universe Tech order has been placed successfully.')

@push('styles')
<style>
    /* ---- order success page ---- */
    .os-wrap { max-width: 860px; margin: 0 auto; }
    .os-hero {
      display: grid; gap: 10px; justify-items: center; text-align: center;
      background: #fff; border: 1px solid var(--line); border-radius: var(--radius-lg);
      box-shadow: var(--shadow-sm); padding: 34px 22px; margin: 14px 0 18px;
    }
    .os-check {
      width: 64px; height: 64px; border-radius: 50%; background: var(--green-soft); color: var(--green);
      display: flex; align-items: center; justify-content: center;
    }
    .os-hero h1 { margin: 0; font-size: 24px; font-weight: 800; }
    .os-hero p { margin: 0; color: var(--muted); font-size: 14.5px; }
    .os-no {
      font-family: 'Consolas', 'Segoe UI', monospace; font-size: 19px; font-weight: 800;
      background: var(--orange-soft); color: var(--orange-600); padding: 7px 18px; border-radius: 8px;
    }
    .os-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 14px; margin-bottom: 16px; }
    .os-card { background: #fff; border: 1px solid var(--line); border-radius: var(--radius-lg); box-shadow: var(--shadow-sm); padding: 16px 18px; }
    .os-card h2 { font-size: 15.5px; font-weight: 800; margin: 0 0 10px; }
    .os-kv { display: flex; justify-content: space-between; gap: 10px; font-size: 13.5px; padding: 6px 0; border-bottom: 1px dashed var(--line); }
    .os-kv:last-child { border-bottom: 0; }
    .os-kv .k { color: var(--muted); }
    .os-kv .v { font-weight: 600; text-align: right; }
    .os-items { margin: 0 0 14px; }
    .os-items li {
      display: flex; justify-content: space-between; gap: 10px; align-items: flex-start;
      padding: 9px 0; border-bottom: 1px solid var(--line); font-size: 13.5px;
    }
    .os-amt { font-weight: 700; white-space: nowrap; }
    .os-total-row { display: flex; justify-content: space-between; align-items: center; padding: 12px 0 2px; }
    .os-total-row .tlabel { font-weight: 800; font-size: 16px; }
    .os-total { font-size: 22px; font-weight: 800; color: var(--price); }
    .os-steps { display: flex; gap: 6px; flex-wrap: wrap; margin: 6px 0 18px; }
    .os-step {
      flex: 1 1 140px; background: #fff; border: 1px solid var(--line); border-radius: var(--radius);
      padding: 10px 12px; font-size: 12.5px; color: var(--muted); display: flex; gap: 8px; align-items: center;
    }
    .os-step .dot { width: 22px; height: 22px; border-radius: 50%; background: var(--line); color: #fff; font-weight: 800; font-size: 11px; display: flex; align-items: center; justify-content: center; flex: none; }
    .os-step.done { border-color: var(--green); color: var(--text); }
    .os-step.done .dot { background: var(--green); }
    .os-actions { display: grid; gap: 10px; grid-template-columns: repeat(3, 1fr); margin: 4px 0 30px; }
    .os-pay-cta {
      display: flex; flex-wrap: wrap; gap: 12px; align-items: center; justify-content: space-between;
      background: var(--orange-soft); border: 1px solid #f5c9a8; border-radius: var(--radius-lg);
      padding: 14px 18px; margin: 0 0 16px;
    }
    .os-pay-cta b { display: block; font-size: 14.5px; margin-bottom: 2px; }
    .os-pay-cta span { font-size: 12.5px; color: #6b4a2b; line-height: 1.5; }
    @media (max-width: 768px) { .os-grid, .os-actions { grid-template-columns: 1fr; } }
</style>
@endpush

@section('content')
  <div class="container">
    <ol class="crumbs">
      <li><a href="{{ url('/') }}">Home</a></li>
      <li class="current">Order Placed</li>
    </ol>
  </div>

  <main class="container os-wrap">
    <div class="os-hero">
      <span class="os-check">
        <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6 9 17l-5-5"/></svg>
      </span>
      <h1>ধন্যবাদ! Your order has been placed</h1>
      <p>We sent the order number to <b>{{ $order->customer_phone }}</b>@if ($order->customer_email) and <b>{{ $order->customer_email }}</b>@endif. Keep the number handy for any follow-up.</p>
      <span class="os-no">{{ $order->order_no }}</span>
      <p>Estimated delivery: <b>{{ $eta }}</b> · Fulfilling hub: <b>{{ $order->vendor?->shop_name ?? 'to be assigned' }}</b></p>
    </div>

    <div class="os-steps">
      @foreach ([
          ['Order placed', true], ['Hub confirms stock', false], ['Packed & quality-checked', false],
          ['On the way', false], ['Delivered', false],
        ] as [$label, $done])
        <div class="os-step {{ $done ? 'done' : '' }}"><span class="dot">{{ $done ? '✓' : $loop->index + 1 }}</span><span>{{ $label }}</span></div>
      @endforeach
    </div>

    <div class="os-grid">
      <div class="os-card">
        <h2>Delivery To</h2>
        <div class="os-kv"><span class="k">Name</span><span class="v">{{ $order->customer_name }}</span></div>
        <div class="os-kv"><span class="k">Phone</span><span class="v">{{ $order->customer_phone }}</span></div>
        <div class="os-kv"><span class="k">City</span><span class="v">{{ $order->ship_city }}@if ($order->ship_area), {{ $order->ship_area }}@endif</span></div>
        <div class="os-kv"><span class="k">Address</span><span class="v">{{ $order->ship_address }}</span></div>
      </div>
      <div class="os-card">
        <h2>Order &amp; Payment</h2>
        <div class="os-kv"><span class="k">Order no</span><span class="v">{{ $order->order_no }}</span></div>
        <div class="os-kv"><span class="k">Placed</span><span class="v">{{ \App\Support\Clock::display($order->placed_at, 'd F Y, h:i A') }}</span></div>
        <div class="os-kv"><span class="k">Payment</span><span class="v">{{ \App\Models\PaymentGateway::label($order->payment_method) }} · {{ ucfirst($order->payment_status) }}</span></div>
        <div class="os-kv"><span class="k">Hub</span><span class="v">{{ $order->vendor?->shop_name ?? '—' }}</span></div>
      </div>
    </div>

    <div class="os-card os-items-card">
      <h2>Items ({{ $order->items->count() }})</h2>
      <ul class="os-items">
        @foreach ($order->items as $item)
          <li>
            <span>{{ $item->name }} <b style="color:var(--muted);font-weight:600;">×{{ $item->quantity }}</b><br>
              @if ($item->attributes)
                <span style="font-size:12.5px;color:var(--muted);">
                  @foreach ($item->attributes as $k => $v)
                    <b>{{ $k }}:</b> {{ $v }}@if (! $loop->last) · @endif
                  @endforeach
                </span>
                <br>
              @endif
              <small style="color:var(--muted);">Warranty {{ $item->warranty_months }} months · {{ $item->vendor?->shop_name }}</small></span>
            <span class="os-amt">{{ \App\Support\ProductCard::money($item->line_total) }}</span>
          </li>
        @endforeach
      </ul>
      <div class="os-kv"><span class="k">Subtotal</span><span class="v">{{ \App\Support\ProductCard::money($order->subtotal) }}</span></div>
      @if ((float) $order->discount > 0)
        <div class="os-kv"><span class="k">Coupon {{ $order->coupon_code }}</span><span class="v" style="color:var(--green);">− {{ \App\Support\ProductCard::money($order->discount) }}</span></div>
      @endif
      <div class="os-kv"><span class="k">Delivery</span><span class="v">{{ (float) $order->delivery_fee === 0.0 ? 'FREE' : \App\Support\ProductCard::money($order->delivery_fee) }}</span></div>
      <div class="os-total-row"><span class="tlabel">Total</span><span class="os-total">{{ \App\Support\ProductCard::money($order->total) }}</span></div>
    </div>

    @php
      $needsPayment = $order->payment_status !== 'paid' && $order->stateGroup() !== 'cancelled' && $order->payment_method !== 'cod';
    @endphp
    @if ($needsPayment)
      <div class="os-pay-cta">
        <div>
          <b>Complete your payment to confirm this order</b>
          <span>You chose {{ \App\Models\PaymentGateway::label($order->payment_method) }}. Send the money and submit the TrxID — or pay online — from the secure payment page.</span>
        </div>
        <a class="btn btn-orange" href="{{ route('public.pay.show', $order->order_no) }}">Pay Now — {{ \App\Support\ProductCard::money($order->total) }}</a>
      </div>
    @endif

    <div class="os-actions">
      @auth('web')
        <a class="btn btn-outline" href="{{ route('account.dashboard') }}">My Orders</a>
      @else
        <a class="btn btn-outline" href="{{ url('register') }}">Create an Account</a>
      @endauth
      <a class="btn btn-ghost" href="{{ url('faq') }}">Need Help?</a>
      <a class="btn btn-orange" href="{{ url('/') }}">Continue Shopping</a>
    </div>
  </main>
@endsection
