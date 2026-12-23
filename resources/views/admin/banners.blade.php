@extends('layouts.admin')
@section('title', 'Banners — Universe Tech Admin')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/appearance.css') }}">
@endpush

@section('content')
@php
  $tones = \App\Models\Banner::TONES;
  $arts = \App\Models\Banner::ARTS;
  $positions = \App\Models\Banner::POSITIONS;
  $isEdit = $editing !== null;
  $f = fn (string $key, $default = '') => old($key, $editing?->{$key} ?? $default);

  $fMode = old('mode', $editing?->mode ?? \App\Models\Banner::MODE_TEXT);
  if (! isset(\App\Models\Banner::MODES[$fMode])) { $fMode = \App\Models\Banner::MODE_TEXT; }

  $fTone = old('tone', $editing?->tone ?: \App\Models\Banner::DEFAULT_TONE);
  if (! isset($tones[$fTone])) { $fTone = \App\Models\Banner::DEFAULT_TONE; }

  $fArt = (string) old('art', $editing?->art ?? '');
  if (! isset($arts[$fArt])) { $fArt = ''; }

  // after a failed validation redirect old('_token') is present — otherwise a new banner starts visible
  $fActive = $isEdit ? (bool) old('is_active', $editing->is_active) : (old('_token') ? (bool) old('is_active') : true);

  $startsAt = old('starts_at', $editing?->starts_at ? \App\Support\Clock::display($editing->starts_at, 'Y-m-d') : '');
  $expiresAt = old('expires_at', $editing?->expires_at ? \App\Support\Clock::display($editing->expires_at, 'Y-m-d') : '');

  $curImageUrl = $isEdit && $editing->image_path ? \App\Services\Media\BannerImageService::url($editing->image_path) : null;
  $curImageThumb = $isEdit && $editing->image_path ? \App\Services\Media\BannerImageService::thumbUrl($editing->image_path) : null;

  $pvTitle = $f('title') !== '' ? $f('title') : 'Your headline here';
  $pvTitleSide = $f('title') !== '' ? $f('title') : 'Your headline';
  $hasPreviewImage = $fMode === 'image' && $curImageUrl !== null;
