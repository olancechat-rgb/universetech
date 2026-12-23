@php
    $u = auth('admin')->user();
    $r = request();

    $pendingReviews = \App\Models\Review::where('status', 'pending')->count();
    $pendingVendors = \App\Models\Vendor::whereIn('status', ['pending', 'under_review'])->count();
    $openRmas = \App\Models\RmaRequest::whereIn('status', ['requested', 'approved'])->count();
    $pendingPayouts = \App\Models\VendorPayout::where('status', 'requested')->count();
    $pendingLeaves = \Illuminate\Support\Facades\Schema::hasTable('leave_requests') ? \App\Models\LeaveRequest::where('status', 'pending')->count() : 0;
    $unreadMessages = \App\Models\ContactMessage::where('is_read', false)->count();
    $openTickets = \App\Models\ServiceRequest::whereIn('status', ['new', 'in_progress'])->count();
    $awaitingPayments = \App\Models\Payment::where('status', 'awaiting_verification')->count();

    $ic = [
        'grid' => '<svg class="ad-ico ic-navy" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/></svg>',
        'orders' => '<svg class="ad-ico ic-teal" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M21 8l-9-5-9 5v8l9 5 9-5V8z"/><path d="M3 8l9 5 9-5"/><path d="M12 13v8"/></svg>',
        'inventory' => '<svg class="ad-ico ic-cyan" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M3 21V8l9-5 9 5v13"/><path d="M3 21h18"/><path d="M9 21v-7h6v7"/><path d="M9 10h.01M15 10h.01"/></svg>',
        'supplychain' => '<svg class="ad-ico ic-cyan" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M3 6h11v10H3z"/><path d="M14 9h4l3 3v4h-7z"/><circle cx="7" cy="18" r="2"/><circle cx="17.5" cy="18" r="2"/></svg>',
        'branch' => '<svg class="ad-ico ic-cyan" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="5" r="2"/><circle cx="5" cy="19" r="2"/><circle cx="19" cy="19" r="2"/><path d="M12 7v5M12 12l-5.5 5.2M12 12l5.5 5.2"/></svg>',
        'pos' => '<svg class="ad-ico ic-teal" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="12" rx="2"/><path d="M7 20h10M12 16v4"/><path d="M7 9h4M7 12h7"/></svg>',
        'accounts' => '<svg class="ad-ico ic-indigo" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M4 4h13a2 2 0 0 1 2 2v14H6a2 2 0 0 1-2-2V4z"/><path d="M4 4v14a2 2 0 0 1 2-2h13"/><path d="M9 8h6M9 12h4"/></svg>',
        'hr' => '<svg class="ad-ico ic-teal" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M17 21v-2a4 4 0 0 0-4-4H7a4 4 0 0 0-4 4v2"/><circle cx="10" cy="7" r="4"/><path d="M21 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.5a4 4 0 0 1 0 7"/></svg>',
        'staff' => '<svg class="ad-ico ic-indigo" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-3.5 8-10V5l-8-3-8 3v7c0 6.5 8 10 8 10z"/><circle cx="12" cy="10" r="3"/><path d="M7.5 17.5a5.5 5.5 0 0 1 9 0"/></svg>',
        'livechat' => '<svg class="ad-ico ic-teal" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M21 11.5a8.4 8.4 0 0 1-9 8.4 9 9 0 0 1-3.8-.8L3 21l1.9-4.6A8.2 8.2 0 0 1 3.6 11.5 8.4 8.4 0 0 1 12 3a8.4 8.4 0 0 1 9 8.5z"/><path d="M8.5 10.5h7M8.5 13.5h4.5"/></svg>',
        'payment' => '<svg class="ad-ico ic-green" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><rect x="2.5" y="5" width="19" height="14" rx="2.5"/><path d="M2.5 9.5h19"/><path d="M6.5 15h4"/><path d="M16.5 15h1.5"/></svg>',
        'courier' => '<svg class="ad-ico ic-orange" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M3 6h11v10H3z"/><path d="M14 9h4l3 3v4h-7z"/><circle cx="7" cy="18" r="2"/><circle cx="17.5" cy="18" r="2"/></svg>',
        'messaging' => '<svg class="ad-ico ic-purple" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="5" width="18" height="14" rx="2.2"/><path d="M3.8 6.5 12 13l8.2-6.5"/></svg>',
        'appearance' => '<svg class="ad-ico ic-purple" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="16" rx="2"/><path d="M3 9h18"/><path d="M6 6.5h2M10 6.5h2"/><path d="M3 17h18"/><path d="M6 19.5h3M11 19.5h3"/></svg>',
        'products' => '<svg class="ad-ico ic-blue" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"/><path d="m3.3 7 8.7 5 8.7-5M12 22V12"/></svg>',
        'reviews' => '<svg class="ad-ico ic-orange" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3l2.7 5.6 6.1.9-4.4 4.3 1 6.1-5.4-2.9-5.4 2.9 1-6.1L3.2 9.5l6.1-.9L12 3z"/></svg>',
        'vendors' => '<svg class="ad-ico ic-red" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M3 9l1.5-5h15L21 9M3 9v11h18V9M3 9h18M9 20v-6h6v6"/></svg>',
        'customers' => '<svg class="ad-ico ic-indigo" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"/></svg>',
        'content' => '<svg class="ad-ico ic-purple" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6M16 13H8M16 17H8M10 9H8"/></svg>',
        'support' => '<svg class="ad-ico ic-cyan" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/><path d="M8 9h8M8 13h5"/></svg>',
        'reports' => '<svg class="ad-ico ic-green" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M4 20V10M10 20V4M16 20v-7M22 20H2"/></svg>',
        'settings' => '<svg class="ad-ico ic-grey" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.7 1.7 0 0 0 .3 1.9l.1.1a2 2 0 1 1-2.8 2.8l-.1-.1a1.7 1.7 0 0 0-1.9-.3 1.7 1.7 0 0 0-1 1.5V21a2 2 0 1 1-4 0v-.1a1.7 1.7 0 0 0-1-1.6 1.7 1.7 0 0 0-1.9.3l-.1.1a2 2 0 1 1-2.8-2.8l.1-.1a1.7 1.7 0 0 0 .3-1.9 1.7 1.7 0 0 0-1.5-1H3a2 2 0 1 1 0-4h.1a1.7 1.7 0 0 0 1.6-1 1.7 1.7 0 0 0-.3-1.9l-.1-.1a2 2 0 1 1 2.8-2.8l.1.1a1.7 1.7 0 0 0 1.9.3h0a1.7 1.7 0 0 0 1-1.5V3a2 2 0 1 1 4 0v.1a1.7 1.7 0 0 0 1 1.5h0a1.7 1.7 0 0 0 1.9-.3l.1-.1a2 2 0 1 1 2.8 2.8l-.1.1a1.7 1.7 0 0 0-.3 1.9v0a1.7 1.7 0 0 0 1.5 1H21a2 2 0 1 1 0 4h-.1a1.7 1.7 0 0 0-1.5 1z"/></svg>',
    ];

    $onDashboard = $r->routeIs('admin.dashboard');
    $ordersActive = $r->routeIs('admin.orders*') || $r->routeIs('admin.transactions*') || $r->routeIs('admin.rmas*') || $r->routeIs('admin.coupons*') || $r->routeIs('admin.order-statuses*');
    $inventoryActive = $r->routeIs('admin.inventory*') && ! $r->routeIs('admin.inventory.purchase-orders*');
    $supplyActive = $r->routeIs('admin.supplychain*') || $r->routeIs('admin.inventory.purchase-orders*');
    $canSupplyChain = $u?->role?->hasPermission('supplychain.view') || $u?->role?->hasPermission('supplychain.manage');
    $branchActive = $r->routeIs('admin.branches*');
    $canBranch = $u?->role?->hasPermission('branch.view') || $u?->role?->hasPermission('branch.manage');
    $canCommission = $u?->role?->hasPermission('commission.view') || $u?->role?->hasPermission('commission.manage');
    $canBranchRequests = $canBranch || $u?->role?->hasPermission('branch.request');
    $pendingStockRequests = $canBranchRequests ? \App\Models\StockRequest::query()->where('status', 'pending')->count() : 0;
    $posActive = $r->routeIs('admin.pos*');
    $accountsActive = $r->routeIs('admin.accounts*');
    $hrActive = $r->routeIs('admin.hr*');
    $productsActive = $r->routeIs('admin.products*') || $r->routeIs('admin.categories*') || $r->routeIs('admin.attributes*');
    $reviewsActive = $r->routeIs('admin.reviews*');
    $vendorsActive = $r->routeIs('admin.merchants*') || $r->routeIs('admin.payouts*');
    $contentActive = $r->routeIs('admin.pages*') || $r->routeIs('admin.posts*') || $r->routeIs('admin.banners*') || $r->routeIs('admin.popups*');
    $canAppearance = $u?->role?->hasPermission('appearance.view') || $u?->role?->hasPermission('appearance.manage');
    $appearanceActive = $r->routeIs('admin.appearance*');
    $supportActive = $r->routeIs('admin.inbox*') || $r->routeIs('admin.tickets*');
    $staffActive = $r->routeIs('admin.staff*') || $r->routeIs('admin.roles*');
    $canLiveChat = $u?->role?->hasPermission('livechat.view') || $u?->role?->hasPermission('livechat.manage');
    $liveChatActive = $r->routeIs('admin.livechat*');
    $liveChatAwaiting = $canLiveChat ? \App\Models\ChatConversation::where('status', 'open')->where('ai_active', false)->count() : 0;

    // Phase 22 â€” Payment Gateway Management, Courier Management, SMS & Mail Centre
    $canPayments = $u?->role?->hasPermission('payments.manage') || $u?->role?->hasPermission('settings.manage');
    $paymentGwActive = $r->routeIs('admin.payment-gateway*') || $r->routeIs('admin.settings.payments*');
    $canCourier = $u?->role?->hasPermission('courier.view') || $u?->role?->hasPermission('courier.manage');
    $courierActive = $r->routeIs('admin.couriers*') && ! $r->routeIs('admin.couriers.logs');
    $courierLogsActive = $r->routeIs('admin.couriers.logs');
    $courierOpen = $canCourier ? \App\Models\CourierConsignment::query()->open()->count() : 0;
    $canMessaging = $u?->role?->hasPermission('messaging.view') || $u?->role?->hasPermission('messaging.manage');
    $messagingActive = $r->routeIs('admin.messaging*');
