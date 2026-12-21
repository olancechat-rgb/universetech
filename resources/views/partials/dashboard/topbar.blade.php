@php
    $dashGuard = ['account' => 'web', 'vendor' => 'vendor', 'admin' => 'admin'][$dashSection] ?? 'web';
    $authUser = auth($dashGuard)->user();
    $fallback = [
        'account' => ['initials' => 'SR', 'name' => 'Sabrina Rahman', 'short' => 'Sabrina', 'sub' => 'Customer', 'role' => 'Account', 'search' => 'Search your orders and products…'],
        'vendor' => ['initials' => 'MH', 'name' => 'Mehedi Hasan', 'short' => 'Mehedi', 'sub' => 'Vendor', 'role' => 'Vendor', 'search' => 'Search products and orders…'],
        'admin' => ['initials' => 'UT', 'name' => 'Universe Tech Admin', 'short' => 'UT Admin', 'sub' => 'Super Admin', 'role' => 'Admin', 'search' => 'Search orders, products, customers…'],
    ][$dashSection] ?? null;

    $initials = $authUser?->initials() ?: $fallback['initials'];
    $shortName = $authUser ? \Illuminate\Support\Str::before($authUser->name, ' ') : $fallback['short'];
    $subText = match (true) {
        $authUser && $dashSection === 'vendor' => ($authUser->vendor?->shop_name ?? 'Vendor'),
        $dashSection === 'admin' => 'Super Admin',
        $authUser && $dashSection === 'account' => 'Customer',
        default => $fallback['sub'],
    };
    $searchPlaceholder = $fallback['search'];
    $logoutRoute = match ($dashSection) {
        'vendor' => 'vendor.logout',
        'admin' => 'admin.logout',
        default => 'logout.customer',
    };
@endphp
<header class="db-topbar">
  <button class="db-menu" aria-label="Toggle menu">
    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><path d="M3 5h18M3 12h18M3 19h18"/></svg>
  </button>
  <div class="db-search">
    <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round"><circle cx="11" cy="11" r="7"/><path d="M21 21l-4.3-4.3"/></svg>
    <input type="text" placeholder="{{ $searchPlaceholder }}">
  </div>
  <div class="db-top-right">
    <a class="db-bell" href="#" aria-label="Notifications">
      <svg width="21" height="21" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M18 8a6 6 0 0 0-12 0c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.7 21a2 2 0 0 1-3.4 0"/></svg>
      <span class="badge-count">0</span>
    </a>
    <div class="db-profile">
      <button class="db-profile-btn" type="button">
        <span class="db-avatar">{{ $initials }}</span><b>{{ $shortName }}</b><span class="caret">▾</span>
      </button>
      <div class="db-menu-drop">
        <a href="#">My Profile</a>
        <a href="#">Settings</a>
        <a href="{{ url('/') }}">Visit Store</a>
        <hr>
        <form method="POST" action="{{ route($logoutRoute) }}">
          @csrf
          <button type="submit" style="all:unset;cursor:pointer;width:100%;display:block;font-size:inherit;">Sign Out</button>
        </form>
      </div>
    </div>
  </div>
</header>
