@extends('layouts.admin')
@section('title', 'Courier Consignments — Universe Tech Admin')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/courier.css') }}">
@endpush

@section('content')
  @php
    $canManage = auth('admin')->user()?->role?->hasPermission('courier.manage');
    $toneClass = ['info' => 'info', 'pending' => 'pending', 'warn' => 'pending', 'success' => 'success', 'danger' => 'danger', 'muted' => 'muted'];
  @endphp

  <div class="db-page-head">
    <div>
      <h1>Courier Consignments</h1>
      <p>Every parcel booked with a courier — {{ $total }} in total. API couriers (Pathao, Steadfast, RedX) can be re-checked any time with <b>Sync now</b>; manual couriers are updated by hand.</p>
    </div>
    <div class="cr-actions">
      <span class="pill {{ $autoStatus ? 'success' : 'muted' }}">Auto status sync: {{ $autoStatus ? 'ON' : 'OFF' }}</span>
      <a class="btn btn-ghost btn-sm" href="{{ route('admin.couriers.index') }}">Couriers</a>
      <a class="btn btn-ghost btn-sm" href="{{ route('admin.couriers.logs') }}">API Logs</a>
    </div>
  </div>

  <div style="display:flex;gap:10px;align-items:flex-start;justify-content:space-between;flex-wrap:wrap;">
    <div class="cr-tabs">
      <a class="cr-tab {{ $status === '' ? 'active' : '' }}" href="{{ route('admin.couriers.consignments', array_filter(['courier' => $courierCode, 'q' => $q])) }}">All <span class="n">{{ $total }}</span></a>
      @foreach (\App\Models\CourierConsignment::STATUSES as $skey => [$slabel, $stone])
        <a class="cr-tab {{ $status === $skey ? 'active' : '' }} {{ $stone === 'danger' ? 'danger' : '' }}" href="{{ route('admin.couriers.consignments', array_filter(['status' => $skey, 'courier' => $courierCode, 'q' => $q])) }}">{{ $slabel }} <span class="n">{{ (int) ($counts[$skey] ?? 0) }}</span></a>
      @endforeach
    </div>
    @if ($canManage)
      <form method="post" action="{{ route('admin.couriers.consignments.sync-all') }}" style="margin:0;">
        @csrf
        <button class="btn btn-orange btn-sm" type="submit" title="Ask every API courier for the latest status of its open consignments">⟳ Sync all open</button>
      </form>
    @endif
  </div>

  <section class="db-panel">
    <form class="filter-row" method="get" action="{{ route('admin.couriers.consignments') }}" style="display:flex;gap:10px;padding:14px 18px;border-bottom:1px solid #eef0f3;flex-wrap:wrap;align-items:center;">
      @if ($status !== '')<input type="hidden" name="status" value="{{ $status }}">@endif
      <input class="input" style="flex:1;min-width:220px;max-width:320px;" type="search" name="q" value="{{ $q }}" placeholder="Search order no, tracking code, recipient name or phone…">
      <select class="select" name="courier" style="flex:0 0 auto;width:auto;min-width:170px;">
        <option value="">All couriers</option>
        @foreach ($couriers as $c)
          <option value="{{ $c->code }}" @selected($courierCode === $c->code)>{{ $c->name }}</option>
        @endforeach
      </select>
      <button class="btn btn-sm" type="submit">Filter</button>
      @if ($q !== '' || $courierCode !== '')
        <a class="btn btn-ghost btn-sm" href="{{ route('admin.couriers.consignments', array_filter(['status' => $status])) }}">Clear</a>
      @endif
    </form>

    <div class="db-table-wrap">
      <table class="db-table">
        <thead>
          <tr>
            <th>Consignment</th>
            <th>Order</th>
            <th>Recipient</th>
            <th class="cr-num">COD</th>
            <th class="cr-num">Weight</th>
            <th>Status</th>
            <th>Last sync</th>
            <th></th>
          </tr>
        </thead>
        <tbody>
          @forelse ($consignments as $c)
            <tr>
              <td>
                <b>{{ $c->courier_name }}</b>
                <span class="cr-sub"><span class="cr-code">{{ $c->trackingLabel() }}</span></span>
              </td>
              <td>
                @if ($c->order)
                  <a class="cr-order-link" href="{{ route('admin.orders.show', $c->order) }}">{{ $c->order->order_no }}</a>
                  <span class="cr-sub">{{ \App\Support\Clock::display($c->booked_at ?? $c->created_at, 'd M Y, H:i') }}</span>
                @else
                  <span class="cr-muted">Order removed</span>
                @endif
              </td>
              <td>{{ $c->recipient_name }}<span class="cr-sub">{{ $c->recipient_phone }}</span></td>
              <td class="cr-num">{{ \App\Support\ProductCard::money((float) $c->cod_amount) }}</td>
              <td class="cr-num">{{ $c->weight ? rtrim(rtrim(number_format((float) $c->weight, 2), '0'), '.').' kg' : '—' }}</td>
              <td>
                <span class="pill {{ $toneClass[$c->statusTone()] ?? 'muted' }}">{{ $c->statusLabel() }}</span>
                @if ($c->courier_status)
                  <span class="cr-sub">{{ \Illuminate\Support\Str::limit($c->courier_status, 34) }}</span>
                @endif
              </td>
              <td style="white-space:nowrap;">{{ $c->last_synced_at ? \App\Support\Clock::display($c->last_synced_at, 'd M, H:i') : '—' }}</td>
              <td>
                <div class="cr-actions">
                  <a class="btn btn-ghost btn-sm" href="{{ route('admin.couriers.consignments.show', $c) }}">View</a>
                  @if ($canManage && $c->isOpen() && $c->courier?->isApi())
                    <form method="post" action="{{ route('admin.couriers.consignments.sync', $c) }}">
                      @csrf
                      <button class="btn btn-ghost btn-sm" type="submit">Sync now</button>
                    </form>
                  @endif
                </div>
              </td>
            </tr>
          @empty
            <tr>
              <td colspan="8" class="cr-empty-box">
                No consignments yet — open any web order in <a href="{{ route('admin.orders') }}">Order Management</a> and use the <b>Book Courier</b> box in its Shipment panel.
              </td>
            </tr>
          @endforelse
        </tbody>
      </table>
    </div>
    @include('partials.pagination', ['paginator' => $consignments, 'noun' => 'consignments'])
  </section>
@endsection
