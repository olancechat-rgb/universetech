@extends('layouts.public')

@section('title', 'Latest Offers | Universe Tech')
@section('description', 'Universe Tech-এর চলতি ডিসকাউন্ট — ল্যাপটপ, কম্পোনেন্ট আর গ্যাজেটে স্ট্রাইক-থ্রু দাম।')

@push('styles')
<style>
    .offers-hero { background: linear-gradient(120deg, #17355c, #1a6ee0); border-radius: var(--radius-lg); color: #fff; padding: 26px 28px; margin-bottom: 16px; }
    .offers-hero h1 { margin: 0 0 4px; font-size: 26px; font-weight: 800; color: #fff; }
    .offers-hero p { margin: 0; font-size: 14px; color: #cfe0f7; }
    .offer-strip { display: grid; grid-template-columns: repeat(3, 1fr); gap: 10px; margin-bottom: 18px; }
    .strip-card { background: #fff; border: 1px solid var(--line); border-radius: var(--radius); padding: 14px 16px; text-decoration: none; color: var(--text); display: flex; align-items: center; gap: 12px; }
    .strip-card:hover { border-color: var(--primary); }
    .strip-card .ico { font-size: 24px; }
    .strip-card b { display: block; font-size: 14px; }
    .strip-card span { font-size: 12.5px; color: var(--muted); }
    .offers-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 14px; }
    .deal-tag { position: absolute; top: 10px; left: 10px; background: var(--red); color: #fff; font-size: 11px; font-weight: 800; border-radius: 6px; padding: 3px 8px; z-index: 2; }
    .featured-head { font-size: 18px; font-weight: 800; margin: 26px 0 12px; }
    @media (max-width: 980px) { .offers-grid { grid-template-columns: repeat(3, 1fr); } }
    @media (max-width: 720px) { .offers-grid { grid-template-columns: repeat(2, 1fr); } .offer-strip { grid-template-columns: 1fr; } }
</style>
@endpush

@section('content')
  <div class="container">
    <ol class="crumbs">
      <li><a href="{{ url('/') }}">Home</a></li>
      <li class="current">Latest Offers</li>
    </ol>
  </div>

  <main class="container">
    <div class="offers-hero">
      <h1>Latest Offers</h1>
      <p>এই সপ্তাহের সেরা ডিসকাউন্ট — স্টক শেষ হলে দাম আর ফেরত আসে না।</p>
    </div>

    @if ($stripBanners->isNotEmpty())
      <div class="offer-strip">
        @foreach ($stripBanners as $banner)
          <a class="strip-card" href="{{ \App\Support\SiteAppearance::href($banner->link) }}">
            <span class="ico">🔥</span>
            <span><b>{{ $banner->title }}</b><span>{{ $banner->subtitle }}</span></span>
          </a>
        @endforeach
      </div>
    @endif

    <div class="page-head" style="display:flex;align-items:baseline;gap:12px;margin:0 0 12px;">
      <h2 style="margin:0;font-size:19px;font-weight:800;">চলতি ডিসকাউন্ট ({{ $deals->total() }})</h2>
    </div>

    @if ($deals->isEmpty())
      <p style="color:var(--muted);">কোনো ডিসকাউন্ট এখন নেই — নতুন অফার খুব শীঘ্রই আসছে।</p>
    @else
      <div class="offers-grid">
        @foreach ($deals as $product)
          <div style="position:relative;">
            @php $off = round((1 - $product->price / max(1, (float) $product->old_price)) * 100); @endphp
            @if ($off > 0)<span class="deal-tag">-{{ $off }}%</span>@endif
            @include('partials.public.product-card', ['product' => $product])
          </div>
        @endforeach
      </div>
      @include('partials.pagination', ['paginator' => $deals])
    @endif

    @if ($featured->isNotEmpty())
      <h2 class="featured-head">Featured Picks</h2>
      <div class="offers-grid">
        @foreach ($featured as $product)
          @include('partials.public.product-card', ['product' => $product])
        @endforeach
      </div>
    @endif
  </main>
@endsection
