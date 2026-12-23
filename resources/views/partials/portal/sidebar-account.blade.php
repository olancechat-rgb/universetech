@php
    $u = auth('web')->user();
    $r = request();
    $orderCount = $u?->orders()->count() ?? 0;
    $wishlistCount = \App\Models\Wishlist::where('user_id', $u?->id)->count();
    $returnsOpen = \App\Models\RmaRequest::where('user_id', $u?->id)->whereIn('status', ['requested', 'approved'])->count();

    $ic = [
        'grid' => '<svg class="ad-ico ic-navy" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/></svg>',
        'orders' => '<svg class="ad-ico ic-teal" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M21 8l-9-5-9 5v8l9 5 9-5V8z"/><path d="M3 8l9 5 9-5"/><path d="M12 13v8"/></svg>',
        'heart' => '<svg class="ad-ico ic-red" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M20.8 6.6a5 5 0 0 0-8.8-1.6A5 5 0 0 0 3.2 6.6C1.9 9.2 3 12.4 5.5 14.7L12 20.5l6.5-5.8c2.5-2.3 3.6-5.5 2.3-8.1z"/></svg>',
        'star' => '<svg class="ad-ico ic-orange" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3l2.7 5.6 6.1.9-4.4 4.3 1 6.1-5.4-2.9-5.4 2.9 1-6.1L3.2 9.5l6.1-.9L12 3z"/></svg>',
        'wallet' => '<svg class="ad-ico ic-green" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="6" width="20" height="14" rx="2"/><path d="M2 10h20"/><path d="M16 15h2"/></svg>',
        'return' => '<svg class="ad-ico ic-cyan" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M9 14L4 9l5-5"/><path d="M4 9h10a6 6 0 0 1 0 12h-3"/></svg>',
        'user' => '<svg class="ad-ico ic-indigo" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="8" r="4"/><path d="M4 21c1.5-4 5-5.5 8-5.5s6.5 1.5 8 5.5"/></svg>',
        'pin' => '<svg class="ad-ico ic-purple" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M12 21s7-6.1 7-11a7 7 0 1 0-14 0c0 4.9 7 11 7 11z"/><circle cx="12" cy="10" r="2.5"/></svg>',
        'out' => '<svg class="ad-ico ic-grey" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><path d="M16 17l5-5-5-5"/><path d="M21 12H9"/></svg>',
    ];
@endphp
<aside class="ad-sidebar">
  <div class="ad-side-title">Main Navigation Menu</div>

  <a class="ad-direct {{ $r->routeIs('account.dashboard') ? 'active' : '' }}" href="{{ route('account.dashboard') }}">
    {!! $ic['grid'] !!}<span>Dashboard Overview</span>
  </a>

  <a class="ad-direct {{ $r->routeIs('account.orders*') ? 'active' : '' }}" href="{{ route('account.orders') }}">
    {!! $ic['orders'] !!}<span>My Orders</span>
    @if ($orderCount > 0)<span class="ad-badge">{{ $orderCount }}</span>@endif
  </a>

  <a class="ad-direct {{ $r->routeIs('account.wishlist') ? 'active' : '' }}" href="{{ route('account.wishlist') }}">
    {!! $ic['heart'] !!}<span>Wishlist</span>
    @if ($wishlistCount > 0)<span class="ad-badge" style="background:#6b7280;">{{ $wishlistCount }}</span>@endif
  </a>

  <a class="ad-direct {{ $r->routeIs('account.reviews') ? 'active' : '' }}" href="{{ route('account.reviews') }}">
    {!! $ic['star'] !!}<span>My Reviews</span>
  </a>

  <a class="ad-direct {{ $r->routeIs('account.wallet') ? 'active' : '' }}" href="{{ route('account.wallet') }}">
    {!! $ic['wallet'] !!}<span>Wallet &amp; Rewards</span>
  </a>

  <a class="ad-direct {{ $r->routeIs('account.returns*') ? 'active' : '' }}" href="{{ route('account.returns') }}">
    {!! $ic['return'] !!}<span>Returns &amp; RMA</span>
    @if ($returnsOpen > 0)<span class="ad-badge">{{ $returnsOpen }}</span>@endif
  </a>

  <a class="ad-direct {{ $r->routeIs('account.profile') ? 'active' : '' }}" href="{{ route('account.profile') }}">
    {!! $ic['user'] !!}<span>Profile &amp; Password</span>
  </a>

  <a class="ad-direct {{ $r->routeIs('account.addresses*') ? 'active' : '' }}" href="{{ route('account.addresses') }}">
    {!! $ic['pin'] !!}<span>Saved Addresses</span>
  </a>

  <form method="POST" action="{{ route('logout.customer') }}">
    @csrf
    <button type="submit" class="ad-direct">
      {!! $ic['out'] !!}<span>Sign Out</span>
    </button>
  </form>

  <div class="ad-side-card">
    <b class="ad-card-title">Account Information</b>
    <p>{{ $u?->name ?? 'Customer' }}</p>
    <p>{{ $u?->email ?? '—' }}</p>
    <p>Member since {{ ($u?->created_at ? \App\Support\Clock::display($u?->created_at, 'M Y') : '—') }}</p>
    <p>Status: <span class="ad-online">Active</span></p>
  </div>

  <div class="ad-side-card">
    <b class="ad-card-title">Need Help?</b>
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