@endphp
<aside class="ad-sidebar">
  <div class="ad-side-title">Main Navigation Menu</div>

  {{-- Dashboard Overview --}}
  <div class="ad-group {{ $onDashboard ? 'open active' : '' }}">
    <button class="ad-group-btn {{ $onDashboard ? 'active' : '' }}" type="button">
      {!! $ic['grid'] !!}
      <span>Dashboard Overview</span>
      <svg class="ad-chev" viewBox="0 0 12 12" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 2l4 4-4 4"/></svg>
    </button>
    <div class="ad-sub">
      <a href="{{ route('admin.dashboard') }}#ad-overview" class="{{ $onDashboard ? 'active' : '' }}">Overview Summary</a>
      <a href="{{ route('admin.dashboard') }}#ad-sales">Today's Sales &amp; Collection</a>
      <a href="{{ route('admin.dashboard') }}#ad-recent-orders">Recent Orders &amp; Alerts</a>
    </div>
  </div>

  {{-- Order Management --}}
  <div class="ad-group {{ $ordersActive ? 'open active' : '' }}">
    <button class="ad-group-btn {{ $ordersActive ? 'active' : '' }}" type="button">
      {!! $ic['orders'] !!}
      <span>Order Management</span>
      <svg class="ad-chev" viewBox="0 0 12 12" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 2l4 4-4 4"/></svg>
    </button>
    <div class="ad-sub">
      <a href="{{ route('admin.orders') }}" class="{{ $r->routeIs('admin.orders*') && ! $r->filled('status') && $r->query('status') !== 'pending' ? 'active' : '' }}">All Orders</a>
      <a href="{{ route('admin.orders', ['status' => 'pending']) }}" class="{{ $r->routeIs('admin.orders') && $r->query('status') === 'pending' ? 'active' : '' }}">Pending Orders</a>
      <a href="{{ route('admin.transactions') }}" class="{{ $r->routeIs('admin.transactions*') ? 'active' : '' }}">Transactions @if ($awaitingPayments > 0)<span class="ad-badge">{{ $awaitingPayments }}</span>@endif</a>
      <a href="{{ route('admin.rmas') }}" class="{{ $r->routeIs('admin.rmas*') ? 'active' : '' }}">RMA / Returns @if ($openRmas > 0)<span class="ad-badge">{{ $openRmas }}</span>@endif</a>
      <a href="{{ route('admin.coupons') }}" class="{{ $r->routeIs('admin.coupons*') ? 'active' : '' }}">Coupons</a>
      <a href="{{ route('admin.order-statuses') }}" class="{{ $r->routeIs('admin.order-statuses*') ? 'active' : '' }}">Order Statuses</a>
    </div>
  </div>

  {{-- Inventory (Phase 12) --}}
  <div class="ad-group {{ $inventoryActive ? 'open active' : '' }}">
    <button class="ad-group-btn {{ $inventoryActive ? 'active' : '' }}" type="button">
      {!! $ic['inventory'] !!}
      <span>Inventory</span>
      <svg class="ad-chev" viewBox="0 0 12 12" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 2l4 4-4 4"/></svg>
    </button>
    <div class="ad-sub">
      <a href="{{ route('admin.inventory.stock') }}" class="{{ $r->routeIs('admin.inventory.stock') ? 'active' : '' }}">Stock Overview</a>
      <a href="{{ route('admin.inventory.warehouses') }}" class="{{ $r->routeIs('admin.inventory.warehouses*') ? 'active' : '' }}">Warehouses</a>
      <a href="{{ route('admin.inventory.transfers') }}" class="{{ $r->routeIs('admin.inventory.transfers*') ? 'active' : '' }}">Stock Transfers</a>
      <a href="{{ route('admin.inventory.adjustments') }}" class="{{ $r->routeIs('admin.inventory.adjustments*') ? 'active' : '' }}">Stock Adjustments</a>
      <a href="{{ route('admin.inventory.movements') }}" class="{{ $r->routeIs('admin.inventory.movements*') ? 'active' : '' }}">Movements</a>
    </div>
  </div>

  {{-- Supply Chain (Phase 18) — suppliers, bills, payments, ledger & ageing, purchase orders --}}
  @if ($canSupplyChain)
  <div class="ad-group {{ $supplyActive ? 'open active' : '' }}">
    <button class="ad-group-btn {{ $supplyActive ? 'active' : '' }}" type="button">
      {!! $ic['supplychain'] !!}
      <span>Supply Chain</span>
      <svg class="ad-chev" viewBox="0 0 12 12" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 2l4 4-4 4"/></svg>
    </button>
    <div class="ad-sub">
      <a href="{{ route('admin.supplychain.suppliers') }}" class="{{ $r->routeIs('admin.supplychain.suppliers*') ? 'active' : '' }}">Supplier Directory</a>
      <a href="{{ route('admin.supplychain.bills') }}" class="{{ $r->routeIs('admin.supplychain.bills*') ? 'active' : '' }}">Supplier Bills</a>
      <a href="{{ route('admin.supplychain.payments') }}" class="{{ $r->routeIs('admin.supplychain.payments*') ? 'active' : '' }}">Supplier Payments</a>
      <a href="{{ route('admin.supplychain.reports.ledger') }}" class="{{ $r->routeIs('admin.supplychain.reports*') ? 'active' : '' }}">Supplier Ledger &amp; Ageing</a>
      <a href="{{ route('admin.inventory.purchase-orders') }}" class="{{ $r->routeIs('admin.inventory.purchase-orders*') ? 'active' : '' }}">Purchase Orders</a>
    </div>
  </div>
  @endif

  {{-- Branch & Hub Network (Phase 19) — directory, dashboard, stock matrix, expenses, sales, P&L — + Stock Requests (Phase 20) --}}
  @if ($canBranchRequests)
  <div class="ad-group {{ $branchActive ? 'open active' : '' }}">
    <button class="ad-group-btn {{ $branchActive ? 'active' : '' }}" type="button">
      {!! $ic['branch'] !!}
      <span>Branch &amp; Hub Network</span>
      <svg class="ad-chev" viewBox="0 0 12 12" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 2l4 4-4 4"/></svg>
    </button>
    <div class="ad-sub">
      @if ($canBranch)
        <a href="{{ route('admin.branches.dashboard') }}" class="{{ $r->routeIs('admin.branches.dashboard') ? 'active' : '' }}">Branch Dashboard</a>
        <a href="{{ route('admin.branches.index') }}" class="{{ $r->routeIs('admin.branches.index') || $r->routeIs('admin.branches.create') || $r->routeIs('admin.branches.edit') ? 'active' : '' }}">Branches &amp; Hubs</a>
        <a href="{{ route('admin.branches.stock') }}" class="{{ $r->routeIs('admin.branches.stock') ? 'active' : '' }}">Branch Stock Matrix</a>
      @endif
      <a href="{{ route('admin.branches.requests.index') }}" class="{{ $r->routeIs('admin.branches.requests*') ? 'active' : '' }}">Stock Requests @if ($pendingStockRequests > 0)<span class="ad-badge">{{ $pendingStockRequests }}</span>@endif</a>
      @if ($canBranch)
        <a href="{{ route('admin.branches.expenses') }}" class="{{ $r->routeIs('admin.branches.expenses*') ? 'active' : '' }}">Branch Expenses</a>
        <a href="{{ route('admin.branches.reports.sales') }}" class="{{ $r->routeIs('admin.branches.reports.sales') ? 'active' : '' }}">Branch Sales</a>
        <a href="{{ route('admin.branches.reports.pl') }}" class="{{ $r->routeIs('admin.branches.reports.pl') ? 'active' : '' }}">Branch Profit &amp; Loss</a>
      @endif
    </div>
  </div>
  @endif

  {{-- POS (Phase 13) --}}
  <div class="ad-group {{ $posActive ? 'open active' : '' }}">
    <button class="ad-group-btn {{ $posActive ? 'active' : '' }}" type="button">
      {!! $ic['pos'] !!}
      <span>POS</span>
      <svg class="ad-chev" viewBox="0 0 12 12" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 2l4 4-4 4"/></svg>
    </button>
    <div class="ad-sub">
      <a href="{{ route('admin.pos.terminal') }}" class="{{ $r->routeIs('admin.pos.terminal') ? 'active' : '' }}">POS Terminal</a>
      <a href="{{ route('admin.pos.sales') }}" class="{{ $r->routeIs('admin.pos.sales*') ? 'active' : '' }}">POS Sales</a>
      <a href="{{ route('admin.pos.shifts') }}" class="{{ $r->routeIs('admin.pos.shifts*') ? 'active' : '' }}">Shifts</a>
    </div>
  </div>

  {{-- Courier Management (Phase 22B) â€” Pathao / Steadfast / RedX APIs + manual couriers, consignments, API logs --}}
  @if ($canCourier)
  <div class="ad-group {{ $courierActive || $courierLogsActive ? 'open active' : '' }}">
    <button class="ad-group-btn {{ $courierActive || $courierLogsActive ? 'active' : '' }}" type="button">
      {!! $ic['courier'] !!}
      <span>Courier Management</span>
      <svg class="ad-chev" viewBox="0 0 12 12" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 2l4 4-4 4"/></svg>
    </button>
    <div class="ad-sub">
      <a href="{{ route('admin.couriers.index') }}" class="{{ $r->routeIs('admin.couriers.index') || $r->routeIs('admin.couriers.edit') ? 'active' : '' }}">Courier Setup</a>
      <a href="{{ route('admin.couriers.consignments') }}" class="{{ $r->routeIs('admin.couriers.consignments*') ? 'active' : '' }}">Consignments @if ($courierOpen > 0)<span class="ad-badge">{{ $courierOpen }}</span>@endif</a>
      <a href="{{ route('admin.couriers.logs') }}" class="{{ $r->routeIs('admin.couriers.logs') ? 'active' : '' }}">API Logs</a>
    </div>
  </div>
  @endif

  {{-- Accounts (Phase 14) --}}
  <div class="ad-group {{ $accountsActive ? 'open active' : '' }}">
    <button class="ad-group-btn {{ $accountsActive ? 'active' : '' }}" type="button">
      {!! $ic['accounts'] !!}
      <span>Accounts</span>
      <svg class="ad-chev" viewBox="0 0 12 12" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 2l4 4-4 4"/></svg>
    </button>
    <div class="ad-sub">
      <a href="{{ route('admin.accounts.accounts') }}" class="{{ $r->routeIs('admin.accounts.accounts*') ? 'active' : '' }}">Chart of Accounts</a>
      <a href="{{ route('admin.accounts.vouchers') }}" class="{{ $r->routeIs('admin.accounts.vouchers*') ? 'active' : '' }}">Vouchers</a>
      <a href="{{ route('admin.accounts.expenses') }}" class="{{ $r->routeIs('admin.accounts.expenses*') ? 'active' : '' }}">Expenses</a>
      <a href="{{ route('admin.accounts.cash-bank') }}" class="{{ $r->routeIs('admin.accounts.cash-bank*') ? 'active' : '' }}">Cash &amp; Bank Book</a>
      <a href="{{ route('admin.accounts.reports.ledger') }}" class="{{ $r->routeIs('admin.accounts.reports.ledger*') ? 'active' : '' }}">Ledger Statement</a>
      <a href="{{ route('admin.accounts.reports.trial') }}" class="{{ $r->routeIs('admin.accounts.reports.trial*') ? 'active' : '' }}">Trial Balance</a>
      <a href="{{ route('admin.accounts.reports.pl') }}" class="{{ $r->routeIs('admin.accounts.reports.pl*') ? 'active' : '' }}">Profit &amp; Loss</a>
      <a href="{{ route('admin.accounts.reports.bs') }}" class="{{ $r->routeIs('admin.accounts.reports.bs*') ? 'active' : '' }}">Balance Sheet</a>
      <a href="{{ route('admin.accounts.reports.daybook') }}" class="{{ $r->routeIs('admin.accounts.reports.daybook*') ? 'active' : '' }}">Day Book</a>
    </div>
  </div>

  {{-- Payment Gateway Management (Phase 22D) â€” gateway dashboard, configuration, payment proofs, transactions --}}
  @if ($canPayments)
  <div class="ad-group {{ $paymentGwActive ? 'open active' : '' }}">
    <button class="ad-group-btn {{ $paymentGwActive ? 'active' : '' }}" type="button">
      {!! $ic['payment'] !!}
      <span>Payment Gateway Management</span>
      <svg class="ad-chev" viewBox="0 0 12 12" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 2l4 4-4 4"/></svg>
    </button>
    <div class="ad-sub">
      @if ($u?->role?->hasPermission('payments.manage'))
        <a href="{{ route('admin.payment-gateway.index') }}" class="{{ $r->routeIs('admin.payment-gateway*') ? 'active' : '' }}">Gateway Dashboard</a>
      @endif
      @if ($u?->role?->hasPermission('settings.manage'))
        <a href="{{ route('admin.settings.payments') }}" class="{{ $r->routeIs('admin.settings.payments*') ? 'active' : '' }}">Payment Gateway Configure</a>
      @endif
      @if ($u?->role?->hasPermission('payments.manage'))
        <a href="{{ route('admin.transactions', ['status' => 'awaiting_verification']) }}" class="{{ $r->routeIs('admin.transactions*') && $r->query('status') === 'awaiting_verification' ? 'active' : '' }}">Payment Gateway Proof @if ($awaitingPayments > 0)<span class="ad-badge">{{ $awaitingPayments }}</span>@endif</a>
        <a href="{{ route('admin.transactions') }}" class="{{ $r->routeIs('admin.transactions*') && $r->query('status') !== 'awaiting_verification' ? 'active' : '' }}">All Transactions</a>
      @endif
    </div>
  </div>
  @endif

  {{-- HR Department (Phase 15) --}}
  <div class="ad-group {{ $hrActive ? 'open active' : '' }}">
    <button class="ad-group-btn {{ $hrActive ? 'active' : '' }}" type="button">
      {!! $ic['hr'] !!}
      <span>HR Department</span>
      <svg class="ad-chev" viewBox="0 0 12 12" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 2l4 4-4 4"/></svg>
    </button>
    <div class="ad-sub">
      <a href="{{ route('admin.hr.employees') }}" class="{{ $r->routeIs('admin.hr.employees*') ? 'active' : '' }}">Employees</a>
      <a href="{{ route('admin.hr.departments') }}" class="{{ $r->routeIs('admin.hr.departments*') ? 'active' : '' }}">Departments &amp; Designations</a>
      <a href="{{ route('admin.hr.attendance') }}" class="{{ $r->routeIs('admin.hr.attendance') ? 'active' : '' }}">Attendance Register</a>
      <a href="{{ route('admin.hr.attendance.matrix') }}" class="{{ $r->routeIs('admin.hr.attendance.matrix*') ? 'active' : '' }}">Attendance Matrix</a>
      <a href="{{ route('admin.hr.leave') }}" class="{{ $r->routeIs('admin.hr.leave') ? 'active' : '' }}">Leave Requests @if ($pendingLeaves > 0)<span class="ad-badge">{{ $pendingLeaves }}</span>@endif</a>
      <a href="{{ route('admin.hr.leave-types') }}" class="{{ $r->routeIs('admin.hr.leave-types*') ? 'active' : '' }}">Leave Types</a>
      <a href="{{ route('admin.hr.salary-components') }}" class="{{ $r->routeIs('admin.hr.salary-components*') ? 'active' : '' }}">Salary Components</a>
      <a href="{{ route('admin.hr.payrolls') }}" class="{{ $r->routeIs('admin.hr.payrolls*') || $r->routeIs('admin.hr.payslips*') ? 'active' : '' }}">Payroll</a>
      @if ($canCommission)
        <a href="{{ route('admin.hr.commission.entries') }}" class="{{ $r->routeIs('admin.hr.commission.entries*') ? 'active' : '' }}">Commission Entries</a>
        <a href="{{ route('admin.hr.commission.rules') }}" class="{{ $r->routeIs('admin.hr.commission.rules*') ? 'active' : '' }}">Commission Rules</a>
        <a href="{{ route('admin.hr.commission.statement') }}" class="{{ $r->routeIs('admin.hr.commission.statement*') ? 'active' : '' }}">Staff Sales Statement</a>
      @endif
    </div>
  </div>

  {{-- Product Management --}}
  <div class="ad-group {{ $productsActive ? 'open active' : '' }}">
    <button class="ad-group-btn {{ $productsActive ? 'active' : '' }}" type="button">
      {!! $ic['products'] !!}
      <span>Product Management</span>
      <svg class="ad-chev" viewBox="0 0 12 12" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 2l4 4-4 4"/></svg>
    </button>
    <div class="ad-sub">
      <a href="{{ route('admin.products') }}" class="{{ $r->routeIs('admin.products') || $r->routeIs('admin.products.edit') ? 'active' : '' }}">Products</a>
      <a href="{{ route('admin.products.create') }}" class="{{ $r->routeIs('admin.products.create') ? 'active' : '' }}">Add Product</a>
      <a href="{{ route('admin.categories') }}" class="{{ $r->routeIs('admin.categories*') ? 'active' : '' }}">Categories</a>
      <a href="{{ route('admin.attributes') }}" class="{{ $r->routeIs('admin.attributes*') ? 'active' : '' }}">Attributes</a>
    </div>
  </div>

  {{-- Reviews & Feedback --}}
  <div class="ad-group {{ $reviewsActive ? 'open active' : '' }}">
    <button class="ad-group-btn {{ $reviewsActive ? 'active' : '' }}" type="button">
      {!! $ic['reviews'] !!}
      <span>Reviews &amp; Feedback</span>
      <svg class="ad-chev" viewBox="0 0 12 12" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 2l4 4-4 4"/></svg>
    </button>
    <div class="ad-sub">
      <a href="{{ route('admin.reviews') }}" class="{{ $reviewsActive && ! $r->filled('status') ? 'active' : '' }}">All Reviews</a>
      <a href="{{ route('admin.reviews', ['status' => 'pending']) }}" class="{{ $reviewsActive && $r->query('status') === 'pending' ? 'active' : '' }}">Pending Moderation @if ($pendingReviews > 0)<span class="ad-badge">{{ $pendingReviews }}</span>@endif</a>
    </div>
  </div>

  {{-- Vendors & Delivery --}}
  <div class="ad-group {{ $vendorsActive ? 'open active' : '' }}">
    <button class="ad-group-btn {{ $vendorsActive ? 'active' : '' }}" type="button">
      {!! $ic['vendors'] !!}
      <span>Merchants &amp; Delivery</span>
      <svg class="ad-chev" viewBox="0 0 12 12" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 2l4 4-4 4"/></svg>
    </button>
    <div class="ad-sub">
      <a href="{{ route('admin.merchants') }}" class="{{ $r->routeIs('admin.merchants*') ? 'active' : '' }}">Merchants / Vendors @if ($pendingVendors > 0)<span class="ad-badge">{{ $pendingVendors }}</span>@endif</a>
      <a href="{{ route('admin.payouts') }}" class="{{ $r->routeIs('admin.payouts*') ? 'active' : '' }}">Payout Requests @if ($pendingPayouts > 0)<span class="ad-badge">{{ $pendingPayouts }}</span>@endif</a>
    </div>
  </div>

  {{-- Customers --}}
  <a class="ad-direct {{ $r->routeIs('admin.customers*') ? 'active' : '' }}" href="{{ route('admin.customers') }}">
    {!! $ic['customers'] !!}
    <span>Customers</span>
  </a>

  {{-- Content Management --}}
  <div class="ad-group {{ $contentActive ? 'open active' : '' }}">
    <button class="ad-group-btn {{ $contentActive ? 'active' : '' }}" type="button">
      {!! $ic['content'] !!}
      <span>Content Management</span>
      <svg class="ad-chev" viewBox="0 0 12 12" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 2l4 4-4 4"/></svg>
    </button>
    <div class="ad-sub">
      <a href="{{ route('admin.pages') }}" class="{{ $r->routeIs('admin.pages*') ? 'active' : '' }}">Pages</a>
      <a href="{{ route('admin.posts') }}" class="{{ $r->routeIs('admin.posts*') ? 'active' : '' }}">Blog Posts</a>
      <a href="{{ route('admin.banners') }}" class="{{ $r->routeIs('admin.banners*') ? 'active' : '' }}">Banners</a>
      <a href="{{ route('admin.popups') }}" class="{{ $r->routeIs('admin.popups*') ? 'active' : '' }}">Popups</a>
    </div>
  </div>

  {{-- Header & Footer (Phase 23) — logo, top bar, announcement strip, footer, social, payment logos, favicon & SEO --}}
  @if ($canAppearance)
  <div class="ad-group {{ $appearanceActive ? 'open active' : '' }}">
    <button class="ad-group-btn {{ $appearanceActive ? 'active' : '' }}" type="button">
      {!! $ic['appearance'] !!}
      <span>Header &amp; Footer</span>
      <svg class="ad-chev" viewBox="0 0 12 12" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 2l4 4-4 4"/></svg>
    </button>
    <div class="ad-sub">
      <a href="{{ route('admin.appearance.header') }}" class="{{ $r->routeIs('admin.appearance.header') ? 'active' : '' }}">Header &amp; Logo</a>
      <a href="{{ route('admin.appearance.topbar') }}" class="{{ $r->routeIs('admin.appearance.topbar') ? 'active' : '' }}">Top Bar &amp; Notice</a>
      <a href="{{ route('admin.appearance.footer') }}" class="{{ $r->routeIs('admin.appearance.footer') ? 'active' : '' }}">Footer &amp; Links</a>
      <a href="{{ route('admin.appearance.social') }}" class="{{ $r->routeIs('admin.appearance.social') ? 'active' : '' }}">Social &amp; Payments</a>
      <a href="{{ route('admin.appearance.seo') }}" class="{{ $r->routeIs('admin.appearance.seo') ? 'active' : '' }}">SEO &amp; Favicon</a>
    </div>
  </div>
  @endif

  {{-- Support & Inbox --}}
  <div class="ad-group {{ $supportActive ? 'open active' : '' }}">
    <button class="ad-group-btn {{ $supportActive ? 'active' : '' }}" type="button">
      {!! $ic['support'] !!}
      <span>Support &amp; Inbox</span>
      <svg class="ad-chev" viewBox="0 0 12 12" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 2l4 4-4 4"/></svg>
    </button>
    <div class="ad-sub">
      <a href="{{ route('admin.inbox') }}" class="{{ $r->routeIs('admin.inbox*') ? 'active' : '' }}">Messages @if ($unreadMessages > 0)<span class="ad-badge">{{ $unreadMessages }}</span>@endif</a>
      <a href="{{ route('admin.tickets') }}" class="{{ $r->routeIs('admin.tickets*') ? 'active' : '' }}">Service Tickets @if ($openTickets > 0)<span class="ad-badge">{{ $openTickets }}</span>@endif</a>
    </div>
  </div>

  {{-- Reports --}}
  <a class="ad-direct {{ $r->routeIs('admin.reports*') ? 'active' : '' }}" href="{{ route('admin.reports') }}">
    {!! $ic['reports'] !!}
    <span>Reports &amp; Analytics</span>
  </a>

  {{-- Staff & Roles (Phase 16) — only for staff whose role can view or manage staff/roles --}}
  @if ($u?->role?->hasPermission('staff.view') || $u?->role?->hasPermission('staff.manage'))
  <div class="ad-group {{ $staffActive ? 'open active' : '' }}">
    <button class="ad-group-btn {{ $staffActive ? 'active' : '' }}" type="button">
      {!! $ic['staff'] !!}
      <span>Staff &amp; Roles</span>
      <svg class="ad-chev" viewBox="0 0 12 12" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 2l4 4-4 4"/></svg>
    </button>
    <div class="ad-sub">
      <a href="{{ route('admin.staff.index') }}" class="{{ $r->routeIs('admin.staff*') ? 'active' : '' }}">Staff Members</a>
      <a href="{{ route('admin.roles.index') }}" class="{{ $r->routeIs('admin.roles*') ? 'active' : '' }}">Roles &amp; Permissions</a>
    </div>
  </div>
  @endif

  {{-- Live Chat (Phase 17) — staff inbox, settings, university, AI providers --}}
  @if ($canLiveChat)
  <div class="ad-group {{ $liveChatActive ? 'open active' : '' }}">
    <button class="ad-group-btn {{ $liveChatActive ? 'active' : '' }}" type="button">
      {!! $ic['livechat'] !!}
      <span>Live Chat</span>
      <svg class="ad-chev" viewBox="0 0 12 12" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 2l4 4-4 4"/></svg>
    </button>
    <div class="ad-sub">
      <a href="{{ route('admin.livechat.index') }}" class="{{ $r->routeIs('admin.livechat.index') ? 'active' : '' }}">Live Chat Dashboard @if ($liveChatAwaiting > 0)<span class="ad-badge">{{ $liveChatAwaiting }}</span>@endif</a>
      @if ($u?->role?->hasPermission('livechat.manage'))
        <a href="{{ route('admin.livechat.settings') }}" class="{{ $r->routeIs('admin.livechat.settings') ? 'active' : '' }}">Live Chat Settings</a>
        <a href="{{ route('admin.livechat.departments.index') }}" class="{{ $r->routeIs('admin.livechat.departments*') ? 'active' : '' }}">Departments &amp; AI Prompts</a>
        <a href="{{ route('admin.livechat.university.index') }}" class="{{ $r->routeIs('admin.livechat.university*') ? 'active' : '' }}">Live Chat University</a>
        <a href="{{ route('admin.livechat.providers') }}" class="{{ $r->routeIs('admin.livechat.providers*') ? 'active' : '' }}">AI Providers</a>
      @endif
    </div>
  </div>
  @endif

  {{-- SMS & Mail Centre (Phase 22C) â€” SMS gateways/templates/logs, SMTP settings, mail templates/logs --}}
  @if ($canMessaging)
  <div class="ad-group {{ $messagingActive ? 'open active' : '' }}">
    <button class="ad-group-btn {{ $messagingActive ? 'active' : '' }}" type="button">
      {!! $ic['messaging'] !!}
      <span>SMS &amp; Mail</span>
      <svg class="ad-chev" viewBox="0 0 12 12" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 2l4 4-4 4"/></svg>
    </button>
    <div class="ad-sub">
      <a href="{{ route('admin.messaging.sms.index') }}" class="{{ $r->routeIs('admin.messaging.sms.index') ? 'active' : '' }}">SMS Gateways</a>
      <a href="{{ route('admin.messaging.sms.templates') }}" class="{{ $r->routeIs('admin.messaging.sms.templates') ? 'active' : '' }}">SMS Templates</a>
      <a href="{{ route('admin.messaging.sms.logs') }}" class="{{ $r->routeIs('admin.messaging.sms.logs') ? 'active' : '' }}">SMS Logs</a>
      <a href="{{ route('admin.messaging.mail.settings') }}" class="{{ $r->routeIs('admin.messaging.mail.settings') ? 'active' : '' }}">Mail Settings (SMTP)</a>
      <a href="{{ route('admin.messaging.mail.templates') }}" class="{{ $r->routeIs('admin.messaging.mail.templates') ? 'active' : '' }}">Mail Templates</a>
      <a href="{{ route('admin.messaging.mail.logs') }}" class="{{ $r->routeIs('admin.messaging.mail.logs') ? 'active' : '' }}">Mail Logs</a>
    </div>
  </div>
  @endif

  {{-- Settings --}}
  <a class="ad-direct {{ $r->routeIs('admin.settings*') ? 'active' : '' }}" href="{{ route('admin.settings') }}">
    {!! $ic['settings'] !!}
    <span>System &amp; Settings</span>
  </a>

  <div class="ad-side-card">
    <b class="ad-card-title">System Information</b>
    <p>Universe Tech Admin v1.0</p>
    <p>Modules: Orders, Catalog, Vendors, CMS</p>
    <p>Server Status: <span class="ad-online">Online (Active)</span></p>
  </div>

  <div class="ad-side-card ad-side-search">
    <b class="ad-card-title">Search Order / Customer</b>
    <form method="get" action="{{ route('admin.orders') }}">
      <input type="text" name="q" placeholder="Order ID or Mobile No..." aria-label="Search order or customer">
      <button type="submit">Search Record</button>
    </form>
  </div>
</aside>
