<aside class="db-sidebar">
  <a class="db-brand" href="{{ route('admin.dashboard') }}">
    <img src="{{ asset('assets/logo.svg') }}" alt="Universe Tech logo">
    Universe<b>Tech</b><span class="db-role">Admin</span>
  </a>
  @php
      $u = auth('admin')->user();
      $pendingReviews = \App\Models\Review::where('status', 'pending')->count();
      $pendingVendors = \App\Models\Vendor::whereIn('status', ['pending', 'under_review'])->count();
      $openRmas = \App\Models\RmaRequest::whereIn('status', ['requested', 'approved'])->count();
      $pendingPayouts = \App\Models\VendorPayout::where('status', 'requested')->count();
      $alertsTotal = $pendingReviews + $pendingVendors + $openRmas + $pendingPayouts;
      $unreadMessages = \App\Models\ContactMessage::where('is_read', false)->count();
      $openTickets = \App\Models\ServiceRequest::whereIn('status', ['new', 'in_progress'])->count();
  @endphp
  <div class="db-user">
    <span class="db-avatar">{{ $u?->initials() ?? 'UT' }}</span>
    <span><span class="db-name">{{ $u?->name ?? 'Universe Tech Admin' }}</span><br><span class="db-sub">Super Admin</span></span>
  </div>

  <div class="nav-group">
    <div class="nav-group-title">Overview</div>
    <a class="nav-item {{ request()->routeIs('admin.dashboard') ? 'active' : '' }}" href="{{ route('admin.dashboard') }}">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/></svg>
      <span>Dashboard</span>
      @if ($alertsTotal > 0)<span class="badge-count">{{ $alertsTotal }}</span>@endif
    </a>
    <a class="nav-item {{ request()->routeIs('admin.reports') ? 'active' : '' }}" href="{{ route('admin.reports') }}">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M4 20V10M10 20V4M16 20v-7M22 20H2"/></svg>
      <span>Reports</span>
    </a>
  </div>

  <div class="nav-group">
    <div class="nav-group-title">Catalog</div>
    <a class="nav-item {{ request()->routeIs('admin.attributes*') ? 'active' : '' }}" href="{{ route('admin.attributes') }}">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="3"/><path d="M12 2v3M12 19v3M2 12h3M19 12h3M4.9 4.9l2.1 2.1M17 17l2.1 2.1M19.1 4.9 17 7M7 17l-2.1 2.1"/></svg>
      <span>Attributes</span>
    </a>
    <a class="nav-item {{ request()->routeIs('admin.categories*') ? 'active' : '' }}" href="{{ route('admin.categories') }}">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><path d="M3 14h7v7H3zM14 14h7v7h-7z"/></svg>
      <span>Categories</span>
    </a>
    <a class="nav-item {{ request()->routeIs('admin.products*') ? 'active' : '' }}" href="{{ route('admin.products') }}">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="12" rx="2"/><path d="M2 20h20"/></svg>
      <span>Products</span>
    </a>
    <a class="nav-item {{ request()->routeIs('admin.products.create') ? 'active' : '' }}" href="{{ route('admin.products.create') }}">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 5v14M5 12h14"/></svg>
      <span>Add Product</span>
    </a>
  </div>

  <div class="nav-group">
    <div class="nav-group-title">Sales</div>
    <a class="nav-item {{ request()->routeIs('admin.orders*') ? 'active' : '' }}" href="{{ route('admin.orders') }}">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M21 8l-9-5-9 5v8l9 5 9-5V8z"/><path d="M3 8l9 5 9-5"/><path d="M12 13v8"/></svg>
      <span>Orders</span>
    </a>
    <a class="nav-item {{ request()->routeIs('admin.rmas*') ? 'active' : '' }}" href="{{ route('admin.rmas') }}">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M3 12a9 9 0 1 0 3-6.7"/><path d="M3 4v5h5"/></svg>
      <span>RMA / Returns</span>
      @if ($openRmas > 0)<span class="badge-count">{{ $openRmas }}</span>@endif
    </a>
    <a class="nav-item {{ request()->routeIs('admin.coupons*') ? 'active' : '' }}" href="{{ route('admin.coupons') }}">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M20 12V7a2 2 0 0 0-2-2H6a2 2 0 0 0-2 2v5a2 2 0 1 1 0 4v1a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-1a2 2 0 1 1 0-4z"/><path d="M12 7v10"/></svg>
      <span>Coupons</span>
    </a>
    <a class="nav-item {{ request()->routeIs('admin.reviews*') ? 'active' : '' }}" href="{{ route('admin.reviews') }}">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3l2.7 5.6 6.1.9-4.4 4.3 1 6.1-5.4-2.9-5.4 2.9 1-6.1L3.2 9.5l6.1-.9L12 3z"/></svg>
      <span>Reviews</span>
      @if ($pendingReviews > 0)<span class="badge-count">{{ $pendingReviews }}</span>@endif
    </a>
  </div>

  <div class="nav-group">
    <div class="nav-group-title">People</div>
    <a class="nav-item {{ request()->routeIs('admin.customers*') ? 'active' : '' }}" href="{{ route('admin.customers') }}">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"/></svg>
      <span>Customers</span>
    </a>
    <a class="nav-item {{ request()->routeIs('admin.merchants*') ? 'active' : '' }}" href="{{ route('admin.merchants') }}">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M3 9l1.5-5h15L21 9M3 9v11h18V9M3 9h18M9 20v-6h6v6"/></svg>
      <span>Vendors</span>
      @if ($pendingVendors > 0)<span class="badge-count">{{ $pendingVendors }}</span>@endif
    </a>
    <a class="nav-item {{ request()->routeIs('admin.payouts*') ? 'active' : '' }}" href="{{ route('admin.payouts') }}">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="6" width="20" height="14" rx="2"/><path d="M2 10h20"/><path d="M16 15h2"/></svg>
      <span>Payouts</span>
      @if ($pendingPayouts > 0)<span class="badge-count">{{ $pendingPayouts }}</span>@endif
    </a>
  </div>

  <div class="nav-group">
    <div class="nav-group-title">CMS &amp; System</div>
    <a class="nav-item {{ request()->routeIs('admin.pages*') ? 'active' : '' }}" href="{{ route('admin.pages') }}">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6M16 13H8M16 17H8M10 9H8"/></svg>
      <span>Pages</span>
    </a>
    <a class="nav-item {{ request()->routeIs('admin.posts*') ? 'active' : '' }}" href="{{ route('admin.posts') }}">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M4 22h16a2 2 0 0 0 2-2V4a2 2 0 0 0-2-2H8a2 2 0 0 0-2 2v14a2 2 0 0 1-2 2zm0 0a2 2 0 0 1-2-2v-9c0-1.1.9-2 2-2h2"/><path d="M18 14h-8M15 18h-5"/></svg>
      <span>Blog Posts</span>
    </a>
    <a class="nav-item {{ request()->routeIs('admin.inbox*') ? 'active' : '' }}" href="{{ route('admin.inbox') }}">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M4 4h16a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2z"/><path d="m22 6-10 7L2 6"/></svg>
      <span>Messages</span>
      @if ($unreadMessages > 0)<span class="badge-count">{{ $unreadMessages }}</span>@endif
    </a>
    <a class="nav-item {{ request()->routeIs('admin.tickets*') ? 'active' : '' }}" href="{{ route('admin.tickets') }}">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94l-3.76 3.76z"/></svg>
      <span>Service Tickets</span>
      @if ($openTickets > 0)<span class="badge-count">{{ $openTickets }}</span>@endif
    </a>
    <a class="nav-item {{ request()->routeIs('admin.banners*') ? 'active' : '' }}" href="{{ route('admin.banners') }}">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="5" width="20" height="14" rx="2"/><path d="M6 10l3 3 3-4 3 5 3-4"/></svg>
      <span>Banners</span>
    </a>
    <a class="nav-item {{ request()->routeIs('admin.settings*') ? 'active' : '' }}" href="{{ route('admin.settings') }}">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.7 1.7 0 0 0 .3 1.9l.1.1a2 2 0 1 1-2.8 2.8l-.1-.1a1.7 1.7 0 0 0-1.9-.3 1.7 1.7 0 0 0-1 1.5V21a2 2 0 1 1-4 0v-.1a1.7 1.7 0 0 0-1-1.6 1.7 1.7 0 0 0-1.9.3l-.1.1a2 2 0 1 1-2.8-2.8l.1-.1a1.7 1.7 0 0 0 .3-1.9 1.7 1.7 0 0 0-1.5-1H3a2 2 0 1 1 0-4h.1a1.7 1.7 0 0 0 1.6-1 1.7 1.7 0 0 0-.3-1.9l-.1-.1a2 2 0 1 1 2.8-2.8l.1.1a1.7 1.7 0 0 0 1.9.3h0a1.7 1.7 0 0 0 1-1.5V3a2 2 0 1 1 4 0v.1a1.7 1.7 0 0 0 1 1.5h0a1.7 1.7 0 0 0 1.9-.3l.1-.1a2 2 0 1 1 2.8 2.8l-.1.1a1.7 1.7 0 0 0-.3 1.9v0a1.7 1.7 0 0 0 1.5 1H21a2 2 0 1 1 0 4h-.1a1.7 1.7 0 0 0-1.5 1z"/></svg>
      <span>Settings</span>
    </a>
    <form method="POST" action="{{ route('admin.logout') }}">
      @csrf
      <button type="submit" class="nav-item" style="all:unset;cursor:pointer;width:100%;display:flex;align-items:center;gap:10px;">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><path d="M16 17l5-5-5-5"/><path d="M21 12H9"/></svg>
        <span>Sign Out</span>
      </button>
    </form>
  </div>
</aside>
