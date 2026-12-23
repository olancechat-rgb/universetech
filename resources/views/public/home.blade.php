@extends('layouts.public')

@section('title', \App\Support\SiteAppearance::get('seo_meta_title'))

@section('content')
  <!-- ============ HERO: one big slider + two stacked promo cards ============ -->
  <!-- ============ HERO BANNERS — editable in Admin → Banners (Phase 23) ============ -->
  <section class="hero container" aria-label="Promotions">
    <div class="hero-main">
      <div class="hero-slider">

        @forelse ($slides as $i => $slide)
          @if ($slide->isImage())
            <div class="hero-slide hero-slide-img {{ $i === 0 ? 'active' : '' }}">
              <img src="{{ $slide->imageUrl() }}" alt="{{ $slide->imageAlt() }}" @if ($i === 0) fetchpriority="high" @else loading="lazy" @endif>
              @if (filled($slide->link))
                <a class="hero-cover-link" href="{{ \App\Support\SiteAppearance::href($slide->link) }}" aria-label="{{ $slide->imageAlt() }}"></a>
              @endif
            </div>
          @else
            <div class="hero-slide {{ $slide->artKey() ? '' : 'hero-no-art' }} {{ $i === 0 ? 'active' : '' }}" style="background: {{ $slide->toneGradient() }};">
              <div class="hero-copy">
                @if (filled($slide->badge))
                  <span class="hero-tag">{{ $slide->badge }}</span>
                @endif
                <h2 class="hero-title">{!! nl2br(e($slide->title)) !!}</h2>
                @if (filled($slide->subtitle))
                  <p class="hero-sub">{{ $slide->subtitle }}</p>
                @endif
                @if (filled($slide->cta_label))
                  <a class="hero-cta" href="{{ \App\Support\SiteAppearance::href($slide->link) }}">{{ $slide->cta_label }}</a>
                @endif
              </div>
              @if ($slide->artKey())
                <div class="hero-art">
                  @include('partials.public.banner-art', ['art' => $slide->artKey()])
                </div>
              @endif
            </div>
          @endif
        @empty
          <div class="hero-slide active" style="background: {{ \App\Models\Banner::TONES['tech']['css'] }};">
            <div class="hero-copy">
              <span class="hero-tag">Universe Tech</span>
              <h2 class="hero-title">No slides yet</h2>
              <p class="hero-sub">Add your first slider slide from Admin → Banners — upload a full image or generate a text banner.</p>
              <a class="hero-cta" href="{{ url('offers') }}">See latest offers</a>
            </div>
          </div>
        @endforelse

        @if ($slides->count() > 1)
          <button class="hs-arrow hs-prev" aria-label="Previous slide">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"><path d="M15 5l-7 7 7 7"/></svg>
          </button>
          <button class="hs-arrow hs-next" aria-label="Next slide">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"><path d="M9 5l7 7-7 7"/></svg>
          </button>
          <div class="hs-dots"></div>
        @endif
      </div>
    </div>

    <div class="hero-side">
      @forelse ($sideCards as $card)
        @if ($card->isImage())
          <a class="hero-card hero-card-img" href="{{ \App\Support\SiteAppearance::href($card->link) }}" aria-label="{{ $card->imageAlt() }}" style="background-image: url('{{ $card->imageUrl() }}');"></a>
        @else
          <a class="hero-card" href="{{ \App\Support\SiteAppearance::href($card->link) }}" style="background: {{ $card->toneGradient() }};">
            @if (filled($card->badge))<span class="hc-kicker">{{ $card->badge }}</span>@endif
            <span class="hc-title">{!! nl2br(e($card->title)) !!}</span>
            @if (filled($card->subtitle))<span class="hc-sub">{{ $card->subtitle }}</span>@endif
            @if (filled($card->cta_label))<span class="hc-link">{{ $card->cta_label }}</span>@endif
          </a>
        @endif
      @empty
        <a class="hero-card" href="{{ url('offers') }}" style="background: {{ \App\Models\Banner::TONES['royal']['css'] }};">
          <span class="hc-kicker">Offers</span>
          <span class="hc-title">Latest deals</span>
          <span class="hc-sub">Add side cards from Admin → Banners</span>
          <span class="hc-link">See offers →</span>
        </a>
      @endforelse
    </div>
  </section>

  <!-- ============ ANNOUNCEMENT STRIP — editable in Admin → Header & Footer → Top Bar & Notice ============ -->
  @php
    $noticeText = \App\Support\SiteAppearance::text('notice_text');
    $noticeLink = trim(\App\Support\SiteAppearance::get('notice_link'));
  @endphp
  @if (\App\Support\SiteAppearance::bool('notice_enabled') && trim($noticeText) !== '')
    <div class="notice-strip container">
      <div class="notice-inner">
        <svg class="notice-ico" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round"><circle cx="12" cy="12" r="9"/><path d="M12 7v6l4 2"/></svg>
        <span>@if (\App\Support\SiteAppearance::bool('notice_show_date')){{ \App\Support\Clock::display(now(), 'l, d F') }}: @endif @if ($noticeLink !== '')<a href="{{ \App\Support\SiteAppearance::href($noticeLink) }}" style="color:inherit;font-weight:600;text-decoration:underline;">{!! nl2br(e($noticeText)) !!}</a>@else{!! nl2br(e($noticeText)) !!}@endif</span>
      </div>
    </div>
  @endif

  <!-- ============ SERVICE SHORTCUT CARDS ============ -->
  <section class="services container" aria-label="Services">
    <a class="service-card" href="{{ route('public.category.show', 'laptop') }}">
      <span class="service-ico">
        <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="12" rx="2"/><path d="M2 20h20"/></svg>
      </span>
      <span>
        <span class="service-title">Laptop Finder</span>
        <span class="service-sub">Find your matching laptop in a minute</span>
      </span>
    </a>
    <a class="service-card" href="{{ url('contact') }}">
      <span class="service-ico">
        <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M21 12a8 8 0 0 1-8 8H4l2-3a8 8 0 1 1 15-5z"/><path d="M9 11h6M9 14h4"/></svg>
      </span>
      <span>
        <span class="service-title">Raise a Complaint</span>
        <span class="service-sub">Tell us what went wrong, we fix it</span>
      </span>
    </a>
    <a class="service-card" href="{{ url('offers') }}">
      <span class="service-ico">
        <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="5" y="2" width="14" height="20" rx="2"/><path d="M8 6h8M8 10h.01M12 10h.01M16 10h.01M8 14h.01M12 14h.01M16 14h.01M8 18h5"/></svg>
      </span>
      <span>
        <span class="service-title">EMI Calculator</span>
        <span class="service-sub">Plan your monthly installments</span>
      </span>
    </a>
    <a class="service-card" href="{{ url('servicing') }}">
      <span class="service-ico">
        <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M14.7 6.3a4.5 4.5 0 0 1-6 6L4 17v3h3l7.7-7.7a4.5 4.5 0 0 0 6-6l-2.6 2.6-2.4-2.4 2.6-2.6a4.5 4.5 0 0 0-6 1.4z" transform="rotate(8 12 12)"/></svg>
      </span>
      <span>
        <span class="service-title">Service Center</span>
        <span class="service-sub">Repair your device, book online</span>
      </span>
    </a>
  </section>

  <!-- ============ FEATURED CATEGORY GRID ============ -->
  <section class="container">
    <header class="sec-head">
      <h2 class="sec-title">Featured Category</h2>
      <a class="sec-link" href="{{ route('public.category.show', 'component') }}">View All Categories →</a>
    </header>
    <div class="feat-grid">
      @foreach ([
          ['laptop', 'Laptop', 'Laptop', '2'],
          ['desktop', 'Desktop PC', 'Desktop', '1'],
          ['monitor', 'Gaming Monitor', 'Monitor', '3'],
          ['component', 'PC Component', 'Component', '4'],
          ['phone', 'Smartphone', 'Phone', '5'],
          ['gaming', 'Gaming Gear', 'Gaming', '6'],
          ['camera', 'Digital Camera', 'Camera', '1'],
          ['networking', 'Wi-Fi Router', 'Networking', '2'],
          ['appliance', 'Home Appliance', 'Appliance', '3'],
          ['accessories', 'Tech Accessories', 'Accessories', '4'],
        ] as [$slug, $placeholder, $name, $tone])
        <a class="feat-tile" href="{{ route('public.category.show', $slug) }}">
          <img data-ph="{{ $placeholder }}" data-tone="{{ $tone }}" data-mode="{{ \App\Support\ProductCard::modeName($slug) }}" alt="{{ $name }}">
          <span class="feat-name">{{ $name }}</span>
        </a>
      @endforeach
    </div>
  </section>

  @include('partials.public.product-row', ['title' => 'Featured Laptops', 'id' => 'rowLaptops', 'products' => $laptops, 'link' => route('public.category.show', 'laptop')])
  @include('partials.public.product-row', ['title' => 'Latest Desktops', 'id' => 'rowDesktops', 'products' => $desktops, 'link' => route('public.category.show', 'desktop')])
  @include('partials.public.product-row', ['title' => 'Gaming Gear', 'id' => 'rowGaming', 'products' => $gaming, 'link' => route('public.category.show', 'gaming')])

  {{-- Featured products rail (admin-curated is_featured flag) --}}
  @if ($featured->isNotEmpty())
    @include('partials.public.product-row', ['title' => 'Featured Products', 'id' => 'rowFeatured', 'products' => $featured, 'link' => route('public.category.show', 'laptop')])
  @endif

  <!-- ============ BRAND STRIP ============ -->
  <section class="container">
    <header class="sec-head">
      <h2 class="sec-title">Top Brands</h2>
    </header>
    <div class="brand-strip">
      <div class="brand-track">
        @foreach ($brands as $brand)
          <a class="brand-tile" href="{{ route('public.category.show', 'laptop') }}?brand[]={{ $brand->slug }}">{{ $brand->name }}</a>
        @endforeach
      </div>
    </div>
  </section>
@endsection
