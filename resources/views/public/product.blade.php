@extends('layouts.public')

@php
    $stock = (int) ($product->stock_total ?? 0);
    $rating = round((float) ($product->rating_avg ?? 0), 1);
    $reviewCount = (int) ($product->reviews_count ?? 0);
    $mode = \App\Support\ProductCard::mode($product);
    $tone = \App\Support\ProductCard::tone($product);
    $save = ($product->old_price && (float) $product->old_price > (float) $product->price) ? (float) $product->old_price - (float) $product->price : 0;
    $specsByGroup = $product->specsByGroup();
@endphp

@section('title', $product->name.' — Price in Bangladesh | Universe Tech')
@section('description', \Illuminate\Support\Str::limit($product->short_description ?: $product->name, 155))

@push('styles')
<style>
    /* ---- product detail page ---- */
    .pd-layout { display: grid; grid-template-columns: minmax(0, 1.05fr) minmax(0, 1fr); gap: 20px; margin-top: 4px; }

    .gallery { background: #fff; border: 1px solid var(--line); border-radius: var(--radius-lg); padding: 12px; box-shadow: var(--shadow-sm); position: sticky; top: 118px; align-self: start; }
    .gal-main { border-radius: var(--radius); overflow: hidden; border: 1px solid var(--line); background: #fff; }
    .gal-main img { width: 100%; display: block; aspect-ratio: 4 / 3; object-fit: contain; background: #fff; }
    .gal-thumbs { display: grid; grid-template-columns: repeat(4, 1fr); gap: 10px; margin-top: 10px; }
    .gal-thumb { border: 2px solid var(--line); border-radius: var(--radius); overflow: hidden; padding: 3px; background: #fff; cursor: pointer; }
    .gal-thumb img { width: 100%; height: 74px; object-fit: cover; }
    .gal-thumb:hover { border-color: var(--line-strong); }
    .gal-thumb.active { border-color: var(--orange); }
    .gal-note { font-size: 12.5px; color: var(--muted); margin-top: 10px; text-align: center; }

    .pd-info { background: #fff; border: 1px solid var(--line); border-radius: var(--radius-lg); padding: 20px 22px; box-shadow: var(--shadow-sm); }
    .pd-brand { font-size: 12px; font-weight: 700; letter-spacing: 1px; text-transform: uppercase; color: var(--muted); }
    .pd-name { font-size: 24px; font-weight: 800; margin: 6px 0 6px; line-height: 1.3; }
    .pd-model { font-size: 13px; color: var(--muted); margin-bottom: 10px; }
    .pd-model b { color: var(--text); }

    .pd-rating { display: flex; align-items: center; gap: 8px; font-size: 13.5px; color: var(--muted); flex-wrap: wrap; }
    .stars { display: inline-flex; gap: 2px; color: var(--yellow); }
    .stock-line { display: flex; align-items: center; gap: 8px; margin: 12px 0 0; font-size: 13.5px; }
    .stock-line svg { color: var(--green); flex: none; }

    .pd-price-row { display: flex; align-items: center; gap: 12px; flex-wrap: wrap; margin: 14px 0 2px; padding: 14px 0; border-top: 1px solid var(--line); border-bottom: 1px solid var(--line); }
    .pd-price-row .price { font-size: 27px; }
    .save-badge { display: inline-flex; align-items: center; gap: 6px; background: #fce8e6; color: var(--red); font-weight: 700; font-size: 12.5px; padding: 3px 10px; border-radius: 999px; }
    .pd-price-note { font-size: 12.5px; color: var(--muted); width: 100%; }

    .emi-box { background: var(--blue-soft); border: 1px dashed var(--blue); padding: 10px 14px; border-radius: var(--radius); font-size: 13.5px; color: #123c6b; margin-top: 12px; }
    .emi-box b { color: var(--blue-600); }

    .buy-row { display: flex; align-items: center; gap: 12px; flex-wrap: wrap; margin: 16px 0 6px; }
    .buy-row .btn { flex: 1 1 180px; }
    .buy-links { display: flex; gap: 16px; font-size: 13.5px; font-weight: 600; margin-bottom: 14px; flex-wrap: wrap; }

    /* ---- attribute selectors (OpenCart-style) ---- */
    .attr-block { display: grid; gap: 12px; margin: 14px 0 4px; }
    .attr-line { display: flex; align-items: center; gap: 12px; flex-wrap: wrap; }
    .attr-label { flex: none; font-size: 14px; font-weight: 600; color: var(--text); min-width: 52px; }
    .attr-value-name { font-size: 14px; font-weight: 700; color: var(--text); }
    .swatches, .pills { display: flex; gap: 8px; flex-wrap: wrap; }
    .swatch input, .pill input { position: absolute; opacity: 0; pointer-events: none; }
    .swatch { position: relative; display: inline-flex; cursor: pointer; }
    .swatch .sw-dot {
      width: 30px; height: 30px; border-radius: 50%; border: 1px solid #d5d9df;
      display: block; box-shadow: inset 0 0 0 2px #fff; transition: box-shadow .15s, transform .15s;
    }
    .swatch .sw-dot.bordered { box-shadow: inset 0 0 0 2px #fff, inset 0 0 0 4px #10161f; }
    .swatch input:checked + .sw-dot {
      box-shadow: 0 0 0 2px #fff, 0 0 0 4px var(--orange);
      transform: scale(1.08);
    }
    .swatch input:focus-visible + .sw-dot { box-shadow: 0 0 0 2px #fff, 0 0 0 4px var(--blue); }
    .pill { position: relative; display: inline-flex; cursor: pointer; }
    .pill .pl-btn {
      display: inline-flex; align-items: center; justify-content: center;
      min-width: 44px; padding: 7px 14px; border-radius: 10px;
      border: 1px solid #d5d9df; background: #fff; font-size: 13.5px; font-weight: 600; color: var(--text);
      transition: .15s;
    }
    .pill .pl-btn:hover { border-color: var(--faint); }
    .pill input:checked + .pl-btn {
      background: var(--orange-soft); border: 2px solid var(--orange); color: var(--orange-600);
      padding: 6px 13px; font-weight: 700;
    }
    .pill input:focus-visible + .pl-btn { border-color: var(--blue); }

    .pd-h { font-size: 15px; font-weight: 800; margin: 8px 0 10px; }
    .kf-list li { position: relative; padding-left: 24px; margin-bottom: 8px; font-size: 14px; }
    .kf-list li::before { content: "✓"; position: absolute; left: 2px; color: var(--green); font-weight: 800; }

    .meta-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 8px 18px; font-size: 13px; color: var(--muted); margin-top: 6px; }
    .meta-grid b { color: var(--text); }

    /* tabs area */
    .pd-tabs { margin-top: 26px; }
    .spec-table-wrap { overflow: auto; }

    /* reviews */
    .rev-summary { display: grid; grid-template-columns: 170px 1fr; gap: 20px; align-items: center; background: var(--bg); border-radius: var(--radius-lg); padding: 18px 20px; margin-bottom: 16px; }
    .rev-big { text-align: center; }
    .rev-big .score { font-size: 40px; font-weight: 800; color: var(--text); line-height: 1.1; }
    .rev-big .of { font-size: 13px; color: var(--muted); }
    .rev-bars .bar-row { display: grid; grid-template-columns: 42px 1fr 34px; gap: 10px; align-items: center; font-size: 12.5px; color: var(--muted); margin-bottom: 6px; }
    .rev-bar { height: 8px; border-radius: 8px; background: var(--line); overflow: hidden; }
    .rev-bar span { display: block; height: 100%; background: var(--yellow); }
    .rev-list { display: grid; gap: 12px; }
    .rev-card { border: 1px solid var(--line); border-radius: var(--radius-lg); padding: 14px 16px; background: #fff; }
    .rev-head { display: flex; align-items: center; gap: 10px; flex-wrap: wrap; margin-bottom: 6px; }
    .rev-name { font-weight: 700; font-size: 14.5px; }
    .rev-date { font-size: 12.5px; color: var(--faint); }
    .rev-title { font-weight: 700; font-size: 14.5px; margin-bottom: 4px; }
    .rev-card p { font-size: 14px; color: var(--muted); margin: 0; }
    .rev-card .stars { margin-left: auto; }

    /* hub stock table */
    .hub-table-wrap { margin-top: 10px; }

    /* review form */
    .rev-form { border: 1px solid var(--line); border-radius: var(--radius-lg); padding: 16px 18px; background: #fff; margin-top: 16px; }
    .rev-form h3 { margin: 0 0 10px; font-size: 16px; }
    .rev-form .form-row { display: grid; gap: 10px; }
    .rev-form textarea.input { min-height: 110px; resize: vertical; }

    .tab-panel .table { min-width: 620px; }
    .desc-body { max-width: 860px; }
    .desc-body p { font-size: 14.5px; color: var(--muted); }

    @media (max-width: 992px) {
      .pd-layout { grid-template-columns: 1fr; }
      .gallery { position: static; }
    }
    @media (max-width: 576px) {
      .pd-name { font-size: 20px; }
      .pd-price-row .price { font-size: 23px; }
      .meta-grid { grid-template-columns: 1fr; }
      .rev-summary { grid-template-columns: 1fr; text-align: center; }
      .rev-bars { text-align: left; }
      .gal-thumbs { grid-template-columns: repeat(4, 1fr); gap: 6px; }
      .gal-thumb img { height: 56px; }
    }
</style>
@endpush

@section('content')
  <!-- ============ BREADCRUMB ============ -->
  <div class="container">
    <ol class="crumbs">
      <li><a href="{{ url('/') }}">Home</a></li>
      <li><a href="{{ route('public.category.show', $product->category->slug) }}">{{ $product->category->name }}</a></li>
      @if ($product->brand)
        <li><a href="{{ route('public.category.show', $product->category->slug) }}?brand[]={{ $product->brand->slug }}">{{ $product->brand->name }}</a></li>
      @endif
      <li class="current">{{ $product->name }}</li>
    </ol>
  </div>

  <!-- ============ PRODUCT DETAIL ============ -->
  <main class="container">
    <div class="pd-layout">

      <!-- ---- GALLERY ---- -->
      @php $gallery = $product->images; @endphp
      <div class="gallery">
        @if ($gallery->isNotEmpty())
          @php $firstShot = $gallery->firstWhere('is_primary', true) ?? $gallery->first(); @endphp
          <div class="gal-main">
            <img id="mainShot" src="{{ $firstShot->url('full') }}" alt="{{ $firstShot->alt ?: $product->name }}">
          </div>
          <div class="gal-thumbs" role="list" aria-label="Product images">
            @foreach ($gallery as $img)
              <button class="gal-thumb {{ $img->id === $firstShot->id ? 'active' : '' }}" type="button" data-full="{{ $img->url('full') }}" aria-label="{{ $img->alt ?: $product->name.' — photo '.($loop->index + 1) }}">
                <img src="{{ $img->url('thumb') }}" alt="" loading="lazy">
              </button>
            @endforeach
          </div>
          <div class="gal-note">Tap a thumbnail to preview another photo.</div>
        @else
        <div class="gal-main">
          <img id="mainShot" data-ph="{{ $product->name }}" data-tone="{{ $tone }}" data-mode="{{ $mode }}" data-w="640" data-h="480" alt="{{ $product->name }}">
        </div>
        <div class="gal-thumbs" role="list" aria-label="Product images">
          @foreach (['Front View' => $tone, 'Open Lid' => ($tone % 6) + 1, 'Close Up' => (($tone + 2) % 6) + 1, 'Side Ports' => (($tone + 4) % 6) + 1] as $label => $t)
            <button class="gal-thumb {{ $loop->first ? 'active' : '' }}" type="button" data-ph="{{ $product->name }} — {{ $label }}" data-tone="{{ $t }}" aria-label="{{ $label }}">
              <img data-ph="{{ $product->name }} — {{ $label }}" data-tone="{{ $t }}" data-mode="{{ $loop->first ? $mode : 'generic' }}" alt="">
            </button>
          @endforeach
        </div>
        <div class="gal-note">Illustrative images — tap a thumbnail to preview another angle.</div>
        @endif
      </div>

      <!-- ---- INFO ---- -->
      <div class="pd-info">
        <div class="pd-brand">{{ $product->brand?->name ?? 'Universe Tech' }} · {{ $product->category->name }}</div>
        <h1 class="pd-name">{{ $product->name }}</h1>
        <div class="pd-model">Model: <b>{{ $product->model_number ?? '—' }}</b>@if ($product->serial_number) &nbsp;·&nbsp; Serial: <b>{{ $product->serial_number }}</b>@endif &nbsp;·&nbsp; SKU: <b>UT-{{ str_pad((string) $product->id, 5, '0', STR_PAD_LEFT) }}</b></div>

        <div class="pd-rating">
          @include('partials.public.stars', ['rating' => $rating, 'size' => 16])
          @if ($reviewCount > 0)
            <span><b>{{ $rating }}</b> · {{ $reviewCount }} {{ \Illuminate\Support\Str::plural('review', $reviewCount) }}</span>
          @else
            <span>No reviews yet — be the first to review</span>
          @endif
        </div>

        <div class="stock-line">
          <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6 9 17l-5-5"/></svg>
          @if ($stock > 0)
            <span><span class="badge badge-green">In Stock</span> &nbsp;{{ $stock }} pcs available across {{ $hubStock->count() }} {{ \Illuminate\Support\Str::plural('hub', $hubStock->count()) }}@if ($hubStock->first()) — ships from {{ $hubStock->first()->shop_name }}@endif</span>
          @else
            <span><span class="badge badge-gray">Out of Stock</span> &nbsp;Currently unavailable at every hub — call 16793 for a restock date</span>
          @endif
        </div>

        <div class="pd-price-row">
          <div class="price">
            @if ($save > 0)
              <s>{{ \App\Support\ProductCard::money($product->old_price) }}</s>
            @endif
            {{ \App\Support\ProductCard::money($product->price) }}
          </div>
          @if ($save > 0)
            <span class="save-badge">Save {{ \App\Support\ProductCard::money($save) }}</span>
          @endif
          <span class="pd-price-note">Price includes VAT. Last updated: {{ \App\Support\Clock::display($product->updated_at, 'd F Y') }} · <a href="{{ url('faq') }}#price">why do prices change?</a></span>
        </div>

        @if ($save > 0 || (float) $product->price >= 30000)
          <div class="emi-box">
            <b>0% EMI available:</b> {{ \App\Support\ProductCard::money(round((float) $product->price / 12)) }}/month for 12 months on bKash, Nagad, VISA and Mastercard credit cards
            from 11 partner banks. <a href="{{ url('offers') }}">See EMI terms →</a>
          </div>
        @endif

        @php $assignedAttributes = $product->assignedAttributes(); @endphp
        <form method="post" action="{{ route('public.product.buy', $product->slug) }}">
          @csrf
          @if ($assignedAttributes->isNotEmpty())
            <div class="attr-block" aria-label="Product options">
              @foreach ($assignedAttributes as $attribute)
                <div class="attr-line">
                  <span class="attr-label">{{ $attribute->name }}:</span>
                  @if ($attribute->input_type === \App\Models\Attribute::TYPE_COLOR)
                    <span class="swatches">
                      @foreach ($attribute->assigned_values as $value)
                        <label class="swatch" title="{{ $value->label }}">
                          <input type="radio" name="attr[{{ $attribute->name }}]" value="{{ $value->label }}" {{ $loop->first ? 'checked' : '' }}>
                          <span class="sw-dot {{ in_array(strtolower((string) $value->swatch), ['#fff', '#ffffff', '#fafafa', '#f7f8fa']) ? 'bordered' : '' }}" style="background: {{ $value->swatch ?: '#e4e7ec' }};"></span>
                        </label>
                      @endforeach
                    </span>
                    <span class="attr-value-name js-attr-name" data-attr="{{ $attribute->name }}">{{ $attribute->assigned_values->first()?->label }}</span>
                  @else
                    <span class="pills">
                      @foreach ($attribute->assigned_values as $value)
                        <label class="pill">
                          <input type="radio" name="attr[{{ $attribute->name }}]" value="{{ $value->label }}" {{ $loop->first ? 'checked' : '' }}>
                          <span class="pl-btn">{{ $value->label }}</span>
                        </label>
                      @endforeach
                    </span>
                  @endif
                </div>
              @endforeach
            </div>
          @endif

          <div class="buy-row">
            <div class="qty" aria-label="Quantity">
              <button class="qty-minus" type="button" aria-label="Decrease quantity">−</button>
              <input class="qty-input" type="number" name="qty" value="1" min="1" max="99" aria-label="Quantity">
              <button class="qty-plus" type="button" aria-label="Increase quantity">+</button>
            </div>
            <button class="btn js-add-cart" data-name="{{ $product->name }}" data-slug="{{ $product->slug }}" type="button" @if ($stock === 0) disabled @endif>
              <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 4h2l2.4 12.2A2 2 0 0 0 9.4 18h8.9a2 2 0 0 0 2-1.6L21.5 8H6"/><circle cx="10" cy="21" r="1.4"/><circle cx="18" cy="21" r="1.4"/></svg>
              Add to Cart
            </button>
            <button class="btn btn-orange btn-lg" type="submit" @if ($stock === 0) disabled @endif>Buy Now</button>
          </div>
        </form>
        <div class="buy-links">
          <button type="button" class="wl-link js-wishlist" data-slug="{{ $product->slug }}" style="background:none;border:0;color:var(--text);font:inherit;font-weight:600;padding:0;cursor:pointer;">
            @if (auth('web')->user()?->wishlists()->where('product_id', $product->id)->exists())
              ♥ Saved to Wishlist
            @else
              ♥ Add to Wishlist
            @endif
          </button>
          <a href="{{ route('public.compare.add', $product->slug) }}">⇄ Add to Compare</a>
          <a href="{{ url('contact') }}">Ask a question about this {{ strtolower($product->category->name) }}</a>
        </div>

        <div class="pd-h">Key Features</div>
        <ul class="kf-list">
          @forelse ($product->specs->take(6) as $spec)
            <li>{{ $spec->label }}: {{ $spec->value }}</li>
          @empty
            <li>{{ $product->short_description }}</li>
          @endforelse
        </ul>

        <div class="pd-h">Warranty &amp; Support</div>
        <div class="meta-grid">
          <span>Warranty: <b>{{ $product->warranty_months }} months</b></span>
          <span>Condition: <b>Brand new, factory sealed</b></span>
          <span>Delivery: <b>Free inside Dhaka</b></span>
          <span>Outside Dhaka: <b>{{ \App\Support\Money::format(120) }}–{{ \App\Support\Money::format(300) }}, 1–3 days</b></span>
          <span>Service: <b>Free checkup at our Service Center</b></span>
          <span>Support: <b>Hotline 16793 (9 AM – 9 PM)</b></span>
        </div>
      </div>
    </div>

    <!-- ---- TABS: SPECIFICATION / DESCRIPTION / REVIEWS ---- -->
    <section class="pd-tabs" id="reviews">
      <div data-tabs>
        <div class="tabs" role="tablist">
          <button class="tab-btn active" data-tab="tabSpec" type="button">Specification</button>
          <button class="tab-btn" data-tab="tabDesc" type="button">Description</button>
          <button class="tab-btn" data-tab="tabRev" type="button">Reviews ({{ $reviewCount }})</button>
        </div>
        <div class="tab-panels">

          <div class="tab-panel active" id="tabSpec" role="tabpanel">
            <div class="table-wrap spec-table-wrap">
              <table class="table">
                <thead>
                  <tr><th>Specification</th><th>Value</th></tr>
                </thead>
                <tbody>
                  <tr><td>Model</td><td>{{ $product->model_number ?? '—' }}</td></tr>
                  @if ($product->serial_number)<tr><td>Serial number</td><td>{{ $product->serial_number }}</td></tr>@endif
                  @foreach ($specsByGroup as $group => $rows)
                    @foreach ($rows as $row)
                      <tr><td>{{ $row['label'] }}</td><td>{{ $row['value'] }}</td></tr>
                    @endforeach
                  @endforeach
                  <tr><td>Warranty</td><td>{{ $product->warranty_months }} months</td></tr>
                </tbody>
              </table>
            </div>
          </div>

          <div class="tab-panel" id="tabDesc" role="tabpanel">
            <div class="desc-body">
              <p>{{ $product->description }}</p>
              <ul class="kf-list">
                <li>Free checkup within the first 6 months at our Service Center</li>
                <li>0% EMI available on selected bank cards and bKash/Nagad</li>
                <li>Every unit is checked and sealed by your nearest Universe Tech hub before delivery</li>
              </ul>
              @if ($hubStock->isNotEmpty())
                <div class="pd-h">Available at Hubs</div>
                <div class="table-wrap hub-table-wrap">
                  <table class="table">
                    <thead><tr><th>Hub</th><th>Area</th><th>Stock</th><th>Warranty</th></tr></thead>
                    <tbody>
                      @foreach ($hubStock as $hub)
                        <tr>
                          <td>{{ $hub->shop_name }}</td>
                          <td>{{ $hub->area }}, {{ $hub->city }}</td>
                          <td>{{ $hub->quantity }} pcs</td>
                          <td>{{ $hub->warranty_months ?? $product->warranty_months }} months</td>
                        </tr>
                      @endforeach
                    </tbody>
                  </table>
                </div>
              @endif
            </div>
          </div>

          <div class="tab-panel" id="tabRev" role="tabpanel">
            <div class="rev-summary">
              <div class="rev-big">
                <div class="score">{{ $reviewCount > 0 ? $rating : '—' }}</div>
                <div class="of">out of 5 · {{ $reviewCount }} {{ \Illuminate\Support\Str::plural('rating', $reviewCount) }}</div>
                @include('partials.public.stars', ['rating' => $rating, 'size' => 15])
              </div>
              <div class="rev-bars">
                @foreach ([5, 4, 3, 2, 1] as $star)
                  @php $n = (int) ($ratingBars[$star] ?? 0); $pct = $reviewCount > 0 ? round($n / $reviewCount * 100) : 0; @endphp
                  <div class="bar-row">
                    <span>{{ $star }} ★</span>
                    <div class="rev-bar"><span style="width:{{ $pct }}%"></span></div>
                    <span>{{ $n }}</span>
                  </div>
                @endforeach
              </div>
            </div>

            <div class="rev-list">
              @forelse ($reviews as $review)
                <article class="rev-card">
                  <div class="rev-head">
                    <span class="rev-name">{{ $review->user?->name ?? 'Customer' }}</span>
                    <span class="rev-date">{{ \App\Support\Clock::display($review->created_at, 'd F Y') }}</span>
                    @include('partials.public.stars', ['rating' => $review->rating, 'size' => 14])
                  </div>
                  @if ($review->title)
                    <div class="rev-title">{{ $review->title }}</div>
                  @endif
                  <p>{{ $review->body }}</p>
                </article>
              @empty
                <div class="empty">
                  <p style="font-size:16px; font-weight:700; color:var(--text);">No reviews yet</p>
                  <p>Be the first to share your experience with this product.</p>
                </div>
              @endforelse
            </div>

            {{-- Write a review --}}
            <div class="rev-form">
              <h3>Write a Review</h3>
              @auth('web')
                @if ($errors->any())
                  <div class="alert alert-error">@foreach ($errors->all() as $err)<div>{{ $err }}</div>@endforeach</div>
                @endif
                <form method="post" action="{{ route('public.product.review', $product->slug) }}" class="form-row">
                  @csrf
                  <label class="form-label" for="revRating">Rating</label>
                  <select class="select" id="revRating" name="rating" required>
                    @foreach ([5 => '★★★★★ — Excellent', 4 => '★★★★ — Good', 3 => '★★★ — Average', 2 => '★★ — Poor', 1 => '★ — Bad'] as $value => $label)
                      <option value="{{ $value }}" {{ (string) old('rating', '5') === (string) $value ? 'selected' : '' }}>{{ $label }}</option>
                    @endforeach
                  </select>
                  <label class="form-label" for="revTitle">Title (optional)</label>
                  <input class="input" id="revTitle" type="text" name="title" maxlength="150" value="{{ old('title') }}" placeholder="Summarise your experience">
                  <label class="form-label" for="revBody">Your review</label>
                  <textarea class="input" id="revBody" name="body" required minlength="20" maxlength="3000" placeholder="What did you like or dislike? How was the delivery and after-sales service?">{{ old('body') }}</textarea>
                  <button class="btn" type="submit">Submit Review</button>
                  <p class="form-note">Reviews are checked by our team before they appear on the page.</p>
                </form>
              @else
                <p>Please <a href="{{ url('login') }}" style="color:var(--blue);font-weight:600;">log in</a> to write a review.</p>
              @endauth
            </div>
          </div>

        </div>
      </div>
    </section>

    @if ($related->isNotEmpty())
      <!-- ---- RELATED PRODUCTS ---- -->
      <section class="container" style="padding-left:0;padding-right:0;">
        <header class="sec-head">
          <h2 class="sec-title">Related {{ $product->category->name }}</h2>
          <a class="sec-link" href="{{ route('public.category.show', $product->category->slug) }}">View All →</a>
        </header>
        <div class="prow">
          <button class="prow-arrow prev" aria-label="Scroll left">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"><path d="M15 5l-7 7 7 7"/></svg>
          </button>
          <div class="prow-track" id="rowRelated">
            @foreach ($related as $item)
              @include('partials.public.product-card', ['product' => $item])
            @endforeach
          </div>
          <button class="prow-arrow next" aria-label="Scroll right">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"><path d="M9 5l7 7-7 7"/></svg>
          </button>
        </div>
      </section>
    @endif
  </main>
@endsection

@push('scripts')
<script>
  window.addEventListener('DOMContentLoaded', function () {
    // attribute swatch label sync
    document.querySelectorAll('.attr-block input[type=radio]').forEach(function (radio) {
      radio.addEventListener('change', function () {
        var line = radio.closest('.attr-line');
        var nameEl = line && line.querySelector('.js-attr-name');
        if (nameEl) { nameEl.textContent = radio.value; }
      });
    });
    var mainShot = document.getElementById('mainShot');
    var thumbs = Array.prototype.slice.call(document.querySelectorAll('.gal-thumb'));
    thumbs.forEach(function (t) {
      t.addEventListener('click', function () {
        thumbs.forEach(function (x) { x.classList.toggle('active', x === t); });
        if (mainShot) {
          if (t.getAttribute('data-full')) {
            mainShot.removeAttribute('data-ph');
            mainShot.src = t.getAttribute('data-full');
            mainShot.alt = t.getAttribute('aria-label') || mainShot.alt;
          } else {
            mainShot.setAttribute('data-ph', t.getAttribute('data-ph'));
            mainShot.setAttribute('data-tone', t.getAttribute('data-tone'));
            if (window.UT && window.UT.placeholder) window.UT.placeholder.apply();
          }
        }
      });
    });
    // Deep-link to the reviews tab when arriving with #reviews and a review was just submitted
    @if (session('success'))
      var revBtn = document.querySelector('.tab-btn[data-tab="tabRev"]');
      if (revBtn) revBtn.click();
    @endif

    // Wishlist toggle (signed-in customers only)
    var wlBtn = document.querySelector('.js-wishlist');
    if (wlBtn) wlBtn.addEventListener('click', function () {
      var slug = wlBtn.getAttribute('data-slug');
      fetch('{{ route('account.wishlist.toggle') }}', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': (document.querySelector('meta[name=csrf-token]') || {}).content || '{{ csrf_token() }}' },
        body: JSON.stringify({ product: slug })
      })
      .then(function (r) { return r.json(); })
      .then(function (data) {
        if (data.ok) { wlBtn.textContent = data.added ? '♥ Saved to Wishlist' : '♥ Add to Wishlist'; if (window.UT) window.UT.toast(data.message); }
        else if (window.UT) window.UT.toast(data.message || 'Could not update wishlist.');
      })
      .catch(function () { window.location = '{{ url('login') }}'; });
    });
  });
</script>
@endpush
