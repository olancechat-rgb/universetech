@extends('layouts.public')

@section('title', 'Checkout | Universe Tech')
@section('description', 'Complete your Universe Tech order — shipping details and payment.')

@push('styles')
<style>
    /* ---- page-specific: checkout layout ---- */
    .co-layout { display: grid; grid-template-columns: 1fr 356px; gap: 18px; align-items: start; margin: 14px 0 30px; }
    .co-card { margin-bottom: 18px; }
    .co-card h2 { font-size: 17px; font-weight: 800; margin: 0 0 4px; }
    .co-card .co-sub { font-size: 12.5px; color: var(--muted); margin: 0 0 16px; }
    .co-note {
      display: flex; gap: 10px; align-items: flex-start; font-size: 13px; color: #7a5b12;
      background: var(--yellow-soft); border: 1px solid #f3e3b3; border-radius: var(--radius);
      padding: 10px 14px; margin-bottom: 16px;
    }
    .co-note svg { flex: none; color: var(--yellow); margin-top: 1px; }
    .radio-card {
      display: flex; gap: 12px; align-items: flex-start; border: 1px solid var(--line-strong);
      border-radius: 10px; padding: 12px 14px; margin-bottom: 10px; cursor: pointer; background: #fff;
      transition: .15s;
    }
    .radio-card:hover { border-color: var(--faint); }
    .radio-card.sel { border-color: var(--orange); background: var(--orange-soft); }
    .radio-card input { margin-top: 3px; flex: none; accent-color: var(--orange); }
    .radio-card .rc-body { flex: 1; }
    .radio-card .rc-title { display: flex; align-items: center; gap: 8px; font-weight: 700; font-size: 14.5px; }
    .radio-card .rc-sub { font-size: 12.5px; color: var(--muted); margin-top: 2px; }
    .rc-fee { margin-left: auto; font-weight: 800; color: var(--price); white-space: nowrap; font-size: 14px; }
    .radio-card.disabled { opacity: .55; cursor: not-allowed; }
    .radio-card.disabled:hover { border-color: var(--line-strong); }
    .radio-card.disabled input { pointer-events: none; }
    .soon-tag {
      font-size: 10.5px; font-weight: 800; letter-spacing: .5px; padding: 1px 8px;
      border-radius: 5px; background: var(--line); color: var(--muted); text-transform: uppercase;
    }
    .pay-ico {
      flex: none; width: 42px; height: 42px; border-radius: 8px; background: var(--bg);
      display: flex; align-items: center; justify-content: center; border: 1px solid var(--line);
      color: var(--muted);
    }
    .pay-tag {
      font-size: 10.5px; font-weight: 800; letter-spacing: .5px; padding: 1px 8px;
      border-radius: 5px; color: #fff; text-transform: uppercase;
    }
    .tag-bkash { background: #d12053; }
    .tag-nagad { background: #f6921e; color: #4b1e05; }
    .tag-card { background: #1a1f71; }
    .tag-bank { background: #0b6e4f; }
    .tag-cod { background: var(--orange-600); }
    .tag-ssl { background: #1a4f8b; }
    .tag-stripe { background: #635bff; }
    .tag-paypal { background: #003087; }
    .pay-group { margin-bottom: 4px; }
    .pay-group-title { font-size: 11.5px; font-weight: 800; letter-spacing: .5px; text-transform: uppercase; color: var(--muted); margin: 6px 0 8px; }
    .rc-ins { display: block; margin-top: 7px; padding: 7px 10px; border-radius: 7px; background: var(--bg); border: 1px dashed var(--line-strong); font-size: 12px; color: var(--muted); line-height: 1.5; white-space: pre-line; }

    /* order summary */
    .sum-card { position: sticky; top: 132px; }
    .sum-title { font-size: 17px; font-weight: 800; margin: 0 0 4px; }
    .sum-sub { font-size: 12.5px; color: var(--muted); margin-bottom: 14px; }
    .oi-list { margin: 0 0 14px; max-height: 300px; overflow-y: auto; border-top: 1px solid var(--line); }
    .oi-list li {
      display: flex; justify-content: space-between; gap: 10px; align-items: flex-start;
      padding: 9px 0; border-bottom: 1px solid var(--line); font-size: 13.5px;
    }
    .oi-name { line-height: 1.4; }
    .oi-name b { color: var(--muted); font-weight: 600; font-size: 12.5px; }
    .oi-amt { font-weight: 700; white-space: nowrap; }
    .sum-line { display: flex; justify-content: space-between; align-items: center; font-size: 14px; margin-bottom: 9px; }
    .sum-line .lbl { color: var(--muted); }
    .sum-line .amt { font-weight: 700; color: var(--text); }
    .sum-line.total { border-top: 1px solid var(--line); padding-top: 11px; margin-top: 4px; font-size: 16px; }
    .sum-line.total .amt { color: var(--price); font-size: 20px; font-weight: 800; }
    .sum-line .disc { color: var(--green); font-weight: 700; }
    .sum-actions { display: grid; gap: 10px; margin-top: 16px; }
    .sum-eta { font-size: 13px; color: var(--text); background: var(--green-soft); border: 1px solid #bfe3cb; border-radius: var(--radius); padding: 9px 12px; margin: 12px 0 0; display: flex; gap: 8px; align-items: flex-start; }
    .sum-eta svg { flex: none; color: var(--green); margin-top: 1px; }
    .sum-note { font-size: 12px; color: var(--muted); margin-top: 12px; line-height: 1.5; }
    .pay-btn { border: 0; width: 100%; cursor: pointer; font: inherit; }
    @media (max-width: 992px) {
      .co-layout { grid-template-columns: 1fr; }
      .sum-card { position: static; }
    }
</style>
@endpush

@section('content')
  <!-- ============ BREADCRUMB ============ -->
  <div class="container">
    <ol class="crumbs">
      <li><a href="{{ url('/') }}">Home</a></li>
      <li><a href="{{ route('public.cart.index') }}">Shopping Cart</a></li>
      <li class="current">Checkout</li>
    </ol>
  </div>

  <main class="container">
    <header class="sec-head">
      <h1 class="sec-title">Checkout</h1>
      <a class="sec-link" href="{{ route('public.cart.index') }}">← Back to Cart</a>
    </header>

    <form method="post" action="{{ route('public.checkout.store') }}" id="coForm">
      @csrf

      @if ($errors->any())
        <div class="alert alert-error">
          <strong>Please fix these before placing the order:</strong>
          @foreach ($errors->all() as $err)<div>• {{ $err }}</div>@endforeach
        </div>
      @endif

      <div class="co-layout">
        <!-- ===== LEFT: billing / shipping / payment ===== -->
        <div>
          <div class="form-card co-card">
            <h2>1. Contact Information</h2>
            <p class="co-sub">We use these details only for order updates — no marketing calls, promise.</p>
            <div class="form-grid-2">
              <div class="form-group">
                <label for="coName">Full Name <span class="req">*</span></label>
                <input class="input" id="coName" type="text" name="customer_name" value="{{ $prefill['name'] }}" autocomplete="name" required>
                @error('customer_name')<p class="form-note" style="color:var(--red);">{{ $message }}</p>@enderror
              </div>
              <div class="form-group">
                <label for="coPhone">Mobile Number <span class="req">*</span></label>
                <input class="input" id="coPhone" type="tel" name="customer_phone" value="{{ $prefill['phone'] }}" autocomplete="tel" inputmode="tel" placeholder="01XXXXXXXXX" required>
                <p class="form-note">Order updates are sent by SMS to this number.</p>
                @error('customer_phone')<p class="form-note" style="color:var(--red);">{{ $message }}</p>@enderror
              </div>
            </div>
            <div class="form-group">
              <label for="coEmail">Email Address</label>
              <input class="input" id="coEmail" type="email" name="customer_email" value="{{ $prefill['email'] }}" autocomplete="email">
              @error('customer_email')<p class="form-note" style="color:var(--red);">{{ $message }}</p>@enderror
            </div>
          </div>

          <div class="form-card co-card">
            <h2>2. Shipping Address</h2>
            <p class="co-sub">Where should we deliver your parcel?</p>
            <div class="co-note">
              <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round"><circle cx="12" cy="12" r="9"/><path d="M12 7v6l4 2"/></svg>
              <span>Delivery runs 6 days a week. Same-day handover for orders confirmed before 2:00 PM inside Dhaka.</span>
            </div>
            <div class="form-grid-2">
              <div class="form-group">
                <label for="coAddress">Street Address <span class="req">*</span></label>
                <textarea class="textarea" id="coAddress" name="ship_address" rows="3" autocomplete="street-address" style="min-height:84px;" required>{{ $prefill['address'] }}</textarea>
                @error('ship_address')<p class="form-note" style="color:var(--red);">{{ $message }}</p>@enderror
              </div>
              <div>
                <div class="form-group">
                  <label for="coCity">City / District <span class="req">*</span></label>
                  <select class="select" id="coCity" name="ship_city" required onchange="updateArea(this.value)">
                    @foreach (['Dhaka', 'Chattogram', 'Sylhet', 'Khulna', 'Rajshahi', 'Barishal', 'Rangpur', 'Mymensingh', 'Cumilla', 'Bogura'] as $city)
                      <option value="{{ $city }}" {{ old('ship_city', $prefill['city'] ?? 'Dhaka') === $city ? 'selected' : '' }}>{{ $city }}</option>
                    @endforeach
                  </select>
                  <input type="hidden" name="ship_division" id="coDivision" value="{{ old('ship_division', $prefill['division'] ?? 'Dhaka') }}">
                  @error('ship_city')<p class="form-note" style="color:var(--red);">{{ $message }}</p>@enderror
                </div>
                <div class="form-group">
                  <label for="coArea">Area / Thana</label>
                  <input class="input" id="coArea" type="text" name="ship_area" value="{{ old('ship_area', $prefill['area'] ?? '') }}" placeholder="e.g. Banani, Zindabazar">
                </div>
              </div>
            </div>

            <div class="form-group">
              <label>Delivery Area <span class="req">*</span></label>
              <label class="radio-card sel" id="areaInside">
                <input type="radio" name="deliveryArea" value="inside" checked>
                <span class="pay-ico">
                  <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M3 16V6h11v10M14 9h4l3 3v4h-7M6.5 19a1.8 1.8 0 1 0 0-3.6 1.8 1.8 0 0 0 0 3.6zM17.5 19a1.8 1.8 0 1 0 0-3.6 1.8 1.8 0 0 0 0 3.6z"/></svg>
                </span>
                <span class="rc-body">
                  <span class="rc-title">Inside City <span class="rc-fee" id="feeInside"></span></span>
                  <span class="rc-sub">Rider delivery in 1–2 working days from your nearest Universe Tech hub.</span>
                </span>
              </label>
              <label class="radio-card" id="areaOutside">
                <input type="radio" name="deliveryArea" value="outside">
                <span class="pay-ico">
                  <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><circle cx="12" cy="12" r="9"/><path d="M3.5 9h17M3.5 15h17M12 3a14 14 0 0 0 0 18M12 3a14 14 0 0 1 0 18"/></svg>
                </span>
                <span class="rc-body">
                  <span class="rc-title">Outside City <span class="rc-fee" id="feeOutside"></span></span>
                  <span class="rc-sub">Courier partner delivery in 2–4 working days, all 64 districts.</span>
                </span>
              </label>
            </div>

            <div class="form-group">
              <label for="coNotes">Order Notes (optional)</label>
              <textarea class="textarea" id="coNotes" name="note" rows="3" placeholder="Landmark, preferred delivery window, or anything our rider should know">{{ $prefill['note'] }}</textarea>
            </div>
          </div>

          <div class="form-card co-card">
            <h2>3. Payment Method</h2>
            <p class="co-sub">Choose how you want to pay. All payments are processed on a secure connection.</p>

            @php $payChecked = false; @endphp
            @forelse ($paymentGroups as $group)
              <div class="pay-group">
                <div class="pay-group-title">{{ $group['label'] }}</div>
                @foreach ($group['items'] as $method)
                  @php $isChecked = ! $payChecked; if ($isChecked) { $payChecked = true; } @endphp
                  <label class="radio-card {{ $isChecked ? 'sel' : '' }}">
                    <input type="radio" name="payment_method" value="{{ $method['value'] }}" {{ $isChecked ? 'checked' : '' }} onchange="paySelect(this)">
                    <span class="pay-ico">
                      @if ($method['icon'] === 'cash')
                        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><rect x="2" y="6" width="20" height="12" rx="2"/><circle cx="12" cy="12" r="2.6"/><path d="M6 12h.01M18 12h.01"/></svg>
                      @elseif ($method['icon'] === 'bkash')
                        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><rect x="4" y="4" width="16" height="16" rx="4"/><path d="M9 10.5h6M12 7.5v9"/></svg>
                      @elseif ($method['icon'] === 'nagad')
                        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><circle cx="12" cy="12" r="8.5"/><path d="M8.5 14.5l7-5M9.5 9.5h.01M14.5 14.5h.01"/></svg>
                      @elseif ($method['icon'] === 'card')
                        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><rect x="2" y="5" width="20" height="14" rx="2"/><path d="M2 9.5h20M6 15h5"/></svg>
                      @elseif ($method['icon'] === 'bank')
                        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><path d="M3 9l9-6 9 6M4 9v10M20 9v10M8 9v10M16 9v10M2 19h20"/></svg>
                      @else
                        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M20 7H5a2 2 0 0 0-2 2v9a2 2 0 0 0 2 2h15a1 1 0 0 0 1-1v-6"/><path d="M16 12h5v4h-5a2 2 0 0 1 0-4z"/></svg>
                      @endif
                    </span>
                    <span class="rc-body">
                      <span class="rc-title">
                        {{ $method['title'] }}
                        <span class="pay-tag {{ $method['tagClass'] }}">{{ $method['tag'] }}</span>
                      </span>
                      <span class="rc-sub">{{ $method['sub'] }}</span>
                      @if (! empty($method['instructions']))
                        <span class="rc-ins">{{ \Illuminate\Support\Str::limit(trim($method['instructions']), 150) }}</span>
                      @endif
                    </span>
                  </label>
                @endforeach
              </div>
            @empty
              <p class="co-sub" style="margin:0;">No payment method is enabled right now — please contact support.</p>
            @endforelse
          </div>
        </div>

        <!-- ===== RIGHT: order summary ===== -->
        <aside class="form-card sum-card" aria-label="Order summary">
          <h2 class="sum-title">Order Summary</h2>
          <p class="sum-sub">{{ $summary['itemCount'] }} {{ \Illuminate\Support\Str::plural('item', $summary['itemCount']) }} · entered from your cart on {{ \App\Support\Clock::display(now(), 'd F Y') }}</p>

          <ul class="oi-list">
            @foreach ($summary['items'] as $item)
              <li>
                <span class="oi-name">{{ $item->product->name }} <b>×{{ $item->quantity }}</b><br><b>{{ $item->vendor?->shop_name }}</b></span>
                <span class="oi-amt">{{ \App\Support\ProductCard::money($item->unit_price * $item->quantity) }}</span>
              </li>
            @endforeach
          </ul>

          <div class="sum-line"><span class="lbl">Subtotal</span><span class="amt" id="sumSub">{{ \App\Support\ProductCard::money($summary['subtotal']) }}</span></div>
          @if ($summary['discount'] > 0)
            <div class="sum-line"><span class="lbl">Coupon ({{ $summary['coupon']->code }})</span><span class="amt disc" id="sumDisc">− {{ \App\Support\ProductCard::money($summary['discount']) }}</span></div>
          @endif
          <div class="sum-line"><span class="lbl">Delivery <span id="areaLbl">(Inside city)</span></span><span class="amt" id="sumDel">{{ $summary['delivery'] == 0 ? 'FREE' : \App\Support\ProductCard::money($summary['delivery']) }}</span></div>
          <div class="sum-line total"><span class="lbl" style="color:var(--text);font-weight:800;">Total Payable</span><span class="amt" id="sumTotal">{{ \App\Support\ProductCard::money($summary['total']) }}</span></div>

          <p class="sum-eta">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12l5 5L20 7"/></svg>
            <span id="etaText">Estimated delivery: {{ \App\Support\Clock::display(now()->addDays(2), 'd F') }} – {{ \App\Support\Clock::display(now()->addDays(4), 'd F Y') }} from your assigned hub.</span>
          </p>

          <div class="sum-actions">
            <button class="btn btn-orange btn-lg btn-block" type="submit">Place Order — {{ \App\Support\ProductCard::money($summary['total']) }}</button>
            <a class="btn btn-ghost btn-block" href="{{ route('public.cart.index') }}">Edit Cart</a>
          </div>

          <p class="sum-note">By placing this order you agree to our <a href="{{ url('terms') }}">Terms &amp; Conditions</a> and
          <a href="{{ url('return-policy') }}">Return Policy</a>. An order number (for example UT-2026-00123) and invoice
          will be sent by SMS and email once the order is confirmed.</p>
        </aside>
      </div>
    </form>
  </main>
@endsection

@push('scripts')
<script>
  window.addEventListener('DOMContentLoaded', function () {
    var insideFee = {{ (int) \App\Models\Setting::get('delivery_charge_inside_dhaka', 60) }};
    var outsideFee = {{ (int) \App\Models\Setting::get('delivery_charge_outside_dhaka', 120) }};
    var freeOver = {{ (int) \App\Models\Setting::get('free_delivery_min_order', 0) }};
    var payable = {{ json_encode(round($summary['total'] - $summary['delivery'], 2)) }};
    var money = function (n) { return window.UT.money(n); };

    var feeInside = document.getElementById('feeInside');
    var feeOutside = document.getElementById('feeOutside');
    var sumDel = document.getElementById('sumDel');
    var sumTotal = document.getElementById('sumTotal');
    var areaLbl = document.getElementById('areaLbl');
    var areaInside = document.getElementById('areaInside');
    var areaOutside = document.getElementById('areaOutside');
    var totalBase = {{ json_encode(round($summary['total'] - $summary['delivery'], 2)) }};

    var city = document.getElementById('coCity');
    var division = document.getElementById('coDivision');

    var DIVISIONS = { Dhaka: 'Dhaka', Chattogram: 'Chattogram', Sylhet: 'Sylhet', Khulna: 'Khulna',
                      Rajshahi: 'Rajshahi', Barishal: 'Barishal', Rangpur: 'Rangpur', Mymensingh: 'Mymensingh',
                      Cumilla: 'Chattogram', Bogura: 'Rajshahi' };

    function updateArea(selectedCity) {
      if (division && DIVISIONS[selectedCity]) division.value = DIVISIONS[selectedCity];
      var isDhaka = selectedCity === 'Dhaka';
      var inside = isDhaka && (freeOver > 0 && payable >= freeOver) ? 0 : insideFee;
      var outside = outsideFee;

      if (feeInside) feeInside.textContent = inside === 0 ? 'FREE' : money(inside);
      if (feeOutside) feeOutside.textContent = money(outside);

      var radios = document.querySelectorAll('input[name="deliveryArea"]');
      var val = radios.length ? radios[0].checked ? 'inside' : 'outside' : (isDhaka ? 'inside' : 'outside');
      if (!isDhaka) { areaOutside.querySelector('input').checked = true; val = 'outside'; }
      else { areaInside.querySelector('input').checked = true; val = 'inside'; }

      render(val === 'inside' ? inside : outside, val === 'inside' ? '(Inside city)' : '(Outside city)');
    }

    function render(fee, label) {
      if (sumDel) sumDel.textContent = fee === 0 ? 'FREE' : money(fee);
      if (sumTotal) sumTotal.textContent = money(totalBase + fee);
      if (areaLbl) areaLbl.textContent = label;
    }

    function paySelect(input) {
      document.querySelectorAll('.radio-card input[name="payment_method"]').forEach(function (i) {
        i.closest('.radio-card').classList.toggle('sel', i === input);
      });
    }
    window.paySelect = paySelect;

    if (areaInside) areaInside.addEventListener('click', function (e) {
      if (e.target.tagName === 'INPUT') { render(feeInside.textContent === 'FREE' ? 0 : insideFee, '(Inside city)'); }
    });
    if (areaOutside) areaOutside.addEventListener('click', function (e) {
      if (e.target.tagName === 'INPUT') render(outsideFee, '(Outside city)');
    });

    if (city) updateArea(city.value);
  });
</script>
@endpush
