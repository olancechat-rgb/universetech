@extends('layouts.public')

@section('title', 'Universe Tech — Computers, Laptops & Gadgets in Bangladesh')

@section('content')
  <!-- ============ HERO: one big slider + two stacked promo cards ============ -->
  <section class="hero container" aria-label="Promotions">
    <div class="hero-main">
      <div class="hero-slider">

        <!-- Slide 1 — winter festival (Bangla campaign) -->
        <div class="hero-slide slide-winter active">
          <div class="hero-copy">
            <span class="hero-tag">শীত উৎসব ২০২৬</span>
            <h2 class="hero-title">শীতের এই উৎসবে<br>মেগা ছাড় শুরু!</h2>
            <p class="hero-sub">সর্বোচ্চ {{ \App\Support\Money::symbol() }}২৫,০০০ মূল্যছাড় · ৬৪ জেলায় ফ্রি ডেলিভারি · লাকি কুপনে ১২টি মেগা পুরস্কার</p>
            <a class="hero-cta" href="{{ url('offers') }}">অফার দেখুন</a>
          </div>
          <div class="hero-art" aria-hidden="true">
            <svg viewBox="0 0 200 170" width="100%">
              <circle cx="100" cy="85" r="72" fill="none" stroke="rgba(255,255,255,.35)" stroke-width="2" stroke-dasharray="4 6"/>
              <ellipse cx="100" cy="85" rx="88" ry="30" fill="none" stroke="rgba(255,255,255,.5)" stroke-width="3" transform="rotate(-18 100 85)"/>
              <circle cx="158" cy="42" r="7" fill="#f9ab00"/>
              <circle cx="100" cy="85" r="34" fill="rgba(255,255,255,.16)"/>
              <text x="100" y="80" font-family="Segoe UI,Arial" font-size="15" font-weight="800" fill="#fff" text-anchor="middle">MEGA</text>
              <text x="100" y="99" font-family="Segoe UI,Arial" font-size="15" font-weight="800" fill="#f9ab00" text-anchor="middle">SALE</text>
              <g fill="#fff" opacity=".85">
                <circle cx="38" cy="30" r="3"/><circle cx="170" cy="120" r="2.5"/><circle cx="26" cy="120" r="2.5"/><circle cx="150" cy="14" r="2.5"/>
              </g>
            </svg>
          </div>
        </div>

        <!-- Slide 2 — tech week -->
        <div class="hero-slide slide-tech">
          <div class="hero-copy">
            <span class="hero-tag">টেক উইক</span>
            <h2 class="hero-title">নতুন বছরে<br>নতুন গ্যাজেট</h2>
            <p class="hero-sub">০% সুদে ১২ মাসের EMI · পুরনো ডিভাইস এক্সচেঞ্জে বোনাস · ৬৪ জেলায় ফ্রি ডেলিভারি</p>
            <a class="hero-cta" href="{{ route('public.category.show', 'laptop') }}">এখনই কিনুন</a>
          </div>
          <div class="hero-art" aria-hidden="true">
            <svg viewBox="0 0 200 170" width="100%">
              <rect x="55" y="45" width="90" height="58" rx="6" fill="rgba(255,255,255,.2)" stroke="rgba(255,255,255,.6)" stroke-width="3"/>
              <rect x="66" y="56" width="68" height="36" rx="3" fill="rgba(255,255,255,.35)"/>
              <path d="M42 110 h116 l12 16 h-140 z" fill="rgba(255,255,255,.25)"/>
              <rect x="140" y="118" width="34" height="24" rx="4" fill="rgba(255,255,255,.2)" stroke="rgba(255,255,255,.5)" stroke-width="2.5"/>
              <circle cx="160" cy="26" r="6" fill="#f9ab00"/>
            </svg>
          </div>
        </div>

        <!-- Slide 3 — gaming fest -->
        <div class="hero-slide slide-gaming">
          <div class="hero-copy">
            <span class="hero-tag">গেমিং ফেস্ট</span>
            <h2 class="hero-title">গেমিং গিয়ারে<br>২০% পর্যন্ত ছাড়</h2>
            <p class="hero-sub">গেমিং ল্যাপটপ, কিবোর্ড, মাউজ ও হেডসেটে চলছে বিশেষ দাম</p>
            <a class="hero-cta" href="{{ route('public.category.show', 'gaming') }}">গেমিং কালেকশন</a>
          </div>
          <div class="hero-art" aria-hidden="true">
            <svg viewBox="0 0 200 170" width="100%">
              <path d="M62 62 h76 a16 16 0 0 1 16 16 v34 a16 16 0 0 1 -16 16 h-18 l-8 -12 h-24 l-8 12 h-18 a16 16 0 0 1 -16 -16 v-34 a16 16 0 0 1 16 -16 z" fill="rgba(255,255,255,.2)" stroke="rgba(255,255,255,.65)" stroke-width="3"/>
              <circle cx="70" cy="92" r="7" fill="#fff" opacity=".8"/>
              <circle cx="130" cy="92" r="7" fill="#fff" opacity=".8"/>
              <rect x="90" y="86" width="20" height="12" rx="5" fill="#fff" opacity=".8"/>
              <circle cx="170" cy="30" r="6" fill="#fdeadd"/>
            </svg>
          </div>
        </div>

        <button class="hs-arrow hs-prev" aria-label="Previous slide">
          <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"><path d="M15 5l-7 7 7 7"/></svg>
        </button>
        <button class="hs-arrow hs-next" aria-label="Next slide">
          <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"><path d="M9 5l7 7-7 7"/></svg>
        </button>
        <div class="hs-dots"></div>
      </div>
    </div>

    <div class="hero-side">
      <a class="hero-card hc-emi" href="{{ url('offers') }}">
        <span class="hc-kicker">EMI Offer</span>
        <span class="hc-title">০% সুদে ১২ মাস</span>
        <span class="hc-sub">নির্বাচিত ল্যাপটপ ও ডেস্কটপে সহজ কিস্তিতে</span>
        <span class="hc-link">বিস্তারিত দেখুন →</span>
      </a>
      <a class="hero-card hc-service" href="{{ url('servicing') }}">
        <span class="hc-kicker">সার্ভিস সেন্টার</span>
        <span class="hc-title">রিপেয়ারে ১৫% ছাড়</span>
        <span class="hc-sub">অনলাইনে বুকিং করুন, দ্রুত ডেলিভারি পান</span>
        <span class="hc-link">বুকিং করুন →</span>
      </a>
    </div>
  </section>

  <!-- ============ ANNOUNCEMENT STRIP ============ -->
  <div class="notice-strip container">
    <div class="notice-inner">
      <svg class="notice-ico" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round"><circle cx="12" cy="12" r="9"/><path d="M12 7v6l4 2"/></svg>
      <span>{{ \App\Support\Clock::display(now(), 'l, d F') }}: All Universe Tech hubs are open today — Dhanmondi, Agrabad and Zindabazar. Hotline 16793 — 9:00 AM to 9:00 PM.</span>
    </div>
  </div>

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
