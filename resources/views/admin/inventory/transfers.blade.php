@extends('layouts.admin')
@section('title', 'Stock Transfers — Universe Tech Admin')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/inventory.css') }}">
@endpush

@section('content')
  <div class="db-page-head">
    <div>
      <h1>Stock Transfers</h1>
      <p>Move stock between warehouses or replenish a vendor hub. Draft → Dispatch (stock leaves the source) → Complete (stock arrives at the destination).</p>
    </div>
    <div class="inv-head-actions">
      <a class="btn btn-ghost btn-sm" href="{{ route('admin.inventory.movements', ['type' => 'transfer_out']) }}">Transfer Movements</a>
      <a class="btn btn-orange btn-sm" href="{{ route('admin.inventory.transfers.create') }}">+ New Transfer</a>
    </div>
  </div>

  <section class="db-panel">
    <div class="db-tabs">
      <a class="{{ $status === '' ? 'active' : '' }}" href="{{ route('admin.inventory.transfers') }}">All <span class="badge-count">{{ $counts->sum() }}</span></a>
      @foreach ($statuses as $key => $meta)
        <a class="{{ $status === $key ? 'active' : '' }}" href="{{ route('admin.inventory.transfers', ['status' => $key]) }}">{{ $meta[0] }} @if (($counts[$key] ?? 0) > 0)<span class="badge-count">{{ $counts[$key] }}</span>@endif</a>
      @endforeach
    </div>

    <div class="db-table-wrap">
      <table class="db-table">
        <thead>
          <tr>
            <th>Transfer</th>
            <th>From → To</th>
            <th class="num">Lines</th>
            <th class="num">Units</th>
            <th>Status</th>
            <th>Created</th>
            <th>Dispatched</th>
            <th>Completed</th>
            <th></th>
          </tr>
        </thead>
        <tbody>
          @forelse ($transfers as $transfer)
            <tr>
              <td>
                <a href="{{ route('admin.inventory.transfers.show', $transfer) }}"><b class="inv-mono">{{ $transfer->transfer_no }}</b></a>
                @if ($transfer->isVendorDest())<br><span class="inv-prod-meta">Hub replenishment</span>@endif
              </td>
              <td>
                {{ $transfer->fromWarehouse?->name ?? '—' }}
                <span class="inv-prod-meta">→</span>
                <b>{{ $transfer->to_warehouse_id ? ($transfer->toWarehouse?->name ?? '—') : ($transfer->toVendor?->shop_name ?? '—') }}</b>
              </td>
              <td class="num">{{ $transfer->items_count }}</td>
              <td class="num"><b>{{ number_format((int) $transfer->units) }}</b></td>
              <td><span class="pill {{ $transfer->statusClass() }}">{{ $transfer->statusLabel() }}</span></td>
              <td>{{ \App\Support\Clock::display($transfer->created_at, 'd M Y') }}<br><span class="inv-prod-meta">{{ $transfer->creator?->name }}</span></td>
              <td>{{ $transfer->sent_at ? \App\Support\Clock::display($transfer->sent_at, 'd M Y, h:i A') : '—' }}</td>
              <td>{{ $transfer->completed_at ? \App\Support\Clock::display($transfer->completed_at, 'd M Y, h:i A') : '—' }}</td>
              <td>
                <div class="inv-actions">
                  <a class="btn btn-ghost btn-sm" href="{{ route('admin.inventory.transfers.show', $transfer) }}">View</a>
                </div>
              </td>
            </tr>
          @empty
            <tr><td colspan="9" style="text-align:center;padding:30px;color:#69707c;">No transfers{{ $status !== '' ? ' with this status' : '' }} yet.</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
    @include('partials.pagination', ['paginator' => $transfers])
  </section>
@endsection
