@extends('layouts.admin')
@section('title', 'Purchase Orders — Universe Tech Admin')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/inventory.css') }}">
@endpush

@section('content')
  <div class="db-page-head">
    <div>
      <h1>Purchase Orders</h1>
      <p>Buy stock from suppliers into a warehouse — ordering, partial / full receiving and moving-average cost are tracked per line.</p>
    </div>
    <div class="inv-head-actions">
      <a class="btn btn-ghost btn-sm" href="{{ route('admin.inventory.movements', ['type' => 'purchase']) }}">Purchase Movements</a>
      <a class="btn btn-orange btn-sm" href="{{ route('admin.inventory.purchase-orders.create') }}">+ New Purchase Order</a>
    </div>
  </div>

  <section class="db-panel">
    <div class="db-tabs">
      <a class="{{ $status === '' ? 'active' : '' }}" href="{{ route('admin.inventory.purchase-orders') }}">All <span class="badge-count">{{ $counts->sum() }}</span></a>
      @foreach ($statuses as $key => $meta)
        <a class="{{ $status === $key ? 'active' : '' }}" href="{{ route('admin.inventory.purchase-orders', ['status' => $key]) }}">{{ $meta[0] }} @if (($counts[$key] ?? 0) > 0)<span class="badge-count">{{ $counts[$key] }}</span>@endif</a>
      @endforeach
    </div>

    <form class="filter-row" method="get" action="{{ route('admin.inventory.purchase-orders') }}">
      @if ($status !== '')<input type="hidden" name="status" value="{{ $status }}">@endif
      <input class="input" type="search" name="q" value="{{ $search }}" placeholder="Search PO number or supplier…">
      <button class="btn btn-sm" type="submit">Search</button>
      @if ($search !== '' || $status !== '')
        <a class="btn btn-ghost btn-sm" href="{{ route('admin.inventory.purchase-orders') }}">Reset</a>
      @endif
    </form>

    <div class="db-table-wrap">
      <table class="db-table">
        <thead>
          <tr>
            <th>PO</th>
            <th>Supplier</th>
            <th>Warehouse</th>
            <th class="num">Lines</th>
            <th class="num">Total</th>
            <th class="num">Paid</th>
            <th class="num">Due</th>
            <th>Expected</th>
            <th>Status</th>
            <th></th>
          </tr>
        </thead>
        <tbody>
          @forelse ($orders as $po)
            <tr>
              <td><a href="{{ route('admin.inventory.purchase-orders.show', $po) }}"><b class="inv-mono">{{ $po->po_no }}</b></a><br><span class="inv-prod-meta">{{ \App\Support\Clock::display($po->created_at, 'd M Y') }}</span></td>
              <td>{{ $po->supplier?->name ?? '—' }}</td>
              <td>{{ $po->warehouse?->name ?? '—' }}<br><span class="inv-prod-meta inv-mono">{{ $po->warehouse?->code }}</span></td>
              <td class="num">{{ $po->items_count }}</td>
              <td class="num"><b>{{ \App\Support\ProductCard::money($po->total) }}</b></td>
              <td class="num">{{ \App\Support\ProductCard::money($po->paid_amount) }}</td>
              <td class="num" style="{{ $po->balanceDue() > 0 ? 'color:#b42318;font-weight:700;' : '' }}">{{ \App\Support\ProductCard::money($po->balanceDue()) }}</td>
              <td>{{ $po->expected_at ? $po->expected_at->format('d M Y') : '—' }}</td>
              <td><span class="pill {{ $po->statusClass() }}">{{ $po->statusLabel() }}</span></td>
              <td>
                <div class="inv-actions">
                  <a class="btn btn-ghost btn-sm" href="{{ route('admin.inventory.purchase-orders.show', $po) }}">View</a>
                  @if ($po->isEditable())
                    <a class="btn btn-ghost btn-sm" href="{{ route('admin.inventory.purchase-orders.edit', $po) }}">Edit</a>
                  @endif
                </div>
              </td>
            </tr>
          @empty
            <tr><td colspan="10" style="text-align:center;padding:30px;color:#69707c;">No purchase orders{{ $status !== '' || $search !== '' ? ' match' : ' yet' }}.</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
    @include('partials.pagination', ['paginator' => $orders])
  </section>
@endsection
