@php
    $isVendor = ($dashSection ?? 'account') === 'vendor';
    $u = auth($isVendor ? 'vendor' : 'web')->user();
    $isVendorApproved = $isVendor && $u?->vendor?->status === 'approved';
    $r = request();
    $shortName = $u ? \Illuminate\Support\Str::before($u->name, ' ') : ($isVendor ? 'Vendor' : 'Customer');
    $roleTag = $isVendor ? 'Vendor' : 'Account';
    $storeHost = parse_url(url('/'), PHP_URL_HOST) ?: 'universetech.com.bd';
    // Phase 22A — admin "Login as customer" / Phase 24 — "Login as merchant" impersonation bar
    $impersonating = session('impersonator_admin_id') && ($isVendor ? session('impersonator_vendor_id') : session('impersonator_customer_id'));

    $ptMenus = $isVendor ? ($isVendorApproved ? [
        ['label' => 'Dashboard', 'url' => route('vendor.dashboard'), 'active' => $r->routeIs('vendor.dashboard')],
        ['label' => 'Orders', 'url' => route('vendor.orders'), 'active' => $r->routeIs('vendor.orders*')],
        ['label' => 'Products', 'url' => route('vendor.products'), 'active' => $r->routeIs('vendor.products')],
        ['label' => 'Inventory', 'url' => route('vendor.inventory'), 'active' => $r->routeIs('vendor.inventory*')],
        ['label' => 'Payouts', 'url' => route('vendor.payouts'), 'active' => $r->routeIs('vendor.payouts*')],
        ['label' => 'Reports', 'url' => route('vendor.reports'), 'active' => $r->routeIs('vendor.reports')],
        ['label' => 'Settings', 'url' => route('vendor.settings'), 'active' => $r->routeIs('vendor.settings*')],
    ] : [
        ['label' => 'Verification', 'url' => route('vendor.verification'), 'active' => $r->routeIs('vendor.verification*')],
    ]) : [
        ['label' => 'Dashboard', 'url' => route('account.dashboard'), 'active' => $r->routeIs('account.dashboard')],
        ['label' => 'My Orders', 'url' => route('account.orders'), 'active' => $r->routeIs('account.orders*')],
        ['label' => 'Wishlist', 'url' => route('account.wishlist'), 'active' => $r->routeIs('account.wishlist')],
        ['label' => 'Reviews', 'url' => route('account.reviews'), 'active' => $r->routeIs('account.reviews')],
        ['label' => 'Wallet', 'url' => route('account.wallet'), 'active' => $r->routeIs('account.wallet')],
        ['label' => 'Returns', 'url' => route('account.returns'), 'active' => $r->routeIs('account.returns*')],
    ];
@endphp
<header class="ad-topbar pt-topbar">
  <button class="db-menu" type="button" aria-label="Toggle menu">
    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><path d="M3 5h18M3 12h18M3 19h18"/></svg>
  </button>

  <a class="ad-brand" href="{{ $isVendor ? ($isVendorApproved ? route('vendor.dashboard') : route('vendor.verification')) : route('account.dashboard') }}">
    <img src="{{ asset('assets/logo.svg') }}" alt="Universe Tech logo">
    <span class="ad-brand-text">Universe<b>Tech</b></span>
    <span class="ad-brand-tag">{{ $roleTag }}</span>
  </a>

  <nav class="ad-menu pt-menu" aria-label="Portal menu">
    @foreach ($ptMenus as $menu)
      <div class="ad-menu-item {{ $menu['active'] ? 'active' : '' }}">
        <a class="ad-menu-link" href="{{ $menu['url'] }}">{{ $menu['label'] }}</a>
      </div>
    @endforeach
  </nav>

  <div class="ad-top-right">
    <a class="ad-site-badge" href="{{ url('/') }}" target="_blank" rel="noopener" title="Open storefront in a new tab">
      <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3a14 14 0 0 1 0 18M12 3a14 14 0 0 0 0 18"/></svg>
      {{ $storeHost }}
    </a>

    <div class="db-profile ad-profile">
      <button class="db-profile-btn" type="button" aria-haspopup="true">
        <span class="ad-avatar">{{ $u?->initials() ?? ($isVendor ? 'VH' : 'UT') }}</span>
        <b>{{ $shortName }}</b>
        <span class="caret">▾</span>
      </button>
      <div class="db-menu-drop">
        @if ($isVendor)
          @if ($isVendorApproved)
            <a href="{{ route('vendor.dashboard') }}">Dashboard</a>
            <a href="{{ route('vendor.settings') }}">Store Settings</a>
          @else
            <a href="{{ route('vendor.verification') }}">Verification</a>
          @endif
        @else
          <a href="{{ route('account.dashboard') }}">Dashboard</a>
          <a href="{{ route('account.profile') }}">My Profile</a>
          <a href="{{ route('account.addresses') }}">Addresses</a>
        @endif
        <a href="{{ url('/') }}" target="_blank" rel="noopener">Visit Storefront ↗</a>
        <hr>
        <form method="POST" action="{{ route($isVendor ? 'vendor.logout' : 'logout.customer') }}">
          @csrf
          <button type="submit">Sign Out</button>
        </form>
      </div>
    </div>
  </div>
</header>
@if ($impersonating)
  <div class="crm-imp-bar" role="status">
    @if ($isVendor)
      <span><b>Admin mode:</b> you are signed in as <b>{{ $u?->name }}</b> (merchant #{{ session('impersonator_vendor_id') }}) in the vendor console — the admin console on this device stays signed in.</span>
      <form method="POST" action="{{ route('vendor.impersonation.stop') }}">
        @csrf
        <button type="submit">Return to Admin</button>
      </form>
    @else
      <span><b>Admin mode:</b> you are signed in as <b>{{ $u?->name }}</b> (customer #{{ $u?->id }}) in the storefront — the admin console on this device stays signed in.</span>
      <form method="POST" action="{{ route('account.impersonation.stop') }}">
        @csrf
        <button type="submit">Return to Admin</button>
      </form>
    @endif
  </div>
@endif
