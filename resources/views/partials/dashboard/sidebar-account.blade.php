<aside class="db-sidebar">
  <a class="db-brand" href="{{ route('account.dashboard') }}">
    <img src="{{ asset('assets/logo.svg') }}" alt="Universe Tech logo">
    Universe<b>Tech</b><span class="db-role">Account</span>
  </a>
  @php $u = auth('web')->user(); @endphp
  <div class="db-user">
    <span class="db-avatar">{{ $u?->initials() ?? 'SR' }}</span>
    <span><span class="db-name">{{ $u?->name ?? 'Customer' }}</span><br><span class="db-sub">{{ $u ? 'Customer'.($u->created_at ? ' since '.$u->created_at->format('Y') : '') : 'Sign in required' }}</span></span>
  </div>

  <div class="nav-group">
    <div class="nav-group-title">Overview</div>
    <a class="nav-item {{ request()->is('account/dashboard') ? 'active' : '' }}" href="{{ url('account/dashboard') }}">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/></svg>
      <span>Dashboard</span>
    </a>
    <a class="nav-item {{ request()->is('account/orders') || request()->is('account/order-details') ? 'active' : '' }}" href="{{ url('account/orders') }}">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M21 8l-9-5-9 5v8l9 5 9-5V8z"/><path d="M3 8l9 5 9-5"/><path d="M12 13v8"/></svg>
      <span>My Orders</span>
      <span class="badge-count">{{ auth('web')->user()?->orders()->count() }}</span>
    </a>
    <a class="nav-item {{ request()->is('account/wishlist') ? 'active' : '' }}" href="{{ url('account/wishlist') }}">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M20.8 6.6a5 5 0 0 0-8.8-1.6A5 5 0 0 0 3.2 6.6C1.9 9.2 3 12.4 5.5 14.7L12 20.5l6.5-5.8c2.5-2.3 3.6-5.5 2.3-8.1z"/></svg>
      <span>Wishlist</span>
    </a>
  </div>

  <div class="nav-group">
    <div class="nav-group-title">Shopping</div>
    <a class="nav-item {{ request()->is('account/returns') ? 'active' : '' }}" href="{{ url('account/returns') }}">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M9 14L4 9l5-5"/><path d="M4 9h10a6 6 0 0 1 0 12h-3"/></svg>
      <span>Returns</span>
    </a>
    <a class="nav-item {{ request()->is('account/reviews') ? 'active' : '' }}" href="{{ url('account/reviews') }}">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3l2.7 5.6 6.1.9-4.4 4.3 1 6.1-5.4-2.9-5.4 2.9 1-6.1L3.2 9.5l6.1-.9L12 3z"/></svg>
      <span>Reviews</span>
    </a>
    <a class="nav-item {{ request()->is('account/wallet') ? 'active' : '' }}" href="{{ url('account/wallet') }}">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="6" width="20" height="14" rx="2"/><path d="M2 10h20"/><path d="M16 15h2"/></svg>
      <span>Wallet</span>
    </a>
  </div>

  <div class="nav-group">
    <div class="nav-group-title">Settings</div>
    <a class="nav-item {{ request()->is('account/profile') ? 'active' : '' }}" href="{{ url('account/profile') }}">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="8" r="4"/><path d="M4 21c1.5-4 5-5.5 8-5.5s6.5 1.5 8 5.5"/></svg>
      <span>Profile</span>
    </a>
    <a class="nav-item {{ request()->is('account/addresses') ? 'active' : '' }}" href="{{ url('account/addresses') }}">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 21s7-6.1 7-11a7 7 0 1 0-14 0c0 4.9 7 11 7 11z"/><circle cx="12" cy="10" r="2.5"/></svg>
      <span>Addresses</span>
    </a>
    <form method="POST" action="{{ route('logout.customer') }}">
      @csrf
      <button type="submit" class="nav-item" style="all:unset;cursor:pointer;width:100%;display:flex;align-items:center;gap:10px;">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><path d="M16 17l5-5-5-5"/><path d="M21 12H9"/></svg>
        <span>Sign Out</span>
      </button>
    </form>
  </div>
</aside>
