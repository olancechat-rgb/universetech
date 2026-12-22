@extends('layouts.admin')
@section('title', 'Supplier Payments — Universe Tech Admin')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/supplychain.css') }}">
@endpush

@section('content')
  <div class="db-page-head">
    <div>
      <h1>Supplier Payments</h1>
      <p>Money paid to suppliers — against a bill or as an advance. Every payment posts Dr Accounts Payable (supplier) / Cr Cash or Bank.</p>
    </div>
    <div class="sc-head-actions">
      <a class="btn btn-ghost btn-sm" href="{{ route('admin.supplychain.bills') }}">Supplier Bills</a>
      <a class="btn btn-ghost btn-sm" href="{{ route('admin.supplychain.reports.ledger') }}">Ledger &amp; Ageing</a>
      <a class="btn btn-orange btn-sm" href="{{ route('admin.supplychain.payments.create', array_filter(['supplier_id' => $supplierId ?: null])) }}">+ Record Payment</a>
    </div>
  </div>

  <div class="sc-facts">
    <div class="sc-fact"><span class="k">Payments (filtered)</span><span class="v">{{ $totals['count'] }}</span><span class="s">{{ $totals['active_count'] }} active · {{ $totals['count'] - $totals['active_count'] }} void</span></div>
    <div class="sc-fact"><span class="k">Total paid</span><span class="v green">{{ \App\Support\ProductCard::money($totals['paid']) }}</span><span class="s">excluding voided payments</span></div>
  </div>

  <section class="db-panel">
    <form class="filter-row" method="get" action="{{ route('admin.supplychain.payments') }}">
      <input class="input" type="search" name="q" value="{{ $search }}" placeholder="Search payment no, reference, supplier or bill…">
      <select class="select" name="supplier_id" style="max-width:190px;" aria-label="Supplier">
        <option value="">All suppliers</option>
        @foreach ($suppliers as $s)
          <option value="{{ $s->id }}" @selected($supplierId === $s->id)>{{ $s->name }}</option>
        @endforeach
      </select>
      <select class="select" name="method" style="max-width:150px;" aria-label="Method">
        <option value="">All methods</option>
        @foreach ($methods as $key => $label)
          <option value="{{ $key }}" @selected($method === $key)>{{ $label }}</option>
        @endforeach
      </select>
      <select class="select" name="state" style="max-width:130px;" aria-label="State">
        <option value="">All states</option>
        <option value="active" @selected($state === 'active')>Active</option>
        <option value="void" @selected($state === 'void')>Void</option>
      </select>
      <label style="display:flex;align-items:center;gap:6px;font-size:12px;color:#4b5563;">From <input class="input" type="date" name="from" value="{{ $from }}"></label>
      <label style="display:flex;align-items:center;gap:6px;font-size:12px;color:#4b5563;">To <input class="input" type="date" name="to" value="{{ $to }}"></label>
      <button class="btn btn-sm" type="submit">Filter</button>
      @if ($search !== '' || $supplierId > 0 || $method !== '' || $state !== '' || $from || $to)
        <a class="btn btn-ghost btn-sm" href="{{ route('admin.supplychain.payments') }}">Reset</a>
      @endif
    </form>

    <div class="db-table-wrap">
      <table class="db-table">
        <thead>
          <tr>
            <th>Payment</th>
            <th>Date</th>
            <th>Supplier</th>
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
              <td><a href="{{ route('admin.supplychain.suppliers.show', ['supplier' => $payment->supplier_id, 'tab' => 'payments']) }}"><b>{{ $payment->supplier?->name ?? '—' }}</b></a></td>
              <td>
                @if ($payment->bill)
                  <a href="{{ route('admin.supplychain.bills', ['q' => $payment->bill->bill_no]) }}" class="sc-mono">{{ $payment->bill->bill_no }}</a>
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
                <div class="sc-actions">
                  @unless ($payment->isVoid())
                    <form method="post" action="{{ route('admin.supplychain.payments.void', $payment) }}" onsubmit='return confirm({{ \Illuminate\Support\Js::from('Void payment '.$payment->payment_no.'? Its voucher is reversed and the bill / PO paid amounts go back down.') }})'>
                      @csrf
                      <button class="btn btn-ghost btn-sm" type="submit">Void</button>
                    </form>
                  @endunless
                </div>
              </td>
            </tr>
          @empty
            <tr><td colspan="9" class="sc-empty">{{ $search !== '' || $supplierId > 0 || $method !== '' || $state !== '' || $from || $to ? 'No payment matches this filter.' : 'No supplier payments yet — record a payment against a bill or an advance.' }}</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
    @include('partials.pagination', ['paginator' => $payments])
  </section>
@endsection
