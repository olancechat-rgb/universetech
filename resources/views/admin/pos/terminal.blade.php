@extends('layouts.pos')
@section('title', 'POS Terminal — Universe Tech')

@section('content')
<div class="pos-terminal" id="posTerminal">

  {{-- LEFT: search + categories + product grid --}}
  <section class="pos-left">
    <div class="pos-search-wrap">
      <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
      <input id="posSearch" class="input pos-search" type="search" placeholder="Search by name, model, SKU or scan a barcode…" autocomplete="off" autocapitalize="off" spellcheck="false" autofocus>
      <span class="pos-search-key">Enter ↵ add</span>
    </div>
    <div class="pos-cats" id="posCats">
      <button type="button" class="pos-cat active" data-cat="">All Products</button>
      @foreach ($categories as $c)
        <button type="button" class="pos-cat" data-cat="{{ $c['id'] }}">{{ $c['name'] }} <span>{{ $c['count'] }}</span></button>
      @endforeach
    </div>
    <div class="pos-grid-meta" id="posGridMeta"></div>
    <div class="pos-grid" id="posGrid"></div>
  </section>

  {{-- RIGHT: cart + customer + discount + totals + tenders --}}
  <section class="pos-right">
    <div class="pos-cart-head">
      <h2>Current Sale</h2>
      <div class="pos-cart-head-actions">
        <button type="button" class="pos-mini-btn" id="posHeldBtn">Held <span id="posHeldCount">0</span></button>
        <button type="button" class="pos-mini-btn" id="posClearBtn">Clear</button>
      </div>
    </div>

    <div class="pos-cart-scroll">
      <div class="pos-cart" id="posCart"></div>
      <div class="pos-cart-empty" id="posCartEmpty">Cart is empty — search or tap a product to add it.</div>

      <div class="pos-cust">
        <div class="pos-cust-top">
          <span class="pos-section-label">Customer</span>
          <span class="pos-cust-mode" id="posCustMode">Walk-in Customer</span>
          <button type="button" class="pos-link-btn" id="posCustReset">Reset</button>
        </div>
        <div class="pos-cust-search">
          <input class="input" type="search" id="posCustSearch" placeholder="Find saved customer — phone, email or name…" autocomplete="off">
          <div class="pos-cust-results" id="posCustResults" hidden></div>
        </div>
        <input type="hidden" id="posCustId" value="">
        <div class="pos-cust-grid">
          <input class="input" type="text" id="posCustName" placeholder="Customer name (optional)" maxlength="120" autocomplete="off">
          <input class="input" type="text" id="posCustPhone" placeholder="Phone" maxlength="30" autocomplete="off">
          <input class="input" type="email" id="posCustEmail" placeholder="Email (optional)" maxlength="120" autocomplete="off">
        </div>
      </div>

      <div class="pos-disc pos-staff">
        <span class="pos-section-label">Sold by (sales staff)</span>
        <select class="select" id="posSoldBy">
          <option value="">— No sales staff (no commission) —</option>
          @foreach ($boot['staff'] as $st)
            <option value="{{ $st['id'] }}" @selected((int) $boot['soldByDefault'] === (int) $st['id'])>{{ $st['name'] }}@if (! empty($st['code'])) · {{ $st['code'] }}@endif</option>
          @endforeach
        </select>
        <div class="pos-disc-hint" id="posSoldByHint">
          @if (count($boot['staff']))
            Staff commission is calculated from this pick and pulled into the staff member’s payroll.
          @else
            No sales staff yet — tick “Sales staff” on an employee in HR → Employees to credit POS commission.
          @endif
        </div>
      </div>

      <div class="pos-disc">
        <span class="pos-section-label">Discount</span>
        <div class="pos-disc-row">
          <input class="input" type="number" id="posDiscValue" min="0" step="0.01" placeholder="0" autocomplete="off">
          <select class="select" id="posDiscType">
            <option value="fixed">৳ Fixed</option>
            <option value="percent">% Percent</option>
          </select>
        </div>
        <div class="pos-disc-hint" id="posDiscHint">Max discount {{ rtrim(rtrim(number_format($boot['discountMaxPercent'], 2, '.', ''), '0'), '.') }}% of the bill</div>
      </div>

      <label class="pos-note-field">
        <span class="pos-section-label">Note</span>
        <input class="input" type="text" id="posNote" maxlength="500" placeholder="Note on this sale (optional)" autocomplete="off">
      </label>
    </div>

    <div class="pos-bottom">
      <div class="pos-totals">
        <div class="pos-total-row"><span>Subtotal</span><b id="posSubtotal">—</b></div>
        <div class="pos-total-row discount"><span>Discount</span><b id="posDiscount">—</b></div>
        <div class="pos-total-row grand"><span>Total</span><b id="posTotal">—</b></div>
      </div>

      <div class="pos-tender-head">
        <span class="pos-section-label">Payment</span>
        <div class="pos-tender-add">
          <button type="button" class="pos-pay-chip cash" data-add-tender="cash">+ Cash</button>
          <button type="button" class="pos-pay-chip bkash" data-add-tender="bkash">+ bKash</button>
          <button type="button" class="pos-pay-chip card" data-add-tender="card">+ Card</button>
          <button type="button" class="pos-pay-chip bank" data-add-tender="bank">+ Bank</button>
        </div>
      </div>
      <div class="pos-tenders" id="posTenders"></div>
      <div class="pos-tender-empty" id="posTenderEmpty">No payment added yet — tap <b>+ Cash</b> to take the exact amount, or split between several methods.</div>

      <div class="pos-change" id="posChangeBox">
        <span id="posChangeLabel">Change due</span>
        <b id="posChangeDue">—</b>
      </div>

      <div class="pos-actions">
        <button type="button" class="btn btn-ghost" id="posHoldBtn">Hold</button>
        <button type="button" class="btn pos-btn-primary pos-btn-complete" id="posCompleteBtn">Complete Sale <span>F9</span></button>
      </div>
    </div>
  </section>
