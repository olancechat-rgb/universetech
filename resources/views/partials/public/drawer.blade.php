<div class="drawer-backdrop"></div>
<aside class="drawer" aria-label="Category menu">
  <div class="drawer-head">
    <span>Universe Tech</span>
    <button class="drawer-close" aria-label="Close menu">&times;</button>
  </div>
  <div class="drawer-group-title">Categories</div>
  <nav>
    @foreach (($navCategories ?? []) as $category)
      <a href="{{ url('category/'.$category['slug']) }}">{{ $category['name'] }}</a>
    @endforeach
  </nav>
  <div class="drawer-group-title">Quick Links</div>
  <nav>
    <a href="{{ url('login') }}">Login / Register</a>
    <a href="{{ url('offers') }}">Latest Offers</a>
    <a href="{{ url('pc-builder') }}">PC Builder</a>
    <a href="{{ url('compare') }}">Compare Products</a>
    <a href="{{ url('cart') }}">My Cart</a>
    <a href="{{ url('servicing') }}">Service Center</a>
  </nav>
</aside>
