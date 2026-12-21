@extends('layouts.public')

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
            <p class="hero-sub">সর্বোচ্চ ৳২৫,০০০ মূল্যছাড় · ৬৪ জেলায় ফ্রি ডেলিভারি · লাকি কুপনে ১২টি মেগা পুরস্কার</p>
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
            <a class="hero-cta" href="{{ url('category') }}">এখনই কিনুন</a>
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
            <a class="hero-cta" href="{{ url('category') }}">গেমিং কালেকশন</a>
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
      <span>Monday, 21 December: All Universe Tech branches are open today, including Uttara, Dhanmondi and Sylhet. Hotline 16793 — 9:00 AM to 9:00 PM.</span>
    </div>
  </div>

  <!-- ============ SERVICE SHORTCUT CARDS ============ -->
  <section class="services container" aria-label="Services">
    <a class="service-card" href="{{ url('category') }}">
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
      <a class="sec-link" href="{{ url('category') }}">View All Categories →</a>
    </header>
    <div class="feat-grid">
      <a class="feat-tile" href="{{ url('category') }}">
        <img data-ph="Laptop" data-tone="2" data-mode="laptop" alt="Laptop">
        <span class="feat-name">Laptop</span>
      </a>
      <a class="feat-tile" href="{{ url('category') }}">
        <img data-ph="Desktop PC" data-tone="1" data-mode="desktop" alt="Desktop PC">
        <span class="feat-name">Desktop</span>
      </a>
      <a class="feat-tile" href="{{ url('category') }}">
        <img data-ph="Gaming Monitor" data-tone="3" data-mode="monitor" alt="Monitor">
        <span class="feat-name">Monitor</span>
      </a>
      <a class="feat-tile" href="{{ url('category') }}">
        <img data-ph="PC Component" data-tone="4" data-mode="generic" alt="Component">
        <span class="feat-name">Component</span>
      </a>
      <a class="feat-tile" href="{{ url('category') }}">
        <img data-ph="Smartphone" data-tone="5" data-mode="phone" alt="Phone">
        <span class="feat-name">Phone</span>
      </a>
      <a class="feat-tile" href="{{ url('category') }}">
        <img data-ph="Gaming Gear" data-tone="6" data-mode="headset" alt="Gaming">
        <span class="feat-name">Gaming</span>
      </a>
      <a class="feat-tile" href="{{ url('category') }}">
        <img data-ph="Digital Camera" data-tone="1" data-mode="camera" alt="Camera">
        <span class="feat-name">Camera</span>
      </a>
      <a class="feat-tile" href="{{ url('category') }}">
        <img data-ph="Wi-Fi Router" data-tone="2" data-mode="router" alt="Networking">
        <span class="feat-name">Networking</span>
      </a>
      <a class="feat-tile" href="{{ url('category') }}">
        <img data-ph="Home Appliance" data-tone="3" data-mode="appliance" alt="Appliance">
        <span class="feat-name">Appliance</span>
      </a>
      <a class="feat-tile" href="{{ url('category') }}">
        <img data-ph="Tech Accessories" data-tone="4" data-mode="generic" alt="Accessories">
        <span class="feat-name">Accessories</span>
      </a>
    </div>
  </section>

  <!-- ============ FEATURED LAPTOPS (10 cards) ============ -->
  <section class="container">
    <header class="sec-head">
      <h2 class="sec-title">Featured Laptops</h2>
      <a class="sec-link" href="{{ url('category') }}">View All →</a>
    </header>
    <div class="prow">
      <button class="prow-arrow prev" aria-label="Scroll left">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"><path d="M15 5l-7 7 7 7"/></svg>
      </button>
      <div class="prow-track" id="rowLaptops">

        <article class="pcard">
          <a class="pcard-img" href="{{ url('product') }}"><span class="pcard-flag badge badge-orange">Best Seller</span><img data-ph="Asus VivoBook 15 X1504VA" data-tone="2" data-mode="laptop" alt=""></a>
          <div class="pcard-body">
            <div class="pcard-brand">Asus</div>
            <h3 class="pcard-name"><a href="{{ url('product') }}">Asus VivoBook 15 X1504VA Core i5 13th Gen</a></h3>
            <div class="pcard-meta">Core i5-1335U · 8GB · 512GB SSD</div>
            <div class="pcard-foot">
              <div class="price"><s>৳76,000</s>৳72,500</div>
              <button class="btn-cart js-add-cart" data-name="Asus VivoBook 15 X1504VA">Add to Cart</button>
            </div>
          </div>
        </article>

        <article class="pcard">
          <a class="pcard-img" href="{{ url('product') }}"><img data-ph="Lenovo IdeaPad Slim 3" data-tone="1" data-mode="laptop" alt=""></a>
          <div class="pcard-body">
            <div class="pcard-brand">Lenovo</div>
            <h3 class="pcard-name"><a href="{{ url('product') }}">Lenovo IdeaPad Slim 3 15ABR8 Ryzen 5</a></h3>
            <div class="pcard-meta">Ryzen 5 7520U · 8GB · 512GB SSD</div>
            <div class="pcard-foot">
              <div class="price">৳64,900</div>
              <button class="btn-cart js-add-cart" data-name="Lenovo IdeaPad Slim 3 15ABR8">Add to Cart</button>
            </div>
          </div>
        </article>

        <article class="pcard">
          <a class="pcard-img" href="{{ url('product') }}"><img data-ph="HP 15s Laptop" data-tone="3" data-mode="laptop" alt=""></a>
          <div class="pcard-body">
            <div class="pcard-brand">HP</div>
            <h3 class="pcard-name"><a href="{{ url('product') }}">HP 15s-fq5xxx Core i3 12th Gen</a></h3>
            <div class="pcard-meta">Core i3-1215U · 8GB · 256GB SSD</div>
            <div class="pcard-foot">
              <div class="price">৳52,400</div>
              <button class="btn-cart js-add-cart" data-name="HP 15s-fq5xxx Core i3">Add to Cart</button>
            </div>
          </div>
        </article>

        <article class="pcard">
          <a class="pcard-img" href="{{ url('product') }}"><img data-ph="Dell Inspiron 15 3520" data-tone="4" data-mode="laptop" alt=""></a>
          <div class="pcard-body">
            <div class="pcard-brand">Dell</div>
            <h3 class="pcard-name"><a href="{{ url('product') }}">Dell Inspiron 15 3520 Core i5 12th Gen</a></h3>
            <div class="pcard-meta">Core i5-1235U · 8GB · 512GB SSD</div>
            <div class="pcard-foot">
              <div class="price">৳75,000</div>
              <button class="btn-cart js-add-cart" data-name="Dell Inspiron 15 3520">Add to Cart</button>
            </div>
          </div>
        </article>

        <article class="pcard">
          <a class="pcard-img" href="{{ url('product') }}"><span class="pcard-flag badge badge-red">New</span><img data-ph="Acer Aspire 5 A515" data-tone="5" data-mode="laptop" alt=""></a>
          <div class="pcard-body">
            <div class="pcard-brand">Acer</div>
            <h3 class="pcard-name"><a href="{{ url('product') }}">Acer Aspire 5 A515-58M Core i5 13th Gen</a></h3>
            <div class="pcard-meta">Core i5-13420H · 16GB · 512GB SSD</div>
            <div class="pcard-foot">
              <div class="price">৳89,500</div>
              <button class="btn-cart js-add-cart" data-name="Acer Aspire 5 A515-58M">Add to Cart</button>
            </div>
          </div>
        </article>

        <article class="pcard">
          <a class="pcard-img" href="{{ url('product') }}"><img data-ph="MSI Modern 14 Laptop" data-tone="6" data-mode="laptop" alt=""></a>
          <div class="pcard-body">
            <div class="pcard-brand">MSI</div>
            <h3 class="pcard-name"><a href="{{ url('product') }}">MSI Modern 14 C13M Core i5 13th Gen</a></h3>
            <div class="pcard-meta">Core i5-1335U · 16GB · 512GB SSD</div>
            <div class="pcard-foot">
              <div class="price">৳94,000</div>
              <button class="btn-cart js-add-cart" data-name="MSI Modern 14 C13M">Add to Cart</button>
            </div>
          </div>
        </article>

        <article class="pcard">
          <a class="pcard-img" href="{{ url('product') }}"><img data-ph="Asus TUF Gaming F15" data-tone="2" data-mode="laptop" alt=""></a>
          <div class="pcard-body">
            <div class="pcard-brand">Asus</div>
            <h3 class="pcard-name"><a href="{{ url('product') }}">Asus TUF Gaming F15 FX507ZV4 RTX 4060</a></h3>
            <div class="pcard-meta">Core i5-12500H · 16GB · 512GB SSD</div>
            <div class="pcard-foot">
              <div class="price">৳152,000</div>
              <button class="btn-cart js-add-cart" data-name="Asus TUF Gaming F15 FX507ZV4">Add to Cart</button>
            </div>
          </div>
        </article>

        <article class="pcard">
          <a class="pcard-img" href="{{ url('product') }}"><img data-ph="Lenovo V15 G4 Laptop" data-tone="1" data-mode="laptop" alt=""></a>
          <div class="pcard-body">
            <div class="pcard-brand">Lenovo</div>
            <h3 class="pcard-name"><a href="{{ url('product') }}">Lenovo V15 G4 AMD Ryzen 3</a></h3>
            <div class="pcard-meta">Ryzen 3 7320U · 8GB · 256GB SSD</div>
            <div class="pcard-foot">
              <div class="price">৳43,900</div>
              <button class="btn-cart js-add-cart" data-name="Lenovo V15 G4">Add to Cart</button>
            </div>
          </div>
        </article>

        <article class="pcard">
          <a class="pcard-img" href="{{ url('product') }}"><img data-ph="HP Pavilion 15 Laptop" data-tone="3" data-mode="laptop" alt=""></a>
          <div class="pcard-body">
            <div class="pcard-brand">HP</div>
            <h3 class="pcard-name"><a href="{{ url('product') }}">HP Pavilion 15-eg3xxx Core i5 12th Gen</a></h3>
            <div class="pcard-meta">Core i5-1240P · 16GB · 512GB SSD</div>
            <div class="pcard-foot">
              <div class="price">৳98,500</div>
              <button class="btn-cart js-add-cart" data-name="HP Pavilion 15-eg3xxx">Add to Cart</button>
            </div>
          </div>
        </article>

        <article class="pcard">
          <a class="pcard-img" href="{{ url('product') }}"><img data-ph="Dell Latitude 5440" data-tone="4" data-mode="laptop" alt=""></a>
          <div class="pcard-body">
            <div class="pcard-brand">Dell</div>
            <h3 class="pcard-name"><a href="{{ url('product') }}">Dell Latitude 5440 Core i5 13th Gen</a></h3>
            <div class="pcard-meta">Core i5-1345U · 8GB · 256GB SSD</div>
            <div class="pcard-foot">
              <div class="price">৳102,000</div>
              <button class="btn-cart js-add-cart" data-name="Dell Latitude 5440">Add to Cart</button>
            </div>
          </div>
        </article>

      </div>
      <button class="prow-arrow next" aria-label="Scroll right">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"><path d="M9 5l7 7-7 7"/></svg>
      </button>
    </div>
  </section>

  <!-- ============ LATEST DESKTOPS (10 cards) ============ -->
  <section class="container">
    <header class="sec-head">
      <h2 class="sec-title">Latest Desktops</h2>
      <a class="sec-link" href="{{ url('category') }}">View All →</a>
    </header>
    <div class="prow">
      <button class="prow-arrow prev" aria-label="Scroll left">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"><path d="M15 5l-7 7 7 7"/></svg>
      </button>
      <div class="prow-track" id="rowDesktops">

        <article class="pcard">
          <a class="pcard-img" href="{{ url('product') }}"><img data-ph="Universe Core i3 Desktop Build" data-tone="1" data-mode="desktop" alt=""></a>
          <div class="pcard-body">
            <div class="pcard-brand">Universe Build</div>
            <h3 class="pcard-name"><a href="{{ url('product') }}">Universe Entry PC Core i3 12th Gen</a></h3>
            <div class="pcard-meta">i3-12100F · 8GB · 256GB SSD</div>
            <div class="pcard-foot">
              <div class="price">৳38,500</div>
              <button class="btn-cart js-add-cart" data-name="Universe Entry PC Core i3">Add to Cart</button>
            </div>
          </div>
        </article>

        <article class="pcard">
          <a class="pcard-img" href="{{ url('product') }}"><img data-ph="Universe Ryzen 5 Office Build" data-tone="2" data-mode="desktop" alt=""></a>
          <div class="pcard-body">
            <div class="pcard-brand">Universe Build</div>
            <h3 class="pcard-name"><a href="{{ url('product') }}">Universe Office PC Ryzen 5 5600G</a></h3>
            <div class="pcard-meta">Ryzen 5 5600G · 16GB · 512GB SSD</div>
            <div class="pcard-foot">
              <div class="price">৳56,000</div>
              <button class="btn-cart js-add-cart" data-name="Universe Office PC Ryzen 5 5600G">Add to Cart</button>
            </div>
          </div>
        </article>

        <article class="pcard">
          <a class="pcard-img" href="{{ url('product') }}"><span class="pcard-flag badge badge-orange">Hot</span><img data-ph="Core i5 Gaming Build PC" data-tone="5" data-mode="desktop" alt=""></a>
          <div class="pcard-body">
            <div class="pcard-brand">Universe Build</div>
            <h3 class="pcard-name"><a href="{{ url('product') }}">Universe Gaming PC Core i5 RTX 3050</a></h3>
            <div class="pcard-meta">i5-12400F · 16GB · RTX 3050</div>
            <div class="pcard-foot">
              <div class="price">৳95,000</div>
              <button class="btn-cart js-add-cart" data-name="Universe Gaming PC Core i5 RTX 3050">Add to Cart</button>
            </div>
          </div>
        </article>

        <article class="pcard">
          <a class="pcard-img" href="{{ url('product') }}"><img data-ph="Ryzen 7 Creator Build PC" data-tone="6" data-mode="desktop" alt=""></a>
          <div class="pcard-body">
            <div class="pcard-brand">Universe Build</div>
            <h3 class="pcard-name"><a href="{{ url('product') }}">Universe Creator PC Ryzen 7 RTX 4060</a></h3>
            <div class="pcard-meta">Ryzen 7 7700 · 32GB · RTX 4060</div>
            <div class="pcard-foot">
              <div class="price">৳145,000</div>
              <button class="btn-cart js-add-cart" data-name="Universe Creator PC Ryzen 7 RTX 4060">Add to Cart</button>
            </div>
          </div>
        </article>

        <article class="pcard">
          <a class="pcard-img" href="{{ url('product') }}"><img data-ph="HP ProDesk 400 G9 Micro" data-tone="3" data-mode="desktop" alt=""></a>
          <div class="pcard-body">
            <div class="pcard-brand">HP</div>
            <h3 class="pcard-name"><a href="{{ url('product') }}">HP ProDesk 400 G9 Micro Core i3</a></h3>
            <div class="pcard-meta">i3-12100T · 8GB · 256GB SSD</div>
            <div class="pcard-foot">
              <div class="price">৳58,000</div>
              <button class="btn-cart js-add-cart" data-name="HP ProDesk 400 G9 Micro">Add to Cart</button>
            </div>
          </div>
        </article>

        <article class="pcard">
          <a class="pcard-img" href="{{ url('product') }}"><img data-ph="Dell OptiPlex 7010 SFF Desktop" data-tone="4" data-mode="desktop" alt=""></a>
          <div class="pcard-body">
            <div class="pcard-brand">Dell</div>
            <h3 class="pcard-name"><a href="{{ url('product') }}">Dell OptiPlex 7010 SFF Core i5 13th Gen</a></h3>
            <div class="pcard-meta">i5-13500 · 8GB · 256GB SSD</div>
            <div class="pcard-foot">
              <div class="price">৳88,000</div>
              <button class="btn-cart js-add-cart" data-name="Dell OptiPlex 7010 SFF">Add to Cart</button>
            </div>
          </div>
        </article>

        <article class="pcard">
          <a class="pcard-img" href="{{ url('product') }}"><img data-ph="Lenovo ThinkCentre M70q Tiny" data-tone="1" data-mode="desktop" alt=""></a>
          <div class="pcard-body">
            <div class="pcard-brand">Lenovo</div>
            <h3 class="pcard-name"><a href="{{ url('product') }}">Lenovo ThinkCentre M70q Tiny i5</a></h3>
            <div class="pcard-meta">i5-12400T · 8GB · 256GB SSD</div>
            <div class="pcard-foot">
              <div class="price">৳72,000</div>
              <button class="btn-cart js-add-cart" data-name="Lenovo ThinkCentre M70q Tiny">Add to Cart</button>
            </div>
          </div>
        </article>

        <article class="pcard">
          <a class="pcard-img" href="{{ url('product') }}"><img data-ph="Apple Mac Mini M2 Desktop" data-tone="2" data-mode="desktop" alt=""></a>
          <div class="pcard-body">
            <div class="pcard-brand">Apple</div>
            <h3 class="pcard-name"><a href="{{ url('product') }}">Apple Mac Mini M2 8GB 256GB</a></h3>
            <div class="pcard-meta">Apple M2 · 8GB · 256GB SSD</div>
            <div class="pcard-foot">
              <div class="price">৳118,000</div>
              <button class="btn-cart js-add-cart" data-name="Apple Mac Mini M2">Add to Cart</button>
            </div>
          </div>
        </article>

        <article class="pcard">
          <a class="pcard-img" href="{{ url('product') }}"><span class="pcard-flag badge badge-red">New</span><img data-ph="Universe Streaming Build PC" data-tone="5" data-mode="desktop" alt=""></a>
          <div class="pcard-body">
            <div class="pcard-brand">Universe Build</div>
            <h3 class="pcard-name"><a href="{{ url('product') }}">Universe Streaming PC Core i5 14400F</a></h3>
            <div class="pcard-meta">i5-14400F · 32GB · 1TB SSD</div>
            <div class="pcard-foot">
              <div class="price">৳128,000</div>
              <button class="btn-cart js-add-cart" data-name="Universe Streaming PC Core i5 14400F">Add to Cart</button>
            </div>
          </div>
        </article>

        <article class="pcard">
          <a class="pcard-img" href="{{ url('product') }}"><img data-ph="MSI Cubi 5 Mini PC" data-tone="6" data-mode="desktop" alt=""></a>
          <div class="pcard-body">
            <div class="pcard-brand">MSI</div>
            <h3 class="pcard-name"><a href="{{ url('product') }}">MSI Cubi 5 Mini PC Core i5</a></h3>
            <div class="pcard-meta">i5-1155G7 · 8GB · 256GB SSD</div>
            <div class="pcard-foot">
              <div class="price">৳66,500</div>
              <button class="btn-cart js-add-cart" data-name="MSI Cubi 5 Mini PC">Add to Cart</button>
            </div>
          </div>
        </article>

      </div>
      <button class="prow-arrow next" aria-label="Scroll right">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"><path d="M9 5l7 7-7 7"/></svg>
      </button>
    </div>
  </section>

  <!-- ============ GAMING GEAR (10 cards) ============ -->
  <section class="container">
    <header class="sec-head">
      <h2 class="sec-title">Gaming Gear</h2>
      <a class="sec-link" href="{{ url('category') }}">View All →</a>
    </header>
    <div class="prow">
      <button class="prow-arrow prev" aria-label="Scroll left">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"><path d="M15 5l-7 7 7 7"/></svg>
      </button>
      <div class="prow-track" id="rowGaming">

        <article class="pcard">
          <a class="pcard-img" href="{{ url('product') }}"><span class="pcard-flag badge badge-orange">Best Seller</span><img data-ph="Logitech G Pro X Superlight 2 Mouse" data-tone="4" data-mode="mouse" alt=""></a>
          <div class="pcard-body">
            <div class="pcard-brand">Logitech</div>
            <h3 class="pcard-name"><a href="{{ url('product') }}">Logitech G Pro X Superlight 2 Mouse</a></h3>
            <div class="pcard-meta">3200K HERO 2 Sensor · 60g</div>
            <div class="pcard-foot">
              <div class="price">৳12,900</div>
              <button class="btn-cart js-add-cart" data-name="Logitech G Pro X Superlight 2">Add to Cart</button>
            </div>
          </div>
        </article>

        <article class="pcard">
          <a class="pcard-img" href="{{ url('product') }}"><img data-ph="Razer BlackWidow V4 Keyboard" data-tone="2" data-mode="keyboard" alt=""></a>
          <div class="pcard-body">
            <div class="pcard-brand">Razer</div>
            <h3 class="pcard-name"><a href="{{ url('product') }}">Razer BlackWidow V4 Mechanical Keyboard</a></h3>
            <div class="pcard-meta">Razer Green Switch · RGB</div>
            <div class="pcard-foot">
              <div class="price">৳15,500</div>
              <button class="btn-cart js-add-cart" data-name="Razer BlackWidow V4">Add to Cart</button>
            </div>
          </div>
        </article>

        <article class="pcard">
          <a class="pcard-img" href="{{ url('product') }}"><img data-ph="SteelSeries Arctis Nova 5 Headset" data-tone="6" data-mode="headset" alt=""></a>
          <div class="pcard-body">
            <div class="pcard-brand">SteelSeries</div>
            <h3 class="pcard-name"><a href="{{ url('product') }}">SteelSeries Arctis Nova 5 Headset</a></h3>
            <div class="pcard-meta">Multi-platform · Detachable mic</div>
            <div class="pcard-foot">
              <div class="price">৳9,800</div>
              <button class="btn-cart js-add-cart" data-name="SteelSeries Arctis Nova 5">Add to Cart</button>
            </div>
          </div>
        </article>

        <article class="pcard">
          <a class="pcard-img" href="{{ url('product') }}"><img data-ph="MSI Vigor GK320 Keyboard" data-tone="1" data-mode="keyboard" alt=""></a>
          <div class="pcard-body">
            <div class="pcard-brand">MSI</div>
            <h3 class="pcard-name"><a href="{{ url('product') }}">MSI Vigor GK320 Gaming Keyboard</a></h3>
            <div class="pcard-meta">Mechanical · RGB Backlight</div>
            <div class="pcard-foot">
              <div class="price">৳5,300</div>
              <button class="btn-cart js-add-cart" data-name="MSI Vigor GK320">Add to Cart</button>
            </div>
          </div>
        </article>

        <article class="pcard">
          <a class="pcard-img" href="{{ url('product') }}"><img data-ph="Logitech G502 HERO Mouse" data-tone="3" data-mode="mouse" alt=""></a>
          <div class="pcard-body">
            <div class="pcard-brand">Logitech</div>
            <h3 class="pcard-name"><a href="{{ url('product') }}">Logitech G502 HERO Gaming Mouse</a></h3>
            <div class="pcard-meta">25K DPI · 11 Buttons</div>
            <div class="pcard-foot">
              <div class="price">৳6,200</div>
              <button class="btn-cart js-add-cart" data-name="Logitech G502 HERO">Add to Cart</button>
            </div>
          </div>
        </article>

        <article class="pcard">
          <a class="pcard-img" href="{{ url('product') }}"><img data-ph="Corsair HS65 Surround Headset" data-tone="5" data-mode="headset" alt=""></a>
          <div class="pcard-body">
            <div class="pcard-brand">Corsair</div>
            <h3 class="pcard-name"><a href="{{ url('product') }}">Corsair HS65 Surround Headset</a></h3>
            <div class="pcard-meta">7.1 Surround · Noise-cancelling mic</div>
            <div class="pcard-foot">
              <div class="price">৳8,900</div>
              <button class="btn-cart js-add-cart" data-name="Corsair HS65 Surround">Add to Cart</button>
            </div>
          </div>
        </article>

        <article class="pcard">
          <a class="pcard-img" href="{{ url('product') }}"><img data-ph="Razer Basilisk V3 Mouse" data-tone="2" data-mode="mouse" alt=""></a>
          <div class="pcard-body">
            <div class="pcard-brand">Razer</div>
            <h3 class="pcard-name"><a href="{{ url('product') }}">Razer Basilisk V3 Gaming Mouse</a></h3>
            <div class="pcard-meta">26K DPI · 11 Buttons · RGB</div>
            <div class="pcard-foot">
              <div class="price">৳7,400</div>
              <button class="btn-cart js-add-cart" data-name="Razer Basilisk V3">Add to Cart</button>
            </div>
          </div>
        </article>

        <article class="pcard">
          <a class="pcard-img" href="{{ url('product') }}"><span class="pcard-flag badge badge-red">New</span><img data-ph="Universe Gaming Chair Pro" data-tone="1" data-mode="generic" alt=""></a>
          <div class="pcard-body">
            <div class="pcard-brand">Universe</div>
            <h3 class="pcard-name"><a href="{{ url('product') }}">Universe Ergo Gaming Chair Pro</a></h3>
            <div class="pcard-meta">Reclining · Lumbar support</div>
            <div class="pcard-foot">
              <div class="price">৳18,500</div>
              <button class="btn-cart js-add-cart" data-name="Universe Ergo Gaming Chair Pro">Add to Cart</button>
            </div>
          </div>
        </article>

        <article class="pcard">
          <a class="pcard-img" href="{{ url('product') }}"><img data-ph="GameSir T4 Cyclone Controller" data-tone="4" data-mode="generic" alt=""></a>
          <div class="pcard-body">
            <div class="pcard-brand">GameSir</div>
            <h3 class="pcard-name"><a href="{{ url('product') }}">GameSir T4 Cyclone Wireless Controller</a></h3>
            <div class="pcard-meta">PC / Android · Hall effect sticks</div>
            <div class="pcard-foot">
              <div class="price">৳5,600</div>
              <button class="btn-cart js-add-cart" data-name="GameSir T4 Cyclone">Add to Cart</button>
            </div>
          </div>
        </article>

        <article class="pcard">
          <a class="pcard-img" href="{{ url('product') }}"><img data-ph="Havit KB487L Keyboard Mouse Combo" data-tone="3" data-mode="keyboard" alt=""></a>
          <div class="pcard-body">
            <div class="pcard-brand">Havit</div>
            <h3 class="pcard-name"><a href="{{ url('product') }}">Havit KB487L Keyboard Mouse Combo</a></h3>
            <div class="pcard-meta">Rainbow backlight · Budget combo</div>
            <div class="pcard-foot">
              <div class="price">৳3,900</div>
              <button class="btn-cart js-add-cart" data-name="Havit KB487L Combo">Add to Cart</button>
            </div>
          </div>
        </article>

      </div>
      <button class="prow-arrow next" aria-label="Scroll right">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"><path d="M9 5l7 7-7 7"/></svg>
      </button>
    </div>
  </section>

  <!-- ============ BRAND STRIP ============ -->
  <section class="container">
    <header class="sec-head">
      <h2 class="sec-title">Top Brands</h2>
    </header>
    <div class="brand-strip">
      <div class="brand-track">
        <a class="brand-tile" href="{{ url('category') }}">Intel</a>
        <a class="brand-tile" href="{{ url('category') }}">AMD</a>
        <a class="brand-tile" href="{{ url('category') }}">Asus</a>
        <a class="brand-tile" href="{{ url('category') }}">Lenovo</a>
        <a class="brand-tile" href="{{ url('category') }}">HP</a>
        <a class="brand-tile" href="{{ url('category') }}">Dell</a>
        <a class="brand-tile" href="{{ url('category') }}">Acer</a>
        <a class="brand-tile" href="{{ url('category') }}">MSI</a>
        <a class="brand-tile" href="{{ url('category') }}">Gigabyte</a>
        <a class="brand-tile" href="{{ url('category') }}">Logitech</a>
        <a class="brand-tile" href="{{ url('category') }}">Samsung</a>
        <a class="brand-tile" href="{{ url('category') }}">Walton</a>
      </div>
    </div>
  </section>
@endsection
