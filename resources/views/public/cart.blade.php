@extends('layouts.public')

@php
    $items = $summary['items'] ?? collect();
@endphp

@section('title', 'Shopping Cart | Universe Tech')
@section('description', 'Review the products in your Universe Tech cart before checkout.')

@push('styles')
<style>
    /* ---- page-specific: cart layout ---- */
    .cart-promo {
      display: flex; align-items: center; justify-content: space-between; gap: 14px; flex-wrap: wrap;
      background: linear-gradient(115deg, #62359c 0%, #7d43b8 100%); color: #fff;
      border-radius: var(--radius-lg); padding: 14px 20px; margin: 16px 0 6px; box-shadow: var(--shadow-sm);
    }
    .cart-promo .cp-text { font-size: 14.5px; font-weight: 600; }
    .cart-promo .cp-code {
      font-family: 'Consolas', 'Segoe UI', monospace; background: rgba(255,255,255,.18);
      border: 1px dashed rgba(255,255,255,.6); padding: 4px 12px; border-radius: 8px; font-weight: 700;
    }
    .cart-layout { display: grid; grid-template-columns: 1fr 344px; gap: 18px; align-items: start; margin: 14px 0 30px; }
    table.cart-table { min-width: 860px; }
    .cart-table td { vertical-align: middle; }
    .ci-prod { display: flex; gap: 12px; align-items: center; }
    .ci-prod img { width: 86px; height: 64px; object-fit: cover; border-radius: 8px; border: 1px solid var(--line); flex: none; }
    .ci-name { font-weight: 600; font-size: 14px; }
    .ci-name a { color: var(--text); }
    .ci-name a:hover { color: var(--orange-600); }
    .ci-attrs { display: flex; gap: 12px; flex-wrap: wrap; font-size: 12.5px; color: var(--muted); font-weight: 500; margin-top: 3px; }
    .ci-attrs b { font-weight: 700; color: var(--text); }
    .ci-meta { font-size: 12.5px; color: var(--muted); margin: 2px 0 5px; }
    .ci-hub { font-size: 12.5px; color: var(--muted); margin: 3px 0; }
    .ci-hub .select { padding: 4px 8px; font-size: 12.5px; max-width: 260px; }
    .ci-rm { width: 54px; text-align: center; }
    .cart-actions { display: flex; gap: 10px; flex-wrap: wrap; margin-top: 14px; }
    .sum-card { position: sticky; top: 132px; }
    .sum-title { font-size: 17px; font-weight: 800; margin: 0 0 4px; }
    .sum-sub { font-size: 12.5px; color: var(--muted); margin-bottom: 14px; }
    .coupon-row { display: flex; gap: 10px; margin: 0 0 14px; }
    .coupon-row .input { flex: 1; min-width: 0; }
    .coupon-note { font-size: 12.5px; color: var(--muted); margin: -6px 0 12px; }
    .coupon-note.err { color: var(--red); font-weight: 600; }
    .sum-line { display: flex; justify-content: space-between; align-items: center; font-size: 14px; margin-bottom: 9px; }
    .sum-line .lbl { color: var(--muted); }
    .sum-line .amt { font-weight: 700; color: var(--text); }
    .sum-line.total { border-top: 1px solid var(--line); padding-top: 11px; margin-top: 4px; font-size: 16px; }
    .sum-line.total .amt { color: var(--price); font-size: 20px; font-weight: 800; }
    .sum-line .disc { color: var(--green); font-weight: 700; }
    .sum-actions { display: grid; gap: 10px; margin-top: 14px; }
    .sum-note { font-size: 12px; color: var(--muted); margin-top: 10px; line-height: 1.5; }
    .cart-empty-cta { margin-top: 14px; display: flex; justify-content: center; gap: 10px; flex-wrap: wrap; }
    .cart-updating { opacity: .5; pointer-events: none; }
    @media (max-width: 992px) {
      .cart-layout { grid-template-columns: 1fr; }
      .sum-card { position: static; }
    }
    @media (max-width: 576px) {
      .cart-promo { padding: 12px 14px; }
      .cart-promo .cp-text { font-size: 13px; }
    }
</style>
@endpush

@section('content')
  <!-- ============ BREADCRUMB ============ -->
  <div class="container">
    <ol class="crumbs">
      <li><a href="{{ url('/') }}">Home</a></li>
      <li class="current">Shopping Cart</li>
    </ol>
  </div>

  <main class="container">
    <header class="sec-head">
      <h1 class="sec-title">Shopping Cart</h1>
      <a class="sec-link" href="{{ route('public.category.show', 'laptop') }}">Continue Shopping →</a>
    </header>

    @include('partials.public.alerts')

    @if ($items->isEmpty())
      <div class="empty">
        <h3>Your cart is empty</h3>
        <p>Looks like you have not added anything yet. Browse our latest laptops, desktops and gadgets.</p>
        <div class="cart-empty-cta">
          <a class="btn btn-orange" href="{{ route('public.category.show', 'laptop') }}">Start Shopping</a>
          <a class="btn btn-ghost" href="{{ url('offers') }}">See Today's Offers</a>
        </div>
      </div>
    @else

      <!-- Bangla campaign strip (promo banner) -->
      <div class="cart-promo" role="complementary">
        <span class="cp-text">শীত উৎসব চলছে — কার্টের মোট টাকায় কুপন দিয়ে {{ \App\Support\Money::symbol() }}২,৫০০ ছাড়, অথবা ফ্রি ডেলিভারি নিন!</span>
        <span class="cp-code">WINTER2500 / FREESHIP</span>
      </div>

      <div class="cart-layout">
        <div>
          <div class="table-wrap" id="cartTableWrap">
            <table class="table cart-table">
              <thead>
                <tr>
                  <th>Product</th>
                  <th class="num">Unit Price</th>
                  <th>Quantity</th>
                  <th class="num">Subtotal</th>
                  <th class="ci-rm"><span class="sr-only">Remove</span></th>
                </tr>
              </thead>
              <tbody id="cartBody">
                @foreach ($items as $item)
                  @php
                      $stock = $item->product?->vendorStocks()->where('vendor_id', $item->vendor_id)->value('quantity') ?? 0;
                      $badge = $stock === 0 ? ['badge-gray', 'Out of stock']
                          : ($stock <= 3 ? ['badge-orange', 'Only '.$stock.' left']
                          : ['badge-green', 'In stock']);
                  @endphp
                  <tr data-item="{{ $item->id }}">
                    <td>
                      <div class="ci-prod">
                        <a href="{{ route('public.product.show', $item->product->slug) }}">
                          @if ($item->product->imageUrl('thumb'))
                            <img src="{{ $item->product->imageUrl('thumb') }}" alt="{{ $item->product->coverImage?->alt ?: $item->product->name }}" loading="lazy">
                          @else
                          <img data-ph="{{ $item->product->name }}" data-tone="{{ \App\Support\ProductCard::tone($item->product) }}"
                               data-mode="{{ \App\Support\ProductCard::mode($item->product) }}" data-w="180" data-h="130" alt="">
                          @endif
                        </a>
                        <div>
                          <div class="ci-name"><a href="{{ route('public.product.show', $item->product->slug) }}">{{ $item->product->name }}</a>
                            @if ($item->attributes)
                              <div class="ci-attrs">@foreach ($item->attributes as $attrName => $attrValue)<span><b>{{ $attrName }}:</b> {{ $attrValue }}</span>@endforeach</div>
                            @endif
                          </div>
                          <div class="ci-meta">{{ $item->product->short_description }}</div>
                          <span class="badge {{ $badge[0] }}">{{ $badge[1] }}</span>
                          <form class="ci-hub" method="post" action="{{ route('public.cart.hub', $item) }}">
                            @csrf
                            <select class="select" name="vendor" onchange="this.form.submit()" aria-label="Fulfillment hub for {{ $item->product->name }}">
                              @foreach ($hubOptions as $vendorId => $label)
                                <option value="{{ $vendorId }}" {{ $item->vendor_id === $vendorId ? 'selected' : '' }}>🛖 {{ $label }}</option>
                              @endforeach
                            </select>
                            <input type="hidden" name="_token" value="{{ csrf_token() }}">
                          </form>
                        </div>
                      </div>
                    </td>
                    <td class="num">{{ \App\Support\ProductCard::money($item->unit_price) }}</td>
                    <td>
                      <div class="qty" data-item="{{ $item->id }}">
                        <button class="qty-minus" type="button" aria-label="Decrease quantity">−</button>
                        <input class="qty-input" type="text" inputmode="numeric" value="{{ $item->quantity }}" aria-label="Quantity" data-original="{{ $item->quantity }}">
                        <button class="qty-plus" type="button" aria-label="Increase quantity">+</button>
                      </div>
                    </td>
                    <td class="num row-sub" data-price="{{ (float) $item->unit_price }}">{{ \App\Support\ProductCard::money($item->unit_price * $item->quantity) }}</td>
                    <td class="ci-rm">
                      <form method="post" action="{{ route('public.cart.remove', $item) }}">
                        @csrf
                        <button class="btn btn-ghost btn-sm js-remove" type="submit" aria-label="Remove {{ $item->product->name }}">×</button>
                      </form>
                    </td>
                  </tr>
                @endforeach
              </tbody>
            </table>
          </div>

          <div class="cart-actions">
            <form method="post" action="{{ route('public.cart.clear') }}" id="clearCartForm">
              @csrf
              <button class="btn btn-ghost" type="submit" id="clearCart">Clear Cart</button>
            </form>
            <a class="btn btn-outline" href="{{ route('public.category.show', 'laptop') }}">Keep Shopping</a>
            <a class="btn btn-outline" href="{{ route('public.compare.index') }}">Compare Selected Items</a>
          </div>
        </div>

        <!-- ===== Summary card ===== -->
        <aside class="form-card sum-card" id="sumCard" aria-label="Order summary">
          <h2 class="sum-title">Order Summary</h2>
          <p class="sum-sub"><span id="cartCount">{{ $summary['itemCount'] }}</span> {{ \Illuminate\Support\Str::plural('item', $summary['itemCount']) }} in your cart · updated {{ \App\Support\Clock::display(now(), 'd F Y') }}</p>

          <form class="coupon-row" method="post" action="{{ route('public.cart.coupon') }}">
            @csrf
            <input class="input" type="text" name="code" id="couponInput" placeholder="Coupon code" aria-label="Coupon code" value="{{ $summary['coupon']?->code }}">
            <button class="btn btn-sm" type="submit" style="padding:10px 16px;">Apply</button>
          </form>
          @if ($summary['coupon'])
            <form method="post" action="{{ route('public.cart.coupon.remove') }}">
              @csrf
              <p class="coupon-note">
                <b>{{ $summary['coupon']->code }}</b> applied
                @if ($summary['coupon']->type === 'freeship') — free delivery @endif
                · <button type="submit" class="btn-link" style="background:none;border:0;color:var(--red);font-weight:600;padding:0;cursor:pointer;">remove</button>
              </p>
            </form>
          @else
            <p class="coupon-note">Try WINTER2500 ({{ \App\Support\Money::format(2500) }} off orders {{ \App\Support\Money::format(20000) }}+) or FREESHIP (free delivery, orders {{ \App\Support\Money::format(2000) }}+).</p>
          @endif

          <div class="sum-line"><span class="lbl">Subtotal</span><span class="amt" id="sumSub">{{ \App\Support\ProductCard::money($summary['subtotal']) }}</span></div>
          @if ($summary['discount'] > 0)
            <div class="sum-line" id="sumDiscRow"><span class="lbl">Coupon discount</span><span class="amt disc" id="sumDisc">− {{ \App\Support\ProductCard::money($summary['discount']) }}</span></div>
          @endif
          <div class="sum-line">
            <span class="lbl">Delivery <small>(inside Dhaka estimate — set your city at checkout)</small></span>
            <span class="amt" id="sumDel">
              @if ($summary['delivery'] == 0)
                <span class="disc">FREE</span>
              @else
                {{ \App\Support\ProductCard::money($summary['delivery']) }}
              @endif
            </span>
          </div>
          <div class="sum-line total"><span class="lbl" style="color:var(--text);font-weight:800;">Total</span><span class="amt" id="sumTotal">{{ \App\Support\ProductCard::money($summary['total']) }}</span></div>

          <div class="sum-actions">
            <a class="btn btn-orange btn-lg btn-block" href="{{ route('public.checkout.index') }}">Proceed to Checkout</a>
            <a class="btn btn-ghost btn-block" href="{{ route('public.pc-builder') }}">Build a Custom PC Instead</a>
          </div>

          <p class="sum-note">Prices include VAT. Stock is re-checked with the hub when you place the order —
          if anything ran out we will call you before charging. <a href="{{ url('return-policy') }}">Return policy</a> ·
          <a href="{{ url('faq') }}">FAQ</a></p>
        </aside>
      </div>
    @endif
  </main>
@endsection

@push('scripts')
<script>
  /* ---- cart page: qty changes POST instantly, then reload for fresh totals ---- */
  window.addEventListener('DOMContentLoaded', function () {
    var pending = false;

    function saveQty(itemId, qty) {
      if (pending) return;
      pending = true;
      var row = document.querySelector('tr[data-item="' + itemId + '"]');
      if (row) row.classList.add('cart-updating');

      fetch('{{ url('cart/item') }}/' + itemId, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json',
                   'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]')?.content || '{{ csrf_token() }}' },
        body: JSON.stringify({ qty: qty })
      })
      .then(function (r) { return r.json(); })
      .then(function (data) {
        if (data.ok) { window.location.reload(); }
        else { if (row) row.classList.remove('cart-updating'); alert(data.message || 'Could not update quantity.'); pending = false; }
      })
      .catch(function () { if (row) row.classList.remove('cart-updating'); pending = false; });
    }

    document.querySelectorAll('.qty[data-item]').forEach(function (box) {
      var itemId = box.getAttribute('data-item');
      var input = box.querySelector('.qty-input');
      var minus = box.querySelector('.qty-minus');
      var plus = box.querySelector('.qty-plus');
      var timer = null;
      var last = input.value;

      function commit() {
        if (input.value !== last) { last = input.value; saveQty(itemId, parseInt(input.value, 10) || 1); }
      }

      if (minus) minus.addEventListener('click', function () {
        clearTimeout(timer); timer = setTimeout(commit, 250);
      });
      if (plus) plus.addEventListener('click', function () {
        clearTimeout(timer); timer = setTimeout(commit, 250);
      });
      input.addEventListener('change', function () { clearTimeout(timer); commit(); });
    });
  });
</script>
@endpush
