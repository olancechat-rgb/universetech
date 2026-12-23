@php
  $apTabs = [
      'admin.appearance.header' => 'Header & Logo',
      'admin.appearance.topbar' => 'Top Bar & Notice',
      'admin.appearance.footer' => 'Footer & Links',
      'admin.appearance.social' => 'Social & Payments',
      'admin.appearance.seo' => 'SEO & Favicon',
  ];
@endphp
<nav class="ap-tabs" aria-label="Header & Footer sections">
  @foreach ($apTabs as $routeName => $label)
    <a class="ap-tab {{ request()->routeIs($routeName) ? 'active' : '' }}" href="{{ route($routeName) }}">{{ $label }}</a>
  @endforeach
</nav>
