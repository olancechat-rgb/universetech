<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>@yield('title', 'Universe Tech — Computers, Laptops &amp; Gadgets in Bangladesh')</title>
  <meta name="description" content="@yield('description', 'Universe Tech — computers, laptops, components, phones and gadgets with branches across Bangladesh.')">
  <link rel="icon" type="image/svg+xml" href="{{ asset('assets/favicon.svg') }}">
  <meta name="csrf-token" content="{{ csrf_token() }}">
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
      <div class="topbar-left">Welcome to Universe Tech — your universe of technology, since 2010</div>
      <div class="topbar-right">
        <a href="{{ url('about') }}">About</a>
        <a href="{{ url('contact') }}">Contact</a>
        <a href="{{ url('faq') }}">Help</a>
        <span class="hotline">Hotline: 16793</span>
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

        <a class="logo" href="{{ url('/') }}" aria-label="Universe Tech home">
          <img src="{{ asset('assets/logo.svg') }}" alt="Universe Tech logo" width="46" height="46">
          <span class="logo-text">Universe<b>TECH</b></span>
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
          <input class="search-input" type="text" name="q" placeholder="Search entire store...">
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
          <a class="btn-pc" href="{{ url('pc-builder') }}">PC Builder</a>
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
          <img src="{{ asset('assets/logo.svg') }}" alt="Universe Tech logo" width="42" height="42">
          <span class="logo-text">Universe<b>TECH</b></span>
        </div>
        <p>Universe Tech is an original demo e-commerce template — your universe of computers, laptops, components and gadgets, with branches in Dhaka, Chattogram and Sylhet.</p>
        <ul class="f-contact">
          <li>
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M22 16.9v3a2 2 0 0 1-2.2 2 19.8 19.8 0 0 1-8.6-3.1 19.5 19.5 0 0 1-6-6A19.8 19.8 0 0 1 2.1 4.2 2 2 0 0 1 4.1 2h3a2 2 0 0 1 2 1.7c.1 1 .4 2 .7 2.9a2 2 0 0 1-.5 2.1L8 10a16 16 0 0 0 6 6l1.3-1.3a2 2 0 0 1 2.1-.5c.9.3 1.9.6 2.9.7a2 2 0 0 1 1.7 2z"/></svg>
            <span>Hotline: 16793 (9:00 AM – 9:00 PM)</span>
          </li>
          <li>
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="4" width="20" height="16" rx="2"/><path d="m2 7 10 6 10-6"/></svg>
            <span>support@universetech.example</span>
          </li>
        </ul>
        <div class="f-social">
          <a href="#" aria-label="Facebook"><svg width="15" height="15" viewBox="0 0 24 24" fill="currentColor"><path d="M14 8h3V4.5c-.5-.1-1.6-.2-2.9-.2-2.9 0-4.8 1.8-4.8 5V12H6v3.8h3.3V24h4v-8.2h3.1l.5-3.8h-3.6V9.7c0-1.1.3-1.7 1.7-1.7z"/></svg></a>
          <a href="#" aria-label="X"><svg width="14" height="14" viewBox="0 0 24 24" fill="currentColor"><path d="M17.7 3H21l-7.3 8.3L22.2 21h-6.7l-5.3-6.8L4 21H.8l7.8-8.9L1 3h6.9l4.8 6.3L17.7 3zm-1.2 16h1.9L6.9 4.9H4.9L16.5 19z"/></svg></a>
          <a href="#" aria-label="YouTube"><svg width="16" height="16" viewBox="0 0 24 24" fill="currentColor"><path d="M23 7.5s-.2-1.6-.9-2.3c-.9-.9-1.9-.9-2.3-1C16.4 4 12 4 12 4s-4.4 0-7.8.2c-.4.1-1.4.1-2.3 1-.7.7-.9 2.3-.9 2.3S.8 9.4.8 11.3v1.4C.8 14.6 1 16.5 1 16.5s.2 1.6.9 2.3c.9.9 2 .9 2.5 1 1.8.2 7.6.2 7.6.2s4.4 0 7.8-.3c.4-.1 1.4-.1 2.3-1 .7-.7.9-2.3.9-2.3s.2-1.9.2-3.8v-1.4c0-1.9-.2-3.8-.2-3.8zM9.8 15V8.4l6.2 3.3L9.8 15z"/></svg></a>
          <a href="#" aria-label="LinkedIn"><svg width="14" height="14" viewBox="0 0 24 24" fill="currentColor"><path d="M6.9 8.2H3.2V21h3.7V8.2zM5 2.6a2.2 2.2 0 1 0 0 4.3 2.2 2.2 0 0 0 0-4.3zM21 13.9c0-3.9-2.1-5.8-4.9-5.8-2.2 0-3.2 1.2-3.7 2.1V8.2H8.6c.1 1 0 12.8 0 12.8h3.8v-7.1c0-.4 0-.7.1-1 .3-.7 1-1.5 2-1.5 1.4 0 2 1.2 2 2.9V21H21v-7.1z"/></svg></a>
        </div>
      </div>

      <div class="f-col">
        <h3 class="f-title">Information</h3>
        <ul class="f-links">
          <li><a href="{{ url('about') }}">About Us</a></li>
          <li><a href="{{ url('contact') }}">Contact Us</a></li>
          <li><a href="{{ url('offers') }}">Latest Offers</a></li>
          <li><a href="{{ url('blog') }}">Blog</a></li>
          <li><a href="{{ url('pc-builder') }}">PC Builder</a></li>
          <li><a href="{{ url('compare') }}">Compare Products</a></li>
          <li><a href="{{ url('servicing') }}">Service Center</a></li>
        </ul>
      </div>

      <div class="f-col">
        <h3 class="f-title">Customer Service</h3>
        <ul class="f-links">
          <li><a href="{{ url('faq') }}">FAQ</a></li>
          <li><a href="{{ url('terms') }}">Terms &amp; Conditions</a></li>
          <li><a href="{{ url('privacy') }}">Privacy Policy</a></li>
          <li><a href="{{ url('return-policy') }}">Return Policy</a></li>
          <li><a href="{{ url('contact') }}">Raise a Complaint</a></li>
        </ul>
      </div>

      <div class="f-col">
        <h3 class="f-title">My Account</h3>
        <ul class="f-links">
          <li><a href="{{ url('login') }}">Login</a></li>
          <li><a href="{{ url('register') }}">Register</a></li>
          <li><a href="{{ url('forgot-password') }}">Forgot Password</a></li>
          <li><a href="{{ route('account.dashboard') }}">Account Dashboard</a></li>
          <li><a href="{{ url('account/orders') }}">My Orders</a></li>
          <li><a href="{{ url('account/wishlist') }}">Wishlist</a></li>
          <li><a href="{{ url('vendor/register') }}">Sell on Universe Tech</a></li>
        </ul>
      </div>

      <div class="f-col f-branches">
        <h3 class="f-title">Our Branches</h3>
        <div class="f-branch">
          <b>Dhaka (Head Office)</b>
          124/1 Block-D, Level 7, Bijoy Sarani, Dhaka 1215 · 01711-000111
        </div>
        <div class="f-branch">
          <b>Chattogram</b>
          House 42, GEC Circle, Chattogram 4000 · 01711-000222
        </div>
        <div class="f-branch">
          <b>Sylhet</b>
          Shop 15, Zindabazar Point, Sylhet 3100 · 01711-000333
        </div>
      </div>
    </div>

    <div class="footer-bottom">
      <div class="container footer-bottom-inner">
        <span>© 2026 Universe Tech. Original demo template — all content and artwork are placeholders.</span>
        <div class="pay-row" aria-label="Payment methods">
          <span class="pay-badge pay-bkash">bKash</span>
          <span class="pay-badge pay-nagad">Nagad</span>
          <span class="pay-badge pay-rocket">Rocket</span>
          <span class="pay-badge pay-visa">VISA</span>
          <span class="pay-badge pay-mc">Mastercard</span>
          <span class="pay-badge pay-amex">AMEX</span>
        </div>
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
