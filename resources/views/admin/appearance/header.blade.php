@extends('layouts.admin')
@section('title', 'Header & Logo — Universe Tech Admin')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/appearance.css') }}">
@endpush

@section('content')
  <div class="db-page-head">
    <div>
      <h1>Header &amp; Logo</h1>
      <p>Header &amp; Footer Management — logo upload, brand name, tagline and the header search bar</p>
    </div>
    <div style="display:flex;gap:8px;flex-wrap:wrap;">
      <a class="btn btn-ghost btn-sm" href="{{ route('admin.banners') }}">Banners</a>
      <a class="btn btn-orange btn-sm" href="{{ url('/') }}" target="_blank" rel="noopener">View Storefront ↗</a>
    </div>
  </div>

  @include('admin.appearance._nav')

  <form method="post" action="{{ route('admin.appearance.header.update') }}" enctype="multipart/form-data" class="ap-grid" autocomplete="off">
    @csrf

    <section class="db-panel">
      <div class="db-panel-head"><h2>Brand name &amp; header text</h2></div>
      <div class="db-panel-body ap-stack">
        <div class="ap-grid-2">
          <label class="ap-field">
            <span class="ap-label">Brand name — first part</span>
            <input class="input" type="text" name="header_brand_prefix" maxlength="30" value="{{ old('header_brand_prefix', $values['header_brand_prefix']) }}" placeholder="Universe">
          </label>
          <label class="ap-field">
            <span class="ap-label">Highlighted part (bold orange)</span>
            <input class="input" type="text" name="header_brand_suffix" maxlength="30" value="{{ old('header_brand_suffix', $values['header_brand_suffix']) }}" placeholder="TECH">
          </label>
        </div>
        <span class="ap-hint">Shown beside the logo in the header and footer — the original reads “Universe<b>TECH</b>”. Leave both empty to show the logo only.</span>

        <label class="ap-field">
          <span class="ap-label">Header tagline / description</span>
          <input class="input" type="text" name="header_tagline" maxlength="120" value="{{ old('header_tagline', $values['header_tagline']) }}" placeholder="e.g. Bangladesh's tech mega-store — since 2010">
          <span class="ap-hint">Small line under the brand name (optional — leave empty to hide it and keep the compact logo).</span>
        </label>

        <div class="ap-grid-2">
          <label class="ap-field">
            <span class="ap-label">Search box placeholder</span>
            <input class="input" type="text" name="header_search_placeholder" maxlength="80" value="{{ old('header_search_placeholder', $values['header_search_placeholder']) }}" placeholder="Search entire store...">
          </label>
          <label class="ap-field">
            <span class="ap-label">PC Builder button label</span>
            <input class="input" type="text" name="header_pc_label" maxlength="30" value="{{ old('header_pc_label', $values['header_pc_label']) }}" placeholder="PC Builder">
          </label>
        </div>
      </div>
      <div class="db-panel-body ap-savebar">
        <span class="ap-hint" style="margin:0;">Saves to the live storefront immediately.</span>
        <button class="btn btn-orange" type="submit">Save Header</button>
      </div>
    </section>

    <section class="db-panel">
      <div class="db-panel-head"><h2>Logo</h2></div>
      <div class="db-panel-body ap-stack">
        <div class="ap-asset">
          <div class="ap-asset-preview dark">
            <img data-ap-pv-img="logo" src="{{ $logoUrl ?? asset('assets/logo.svg') }}" alt="Header logo preview">
          </div>
          <div class="ap-asset-meta">
            <code>{{ $values['header_logo'] !== '' ? $values['header_logo'] : 'bundled asset · assets/logo.svg' }}</code>
            <input class="ap-file" type="file" name="logo" accept="image/png,image/jpeg,image/webp,image/svg+xml" data-ap-preview="logo">
            @if ($logoUrl)
              <label class="ap-check"><input type="checkbox" name="remove_logo" value="1"> Remove the uploaded logo — go back to the bundled one</label>
            @endif
            <span class="ap-hint">PNG, JPG, WebP or SVG up to 2 MB. A square mark around 96×96 px looks best — the header shows it 46 px tall and the footer 42 px tall. Wide wordmark logos are scaled to fit without stretching.</span>
          </div>
        </div>
        <div class="ap-note">💡 The same logo + brand name appear in the header, the footer brand block and the Organization SEO schema (structured data).</div>
      </div>
    </section>
  </form>
@endsection

@push('scripts')
<script src="{{ asset('js/appearance.js') }}" defer></script>
@endpush
