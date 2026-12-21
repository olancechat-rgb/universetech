@extends('layouts.admin')
@section('title', ($popup->exists ? 'Edit Popup: '.$popup->title : 'New Popup').' — Universe Tech Admin')

@push('styles')
<style>
    .pp-grid { display: grid; grid-template-columns: minmax(0, 1.5fr) minmax(300px, .9fr); gap: 16px; align-items: start; }
    .pp-preview-wrap { position: sticky; top: 14px; }
    .pp-preview-stage { background: radial-gradient(circle at 30% 20%, #2a4b76, #0d1f38 70%); border-radius: 12px; padding: 26px 18px; display: flex; align-items: center; justify-content: center; min-height: 320px; }
    .pp-pop { width: 100%; max-width: 300px; background: #fff; border-radius: 14px; overflow: hidden; box-shadow: 0 18px 40px rgba(2, 10, 25, .45); position: relative; }
    .pp-pop-close { position: absolute; top: 8px; right: 8px; width: 26px; height: 26px; border-radius: 50%; background: rgba(15, 28, 50, .55); color: #fff; display: flex; align-items: center; justify-content: center; font-size: 15px; line-height: 1; }
    .pp-pop-media { background: #f2f5f9; }
    .pp-pop-media img { display: block; width: 100%; max-height: 150px; object-fit: cover; }
    .pp-pop-media.is-empty { display: none; }
    .pp-pop-content { padding: 16px; }
    .pp-pop-title { margin: 0 0 6px; font-size: 16px; font-weight: 800; color: #12294a; line-height: 1.25; word-break: break-word; }
    .pp-pop-body { font-size: 12.5px; line-height: 1.55; color: #4a5563; max-height: 120px; overflow: hidden; }
    .pp-pop-body p { margin: 0 0 6px; }
    .pp-pop-body.is-empty { color: #9aa4b1; font-style: italic; }
    .pp-pop-btn { margin-top: 12px; display: block; width: 100%; text-align: center; padding: 9px 12px; border-radius: 9px; background: linear-gradient(135deg, #ff7a1a, #f2570a); color: #fff; font-weight: 700; font-size: 13px; }
    .pp-pop-btn.is-empty { display: none; }
    .pp-hint { display: block; font-size: 12px; color: #8a919d; margin-top: 3px; }
    .pp-current-img { display: flex; align-items: center; gap: 12px; flex-wrap: wrap; margin-top: 4px; }
    .pp-current-img img { width: 120px; height: 78px; object-fit: cover; border-radius: 8px; border: 1px solid #e4e7ec; }
    .pp-checks { display: flex; gap: 18px; flex-wrap: wrap; align-items: center; }
    .pp-checks label { display: inline-flex; gap: 8px; align-items: center; font-size: 13.5px; font-weight: 600; }
    @media (max-width: 980px) { .pp-grid { grid-template-columns: 1fr; } .pp-preview-wrap { position: static; } }
</style>
@endpush

@section('content')
  <a class="back-link" href="{{ route('admin.popups') }}">
    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M15 5l-7 7 7 7"/></svg>
    Back to Popups
  </a>

  <div class="db-page-head">
    <div>
      <h1>{{ $popup->exists ? 'Edit Popup' : 'New Popup' }}</h1>
      <p>@if ($popup->exists){{ $popup->title }} @else Greet visitors with an offer, announcement or exit-intent deal @endif</p>
    </div>
    @if ($popup->exists)
      <div style="font-size:12.5px;color:#69707c;">
        {{ number_format($popup->impressions) }} views · {{ number_format($popup->clicks) }} clicks · created @dt($popup->created_at, 'd M Y')
      </div>
    @endif
  </div>

  <form id="popupForm" method="post" enctype="multipart/form-data"
        action="{{ $popup->exists ? route('admin.popups.update', $popup) : route('admin.popups.store') }}">
    @csrf
    <div class="pp-grid">
      <div class="side-stack">

        {{-- ---------- Content ---------- --}}
        <section class="db-panel">
          <div class="db-panel-head"><h2>Content</h2></div>
          <div class="db-panel-body" style="display:grid;gap:12px;">
            <label>Title *
              <input class="input" type="text" name="title" id="ppTitle" required maxlength="150" value="{{ old('title', $popup->title) }}" placeholder="e.g. Winter Sale — up to 25% off" style="margin-top:4px;">
            </label>
            <label>Body text — light HTML allowed
              <textarea class="textarea" name="body" id="ppBody" rows="4" maxlength="5000" placeholder="Use the promo code WINTER25 at checkout. Valid until 31 December." style="margin-top:4px;">{{ old('body', $popup->body) }}</textarea>
              <span class="pp-hint">Simple tags such as &lt;p&gt;, &lt;strong&gt;, &lt;br&gt; and &lt;a href="…"&gt; work. Keep it short — 1 to 3 sentences.</span>
            </label>
            <div style="display:grid;grid-template-columns:1fr 1.4fr;gap:10px;">
              <label>Button text
                <input class="input" type="text" name="button_text" id="ppBtnText" maxlength="60" value="{{ old('button_text', $popup->button_text) }}" placeholder="Shop the Sale" style="margin-top:4px;">
              </label>
              <label>Button URL
                <input class="input" type="text" name="button_url" id="ppBtnUrl" maxlength="500" value="{{ old('button_url', $popup->button_url) }}" placeholder="/offers or https://…" style="margin-top:4px;">
              </label>
            </div>
            <label style="display:inline-flex;gap:9px;align-items:center;font-size:13.5px;font-weight:600;">
              <input type="checkbox" name="new_tab" value="1" {{ old('new_tab', $popup->new_tab ? '1' : '0') === '1' ? 'checked' : '' }} style="width:17px;height:17px;">
              Open the button link in a new tab
            </label>
          </div>
        </section>

        {{-- ---------- Image ---------- --}}
        <section class="db-panel">
          <div class="db-panel-head"><h2>Image</h2></div>
          <div class="db-panel-body" style="display:grid;gap:10px;">
            @if ($popup->image_path)
              <div class="pp-current-img">
                <img src="{{ $popup->imageUrl() }}" alt="Current popup image">
                <label style="display:inline-flex;gap:8px;align-items:center;font-size:13px;font-weight:600;">
                  <input type="checkbox" name="remove_image" value="1" id="ppRemoveImage" {{ old('remove_image') ? 'checked' : '' }} style="width:16px;height:16px;">
                  Remove current image
                </label>
              </div>
            @endif
            <label>{{ $popup->image_path ? 'Replace image' : 'Upload image' }}
              <input class="input" type="file" name="image" id="ppImage" accept="image/jpeg,image/png,image/webp,image/gif" style="margin-top:4px;padding:6px;">
              <span class="pp-hint">JPG, PNG, WebP or GIF — up to 4 MB. Shown above the title (landscape 16:10 works best).</span>
            </label>
          </div>
        </section>

        {{-- ---------- Trigger & targeting ---------- --}}
        <section class="db-panel">
          <div class="db-panel-head"><h2>Trigger &amp; Targeting</h2></div>
          <div class="db-panel-body" style="display:grid;gap:12px;">
            <div style="display:grid;grid-template-columns:1.4fr 1fr;gap:10px;">
              <label>Trigger
                <select class="select" name="trigger_type" id="ppTriggerType" style="margin-top:4px;">
                  @foreach (\App\Models\Popup::TRIGGERS as $value => $label)
                    <option value="{{ $value }}" {{ old('trigger_type', $popup->trigger_type ?: 'delay') === $value ? 'selected' : '' }}>{{ $label }}</option>
                  @endforeach
                </select>
              </label>
              <label id="ppTriggerValueWrap">Trigger value
                <input class="input" type="number" name="trigger_value" id="ppTriggerValue" min="0" max="86400" step="1" value="{{ old('trigger_value', $popup->trigger_value ?? 3) }}" style="margin-top:4px;">
              </label>
            </div>
            <span class="pp-hint" id="ppTriggerHint" style="margin-top:-6px;"></span>

            <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;">
              <label>Frequency
                <select class="select" name="frequency" style="margin-top:4px;">
                  @foreach (\App\Models\Popup::FREQUENCIES as $value => $label)
                    <option value="{{ $value }}" {{ old('frequency', $popup->frequency ?: 'once_session') === $value ? 'selected' : '' }}>{{ $label }}</option>
                  @endforeach
                </select>
                <span class="pp-hint">How often the same visitor may see it again.</span>
              </label>
              <label>Page scope
                <select class="select" name="page_scope" id="ppScope" style="margin-top:4px;">
                  @foreach (\App\Models\Popup::SCOPES as $value => $label)
                    <option value="{{ $value }}" {{ old('page_scope', $popup->page_scope ?: 'all') === $value ? 'selected' : '' }}>{{ $label }}</option>
                  @endforeach
                </select>
                <span class="pp-hint">Checkout pages are skipped unless the scope targets them.</span>
              </label>
            </div>

            <label id="ppPathsWrap">Custom paths
              <textarea class="textarea" name="page_paths" rows="3" maxlength="2000" placeholder="offers&#10;blog/*&#10;category/laptop" style="margin-top:4px;">{{ old('page_paths', $popup->page_paths) }}</textarea>
              <span class="pp-hint">One path per line, without the leading slash. * is a wildcard: <code>offers*</code>, <code>blog/*</code>, <code>product/*</code>.</span>
            </label>

            <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;">
              <label>Start at <span style="font-weight:400;color:#8a919d;">(optional)</span>
                <input class="input" type="datetime-local" name="start_at" value="{{ old('start_at', $popup->start_at ? \App\Support\Clock::display($popup->start_at, 'Y-m-d\TH:i') : '') }}" style="margin-top:4px;">
              </label>
              <label>End at <span style="font-weight:400;color:#8a919d;">(optional)</span>
                <input class="input" type="datetime-local" name="end_at" value="{{ old('end_at', $popup->end_at ? \App\Support\Clock::display($popup->end_at, 'Y-m-d\TH:i') : '') }}" style="margin-top:4px;">
              </label>
            </div>
            <span class="pp-hint" style="margin-top:-6px;">Leave both empty to run indefinitely. Times use the store timezone ({{ \App\Support\Clock::tz() }}).</span>
          </div>
        </section>

        {{-- ---------- Publish ---------- --}}
        <section class="db-panel">
          <div class="db-panel-head"><h2>Publish</h2></div>
          <div class="db-panel-body" style="display:grid;gap:12px;">
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;align-items:end;">
              <label>Sort order
                <input class="input" type="number" name="sort_order" min="0" max="9999" value="{{ old('sort_order', $popup->sort_order ?? 0) }}" style="margin-top:4px;">
                <span class="pp-hint">Lower numbers win when several popups match.</span>
              </label>
              <div class="pp-checks" style="padding-bottom:4px;">
                <label>
                  <input type="hidden" name="is_active" value="0">
                  <input type="checkbox" name="is_active" value="1" {{ old('is_active', $popup->is_active ? '1' : '0') === '1' ? 'checked' : '' }} style="width:17px;height:17px;">
                  Active
                </label>
              </div>
            </div>
            <div style="display:flex;gap:10px;">
              <button class="btn btn-orange" type="submit">{{ $popup->exists ? 'Save Popup' : 'Create Popup' }}</button>
              <a class="btn btn-ghost" href="{{ route('admin.popups') }}">Cancel</a>
            </div>
          </div>
        </section>
      </div>

      {{-- ---------- Live preview ---------- --}}
      <div class="pp-preview-wrap">
        <section class="db-panel">
          <div class="db-panel-head"><h2>Preview</h2></div>
          <div class="db-panel-body">
            <div class="pp-preview-stage">
              <div class="pp-pop" role="img" aria-label="Popup preview">
                <span class="pp-pop-close">&times;</span>
                <div class="pp-pop-media {{ $popup->imageUrl() ? '' : 'is-empty' }}" id="pvMedia">
                  <img id="pvImg" src="{{ $popup->imageUrl() }}" alt="">
                </div>
                <div class="pp-pop-content">
                  <div class="pp-pop-title" id="pvTitle">{{ $popup->title ?: 'Popup title' }}</div>
                  <div class="pp-pop-body" id="pvBody"></div>
                  <span class="pp-pop-btn {{ $popup->button_text ? '' : 'is-empty' }}" id="pvBtn">{{ $popup->button_text ?: 'Shop Now' }}</span>
                </div>
              </div>
            </div>
            <p class="pp-hint" style="margin-top:10px;">Approximate storefront look — the real popup animates in over a dimmed page and can be closed with ×, ESC or a backdrop click.</p>
            <p class="pp-hint" id="pvTrigger" style="margin-top:6px;"></p>
          </div>
        </section>
      </div>
    </div>
  </form>
@endsection

@push('scripts')
<script>
  (function () {
    var form = document.getElementById('popupForm');
    if (!form) return;

    function $(id) { return document.getElementById(id); }
    var titleIn = $('ppTitle'), bodyIn = $('ppBody'), btnTextIn = $('ppBtnText'), btnUrlIn = $('ppBtnUrl');
    var pvTitle = $('pvTitle'), pvBody = $('pvBody'), pvBtn = $('pvBtn'), pvMedia = $('pvMedia'), pvImg = $('pvImg'), pvTrigger = $('pvTrigger');
    var triggerType = $('ppTriggerType'), triggerValue = $('ppTriggerValue'), triggerHint = $('ppTriggerHint'), triggerValueWrap = $('ppTriggerValueWrap');
    var scope = $('ppScope'), pathsWrap = $('ppPathsWrap');

    var HINTS = {
      delay: 'Seconds to wait after page load before the popup opens (e.g. 3).',
      scroll: 'Scroll depth in percent of the page height, 1–95 (e.g. 50 = halfway down).',
      exit_intent: 'Fires when the mouse pointer leaves the browser window. On touch devices it opens after this many seconds as a fallback (e.g. 15).',
      on_load: 'Opens right after the page loads — no value needed.'
    };

    function describeTrigger() {
      var type = triggerType.value, v = parseInt(triggerValue.value || '0', 10) || 0;
      if (type === 'delay') return 'Opens ' + v + ' second' + (v === 1 ? '' : 's') + ' after the page loads.';
      if (type === 'scroll') return 'Opens once the visitor has scrolled ' + v + '% of the page.';
      if (type === 'exit_intent') return 'Opens when the mouse leaves the window (after ' + v + 's on touch devices).';
      return 'Opens as soon as the page has loaded.';
    }

    function updateTrigger() {
      var type = triggerType.value;
      triggerHint.textContent = HINTS[type] || '';
      triggerValueWrap.style.visibility = type === 'on_load' ? 'hidden' : 'visible';
      if (pvTrigger) pvTrigger.textContent = 'Trigger: ' + describeTrigger();
    }

    function updatePreview() {
      pvTitle.textContent = (titleIn.value || '').trim() || 'Popup title';
      var html = (bodyIn.value || '').trim();
      pvBody.innerHTML = html || 'Your popup message appears here — one or two short sentences work best.';
      pvBody.classList.toggle('is-empty', !html);
      var bt = (btnTextIn.value || '').trim();
      pvBtn.textContent = bt || 'Shop Now';
      pvBtn.classList.toggle('is-empty', !bt);
    }

    function updateScope() {
      var custom = scope.value === 'custom';
      pathsWrap.style.display = custom ? '' : 'none';
    }

    var removeImage = $('ppRemoveImage'), imageIn = $('ppImage');
    function showImage(src) {
      if (src) { pvImg.src = src; pvMedia.classList.remove('is-empty'); }
      else { pvMedia.classList.add('is-empty'); }
    }
    if (imageIn) {
      imageIn.addEventListener('change', function () {
        var f = imageIn.files && imageIn.files[0];
        if (!f) { showImage((removeImage && removeImage.checked) ? '' : pvImg.getAttribute('data-initial') || pvImg.src); return; }
        var reader = new FileReader();
        reader.onload = function (e) { showImage(e.target.result); };
        reader.readAsDataURL(f);
      });
    }
    if (removeImage) {
      removeImage.addEventListener('change', function () {
        if (removeImage.checked) { pvImg.setAttribute('data-initial', pvImg.getAttribute('src') || ''); showImage(''); }
        else { showImage(pvImg.getAttribute('data-initial') || pvImg.src); }
      });
    }

    [titleIn, bodyIn, btnTextIn, btnUrlIn].forEach(function (n) { if (n) n.addEventListener('input', updatePreview); });
    triggerType.addEventListener('change', updateTrigger);
    triggerValue.addEventListener('input', updateTrigger);
    scope.addEventListener('change', updateScope);

    updatePreview();
    updateTrigger();
    updateScope();
  })();
</script>
@endpush
