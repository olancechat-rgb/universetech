@php
  use App\Support\SiteAppearance;
  use App\Models\Setting;

  $sa = SiteAppearance::all();
  $siteName = (string) (Setting::get('site_name', 'Universe Tech') ?? 'Universe Tech');
  $hotline = (string) (Setting::get('hotline', '') ?? '');
  $hotlineLabel = $sa['topbar_hotline_label'] !== '' ? $sa['topbar_hotline_label'] : 'Hotline';
  $supportEmail = (string) (Setting::get('support_email', '') ?? '');
  $logoUrl = SiteAppearance::logoUrl();
  $brandHtml = SiteAppearance::brandHtml();
  $topbarLinks = SiteAppearance::topbarLinks();
  $footerColumns = SiteAppearance::footerColumns();
  $branches = SiteAppearance::branches();
  $socialLinks = SiteAppearance::social();
  $paymentBadges = SiteAppearance::badges();

  /* ---------- SEO (Phase 23): page sections override the global defaults ---------- */
  /* Blade stores inline @section('title', '...') already HTML-escaped, so defaults are escaped
     the same way here and every SEO value below is printed raw with {!! !!}. */
  $pageTitle = trim((string) $__env->yieldContent('title', e((string) $sa['seo_meta_title'])));
  $pageDesc = trim((string) $__env->yieldContent('description', e((string) $sa['seo_meta_description'])));
  $pageKeywords = trim((string) $__env->yieldContent('keywords', e((string) $sa['seo_meta_keywords'])));
  $pageRobots = trim((string) $__env->yieldContent('robots', e((string) $sa['seo_robots'])));
  $canonical = trim((string) $__env->yieldContent('canonical', url()->current()));
  $ogImage = trim((string) $__env->yieldContent('og_image', (string) SiteAppearance::ogImageUrl()));
  $ogType = trim((string) $__env->yieldContent('og_type', 'website'));
  if ($pageRobots === '') { $pageRobots = 'index,follow'; }
  if ($pageTitle === '') { $pageTitle = $siteName; }
  if ($canonical === '') { $canonical = url()->current(); }

  $orgSchema = [
      '@context' => 'https://schema.org',
      '@graph' => [
          array_filter([
              '@type' => 'Organization',
              '@id' => url('/').'#organization',
              'name' => $siteName,
              'url' => url('/'),
              'logo' => $logoUrl,
              'email' => $supportEmail ?: null,
              'telephone' => $hotline ?: null,
              'sameAs' => array_values(array_filter(array_map(
                  fn ($s) => $s['url'],
                  array_filter($socialLinks, fn ($s) => (bool) preg_match('~^https?://~i', $s['url']))
              ))) ?: null,
          ]),
          [
              '@type' => 'WebSite',
              '@id' => url('/').'#website',
              'name' => $siteName,
              'url' => url('/'),
              'potentialAction' => [
                  '@type' => 'SearchAction',
                  'target' => url('search').'?q={search_term_string}',
                  'query-input' => 'required name=search_term_string',
              ],
          ],
      ],
  ];
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>{!! $pageTitle !!}</title>
  <meta name="description" content="{!! $pageDesc !!}">
  @if ($pageKeywords !== '')
    <meta name="keywords" content="{!! $pageKeywords !!}">
  @endif
  @if ($sa['seo_meta_author'] !== '')
    <meta name="author" content="{{ $sa['seo_meta_author'] }}">
  @endif
  <meta name="robots" content="{!! $pageRobots !!}">
  <link rel="canonical" href="{{ $canonical }}">

  <!-- Favicon -->
  <link rel="icon" type="{{ SiteAppearance::faviconType() }}" href="{{ SiteAppearance::faviconUrl() }}">
  <link rel="apple-touch-icon" href="{{ SiteAppearance::faviconUrl() }}">

  <!-- Open Graph -->
  <meta property="og:site_name" content="{{ $siteName }}">
  <meta property="og:type" content="{!! $ogType !== '' ? $ogType : 'website' !!}">
  <meta property="og:title" content="{!! $pageTitle !!}">
  <meta property="og:description" content="{!! $pageDesc !!}">
  <meta property="og:url" content="{{ $canonical }}">
  @if ($ogImage !== '')
    <meta property="og:image" content="{{ $ogImage }}">
  @endif
  @if ($sa['seo_og_locale'] !== '')
    <meta property="og:locale" content="{{ $sa['seo_og_locale'] }}">
  @endif

  <!-- Twitter / X card -->
  <meta name="twitter:card" content="{{ $sa['seo_twitter_card'] !== '' ? $sa['seo_twitter_card'] : 'summary_large_image' }}">
  @if ($sa['seo_twitter_site'] !== '')
    <meta name="twitter:site" content="{{ $sa['seo_twitter_site'] }}">
  @endif
  <meta name="twitter:title" content="{!! $pageTitle !!}">
  <meta name="twitter:description" content="{!! $pageDesc !!}">
  @if ($ogImage !== '')
    <meta name="twitter:image" content="{{ $ogImage }}">
  @endif

  <!-- Search engine verification -->
  @if ($sa['seo_google_verification'] !== '')
    <meta name="google-site-verification" content="{{ $sa['seo_google_verification'] }}">
  @endif
  @if ($sa['seo_bing_verification'] !== '')
    <meta name="msvalidate.01" content="{{ $sa['seo_bing_verification'] }}">
  @endif
  @if ($sa['seo_yandex_verification'] !== '')
    <meta name="yandex-verification" content="{{ $sa['seo_yandex_verification'] }}">
  @endif
  @if ($sa['seo_facebook_verification'] !== '')
    <meta name="facebook-domain-verification" content="{{ $sa['seo_facebook_verification'] }}">
  @endif

  <meta name="csrf-token" content="{{ csrf_token() }}">

  @if (request()->routeIs('home'))
    <script type="application/ld+json">{!! json_encode($orgSchema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) !!}</script>
  @endif
  @if ($sa['seo_custom_head'] !== '')
    {!! $sa['seo_custom_head'] !!}
  @endif

  @if ($sa['seo_ga4_id'] !== '')
    <!-- Google Analytics 4 -->
    <script async src="https://www.googletagmanager.com/gtag/js?id={{ urlencode($sa['seo_ga4_id']) }}"></script>
    <script>window.dataLayer=window.dataLayer||[];function gtag(){dataLayer.push(arguments);}gtag('js',new Date());gtag('config','{{ $sa['seo_ga4_id'] }}');</script>
  @endif
  @if ($sa['seo_gtm_id'] !== '')
    <!-- Google Tag Manager -->
    <script>(function(w,d,s,l,i){w[l]=w[l]||[];w[l].push({'gtm.start':new Date().getTime(),event:'gtm.js'});var f=d.getElementsByTagName(s)[0],j=d.createElement(s),dl=l!='dataLayer'?'&l='+l:'';j.async=true;j.src='https://www.googletagmanager.com/gtm.js?id='+i+dl;f.parentNode.insertBefore(j,f);})(window,document,'script','dataLayer','{{ $sa['seo_gtm_id'] }}');</script>
  @endif
  @if ($sa['seo_fb_pixel'] !== '')
    <!-- Meta Pixel -->
    <script>!function(f,b,e,v,n,t,s){if(f.fbq)return;n=f.fbq=function(){n.callMethod?n.callMethod.apply(n,arguments):n.queue.push(arguments)};if(!f._fbq)f._fbq=n;n.push=n;n.loaded=!0;n.version='2.0';n.queue=[];t=b.createElement(e);t.async=!0;t.src=v;s=b.getElementsByTagName(e)[0];s.parentNode.insertBefore(t,s)}(window,document,'script','https://connect.facebook.net/en_US/fbevents.js');fbq('init','{{ $sa['seo_fb_pixel'] }}');fbq('track','PageView');</script>
  @endif

  <link rel="stylesheet" href="{{ asset('css/style.css') }}">
  @if (! empty($popupCandidates))
    <link rel="stylesheet" href="{{ asset('css/popup.css') }}">
  @endif
  @stack('styles')
