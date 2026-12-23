@extends('layouts.public')

@php
    $hasQuery = mb_strlen($q ?? '') >= 2;
@endphp

@section('title', ($q ? 'Search: '.$q : 'Search').' | Universe Tech')
@section('description', 'Search the Universe Tech catalog — laptops, desktops, components, phones and gadgets.')

@push('styles')
<style>
    /* ---- search results page (shares category grid conventions) ---- */
    .page-head { display: flex; align-items: baseline; gap: 14px; flex-wrap: wrap; margin: 4px 0 14px; }
    .page-head h1 { margin: 0; font-size: 26px; font-weight: 800; }
    .page-head .count { color: var(--muted); font-size: 14px; }
    .search-hero { background: #fff; border: 1px solid var(--line); border-radius: var(--radius-lg); padding: 18px 20px; margin-bottom: 16px; box-shadow: var(--shadow-sm); }
    .search-hero .form { display: flex; gap: 10px; flex-wrap: wrap; max-width: 640px; }
    .search-hero .input { flex: 1 1 300px; }
    .search-hint { font-size: 13px; color: var(--muted); margin-top: 8px; }
    .search-cat-note { font-size: 13px; color: var(--muted); margin-bottom: 12px; }
    .search-cat-note b { color: var(--text); }
</style>
@endpush

@section('content')
  <!-- ============ BREADCRUMB ============ -->
  <div class="container">
    <ol class="crumbs">
      <li><a href="{{ url('/') }}">Home</a></li>
      <li class="current">Search</li>
    </ol>
  </div>

  <main class="container">
    <div class="page-head">
      <h1>Search</h1>
      @if ($hasQuery)
        <span class="count">{{ number_format($total) }} results for “{{ $q }}”</span>
      @endif
    </div>

    <div class="search-hero">
      <form class="form" method="get" action="{{ url('search') }}" role="search">
        <input class="input" type="text" name="q" value="{{ $q }}" placeholder="Search products, brands, categories…" minlength="2" required>
        @if ($cat)
          <input type="hidden" name="cat" value="{{ $cat }}">
        @endif
        <button class="btn" type="submit">Search</button>
      </form>
      @if ($cat)
        <div class="search-cat-note">Limited to category: <b>{{ $cat }}</b> · <a href="{{ route('public.search', ['q' => $q]) }}" style="color:var(--blue);font-weight:600;">search all categories</a></div>
      @endif
      <p class="search-hint">Type at least 2 characters. Try “RTX 4060”, “VivoBook”, “monitor 144Hz”.</p>
    </div>

    @if (! $hasQuery)
      <div class="empty">
        <p style="font-size:16px;font-weight:700;color:var(--text);">Start typing to search the catalog</p>
        <p>Use the search box above, or browse the categories from the menu.</p>
      </div>
    @elseif ($products->isEmpty())
      <div class="empty">
        <p style="font-size:16px;font-weight:700;color:var(--text);">No products matched “{{ $q }}”</p>
        <p>Check the spelling, try a shorter term, or <a href="{{ route('public.search', ['q' => mb_substr($q, 0, 6)]) }}" style="color:var(--blue);font-weight:600;">search a shorter term</a>.</p>
      </div>
    @else
      <div id="productGrid" class="pgrid">
        @foreach ($products as $product)
          @include('partials.public.product-card', ['product' => $product])
        @endforeach
      </div>
      @include('partials.pagination', ['paginator' => $products])
    @endif
  </main>
@endsection
