@extends('layouts.public')

@section('title', 'Blog | Universe Tech')
@section('description', 'Tech news, buying guides and deal roundups from the Universe Tech team — laptops, PCs, components and gadgets in Bangladesh.')

@push('styles')
<style>
    .blog-head { display: flex; align-items: baseline; gap: 14px; flex-wrap: wrap; margin: 4px 0 16px; }
    .blog-head h1 { margin: 0; font-size: 26px; font-weight: 800; }
    .blog-cats { display: flex; gap: 8px; flex-wrap: wrap; margin-bottom: 18px; }
    .blog-cat-chip { display: inline-flex; align-items: center; gap: 6px; padding: 7px 14px; border-radius: 999px; background: #fff; border: 1px solid var(--line); font-size: 13px; font-weight: 600; text-decoration: none; color: var(--text); }
    .blog-cat-chip:hover { border-color: var(--primary); }
    .blog-cat-chip.active { background: var(--primary); border-color: var(--primary); color: #fff; }
    .blog-cat-chip .n { font-size: 11.5px; color: var(--muted); }
    .blog-cat-chip.active .n { color: #dbe7fb; }
    .blog-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 16px; }
    .blog-card { background: #fff; border: 1px solid var(--line); border-radius: var(--radius-lg); overflow: hidden; display: flex; flex-direction: column; text-decoration: none; color: var(--text); transition: box-shadow .15s, transform .15s; }
    .blog-card:hover { box-shadow: var(--shadow-md); transform: translateY(-2px); }
    .blog-card .cover { height: 150px; display: flex; align-items: center; justify-content: center; font-size: 40px; }
    .blog-card .cover.hero { background: linear-gradient(120deg, #17355c, #1a6ee0); color: #fff; font-size: 22px; font-weight: 800; }
    .blog-card .cover.promo { background: #fff5e8; }
    .blog-card .cover.default { background: #f2f5f9; }
    .blog-card .cover h3 { margin: 0; padding: 0 18px; text-align: center; font-size: 15px; line-height: 1.5; }
    .blog-card .body { padding: 16px 18px 18px; display: flex; flex-direction: column; gap: 8px; flex: 1; }
    .blog-card .cat { font-size: 11.5px; font-weight: 700; text-transform: uppercase; letter-spacing: .6px; color: var(--primary); }
    .blog-card h2 { margin: 0; font-size: 15.5px; font-weight: 700; line-height: 1.45; }
    .blog-card .excerpt { font-size: 13px; color: var(--muted); line-height: 1.6; margin: 0; }
    .blog-card .meta { margin-top: auto; font-size: 12px; color: var(--muted); border-top: 1px dashed var(--line); padding-top: 10px; }
    @media (max-width: 900px) { .blog-grid { grid-template-columns: repeat(2, 1fr); } }
    @media (max-width: 620px) { .blog-grid { grid-template-columns: 1fr; } }
</style>
@endpush

@section('content')
  <div class="container">
    <ol class="crumbs">
      <li><a href="{{ url('/') }}">Home</a></li>
      <li class="current">Blog</li>
    </ol>
  </div>

  <main class="container">
    <div class="blog-head">
      <h1>Blog</h1>
      <span class="count" style="color:var(--muted);font-size:14px;">টেক নিউজ, গাইড আর ডিল</span>
    </div>

    <div class="blog-cats">
      <a class="blog-cat-chip {{ $activeCategory ? '' : 'active' }}" href="{{ route('public.blog') }}">All</a>
      @foreach ($categories as $category)
        <a class="blog-cat-chip {{ $activeCategory === $category->slug ? 'active' : '' }}" href="{{ route('public.blog', ['category' => $category->slug]) }}">
          {{ $category->name }} <span class="n">{{ $category->posts_count }}</span>
        </a>
      @endforeach
    </div>

    @if ($posts->isEmpty())
      <p style="color:var(--muted);">No posts published yet — check back soon.</p>
    @else
    @php $items = $posts->items(); @endphp
    <div class="blog-grid">
      @foreach ($items as $post)
        <a class="blog-card" href="{{ route('public.blog.show', $post->slug) }}">
          <div class="cover {{ $post->category?->slug === 'news' ? 'hero' : ($post->category?->slug === 'deals' ? 'promo' : 'default') }}">
            @if ($post->category?->slug === 'news')
              <h3>{{ \Illuminate\Support\Str::limit($post->title, 48) }}</h3>
            @elseif ($post->category?->slug === 'deals')
              🏷️
            @else
              📖
            @endif
          </div>
          <div class="body">
            <span class="cat">{{ $post->category?->name ?? 'Post' }}</span>
            <h2>{{ $post->title }}</h2>
            <p class="excerpt">{{ \Illuminate\Support\Str::limit($post->excerpt ?? strip_tags($post->body), 110) }}</p>
            <span class="meta">{{ $post->author?->name ?? 'Universe Tech' }} · {{ \App\Support\Clock::display($post->published_at, 'd M Y') }}</span>
          </div>
        </a>
      @endforeach
    </div>
    @endif

    @include('partials.pagination', ['paginator' => $posts])
  </main>
@endsection