</head>
<body>

  <!-- ============ TOP BAR ============ -->
  <div class="topbar">
    <div class="container topbar-inner">
      <div class="topbar-left">{{ SiteAppearance::text('topbar_text') }}</div>
      <div class="topbar-right">
        @foreach ($topbarLinks as $link)
          <a href="{{ SiteAppearance::href($link['url']) }}">{{ $link['label'] }}</a>
        @endforeach
        @if ($hotline !== '')
          <span class="hotline">{{ $hotlineLabel }}: {{ $hotline }}</span>
        @endif
      </div>
    </div>
  </div>

  <!-- ============ STICKY HEADER ============ -->
  <header class="site-header">
    <div class="header-main">
      <div class="container header-inner">

        <button class="menu-toggle" id="menuToggle" aria-label="Open category menu">
          <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><path d="M3 5h18M3 12h18M3 19h18"/></svg>
        </button>

        <a class="logo" href="{{ url('/') }}" aria-label="{{ $siteName }} home">
          <img src="{{ $logoUrl }}" alt="{{ $siteName }} logo" width="46" height="46">
          <span class="logo-text">{!! $brandHtml !!}@if ($sa['header_tagline'] !== '')<small class="logo-tag">{{ $sa['header_tagline'] }}</small>@endif</span>
        </a>

        <form class="search" action="{{ url('search') }}" method="get" role="search">
          <select class="search-cat" name="cat" aria-label="Search category">
            <option value="">All Categories</option>
            <option>Appliance</option><option>Desktop</option><option>Laptop</option>
            <option>Component</option><option>Monitor</option><option>Power</option>
            <option>Phone</option><option>Tablet</option><option>Office Equipment</option>
            <option>Camera</option><option>Security</option><option>Networking</option>
            <option>Software</option><option>Server &amp; Storage</option><option>Accessories</option>
            <option>Gadget</option><option>Gaming</option><option>Lifestyle</option>
          </select>
          <input class="search-input" type="text" name="q" placeholder="{{ $sa['header_search_placeholder'] !== '' ? $sa['header_search_placeholder'] : 'Search entire store...' }}">
          <button class="search-btn" type="submit">Search</button>
        </form>

        <nav class="header-actions">
          <a class="ha-link" href="{{ url('offers') }}">
            <span class="ha-icon">
              <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"><rect x="3" y="8" width="18" height="4" rx="1"/><path d="M12 8v13M5 12v8a1 1 0 0 0 1 1h12a1 1 0 0 0 1-1v-8M14.5 8a2.5 2.5 0 1 0-5 0"/></svg>
            </span>
            <span>Offers</span><span class="ha-sub">Latest Deals</span>
          </a>
          @auth('web')
            <a class="ha-link" href="{{ route('account.dashboard') }}">
              <span class="ha-icon">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><circle cx="12" cy="8" r="4"/><path d="M4 21c1.5-4 5-5.5 8-5.5s6.5 1.5 8 5.5"/></svg>
              </span>
              <span>Account</span><span class="ha-sub">{{ \Illuminate\Support\Str::before(auth('web')->user()->name, ' ') }}</span>
            </a>
          @else
            <a class="ha-link" href="{{ url('login') }}">
              <span class="ha-icon">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><circle cx="12" cy="8" r="4"/><path d="M4 21c1.5-4 5-5.5 8-5.5s6.5 1.5 8 5.5"/></svg>
              </span>
              <span>Account</span><span class="ha-sub">Login / Register</span>
            </a>
          @endauth
          <a class="ha-link" href="{{ url('cart') }}">
            <span class="ha-icon">
              <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M3 4h2l2.4 12.2A2 2 0 0 0 9.4 18h8.9a2 2 0 0 0 2-1.6L21.5 8H6"/><circle cx="10" cy="21" r="1.4"/><circle cx="18" cy="21" r="1.4"/></svg>
              <span class="badge-count js-cart-count">0</span>
            </span>
            <span>Cart</span><span class="ha-sub">My Cart</span>
          </a>
          <a class="btn-pc" href="{{ url('pc-builder') }}">{{ $sa['header_pc_label'] !== '' ? $sa['header_pc_label'] : 'PC Builder' }}</a>
        </nav>
      </div>
    </div>

  
  </header>

  @include('partials.public.catbar')
  @include('partials.public.drawer')

  {{-- Page content --}}
  @include('partials.public.alerts')
  @yield('content')

  <!-- ============ FOOTER ============ -->
  <footer class="site-footer">
    <div class="container footer-grid">

      <div class="f-col f-about">
        <div class="f-logo">
          <img src="{{ $logoUrl }}" alt="{{ $siteName }} logo" width="42" height="42">
          <span class="logo-text">{!! $brandHtml !!}</span>
        </div>
        <p>{{ $sa['footer_about'] }}</p>
        <ul class="f-contact">
          @if ($hotline !== '')
            <li>
              <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M22 16.9v3a2 2 0 0 1-2.2 2 19.8 19.8 0 0 1-8.6-3.1 19.5 19.5 0 0 1-6-6A19.8 19.8 0 0 1 2.1 4.2 2 2 0 0 1 4.1 2h3a2 2 0 0 1 2 1.7c.1 1 .4 2 .7 2.9a2 2 0 0 1-.5 2.1L8 10a16 16 0 0 0 6 6l1.3-1.3a2 2 0 0 1 2.1-.5c.9.3 1.9.6 2.9.7a2 2 0 0 1 1.7 2z"/></svg>
              <span>{{ $hotlineLabel }}: {{ $hotline }}@if ($sa['hotline_hours'] !== '') ({{ $sa['hotline_hours'] }})@endif</span>
            </li>
          @endif
          @if ($supportEmail !== '')
            <li>
              <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="4" width="20" height="16" rx="2"/><path d="m2 7 10 6 10-6"/></svg>
              <span>{{ $supportEmail }}</span>
            </li>
          @endif
        </ul>
        @if (! empty($socialLinks))
          <div class="f-social">
            @foreach ($socialLinks as $social)
              <a href="{{ $social['url'] }}" aria-label="{{ $social['label'] }}" @if (! str_starts_with($social['url'], '#')) target="_blank" rel="noopener" @endif>@include('partials.public.social-icon', ['network' => $social['network']])</a>
            @endforeach
          </div>
        @endif
      </div>

      @foreach ($footerColumns as $col)
        <div class="f-col">
          @if ($col['title'] !== '')
            <h3 class="f-title">{{ $col['title'] }}</h3>
          @endif
          <ul class="f-links">
            @foreach ($col['links'] as $link)
              <li><a href="{{ SiteAppearance::href($link['url']) }}">{{ $link['label'] }}</a></li>
            @endforeach
          </ul>
        </div>
      @endforeach

      @if (! empty($branches))
        <div class="f-col f-branches">
          <h3 class="f-title">{{ $sa['footer_branches_title'] !== '' ? $sa['footer_branches_title'] : 'Our Branches' }}</h3>
          @foreach ($branches as $branch)
            <div class="f-branch">
              @if ($branch['name'] !== '')
                <b>{{ $branch['name'] }}</b>
              @endif
              {{ $branch['address'] }}@if ($branch['phone'] !== '') · {{ $branch['phone'] }}@endif
            </div>
          @endforeach
        </div>
      @endif
    </div>

    <div class="footer-bottom">
      <div class="container footer-bottom-inner">
        <span>{{ SiteAppearance::replaceTokens($sa['footer_copyright']) }}</span>
        @if (! empty($paymentBadges))
          <div class="pay-row" aria-label="Payment methods">
            @foreach ($paymentBadges as $badge)
              @if ($badge['image'])
                <span class="pay-badge pay-img"><img src="{{ $badge['image'] }}" alt="{{ $badge['label'] !== '' ? $badge['label'] : 'Payment method' }}"></span>
              @else
                <span class="pay-badge pay-{{ $badge['tone'] }}">{{ $badge['label'] }}</span>
              @endif
            @endforeach
          </div>
        @endif
      </div>
    </div>
  </footer>

  <!-- ============ FLOATING COMPARE / CART RAIL ============ -->
  <div class="float-rail">
    <a class="rail-btn" href="{{ url('compare') }}" aria-label="Compare products">
      <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M3 6h5l2 5M13 4h8v5h-8zM3 18h5l4-9 3 5h6"/><path d="M18 15l-2.2 2.2L14 15.4"/></svg>
      <span class="rail-label">COMPARE</span>
      <span class="badge-count js-compare-count">0</span>
    </a>
    <a class="rail-btn rail-cart" href="{{ url('cart') }}" aria-label="Shopping cart">
      <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M3 4h2l2.4 12.2A2 2 0 0 0 9.4 18h8.9a2 2 0 0 0 2-1.6L21.5 8H6"/><circle cx="10" cy="21" r="1.4"/><circle cx="18" cy="21" r="1.4"/></svg>
      <span class="rail-label">CART</span>
      <span class="badge-count js-cart-count">0</span>
    </a>
  </div>

  @include('partials.livechat.widget')

  @include('partials.public.popup')

  <script>
    /* Server-side counts (cart + compare sessions) — read by main.js paintBadges() */
    window.UT = window.UT || {};
    window.UT.serverCounts = { cart: {{ app(\App\Services\CartService::class)->countForRequest(request()) }}, compare: {{ count(session('compare_ids', [])) }} };
    /* Currency config — read by js/money.js so JS totals follow Settings → Currency */
    window.UT.currency = @json(\App\Support\Money::jsConfig());
  </script>
  <script src="{{ asset('js/money.js') }}" defer></script>
  <script src="{{ asset('js/placeholder.js') }}" defer></script>
  <script src="{{ asset('js/main.js') }}" defer></script>
  <script src="{{ asset('js/search-suggest.js') }}" defer></script>
  @if (! empty($popupCandidates))
    <script src="{{ asset('js/popup.js') }}" defer></script>
  @endif
  @stack('scripts')
</body>
</html>
