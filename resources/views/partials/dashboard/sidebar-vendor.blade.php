<aside class="db-sidebar">
  <a class="db-brand" href="{{ url('vendor/dashboard') }}">
    <img src="{{ asset('assets/logo.svg') }}" alt="Universe Tech logo">
    Universe<b>Tech</b><span class="db-role">Vendor</span>
  </a>
  @php $u = auth('vendor')->user(); @endphp
  <div class="db-user">
    <span class="db-avatar">{{ $u?->initials() ?? 'MH' }}</span>
    <span><span class="db-name">{{ $u?->name ?? 'Vendor' }}</span><br><span class="db-sub">{{ $u?->vendor?->shop_name ?? 'Vendor console' }}</span></span>
  </div>

  <div class="nav-group">
    <div class="nav-group-title">Overview</div>
    <a class="nav-item {{ request()->is('vendor/dashboard') ? 'active' : '' }}" href="{{ url('vendor/dashboard') }}">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/></svg>
      <span>Dashboard</span>
    </a>
    <a class="nav-item {{ request()->is('vendor/orders') ? 'active' : '' }}" href="{{ url('vendor/orders') }}">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M21 8l-9-5-9 5v8l9 5 9-5V8z"/><path d="M3 8l9 5 9-5"/><path d="M12 13v8"/></svg>
      <span>Orders</span>
      <span class="badge-count">5</span>
    </a>
  </div>

  <div class="nav-group">
    <div class="nav-group-title">Catalog</div>
    <a class="nav-item {{ request()->is('vendor/products') ? 'active' : '' }}" href="{{ url('vendor/products') }}">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="12" rx="2"/><path d="M2 20h20"/></svg>
      <span>Products</span>
    </a>
    <a class="nav-item {{ request()->is('vendor/product-form') ? 'active' : '' }}" href="{{ url('vendor/product-form') }}">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 5v14M5 12h14"/></svg>
      <span>Add Product</span>
    </a>
    <a class="nav-item {{ request()->is('vendor/inventory') ? 'active' : '' }}" href="{{ url('vendor/inventory') }}">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="8" width="18" height="4" rx="1"/><path d="M12 8v13M5 12v8a1 1 0 0 0 1 1h12a1 1 0 0 0 1-1v-8M14.5 8a2.5 2.5 0 1 0-5 0"/></svg>
      <span>Inventory</span>
    </a>
  </div>

  <div class="nav-group">
    <div class="nav-group-title">Finance</div>
    <a class="nav-item {{ request()->is('vendor/payouts') ? 'active' : '' }}" href="{{ url('vendor/payouts') }}">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="6" width="20" height="14" rx="2"/><path d="M2 10h20"/><path d="M16 15h2"/></svg>
      <span>Payouts</span>
    </a>
    <a class="nav-item {{ request()->is('vendor/reports') ? 'active' : '' }}" href="{{ url('vendor/reports') }}">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M4 20V10M10 20V4M16 20v-7M22 20H2"/></svg>
      <span>Reports</span>
    </a>
  </div>

  <div class="nav-group">
    <div class="nav-group-title">Settings</div>
    <a class="nav-item {{ request()->is('vendor/settings') ? 'active' : '' }}" href="{{ url('vendor/settings') }}">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.7 1.7 0 0 0 .3 1.9l.1.1a2 2 0 1 1-2.8 2.8l-.1-.1a1.7 1.7 0 0 0-1.9-.3 1.7 1.7 0 0 0-1 1.5V21a2 2 0 1 1-4 0v-.1a1.7 1.7 0 0 0-1-1.6 1.7 1.7 0 0 0-1.9.3l-.1.1a2 2 0 1 1-2.8-2.8l.1-.1a1.7 1.7 0 0 0 .3-1.9 1.7 1.7 0 0 0-1.5-1H3a2 2 0 1 1 0-4h.1a1.7 1.7 0 0 0 1.6-1 1.7 1.7 0 0 0-.3-1.9l-.1-.1a2 2 0 1 1 2.8-2.8l.1.1a1.7 1.7 0 0 0 1.9.3h0a1.7 1.7 0 0 0 1-1.5V3a2 2 0 1 1 4 0v.1a1.7 1.7 0 0 0 1 1.5h0a1.7 1.7 0 0 0 1.9-.3l.1-.1a2 2 0 1 1 2.8 2.8l-.1.1a1.7 1.7 0 0 0-.3 1.9v0a1.7 1.7 0 0 0 1.5 1H21a2 2 0 1 1 0 4h-.1a1.7 1.7 0 0 0-1.5 1z"/></svg>
      <span>Store Settings</span>
    </a>
    <form method="POST" action="{{ route('vendor.logout') }}">
      @csrf
      <button type="submit" class="nav-item" style="all:unset;cursor:pointer;width:100%;display:flex;align-items:center;gap:10px;">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><path d="M16 17l5-5-5-5"/><path d="M21 12H9"/></svg>
        <span>Sign Out</span>
      </button>
    </form>
  </div>
</aside>
