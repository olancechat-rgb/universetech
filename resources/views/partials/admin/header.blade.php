@php
    $adminUser = auth('admin')->user();
    $r = request();

    // Header dropdown menus — every entry points to a real admin screen
    $adMenus = [
        [
            'label' => 'Dashboard',
            'active' => $r->routeIs('admin.dashboard'),
            'drop' => [
                ['Dashboard Overview', route('admin.dashboard'), $r->routeIs('admin.dashboard')],
                ['Reports & Analytics', route('admin.reports'), $r->routeIs('admin.reports*')],
            ],
        ],
        [
            'label' => 'Orders',
            'active' => $r->routeIs('admin.orders*') || $r->routeIs('admin.rmas*') || $r->routeIs('admin.coupons*'),
            'drop' => [
                ['All Orders', route('admin.orders'), $r->routeIs('admin.orders*') && ! $r->filled('status')],
                ['Pending Orders', route('admin.orders', ['status' => 'pending']), $r->routeIs('admin.orders') && $r->query('status') === 'pending'],
                ['RMA / Returns', route('admin.rmas'), $r->routeIs('admin.rmas*')],
                ['Coupons', route('admin.coupons'), $r->routeIs('admin.coupons*')],
            ],
        ],
        [
            'label' => 'Products & Stock',
            'active' => $r->routeIs('admin.products*') || $r->routeIs('admin.categories*') || $r->routeIs('admin.attributes*'),
            'drop' => [
                ['All Products', route('admin.products'), $r->routeIs('admin.products') || $r->routeIs('admin.products.edit')],
                ['Add New Product', route('admin.products.create'), $r->routeIs('admin.products.create')],
                ['Categories', route('admin.categories'), $r->routeIs('admin.categories*')],
                ['Attributes', route('admin.attributes'), $r->routeIs('admin.attributes*')],
            ],
        ],
        [
            'label' => 'Reviews',
            'active' => $r->routeIs('admin.reviews*'),
            'drop' => [
                ['All Reviews', route('admin.reviews'), $r->routeIs('admin.reviews*') && ! $r->filled('status')],
                ['Pending Moderation', route('admin.reviews', ['status' => 'pending']), $r->routeIs('admin.reviews') && $r->query('status') === 'pending'],
            ],
        ],
        [
            'label' => 'Vendors',
            'active' => $r->routeIs('admin.merchants*') || $r->routeIs('admin.payouts*'),
            'drop' => [
                ['Merchants / Vendors', route('admin.merchants'), $r->routeIs('admin.merchants*')],
                ['Payout Requests', route('admin.payouts'), $r->routeIs('admin.payouts*')],
            ],
        ],
        [
            'label' => 'Customers',
            'active' => $r->routeIs('admin.customers*'),
            'url' => route('admin.customers'),
        ],
        [
            'label' => 'Content',
            'active' => $r->routeIs('admin.pages*') || $r->routeIs('admin.posts*') || $r->routeIs('admin.banners*'),
            'drop' => [
                ['Pages', route('admin.pages'), $r->routeIs('admin.pages*')],
                ['Blog Posts', route('admin.posts'), $r->routeIs('admin.posts*')],
                ['Banners', route('admin.banners'), $r->routeIs('admin.banners*')],
            ],
        ],
        [
            'label' => 'Support',
            'active' => $r->routeIs('admin.inbox*') || $r->routeIs('admin.tickets*'),
            'drop' => [
                ['Contact Messages', route('admin.inbox'), $r->routeIs('admin.inbox*')],
                ['Service Tickets', route('admin.tickets'), $r->routeIs('admin.tickets*')],
            ],
        ],
        [
            'label' => 'Settings',
            'active' => $r->routeIs('admin.settings*'),
            'url' => route('admin.settings'),
        ],
    ];

    // Phase 17 — Live Chat menu (staff with livechat.view or livechat.manage)
    if ($adminUser?->role?->hasPermission('livechat.view') || $adminUser?->role?->hasPermission('livechat.manage')) {
        $lcDrop = [
            ['Live Chat Dashboard', route('admin.livechat.index'), $r->routeIs('admin.livechat.index')],
        ];
        if ($adminUser?->role?->hasPermission('livechat.manage')) {
            $lcDrop[] = ['Live Chat Settings', route('admin.livechat.settings'), $r->routeIs('admin.livechat.settings') || $r->routeIs('admin.livechat.departments*')];
            $lcDrop[] = ['Live Chat University', route('admin.livechat.university.index'), $r->routeIs('admin.livechat.university*')];
            $lcDrop[] = ['AI Providers', route('admin.livechat.providers'), $r->routeIs('admin.livechat.providers*')];
        }
        array_splice($adMenus, max(0, count($adMenus) - 1), 0, [[
            'label' => 'Live Chat',
            'active' => $r->routeIs('admin.livechat*'),
            'drop' => $lcDrop,
        ]]);
    }
    // Phase 18 — Supply Chain menu (supplier 360: directory, bills, payments, ledger & ageing, purchase orders)
    if ($adminUser?->role?->hasPermission('supplychain.view') || $adminUser?->role?->hasPermission('supplychain.manage')) {
        $scDrop = [
            ['Supplier Directory', route('admin.supplychain.suppliers'), $r->routeIs('admin.supplychain.suppliers*')],
            ['Supplier Bills', route('admin.supplychain.bills'), $r->routeIs('admin.supplychain.bills*')],
            ['Supplier Payments', route('admin.supplychain.payments'), $r->routeIs('admin.supplychain.payments*')],
            ['Supplier Ledger & Ageing', route('admin.supplychain.reports.ledger'), $r->routeIs('admin.supplychain.reports*')],
            ['Purchase Orders', route('admin.inventory.purchase-orders'), $r->routeIs('admin.inventory.purchase-orders*')],
        ];
        array_splice($adMenus, max(0, count($adMenus) - 1), 0, [[
            'label' => 'Supply Chain',
            'active' => $r->routeIs('admin.supplychain*') || $r->routeIs('admin.inventory.purchase-orders*'),
            'drop' => $scDrop,
        ]]);
    }
    // Phase 19 — Branch & Hub Network menu (directory, dashboard, stock matrix, expenses, sales, P&L) + Phase 20 stock requests
    $canBranchView = $adminUser?->role?->hasPermission('branch.view') || $adminUser?->role?->hasPermission('branch.manage');
    $canBranchRequest = $adminUser?->role?->hasPermission('branch.request');
    if ($canBranchView || $canBranchRequest) {
        $brDrop = $canBranchView ? [
            ['Branch Dashboard', route('admin.branches.dashboard'), $r->routeIs('admin.branches.dashboard')],
            ['Branches & Hubs', route('admin.branches.index'), $r->routeIs('admin.branches.index') || $r->routeIs('admin.branches.create') || $r->routeIs('admin.branches.edit')],
            ['Branch Stock Matrix', route('admin.branches.stock'), $r->routeIs('admin.branches.stock')],
            ['Stock Requests', route('admin.branches.requests.index'), $r->routeIs('admin.branches.requests*')],
            ['Branch Expenses', route('admin.branches.expenses'), $r->routeIs('admin.branches.expenses*')],
            ['Branch Sales', route('admin.branches.reports.sales'), $r->routeIs('admin.branches.reports.sales')],
            ['Branch Profit & Loss', route('admin.branches.reports.pl'), $r->routeIs('admin.branches.reports.pl')],
        ] : [
            ['Stock Requests', route('admin.branches.requests.index'), $r->routeIs('admin.branches.requests*')],
        ];
        array_splice($adMenus, max(0, count($adMenus) - 1), 0, [[
            'label' => 'Branches',
            'active' => $r->routeIs('admin.branches*'),
            'drop' => $brDrop,
        ]]);
    }
    $storeHost = parse_url(url('/'), PHP_URL_HOST) ?: 'universetech.com.bd';
    // Phase 20 — unread notifications badge (header bell)
    $adUnread = $adminUser ? $adminUser->unreadNotifications()->count() : 0;
