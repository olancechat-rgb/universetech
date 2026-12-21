@extends('layouts.public')

@section('title', ($title ?? $page->title).' | Universe Tech')
@section('description', $description ?? \Illuminate\Support\Str::limit(strip_tags($page->body), 160))

@push('styles')
<style>
    .cms-page { max-width: 860px; }
    .cms-page .cms-head { margin: 6px 0 18px; }
    .cms-page .cms-head h1 { margin: 0 0 6px; font-size: 28px; font-weight: 800; }
    .cms-page .cms-head .meta { font-size: 13px; color: var(--muted); }
    .cms-body { background: #fff; border: 1px solid var(--line); border-radius: var(--radius-lg); padding: 28px 32px; box-shadow: var(--shadow-sm); }
    .cms-body h2 { font-size: 19px; font-weight: 800; margin: 26px 0 10px; }
    .cms-body h2:first-child { margin-top: 0; }
    .cms-body p { line-height: 1.75; margin: 0 0 14px; color: var(--text); }
    .cms-body ul { margin: 0 0 16px; padding-left: 22px; }
    .cms-body li { line-height: 1.7; margin-bottom: 6px; }
    .cms-body b { font-weight: 700; }
</style>
@endpush

@section('content')
  <div class="container">
    <ol class="crumbs">
      <li><a href="{{ url('/') }}">Home</a></li>
      <li class="current">{{ $page->title }}</li>
    </ol>
  </div>

  <main class="container cms-page">
    <div class="cms-head">
      <h1>{{ $page->title }}</h1>
      <span class="meta">Universe Tech · সর্বশেষ হালনাগাদ {{ \App\Support\Clock::display($page->updated_at, 'd M Y') }}</span>
    </div>
    <article class="cms-body">
      {!! $page->body !!}
    </article>
  </main>
@endsection
