@extends('layouts.admin')
@section('title', 'Supplier Ledger & Ageing — Universe Tech Admin')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/supplychain.css') }}">
@endpush

@section('content')
  <div class="db-page-head">
    <div>
      <h1>Supplier Ledger &amp; Ageing</h1>
      <p>What the company owes every supplier — billed, paid, balance due and how old each due is. {{ $suppliers->count() }} {{ \Illuminate\Support\Str::plural('supplier', $suppliers->count()) }} shown.</p>
    </div>
    <div class="sc-head-actions">
      <a class="btn btn-ghost btn-sm" href="{{ route('admin.supplychain.suppliers') }}">Supplier Directory</a>
      <a class="btn btn-ghost btn-sm" href="{{ route('admin.supplychain.bills') }}">Supplier Bills</a>
      <a class="btn btn-ghost btn-sm" href="{{ route('admin.supplychain.payments') }}">Supplier Payments</a>
    </div>
  </div>

  <div class="sc-facts">
    <div class="sc-fact"><span class="k">Total billed</span><span class="v blue">{{ \App\Support\ProductCard::money($totals['billed']) }}</span><span class="s">opening {{ \App\Support\ProductCard::money($totals['opening']) }}</span></div>
    <div class="sc-fact"><span class="k">Total paid</span><span class="v green">{{ \App\Support\ProductCard::money($totals['paid']) }}</span><span class="s">payments to suppliers</span></div>
    <div class="sc-fact"><span class="k">Balance due</span><span class="v {{ $totals['balance'] > 0.004 ? 'red' : '' }}">{{ \App\Support\ProductCard::money($totals['balance']) }}</span><span class="s">opening + bills − payments</span></div>
    <div class="sc-fact"><span class="k">Overdue</span><span class="v {{ $totals['overdue'] > 0.004 ? 'red' : 'green' }}">{{ \App\Support\ProductCard::money($totals['overdue']) }}</span><span class="s">past the bill due date</span></div>
    <div class="sc-fact"><span class="k">Advances with suppliers</span><span class="v">{{ \App\Support\ProductCard::money($totals['advance']) }}</span><span class="s">paid before billing</span></div>
  </div>

  <section class="db-panel">
    <form class="filter-row" method="get" action="{{ route('admin.supplychain.reports.ledger') }}">
      <input class="input" type="search" name="q" value="{{ $search }}" placeholder="Search supplier, contact, phone or country…">
      <select class="select" name="only" style="max-width:190px;" aria-label="Show">
        <option value="">All suppliers</option>
        <option value="due" @selected($only === 'due')>With balance due</option>
        <option value="overdue" @selected($only === 'overdue')>Overdue only</option>
        <option value="advance" @selected($only === 'advance')>With advance</option>
      </select>
      <button class="btn btn-sm" type="submit">Filter</button>
      @if ($search !== '' || $only !== '')
        <a class="btn btn-ghost btn-sm" href="{{ route('admin.supplychain.reports.ledger') }}">Reset</a>
      @endif
    </form>

    <div class="db-table-wrap">
      <table class="sc-table">
        <thead>
          <tr>
            <th>Supplier</th>
            <th>Terms</th>
            <th class="r">Opening</th>
            <th class="r">Billed</th>
            <th class="r">Paid</th>
            <th class="r">Balance due</th>
            <th class="r">Current</th>
            <th class="r">1–30</th>
            <th class="r">31–60</th>
            <th class="r">61–90</th>
            <th class="r">90+</th>
            <th class="r">Advance</th>
            <th>Next due</th>
          </tr>
        </thead>
        <tbody>
          @forelse ($suppliers as $supplier)
            @php $s = $summaries[$supplier->id]; $a = $s['ageing']; @endphp
            <tr>
              <td>
                <a href="{{ route('admin.supplychain.suppliers.show', ['supplier' => $supplier, 'tab' => 'ledger']) }}"><b>{{ $supplier->name }}</b></a>
                <span class="sc-sub">{{ collect([$supplier->contact_person, $supplier->phone, $supplier->country])->filter()->implode(' · ') ?: '—' }}</span>
              </td>
              <td>{{ $supplier->termsLabel() }}</td>
              <td class="r">{{ \App\Support\ProductCard::money($s['opening']) }}</td>
              <td class="r">{{ \App\Support\ProductCard::money($s['billed']) }}</td>
              <td class="r">{{ \App\Support\ProductCard::money($s['paid']) }}</td>
              <td class="r"><b class="{{ $s['balance'] > 0.004 ? 'sc-due' : ($s['balance'] < -0.004 ? 'sc-ok' : '') }}">{{ \App\Support\ProductCard::money($s['balance']) }}</b></td>
              <td class="r">{{ $a['current'] > 0.004 ? \App\Support\ProductCard::money($a['current']) : '—' }}</td>
              <td class="r">{{ $a['d1_30'] > 0.004 ? \App\Support\ProductCard::money($a['d1_30']) : '—' }}</td>
              <td class="r">{{ $a['d31_60'] > 0.004 ? \App\Support\ProductCard::money($a['d31_60']) : '—' }}</td>
              <td class="r">{{ $a['d61_90'] > 0.004 ? \App\Support\ProductCard::money($a['d61_90']) : '—' }}</td>
              <td class="r">{{ $a['d90_plus'] > 0.004 ? \App\Support\ProductCard::money($a['d90_plus']) : '—' }}</td>
              <td class="r">{{ $s['advance'] > 0.004 ? \App\Support\ProductCard::money($s['advance']) : '—' }}</td>
              <td>
                @if ($s['next_due_date'])
                  {{ \Illuminate\Support\Carbon::parse($s['next_due_date'])->format('d M Y') }}
                @else
                  <span class="sc-muted">—</span>
                @endif
                @if ($s['overdue'] > 0.004)<span class="sc-sub" style="color:#b42318;">{{ \App\Support\ProductCard::money($s['overdue']) }} overdue</span>@endif
              </td>
            </tr>
          @empty
            <tr>
              <td colspan="13" class="sc-empty">{{ $search !== '' || $only !== '' ? 'No supplier matches this filter.' : 'No suppliers yet — add a supplier and record bills to see the ledger here.' }}</td>
            </tr>
          @endforelse
          @if ($suppliers->isNotEmpty())
            <tr class="total-row">
              <td colspan="2">Totals ({{ $suppliers->count() }})</td>
              <td class="r">{{ \App\Support\ProductCard::money($totals['opening']) }}</td>
              <td class="r">{{ \App\Support\ProductCard::money($totals['billed']) }}</td>
              <td class="r">{{ \App\Support\ProductCard::money($totals['paid']) }}</td>
              <td class="r">{{ \App\Support\ProductCard::money($totals['balance']) }}</td>
              <td class="r">{{ \App\Support\ProductCard::money($totals['current']) }}</td>
              <td class="r">{{ \App\Support\ProductCard::money($totals['d1_30']) }}</td>
              <td class="r">{{ \App\Support\ProductCard::money($totals['d31_60']) }}</td>
              <td class="r">{{ \App\Support\ProductCard::money($totals['d61_90']) }}</td>
              <td class="r">{{ \App\Support\ProductCard::money($totals['d90_plus']) }}</td>
              <td class="r">{{ \App\Support\ProductCard::money($totals['advance']) }}</td>
              <td></td>
            </tr>
          @endif
        </tbody>
      </table>
    </div>
    <p class="sc-note" style="padding-bottom:12px;">
      <b>Ageing</b> is counted from each unpaid bill's due date: <i>Current</i> = not due yet, <i>1–30 / 31–60 / 61–90 / 90+</i> = days past due.
      Advances (payments not tied to a bill) and a negative opening balance are netted against the oldest dues first; a positive opening balance sits in <i>90+</i> because it predates this system.
      Balance due = opening + bills − payments (a negative balance is an advance with the supplier).
    </p>
  </section>
@endsection