@endphp

  <div class="db-page-head">
    <div>
      <h1>Banners</h1>
      <p>Home hero slider, the two side cards, offers strip, announcement strip &amp; promos — everything the storefront shows is edited here.</p>
    </div>
    <div style="display:flex;gap:8px;flex-wrap:wrap;">
      <a class="btn btn-ghost btn-sm" href="{{ route('admin.appearance.topbar') }}">Announcement Strip</a>
      <a class="btn btn-ghost btn-sm" href="{{ route('admin.appearance.header') }}">Header &amp; Footer</a>
      <a class="btn btn-orange btn-sm" href="{{ url('/') }}" target="_blank" rel="noopener">View Storefront ↗</a>
    </div>
  </div>

  {{-- ---------- stats ---------- --}}
  <div class="bn-stats">
    <div class="bn-stat"><span class="ico blue">🖼</span><span><b>{{ $stats['slides'] }}</b><span>Hero slider slides</span></span></div>
    <div class="bn-stat"><span class="ico green">●</span><span><b>{{ $stats['slides_live'] }}</b><span>Slides live right now</span></span></div>
    <div class="bn-stat"><span class="ico orange">▤</span><span><b>{{ $stats['side'] }}</b><span>Side cards (first 2 shown)</span></span></div>
    <div class="bn-stat"><span class="ico purple">◔</span><span><b>{{ $stats['not_live'] }}</b><span>Hidden / scheduled / expired</span></span></div>
  </div>

  {{-- ---------- hero slider ---------- --}}
  <section class="bn-sec" id="hero_main">
    <div class="bn-sec-head">
      <div>
        <h2>🖼 Hero Slider <span class="bn-count">{{ $heroSlides->count() }}</span></h2>
        <p>Big slides on the home page — shown in this order, the first live slide loads first. Text banners are generated from your words + gradient; image banners use your full uploaded picture.</p>
      </div>
      <a class="btn btn-orange btn-sm" href="{{ route('admin.banners', ['new' => 'hero_main']) }}#banner-form">＋ Add slide</a>
    </div>

    @if ($heroSlides->isEmpty())
      <div class="bn-empty"><b>No slider slides yet</b>The home page shows a “No slides yet” placeholder until you add at least one slide.</div>
    @else
      <div class="bn-grid cols-3">
        @foreach ($heroSlides as $b)
          @include('admin.banner-card', ['banner' => $b, 'editing' => $editing, 'positions' => $positions, 'first' => $loop->first, 'last' => $loop->last])
        @endforeach
      </div>
    @endif
  </section>

  {{-- ---------- side cards ---------- --}}
  <section class="bn-sec" id="hero_side">
    <div class="bn-sec-head">
      <div>
        <h2>▤ Side Cards <span class="bn-count">{{ $sideCards->count() }}</span></h2>
        <p>Two stacked cards to the right of the slider — the first two live cards in this order are shown (top, then bottom).</p>
      </div>
      <a class="btn btn-orange btn-sm" href="{{ route('admin.banners', ['new' => 'hero_side']) }}#banner-form">＋ Add side card</a>
    </div>

    @if ($sideCards->isEmpty())
      <div class="bn-empty"><b>No side cards yet</b>Add two cards (for example an EMI offer and a service-centre promo) to fill the column next to the slider.</div>
    @else
      <div class="bn-grid cols-2">
        @foreach ($sideCards as $b)
          @include('admin.banner-card', ['banner' => $b, 'editing' => $editing, 'positions' => $positions, 'first' => $loop->first, 'last' => $loop->last])
        @endforeach
      </div>
    @endif
  </section>

  {{-- ---------- offers strip ---------- --}}
  <section class="bn-sec" id="strip">
    <div class="bn-sec-head">
      <div>
        <h2>🔥 Offers Page Strip <span class="bn-count">{{ $stripBanners->count() }}</span></h2>
        <p>Small promo cards across the top of the <b>Latest Offers</b> page (optional).</p>
      </div>
      <a class="btn btn-ghost btn-sm" href="{{ route('admin.banners', ['new' => 'strip']) }}#banner-form">＋ Add strip card</a>
    </div>

    @if ($stripBanners->isNotEmpty())
      <div class="bn-grid cols-3">
        @foreach ($stripBanners as $b)
          @include('admin.banner-card', ['banner' => $b, 'editing' => $editing, 'positions' => $positions, 'first' => $loop->first, 'last' => $loop->last])
        @endforeach
      </div>
    @endif
  </section>

  {{-- ---------- add / edit form ---------- --}}
  <section class="db-panel" id="banner-form" style="scroll-margin-top:70px;">
    <div class="db-panel-head">
      <h2>{{ $isEdit ? '✏️ Edit Banner #'.$editing->id : '＋ Add a New Banner' }}</h2>
      @if ($isEdit)
        <a class="btn btn-ghost btn-sm" href="{{ route('admin.banners') }}#banner-form">＋ Add a new banner instead</a>
      @endif
    </div>
    <div class="db-panel-body">
      <form method="post"
            action="{{ $isEdit ? route('admin.banners.update', $editing) : route('admin.banners.store') }}"
            enctype="multipart/form-data" id="bnForm" autocomplete="off" novalidate>
        @csrf

        <div class="bn-editor">
          <div class="ap-stack" style="gap:14px;">

            <div class="ap-grid-2">
              <div class="ap-field">
                <span class="ap-label">Where does it appear? <span class="req">*</span></span>
                <select class="select" name="position" data-bn-position>
                  @foreach ($positions as $key => $meta)
                    <option value="{{ $key }}" @selected($formPosition === $key)>{{ $meta['label'] }}</option>
                  @endforeach
                </select>
                <span class="ap-hint" data-bn-pos-hint>{{ $positions[$formPosition]['hint'] ?? '' }}</span>
              </div>
              <div class="ap-field">
                <span class="ap-label">Banner type <span class="req">*</span></span>
                <div class="bn-type-toggle">
                  <label class="bn-type-opt">
                    <input type="radio" name="mode" value="text" @checked($fMode === 'text')>
                    <span><b>✨ Text-generated</b><span>Your headline, subtitle &amp; button drawn over a gradient tone</span></span>
                  </label>
                  <label class="bn-type-opt">
                    <input type="radio" name="mode" value="image" @checked($fMode === 'image')>
                    <span><b>🖼 Uploaded image</b><span>A complete designed picture — fills the whole slide</span></span>
                  </label>
                </div>
              </div>
            </div>

            {{-- text banner fields --}}
            <div class="ap-stack {{ $fMode === 'text' ? '' : 'bn-hidden' }}" data-bn-text>
              <div class="ap-grid-2">
                <label class="ap-field">
                  <span class="ap-label">Badge / kicker</span>
                  <input class="input" type="text" name="badge" maxlength="60" value="{{ $f('badge') }}" placeholder="e.g. শীত উৎসব ২০২৬ or EMI OFFER">
                  <span class="ap-hint">Small pill above the headline (optional).</span>
                </label>
                <label class="ap-field">
                  <span class="ap-label">Button label (CTA)</span>
                  <input class="input" type="text" name="cta_label" maxlength="60" value="{{ $f('cta_label') }}" placeholder="e.g. অফার দেখুন or Shop now">
                  <span class="ap-hint">Leave empty to hide the button.</span>
                </label>
              </div>
              <label class="ap-field">
                <span class="ap-label">Headline <span class="req">*</span></span>
                <textarea class="input" name="title" rows="2" maxlength="100" data-bn-title placeholder="e.g. শীতের এই উৎসবে&#10;মেগা ছাড় শুরু!">{{ $f('title') }}</textarea>
                <span class="ap-hint">Start a new line for a second line on the slide. Required for text banners.</span>
              </label>
              <label class="ap-field">
                <span class="ap-label">Subtitle / description</span>
                <input class="input" type="text" name="subtitle" maxlength="160" value="{{ $f('subtitle') }}" placeholder="Short supporting line under the headline">
              </label>
              <div class="ap-field">
                <span class="ap-label">Gradient tone</span>
                <div class="bn-tones">
                  @foreach ($tones as $key => $tone)
                    <label class="bn-tone" title="{{ $tone['label'] }}">
                      <input type="radio" name="tone" value="{{ $key }}" data-css="{{ $tone['css'] }}" @checked($fTone === $key)>
                      <span class="swatch" style="background: {{ $tone['css'] }};"></span>
                      <span class="name">{{ $tone['label'] }}</span>
                    </label>
                  @endforeach
                </div>
              </div>
              <label class="ap-field" style="max-width:300px;">
                <span class="ap-label">Illustration (right side)</span>
                <select class="select" name="art" data-bn-art>
                  <option value="">None — text only</option>
                  @foreach ($arts as $key => $label)
                    <option value="{{ $key }}" @selected($fArt === $key)>{{ $label }}</option>
                  @endforeach
                </select>
                <span class="ap-hint">Decorative SVG drawn on the right of a text banner.</span>
              </label>
            </div>

            {{-- image banner fields --}}
            <div class="ap-stack {{ $fMode === 'image' ? '' : 'bn-hidden' }}" data-bn-image>
              <div class="ap-field">
                <span class="ap-label">Banner image {{ $fMode === 'image' ? '' : '(used when type = Uploaded image)' }}</span>
                @if ($curImageThumb)
                  <div class="bn-cur-img">
                    <img src="{{ $curImageThumb }}" alt="Current banner image">
                    <div class="bn-cur-meta">Current image: <code>{{ $editing->image_path }}</code><br>Choose a new file below to replace it.</div>
                  </div>
                  <label class="ap-check" style="margin-top:8px;"><input type="checkbox" name="remove_image" value="1" @checked(old('remove_image'))> Remove the current image</label>
                @endif
                <div class="bn-img-drop" data-bn-drop style="margin-top:8px;">
                  <img class="bn-img-prev bn-hidden" alt="" data-bn-img-prev>
                  <span class="bn-img-name" data-bn-img-name>{{ $curImageThumb ? 'Choose a new file to replace the current image' : 'No file chosen yet' }}</span>
                  <input type="file" name="image" accept="image/jpeg,image/png,image/webp" data-bn-file>
                </div>
                <span class="ap-hint">JPG, PNG or WebP up to 4 MB. Slider slides look best at <b>1600×600 px</b> (wide); side cards around <b>640×300 px</b>. Large pictures are resized to 1920px and saved as optimised JPEG.</span>
              </div>
              <label class="ap-field">
                <span class="ap-label">Image alt text (SEO &amp; screen readers)</span>
                <input class="input" type="text" name="image_alt" maxlength="150" value="{{ $f('image_alt') }}" placeholder="e.g. Winter sale — up to ৳25,000 off laptops">
              </label>
            </div>

            {{-- common fields --}}
            <div class="ap-grid-3">
              <label class="ap-field">
                <span class="ap-label">Link URL</span>
                <input class="input" type="text" name="link" maxlength="200" value="{{ $f('link') }}" placeholder="offers or https://…">
                <span class="ap-hint">Where a click goes. Empty = no link.</span>
              </label>
              <label class="ap-field">
                <span class="ap-label">Show from (optional)</span>
                <input class="input" type="date" name="starts_at" value="{{ $startsAt }}">
              </label>
              <label class="ap-field">
                <span class="ap-label">Show until (optional)</span>
                <input class="input" type="date" name="expires_at" value="{{ $expiresAt }}">
              </label>
            </div>

            <label class="ap-check">
              <input type="checkbox" name="is_active" value="1" @checked($fActive)>
              Visible on the storefront — untick to hide without deleting
            </label>

            <div class="ap-actions" style="margin-top:4px;">
              <button class="btn btn-orange" type="submit">{{ $isEdit ? 'Save Banner' : 'Create Banner' }}</button>
              @if ($isEdit)
                <a class="btn btn-ghost" href="{{ route('admin.banners') }}#banner-form">Cancel</a>
              @endif
            </div>
          </div>

          {{-- live preview --}}
          <div class="bn-preview-wrap">
            <div data-bn-pv-main-wrap class="{{ $formPosition === 'hero_main' ? '' : 'bn-hidden' }}">
              <div class="bn-preview-label" style="margin-bottom:6px;">Live preview — hero slider slide</div>
              <div class="bn-preview-stage">
                <div class="bn-preview-slide" data-bn-pv-slide style="background: {{ $tones[$fTone]['css'] }};">
                  <img class="pv-img {{ $hasPreviewImage ? '' : 'bn-hidden' }}" data-bn-pv-img src="{{ $hasPreviewImage ? $curImageUrl : '' }}" alt="">
                  <div class="pv-copy {{ $fMode === 'image' ? 'bn-hidden' : '' }}" data-bn-pv-copy>
                    <span class="pv-badge {{ filled($f('badge')) ? '' : 'bn-hidden' }}" data-bn-pv="badge">{{ $f('badge') }}</span>
                    <h3 class="pv-title" data-bn-pv="title">{!! nl2br(e($pvTitle)) !!}</h3>
                    <p class="pv-sub {{ filled($f('subtitle')) ? '' : 'bn-hidden' }}" data-bn-pv="sub">{{ $f('subtitle') }}</p>
                    <span class="pv-cta {{ filled($f('cta_label')) ? '' : 'bn-hidden' }}" data-bn-pv="cta">{{ $f('cta_label') }}</span>
                  </div>
                  <div class="pv-art {{ $fArt !== '' ? '' : 'bn-hidden' }}" data-bn-pv-art>
                    @foreach (array_keys($arts) as $artKey)
                      <span data-bn-art-svg="{{ $artKey }}" class="{{ $fArt === $artKey ? '' : 'bn-hidden' }}">@include('partials.public.banner-art', ['art' => $artKey])</span>
                    @endforeach
                  </div>
                </div>
              </div>
            </div>

            <div data-bn-pv-side-wrap class="{{ $formPosition !== 'hero_main' ? '' : 'bn-hidden' }}">
              <div class="bn-preview-label" style="margin-bottom:6px;">Live preview — side card / promo card</div>
              <div class="bn-preview-card" data-bn-pv-side style="background: {{ $tones[$fTone]['css'] }};">
                <span class="pv-badge" data-bn-pvs="badge" data-ph="Badge">{{ $f('badge') !== '' ? $f('badge') : 'Badge' }}</span>
                <span class="pv-title" data-bn-pvs="title">{!! nl2br(e($pvTitleSide)) !!}</span>
                <span class="pv-sub" data-bn-pvs="sub" data-ph="Short supporting line">{{ $f('subtitle') !== '' ? $f('subtitle') : 'Short supporting line' }}</span>
                <span class="pv-cta" data-bn-pvs="cta" data-ph="Button label →">{{ $f('cta_label') !== '' ? $f('cta_label') : 'Button label →' }}</span>
              </div>
            </div>

            <div data-bn-pv-plan class="ap-note {{ $formPosition !== 'hero_main' ? '' : 'bn-hidden' }}">
              💡 Small card previews for the side column and the offers strip. Image banners fill the card using the picture only.
            </div>
            <div class="ap-note">
              💡 <b>Text-generated</b> banners stay razor-sharp on every screen (gradient + your words). <b>Uploaded images</b> fill the whole slide and stay clickable through their link.
            </div>
          </div>
        </div>
      </form>
    </div>
  </section>
@endsection

@push('scripts')
<script>
  window.UT_BN_POSITION_HINTS = @json(collect($positions)->map(fn ($m) => $m['hint']));
</script>
<script src="{{ asset('js/appearance.js') }}" defer></script>
@endpush
