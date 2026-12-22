@extends('layouts.admin')
@section('title', 'Branches & Hubs — Universe Tech Admin')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/branches.css') }}">
@endpush

@php
    $canManage = (bool) auth('admin')->user()?->role?->hasPermission('branch.manage');
    $stockOf = fn ($id) => $stock[$id] ?? ['skus' => 0, 'units' => 0, 'value' => 0.0, 'low' => 0, 'out' => 0];
@endphp

@section('content')
  <div class="db-page-head">
    <div>
      <h1>Branches &amp; Hubs</h1>
      <p>Every stock location in the network — company branches, showrooms, the central warehouse and the vendor hubs (each hub is a warehouse row linked to one vendor).</p>
    </div>
    <div class="br-head-actions">
      <a class="btn btn-ghost btn-sm" href="{{ route('admin.branches.dashboard') }}">Branch Dashboard</a>
      <a class="btn btn-ghost btn-sm" href="{{ route('admin.branches.stock') }}">Stock Matrix</a>
      <a class="btn btn-ghost btn-sm" href="{{ route('admin.branches.reports.pl') }}">Branch P&amp;L</a>
      @if ($canManage)
        <a class="btn btn-orange btn-sm" href="{{ route('admin.branches.create') }}">+ Add Branch / Hub</a>
      @endif
    </div>
  </div>

  <div class="br-facts">
    <div class="br-fact"><span class="k">Locations</span><span class="v">{{ $counts['total'] }}</span><span class="s">{{ $counts['own'] }} own · {{ $counts['hub'] }} vendor hubs</span></div>
    <div class="br-fact"><span class="k">Active</span><span class="v green">{{ $counts['active'] }}</span><span class="s">open for stock &amp; sales</span></div>
    <div class="br-fact"><span class="k">Stock value</span><span class="v blue">{{ \App\Support\ProductCard::money(array_sum(array_map(fn ($r) => $r['value'], $stock))) }}</span><span class="s">qty × moving-average cost · all locations</span></div>
    <div class="br-fact"><span class="k">Sales this month</span><span class="v">{{ \App\Support\ProductCard::money($salesTotals['total_sales']) }}</span><span class="s">POS + online hubs · {{ \Carbon\Carbon::parse($salesFrom)->format('d M') }} – {{ \Carbon\Carbon::parse($salesTo)->format('d M Y') }}</span></div>
    <div class="br-fact"><span class="k">Low / out of stock</span><span class="v {{ (array_sum(array_map(fn ($r) => $r['low'], $stock)) + array_sum(array_map(fn ($r) => $r['out'], $stock))) > 0 ? 'orange' : '' }}">{{ array_sum(array_map(fn ($r) => $r['low'], $stock)) }} low · {{ array_sum(array_map(fn ($r) => $r['out'], $stock)) }} out</span><span class="s">stock rows at or under threshold</span></div>
  </div>

  <section class="db-panel">
    <form class="filter-row" method="get" action="{{ route('admin.branches.index') }}">
      <input class="input" type="search" name="q" value="{{ $search }}" placeholder="Search name, code, city or area…">
      <select class="select" name="type" style="max-width:180px;" aria-label="Type">
        <option value="">All types</option>
        @foreach (\App\Models\Warehouse::TYPES as $key => $label)
          <option value="{{ $key }}" @selected($type === $key)>{{ $label }}</option>
        @endforeach
      </select>
      <select class="select" name="status" style="max-width:150px;" aria-label="Status">
        <option value="">Any status</option>
        <option value="active" @selected($status === 'active')>Active</option>
        <option value="inactive" @selected($status === 'inactive')>Inactive</option>
      </select>
      <button class="btn btn-sm" type="submit">Search</button>
      @if ($search !== '' || $type !== '' || $status !== '')
        <a class="btn btn-ghost btn-sm" href="{{ route('admin.branches.index') }}">Reset</a>
      @endif
    </form>

    <div class="db-table-wrap">
      <table class="db-table">
        <thead>
          <tr>
            <th>Location</th>
            <th>Type</th>
            <th>City / Area</th>
            <th>Manager / Vendor</th>
            <th class="br-num">Stock</th>
            <th class="br-num">Sales this month</th>
            <th>Status</th>
            <th></th>
          </tr>
        </thead>
        <tbody>
          @forelse ($warehouses as $w)
            @php
              $s = $stockOf($w->id);
              $sr = $salesRows[$w->id] ?? null;
            @endphp
            <tr class="{{ $w->is_active ? '' : 'br-dim' }}">
              <td>
                <a href="{{ route('admin.branches.dashboard', ['branch' => $w->id]) }}"><b>{{ $w->name }}</b></a>
                <span class="br-sub"><span class="br-mono">{{ $w->code }}</span>@if ($w->is_default) · <span class="pill info" style="font-size:10px;">Default</span>@endif</span>
              </td>
              <td><span class="br-tag {{ $w->type }}">{{ $w->typeLabel() }}</span></td>
              <td>
                {{ collect([$w->city, $w->area])->filter()->implode(', ') ?: '—' }}
                @if ($w->division)<span class="br-sub">{{ $w->division }}</span>@endif
              </td>
              <td>
                @if ($w->isHub() && $w->vendor)
                  <b>{{ $w->vendor->shop_name }}</b>
                  <span class="br-sub">Vendor hub · {{ $w->vendor->status }}</span>
                @else
                  {{ $w->manager->name ?? '—' }}
                  @if ($w->manager?->email)<span class="br-sub">{{ $w->manager->email }}</span>@endif
                @endif
              </td>
              <td class="br-num">
                <b>{{ number_format($s['units']) }}</b> pcs
                <span class="br-sub">{{ \App\Support\ProductCard::money($s['value']) }} · {{ $s['skus'] }} SKUs</span>
                @if ($s['low'] > 0 || $s['out'] > 0)
                  <span class="br-sub"><span style="color:#b45309;">{{ $s['low'] }} low</span> · <span style="color:#b42318;">{{ $s['out'] }} out</span></span>
                @endif
              </td>
              <td class="br-num">
                @if ($sr)
                  <b>{{ \App\Support\ProductCard::money($sr['total_sales'] - $sr['returns']) }}</b>
                  <span class="br-sub">POS {{ \App\Support\ProductCard::money($sr['pos_sales']) }} · Online {{ \App\Support\ProductCard::money($sr['online_sales']) }}@if ($sr['returns'] > 0) · Ret {{ \App\Support\ProductCard::money($sr['returns']) }}@endif</span>
                @else
                  <span class="br-muted">—</span>
                @endif
              </td>
              <td><span class="pill {{ $w->is_active ? 'success' : 'muted' }}">{{ $w->is_active ? 'Active' : 'Inactive' }}</span></td>
              <td>
                <div class="br-actions">
                  <a class="btn btn-ghost btn-sm" href="{{ route('admin.branches.dashboard', ['branch' => $w->id]) }}">Dashboard</a>
                  <a class="btn btn-ghost btn-sm" href="{{ route('admin.branches.stock', ['branch' => $w->id]) }}">Stock</a>
                  @if ($canManage)
                    <a class="btn btn-ghost btn-sm" href="{{ route('admin.branches.edit', $w) }}">Edit</a>
                    <form method="post" action="{{ route('admin.branches.toggle', $w) }}">
                      @csrf
                      <button class="btn btn-ghost btn-sm" type="submit">{{ $w->is_active ? 'Deactivate' : 'Activate' }}</button>
                    </form>
                  @endif
                </div>
              </td>
            </tr>
          @empty
            <tr>
              <td colspan="8" class="br-empty">
                {{ $search !== '' || $type !== '' || $status !== '' ? 'No branch or hub matches your filter.' : 'No locations yet — add your first branch or hub.' }}
              </td>
            </tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </section>
@endsection
