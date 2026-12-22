@extends('layouts.admin')
@section('title', $po->po_no.' — Purchase Order — Universe Tech Admin')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/inventory.css') }}">
@endpush

@section('content')
  <a class="back-link" href="{{ route('admin.inventory.purchase-orders') }}">
    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M15 5l-7 7 7 7"/></svg>
    Back to Purchase Orders
  </a>

  @php
    $ordered = (int) $po->items->sum('quantity_ordered');
    $received = (int) $po->items->sum('quantity_received');
    $isReceivable = in_array($po->status, [\App\Models\PurchaseOrder::STATUS_ORDERED, \App\Models\PurchaseOrder::STATUS_PARTIAL], true);
  @endphp

  <div class="db-page-head">
    <div>
      <h1><span class="inv-mono">{{ $po->po_no }}</span> <span class="pill {{ $po->statusClass() }}" style="vertical-align:middle;">{{ $po->statusLabel() }}</span></h1>
      <p>{{ $po->supplier?->name ?? '—' }} → {{ $po->warehouse?->name ?? '—' }} ({{ $po->warehouse?->code }})@if ($po->expected_at) · expected {{ $po->expected_at->format('d M Y') }}@endif</p>
    </div>
    <div class="inv-head-actions">
      @if ($po->isEditable())
        <a class="btn btn-ghost btn-sm" href="{{ route('admin.inventory.purchase-orders.edit', $po) }}">Edit Draft</a>
        <form method="post" action="{{ route('admin.inventory.purchase-orders.status', $po) }}" onsubmit='return confirm({{ \Illuminate\Support\Js::from('Mark '.$po->po_no.' as ordered? You can then receive stock against it.') }})'>
          @csrf
          <input type="hidden" name="action" value="order">
          <button class="btn btn-orange btn-sm" type="submit">Mark as Ordered →</button>
        </form>
      @endif
      @if (in_array($po->status, [\App\Models\PurchaseOrder::STATUS_DRAFT, \App\Models\PurchaseOrder::STATUS_ORDERED, \App\Models\PurchaseOrder::STATUS_PARTIAL], true))
        <form method="post" action="{{ route('admin.inventory.purchase-orders.status', $po) }}" onsubmit='return confirm({{ \Illuminate\Support\Js::from('Cancel purchase order '.$po->po_no.'? Already received stock stays in the warehouse.') }})'>
          @csrf
          <input type="hidden" name="action" value="cancel">
          <button class="btn btn-ghost btn-sm" type="submit">Cancel Order</button>
        </form>
      @endif
    </div>
  </div>

  <div class="inv-facts" style="margin-bottom:16px;">
    <div class="inv-fact"><span class="k">Order total</span><span class="v">{{ \App\Support\ProductCard::money($po->total) }}</span></div>
    <div class="inv-fact"><span class="k">Received</span><span class="v">{{ number_format($received) }} / {{ number_format($ordered) }} <span style="font-size:12px;font-weight:600;color:#7b8490;">units</span></span></div>
    <div class="inv-fact"><span class="k">Billed</span><span class="v">{{ \App\Support\ProductCard::money($billedTotal) }} <span style="font-size:12px;font-weight:600;color:#7b8490;">of {{ \App\Support\ProductCard::money($receivedValue) }} received</span></span></div>
    <div class="inv-fact"><span class="k">Paid</span><span class="v">{{ \App\Support\ProductCard::money($po->paid_amount) }}</span></div>
    <div class="inv-fact"><span class="k">Balance due</span><span class="v" style="{{ $po->balanceDue() > 0 ? 'color:#b42318;' : 'color:#15803d;' }}">{{ \App\Support\ProductCard::money($po->balanceDue()) }}</span></div>
  </div>

  <div style="display:grid;grid-template-columns:1fr 330px;gap:16px;align-items:start;">
    <div class="side-stack">
      <section class="db-panel">
        <div class="db-panel-head">
          <h2>Order Lines</h2>
          <span class="pill muted">{{ $po->items->count() }} {{ \Illuminate\Support\Str::plural('line', $po->items->count()) }}</span>
        </div>
        <div class="db-table-wrap">
          <table class="db-table">
            <thead>
              <tr>
                <th>Product</th>
                <th class="num">Ordered</th>
                <th class="num">Received</th>
                <th class="num">Remaining</th>
                <th class="num">Unit cost</th>
                <th class="num">Line total</th>
              </tr>
            </thead>
            <tbody>
              @foreach ($po->items as $item)
                @php $product = $item->product; $remaining = $item->remaining(); @endphp
                <tr>
                  <td>
                    @if ($product)
                      <div class="inv-prod-name">{{ $product->name }}</div>
                      <div class="inv-prod-meta"><span class="inv-mono">{{ $product->sku() }}</span>@if ($product->model_number) · {{ $product->model_number }}@endif</div>
                    @else
                      <span class="inv-prod-meta">Product #{{ $item->product_id }} (removed)</span>
                    @endif
                  </td>
                  <td class="num">{{ number_format((int) $item->quantity_ordered) }}</td>
                  <td class="num"><b>{{ number_format((int) $item->quantity_received) }}</b></td>
                  <td class="num">{{ number_format($remaining) }} @if ($remaining === 0 && (int) $item->quantity_received >= (int) $item->quantity_ordered)<span class="pill success">Done</span>@endif</td>
                  <td class="num">{{ \App\Support\ProductCard::money($item->unit_cost) }}</td>
                  <td class="num"><b>{{ \App\Support\ProductCard::money($item->line_total) }}</b></td>
                </tr>
              @endforeach
            </tbody>
          </table>
        </div>
      </section>

      @if ($isReceivable)
        <section class="db-panel inv-receive">
          <div class="db-panel-head">
            <h2>Receive Stock</h2>
            <span class="pill {{ $po->statusClass() }}">{{ $po->statusLabel() }}</span>
          </div>
          <div class="db-panel-body">
            <form method="post" action="{{ route('admin.inventory.purchase-orders.receive', $po) }}" data-receive-form>
              @csrf
              <div class="inv-lines-wrap">
                <table class="inv-lines">
                  <thead>
                    <tr>
                      <th>Product</th>
                      <th class="num">Remaining</th>
                      <th class="num">Receive now</th>
                    </tr>
                  </thead>
                  <tbody>
                    @foreach ($po->items as $item)
                      @php $remaining = $item->remaining(); @endphp
                      <tr>
                        <td>
                          <div class="inv-prod-name">{{ $item->product?->name ?? 'Product #'.$item->product_id }}</div>
                          <div class="inv-prod-meta">At {{ \App\Support\ProductCard::money($item->unit_cost) }} each</div>
                        </td>
                        <td class="num">{{ number_format($remaining) }}</td>
                        <td class="num">
                          <input class="input" type="number" name="received[{{ $item->id }}]" min="0" max="{{ $remaining }}" step="1" value="{{ old('received.'.$item->id, 0) }}" @disabled($remaining === 0) aria-label="Receive now" data-receive-input>
                        </td>
                      </tr>
                    @endforeach
                  </tbody>
                </table>
              </div>
              <div style="display:flex;flex-wrap:wrap;gap:8px;align-items:center;justify-content:space-between;margin-top:12px;">
                <span class="inv-hint">Receiving adds stock to <b>{{ $po->warehouse?->name }}</b> and recalculates the moving-average cost from each line's unit cost. Receive part of a line for a partial delivery.</span>
                <div style="display:flex;gap:8px;flex-wrap:wrap;">
                  <button class="btn btn-ghost btn-sm" type="button" data-receive-all>Fill remaining</button>
                  <button class="btn btn-orange btn-sm" type="submit">Receive Stock</button>
                </div>
              </div>
            </form>
          </div>
        </section>
      @endif

      @if ($received > 0 || $bills->isNotEmpty())
        @php $dueBill = $bills->first(fn ($b) => $b->dueAmount() > 0.004); @endphp
        <section class="db-panel" id="supplier-billing">
          <div class="db-panel-head">
            <h2>Supplier Bill &amp; Payments</h2>
            <div class="inv-head-actions">
              @if ($dueBill)
                <a class="btn btn-ghost btn-sm" href="{{ route('admin.supplychain.payments.create', ['supplier_id' => $po->supplier_id, 'bill_id' => $dueBill->id]) }}">Record Payment</a>
              @endif
              @if ($unbilled > 0.004)
                <a class="btn btn-orange btn-sm" href="{{ route('admin.supplychain.bills.create', ['po' => $po->id]) }}">+ Create Bill — {{ \App\Support\ProductCard::money($unbilled) }}</a>
              @endif
            </div>
          </div>
          <div class="db-panel-body">
            <div class="inv-chips" style="margin-bottom:12px;">
              <span class="inv-chip">Received value <b>{{ \App\Support\ProductCard::money($receivedValue) }}</b></span>
              <span class="inv-chip">Billed <b>{{ \App\Support\ProductCard::money($billedTotal) }}</b></span>
              <span class="inv-chip out">Unbilled <b>{{ \App\Support\ProductCard::money($unbilled) }}</b></span>
              <span class="inv-chip">Paid to supplier <b>{{ \App\Support\ProductCard::money($po->paid_amount) }}</b></span>
            </div>
            @if ($bills->isEmpty())
              <div class="inv-note-box">{{ $received > 0 ? 'No supplier bill recorded yet. Bill the value of the goods already received so it shows up in the supplier ledger, due list and ageing report.' : 'Nothing has been received yet — a bill can only be made for goods received against this purchase order.' }}</div>
            @else
              <div class="db-table-wrap">
                <table class="db-table">
                  <thead>
                    <tr>
                      <th>Bill</th>
                      <th>Bill date</th>
                      <th>Due date</th>
                      <th class="num">Amount</th>
                      <th class="num">Paid</th>
                      <th class="num">Due</th>
                      <th>Status</th>
                    </tr>
                  </thead>
                  <tbody>
                    @foreach ($bills as $bill)
                      <tr>
                        <td><a href="{{ route('admin.supplychain.bills', ['q' => $bill->bill_no]) }}"><b class="inv-mono">{{ $bill->bill_no }}</b></a></td>
                        <td>{{ $bill->bill_date?->format('d M Y') }}</td>
                        <td>{{ $bill->due_date?->format('d M Y') ?? '—' }}</td>
                        <td class="num">{{ \App\Support\ProductCard::money($bill->amount) }}</td>
                        <td class="num">{{ \App\Support\ProductCard::money($bill->paid_amount) }}</td>
                        <td class="num"><b style="{{ $bill->dueAmount() > 0 ? 'color:#b42318;' : 'color:#15803d;' }}">{{ \App\Support\ProductCard::money($bill->dueAmount()) }}</b></td>
                        <td><span class="pill {{ $bill->statusClass() }}">{{ $bill->statusLabel() }}</span></td>
                      </tr>
                    @endforeach
                  </tbody>
                </table>
              </div>
            @endif
            @if ($payments->isNotEmpty())
              <div class="db-table-wrap" style="margin-top:12px;">
                <table class="db-table">
                  <thead>
                    <tr>
                      <th>Payment</th>
                      <th>Date</th>
                      <th>Bill</th>
                      <th>Method</th>
                      <th class="num">Amount</th>
                    </tr>
                  </thead>
                  <tbody>
                    @foreach ($payments as $payment)
                      <tr>
                        <td><span class="inv-mono">{{ $payment->payment_no }}</span></td>
                        <td>{{ $payment->date?->format('d M Y') }}</td>
                        <td>{{ $payment->bill?->bill_no ?? '—' }}</td>
                        <td>{{ $payment->methodLabel() }}</td>
                        <td class="num">{{ \App\Support\ProductCard::money($payment->amount) }}</td>
                      </tr>
                    @endforeach
                  </tbody>
                </table>
              </div>
            @endif
            <div style="display:flex;flex-wrap:wrap;gap:8px;align-items:center;justify-content:space-between;margin-top:12px;">
              <span class="inv-hint">Received goods post <b>Dr Inventory / Cr Accounts Payable (supplier)</b>. Recording the bill adds it to the supplier's due list; payments go through Supply Chain → Supplier Payments and post <b>Dr Accounts Payable / Cr Cash-Bank</b>.</span>
              <a class="btn btn-ghost btn-sm" href="{{ route('admin.supplychain.suppliers.show', ['supplier' => $po->supplier_id, 'tab' => 'ledger']) }}">Open Supplier Ledger</a>
            </div>
          </div>
        </section>
      @endif

      @if ($movements->isNotEmpty())
        <section class="db-panel">
          <div class="db-panel-head">
            <h2>Received Movements</h2>
            <span class="pill muted">{{ $movements->count() }} entries</span>
          </div>
          <div class="db-table-wrap">
            <table class="db-table">
              <thead>
                <tr>
                  <th>When</th>
                  <th>Product</th>
                  <th class="num">Qty in</th>
                  <th class="num">Unit cost</th>
                  <th class="num">Stock after</th>
                  <th>By</th>
                </tr>
              </thead>
              <tbody>
                @foreach ($movements as $m)
                  <tr>
                    <td>{{ \App\Support\Clock::display($m->occurred_at ?? $m->created_at, 'd M Y, h:i A') }}</td>
                    <td>{{ $m->product?->name ?? 'Product #'.$m->product_id }}</td>
                    <td class="num"><span class="inv-change plus">+{{ number_format($m->quantity_change) }}</span></td>
                    <td class="num">{{ $m->unit_cost !== null ? \App\Support\ProductCard::money($m->unit_cost) : '—' }}</td>
                    <td class="num">{{ number_format($m->quantity_after) }}</td>
                    <td>{{ $m->user?->name ?? '—' }}</td>
                  </tr>
                @endforeach
              </tbody>
            </table>
          </div>
        </section>
      @endif

      @if ($po->note)
        <section class="db-panel">
          <div class="db-panel-head"><h2>Note</h2></div>
          <div class="db-panel-body"><div class="inv-note-box">{{ $po->note }}</div></div>
        </section>
      @endif
    </div>

    <div class="side-stack">
      <section class="db-panel">
        <div class="db-panel-head"><h2>Details</h2></div>
        <div class="db-panel-body">
          <ul class="info-list">
            <li><span class="k">Supplier</span><span class="v">{{ $po->supplier?->name ?? '—' }}</span></li>
            <li><span class="k">Warehouse</span><span class="v">{{ $po->warehouse?->name ?? '—' }}</span></li>
            <li><span class="k">Expected</span><span class="v">{{ $po->expected_at ? $po->expected_at->format('d M Y') : '—' }}</span></li>
            <li><span class="k">Created by</span><span class="v">{{ $po->creator?->name ?? 'System' }}</span></li>
            <li><span class="k">Created</span><span class="v">{{ \App\Support\Clock::display($po->created_at, 'd M Y, h:i A') }}</span></li>
          </ul>
        </div>
      </section>

      <section class="db-panel">
        <div class="db-panel-head"><h2>Totals</h2></div>
        <div class="db-panel-body">
          <ul class="info-list">
            <li><span class="k">Subtotal</span><span class="v">{{ \App\Support\ProductCard::money($po->subtotal) }}</span></li>
            <li><span class="k">Discount</span><span class="v">− {{ \App\Support\ProductCard::money($po->discount) }}</span></li>
            <li><span class="k">Transport cost</span><span class="v">+ {{ \App\Support\ProductCard::money($po->transport_cost) }}</span></li>
            <li><span class="k"><b>Total</b></span><span class="v"><b>{{ \App\Support\ProductCard::money($po->total) }}</b></span></li>
            <li><span class="k">Paid</span><span class="v">{{ \App\Support\ProductCard::money($po->paid_amount) }}</span></li>
            <li><span class="k">Balance due</span><span class="v" style="{{ $po->balanceDue() > 0 ? 'color:#b42318;font-weight:700;' : 'color:#15803d;font-weight:700;' }}">{{ \App\Support\ProductCard::money($po->balanceDue()) }}</span></li>
          </ul>
          <a class="btn btn-ghost btn-sm btn-block" href="{{ route('admin.supplychain.suppliers.show', $po->supplier_id) }}" style="margin-top:10px;">Supplier 360 →</a>
        </div>
      </section>
    </div>
  </div>
@endsection

@push('scripts')
<script>
(function () {
  var form = document.querySelector('[data-receive-form]');
  if (!form) return;
  var btn = form.querySelector('[data-receive-all]');
  if (btn) {
    btn.addEventListener('click', function () {
      form.querySelectorAll('[data-receive-input]').forEach(function (inp) {
        if (!inp.disabled) inp.value = inp.getAttribute('max');
      });
    });
  }
})();
</script>
@endpush
