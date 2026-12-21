@extends('layouts.dashboard', ['dashSection' => 'account'])
@section('title', 'My Wishlist — Universe Tech')

@push('styles')
<style>
    /* ---- page-specific: wishlist ---- */
    .wish-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 16px; }
    .wish-card { background: #fff; border: 1px solid #d9dde2; border-radius: 9px; overflow: hidden; display: flex; flex-direction: column; box-shadow: 0 1px 2px rgba(15,25,40,.07); }
    .wish-card img { width: 100%; height: 172px; object-fit: cover; object-position: center bottom; display: block; }
    .wish-body { padding: 14px; display: flex; flex-direction: column; gap: 8px; flex: 1; }
    .wish-brand { font-size: 12px; font-weight: 700; letter-spacing: .8px; color: #9aa1ac; text-transform: uppercase; }
    .wish-name { font-size: 15px; font-weight: 700; margin: 0; }
    .wish-name a { color: #232a33; text-decoration: none; }
    .wish-name a:hover { color: #1b3a57; }
    .wish-meta { font-size: 12.5px; color: #69707c; }
    .wish-foot { margin-top: auto; display: flex; flex-direction: column; gap: 8px; }
    .wish-added { font-size: 11.5px; color: #9aa1ac; display: flex; justify-content: space-between; gap: 8px; }
    .wish-actions { display: flex; gap: 8px; }
    .wish-actions .btn { flex: 1; }
    .wish-actions .btn-remove { flex: 0 0 auto; }
    @media (max-width: 1200px) { .wish-grid { grid-template-columns: repeat(3, 1fr); } }
    @media (max-width: 992px) { .wish-grid { grid-template-columns: repeat(2, 1fr); } }
    @media (max-width: 576px) { .wish-grid { grid-template-columns: 1fr; } }
</style>
@endpush

@section('content')
  <div class="db-page-head">
    <div>
      <h1>My Wishlist</h1>
      <p>Track prices, get stock alerts and move things into your cart when you are ready</p>
    </div>
  </div>

  <div class="stat-grid">
    <div class="stat-card">
      <span class="stat-ico blue">♥</span>
      <span><span class="stat-value">{{ $total }}</span><br><span class="stat-label">Saved items</span></span>
    </div>
    <div class="stat-card">
      <span class="stat-ico green">✓</span>
      <span><span class="stat-value">{{ $inStock }}</span><br><span class="stat-label">In stock now</span></span>
    </div>
    <div class="stat-card">
      <span class="stat-ico orange">{{ \App\Support\Money::symbol() }}</span>
      <span><span class="stat-value">{{ \App\Support\ProductCard::money($value) }}</span><br><span class="stat-label">Total wishlist value</span></span>
    </div>
    <div class="stat-card">
      <span class="stat-ico red">↓</span>
      <span><span class="stat-value">{{ $saved > 0 ? \App\Support\ProductCard::money($saved) : \App\Support\Money::format(0) }}</span><br><span class="stat-label">Saved vs. listed price</span></span>
    </div>
  </div>

  @if ($items->isEmpty())
    <section class="db-panel">
      <div class="db-panel-body" style="text-align:center;padding:42px 20px;">
        <div style="font-size:36px;margin-bottom:10px;">♥</div>
        <p style="margin:0;font-weight:700;font-size:15px;">Your wishlist is empty</p>
        <p style="color:#69707c;font-size:13.5px;margin:6px 0 14px;">Tap <b>♥ Add to Wishlist</b> on any product page to track it here.</p>
        <a class="btn btn-orange" href="{{ route('public.category.show', 'laptop') }}">Find Something to Love</a>
      </div>
    </section>
  @else
    <div class="wish-grid">
      @foreach ($items as $item)
        @php
            $product = $item->product;
            if (! $product) { continue; }
            $stock = (int) $product->vendorStocks()->sum('quantity');
        @endphp
        <div class="wish-card">
          <a href="{{ route('public.product.show', $product->slug) }}">
            @if ($product->imageUrl('thumb'))
              <img src="{{ $product->imageUrl('thumb') }}" alt="{{ $product->coverImage?->alt ?: $product->name }}" loading="lazy">
            @else
            <img data-ph="{{ $product->name }}" data-tone="{{ \App\Support\ProductCard::tone($product) }}" data-mode="{{ \App\Support\ProductCard::mode($product) }}" alt="{{ $product->name }}">
            @endif
          </a>
          <div class="wish-body">
            <div class="wish-brand">{{ $product->brand?->name ?? 'Universe Tech' }}</div>
            <h3 class="wish-name"><a href="{{ route('public.product.show', $product->slug) }}">{{ $product->name }}</a></h3>
            <div class="wish-meta">{{ $product->short_description }}</div>
            <div class="wish-foot">
              <div class="wish-added">
                <span>Added {{ \App\Support\Clock::display($item->created_at, 'd M Y') }}</span>
                <span>{{ $stock > 0 ? 'In stock' : 'Out of stock' }}</span>
              </div>
              <div class="price">@if ($product->old_price)<s>{{ \App\Support\ProductCard::money($product->old_price) }}</s>@endif {{ \App\Support\ProductCard::money($product->price) }}</div>
              <div class="wish-actions">
                <button class="btn btn-sm js-add-cart" data-name="{{ $product->name }}" data-slug="{{ $product->slug }}" type="button" @if ($stock === 0) disabled @endif>Add to Cart</button>
                <form method="post" action="{{ route('account.wishlist.toggle') }}">
                  @csrf
                  <input type="hidden" name="product" value="{{ $product->slug }}">
                  <button class="btn btn-ghost btn-sm btn-remove" type="submit" title="Remove from wishlist">✕</button>
                </form>
              </div>
            </div>
          </div>
        </div>
      @endforeach
    </div>

    @include('partials.pagination', ['paginator' => $items])
  @endif
@endsection
