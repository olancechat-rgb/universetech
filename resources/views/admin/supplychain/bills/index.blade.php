@extends('layouts.admin')
@section('title', 'Supplier Bills — Universe Tech Admin')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/supplychain.css') }}">
@endpush

@section('content')
  @php
    $allCount = (int) $counts->sum();
    $unpaidCount = (int) ($counts['unpaid'] ?? 0);
    $partialCount = (int) ($counts['partial'] ?? 0);
    $paidCount = (int) ($counts['paid'] ?? 0);
    $qs = array_filter(['supplier_id' => $supplierId ?: null, 'q' => $search !== '' ? $search : null]);
  @endphp

  <div class="db-page-head">
    <div>
      <h1>Supplier Bills</h1>
      <p>Every supplier invoice — what is unpaid, what is due soon and what is overdue. {{ $allCount }} {{ \Illuminate\Support\Str::plural('bill', $allCount) }} on record.</p>
    </div>
    <div class="sc-head-actions">
      <a class="btn btn-ghost btn-sm" href="{{ route('admin.supplychain.reports.ledger') }}">Ledger &amp; Ageing</a>
      <a class="btn btn-ghost btn-sm" href="{{ route('admin.supplychain.payments') }}">Payments</a>
      <a class="btn btn-orange btn-sm" href="{{ route('admin.supplychain.bills.create', array_filter(['supplier_id' => $supplierId ?: null])) }}">+ New Bill</a>
    </div>
  </div>

  <div class="sc-facts">
    <div class="sc-fact"><span class="k">Bills (filtered)</span><span class="v">{{ $totals['count'] }}</span><span class="s">matching the current filter</span></div>
    <div class="sc-fact"><span class="k">Total billed</span><span class="v blue">{{ \App\Support\ProductCard::money($totals['billed']) }}</span><span class="s">amount on those bills</span></div>
    <div class="sc-fact"><span class="k">Total paid</span><span class="v green">{{ \App\Support\ProductCard::money($totals['paid']) }}</span><span class="s">allocated to them</span></div>
    <div class="sc-fact"><span class="k">Still due</span><span class="v {{ $totals['due'] > 0 ? 'red' : '' }}">{{ \App\Support\ProductCard::money($totals['due']) }}</span><span class="s">{{ $overdueCount }} overdue {{ \Illuminate\Support\Str::plural('bill', $overdueCount) }}</span></div>
  </div>

  <div class="sc-tabs">
    <a class="sc-tab {{ $status === '' ? 'active' : '' }}" href="{{ route('admin.supplychain.bills', $qs) }}">All <span class="n">{{ $allCount }}</span></a>
    <a class="sc-tab {{ $status === 'unpaid' ? 'active' : '' }}" href="{{ route('admin.supplychain.bills', array_merge($qs, ['status' => 'unpaid'])) }}">Unpaid <span class="n">{{ $unpaidCount }}</span></a>
    <a class="sc-tab {{ $status === 'partial' ? 'active' : '' }}" href="{{ route('admin.supplychain.bills', array_merge($qs, ['status' => 'partial'])) }}">Partially paid <span class="n">{{ $partialCount }}</span></a>
    <a class="sc-tab {{ $status === 'overdue' ? 'active' : '' }}" href="{{ route('admin.supplychain.bills', array_merge($qs, ['status' => 'overdue'])) }}">Overdue <span class="n">{{ $overdueCount }}</span></a>
    <a class="sc-tab {{ $status === 'paid' ? 'active' : '' }}" href="{{ route('admin.supplychain.bills', array_merge($qs, ['status' => 'paid'])) }}">Paid <span class="n">{{ $paidCount }}</span></a>
  </div>

  <section class="db-panel">
    <form class="filter-row" method="get" action="{{ route('admin.supplychain.bills') }}">
      @if ($status !== '')<input type="hidden" name="status" value="{{ $status }}">@endif
      <input class="input" type="search" name="q" value="{{ $search }}" placeholder="Search bill no, supplier or PO no…">
      <select class="select" name="supplier_id" style="max-width:220px;" aria-label="Supplier">
        <option value="">All suppliers</option>
        @foreach ($suppliers as $s)
          <option value="{{ $s->id }}" @selected($supplierId === $s->id)>{{ $s->name }}</option>
        @endforeach
      </select>
      <button class="btn btn-sm" type="submit">Filter</button>
      @if ($search !== '' || $supplierId > 0 || $status !== '')
        <a class="btn btn-ghost btn-sm" href="{{ route('admin.supplychain.bills') }}">Reset</a>
      @endif
    </form>

    <div class="db-table-wrap">
      <table class="db-table">
        <thead>
          <tr>
            <th>Bill</th>
            <th>Supplier</th>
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
                @if ($bill->note)<span class="sc-sub">{{ \Illuminate\Support\Str::limit($bill->note, 36) }}</span>@endif
              </td>
              <td><a href="{{ route('admin.supplychain.suppliers.show', ['supplier' => $bill->supplier_id, 'tab' => 'bills']) }}"><b>{{ $bill->supplier?->name ?? '—' }}</b></a></td>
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
                    <a class="btn btn-ghost btn-sm" href="{{ route('admin.supplychain.payments.create', ['supplier_id' => $bill->supplier_id, 'bill_id' => $bill->id]) }}">Record Payment</a>
                  @endif
                  @if ($bill->payments_count === 0)
                    <form method="post" action="{{ route('admin.supplychain.bills.destroy', $bill) }}" onsubmit='return confirm({{ \Illuminate\Support\Js::from('Delete bill '.$bill->bill_no.'? '.($bill->purchase_order_id ? 'The received goods stay booked — you can bill them again.' : 'Its journal voucher will be reversed.')) }})'>
                      @csrf
                      <button class="btn btn-ghost btn-sm" type="submit">Delete</button>
                    </form>
                  @endif
                </div>
              </td>
            </tr>
          @empty
            <tr>
              <td colspan="10" class="sc-empty">
                @if ($status !== '' || $search !== '' || $supplierId > 0)
                  No bill matches this filter.
                @else
                  No supplier bills yet — record one when goods arrive, or from a received purchase order.
                @endif
              </td>
            </tr>
          @endforelse
        </tbody>
      </table>
    </div>
    @include('partials.pagination', ['paginator' => $bills])
  </section>
@endsection
