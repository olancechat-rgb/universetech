@extends('layouts.admin')
@section('title', ($page->exists ? 'Edit '.$page->title : 'New Page').' — Universe Tech Admin')

@section('content')
  <a class="back-link" href="{{ route('admin.pages') }}">
    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M15 5l-7 7 7 7"/></svg>
    Back to Pages
  </a>

  <div class="db-page-head">
    <div>
      <h1>{{ $page->exists ? 'Edit Page' : 'New Page' }}</h1>
      <p>@if ($page->exists){{ $page->title }} — live at /{{ $page->slug }} @else Create a storefront page @endif</p>
    </div>
    @if ($page->exists)<a class="btn btn-ghost btn-sm" href="{{ url($page->slug) }}" target="_blank">View on site ↗</a>@endif
  </div>

  <form method="post" action="{{ $page->exists ? route('admin.pages.update', $page) : route('admin.pages.store') }}">
    @csrf
    <div style="display:grid;grid-template-columns:2.2fr 1fr;gap:16px;align-items:start;">
      <div class="side-stack">
        <section class="db-panel">
          <div class="db-panel-head"><h2>Content</h2></div>
          <div class="db-panel-body" style="display:grid;gap:12px;">
            <label>Title *<input class="input" type="text" name="title" required maxlength="255" value="{{ old('title', $page->title) }}" style="margin-top:4px;"></label>
            <label>Slug {{ $page->exists ? '(immutable)' : '(blank = from title)' }}<input class="input" type="text" name="slug" maxlength="255" value="{{ old('slug', $page->slug) }}" placeholder="auto-generated from title" {{ $page->exists ? 'readonly' : '' }} style="margin-top:4px;"></label>
            <label>Body — HTML allowed (h2, p, ul, b)
              <textarea class="textarea" name="body" rows="20" required style="margin-top:4px;font-family:ui-monospace,monospace;font-size:12.5px;">{{ old('body', $page->body) }}</textarea>
            </label>
          </div>
        </section>
      </div>

      <div class="side-stack">
        <section class="db-panel">
          <div class="db-panel-head"><h2>Status</h2></div>
          <div class="db-panel-body" style="display:grid;gap:10px;">
            <label style="display:flex;gap:10px;align-items:center;font-size:14px;">
              <input type="checkbox" name="is_published" value="1" {{ old('is_published', $page->is_published) ? 'checked' : '' }} style="width:17px;height:17px;"> Published (visible)
            </label>
            <button class="btn btn-orange" type="submit">{{ $page->exists ? 'Save Page' : 'Create Page' }}</button>
          </div>
        </section>
        @if ($page->exists && $page->updatedBy)
          <section class="db-panel">
            <div class="db-panel-head"><h2>History</h2></div>
            <div class="db-panel-body">
              <ul class="info-list">
                <li><span class="k">Last edit</span><span class="v">{{ \App\Support\Clock::display($page->updated_at, 'd M Y, h:i A') }}</span></li>
                <li><span class="k">By</span><span class="v">{{ $page->updatedBy->name }}</span></li>
                <li><span class="k">Created</span><span class="v">{{ \App\Support\Clock::display($page->created_at, 'd M Y') }}</span></li>
              </ul>
            </div>
          </section>
        @endif
      </div>
    </div>
  </form>
@endsection
