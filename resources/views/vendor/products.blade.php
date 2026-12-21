@extends('layouts.dashboard', ['dashSection' => 'vendor'])
@section('title', 'Central Catalog — Universe Tech Vendor')

@push('styles')
<style>
    /* ---- merchant/products page-specific ---- */
    .filter-row { display: flex; gap: 10px; flex-wrap: wrap; align-items: center; padding: 14px 18px; border-bottom: 1px solid #eef0f3; }
    .filter-row .input { flex: 1; min-width: 190px; max-width: 320px; }
    .filter-row .select { min-width: 150px; }
    .prod-cell { display: flex; align-items: center; gap: 12px; min-width: 240px; white-space: normal; }
    .prod-cell img { width: 46px; height: 46px; border-radius: 8px; border: 1px solid #eef0f3; flex: none; object-fit: cover; }
    .prod-name { font-weight: 600; font-size: 13.5px; }
    .prod-brand { font-size: 12px; color: #69707c; }
    .stock-info { font-size: 12.5px; color: #69707c; }
    .add-stock-form { display: flex; gap: 6px; align-items: center; flex-wrap: wrap; }
    .add-stock-form input { width: 62px; text-align: center; font-weight: 600; }
</style>
@endpush

@section('content')
  <div class="db-page-head">
    <div>
      <h1>Central Catalog</h1>
      <p>Universe Tech controls prices and listings centrally — stock any product here at your hub with your warranty</p>
    </div>
    <a class="btn btn-ghost btn-sm" href="{{ route('vendor.inventory') }}">My Inventory →</a>
  </div>

  <section class="db-panel">
    <form class="filter-row" method="get" action="{{ route('vendor.products') }}">
      <input class="input" type="search" name="q" value="{{ $search }}" placeholder="Search catalog products or brands…">
      <select class="select" name="category" onchange="this.form.submit()">
        <option value="">All categories</option>
        @foreach ($categories as $cat)
          <option value="{{ $cat->id }}" {{ (string) $category === (string) $cat->id ? 'selected' : '' }}>{{ $cat->name }}</option>
        @endforeach
      </select>
      <button class="btn btn-sm" type="submit">Apply</button>
    </form>

    @if ($products->isEmpty())
      <div class="db-panel-body" style="text-align:center;padding:42px 20px;">
        <p style="margin:0;font-weight:700;">No catalog products match</p>
        <p style="color:#69707c;font-size:13.5px;margin:4px 0 0;">Try a different search or category.</p>
      </div>
    @else
      <div class="db-table-wrap">
        <table class="db-table">
          <thead><tr><th>Product</th><th>Category</th><th>Central price</th><th>Network stock</th><th>Stock at my hub</th></tr></thead>
          <tbody>
            @foreach ($products as $product)
              @php $stocked = in_array($product->id, $stockedIds); @endphp
              <tr>
                <td>
                  <div class="prod-cell">
                    @if ($product->imageUrl('thumb'))
                      <img src="{{ $product->imageUrl('thumb') }}" alt="{{ $product->coverImage?->alt ?: $product->name }}" loading="lazy">
                    @else
                    <img data-ph="{{ $product->name }}" data-tone="{{ \App\Support\ProductCard::tone($product) }}" data-mode="{{ \App\Support\ProductCard::mode($product) }}" alt="">
                    @endif
                    <span>
                      <span class="prod-name">{{ \Illuminate\Support\Str::limit($product->name, 32) }}</span><br>
                      <span class="prod-brand">{{ $product->brand?->name }}</span>
                    </span>
                  </div>
                </td>
                <td>{{ $product->category?->name }}</td>
                <td class="num">{{ $money($product) }}</td>
                <td><span class="stock-info">{{ (int) ($product->total_stock ?? 0) }} pcs</span></td>
                <td>
                  @if ($stocked)
                    <span class="pill success">Stocked</span>
                    <a class="btn btn-ghost btn-sm" href="{{ route('vendor.inventory', ['q' => $product->name]) }}">Edit stock</a>
                  @else
                    <form class="add-stock-form" method="post" action="{{ route('vendor.inventory.store') }}">
                      @csrf
                      <input type="hidden" name="product" value="{{ $product->id }}">
                      <input class="input" type="number" name="quantity" value="10" min="0" required aria-label="Quantity" title="Initial qty">
                      <input class="input" type="number" name="warranty_months" value="12" min="0" max="60" required aria-label="Warranty months" title="Warranty (months)">
                      <button class="btn btn-sm btn-orange" type="submit" title="Add to my hub inventory with this quantity and warranty">+ Stock it</button>
                    </form>
                  @endif
                </td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>
      @include('partials.pagination', ['paginator' => $products])
    @endif
  </section>
@endsection
