@php
    $u = auth('vendor')->user();
    $v = $u?->vendor;
    $r = request();
    $pendingOrders = $v && $v->status === 'approved' ? $v->orders()->where('status', 'pending')->count() : 0;
    $stockCount = $v ? $v->stocks()->where('is_active', true)->count() : 0;
    $isApproved = $v?->status === 'approved';

    $ic = [
        'grid' => '<svg class="ad-ico ic-navy" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/></svg>',
        'orders' => '<svg class="ad-ico ic-teal" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M21 8l-9-5-9 5v8l9 5 9-5V8z"/><path d="M3 8l9 5 9-5"/><path d="M12 13v8"/></svg>',
        'products' => '<svg class="ad-ico ic-blue" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="12" rx="2"/><path d="M2 20h20"/></svg>',
        'inventory' => '<svg class="ad-ico ic-orange" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="8" width="18" height="4" rx="1"/><path d="M12 8v13M5 12v8a1 1 0 0 0 1 1h12a1 1 0 0 0 1-1v-8M14.5 8a2.5 2.5 0 1 0-5 0"/></svg>',
        'payouts' => '<svg class="ad-ico ic-green" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="6" width="20" height="14" rx="2"/><path d="M2 10h20"/><path d="M16 15h2"/></svg>',
        'reports' => '<svg class="ad-ico ic-purple" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M4 20V10M10 20V4M16 20v-7M22 20H2"/></svg>',
        'settings' => '<svg class="ad-ico ic-grey" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.7 1.7 0 0 0 .3 1.9l.1.1a2 2 0 1 1-2.8 2.8l-.1-.1a1.7 1.7 0 0 0-1.9-.3 1.7 1.7 0 0 0-1 1.5V21a2 2 0 1 1-4 0v-.1a1.7 1.7 0 0 0-1-1.6 1.7 1.7 0 0 0-1.9.3l-.1.1a2 2 0 1 1-2.8-2.8l.1-.1a1.7 1.7 0 0 0 .3-1.9 1.7 1.7 0 0 0-1.5-1H3a2 2 0 1 1 0-4h.1a1.7 1.7 0 0 0 1.6-1 1.7 1.7 0 0 0-.3-1.9l-.1-.1a2 2 0 1 1 2.8-2.8l.1.1a1.7 1.7 0 0 0 1.9.3h0a1.7 1.7 0 0 0 1-1.5V3a2 2 0 1 1 4 0v.1a1.7 1.7 0 0 0 1 1.5h0a1.7 1.7 0 0 0 1.9-.3l.1-.1a2 2 0 1 1 2.8 2.8l-.1.1a1.7 1.7 0 0 0-.3 1.9v0a1.7 1.7 0 0 0 1.5 1H21a2 2 0 1 1 0 4h-.1a1.7 1.7 0 0 0-1.5 1z"/></svg>',
        'shield' => '<svg class="ad-ico ic-cyan" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-3.5 8-10V5l-8-3-8 3v7c0 6.5 8 10 8 10z"/><path d="M9 12l2 2 4-4"/></svg>',
        'out' => '<svg class="ad-ico ic-grey" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><path d="M16 17l5-5-5-5"/><path d="M21 12H9"/></svg>',
    ];
@endphp
<aside class="ad-sidebar">
  <div class="ad-side-title">Main Navigation Menu</div>

  @if ($isApproved)
    <a class="ad-direct {{ $r->routeIs('vendor.dashboard') ? 'active' : '' }}" href="{{ route('vendor.dashboard') }}">
      {!! $ic['grid'] !!}<span>Dashboard Overview</span>
    </a>

    <a class="ad-direct {{ $r->routeIs('vendor.orders*') ? 'active' : '' }}" href="{{ route('vendor.orders') }}">
      {!! $ic['orders'] !!}<span>Hub Orders</span>
      @if ($pendingOrders > 0)<span class="ad-badge">{{ $pendingOrders }}</span>@endif
    </a>

    <a class="ad-direct {{ $r->routeIs('vendor.products') ? 'active' : '' }}" href="{{ route('vendor.products') }}">
      {!! $ic['products'] !!}<span>Catalog Products</span>
    </a>

    <a class="ad-direct {{ $r->routeIs('vendor.inventory*') ? 'active' : '' }}" href="{{ route('vendor.inventory') }}">
      {!! $ic['inventory'] !!}<span>Stock &amp; Inventory</span>
      @if ($stockCount > 0)<span class="ad-badge" style="background:#6b7280;">{{ $stockCount }}</span>@endif
    </a>

    <a class="ad-direct {{ $r->routeIs('vendor.payouts*') ? 'active' : '' }}" href="{{ route('vendor.payouts') }}">
      {!! $ic['payouts'] !!}<span>Payouts &amp; Earnings</span>
    </a>

    <a class="ad-direct {{ $r->routeIs('vendor.reports') ? 'active' : '' }}" href="{{ route('vendor.reports') }}">
      {!! $ic['reports'] !!}<span>Sales Reports</span>
    </a>

    <a class="ad-direct {{ $r->routeIs('vendor.settings*') ? 'active' : '' }}" href="{{ route('vendor.settings') }}">
      {!! $ic['settings'] !!}<span>Store Settings</span>
    </a>
  @else
    <a class="ad-direct {{ $r->routeIs('vendor.verification*') ? 'active' : '' }}" href="{{ route('vendor.verification') }}">
      {!! $ic['shield'] !!}<span>Verification</span>
    </a>
  @endif

  <form method="POST" action="{{ route('vendor.logout') }}">
    @csrf
    <button type="submit" class="ad-direct">
      {!! $ic['out'] !!}<span>Sign Out</span>
    </button>
  </form>

  <div class="ad-side-card">
    <b class="ad-card-title">Hub Information</b>
    <p>{{ $v?->shop_name ?? 'Vendor Hub' }}</p>
    <p>{{ trim(($v?->area ? $v->area.', ' : '').($v?->city ?? '')) ?: 'Location not set' }}</p>
    <p>Status:
      @if ($isApproved)<span class="ad-online">Approved &amp; Live</span>
      @else<span style="color:#b45309;font-weight:700;">{{ ucfirst(str_replace('_', ' ', $v?->status ?? 'pending')) }}</span>
      @endif
    </p>
  </div>

  <div class="ad-side-card">
    <b class="ad-card-title">Support Desk</b>
    <p>Hotline: <b>16793</b> (9 AM – 10 PM)</p>
    <p>support@universetech.com.bd</p>
  </div>

  <div class="ad-side-card ad-side-search">
    <form method="get" action="{{ route('public.search') }}">
      <input type="text" name="q" placeholder="Search products…" aria-label="Search products">
      <button type="submit">Search Store</button>
    </form>
  </div>
</aside>
