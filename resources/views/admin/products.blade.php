@extends('layouts.admin')
@section('title', 'Products — Universe Tech Admin')

@section('content')
  <div class="db-page-head">
    <div>
      <h1>Products</h1>
      <p>Central catalog — prices and info controlled here, total stock counts every warehouse &amp; hub</p>
    </div>
    <div style="display:flex;gap:8px;flex-wrap:wrap;">
      <a class="btn btn-sm" href="{{ route('admin.categories') }}">Categories</a>
      <a class="btn btn-orange btn-sm" href="{{ route('admin.products.create') }}">+ Add New Product</a>
    </div>
  </div>

  <section class="db-panel">
    <form class="filter-row" method="get" action="{{ route('admin.products') }}">
      <input class="input" type="search" name="q" value="{{ $search }}" placeholder="Search name, model or slug…">
      <button class="btn btn-sm" type="submit">Search</button>
      @if ($search || request('category'))
        <a class="btn btn-ghost btn-sm" href="{{ route('admin.products') }}">Reset</a>
      @endif
    </form>

    <div class="db-table-wrap">
      <table class="db-table">
        <thead><tr><th>Product</th><th>Category</th><th>Brand</th><th class="num">Price</th><th class="num">Total stock</th><th>Flags</th><th></th></tr></thead>
        <tbody>
          @forelse ($products as $product)
            <tr>
              <td>
                <a href="{{ route('admin.products.edit', $product) }}" style="color:var(--text);text-decoration:none;display:flex;gap:10px;align-items:center;">
                  @if ($product->imageUrl('thumb'))
                    <img src="{{ $product->imageUrl('thumb') }}" alt="" loading="lazy" style="width:44px;height:44px;object-fit:cover;border-radius:6px;border:1px solid #eef0f3;flex:none;">
                  @else
                  <img data-ph="{{ $product->name }}" data-tone="{{ \App\Support\ProductCard::tone($product) }}" data-mode="{{ \App\Support\ProductCard::mode($product) }}" data-w="44" data-h="44" alt="" style="border-radius:6px;border:1px solid #eef0f3;flex:none;">
                  @endif
                  <span><b>{{ \Illuminate\Support\Str::limit($product->name, 34) }}</b><br><span style="font-size:12px;color:#69707c;">{{ $product->model_number ?: $product->slug }} @if ($product->serial_number) · SN: {{ $product->serial_number }}@endif</span></span>
                </a>
              </td>
              <td>{{ $product->category?->name }}</td>
              <td>{{ $product->brand?->name }}</td>
              <td class="num"><b>{{ \App\Support\ProductCard::money($product->price) }}</b>@if ($product->old_price)<br><span style="font-size:11.5px;color:#69707c;text-decoration:line-through;">{{ \App\Support\ProductCard::money($product->old_price) }}</span>@endif</td>
              <td class="num">@if ((int) $product->network_stock > 0)<span class="pill success" style="font-weight:700;">{{ (int) $product->network_stock }}</span>@else<span class="pill danger">0</span>@endif</td>
              <td>
                @if ($product->is_active)<span class="pill success">Active</span>@else<span class="pill danger">Off</span>@endif
                @if ($product->is_featured)<span class="pill info">Featured</span>@endif
              </td>
              <td style="white-space:nowrap;">
                <a class="btn btn-ghost btn-sm" href="{{ route('admin.products.edit', $product) }}">Edit</a>
                <form method="post" action="{{ route('admin.products.toggle', $product) }}" style="display:inline;">
                  @csrf
                  <button class="btn btn-ghost btn-sm" type="submit">{{ $product->is_active ? 'Deactivate' : 'Activate' }}</button>
                </form>
                <form method="post" action="{{ route('admin.products.featured', $product) }}" style="display:inline;">
                  @csrf
                  <button class="btn btn-ghost btn-sm" type="submit">{{ $product->is_featured ? 'Unfeature' : 'Feature' }}</button>
                </form>
              </td>
            </tr>
          @empty
            <tr><td colspan="7" style="text-align:center;padding:30px;color:#69707c;">No products match.</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
    @include('partials.pagination', ['paginator' => $products])
  </section>
@endsection
