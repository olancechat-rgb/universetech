@extends('layouts.admin')
@section('title', 'Warehouses — Universe Tech Admin')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/inventory.css') }}">
@endpush

@section('content')
  <div class="db-page-head">
    <div>
      <h1>Warehouses</h1>
      <p>Company-owned stock locations — central warehouse, branches and showrooms. The default warehouse is pre-selected across the inventory screens and will be the POS default.</p>
    </div>
    <div class="inv-head-actions">
      <a class="btn btn-ghost btn-sm" href="{{ route('admin.inventory.stock') }}">Stock Overview</a>
      <a class="btn btn-orange btn-sm" href="{{ route('admin.inventory.warehouses.create') }}">+ Add Warehouse</a>
    </div>
  </div>

  @php
    $activeCount = $warehouses->where('is_active', true)->count();
    $default = $warehouses->firstWhere('is_default', true);
    $totalUnits = (int) $warehouses->sum('stock_units');
    $totalSkus = (int) $warehouses->sum('stock_count');
  @endphp

  <div class="stat-grid" style="margin-bottom:16px;">
    <div class="stat-card"><span class="stat-ico blue">🏬</span><span><span class="stat-value">{{ $warehouses->count() }}</span><br><span class="stat-label">Total locations</span></span></div>
    <div class="stat-card"><span class="stat-ico green">✅</span><span><span class="stat-value">{{ $activeCount }}</span><br><span class="stat-label">Active</span></span></div>
    <div class="stat-card"><span class="stat-ico orange">📦</span><span><span class="stat-value">{{ number_format($totalUnits) }}</span><br><span class="stat-label">Units on hand</span></span></div>
    <div class="stat-card"><span class="stat-ico blue">🏷️</span><span><span class="stat-value">{{ $default?->code ?? '—' }}</span><br><span class="stat-label">Default warehouse</span></span></div>
  </div>

  <section class="db-panel">
    <div class="db-panel-head">
      <h2>All Warehouses</h2>
      <span class="pill muted">{{ $warehouses->count() }} {{ \Illuminate\Support\Str::plural('location', $warehouses->count()) }}</span>
    </div>

    <form class="filter-row" method="get" action="{{ route('admin.inventory.warehouses') }}">
      <input class="input" type="search" name="q" value="{{ $search }}" placeholder="Search name, code, city or area…">
      <button class="btn btn-sm" type="submit">Search</button>
      @if ($search !== '')
        <a class="btn btn-ghost btn-sm" href="{{ route('admin.inventory.warehouses') }}">Reset</a>
      @endif
    </form>

    <div class="db-table-wrap">
      <table class="db-table">
        <thead>
          <tr>
            <th>Code</th>
            <th>Warehouse</th>
            <th>Type</th>
            <th>Location</th>
            <th>Phone</th>
            <th>Manager</th>
            <th class="num">SKUs</th>
            <th class="num">Units</th>
            <th>Status</th>
            <th></th>
          </tr>
        </thead>
        <tbody>
          @forelse ($warehouses as $warehouse)
            <tr class="{{ $warehouse->is_active ? '' : 'inv-dim' }}">
              <td><span class="inv-code-tag">{{ $warehouse->code }}</span></td>
              <td>
                <a href="{{ route('admin.inventory.warehouses.edit', $warehouse) }}"><b>{{ $warehouse->name }}</b></a>
                @if ($warehouse->is_default)<span class="inv-def-badge">Default</span>@endif
              </td>
              <td>{{ $warehouse->typeLabel() }}</td>
              <td>{{ collect([$warehouse->area, $warehouse->city, $warehouse->division])->filter()->implode(', ') ?: '—' }}</td>
              <td>{{ $warehouse->phone ?: '—' }}</td>
              <td>{{ $warehouse->manager?->name ?? '—' }}</td>
              <td class="num">{{ number_format((int) $warehouse->stock_count) }}</td>
              <td class="num"><b>{{ number_format((int) $warehouse->stock_units) }}</b></td>
              <td><span class="pill {{ $warehouse->is_active ? 'success' : 'muted' }}">{{ $warehouse->is_active ? 'Active' : 'Inactive' }}</span></td>
              <td>
                <div class="inv-actions">
                  <a class="btn btn-ghost btn-sm" href="{{ route('admin.inventory.warehouses.edit', $warehouse) }}">Edit</a>
                  <a class="btn btn-ghost btn-sm" href="{{ route('admin.inventory.stock', ['warehouse' => $warehouse->id]) }}">Stock</a>
                  @if (! $warehouse->is_default)
                    <form method="post" action="{{ route('admin.inventory.warehouses.default', $warehouse) }}">
                      @csrf
                      <button class="btn btn-ghost btn-sm" type="submit" @disabled(! $warehouse->is_active) title="Make this the default warehouse">Make default</button>
                    </form>
                  @endif
                  <form method="post" action="{{ route('admin.inventory.warehouses.toggle', $warehouse) }}">
                    @csrf
                    <button class="btn btn-ghost btn-sm" type="submit" @disabled($warehouse->is_default && $warehouse->is_active) title="{{ $warehouse->is_default && $warehouse->is_active ? 'The default warehouse cannot be deactivated' : '' }}">{{ $warehouse->is_active ? 'Deactivate' : 'Activate' }}</button>
                  </form>
                </div>
              </td>
            </tr>
          @empty
            <tr><td colspan="10" style="text-align:center;padding:30px;color:#69707c;">{{ $search !== '' ? 'No warehouse matches “'.$search.'”.' : 'No warehouses yet — add your first one.' }}</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </section>
@endsection