</div>

{{-- Sale complete panel --}}
<div class="pos-modal" id="posSuccessModal" hidden>
  <div class="pos-modal-card pos-success-card">
    <div class="pos-success-ico">✓</div>
    <h3>Sale complete</h3>
    <div class="pos-success-orderno" id="posSuccessOrderNo">—</div>
    <div class="pos-success-grid">
      <div><span>Total</span><b id="posSuccessTotal">—</b></div>
      <div class="change"><span>Change due</span><b id="posSuccessChange">—</b></div>
    </div>
    <div class="pos-modal-actions pos-success-actions">
      <button type="button" class="btn btn-ghost" id="posSuccessSaleLink">View Sale</button>
      <button type="button" class="btn pos-btn-primary" id="posSuccessPrint">Print Receipt</button>
      <button type="button" class="btn pos-btn-dark" id="posSuccessNew">New Sale</button>
    </div>
  </div>
</div>

{{-- Held sales modal --}}
<div class="pos-modal" id="posHeldModal" hidden>
  <div class="pos-modal-card">
    <div class="pos-modal-head">
      <h3>Held Sales</h3>
      <button type="button" class="pos-modal-x" data-close="posHeldModal" aria-label="Close">✕</button>
    </div>
    <div class="pos-modal-body">
      <div id="posHoldsList" class="pos-holds-list"></div>
      <div class="pos-holds-empty" id="posHoldsEmpty">No held sales for this warehouse.</div>
    </div>
  </div>
</div>

{{-- Hold label modal --}}
<div class="pos-modal" id="posHoldLabelModal" hidden>
  <div class="pos-modal-card pos-modal-sm">
    <div class="pos-modal-head">
      <h3>Hold this sale</h3>
      <button type="button" class="pos-modal-x" data-close="posHoldLabelModal" aria-label="Close">✕</button>
    </div>
    <div class="pos-modal-body">
      <label class="pos-field"><span>Label (so you can find it later)</span>
        <input class="input" type="text" id="posHoldLabel" maxlength="60" placeholder="e.g. Rafiq bhai — Laptop" autocomplete="off">
      </label>
      <div class="pos-modal-actions">
        <button type="button" class="btn btn-ghost" data-close="posHoldLabelModal">Cancel</button>
        <button type="button" class="btn pos-btn-primary" id="posHoldConfirm">Hold Sale</button>
      </div>
    </div>
  </div>
</div>

<div class="pos-toast" id="posToast" hidden></div>
@endsection

@push('scripts')
<script>
  window.UT = window.UT || {};
  window.UT.currency = @json($boot['currency']);
  window.POS_BOOT = @json($boot);
</script>
<script src="{{ asset('js/money.js') }}"></script>
<script src="{{ asset('js/placeholder.js') }}"></script>
<script src="{{ asset('js/pos.js') }}"></script>
@endpush
