@extends('layouts.public')

@section('title', $post->title.' | Universe Tech Blog')
@section('description', $post->excerpt ?? \Illuminate\Support\Str::limit(strip_tags($post->body), 160))

@push('styles')
<style>
    .post-wrap { max-width: 860px; }
    .post-head { margin: 6px 0 18px; }
    .post-head .cat { font-size: 12px; font-weight: 700; text-transform: uppercase; letter-spacing: .6px; color: var(--primary); }
    .post-head h1 { margin: 6px 0 8px; font-size: 28px; font-weight: 800; line-height: 1.3; }
    .post-head .meta { font-size: 13px; color: var(--muted); }
    .post-cover { height: 220px; border-radius: var(--radius-lg); display: flex; align-items: center; justify-content: center; margin-bottom: 20px; font-size: 56px; }
    .post-cover.hero { background: linear-gradient(120deg, #17355c, #1a6ee0); color: #fff; }
    .post-cover.promo { background: #fff5e8; }
    .post-cover.default { background: #f2f5f9; }
    .post-body { background: #fff; border: 1px solid var(--line); border-radius: var(--radius-lg); padding: 28px 32px; box-shadow: var(--shadow-sm); }
    .post-body h2 { font-size: 19px; font-weight: 800; margin: 26px 0 10px; }
    .post-body h2:first-child { margin-top: 0; }
    .post-body p { line-height: 1.75; margin: 0 0 14px; }
    .post-body ul { margin: 0 0 16px; padding-left: 22px; }
    .post-body li { line-height: 1.7; margin-bottom: 6px; }
    .post-share { display: flex; gap: 10px; align-items: center; margin-top: 22px; padding-top: 16px; border-top: 1px dashed var(--line); font-size: 13px; color: var(--muted); }
    .related-head { font-size: 18px; font-weight: 800; margin: 26px 0 12px; }
    .related-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 12px; }
    .related-card { background: #fff; border: 1px solid var(--line); border-radius: var(--radius); padding: 14px 16px; text-decoration: none; color: var(--text); }
    .related-card:hover { border-color: var(--primary); }
    .related-card .rc { font-size: 11px; font-weight: 700; text-transform: uppercase; color: var(--primary); }
    .related-card b { display: block; font-size: 13.5px; line-height: 1.45; margin-top: 4px; }
    @media (max-width: 700px) { .related-grid { grid-template-columns: 1fr; } }
</style>
@endpush

@section('content')
  <div class="container">
    <ol class="crumbs">
      <li><a href="{{ url('/') }}">Home</a></li>
      <li><a href="{{ route('public.blog') }}">Blog</a></li>
      <li class="current">{{ \Illuminate\Support\Str::limit($post->title, 30) }}</li>
    </ol>
  </div>

  <main class="container post-wrap">
    <div class="post-head">
      <span class="cat">{{ $post->category?->name ?? 'Post' }}</span>
      <h1>{{ $post->title }}</h1>
      <span class="meta">{{ $post->author?->name ?? 'Universe Tech Team' }} · {{ \App\Support\Clock::display($post->published_at, 'd F Y') }} · {{ max(1, (int) ceil(str_word_count(strip_tags($post->body)) / 200)) }} min read</span>
    </div>

    <div class="post-cover {{ $post->category?->slug === 'news' ? 'hero' : ($post->category?->slug === 'deals' ? 'promo' : 'default') }}">
      @if ($post->category?->slug === 'deals') 🏷️ @elseif ($post->category?->slug === 'news') 💻 @else 📖 @endif
    </div>

    <article class="post-body">
      {!! $post->body !!}
      <div class="post-share">
        <b style="color:var(--text);">Share:</b>
        <a href="https://www.facebook.com/sharer/sharer.php?u={{ urlencode(url()->current()) }}" target="_blank" rel="nofollow noopener" style="color:#1558b8;">Facebook</a> ·
        <a href="https://x.com/intent/tweet?text={{ urlencode($post->title) }}" target="_blank" rel="nofollow noopener" style="color:#1558b8;">X</a>
      </div>
    </article>

    @if ($related->isNotEmpty())
      <h2 class="related-head">আরও পড়ুন</h2>
      <div class="related-grid">
        @foreach ($related as $rel)
          <a class="related-card" href="{{ route('public.blog.show', $rel->slug) }}">
            <span class="rc">{{ $rel->category?->name ?? 'Post' }}</span>
            <b>{{ \Illuminate\Support\Str::limit($rel->title, 60) }}</b>
          </a>
        @endforeach
      </div>
    @endif
  </main>
@endsection
