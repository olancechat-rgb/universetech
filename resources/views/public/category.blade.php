@extends('layouts.public')

@section('title', $category->name.' — Buy '.$category->name.' Online in Bangladesh | Universe Tech')
@section('description', 'Browse '.$total.' '.$category->name.' products at Universe Tech with warranty from '.$category->name.' hubs across Bangladesh.')

@push('styles')
<style>
    /* ---- category listing page ---- */
    .page-head { display: flex; align-items: baseline; gap: 14px; flex-wrap: wrap; margin: 4px 0 14px; }
    .page-head h1 { margin: 0; font-size: 26px; font-weight: 800; }
    .page-head .count { color: var(--muted); font-size: 14px; }
    .page-head .stock-pill { margin-left: auto; }

    .cat-promo {
      display: flex; align-items: center; gap: 16px; flex-wrap: wrap;
      background: linear-gradient(115deg, #40266b 0%, #62359c 55%, #7d43b8 100%);
      color: #fff; border-radius: var(--radius-lg); padding: 16px 22px; margin-bottom: 16px;
      text-decoration: none;
    }
    .cat-promo:hover { color: #fff; opacity: .96; }
    .cp-tag {
      background: rgba(255,255,255,.16); border: 1px solid rgba(255,255,255,.35);
      padding: 4px 12px; border-radius: 999px; font-size: 13px; font-weight: 600; flex: none;
    }
    .cp-title { font-weight: 700; font-size: 15.5px; }
    .cp-link { margin-left: auto; font-size: 13.5px; font-weight: 700; color: #f9ab00; white-space: nowrap; }

    .cat-layout { display: grid; grid-template-columns: 256px minmax(0, 1fr); gap: 16px; align-items: start; }
    .filter-side { position: sticky; top: 118px; }

    .fpanel { background: #fff; border: 1px solid var(--line); border-radius: var(--radius-lg); box-shadow: var(--shadow-sm); overflow: hidden; }
    .fpanel-head {
      display: flex; align-items: center; justify-content: space-between; gap: 10px;
      padding: 14px 16px; border-bottom: 1px solid var(--line); font-weight: 800; font-size: 15px;
    }
    .fpanel-head .clear { background: none; border: 0; color: var(--blue); font-size: 12.5px; font-weight: 600; padding: 0; }
    .fpanel-head .clear:hover { color: var(--red); }
    .fgroup { padding: 14px 16px; border-bottom: 1px solid var(--line); }
    .fgroup:last-child { border-bottom: 0; }
    .fgroup-title { font-size: 13px; font-weight: 800; margin-bottom: 10px; }
    .frow { display: flex; gap: 8px; }
    .frow .input { padding: 8px 10px; font-size: 13.5px; }
    .fgroup .checkline { margin-bottom: 8px; font-size: 13.5px; cursor: pointer; }
    .checkline .fcount { margin-left: auto; color: var(--faint); font-size: 12px; }
    .f-help { font-size: 12.5px; color: var(--muted); background: var(--bg); }
    .f-help a { font-weight: 600; }

    .side-toggle {
      display: none; width: 100%; margin-bottom: 12px;
      background: #fff; border: 1px solid var(--line-strong); border-radius: var(--radius);
      padding: 11px 14px; font-weight: 700; font-size: 14px; color: var(--text);
      align-items: center; justify-content: center; gap: 8px;
    }
    .side-toggle:hover { border-color: var(--orange); color: var(--orange-600); }

    .fb-label { font-size: 13px; font-weight: 700; color: var(--muted); white-space: nowrap; }
    .sort-wrap { display: inline-flex; align-items: center; gap: 8px; font-size: 13px; font-weight: 700; color: var(--muted); white-space: nowrap; }
    .sort-wrap .select { min-width: 190px; padding: 8px 10px; font-size: 13.5px; }
    .filter-bar .input { padding: 8px 10px; font-size: 13.5px; min-width: 210px; }

    .view-toggle { display: inline-flex; border: 1px solid var(--line-strong); border-radius: var(--radius); overflow: hidden; flex: none; }
    .view-toggle button {
      border: 0; background: #fff; padding: 8px 12px; display: inline-flex; align-items: center; gap: 6px;
      font-size: 13px; font-weight: 600; color: var(--muted);
    }
    .view-toggle button + button { border-left: 1px solid var(--line); }
    .view-toggle button.active { background: var(--orange-soft); color: var(--orange-600); }

    /* sidebar takes 256px, so a 5-col grid leaves ~176px cards → use 4 cols and mirror the responsive steps */
    .cat-layout .pgrid:not(.lv) { grid-template-columns: repeat(4, 1fr); }
    @media (max-width: 1200px) { .cat-layout .pgrid:not(.lv) { grid-template-columns: repeat(3, 1fr); } }
    @media (max-width: 768px) { .cat-layout .pgrid:not(.lv) { grid-template-columns: repeat(2, 1fr); } }
    @media (max-width: 576px) { .cat-layout .pgrid:not(.lv) { grid-template-columns: 1fr; } }

    /* list view of the grid */
    .pgrid.lv { grid-template-columns: 1fr; }
    .pgrid.lv .pcard { flex-direction: row; }
    .pgrid.lv .pcard-img { flex: 0 0 250px; }
    .pgrid.lv .pcard-img img { height: 100%; min-height: 190px; }
    .pgrid.lv .pcard-body { padding: 14px 16px; }
    .pgrid.lv .pcard-name { font-size: 16px; }
    .pgrid.lv .pcard-meta { margin-bottom: 12px; }
    .pgrid.lv .pcard-foot { gap: 14px; }

    .grid-area { position: relative; }
    .grid-area .empty { margin-bottom: 4px; }

    @media (max-width: 992px) {
      .cat-layout { grid-template-columns: 1fr; }
      .filter-side { position: static; display: none; }
      .filter-side.open { display: block; }
      .side-toggle { display: inline-flex; }
      .cp-link { margin-left: 0; }
    }
    @media (max-width: 768px) {
      .pgrid.lv .pcard { flex-direction: column; }
      .pgrid.lv .pcard-img { flex: none; }
      .pgrid.lv .pcard-img img { height: 190px; min-height: 0; }
    }
    @media (max-width: 576px) {
      .page-head h1 { font-size: 21px; }
      .page-head .stock-pill { margin-left: 0; }
      .filter-bar .input { min-width: 0; width: 100%; order: 9; }
      .filter-bar .spacer { order: 8; flex-basis: 100%; height: 0; }
      .sort-wrap .select { min-width: 130px; }
    }
</style>
@endpush

@section('content')
  <!-- ============ BREADCRUMB ============ -->
  <div class="container">
    <ol class="crumbs">
      <li><a href="{{ url('/') }}">Home</a></li>
      @if ($category->parent_id)
        <li><a href="{{ route('public.category.show', $category->parent->slug) }}">{{ $category->parent->name }}</a></li>
      @endif
      <li class="current">All {{ $category->name }}</li>
    </ol>
  </div>

  <!-- ============ MAIN LISTING ============ -->
  <main class="container">
    <div class="page-head">
      <h1>{{ $category->name }}</h1>
      <span class="count">{{ number_format($total) }} products found</span>
      <span class="badge badge-green stock-pill">{{ number_format($inStockCount) }} in stock now</span>
    </div>

    <a class="cat-promo" href="{{ url('offers') }}">
      <span class="cp-tag">{{ $category->name }} offer</span>
      <span class="cp-title">Selected {{ strtolower($category->name) }} with up to {{ \App\Support\Money::format(20000) }} off · 0% EMI up to 12 months · free delivery in Dhaka</span>
      <span class="cp-link">অফার দেখুন →</span>
    </a>

    <div class="cat-layout">
      <!-- ---- LEFT FILTER SIDEBAR (server-side GET form) ---- -->
      <button class="side-toggle" id="sideToggle" type="button" aria-controls="filterSide" aria-expanded="false">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M4 6h16M7 12h10M10 18h4"/></svg>
        Show Filters
      </button>

      <aside class="filter-side" id="filterSide">
        <form class="fpanel" method="get" action="{{ route('public.category.show', $category->slug) }}" id="filterForm">
          <input type="hidden" name="sort" value="{{ $filters['sort'] }}">
          <div class="fpanel-head">
            <span>Filter By</span>
            <a class="clear" href="{{ route('public.category.show', $category->slug) }}">Clear All</a>
          </div>

          <div class="fgroup">
            <div class="fgroup-title">Price ({{ \App\Support\Money::symbol() }})</div>
            <div class="frow">
              <input class="input" name="min" type="number" min="0" step="500" placeholder="Min" inputmode="numeric" aria-label="Minimum price" value="{{ old('min', $filters['min']) }}">
              <input class="input" name="max" type="number" min="0" step="500" placeholder="Max" inputmode="numeric" aria-label="Maximum price" value="{{ old('max', $filters['max']) }}">
            </div>
            <button class="btn btn-outline btn-sm btn-block mt-1" type="submit">Apply Price</button>
            @if ($priceRange && $priceRange->pmin)
              <div class="form-note">Store range: {{ \App\Support\ProductCard::money($priceRange->pmin) }} – {{ \App\Support\ProductCard::money($priceRange->pmax) }}</div>
            @endif
          </div>

          @if ($category->children->isNotEmpty())
            <div class="fgroup">
              <div class="fgroup-title">Component Type</div>
              @foreach ($category->children as $child)
                <label class="checkline">
                  <input type="radio" name="sub" value="{{ $child->slug }}" {{ request('sub') === $child->slug ? 'checked' : '' }} onchange="document.getElementById('filterForm').submit()">
                  <span>{{ $child->name }}</span>
                </label>
              @endforeach
              @if (request('sub'))
                <label class="checkline"><input type="radio" name="sub" value="" onchange="this.form.submit()"><span>All components</span></label>
              @endif
            </div>
          @endif

          <div class="fgroup">
            <div class="fgroup-title">Brand</div>
            @foreach ($brandFacets as $facet)
              <label class="checkline">
                <input type="checkbox" name="brand[]" value="{{ $facet->slug }}" {{ in_array($facet->slug, $filters['brands'], true) ? 'checked' : '' }} onchange="document.getElementById('filterForm').submit()">
                <span>{{ $facet->name }}</span>
                <span class="fcount">{{ $facet->products_count }}</span>
              </label>
            @endforeach
          </div>

          <div class="fgroup">
            <div class="fgroup-title">Availability</div>
            <label class="checkline">
              <input type="checkbox" name="stock" value="in" {{ $filters['stock'] === 'in' ? 'checked' : '' }} onchange="document.getElementById('filterForm').submit()">
              <span>In Stock</span>
            </label>
          </div>

          <div class="fgroup f-help">
            Not sure which {{ strtolower($category->name) }} fits you? <a href="{{ url('contact') }}">Ask our team</a> or call <b>16793</b> —
            we help you pick the right one for your budget.
          </div>
        </form>
      </aside>

      <!-- ---- RIGHT: TOOLBAR + GRID ---- -->
      <section class="grid-area">
        <div class="filter-bar" data-target="#productGrid">
          <span class="fb-label">Showing:</span>
          <span class="chip active" type="button">{{ number_format($total) }} results</span>
          <input class="input js-filter-input" data-target="#productGrid" type="text" placeholder="Search in this list…">
          <span class="spacer"></span>
          <label class="sort-wrap">Sort by
            <select class="select" id="sortSel" aria-label="Sort products" onchange="this.form && this.closest('.filter-bar').previousElementSibling; window.location=updateSort(this.value);">
              @foreach (['featured' => 'Featured', 'price-asc' => 'Price: Low to High', 'price-desc' => 'Price: High to Low', 'name' => 'Name: A to Z', 'newest' => 'Newest First'] as $value => $label)
                <option value="{{ $value }}" {{ $filters['sort'] === $value ? 'selected' : '' }}>{{ $label }}</option>
              @endforeach
            </select>
          </label>
          <div class="view-toggle" role="group" aria-label="View mode">
            <button class="vt-btn active" id="vGrid" type="button" aria-label="Grid view">
              <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round"><rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/></svg>
              Grid
            </button>
            <button class="vt-btn" id="vList" type="button" aria-label="List view">
              <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M4 6h16M4 12h16M4 18h16"/></svg>
              List
            </button>
          </div>
        </div>

        @if ($products->isEmpty())
          <div class="empty" id="gridEmpty">
            <p style="font-size:16px; font-weight:700; color:var(--text);">No {{ strtolower($category->name) }} match your filters</p>
            <p>Try widening the price range, unchecking a brand, or <a href="{{ route('public.category.show', $category->slug) }}" style="color:var(--blue);font-weight:600;">clear all filters</a>.</p>
          </div>
        @else
          <div id="productGrid" class="pgrid">
            @foreach ($products as $product)
              @include('partials.public.product-card', ['product' => $product])
            @endforeach
          </div>
        @endif

        @include('partials.pagination', ['paginator' => $products])
      </section>
    </div>
  </main>
@endsection

@push('scripts')
<script>
  /* ---- category page behaviour: view toggle + mobile sidebar + sort redirect ---- */
  function updateSort(value) {
    var url = new URL(window.location.href);
    url.searchParams.set('sort', value);
    url.searchParams.delete('page');
    return url.toString();
  }
  window.addEventListener('DOMContentLoaded', function () {
    var grid = document.getElementById('productGrid');
    var vGrid = document.getElementById('vGrid'), vList = document.getElementById('vList');
    function setView(list) {
      if (!grid) return;
      grid.classList.toggle('lv', list);
      if (vGrid) vGrid.classList.toggle('active', !list);
      if (vList) vList.classList.toggle('active', list);
    }
    if (vGrid) vGrid.addEventListener('click', function () { setView(false); });
    if (vList) vList.addEventListener('click', function () { setView(true); });

    var sideToggle = document.getElementById('sideToggle'), side = document.getElementById('filterSide');
    if (sideToggle && side) sideToggle.addEventListener('click', function () {
      var open = side.classList.toggle('open');
      sideToggle.setAttribute('aria-expanded', open ? 'true' : 'false');
      sideToggle.innerHTML = open
        ? 'Hide Filters <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M6 9l6 6 6-6"/></svg>'
        : 'Show Filters <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M4 6h16M7 12h10M10 18h4"/></svg>';
    });
  });
</script>
@endpush
