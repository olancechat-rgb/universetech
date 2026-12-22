@extends('layouts.admin')
@section('title', 'Supplier Directory — Universe Tech Admin')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/supplychain.css') }}">
@endpush

@section('content')
  <div class="db-page-head">
    <div>
      <h1>Supplier Directory</h1>
      <p>Who you buy stock from — profile, bills, payments, running ledger and dues. {{ $totals['suppliers'] }} {{ \Illuminate\Support\Str::plural('supplier', $totals['suppliers']) }}.</p>
    </div>
    <div class="sc-head-actions">
      <a class="btn btn-ghost btn-sm" href="{{ route('admin.supplychain.reports.ledger') }}">Ledger &amp; Ageing</a>
      <a class="btn btn-ghost btn-sm" href="{{ route('admin.supplychain.bills') }}">Supplier Bills</a>
      <a class="btn btn-ghost btn-sm" href="{{ route('admin.supplychain.payments') }}">Supplier Payments</a>
      <a class="btn btn-orange btn-sm" href="{{ route('admin.supplychain.suppliers.create') }}">+ Add Supplier</a>
    </div>
  </div>

  <div class="sc-facts">
    <div class="sc-fact"><span class="k">Total billed</span><span class="v blue">{{ \App\Support\ProductCard::money($totals['billed']) }}</span><span class="s">all supplier bills</span></div>
    <div class="sc-fact"><span class="k">Total paid</span><span class="v green">{{ \App\Support\ProductCard::money($totals['paid']) }}</span><span class="s">payments to suppliers</span></div>
    <div class="sc-fact"><span class="k">Total payable</span><span class="v {{ $totals['due'] > 0 ? 'red' : '' }}">{{ \App\Support\ProductCard::money($totals['due']) }}</span><span class="s">outstanding to suppliers</span></div>
    <div class="sc-fact"><span class="k">Overdue</span><span class="v {{ $totals['overdue'] > 0 ? 'red' : 'green' }}">{{ \App\Support\ProductCard::money($totals['overdue']) }}</span><span class="s">past the bill due date</span></div>
    <div class="sc-fact"><span class="k">Advances with suppliers</span><span class="v">{{ \App\Support\ProductCard::money($totals['advance']) }}</span><span class="s">paid before billing</span></div>
  </div>

  <section class="db-panel">
    <form class="filter-row" method="get" action="{{ route('admin.supplychain.suppliers') }}">
      <input class="input" type="search" name="q" value="{{ $search }}" placeholder="Search name, contact, phone, email or country…">
      <select class="select" name="status" style="max-width:170px;" aria-label="Status">
        <option value="">All statuses</option>
        <option value="active" @selected($status === 'active')>Active</option>
        <option value="inactive" @selected($status === 'inactive')>Inactive</option>
      </select>
      <button class="btn btn-sm" type="submit">Search</button>
      @if ($search !== '' || $status !== '')
        <a class="btn btn-ghost btn-sm" href="{{ route('admin.supplychain.suppliers') }}">Reset</a>
      @endif
    </form>

    <div class="db-table-wrap">
      <table class="db-table">
        <thead>
          <tr>
            <th>Supplier</th>
            <th>Contact</th>
            <th>Terms</th>
            <th class="num">Bills</th>
            <th class="num">Billed</th>
            <th class="num">Paid</th>
            <th class="num">Due</th>
            <th>Status</th>
            <th></th>
          </tr>
        </thead>
        <tbody>
          @forelse ($suppliers as $supplier)
            @php $s = $summaries[$supplier->id] ?? ['bills' => 0, 'billed' => 0.0, 'paid' => 0.0, 'balance' => 0.0, 'advance' => 0.0, 'overdue' => 0.0]; @endphp
            <tr class="{{ $supplier->is_active ? '' : 'sc-dim' }}">
              <td>
                <a href="{{ route('admin.supplychain.suppliers.show', $supplier) }}"><b>{{ $supplier->name }}</b></a>
                <span class="sc-sub">{{ collect([$supplier->country, $supplier->address])->filter()->implode(' · ') ?: '—' }}</span>
              </td>
              <td>
                {{ $supplier->contact_person ?: '—' }}
                @if ($supplier->phone)<span class="sc-sub">{{ $supplier->phone }}</span>@endif
              </td>
              <td>{{ $supplier->termsLabel() }}</td>
              <td class="num">{{ $s['bills'] }}</td>
              <td class="num">{{ \App\Support\ProductCard::money($s['billed']) }}</td>
              <td class="num">{{ \App\Support\ProductCard::money($s['paid']) }}</td>
              <td class="num">
                @if ($s['balance'] > 0.004)
                  <span class="sc-due">{{ \App\Support\ProductCard::money($s['balance']) }}</span>
                @elseif ($s['advance'] > 0.004)
                  <span class="sc-ok">Adv {{ \App\Support\ProductCard::money($s['advance']) }}</span>
                @else
                  <span class="sc-muted">—</span>
                @endif
                @if ($s['overdue'] > 0.004)
                  <span class="sc-sub" style="color:#b42318;">{{ \App\Support\ProductCard::money($s['overdue']) }} overdue</span>
                @endif
              </td>
              <td><span class="pill {{ $supplier->is_active ? 'success' : 'muted' }}">{{ $supplier->is_active ? 'Active' : 'Inactive' }}</span></td>
              <td>
                <div class="sc-actions">
                  <a class="btn btn-ghost btn-sm" href="{{ route('admin.supplychain.suppliers.show', $supplier) }}">Statement</a>
                  <a class="btn btn-ghost btn-sm" href="{{ route('admin.supplychain.suppliers.edit', $supplier) }}">Edit</a>
                </div>
              </td>
            </tr>
          @empty
            <tr>
              <td colspan="9" class="sc-empty">
                {{ $search !== '' || $status !== '' ? 'No supplier matches your filter.' : 'No suppliers yet — add your first one to start tracking bills, payments and dues.' }}
              </td>
            </tr>
          @endforelse
        </tbody>
      </table>
    </div>
    @include('partials.pagination', ['paginator' => $suppliers])
  </section>
@endsection
