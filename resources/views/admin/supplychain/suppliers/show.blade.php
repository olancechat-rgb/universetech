@extends('layouts.admin')
@section('title', $supplier->name.' — Supplier 360 — Universe Tech Admin')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/supplychain.css') }}">
@endpush

@section('content')
  <a class="back-link" href="{{ route('admin.supplychain.suppliers') }}">
    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M15 5l-7 7 7 7"/></svg>
    Back to Supplier Directory
  </a>

  <div class="db-page-head">
    <div>
      <h1>{{ $supplier->name }} <span class="pill {{ $supplier->is_active ? 'success' : 'muted' }}" style="vertical-align:middle;">{{ $supplier->is_active ? 'Active' : 'Inactive' }}</span></h1>
      <p>{{ collect([$supplier->contact_person, $supplier->phone, $supplier->email])->filter()->implode(' · ') ?: 'No contact details yet' }}@if ($supplier->country || $supplier->address) · {{ collect([$supplier->country, $supplier->address])->filter()->implode(', ') }}@endif</p>
    </div>
    <div class="sc-head-actions">
      <a class="btn btn-ghost btn-sm" href="{{ route('admin.supplychain.suppliers.edit', $supplier) }}">Edit Supplier</a>
      <a class="btn btn-ghost btn-sm" href="{{ route('admin.supplychain.bills.create', ['supplier_id' => $supplier->id]) }}">+ New Bill</a>
      <a class="btn btn-orange btn-sm" href="{{ route('admin.supplychain.payments.create', ['supplier_id' => $supplier->id]) }}">Record Payment</a>
    </div>
  </div>

  <div class="sc-facts">
    <div class="sc-fact"><span class="k">Opening balance</span><span class="v">{{ \App\Support\ProductCard::money($summary['opening']) }}</span><span class="s">before bills in this system</span></div>
    <div class="sc-fact"><span class="k">Total billed</span><span class="v blue">{{ \App\Support\ProductCard::money($summary['billed']) }}</span><span class="s">{{ $summary['bills'] }} {{ \Illuminate\Support\Str::plural('bill', $summary['bills']) }} · {{ $supplier->termsLabel() }}</span></div>
    <div class="sc-fact"><span class="k">Total paid</span><span class="v green">{{ \App\Support\ProductCard::money($summary['paid']) }}</span><span class="s">{{ $summary['last_payment_date'] ? 'last '.\Illuminate\Support\Carbon::parse($summary['last_payment_date'])->format('d M Y') : 'no payments yet' }}</span></div>
    <div class="sc-fact"><span class="k">Balance due</span><span class="v {{ $summary['balance'] > 0.004 ? 'red' : 'green' }}">{{ \App\Support\ProductCard::money(max(0, $summary['balance'])) }}</span><span class="s">{{ $summary['balance'] < -0.004 ? 'Advance '.\App\Support\ProductCard::money(-$summary['balance']) : $summary['open_bills'].' open '.\Illuminate\Support\Str::plural('bill', $summary['open_bills']) }}</span></div>
    <div class="sc-fact"><span class="k">Overdue</span><span class="v {{ $summary['overdue'] > 0.004 ? 'red' : 'green' }}">{{ \App\Support\ProductCard::money($summary['overdue']) }}</span><span class="s">{{ $summary['overdue'] > 0.004 ? 'past the due date' : 'nothing overdue' }}</span></div>
    <div class="sc-fact"><span class="k">Advance with supplier</span><span class="v">{{ \App\Support\ProductCard::money($summary['advance']) }}</span><span class="s">paid before billing</span></div>
  </div>

  <div class="sc-tabs">
    <a class="sc-tab {{ $tab === 'ledger' ? 'active' : '' }}" href="{{ route('admin.supplychain.suppliers.show', ['supplier' => $supplier, 'tab' => 'ledger']) }}">Ledger</a>
    <a class="sc-tab {{ $tab === 'bills' ? 'active' : '' }}" href="{{ route('admin.supplychain.suppliers.show', ['supplier' => $supplier, 'tab' => 'bills']) }}">Bills <span class="n">{{ $counts['bills'] }}</span></a>
    <a class="sc-tab {{ $tab === 'payments' ? 'active' : '' }}" href="{{ route('admin.supplychain.suppliers.show', ['supplier' => $supplier, 'tab' => 'payments']) }}">Payments <span class="n">{{ $counts['payments'] }}</span></a>
    <a class="sc-tab {{ $tab === 'products' ? 'active' : '' }}" href="{{ route('admin.supplychain.suppliers.show', ['supplier' => $supplier, 'tab' => 'products']) }}">Products &amp; Prices <span class="n">{{ $counts['products'] }}</span></a>
    <a class="sc-tab {{ $tab === 'orders' ? 'active' : '' }}" href="{{ route('admin.supplychain.suppliers.show', ['supplier' => $supplier, 'tab' => 'orders']) }}">Purchase Orders <span class="n">{{ $counts['orders'] }}</span></a>
  </div>

  {{-- ============================================================ LEDGER --}}
  @if ($tab === 'ledger')
    <section class="db-panel">
      <div class="db-panel-head">
        <h2>Supplier Ledger</h2>
        <span class="pill muted">Opening + bills − payments = balance</span>
      </div>
      <form class="filter-row" method="get" action="{{ route('admin.supplychain.suppliers.show', $supplier) }}">
        <input type="hidden" name="tab" value="ledger">
        <label style="display:flex;align-items:center;gap:6px;font-size:12.5px;color:#4b5563;">From <input class="input" type="date" name="from" value="{{ $from }}"></label>
        <label style="display:flex;align-items:center;gap:6px;font-size:12.5px;color:#4b5563;">To <input class="input" type="date" name="to" value="{{ $to }}"></label>
        <button class="btn btn-sm" type="submit">Apply</button>
        @if ($from || $to)
          <a class="btn btn-ghost btn-sm" href="{{ route('admin.supplychain.suppliers.show', ['supplier' => $supplier, 'tab' => 'ledger']) }}">Full statement</a>
        @endif
      </form>
      <div class="db-table-wrap">
        <table class="sc-table">
          <thead>
            <tr>
              <th>Date</th>
              <th>Description</th>
              <th>Reference</th>
              <th>Due date</th>
              <th class="r">Bill (+)</th>
              <th class="r">Paid (−)</th>
              <th class="r">Balance</th>
            </tr>
          </thead>
          <tbody>
            @foreach ($ledgerData['rows'] as $row)
              <tr class="{{ $row['type'] === 'opening' ? 'opening-row' : '' }}">
                <td>{{ $row['date'] ? \Illuminate\Support\Carbon::parse($row['date'])->format('d M Y') : '—' }}</td>
                <td>
                  {{ $row['title'] }}
                  @if ($row['status_label'])<span class="pill {{ $row['status_class'] }}" style="margin-left:4px;">{{ $row['status_label'] }}</span>@endif
                </td>
                <td>{{ $row['reference'] ?? '—' }}</td>
                <td>{{ $row['due_date'] ? \Illuminate\Support\Carbon::parse($row['due_date'])->format('d M Y') : '—' }}</td>
                <td class="r">{{ $row['bill'] > 0 ? '+ '.\App\Support\ProductCard::money($row['bill']) : '—' }}</td>
                <td class="r">{{ $row['paid'] > 0 ? '− '.\App\Support\ProductCard::money($row['paid']) : '—' }}</td>
                <td class="r">
                  <b>{{ \App\Support\ProductCard::money($row['balance']) }}</b>
                  @if ($row['balance'] < -0.004)<span class="sc-sub">advance</span>@endif
                </td>
              </tr>
            @endforeach
            <tr class="closing-row">
              <td colspan="4">Closing balance</td>
              <td class="r">+ {{ \App\Support\ProductCard::money($ledgerData['totals']['bills']) }}</td>
              <td class="r">− {{ \App\Support\ProductCard::money($ledgerData['totals']['payments']) }}</td>
              <td class="r">{{ \App\Support\ProductCard::money($ledgerData['closing']) }}</td>
            </tr>
          </tbody>
        </table>
      </div>
      <p class="sc-note" style="padding-bottom:12px;">A positive balance is what you owe the supplier; a negative balance is an advance you have with them. Bills and payments here are the same documents that post vouchers to Accounts (Accounts Payable → supplier party).</p>
    </section>

  {{-- ============================================================ BILLS --}}
  @elseif ($tab === 'bills')
    <section class="db-panel">
      <div class="db-panel-head">
        <h2>Bills</h2>
        <a class="btn btn-orange btn-sm" href="{{ route('admin.supplychain.bills.create', ['supplier_id' => $supplier->id]) }}">+ New Bill</a>
      </div>
      <div class="db-table-wrap">
        <table class="db-table">
          <thead>
            <tr>
              <th>Bill</th>
              <th>Purchase order</th>
              <th>Bill date</th>
              <th>Due date</th>
              <th class="num">Amount</th>
              <th class="num">Paid</th>
              <th class="num">Due</th>
              <th>Status</th>
              <th></th>
            </tr>
          </thead>
          <tbody>
            @forelse ($bills as $bill)
              <tr>
                <td>
                  <b class="sc-mono">{{ $bill->bill_no }}</b>
                  @if ($bill->note)<span class="sc-sub">{{ \Illuminate\Support\Str::limit($bill->note, 44) }}</span>@endif
                </td>
                <td>
                  @if ($bill->purchase_order_id)
                    <a href="{{ route('admin.inventory.purchase-orders.show', $bill->purchase_order_id) }}" class="sc-mono">{{ $bill->purchaseOrder?->po_no ?? '#'.$bill->purchase_order_id }}</a>
                  @else
                    <span class="sc-muted">Direct bill</span>
                  @endif
                </td>
                <td>{{ $bill->bill_date?->format('d M Y') }}</td>
                <td>
                  {{ $bill->due_date?->format('d M Y') ?? '—' }}
                  @if ($bill->isOverdue())<span class="sc-sub" style="color:#b42318;">{{ $bill->daysOverdue() }} {{ \Illuminate\Support\Str::plural('day', $bill->daysOverdue()) }} overdue</span>@endif
                </td>
                <td class="num">{{ \App\Support\ProductCard::money($bill->amount) }}</td>
                <td class="num">{{ \App\Support\ProductCard::money($bill->paid_amount) }}</td>
                <td class="num"><b class="{{ $bill->dueAmount() > 0 ? 'sc-due' : 'sc-ok' }}">{{ \App\Support\ProductCard::money($bill->dueAmount()) }}</b></td>
                <td><span class="pill {{ $bill->statusClass() }}">{{ $bill->statusLabel() }}</span></td>
                <td>
                  <div class="sc-actions">
                    @if ($bill->dueAmount() > 0)
                      <a class="btn btn-ghost btn-sm" href="{{ route('admin.supplychain.payments.create', ['supplier_id' => $supplier->id, 'bill_id' => $bill->id]) }}">Record Payment</a>
                    @endif
                    @if ($bill->payments_count === 0)
                      <form method="post" action="{{ route('admin.supplychain.bills.destroy', $bill) }}" onsubmit='return confirm({{ \Illuminate\Support\Js::from('Delete bill '.$bill->bill_no.'? '.( $bill->purchase_order_id ? 'The received goods stay booked — you can bill them again.' : 'Its journal voucher will be reversed.')) }})'>
                        @csrf
                        <button class="btn btn-ghost btn-sm" type="submit">Delete</button>
                      </form>
                    @endif
                  </div>
                </td>
              </tr>
            @empty
              <tr><td colspan="9" class="sc-empty">No bills yet — record a supplier bill when goods arrive (or from a received purchase order).</td></tr>
            @endforelse
          </tbody>
        </table>
      </div>
      @include('partials.pagination', ['paginator' => $bills])
    </section>

  {{-- ============================================================ PAYMENTS --}}
  @elseif ($tab === 'payments')
    <section class="db-panel">
      <div class="db-panel-head">
        <h2>Payments</h2>
        <a class="btn btn-orange btn-sm" href="{{ route('admin.supplychain.payments.create', ['supplier_id' => $supplier->id]) }}">Record Payment</a>
      </div>
      <div class="db-table-wrap">
        <table class="db-table">
          <thead>
            <tr>
              <th>Payment</th>
              <th>Date</th>
              <th>Bill</th>
              <th>Method</th>
              <th>Reference</th>
              <th class="num">Amount</th>
              <th>Voucher</th>
              <th></th>
            </tr>
          </thead>
          <tbody>
            @forelse ($payments as $payment)
              <tr class="{{ $payment->isVoid() ? 'sc-dim' : '' }}">
                <td>
                  <b class="sc-mono">{{ $payment->payment_no }}</b>
                  @if ($payment->isVoid())<span class="pill danger" style="margin-left:4px;">Void</span>@endif
                </td>
                <td>{{ $payment->date?->format('d M Y') }}</td>
                <td>
                  @if ($payment->bill)
                    <span class="sc-mono">{{ $payment->bill->bill_no }}</span>
                  @else
                    <span class="sc-muted">Advance</span>
                  @endif
                </td>
                <td>{{ $payment->methodLabel() }}</td>
                <td>{{ $payment->reference ?: '—' }}</td>
                <td class="num">{{ \App\Support\ProductCard::money($payment->amount) }}</td>
                <td>
                  @if ($payment->voucher)
                    <a href="{{ route('admin.accounts.vouchers.show', $payment->voucher->id) }}" class="sc-mono">{{ $payment->voucher->voucher_no }}</a>
                  @else
                    <span class="sc-muted">—</span>
                  @endif
                </td>
                <td>
                  @unless ($payment->isVoid())
                    <div class="sc-actions">
                      <form method="post" action="{{ route('admin.supplychain.payments.void', $payment) }}" onsubmit='return confirm({{ \Illuminate\Support\Js::from('Void payment '.$payment->payment_no.'? Its voucher is reversed and the bill / PO paid amounts go back down.') }})'>
                        @csrf
                        <button class="btn btn-ghost btn-sm" type="submit">Void</button>
                      </form>
                    </div>
                  @endunless
                </td>
              </tr>
            @empty
              <tr><td colspan="8" class="sc-empty">No payments recorded yet.</td></tr>
            @endforelse
          </tbody>
        </table>
      </div>
      @include('partials.pagination', ['paginator' => $payments])
    </section>

  {{-- ============================================================ PRODUCTS & PRICES --}}
  @elseif ($tab === 'products')
    <div class="sc-form-grid">
      <section class="db-panel">
        <div class="db-panel-head">
          <h2>Products &amp; Prices</h2>
          <span class="pill muted">{{ $products->count() }} {{ \Illuminate\Support\Str::plural('product', $products->count()) }}</span>
        </div>
        <div class="db-table-wrap">
          <table class="db-table">
            <thead>
              <tr>
                <th>Product</th>
                <th class="num">Agreed price</th>
                <th class="num">Last purchase</th>
                <th class="num">Lead time</th>
                <th class="num">MOQ</th>
                <th></th>
              </tr>
            </thead>
            <tbody>
              @forelse ($products as $sp)
                <tr>
                  <td>
                    <b>{{ $sp->product?->name ?? 'Product #'.$sp->product_id }}</b>
                    @if ($sp->is_preferred)<span class="pill success" style="margin-left:4px;">Preferred</span>@endif
                    <span class="sc-sub">{{ $sp->product?->sku() ?? '' }}{{ $sp->product?->model_number ? ' · '.$sp->product->model_number : '' }}{{ $sp->note ? ' · '.$sp->note : '' }}</span>
                  </td>
                  <td class="num">{{ $sp->purchase_price !== null ? \App\Support\ProductCard::money($sp->purchase_price) : '—' }}</td>
                  <td class="num">
                    @if ($sp->last_purchase_price !== null)
                      {{ \App\Support\ProductCard::money($sp->last_purchase_price) }}
                      <span class="sc-sub">{{ $sp->last_purchased_at?->format('d M Y') }}</span>
                    @else
                      <span class="sc-muted">—</span>
                    @endif
                  </td>
                  <td class="num">{{ $sp->lead_time_days !== null ? $sp->lead_time_days.' d' : '—' }}</td>
                  <td class="num">{{ $sp->moq !== null ? number_format($sp->moq) : '—' }}</td>
                  <td>
                    <div class="sc-actions">
                      <form method="post" action="{{ route('admin.supplychain.suppliers.products.destroy', [$supplier, $sp]) }}" onsubmit='return confirm({{ \Illuminate\Support\Js::from('Remove '.($sp->product?->name ?? 'this product').' from the price list?') }})'>
                        @csrf
                        <button class="btn btn-ghost btn-sm" type="submit">Remove</button>
                      </form>
                    </div>
                  </td>
                </tr>
              @empty
                <tr><td colspan="6" class="sc-empty">No products in the price list yet — add what this supplier sells you on the right.</td></tr>
              @endforelse
            </tbody>
          </table>
        </div>
      </section>

      <section class="db-panel">
        <div class="db-panel-head"><h2>Add product &amp; price</h2></div>
        <div class="db-panel-body">
          <form method="post" action="{{ route('admin.supplychain.suppliers.products.store', $supplier) }}" data-sc-price-form data-search-url="{{ route('admin.inventory.products.search') }}">
            @csrf
            <div class="sc-stack">
              <div>
                <label style="font-size:13px;font-weight:600;color:#2b3440;">Product *</label>
                <div class="sc-picker" style="margin-top:4px;">
                  <input class="input" type="search" data-sc-search placeholder="Search by name, model, barcode or SKU…" autocomplete="off" aria-label="Search product">
                  <div class="sc-results" data-sc-results hidden></div>
                </div>
                <input type="hidden" name="product_id" value="{{ old('product_id') }}" data-sc-product-id>
                <div class="sc-picked" data-sc-picked style="margin-top:8px;" hidden>
                  <span data-sc-picked-name></span>
                  <button type="button" data-sc-picked-clear>Change</button>
                </div>
              </div>
              <label>Agreed purchase price ({{ \App\Support\Money::symbol() }})
                <input class="input" type="number" name="purchase_price" min="0" step="0.01" value="{{ old('purchase_price') }}" style="margin-top:4px;">
                <span class="sc-hint">What this supplier charges per unit — left blank, the first received purchase fills it.</span>
              </label>
              <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;">
                <label>Lead time (days)
                  <input class="input" type="number" name="lead_time_days" min="0" max="365" step="1" value="{{ old('lead_time_days') }}" style="margin-top:4px;">
                </label>
                <label>MOQ
                  <input class="input" type="number" name="moq" min="1" step="1" value="{{ old('moq') }}" placeholder="Min. order qty" style="margin-top:4px;">
                </label>
              </div>
              <input type="hidden" name="is_preferred" value="0">
              <label class="sc-check"><input type="checkbox" name="is_preferred" value="1" @checked(old('is_preferred'))> Preferred supplier for this product</label>
              <label>Note
                <input class="input" type="text" name="note" maxlength="250" value="{{ old('note') }}" placeholder="Optional — colour, warranty, packing…" style="margin-top:4px;">
              </label>
              <button class="btn btn-orange btn-block" type="submit">Add to Price List</button>
            </div>
          </form>
        </div>
      </section>
    </div>

  {{-- ============================================================ PURCHASE ORDERS --}}
  @elseif ($tab === 'orders')
    <section class="db-panel">
      <div class="db-panel-head">
        <h2>Purchase Orders</h2>
        <a class="btn btn-orange btn-sm" href="{{ route('admin.inventory.purchase-orders.create') }}">+ New Purchase Order</a>
      </div>
      <div class="db-table-wrap">
        <table class="db-table">
          <thead>
            <tr>
              <th>PO</th>
              <th>Created</th>
              <th>Receive into</th>
              <th>Expected</th>
              <th class="num">Total</th>
              <th class="num">Paid</th>
              <th>Status</th>
              <th></th>
            </tr>
          </thead>
          <tbody>
            @forelse ($orders as $po)
              <tr>
                <td><a href="{{ route('admin.inventory.purchase-orders.show', $po) }}"><b class="sc-mono">{{ $po->po_no }}</b></a></td>
                <td>{{ \App\Support\Clock::display($po->created_at, 'd M Y') }}</td>
                <td>{{ $po->warehouse?->name ?? '—' }}</td>
                <td>{{ $po->expected_at ? $po->expected_at->format('d M Y') : '—' }}</td>
                <td class="num">{{ \App\Support\ProductCard::money($po->total) }}</td>
                <td class="num">{{ \App\Support\ProductCard::money($po->paid_amount) }}</td>
                <td><span class="pill {{ $po->statusClass() }}">{{ $po->statusLabel() }}</span></td>
                <td>
                  <div class="sc-actions">
                    <a class="btn btn-ghost btn-sm" href="{{ route('admin.inventory.purchase-orders.show', $po) }}">Open</a>
                  </div>
                </td>
              </tr>
            @empty
              <tr><td colspan="8" class="sc-empty">No purchase orders for this supplier yet.</td></tr>
            @endforelse
          </tbody>
        </table>
      </div>
      @include('partials.pagination', ['paginator' => $orders])
    </section>
  @endif
