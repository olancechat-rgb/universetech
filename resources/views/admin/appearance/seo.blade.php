@extends('layouts.admin')
@section('title', 'SEO & Favicon — Universe Tech Admin')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/appearance.css') }}">
@endpush

@section('content')
  <div class="db-page-head">
    <div>
      <h1>SEO &amp; Favicon</h1>
      <p>Header &amp; Footer Management — favicon upload, default meta tags, Open Graph / Twitter cards, verification codes, analytics and custom head code</p>
    </div>
    <div style="display:flex;gap:8px;flex-wrap:wrap;">
      <a class="btn btn-ghost btn-sm" href="{{ route('admin.banners') }}">Banners</a>
      <a class="btn btn-orange btn-sm" href="{{ $homeUrl }}" target="_blank" rel="noopener">View Storefront ↗</a>
    </div>
  </div>

  @include('admin.appearance._nav')

  <form method="post" action="{{ route('admin.appearance.seo.update') }}" enctype="multipart/form-data" class="ap-grid" autocomplete="off"
        data-seo-form
        data-default-title="{{ $values['seo_meta_title'] }}"
        data-default-desc="{{ $values['seo_meta_description'] }}"
        data-url="{{ $homeUrl }}">
    @csrf

    <div class="ap-stack" style="gap:16px;">

      {{-- ---------------- meta basics ---------------- --}}
      <section class="db-panel">
        <div class="db-panel-head"><h2>Meta tags — defaults for every page</h2></div>
        <div class="db-panel-body ap-stack">
          <label class="ap-field">
            <span class="ap-label">Meta title (default)</span>
            <input class="input" type="text" name="seo_meta_title" maxlength="100" value="{{ old('seo_meta_title', $values['seo_meta_title']) }}" placeholder="Universe Tech — Computers, Laptops & Gadgets in Bangladesh">
            <span class="ap-hint">Used on the home page and any page that does not set its own title. ~50–60 characters shows fully in Google.</span>
          </label>
          <label class="ap-field">
            <span class="ap-label">Meta description (default)</span>
            <textarea class="input" name="seo_meta_description" rows="3" maxlength="320" placeholder="Short selling description of the store…">{{ old('seo_meta_description', $values['seo_meta_description']) }}</textarea>
            <span class="ap-hint">~120–160 characters. Product, category, blog and CMS pages keep their own description; this one covers the rest.</span>
          </label>
          <label class="ap-field">
            <span class="ap-label">Meta keywords</span>
            <textarea class="input" name="seo_meta_keywords" rows="2" maxlength="500" placeholder="comma, separated, keywords">{{ old('seo_meta_keywords', $values['seo_meta_keywords']) }}</textarea>
            <span class="ap-hint">Comma separated. Applied to every page that does not define its own keywords.</span>
          </label>
          <div class="ap-grid-2">
            <label class="ap-field">
              <span class="ap-label">Author</span>
              <input class="input" type="text" name="seo_meta_author" maxlength="80" value="{{ old('seo_meta_author', $values['seo_meta_author']) }}" placeholder="Universe Tech">
            </label>
            <label class="ap-field">
              <span class="ap-label">Robots directive (default)</span>
              <select class="select" name="seo_robots">
                @foreach ($robotsOptions as $key => $label)
                  <option value="{{ $key }}" @selected(old('seo_robots', $values['seo_robots']) === $key)>{{ $label }}</option>
                @endforeach
              </select>
            </label>
          </div>
        </div>
      </section>

      {{-- ---------------- social sharing ---------------- --}}
      <section class="db-panel">
        <div class="db-panel-head"><h2>Social sharing — Open Graph &amp; Twitter / X card</h2></div>
        <div class="db-panel-body ap-stack">
          <div class="ap-field">
            <span class="ap-label">Default share image (Open Graph / Twitter image)</span>
            <div class="ap-asset">
              <div class="ap-asset-preview wide" style="background:#eef2f7;">
                <img data-ap-pv-img="og" src="{{ $ogImageUrl ?? '' }}" alt="" class="{{ $ogImageUrl ? '' : 'bn-hidden' }}">
                <span class="ap-asset-empty {{ $ogImageUrl ? 'bn-hidden' : '' }}" data-ap-pv-empty="og">No share image</span>
              </div>
              <div class="ap-asset-meta">
                <code>{{ $values['seo_og_image'] !== '' ? $values['seo_og_image'] : 'no image uploaded' }}</code>
                <input class="ap-file" type="file" name="og_image" accept="image/jpeg,image/png,image/webp" data-ap-preview="og">
                @if ($ogImageUrl)
                  <label class="ap-check"><input type="checkbox" name="remove_og_image" value="1"> Remove the share image</label>
                @endif
                <span class="ap-hint">JPG, PNG or WebP up to 3 MB. <b>1200×630 px</b> is the standard for Facebook, WhatsApp, LinkedIn and X previews. Pages can still supply their own image (e.g. product photos).</span>
              </div>
            </div>
          </div>
          <div class="ap-grid-2">
            <label class="ap-field">
              <span class="ap-label">OG locale</span>
              <input class="input" type="text" name="seo_og_locale" maxlength="20" value="{{ old('seo_og_locale', $values['seo_og_locale']) }}" placeholder="en_US">
            </label>
            <label class="ap-field">
              <span class="ap-label">Twitter / X @site handle</span>
              <input class="input" type="text" name="seo_twitter_site" maxlength="50" value="{{ old('seo_twitter_site', $values['seo_twitter_site']) }}" placeholder="@universetech">
            </label>
          </div>
          <label class="ap-field" style="max-width:520px;">
            <span class="ap-label">Twitter card type</span>
            <select class="select" name="seo_twitter_card">
              @foreach ($twitterCards as $key => $label)
                <option value="{{ $key }}" @selected(old('seo_twitter_card', $values['seo_twitter_card']) === $key)>{{ $label }}</option>
              @endforeach
            </select>
          </label>
        </div>
      </section>

      {{-- ---------------- verification ---------------- --}}
      <section class="db-panel">
        <div class="db-panel-head"><h2>Search engine &amp; domain verification</h2></div>
        <div class="db-panel-body ap-stack">
          <div class="ap-grid-2">
            <label class="ap-field">
              <span class="ap-label">Google Search Console</span>
              <input class="input" type="text" name="seo_google_verification" maxlength="200" value="{{ old('seo_google_verification', $values['seo_google_verification']) }}" placeholder="google-site-verification content value">
              <span class="ap-hint">Only the <code>content</code> value — we output the meta tag.</span>
            </label>
            <label class="ap-field">
              <span class="ap-label">Bing Webmaster Tools</span>
              <input class="input" type="text" name="seo_bing_verification" maxlength="200" value="{{ old('seo_bing_verification', $values['seo_bing_verification']) }}" placeholder="msvalidate.01 content value">
            </label>
            <label class="ap-field">
              <span class="ap-label">Yandex Webmaster</span>
              <input class="input" type="text" name="seo_yandex_verification" maxlength="200" value="{{ old('seo_yandex_verification', $values['seo_yandex_verification']) }}" placeholder="yandex-verification content value">
            </label>
            <label class="ap-field">
              <span class="ap-label">Meta domain verification (Facebook)</span>
              <input class="input" type="text" name="seo_facebook_verification" maxlength="200" value="{{ old('seo_facebook_verification', $values['seo_facebook_verification']) }}" placeholder="facebook-domain-verification content value">
            </label>
          </div>
        </div>
      </section>

      {{-- ---------------- analytics & custom head ---------------- --}}
      <section class="db-panel">
        <div class="db-panel-head"><h2>Analytics &amp; custom head code</h2></div>
        <div class="db-panel-body ap-stack">
          <div class="ap-grid-3">
            <label class="ap-field">
              <span class="ap-label">Google Analytics 4</span>
              <input class="input" type="text" name="seo_ga4_id" maxlength="40" value="{{ old('seo_ga4_id', $values['seo_ga4_id']) }}" placeholder="G-XXXXXXXXXX">
              <span class="ap-hint">Measurement ID — gtag script is added to the head.</span>
            </label>
            <label class="ap-field">
              <span class="ap-label">Google Tag Manager</span>
              <input class="input" type="text" name="seo_gtm_id" maxlength="40" value="{{ old('seo_gtm_id', $values['seo_gtm_id']) }}" placeholder="GTM-XXXXXXX">
              <span class="ap-hint">Container ID — GTM snippet is added to the head.</span>
            </label>
            <label class="ap-field">
              <span class="ap-label">Meta (Facebook) Pixel ID</span>
              <input class="input" type="text" name="seo_fb_pixel" maxlength="40" value="{{ old('seo_fb_pixel', $values['seo_fb_pixel']) }}" placeholder="123456789012345">
              <span class="ap-hint">Numeric Pixel ID.</span>
            </label>
          </div>
          <label class="ap-field">
            <span class="ap-label">Custom head code (advanced)</span>
            <textarea class="input" name="seo_custom_head" rows="4" maxlength="5000" style="font-family:Consolas,monospace;font-size:12.5px;" placeholder="&lt;meta name=&quot;…&quot; content=&quot;…&quot;&gt; or any verification tag">{{ old('seo_custom_head', $values['seo_custom_head']) }}</textarea>
            <span class="ap-hint">Printed raw inside <code>&lt;head&gt;</code> on every storefront page — extra meta tags, preconnect hints, etc. Only paste code you trust.</span>
          </label>
        </div>
        <div class="db-panel-body ap-savebar">
          <span class="ap-hint" style="margin:0;">SEO defaults sit behind every page’s own title &amp; description, so page-specific SEO keeps working.</span>
          <button class="btn btn-orange" type="submit">Save SEO &amp; Favicon</button>
        </div>
      </section>
    </div>

    <div class="ap-stack" style="gap:16px;">

      {{-- ---------------- favicon ---------------- --}}
      <section class="db-panel">
        <div class="db-panel-head"><h2>Favicon</h2></div>
        <div class="db-panel-body ap-stack">
          <div class="ap-asset">
            <div class="ap-asset-preview">
              <img data-ap-pv-img="favicon" src="{{ $faviconUrl ?? asset('assets/favicon.svg') }}" alt="Favicon preview">
            </div>
            <div class="ap-asset-meta">
              <code>{{ $values['favicon_path'] !== '' ? $values['favicon_path'] : 'bundled asset · assets/favicon.svg' }}</code>
              <input class="ap-file" type="file" name="favicon" accept="image/png,image/x-icon,image/vnd.microsoft.icon,image/svg+xml,image/jpeg,image/webp" data-ap-preview="favicon">
              @if ($faviconUrl)
                <label class="ap-check"><input type="checkbox" name="remove_favicon" value="1"> Remove the uploaded favicon — go back to the bundled one</label>
              @endif
              <span class="ap-hint">ICO, PNG, SVG, JPG or WebP up to 1 MB. Square <b>64×64 px</b> (or 32×32) works everywhere; it is also used as the apple-touch icon, in the admin panel and as the Organization logo fallback.</span>
            </div>
          </div>
        </div>
      </section>

      {{-- ---------------- previews ---------------- --}}
      <section class="db-panel">
        <div class="db-panel-head"><h2>Search result preview</h2></div>
        <div class="db-panel-body ap-stack">
          <div class="ap-serp">
            <div class="ap-serp-url" data-seo-pv="url">{{ parse_url($homeUrl, PHP_URL_HOST) }}</div>
            <div class="ap-serp-title" data-seo-pv="title">{{ $values['seo_meta_title'] }}</div>
            <div class="ap-serp-desc" data-seo-pv="desc">{{ $values['seo_meta_description'] }}</div>
          </div>
          <div class="bn-preview-label" style="margin-top:4px;">Social card preview</div>
          <div class="ap-card-prev">
            <div class="ap-card-prev-img" data-seo-card-img @if ($ogImageUrl) style="background-image:url('{{ $ogImageUrl }}');" @endif>{{ $ogImageUrl ? '' : 'Share image appears here' }}</div>
            <div class="ap-card-prev-body">
              <b data-seo-pv="card-title">{{ $values['seo_meta_title'] }}</b>
              <span data-seo-pv="card-desc">{{ $values['seo_meta_description'] }}</span>
            </div>
          </div>
        </div>
      </section>

      <section class="db-panel">
        <div class="db-panel-head"><h2>What is printed on every page</h2></div>
        <div class="db-panel-body ap-stack">
          <div class="ap-note">🏷 <b>Title, description, keywords, author, robots, canonical</b> — page-specific values win; these defaults fill the rest.</div>
          <div class="ap-note">🔗 <b>Open Graph</b> (og:title / description / url / image / type / site_name / locale) and <b>Twitter card</b> tags mirror the same values.</div>
          <div class="ap-note">✅ <b>Verification metas</b> for Google, Bing, Yandex and Facebook are printed only when filled.</div>
          <div class="ap-note">📊 <b>GA4, GTM and Meta Pixel</b> snippets load only when an ID is saved; <b>custom head code</b> is printed on every storefront page.</div>
          <div class="ap-note">🧠 The <b>home page</b> also gets JSON-LD structured data (Organization + WebSite search box) built from the site name, logo, hotline and social links.</div>
        </div>
      </section>
    </div>
  </form>
@endsection

@push('scripts')
<script src="{{ asset('js/appearance.js') }}" defer></script>
@endpush
