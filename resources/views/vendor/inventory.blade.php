@extends('layouts.dashboard', ['dashSection' => 'vendor'])
@section('title', 'Inventory — Universe Tech Vendor')

@push('styles')
<style>
    /* ---- merchant/inventory page-specific ---- */
    .cell-prod { display: flex; align-items: center; gap: 12px; }
    .inv-thumb { flex: none; width: 56px; height: 42px; border-radius: 6px; overflow: hidden; background: #f7f9fb; border: 1px solid #eef0f3; }
    .inv-thumb img { width: 100%; height: 100%; object-fit: cover; display: block; }
    .cell-prod b { display: block; font-size: 14px; }
    .cell-prod span { display: block; font-size: 12px; color: #69707c; letter-spacing: .4px; }
    .stock-ctrl { display: flex; align-items: center; gap: 8px; }
    table.db-table tbody tr.row-low { background: #fff8e6; }
    table.db-table tbody tr.row-low:hover { background: #fdf1d2; }
    table.db-table tbody tr.row-out { background: #fdece9; }
    table.db-table tbody tr.row-out:hover { background: #fbe1dc; }
    .chg { font-weight: 700; font-variant-numeric: tabular-nums; }
    .chg.up { color: #1e8e3e; }
    .chg.down { color: #d93025; }
    .mov-note { color: #69707c; font-size: 12.5px; }
    .inv-form-row { display: flex; gap: 8px; align-items: center; flex-wrap: wrap; }
    .inv-form-row input.qty-input { width: 74px; text-align: center; font-weight: 700; }
    .inv-form-row input.warranty-input { width: 64px; text-align: center; }
    .inv-form-row input.thresh-input { width: 64px; text-align: center; }
    .filter-row { display: flex; gap: 10px; flex-wrap: wrap; align-items: center; padding: 14px 18px; border-bottom: 1px solid #eef0f3; }
    .filter-row .input { flex: 1; min-width: 200px; max-width: 320px; }
</style>
@endpush

@section('content')
  <div class="db-page-head">
    <div>
      <h1>Inventory</h1>
      <p>Stock levels, warranty and low-stock thresholds — every change is movement-logged</p>
    </div>
    <a class="btn btn-ghost btn-sm" href="{{ route('vendor.products') }}">Stock a New Product →</a>
  </div>

  <section class="db-panel" style="margin-bottom:18px;">
    <form class="filter-row" method="get" action="{{ route('vendor.inventory') }}">
      <input class="input" type="search" name="q" value="{{ $search }}" placeholder="Search your stocked products or brands…">
      <select class="select" name="filter" onchange="this.form.submit()">
        <option value="">All stock</option>
        <option value="low" {{ $filter === 'low' ? 'selected' : '' }}>Low stock only</option>
        <option value="out" {{ $filter === 'out' ? 'selected' : '' }}>Out of stock only</option>
      </select>
      <button class="btn btn-sm" type="submit">Apply</button>
    </form>

    @if ($rows->isEmpty())
      <div class="db-panel-body" style="text-align:center;padding:42px 20px;">
        <div style="font-size:34px;margin-bottom:8px;">🏷️</div>
        <p style="margin:0;font-weight:700;">No stocked products yet</p>
        <p style="color:#69707c;font-size:13.5px;margin:4px 0 12px;">Browse the central catalog and add stock for the products your hub carries.</p>
        <a class="btn btn-orange btn-sm" href="{{ route('vendor.products') }}">Browse Products</a>
      </div>
    @else
      <div class="db-table-wrap">
        <table class="db-table">
          <thead><tr><th>Product</th><th>Central price</th><th>Stock / Warranty / Threshold</th><th>Status</th><th>Actions</th></tr></thead>
          <tbody>
            @foreach ($rows as $row)
              @php
                  $cls = $row->quantity === 0 ? 'row-out' : ($row->quantity <= max(1, $row->low_stock_threshold) ? 'row-low' : '');
              @endphp
              <tr class="{{ $cls }}">
                <td>
                  <div class="cell-prod">
                    <span class="inv-thumb">@if ($row->product?->imageUrl('thumb'))<img src="{{ $row->product->imageUrl('thumb') }}" alt="" loading="lazy">@else<img data-ph="{{ $row->product?->name }}" data-tone="{{ \App\Support\ProductCard::tone($row->product) }}" data-mode="{{ \App\Support\ProductCard::mode($row->product) }}" data-w="56" data-h="42" alt="">@endif</span>
                    <span>
                      <b>{{ \Illuminate\Support\Str::limit($row->product?->name ?? '—', 34) }}</b>
                      <span>{{ $row->product?->brand?->name }} · SKU UT-{{ str_pad((string) $row->product_id, 5, '0', STR_PAD_LEFT) }}</span>
                    </span>
                  </div>
                </td>
                <td class="num">{{ \App\Support\ProductCard::money($row->price_override ?? $row->product?->price) }}</td>
                <td>
                  <form class="inv-form-row" method="post" action="{{ route('vendor.inventory.update', $row) }}">
                    @csrf
                    <input class="input qty-input" type="number" name="quantity" value="{{ $row->quantity }}" min="0" required aria-label="Quantity">
                    <input class="input warranty-input" type="number" name="warranty_months" value="{{ $row->warranty_months }}" min="0" max="60" aria-label="Warranty months" title="Warranty (months)">
                    <input class="input thresh-input" type="number" name="low_stock_threshold" value="{{ $row->low_stock_threshold }}" min="0" aria-label="Low stock threshold" title="Low-stock threshold">
                    <label style="font-size:12px;color:#69707c;display:flex;gap:4px;align-items:center;">
                      <input type="hidden" name="is_active" value="0">
                      <input type="checkbox" name="is_active" value="1" {{ $row->is_active ? 'checked' : '' }}> live
                    </label>
                    <button class="btn btn-sm btn-orange" type="submit">Save</button>
                  </form>
                </td>
                <td>
                  @if ($row->quantity === 0)<span class="pill danger">Out</span>
                  @elseif ($cls === 'row-low')<span class="pill pending">Low</span>
                  @else<span class="pill success">In stock</span>@endif
                  @unless ($row->is_active)<span class="pill muted">Hidden</span>@endunless
                </td>
                <td><a class="btn btn-ghost btn-sm" href="{{ $row->product ? route('public.product.show', $row->product->slug) : '#' }}">View</a></td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>
      @include('partials.pagination', ['paginator' => $rows])
    @endif
  </section>

  <section class="db-panel">
    <div class="db-panel-head">
      <h2>Recent Stock Movements</h2>
      <span class="pill muted">adjustments · sales · returns</span>
    </div>
    @if ($movements->isEmpty())
      <div class="db-panel-body" style="padding:20px;color:#69707c;font-size:13.5px;">No stock movements recorded yet.</div>
    @else
      <div class="db-table-wrap">
        <table class="db-table">
          <thead><tr><th>Product</th><th>Type</th><th class="num">Change</th><th class="num">After</th><th>Note</th><th>When</th></tr></thead>
          <tbody>
            @foreach ($movements as $m)
              <tr>
                <td>{{ \Illuminate\Support\Str::limit($m->stock?->product?->name ?? '—', 30) }}</td>
                <td><span class="pill muted">{{ $m->type }}</span></td>
                <td class="num"><span class="chg {{ $m->quantity_change >= 0 ? 'up' : 'down' }}">{{ $m->quantity_change >= 0 ? '+' : '' }}{{ $m->quantity_change }}</span></td>
                <td class="num">{{ $m->quantity_after }}</td>
                <td><span class="mov-note">{{ \Illuminate\Support\Str::limit($m->note, 44) }}</span></td>
                <td>{{ \App\Support\Clock::display($m->created_at, 'd M, h:i A') }}</td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>
    @endif
  </section>
@endsection