@endsection

@push('scripts')
<script>
(function () {
  var form = document.querySelector('[data-sc-price-form]');
  if (!form) return;
  var searchUrl = form.getAttribute('data-search-url');
  var input = form.querySelector('[data-sc-search]');
  var results = form.querySelector('[data-sc-results]');
  var hidden = form.querySelector('[data-sc-product-id]');
  var picked = form.querySelector('[data-sc-picked]');
  var pickedName = form.querySelector('[data-sc-picked-name]');
  var clearBtn = form.querySelector('[data-sc-picked-clear]');
  var timer = null, controller = null, lastItems = [];

  function hideResults() { results.hidden = true; results.innerHTML = ''; lastItems = []; }

  function pick(item) {
    hidden.value = item.id;
    pickedName.textContent = item.name + (item.sku ? ' · ' + item.sku : '');
    picked.hidden = false;
    input.value = '';
    hideResults();
    var price = form.querySelector('input[name="purchase_price"]');
    if (price && !price.value && item.price) { /* keep blank — supplier price differs from selling price */ }
    if (price) price.focus();
  }

  function render(items, q) {
    lastItems = items;
    results.innerHTML = '';
    if (!items.length) {
      var empty = document.createElement('div');
      empty.className = 'sc-result-empty';
      empty.textContent = 'No active products match “' + q + '”.';
      results.appendChild(empty);
      results.hidden = false;
      return;
    }
    items.forEach(function (item) {
      var btn = document.createElement('button');
      btn.type = 'button';
      btn.className = 'sc-result';
      var left = document.createElement('div');
      var nm = document.createElement('div'); nm.className = 'sc-result-name'; nm.textContent = item.name;
      var meta = document.createElement('div'); meta.className = 'sc-result-meta';
      meta.textContent = [item.sku, item.model, item.brand].filter(Boolean).join(' · ');
      left.appendChild(nm); left.appendChild(meta);
      btn.appendChild(left);
      btn.addEventListener('click', function () { pick(item); });
      results.appendChild(btn);
    });
    results.hidden = false;
  }

  function search(q) {
    if (controller) { try { controller.abort(); } catch (e) {} }
    controller = new AbortController();
    fetch(searchUrl + '?q=' + encodeURIComponent(q), { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin', signal: controller.signal })
      .then(function (r) { return r.ok ? r.json() : []; })
      .then(function (items) { if (input.value.trim() === q) render(Array.isArray(items) ? items : [], q); })
      .catch(function () {});
  }

  input.addEventListener('input', function () {
    var q = input.value.trim();
    clearTimeout(timer);
    if (q === '') { hideResults(); return; }
    timer = setTimeout(function () { search(q); }, 220);
  });
  input.addEventListener('keydown', function (e) {
    if (e.key === 'Enter') { e.preventDefault(); if (!results.hidden && lastItems.length) pick(lastItems[0]); }
    else if (e.key === 'Escape') hideResults();
  });
  document.addEventListener('click', function (e) { if (!form.contains(e.target)) hideResults(); });
  clearBtn.addEventListener('click', function () { hidden.value = ''; picked.hidden = true; input.value = ''; input.focus(); });
  form.addEventListener('submit', function (e) {
    if (hidden.value === '') { e.preventDefault(); alert('Search and pick a product first.'); input.focus(); }
  });
})();
</script>
@endpush
