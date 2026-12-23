@extends('layouts.admin')
@section('title', 'Footer & Links — Universe Tech Admin')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/appearance.css') }}">
@endpush

@section('content')
  <div class="db-page-head">
    <div>
      <h1>Footer &amp; Links</h1>
      <p>Header &amp; Footer Management — about text, link columns, branch cards and the copyright line</p>
    </div>
    <div style="display:flex;gap:8px;flex-wrap:wrap;">
      <a class="btn btn-ghost btn-sm" href="{{ route('admin.banners') }}">Banners</a>
      <a class="btn btn-orange btn-sm" href="{{ url('/') }}" target="_blank" rel="noopener">View Storefront ↗</a>
    </div>
  </div>

  @include('admin.appearance._nav')

  <form method="post" action="{{ route('admin.appearance.footer.update') }}" class="ap-grid" autocomplete="off">
    @csrf

    <div class="ap-stack" style="gap:16px;">

      <section class="db-panel">
        <div class="db-panel-head"><h2>About text &amp; copyright</h2></div>
        <div class="db-panel-body ap-stack">
          <label class="ap-field">
            <span class="ap-label">Footer about / description</span>
            <textarea class="input" name="footer_about" rows="3" maxlength="500" placeholder="Short paragraph about the business">{{ old('footer_about', $values['footer_about']) }}</textarea>
            <span class="ap-hint">The paragraph under the logo in the footer’s first column.</span>
          </label>
          <label class="ap-field">
            <span class="ap-label">Copyright line</span>
            <input class="input" type="text" name="footer_copyright" maxlength="200" value="{{ old('footer_copyright', $values['footer_copyright']) }}" placeholder="© {year} {site}. All rights reserved.">
            <div class="ap-tokens">
              <span class="ap-token">{year}</span><span class="ap-token">{site}</span><span class="ap-token">{hotline}</span><span class="ap-token">{email}</span>
            </div>
            <span class="ap-hint">Bottom bar of the footer. <span class="ap-token">{year}</span> always shows the current year, <span class="ap-token">{site}</span> the site name.</span>
          </label>
        </div>
      </section>

      <section class="db-panel">
        <div class="db-panel-head"><h2>Our Branches</h2></div>
        <div class="db-panel-body ap-stack">
          <label class="ap-field" style="max-width:340px;">
            <span class="ap-label">Branches column title</span>
            <input class="input" type="text" name="footer_branches_title" maxlength="40" value="{{ old('footer_branches_title', $values['footer_branches_title']) }}" placeholder="Our Branches">
          </label>

          <div class="ap-field">
            <span class="ap-label">Branch cards</span>
            <div class="ap-rep">
              @foreach ($branches as $i => $branch)
                <div class="ap-row" data-ap-item>
                  <input class="input" type="text" name="footer_branches[{{ $i }}][name]" maxlength="60" value="{{ $branch['name'] ?? '' }}" placeholder="Branch name — e.g. Dhaka (Head Office)">
                  <input class="input" type="text" name="footer_branches[{{ $i }}][address]" maxlength="160" value="{{ $branch['address'] ?? '' }}" placeholder="Address">
                  <input class="input" type="text" name="footer_branches[{{ $i }}][phone]" maxlength="40" value="{{ $branch['phone'] ?? '' }}" placeholder="Phone" style="flex:0 0 150px;">
                  <button class="ap-remove" type="button" data-ap-remove title="Remove branch" aria-label="Remove branch">×</button>
                </div>
              @endforeach
            </div>
            <div style="margin-top:8px;">
              <button class="ap-add" type="button" data-ap-add="branch">＋ Add branch</button>
            </div>
            <span class="ap-hint">Each card shows the bold branch name, then “address · phone”. Use the real branch list — it is the storefront’s “Our Branches” column.</span>
          </div>
        </div>
      </section>

      <section class="db-panel">
        <div class="db-panel-head"><h2>Footer link columns</h2></div>
        <div class="db-panel-body ap-stack">
          <div class="ap-rep" data-ap-cols>
            @foreach ($columns as $ci => $col)
              <div class="ap-col" data-ap-item data-ap-col>
                <div class="ap-col-head">
                  <input class="input" type="text" name="footer_columns[{{ $ci }}][title]" maxlength="40" value="{{ $col['title'] ?? '' }}" placeholder="Column title — e.g. Information">
                  <button class="ap-remove" type="button" data-ap-remove title="Remove column" aria-label="Remove column">×</button>
                </div>
                <div class="ap-links" data-ap-links>
                  @foreach (($col['links'] ?? []) as $li => $link)
                    <div class="ap-row" data-ap-item>
                      <input class="input" type="text" name="footer_columns[{{ $ci }}][links][{{ $li }}][label]" maxlength="60" value="{{ $link['label'] ?? '' }}" placeholder="Link label">
                      <input class="input" type="text" name="footer_columns[{{ $ci }}][links][{{ $li }}][url]" maxlength="255" value="{{ $link['url'] ?? '' }}" placeholder="URL">
                      <button class="ap-remove" type="button" data-ap-remove title="Remove link" aria-label="Remove link">×</button>
                    </div>
                  @endforeach
                </div>
                <div><button class="ap-add" type="button" data-ap-add="link">＋ Add link</button></div>
              </div>
            @endforeach
          </div>
          <div>
            <button class="ap-add" type="button" data-ap-add="col">＋ Add column</button>
          </div>
          <span class="ap-hint">Up to 6 columns and 12 links per column. Relative URLs like <code>about</code>, <code>account/orders</code> or <code>faq</code> become full storefront links; <code>https://…</code> is used as entered. Empty rows are skipped on save.</span>
        </div>
        <div class="db-panel-body ap-savebar">
          <span class="ap-hint" style="margin:0;">The footer (about, branches, columns, copyright) updates on the whole storefront.</span>
          <button class="btn btn-orange" type="submit">Save Footer</button>
        </div>
      </section>
    </div>

    <div class="ap-stack" style="gap:16px;">
      <section class="db-panel">
        <div class="db-panel-head"><h2>What updates in the footer</h2></div>
        <div class="db-panel-body ap-stack">
          <div class="ap-note">📞 <b>Contact block</b> — hotline + hours and support email are pulled from <a href="{{ route('admin.appearance.topbar') }}">Top Bar &amp; Notice</a> and <a href="{{ route('admin.settings') }}">Settings → General</a> (site name, support email).</div>
          <div class="ap-note">🔗 <b>Logo &amp; brand</b> come from <a href="{{ route('admin.appearance.header') }}">Header &amp; Logo</a>.</div>
          <div class="ap-note">🌐 <b>Social icons &amp; payment logos</b> are managed on <a href="{{ route('admin.appearance.social') }}">Social &amp; Payments</a>.</div>
          <div class="ap-note">🧭 The footer sits after the 4-column grid: about column + your custom columns + the branches column, then the bottom bar with the copyright and payment badges.</div>
        </div>
      </section>
    </div>
  </form>
@endsection

@push('scripts')
<script src="{{ asset('js/appearance.js') }}" defer></script>
@endpush
