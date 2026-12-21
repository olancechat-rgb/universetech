@extends('layouts.admin')
@section('title', 'Banners — Universe Tech Admin')

@push('styles')
<style>
    .banner-preview { display: flex; align-items: center; gap: 14px; border: 1px solid #e4e7ec; border-radius: 10px; padding: 12px; min-height: 64px; }
    .banner-preview .bp-text { min-width: 0; }
    .banner-preview .bp-title { font-size: 14px; font-weight: 800; }
    .banner-preview .bp-sub { font-size: 12.5px; color: #69707c; }
    .tone-hero { background: linear-gradient(120deg, #17355c, #1a6ee0); color: #fff; }
    .tone-strip { background: #fff5e8; }
</style>
@endpush

@section('content')
  <div class="db-page-head">
    <div>
      <h1>Banners</h1>
      <p>Home page hero, strip and sidebar promos</p>
    </div>
  </div>

  <div style="display:grid;grid-template-columns:360px 1fr;gap:16px;align-items:start;">
    <section class="db-panel">
      <div class="db-panel-head"><h2>New Banner</h2></div>
      <form class="db-panel-body" style="display:grid;gap:10px;" method="post" action="{{ route('admin.banners.store') }}">
        @csrf
        <label>Title <input class="input" type="text" name="title" required maxlength="70" placeholder="e.g. Build your dream PC" style="margin-top:4px;"></label>
        <label>Subtitle <input class="input" type="text" name="subtitle" maxlength="120" placeholder="e.g. Ryzen bundles from {{ \App\Support\Money::format(65000) }}" style="margin-top:4px;"></label>
        <label>Link URL <input class="input" type="text" name="link" required placeholder="/category/pc-builder" style="margin-top:4px;"></label>
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;">
          <label>Position
            <select class="select" name="position" style="margin-top:4px;">
              <option value="hero">Home hero</option>
              <option value="strip">Strip row</option>
              <option value="sidebar">Sidebar</option>
            </select>
          </label>
          <label>Tone
            <select class="select" name="tone" style="margin-top:4px;">
              <option value="default">Default</option>
              <option value="hero">Deep blue</option>
              <option value="promo">Orange promo</option>
            </select>
          </label>
        </div>
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;">
          <label>Sort order <input class="input" type="number" name="sort_order" value="0" style="margin-top:4px;"></label>
          <label>Active until <input class="input" type="date" name="expires_at" style="margin-top:4px;"></label>
        </div>
        <button class="btn btn-orange" type="submit">Create Banner</button>
      </form>
    </section>

    <section class="db-panel">
      <div class="db-table-wrap">
        <table class="db-table">
          <thead><tr><th>Banner</th><th>Link</th><th>Position</th><th>Sort</th><th>Window</th><th>Status</th><th></th></tr></thead>
          <tbody>
            @forelse ($banners as $banner)
              <tr>
                <td><div class="banner-preview {{ $banner->tone === 'hero' ? 'tone-hero' : ($banner->tone === 'strip' ? 'tone-strip' : '') }}">
                  <span class="bp-text"><span class="bp-title">{{ $banner->title }}</span>@if ($banner->subtitle)<br><span class="bp-sub">{{ $banner->subtitle }}</span>@endif</span>
                </div></td>
                <td><a href="{{ url($banner->link) }}" target="_blank" style="color:#1558b8;">{{ \Illuminate\Support\Str::limit($banner->link, 28) }}</a></td>
                <td><span class="pill muted">{{ $banner->position }}</span></td>
                <td>{{ $banner->sort_order }}</td>
                <td style="font-size:12.5px;">{{ ($banner->starts_at ? \App\Support\Clock::display($banner->starts_at, 'd M') : '∞') }} → {{ ($banner->expires_at ? \App\Support\Clock::display($banner->expires_at, 'd M y') : '∞') }}</td>
                <td><span class="pill {{ $banner->is_active ? 'success' : 'danger' }}">{{ $banner->is_active ? 'Live' : 'Hidden' }}</span></td>
                <td style="white-space:nowrap;">
                  <form method="post" action="{{ route('admin.banners.update', $banner) }}" style="display:inline;">
                    @csrf
                    <input type="hidden" name="title" value="{{ $banner->title }}">
                    <input type="hidden" name="link" value="{{ $banner->link }}">
                    <input type="hidden" name="subtitle" value="{{ $banner->subtitle }}">
                    <input type="hidden" name="sort_order" value="{{ $banner->sort_order }}">
                  </form>
                  <form method="post" action="{{ route('admin.banners.toggle', $banner) }}" style="display:inline;">
                    @csrf
                    <button class="btn btn-ghost btn-sm" type="submit">{{ $banner->is_active ? 'Hide' : 'Show' }}</button>
                  </form>
                  <form method="post" action="{{ route('admin.banners.destroy', $banner) }}" style="display:inline;" onsubmit="return confirm('Delete this banner?');">
                    @csrf
                    @method('DELETE')
                    <button class="btn btn-ghost btn-sm" type="submit" style="color:var(--red);">Del</button>
                  </form>
                </td>
              </tr>
            @empty
              <tr><td colspan="7" style="text-align:center;padding:34px;color:#69707c;">No banners yet.</td></tr>
            @endforelse
          </tbody>
        </table>
      </div>
    </section>
  </div>
@endsection