@endphp
<header class="ad-topbar">
  <button class="db-menu" type="button" aria-label="Toggle menu">
    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><path d="M3 5h18M3 12h18M3 19h18"/></svg>
  </button>

  <a class="ad-brand" href="{{ route('admin.dashboard') }}">
    <img src="{{ asset('assets/logo.svg') }}" alt="Universe Tech logo">
    <span class="ad-brand-text">Universe<b>Tech</b></span>
    <span class="ad-brand-tag">Admin</span>
  </a>

  <nav class="ad-menu" aria-label="Admin main menu">
    @foreach ($adMenus as $menu)
      @if (isset($menu['drop']))
        <div class="ad-menu-item {{ $menu['active'] ? 'active' : '' }}">
          <button class="ad-menu-link" type="button" aria-haspopup="true">
            {{ $menu['label'] }}
            <svg class="ad-caret" viewBox="0 0 12 12" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M2.5 4.5 6 8l3.5-3.5"/></svg>
          </button>
          <div class="ad-drop">
            <div class="ad-drop-head">{{ $menu['label'] }}</div>
            @foreach ($menu['drop'] as [$label, $href, $isActive])
              <a href="{{ $href }}" class="{{ $isActive ? 'is-active' : '' }}" @if ($isActive) style="background:#eef4fb;color:#1d4ed8;" @endif>{{ $label }}</a>
            @endforeach
            <hr>
            <a href="{{ route('admin.dashboard') }}">Super Admin Dashboard</a>
          </div>
        </div>
      @else
        <div class="ad-menu-item {{ $menu['active'] ? 'active' : '' }}">
          <a class="ad-menu-link" href="{{ $menu['url'] }}">{{ $menu['label'] }}</a>
        </div>
      @endif
    @endforeach
  </nav>

  <div class="ad-top-right">
    <a class="ad-site-badge" href="{{ url('/') }}" target="_blank" rel="noopener" title="Open storefront in a new tab">
      <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3a14 14 0 0 1 0 18M12 3a14 14 0 0 0 0 18"/></svg>
      {{ $storeHost }}
    </a>

    <a class="ad-bell" href="{{ route('admin.notifications.index') }}" title="Notifications" aria-label="Notifications{{ $adUnread > 0 ? ' — '.$adUnread.' unread' : '' }}">
      <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M18 8a6 6 0 0 0-12 0c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/></svg>
      @if ($adUnread > 0)<span class="ad-bell-badge">{{ $adUnread > 99 ? '99+' : $adUnread }}</span>@endif
    </a>

    <div class="db-profile ad-profile">
      <button class="db-profile-btn" type="button" aria-haspopup="true">
        <span class="ad-avatar">{{ $adminUser?->initials() ?? 'SA' }}</span>
        <b>{{ $adminUser?->role?->name ?? 'Admin' }}</b>
        <span class="caret">▾</span>
      </button>
      <div class="db-menu-drop">
        <a href="{{ route('admin.dashboard') }}">Dashboard</a>
        <a href="{{ route('admin.settings') }}">Settings</a>
        <a href="{{ url('/') }}" target="_blank" rel="noopener">Visit Storefront ↗</a>
        <hr>
        <form method="POST" action="{{ route('admin.logout') }}">
          @csrf
          <button type="submit" style="all:unset;cursor:pointer;width:100%;display:block;font-size:inherit;">Sign Out</button>
        </form>
      </div>
    </div>
  </div>
</header>
