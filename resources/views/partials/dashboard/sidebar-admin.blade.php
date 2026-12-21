<aside class="db-sidebar">
  <a class="db-brand" href="{{ url('admin/dashboard') }}">
    <img src="{{ asset('assets/logo.svg') }}" alt="Universe Tech logo">
    Universe<b>Tech</b><span class="db-role">Admin</span>
  </a>
  @php $u = auth('admin')->user(); @endphp
  <div class="db-user">
    <span class="db-avatar">{{ $u?->initials() ?? 'UT' }}</span>
    <span><span class="db-name">{{ $u?->name ?? 'Universe Tech Admin' }}</span><br><span class="db-sub">{{ $u?->role?->name ?? 'Super Admin' }}</span></span>
  </div>

  <div class="nav-group">
    <div class="nav-group-title">Overview</div>
    <a class="nav-item {{ request()->is('admin/dashboard') ? 'active' : '' }}" href="{{ url('admin/dashboard') }}">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/></svg>
      <span>Dashboard</span>
    </a>
    <a class="nav-item {{ request()->is('admin/reports') ? 'active' : '' }}" href="{{ url('admin/reports') }}">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M4 20V10M10 20V4M16 20v-7M22 20H2"/></svg>
      <span>Reports</span>
    </a>
  </div>

  <div class="nav-group">
    <div class="nav-group-title">Catalog</div>
    <a class="nav-item {{ request()->is('admin/categories') ? 'active' : '' }}" href="{{ url('admin/categories') }}">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="18" height="6" rx="1.5"/><rect x="3" y="13" width="8" height="8" rx="1.5"/><rect x="15" y="13" width="6" height="8" rx="1.5"/></svg>
      <span>Categories</span>
    </a>
    <a class="nav-item {{ request()->is('admin/products') ? 'active' : '' }}" href="{{ url('admin/products') }}">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="12" rx="2"/><path d="M2 20h20"/></svg>
      <span>Products</span>
    </a>
    <a class="nav-item {{ request()->is('admin/product-form') ? 'active' : '' }}" href="{{ url('admin/product-form') }}">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 5v14M5 12h14"/></svg>
      <span>Add Product</span>
    </a>
  </div>

  <div class="nav-group">
    <div class="nav-group-title">Sales</div>
    <a class="nav-item {{ request()->is('admin/orders') ? 'active' : '' }}" href="{{ url('admin/orders') }}">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M21 8l-9-5-9 5v8l9 5 9-5V8z"/><path d="M3 8l9 5 9-5"/><path d="M12 13v8"/></svg>
      <span>Orders</span>
      <span class="badge-count">12</span>
    </a>
    <a class="nav-item {{ request()->is('admin/coupons') ? 'active' : '' }}" href="{{ url('admin/coupons') }}">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M20 12v3a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2v-3m16-3V7a2 2 0 0 0-2-2H6a2 2 0 0 0-2 2v2m0 4a2 2 0 1 0 0-4 2 2 0 0 0 0 4zm16 0a2 2 0 1 0 0-4 2 2 0 0 0 0 4z"/><path d="M8 10h8"/></svg>
      <span>Coupons</span>
    </a>
    <a class="nav-item {{ request()->is('admin/reviews') ? 'active' : '' }}" href="{{ url('admin/reviews') }}">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3l2.7 5.6 6.1.9-4.4 4.3 1 6.1-5.4-2.9-5.4 2.9 1-6.1L3.2 9.5l6.1-.9L12 3z"/></svg>
      <span>Reviews</span>
      <span class="badge-count">4</span>
    </a>
  </div>

  <div class="nav-group">
    <div class="nav-group-title">People</div>
    <a class="nav-item {{ request()->is('admin/customers') ? 'active' : '' }}" href="{{ url('admin/customers') }}">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="9" cy="8" r="3.5"/><path d="M2.5 20c1-3.5 3.5-5 6.5-5s5.5 1.5 6.5 5"/><circle cx="17.5" cy="9" r="2.5"/><path d="M15.5 14.6c.6-.2 1.3-.3 2-.3 2.4 0 4.4 1.2 5.2 4"/></svg>
      <span>Customers</span>
    </a>
    <a class="nav-item {{ request()->is('admin/merchants') ? 'active' : '' }}" href="{{ url('admin/merchants') }}">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M3 9l1.5-5h15L21 9"/><path d="M4 9v11h16V9"/><path d="M4 9h16"/><path d="M12 9v11"/><path d="M3 9c0 1.7 1.3 3 3 3s3-1.3 3-3M9 9c0 1.7 1.3 3 3 3s3-1.3 3-3M15 9c0 1.7 1.3 3 3 3s3-1.3 3-3"/></svg>
      <span>Merchants</span>
      <span class="badge-count">2</span>
    </a>
  </div>

  <div class="nav-group">
    <div class="nav-group-title">CMS & System</div>
    <a class="nav-item {{ request()->is('admin/banners') ? 'active' : '' }}" href="{{ url('admin/banners') }}">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="5" rx="1.5"/><path d="M3 9v11h18V9"/><path d="M7 14h6"/></svg>
      <span>Banners</span>
    </a>
    <a class="nav-item {{ request()->is('admin/settings') ? 'active' : '' }}" href="{{ url('admin/settings') }}">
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
