@extends('layouts.admin')
@section('title', 'Suppliers — Universe Tech Admin')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/inventory.css') }}">
@endpush

@section('content')
  <div class="db-page-head">
    <div>
      <h1>Suppliers</h1>
      <p>Vendors you buy stock from — used on purchase orders. {{ $suppliers->total() }} {{ \Illuminate\Support\Str::plural('supplier', $suppliers->total()) }}.</p>
    </div>
    <div class="inv-head-actions">
      <a class="btn btn-ghost btn-sm" href="{{ route('admin.inventory.purchase-orders') }}">Purchase Orders</a>
      <a class="btn btn-orange btn-sm" href="{{ route('admin.inventory.suppliers.create') }}">+ Add Supplier</a>
    </div>
  </div>

  <section class="db-panel">
    <form class="filter-row" method="get" action="{{ route('admin.inventory.suppliers') }}">
      <input class="input" type="search" name="q" value="{{ $search }}" placeholder="Search name, contact, phone or email…">
      <button class="btn btn-sm" type="submit">Search</button>
      @if ($search !== '')
        <a class="btn btn-ghost btn-sm" href="{{ route('admin.inventory.suppliers') }}">Reset</a>
      @endif
    </form>

    <div class="db-table-wrap">
      <table class="db-table">
        <thead>
          <tr>
            <th>Supplier</th>
            <th>Contact</th>
            <th>Phone</th>
            <th>Email</th>
            <th class="num">POs</th>
            <th class="num">Purchased</th>
            <th class="num">Opening balance</th>
            <th>Status</th>
            <th></th>
          </tr>
        </thead>
        <tbody>
          @forelse ($suppliers as $supplier)
            <tr class="{{ $supplier->is_active ? '' : 'inv-dim' }}">
              <td>
                <a href="{{ route('admin.inventory.suppliers.edit', $supplier) }}"><b>{{ $supplier->name }}</b></a>
                @if ($supplier->address)<br><span class="inv-prod-meta">{{ \Illuminate\Support\Str::limit($supplier->address, 46) }}</span>@endif
              </td>
              <td>{{ $supplier->contact_person ?: '—' }}</td>
              <td>{{ $supplier->phone ?: '—' }}</td>
              <td>{{ $supplier->email ?: '—' }}</td>
              <td class="num">{{ $supplier->purchase_orders_count }}</td>
              <td class="num">{{ \App\Support\ProductCard::money((float) $supplier->po_total) }}</td>
              <td class="num">{{ \App\Support\ProductCard::money($supplier->opening_balance) }}</td>
              <td><span class="pill {{ $supplier->is_active ? 'success' : 'muted' }}">{{ $supplier->is_active ? 'Active' : 'Inactive' }}</span></td>
              <td>
                <div class="inv-actions">
                  <a class="btn btn-ghost btn-sm" href="{{ route('admin.inventory.suppliers.edit', $supplier) }}">Edit</a>
                  <form method="post" action="{{ route('admin.inventory.suppliers.toggle', $supplier) }}">
                    @csrf
                    <button class="btn btn-ghost btn-sm" type="submit">{{ $supplier->is_active ? 'Deactivate' : 'Activate' }}</button>
                  </form>
                </div>
              </td>
            </tr>
          @empty
            <tr><td colspan="9" style="text-align:center;padding:30px;color:#69707c;">{{ $search !== '' ? 'No supplier matches “'.$search.'”.' : 'No suppliers yet — add your first one.' }}</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
    @include('partials.pagination', ['paginator' => $suppliers])
  </section>
@endsection
