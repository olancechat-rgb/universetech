@extends('layouts.admin')
@section('title', 'Review Moderation — Universe Tech Admin')

@section('content')
  <div class="db-page-head">
    <div>
      <h1>Review Moderation</h1>
      <p>Approve to publish — approved reviews earn the customer 10 reward points</p>
    </div>
  </div>

  <section class="db-panel">
    <div class="db-tabs">
      @foreach (['pending' => 'Pending', 'approved' => 'Approved', 'rejected' => 'Rejected', 'all' => 'All'] as $key => $label)
        <a class="{{ $status === $key ? 'active' : '' }}" href="{{ route('admin.reviews', ['status' => $key]) }}">{{ $label }} @if ($key !== 'all' && ($counts[$key] ?? 0) > 0)<span class="badge-count">{{ $counts[$key] }}</span>@endif</a>
      @endforeach
    </div>

    @forelse ($reviews as $review)
      <div style="padding:16px 18px;border-bottom:1px solid #eef0f3;display:grid;grid-template-columns:150px 1fr;gap:14px;">
        <div>
          @if ($review->product)
            @if ($review->product->imageUrl('thumb'))
              <img src="{{ $review->product->imageUrl('thumb') }}" alt="" loading="lazy" style="border-radius:8px;border:1px solid #eef0f3;width:100%;aspect-ratio:4/3;object-fit:cover;">
            @else
            <img data-ph="{{ $review->product->name }}" data-tone="{{ \App\Support\ProductCard::tone($review->product) }}" data-mode="{{ \App\Support\ProductCard::mode($review->product) }}" data-w="150" data-h="110" alt="" style="border-radius:8px;border:1px solid #eef0f3;width:100%;">
            @endif
            <a href="{{ route('public.product.show', $review->product->slug) }}" style="font-size:12.5px;font-weight:600;margin-top:6px;display:block;color:var(--text);text-decoration:none;">{{ \Illuminate\Support\Str::limit($review->product->name, 30) }}</a>
          @endif
        </div>
        <div style="min-width:0;">
          <div style="display:flex;gap:10px;align-items:center;flex-wrap:wrap;margin-bottom:4px;">
            <span class="stars" style="color:#f9ab00;">{{ str_repeat('★', $review->rating) }}<span style="color:#d5d9df;">{{ str_repeat('★', 5 - $review->rating) }}</span></span>
            <span class="pill {{ $review->status === 'approved' ? 'success' : ($review->status === 'pending' ? 'pending' : 'danger') }}">{{ ucfirst($review->status) }}</span>
            <span style="font-size:12.5px;color:#69707c;">by {{ $review->user?->name ?? 'deleted user' }} · {{ \App\Support\Clock::display($review->created_at, 'd M Y') }}</span>
          </div>
          @if ($review->title)<b style="font-size:14.5px;">{{ $review->title }}</b>@endif
          <p style="margin:4px 0 10px;font-size:13.5px;color:#454c56;line-height:1.55;">{{ \Illuminate\Support\Str::limit($review->body, 400) }}</p>
          <div style="display:flex;gap:8px;flex-wrap:wrap;">
            @if ($review->status !== 'approved')
              <form method="post" action="{{ route('admin.reviews.approve', $review) }}">
                @csrf
                <button class="btn btn-sm btn-orange" type="submit">✓ Approve &amp; Publish</button>
              </form>
            @endif
            @if ($review->status !== 'rejected')
              <form method="post" action="{{ route('admin.reviews.reject', $review) }}">
                @csrf
                <button class="btn btn-sm btn-ghost" type="submit">Reject</button>
              </form>
            @endif
            <form method="post" action="{{ route('admin.reviews.destroy', $review) }}" onsubmit="return confirm('Permanently delete this review?');">
              @csrf
              @method('DELETE')
              <button class="btn btn-sm btn-ghost" type="submit" style="color:var(--red);">Delete</button>
            </form>
          </div>
        </div>
      </div>
    @empty
      <div class="db-panel-body" style="text-align:center;padding:42px 20px;">
        <div style="font-size:34px;margin-bottom:8px;">✓</div>
        <p style="margin:0;font-weight:700;">No {{ $status === 'all' ? '' : $status }} reviews</p>
        <p style="color:#69707c;font-size:13.5px;margin:4px 0 0;">@if ($status === 'pending') The moderation queue is empty. @else Nothing here. @endif</p>
      </div>
    @endforelse

    @include('partials.pagination', ['paginator' => $reviews])
  </section>
@endsection
