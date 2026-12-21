@extends('layouts.dashboard', ['dashSection' => 'account'])
@section('title', 'My Reviews — Universe Tech')

@push('styles')
<style>
    /* ---- page-specific: my reviews ---- */
    .rev-grid { display: grid; grid-template-columns: repeat(2, 1fr); gap: 16px; }
    .rev-card { background: #fff; border: 1px solid #d9dde2; border-radius: 9px; display: flex; gap: 14px; padding: 16px; box-shadow: 0 1px 2px rgba(15,25,40,.07); }
    .rev-card .rev-media { flex: 0 0 118px; }
    .rev-card .rev-media img { width: 118px; height: 100px; object-fit: cover; border-radius: 8px; border: 1px solid #eef0f3; display: block; }
    .rev-body { flex: 1; min-width: 0; display: flex; flex-direction: column; gap: 6px; }
    .rev-top { display: flex; align-items: center; justify-content: space-between; gap: 10px; flex-wrap: wrap; }
    .rev-prod { font-size: 14.5px; font-weight: 700; margin: 0; }
    .rev-prod a { color: #232a33; text-decoration: none; }
    .rev-prod a:hover { color: #1b3a57; }
    .stars { color: #f9ab00; letter-spacing: 2.5px; font-size: 15px; line-height: 1; }
    .stars .off { color: #d5d9df; }
    .rev-sub { font-size: 12px; color: #9aa1ac; }
    .rev-title { font-size: 14.5px; font-weight: 700; margin: 4px 0 0; }
    .rev-text { font-size: 13.5px; color: #454c56; margin: 0; line-height: 1.55; }
    .rev-actions { display: flex; gap: 8px; margin-top: auto; padding-top: 8px; }
    .votes { margin-left: auto; font-size: 12px; color: #69707c; align-self: center; }
    @media (max-width: 992px) { .rev-grid { grid-template-columns: 1fr; } }
    @media (max-width: 576px) { .rev-card { flex-direction: column; } .rev-card .rev-media img { width: 100%; height: 120px; } }
</style>
@endpush

@section('content')
  <div class="db-page-head">
    <div>
      <h1>My Reviews</h1>
      <p>Your product reviews and their moderation status</p>
    </div>
    <a class="btn btn-ghost btn-sm" href="{{ route('public.category.show', 'laptop') }}">Review More Products →</a>
  </div>

  <div class="stat-grid">
    <div class="stat-card"><span class="stat-ico blue">✎</span><span><span class="stat-value">{{ $written }}</span><br><span class="stat-label">Reviews written</span></span></div>
    <div class="stat-card"><span class="stat-ico green">✓</span><span><span class="stat-value">{{ $approved }}</span><br><span class="stat-label">Approved &amp; published</span></span></div>
    <div class="stat-card"><span class="stat-ico orange">⏳</span><span><span class="stat-value">{{ $pending }}</span><br><span class="stat-label">Pending moderation</span></span></div>
    <div class="stat-card"><span class="stat-ico red">★</span><span><span class="stat-value">{{ $avg ?: '—' }}</span><br><span class="stat-label">Average rating given</span></span></div>
  </div>

  @if ($reviews->isEmpty())
    <section class="db-panel">
      <div class="db-panel-body" style="text-align:center;padding:42px 20px;">
        <div style="font-size:36px;margin-bottom:10px;">★</div>
        <p style="margin:0;font-weight:700;font-size:15px;">No reviews yet</p>
        <p style="color:#69707c;font-size:13.5px;margin:6px 0 14px;">Share your experience — every approved review earns reward points.</p>
        <a class="btn btn-orange" href="{{ route('public.category.show', 'laptop') }}">Find a Product to Review</a>
      </div>
    </section>
  @else
    <div class="rev-grid">
      @foreach ($reviews as $review)
        @php $product = $review->product; @endphp
        <article class="rev-card">
          <div class="rev-media">
            @if ($product)
              <a href="{{ route('public.product.show', $product->slug) }}">
                @if ($product->imageUrl('thumb'))
                  <img src="{{ $product->imageUrl('thumb') }}" alt="{{ $product->coverImage?->alt ?: $product->name }}" loading="lazy">
                @else
                <img data-ph="{{ $product->name }}" data-tone="{{ \App\Support\ProductCard::tone($product) }}" data-mode="{{ \App\Support\ProductCard::mode($product) }}" alt="{{ $product->name }}">
                @endif
              </a>
            @endif
          </div>
          <div class="rev-body">
            <div class="rev-top">
              <div class="stars" aria-label="{{ $review->rating }} out of 5">
                @for ($i = 1; $i <= 5; $i++)<span class="{{ $i > $review->rating ? 'off' : '' }}">★</span>@endfor
              </div>
              @if ($review->status === 'approved')
                <span class="pill success">Published</span>
              @elseif ($review->status === 'pending')
                <span class="pill pending">Pending review</span>
              @else
                <span class="pill danger">{{ ucfirst($review->status) }}</span>
              @endif
            </div>
            <div class="rev-sub">
              @if ($product)<a href="{{ route('public.product.show', $product->slug) }}" class="rev-prod" style="display:block;">{{ $product->name }}</a>@endif
              Written {{ \App\Support\Clock::display($review->created_at, 'd M Y') }} · {{ $review->helpful_count }} people found this helpful
            </div>
            @if ($review->title)<p class="rev-title">{{ $review->title }}</p>@endif
            <p class="rev-text">{{ \Illuminate\Support\Str::limit($review->body, 220) }}</p>
          </div>
        </article>
      @endforeach
    </div>

    @include('partials.pagination', ['paginator' => $reviews])
  @endif
@endsection
