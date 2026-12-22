@extends('layouts.admin')
@section('title', 'New Supplier Bill — Universe Tech Admin')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/supplychain.css') }}">
@endpush

@section('content')
  <a class="back-link" href="{{ $selectedPo ? route('admin.inventory.purchase-orders.show', $selectedPo['po']->id) : route('admin.supplychain.bills') }}">
    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M15 5l-7 7 7 7"/></svg>
    Back to {{ $selectedPo ? $selectedPo['po']->po_no : 'Supplier Bills' }}
  </a>

  <div class="db-page-head">
    <div>
      <h1>New Supplier Bill</h1>
      <p>Record the supplier's invoice — it increases what you owe them and shows up in the supplier ledger, due list and ageing.</p>
    </div>
  </div>

  <form method="post" action="{{ route('admin.supplychain.bills.store') }}" data-sc-bill-form>
    @csrf
    <div class="sc-form-grid">
      <div class="sc-stack">
        <section class="db-panel">
          <div class="db-panel-head"><h2>Bill details</h2></div>
          <div class="db-panel-body sc-stack">
            <label>Supplier *
              <select class="select" name="supplier_id" required data-sc-supplier style="margin-top:4px;">
                <option value="">— Choose supplier —</option>
                @foreach ($suppliers as $s)
                  <option value="{{ $s->id }}" data-terms="{{ (int) $s->payment_terms_days }}" @selected((int) old('supplier_id', $selectedSupplierId) === (int) $s->id)>{{ $s->name }}@if (! $s->is_active) (inactive)@endif{{ $s->payment_terms_days > 0 ? ' · Net '.$s->payment_terms_days : '' }}</option>
                @endforeach
              </select>
            </label>

            <label>Purchase order (bills goods already received)
              <select class="select" name="purchase_order_id" data-sc-po style="margin-top:4px;">
                <option value="">— No purchase order · direct bill —</option>
                @foreach ($poOptions as $row)
                  @php $optPo = $row['po']; @endphp
                  <option value="{{ $optPo->id }}" data-supplier="{{ $optPo->supplier_id }}" data-unbilled="{{ number_format($row['unbilled'], 2, '.', '') }}" data-received="{{ number_format($row['received'], 2, '.', '') }}" @selected((int) old('purchase_order_id', $selectedPo['po']->id ?? 0) === (int) $optPo->id)>
                    {{ $optPo->po_no }} — {{ $optPo->supplier?->name }} · unbilled {{ \App\Support\ProductCard::money($row['unbilled']) }} of {{ \App\Support\ProductCard::money($row['received']) }} received
                  </option>
                @endforeach
              </select>
              <span class="sc-hint" data-sc-po-hint>
                @if ($selectedPo)
                  {{ $selectedPo['po']->po_no }} has {{ \App\Support\ProductCard::money($selectedPo['unbilled']) }} of received goods still unbilled — that amount is filled in below.
                @else
                  Pick a purchase order to bill what has already been received and booked (Dr Inventory / Cr Accounts Payable). Leave it empty for a direct bill — the bill then posts its own voucher.
                @endif
              </span>
            </label>

            <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:10px;">
              <label>Bill no
                <input class="input" type="text" name="bill_no" maxlength="40" value="{{ old('bill_no') }}" placeholder="Auto — SB-{{ \App\Support\Clock::now()->year }}-00001" style="margin-top:4px;">
              </label>
              <label>Bill date *
                <input class="input" type="date" name="bill_date" required value="{{ old('bill_date', $today) }}" data-sc-bill-date style="margin-top:4px;">
              </label>
              <label>Due date
                <input class="input" type="date" name="due_date" value="{{ old('due_date') }}" style="margin-top:4px;">
              </label>
            </div>
            <span class="sc-hint" style="margin-top:-6px;">Leave the due date blank to use the supplier's payment terms (bill date + credit days). Bill no is auto-numbered when left blank.</span>

            <label>Amount ({{ \App\Support\Money::symbol() }}) *
              <input class="input" type="number" name="amount" min="0.01" step="0.01" required value="{{ old('amount', $selectedPo ? number_format($selectedPo['unbilled'], 2, '.', '') : '') }}" data-sc-amount style="margin-top:4px;">
              <span class="sc-hint">PO-linked bills can be up to the unbilled received value. For a direct bill this is the supplier's invoice amount.</span>
            </label>

            <label>Note
              <input class="input" type="text" name="note" maxlength="300" value="{{ old('note') }}" placeholder="Supplier invoice reference, delivery note…" style="margin-top:4px;">
            </label>
          </div>
        </section>
      </div>

      <div class="sc-stack">
        <section class="db-panel">
          <div class="db-panel-head"><h2>What happens when you save</h2></div>
          <div class="db-panel-body">
            <ul class="sc-rule-list">
              <li><b>PO-linked bill</b> — bills goods already received: the receipt voucher already posted <b>Dr Inventory / Cr Accounts Payable (supplier)</b>, so no new voucher is needed. The supplier's due goes up and the PO shows the bill on its page.</li>
              <li><b>Direct bill</b> — no purchase order: posts a journal voucher <b>Dr Inventory / Cr Accounts Payable (supplier)</b> for the amount.</li>
              <li>The supplier's balance becomes <b>opening + bills − payments</b>; the bill's due date feeds the ageing report (Current · 1–30 · 31–60 · 61–90 · 90+).</li>
              <li>Pay it from <b>Supplier Payments</b> (or the bill's Record Payment button) — that posts <b>Dr Accounts Payable (supplier) / Cr Cash or Bank</b>.</li>
            </ul>
            <button class="btn btn-orange btn-block" type="submit" style="margin-top:14px;">Save Bill</button>
          </div>
        </section>
        <section class="db-panel">
          <div class="db-panel-head"><h2>Unbilled purchase orders</h2></div>
          <div class="db-panel-body">
            @if ($poOptions->isEmpty())
              <p class="sc-hint" style="margin:0;">No received purchase order is waiting to be billed. Receive goods on a purchase order first, or record a direct bill.</p>
            @else
              <ul class="sc-rule-list" style="list-style:none;padding-left:0;">
                @foreach ($poOptions as $row)
                  <li style="margin-bottom:6px;">
                    <a href="{{ route('admin.supplychain.bills.create', ['po' => $row['po']->id]) }}"><b class="sc-mono">{{ $row['po']->po_no }}</b></a>
                    <span class="sc-muted">· {{ $row['po']->supplier?->name }}</span>
                    <span class="sc-sub">Unbilled {{ \App\Support\ProductCard::money($row['unbilled']) }} of {{ \App\Support\ProductCard::money($row['received']) }} received</span>
                  </li>
                @endforeach
              </ul>
            @endif
          </div>
        </section>
      </div>
    </div>
  </form>
@endsection

@push('scripts')
<script>
(function () {
  var form = document.querySelector('[data-sc-bill-form]');
  if (!form) return;
  var supplierSel = form.querySelector('[data-sc-supplier]');
  var poSel = form.querySelector('[data-sc-po]');
  var amount = form.querySelector('[data-sc-amount]');
  var hint = form.querySelector('[data-sc-po-hint]');
  var defaultHint = hint ? hint.textContent.trim() : '';
  var poOptions = Array.prototype.slice.call(poSel.querySelectorAll('option[data-supplier]'));

  function syncPo() {
    var sid = supplierSel.value;
    poOptions.forEach(function (o) {
      var show = sid !== '' && o.getAttribute('data-supplier') === sid;
      o.hidden = !show;
      o.disabled = !show;
    });
    var cur = poSel.selectedOptions[0];
    if (cur && cur.value !== '' && (cur.disabled || cur.hidden)) poSel.value = '';
  }

  function poChanged() {
    var opt = poSel.selectedOptions[0];
    if (opt && opt.value !== '') {
      supplierSel.value = opt.getAttribute('data-supplier');
      syncPo();
      amount.value = opt.getAttribute('data-unbilled');
      if (hint) hint.textContent = opt.textContent.trim().replace(/\s+/g, ' ') + ' — amount filled with the unbilled received value.';
    } else if (hint) {
      hint.textContent = defaultHint;
    }
  }

  supplierSel.addEventListener('change', function () { syncPo(); if (poSel.value === '') poChanged(); });
  poSel.addEventListener('change', poChanged);
  syncPo();
  if (poSel.value !== '' && !amount.value) poChanged();
})();
</script>
@endpush
