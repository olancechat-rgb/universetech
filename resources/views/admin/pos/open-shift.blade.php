@extends('layouts.pos')
@section('title', 'Open Shift — POS Terminal')

@section('content')
  <div class="pos-gate">
    <div class="pos-gate-card">
      <div class="pos-gate-ico">
        <svg viewBox="0 0 24 24" width="30" height="30" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="5" width="20" height="14" rx="2"/><path d="M2 10h20"/><path d="M6 15h4"/></svg>
      </div>
      <h1>Open a shift to start selling</h1>
      <p>POS sales are tied to a cash drawer shift. Pick the warehouse or showroom you are selling from and enter the cash you start the drawer with.</p>

      @if ($warehouses->isEmpty())
        <div class="pos-gate-empty">No active warehouse found. Ask an administrator to create one in <b>Inventory → Warehouses</b> first.</div>
      @else
        <form method="post" action="{{ route('admin.pos.shift.open') }}" class="pos-gate-form">
          @csrf
          <label class="pos-field">
            <span>Warehouse / Showroom</span>
            <select class="select" name="warehouse_id" id="posGateWarehouse" required>
              @foreach ($warehouses as $w)
                <option value="{{ $w->id }}" @selected((int) old('warehouse_id', $defaultWarehouseId) === $w->id)>{{ $w->name }} ({{ $w->code }})@if ($w->is_default) — default @endif</option>
              @endforeach
            </select>
          </label>
          <label class="pos-field">
            <span>Opening cash in drawer</span>
            <input class="input" type="number" name="opening_cash" step="0.01" min="0" value="{{ old('opening_cash', '0') }}" placeholder="0.00" autocomplete="off">
          </label>
          <button class="btn btn-block pos-btn-primary" type="submit">Open Shift &amp; Start Selling</button>
        </form>
      @endif

      <div class="pos-gate-links">
        <a href="{{ route('admin.pos.sales') }}">POS Sales</a>
        <span>·</span>
        <a href="{{ route('admin.pos.shifts') }}">Shift History</a>
        <span>·</span>
        <a href="{{ route('admin.dashboard') }}">Back to Admin</a>
      </div>
    </div>
  </div>
@endsection
