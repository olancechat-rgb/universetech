@extends('layouts.admin')
@section('title', ($post->exists ? 'Edit: '.$post->title : 'New Post').' — Universe Tech Admin')

@section('content')
  <a class="back-link" href="{{ route('admin.posts') }}">
    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M15 5l-7 7 7 7"/></svg>
    Back to Blog Posts
  </a>

  <div class="db-page-head">
    <div>
      <h1>{{ $post->exists ? 'Edit Post' : 'New Post' }}</h1>
      <p>@if ($post->exists){{ $post->title }} @else Write a news item, guide or deal roundup @endif</p>
    </div>
    @if ($post->exists && $post->is_published)<a class="btn btn-ghost btn-sm" href="{{ route('public.blog.show', $post->slug) }}" target="_blank">View on site ↗</a>@endif
  </div>

  <form method="post" action="{{ $post->exists ? route('admin.posts.update', $post) : route('admin.posts.store') }}">
    @csrf
    <div style="display:grid;grid-template-columns:2.2fr 1fr;gap:16px;align-items:start;">
      <div class="side-stack">
        <section class="db-panel">
          <div class="db-panel-head"><h2>Content</h2></div>
          <div class="db-panel-body" style="display:grid;gap:12px;">
            <label>Title *<input class="input" type="text" name="title" required maxlength="255" value="{{ old('title', $post->title) }}" style="margin-top:4px;"></label>
            <label>Excerpt (listing card)<textarea class="textarea" name="excerpt" rows="2" maxlength="500" style="margin-top:4px;">{{ old('excerpt', $post->excerpt) }}</textarea></label>
            <label>Body — HTML allowed
              <textarea class="textarea" name="body" rows="18" required style="margin-top:4px;font-family:ui-monospace,monospace;font-size:12.5px;">{{ old('body', $post->body) }}</textarea>
            </label>
          </div>
        </section>
      </div>

      <div class="side-stack">
        <section class="db-panel">
          <div class="db-panel-head"><h2>Publish</h2></div>
          <div class="db-panel-body" style="display:grid;gap:12px;">
            <label>Category *
              <select class="select" name="post_category_id" required style="margin-top:4px;">
                @foreach ($categories as $category)
                  <option value="{{ $category->id }}" {{ (int) old('post_category_id', $post->post_category_id) === $category->id ? 'selected' : '' }}>{{ $category->name }}</option>
                @endforeach
              </select>
            </label>
            <label>Slug {{ $post->exists ? '(immutable)' : '(blank = from title)' }}<input class="input" type="text" name="slug" maxlength="255" value="{{ old('slug', $post->slug) }}" placeholder="auto-generated from title" {{ $post->exists ? 'readonly' : '' }} style="margin-top:4px;"></label>
            <label>Publish date<input class="input" type="datetime-local" name="published_at" value="{{ old('published_at', \App\Support\Clock::display($post->published_at, 'Y-m-d\TH:i')) }}" style="margin-top:4px;"></label>
            <label style="display:flex;gap:10px;align-items:center;font-size:14px;">
              <input type="checkbox" name="is_published" value="1" {{ old('is_published', $post->is_published) ? 'checked' : '' }} style="width:17px;height:17px;"> Published (live on /blog)
            </label>
            <button class="btn btn-orange" type="submit">{{ $post->exists ? 'Save Post' : 'Create Post' }}</button>
          </div>
        </section>
      </div>
    </div>
  </form>
@endsection
