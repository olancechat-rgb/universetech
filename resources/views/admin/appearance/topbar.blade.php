@extends('layouts.admin')
@section('title', 'Top Bar & Announcement — Universe Tech Admin')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/appearance.css') }}">
@endpush

@section('content')
  <div class="db-page-head">
    <div>
      <h1>Top Bar &amp; Announcement Strip</h1>
      <p>Header &amp; Footer Management — the welcome line above the header, its links, hotline, and the notice strip under the hero slider</p>
    </div>
    <div style="display:flex;gap:8px;flex-wrap:wrap;">
      <a class="btn btn-ghost btn-sm" href="{{ route('admin.banners') }}">Banners</a>
      <a class="btn btn-orange btn-sm" href="{{ url('/') }}" target="_blank" rel="noopener">View Storefront ↗</a>
    </div>
  </div>

  @include('admin.appearance._nav')

  <form method="post" action="{{ route('admin.appearance.topbar.update') }}" class="ap-grid" autocomplete="off">
    @csrf

    <div class="ap-stack" style="gap:16px;">

      <section class="db-panel">
        <div class="db-panel-head"><h2>Top bar — welcome line, links &amp; hotline</h2></div>
        <div class="db-panel-body ap-stack">
          <label class="ap-field">
            <span class="ap-label">Top bar title (left side)</span>
            <input class="input" type="text" name="topbar_text" maxlength="200" value="{{ old('topbar_text', $values['topbar_text']) }}" placeholder="Welcome to Universe Tech — your universe of technology, since 2010">
            <div class="ap-tokens">
              <span class="ap-token">{hotline}</span><span class="ap-token">{site}</span><span class="ap-token">{email}</span>
            </div>
            <span class="ap-hint">The tokens are replaced automatically with the hotline number, site name and support email — e.g. “Hotline {hotline}”.</span>
          </label>

          <div class="ap-grid-3">
            <label class="ap-field">
              <span class="ap-label">Hotline number</span>
              <input class="input" type="text" name="hotline" maxlength="30" value="{{ old('hotline', $hotline) }}" placeholder="16793">
              <span class="ap-hint">Used in the top bar, footer, notice strip token and structured data.</span>
            </label>
            <label class="ap-field">
              <span class="ap-label">Hotline label</span>
              <input class="input" type="text" name="topbar_hotline_label" maxlength="30" value="{{ old('topbar_hotline_label', $values['topbar_hotline_label']) }}" placeholder="Hotline">
              <span class="ap-hint">Shown as “{label}: {number}”.</span>
            </label>
            <label class="ap-field">
              <span class="ap-label">Hotline hours</span>
              <input class="input" type="text" name="hotline_hours" maxlength="60" value="{{ old('hotline_hours', $values['hotline_hours']) }}" placeholder="9:00 AM – 9:00 PM">
              <span class="ap-hint">Shown in brackets in the footer contact list.</span>
            </label>
          </div>

          <div class="ap-field">
            <span class="ap-label">Top bar links (right side, before the hotline)</span>
            <div class="ap-rep" data-ap-rows="topbar">
              @foreach ($links as $i => $link)
                <div class="ap-row" data-ap-item>
                  <input class="input" type="text" name="topbar_links[{{ $i }}][label]" maxlength="40" value="{{ $link['label'] ?? '' }}" placeholder="Label — e.g. About">
                  <input class="input" type="text" name="topbar_links[{{ $i }}][url]" maxlength="255" value="{{ $link['url'] ?? '' }}" placeholder="URL — about, contact, https://…">
                  <button class="ap-remove" type="button" data-ap-remove title="Remove link" aria-label="Remove link">×</button>
                </div>
              @endforeach
            </div>
            <div style="margin-top:8px;">
              <button class="ap-add" type="button" data-ap-add="topbar" data-ap-target="[data-ap-rows='topbar']">＋ Add link</button>
            </div>
            <span class="ap-hint">Relative paths like <code>about</code> or <code>faq</code> become full links automatically; <code>https://…</code> links open as entered. Rows with an empty label are skipped.</span>
          </div>
        </div>
      </section>

      <section class="db-panel">
        <div class="db-panel-head"><h2>Announcement strip — under the hero slider</h2></div>
        <div class="db-panel-body ap-stack">
          <div style="display:flex;gap:22px;flex-wrap:wrap;">
            <label class="ap-check">
              <input type="checkbox" name="notice_enabled" value="1" @checked(old('notice_enabled', $values['notice_enabled']) === '1')>
              Show the announcement strip
            </label>
            <label class="ap-check">
              <input type="checkbox" name="notice_show_date" value="1" @checked(old('notice_show_date', $values['notice_show_date']) === '1')>
              Prefix today’s date (e.g. “Wednesday, 23 December: ”)
            </label>
          </div>
          <label class="ap-field">
            <span class="ap-label">Announcement text</span>
            <textarea class="input" name="notice_text" rows="3" maxlength="500" placeholder="All Universe Tech hubs are open today — Hotline {hotline} — 9:00 AM to 9:00 PM.">{{ old('notice_text', $values['notice_text']) }}</textarea>
            <div class="ap-tokens">
              <span class="ap-token">{hotline}</span><span class="ap-token">{site}</span><span class="ap-token">{email}</span>
            </div>
            <span class="ap-hint">Shown on the home page right below the slider (the yellow strip). Line breaks are kept. Leave the text empty or untick “Show” to remove the strip.</span>
          </label>
          <label class="ap-field" style="max-width:520px;">
            <span class="ap-label">Make the strip clickable (optional URL)</span>
            <input class="input" type="text" name="notice_link" maxlength="255" value="{{ old('notice_link', $values['notice_link']) }}" placeholder="offers or https://…">
            <span class="ap-hint">Leave empty for plain text.</span>
          </label>
        </div>
        <div class="db-panel-body ap-savebar">
          <span class="ap-hint" style="margin:0;">Applies to the top bar and notice strip on every storefront page.</span>
          <button class="btn btn-orange" type="submit">Save Top Bar &amp; Notice</button>
        </div>
      </section>
    </div>

    <div class="ap-stack" style="gap:16px;">
      <section class="db-panel">
        <div class="db-panel-head"><h2>Preview — live storefront pieces</h2></div>
        <div class="db-panel-body ap-stack">
          <div class="bn-preview-label">Top bar</div>
          <div style="background:#16202e;color:#dfe5ec;border-radius:10px;padding:10px 14px;font-size:12.5px;display:flex;justify-content:space-between;gap:10px;flex-wrap:wrap;">
            <span>{{ $values['topbar_text'] }}</span>
            <span style="white-space:nowrap;">
              @foreach ($links as $link)
                <span style="margin-right:8px;">{{ $link['label'] ?? '' }}</span>
              @endforeach
              @if ($hotline !== '')
                <span style="color:#f9ab00;font-weight:700;">{{ $values['topbar_hotline_label'] }}: {{ $hotline }}</span>
              @endif
            </span>
          </div>

          <div class="bn-preview-label" style="margin-top:6px;">Announcement strip</div>
          @if ($values['notice_enabled'] === '1' && trim($values['notice_text']) !== '')
            <div class="notice-inner" style="margin:0;">
              <svg class="notice-ico" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round"><circle cx="12" cy="12" r="9"/><path d="M12 7v6l4 2"/></svg>
              <span>@if ($values['notice_show_date'] === '1'){{ \App\Support\Clock::display(now(), 'l, d F') }}: @endif {{ \App\Support\SiteAppearance::replaceTokens($values['notice_text']) }}</span>
            </div>
          @else
            <div class="ap-note warn">The announcement strip is currently hidden — tick “Show the announcement strip” and add text.</div>
          @endif

          <div class="ap-note">💡 These texts also accept the tokens <span class="ap-token">{hotline}</span> <span class="ap-token">{site}</span>. The strip colour comes from the storefront theme (yellow notice bar).</div>
        </div>
      </section>
    </div>
  </form>
@endsection

@push('scripts')
<script src="{{ asset('js/appearance.js') }}" defer></script>
@endpush
