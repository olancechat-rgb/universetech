@php
    /** Reusable horizontal product rail (home page sections). */
@endphp
<section class="container">
  <header class="sec-head">
    <h2 class="sec-title">{{ $title }}</h2>
    <a class="sec-link" href="{{ $link }}">View All →</a>
  </header>
  <div class="prow">
    <button class="prow-arrow prev" aria-label="Scroll left">
      <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"><path d="M15 5l-7 7 7 7"/></svg>
    </button>
    <div class="prow-track" id="{{ $id }}">
      @foreach ($products as $product)
        @include('partials.public.product-card', ['product' => $product])
      @endforeach
    </div>
    <button class="prow-arrow next" aria-label="Scroll right">
      <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"><path d="M9 5l7 7-7 7"/></svg>
    </button>
  </div>
</section>
