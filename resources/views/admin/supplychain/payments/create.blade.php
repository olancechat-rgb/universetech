@extends('layouts.admin')
@section('title', 'Record Supplier Payment — Universe Tech Admin')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/supplychain.css') }}">
@endpush

@section('content')
  @php
    $selectedBill = $selectedBillId ? $openBills->firstWhere('id', $selectedBillId) : null;
    $amountDefault = old('amount', $selectedBill ? number_format($selectedBill->dueAmount(), 2, '.', '') : '');
  @endphp

  <a class="back-link" href="{{ $selectedSupplierId ? route('admin.supplychain.suppliers.show', ['supplier' => $selectedSupplierId, 'tab' => 'payments']) : route('admin.supplychain.payments') }}">
    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M15 5l-7 7 7 7"/></svg>
    Back to {{ $selectedSupplierId ? 'Supplier Payments' : 'Supplier Payments' }}
  </a>

  <div class="db-page-head">
    <div>
      <h1>Record Supplier Payment</h1>
      <p>Pay a supplier bill, or pay an advance without a bill. Saving posts <b>Dr Accounts Payable (supplier) / Cr Cash or Bank</b>.</p>
    </div>
  </div>

  <form method="post" action="{{ route('admin.supplychain.payments.store') }}" data-sc-pay-form>
    @csrf
    <div class="sc-form-grid">
      <div class="sc-stack">
        <section class="db-panel">
          <div class="db-panel-head"><h2>Payment details</h2></div>
          <div class="db-panel-body sc-stack">
            <label>Supplier *
              <select class="select" name="supplier_id" required data-sc-supplier style="margin-top:4px;">
                <option value="">— Choose supplier —</option>
                @foreach ($suppliers as $s)
                  <option value="{{ $s->id }}" @selected((int) old('supplier_id', $selectedSupplierId) === (int) $s->id)>{{ $s->name }}@if (! $s->is_active) (inactive)@endif</option>
                @endforeach
              </select>
            </label>

            <label>Pay against bill
              <select class="select" name="supplier_bill_id" data-sc-bill style="margin-top:4px;">
                <option value="">— Advance · no bill (reduces the supplier balance) —</option>
                @foreach ($openBills as $b)
                  <option value="{{ $b->id }}" data-supplier="{{ $b->supplier_id }}" data-due="{{ number_format($b->dueAmount(), 2, '.', '') }}" @selected((int) old('supplier_bill_id', $selectedBillId) === (int) $b->id)>
                    {{ $b->bill_no }} — {{ $b->supplier?->name }} · due {{ \App\Support\ProductCard::money($b->dueAmount()) }}@if ($b->due_date) · due date {{ $b->due_date->format('d M Y') }}@endif
                  </option>
                @endforeach
              </select>
              <span class="sc-hint" data-sc-bill-hint>Pick a bill to pay it off (or part of it) — the amount fills with the bill's due. Leave it as Advance for money paid before any bill exists.</span>
            </label>

            <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;">
              <label>Date *
                <input class="input" type="date" name="date" required value="{{ old('date', $today) }}" style="margin-top:4px;">
              </label>
              <label>Amount ({{ \App\Support\Money::symbol() }}) *
                <input class="input" type="number" name="amount" min="0.01" step="0.01" required value="{{ $amountDefault }}" data-sc-amount style="margin-top:4px;">
              </label>
            </div>

            <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;">
              <label>Method *
                <select class="select" name="method" required style="margin-top:4px;">
                  @foreach ($methods as $key => $label)
                    <option value="{{ $key }}" @selected(old('method', 'cash') === $key)>{{ $label }}@if (in_array($key, ['cash'], true)) — Cash in Hand @else — Bank @endif</option>
                  @endforeach
                </select>
              </label>
              <label>Reference
                <input class="input" type="text" name="reference" maxlength="80" value="{{ old('reference') }}" placeholder="Txn ID, cheque no, receipt…" style="margin-top:4px;">
              </label>
            </div>

            <label>Note
              <input class="input" type="text" name="note" maxlength="300" value="{{ old('note') }}" placeholder="Optional note for this payment" style="margin-top:4px;">
            </label>
          </div>
        </section>
      </div>

      <div class="sc-stack">
        <section class="db-panel">
          <div class="db-panel-head"><h2>When you save</h2></div>
          <div class="db-panel-body">
            <ul class="sc-rule-list">
              <li>A <b>payment voucher</b> is posted: Dr Accounts Payable (supplier) · Cr Cash in Hand for <i>Cash</i>, or Cr Bank for bank / bKash / Nagad / cheque.</li>
              <li>If a bill was chosen: its <b>paid amount</b> goes up, status becomes <i>Partially paid</i> or <i>Paid</i>, and a linked purchase order's paid amount updates too.</li>
              <li>The supplier ledger shows it instantly and the balance due goes down.</li>
              <li>Mistakes are fixed by <b>Voiding</b> the payment — the voucher is reversed and the bill / PO go back to their previous state.</li>
            </ul>
            <button class="btn btn-orange btn-block" type="submit" style="margin-top:14px;">Save Payment</button>
          </div>
        </section>
        <section class="db-panel">
          <div class="db-panel-head"><h2>Open bills</h2></div>
          <div class="db-panel-body">
            @if ($openBills->isEmpty())
              <p class="sc-hint" style="margin:0;">No open bills right now — payments you record are treated as advances.</p>
            @else
              <div class="db-table-wrap">
                <table class="sc-table">
                  <thead><tr><th>Bill</th><th>Supplier</th><th class="r">Due</th></tr></thead>
                  <tbody>
                    @foreach ($openBills->take(12) as $b)
                      <tr>
                        <td><a class="sc-mono" href="{{ route('admin.supplychain.payments.create', ['supplier_id' => $b->supplier_id, 'bill_id' => $b->id]) }}">{{ $b->bill_no }}</a></td>
                        <td>{{ $b->supplier?->name }}</td>
                        <td class="r sc-due">{{ \App\Support\ProductCard::money($b->dueAmount()) }}</td>
                      </tr>
                    @endforeach
                  </tbody>
                </table>
              </div>
              @if ($openBills->count() > 12)
                <p class="sc-hint" style="margin:8px 0 0;">+{{ $openBills->count() - 12 }} more open bills — pick the supplier above and choose from the bill list.</p>
              @endif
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
  var form = document.querySelector('[data-sc-pay-form]');
  if (!form) return;
  var supplierSel = form.querySelector('[data-sc-supplier]');
  var billSel = form.querySelector('[data-sc-bill]');
  var amount = form.querySelector('[data-sc-amount]');
  var billHint = form.querySelector('[data-sc-bill-hint]');
  var defaultHint = billHint ? billHint.textContent.trim() : '';
  var billOptions = Array.prototype.slice.call(billSel.querySelectorAll('option[data-supplier]'));

  function syncBills() {
    var sid = supplierSel.value;
    billOptions.forEach(function (o) {
      var show = sid !== '' && o.getAttribute('data-supplier') === sid;
      o.hidden = !show;
      o.disabled = !show;
    });
    var cur = billSel.selectedOptions[0];
    if (cur && cur.value !== '' && (cur.disabled || cur.hidden)) billSel.value = '';
  }

  function billChanged() {
    var opt = billSel.selectedOptions[0];
    if (opt && opt.value !== '') {
      supplierSel.value = opt.getAttribute('data-supplier');
      syncBills();
      var due = opt.getAttribute('data-due');
      if (due !== null && due !== '') { amount.value = due; amount.max = due; }
      if (billHint) billHint.textContent = 'Paying ' + opt.textContent.trim().replace(/\s+/g, ' ') + ' — amount filled with the due; reduce it for a part payment.';
    } else {
      amount.removeAttribute('max');
      if (billHint) billHint.textContent = defaultHint;
    }
  }

  supplierSel.addEventListener('change', function () { syncBills(); billChanged(); });
  billSel.addEventListener('change', billChanged);
  syncBills();
  billChanged();
})();
</script>
@endpush
