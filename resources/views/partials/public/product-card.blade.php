@php
    /** @var \App\Models\Product $product  (expects brand, category + card aggregates loaded) */
    $stock = (int) ($product->stock_total ?? 0);
    $mode = \App\Support\ProductCard::mode($product);
    $tone = \App\Support\ProductCard::tone($product);
    $url = route('public.product.show', $product->slug);
    $compareIds = session('compare_ids', []);
    $cover = $product->coverImage;
@endphp
<article class="pcard"
         data-name="{{ $product->name }}"
         data-brand="{{ $product->brand?->slug }}"
         data-price="{{ (int) $product->price }}"
         data-stock="{{ $stock > 0 ? 'in' : 'out' }}">
  <a class="pcard-img" href="{{ $url }}">
    @if ($product->is_featured)
      <span class="pcard-flag badge badge-orange">Best Seller</span>
    @endif
    @if ($stock === 0)
      <span class="pcard-flag badge badge-gray" @if($product->is_featured) style="top:42px;" @endif>Out of Stock</span>
    @endif
    @if ($cover)
      <img src="{{ $cover->url('thumb') }}" alt="{{ $cover->alt ?: $product->name }}" loading="lazy">
    @else
      <img data-ph="{{ $product->name }}" data-tone="{{ $tone }}" data-mode="{{ $mode }}" alt="{{ $product->name }}">
    @endif
  </a>
  <div class="pcard-body">
    <div class="pcard-brand">{{ $product->brand?->name ?? 'Universe Tech' }}</div>
    <h3 class="pcard-name"><a href="{{ $url }}">{{ $product->name }}</a></h3>
    <div class="pcard-meta">{{ $product->short_description }}</div>
    <div class="pcard-foot">
      <div class="price">
        @if ($product->old_price && (float) $product->old_price > (float) $product->price)
          <s>{{ \App\Support\ProductCard::money($product->old_price) }}</s>
        @endif
        {{ \App\Support\ProductCard::money($product->price) }}
      </div>
      <button class="btn-cart js-add-cart" data-name="{{ $product->name }}" data-slug="{{ $product->slug }}"
              @if ($stock === 0) disabled title="Currently out of stock at every hub" @endif>Add to Cart</button>
    </div>
  </div>
</article>
