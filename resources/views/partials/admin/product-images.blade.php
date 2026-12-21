@php
  /** @var \App\Models\Product $product */
  $imgSvc = app(\App\Services\Media\ProductImageService::class);
  $imgItems = $product->exists ? $imgSvc->payload($product) : [];
@endphp

@push('styles')
<style>
  .img-count { font-size: 12px; font-weight: 700; color: #69707c; background: #f1f3f5; border-radius: 999px; padding: 3px 10px; }
  .img-drop { border: 1.5px dashed #c3ccd6; border-radius: 12px; padding: 22px 16px; text-align: center; background: #f8fafc; cursor: pointer; transition: .15s; outline: none; }
  .img-drop:hover, .img-drop:focus-visible { border-color: #1b3a57; background: #f2f6fa; }
  .img-drop.is-over { border-color: #1b3a57; background: #e8eef6; }
  .img-drop.is-busy { opacity: .55; pointer-events: none; }
  .img-drop svg { color: #1b3a57; margin-bottom: 4px; }
  .img-drop-text { font-size: 14px; color: #2b313b; }
  .img-drop-hint { font-size: 12px; color: #8a919d; margin-top: 4px; }
  .img-msg { margin-top: 10px; font-size: 13px; border-radius: 8px; padding: 8px 12px; }
  .img-msg.is-ok { background: #e9f5ec; color: #1e6f3a; border: 1px solid #c6e4cf; }
  .img-msg.is-error { background: #fdecea; color: #a5241b; border: 1px solid #f5c6c1; }
  .img-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(150px, 1fr)); gap: 12px; margin-top: 14px; }
  .img-card { border: 1px solid #d9dde2; border-radius: 10px; background: #fff; padding: 8px; display: flex; flex-direction: column; gap: 7px; box-shadow: 0 1px 2px rgba(15, 25, 40, .05); }
  .img-card.is-cover { border-color: #1b3a57; box-shadow: 0 0 0 1px #1b3a57; }
  .img-thumb { position: relative; border-radius: 7px; overflow: hidden; background: #f1f3f5; aspect-ratio: 4 / 3; }
  .img-thumb img { width: 100%; height: 100%; object-fit: cover; display: block; }
  .img-cover-tag { position: absolute; top: 6px; left: 6px; background: #1b3a57; color: #fff; font-size: 10.5px; font-weight: 700; letter-spacing: .4px; padding: 2px 8px; border-radius: 999px; text-transform: uppercase; }
  .img-row { display: flex; gap: 5px; }
  .img-btn { flex: 1; border: 1px solid #d9dde2; background: #fff; border-radius: 6px; height: 28px; font-size: 13px; line-height: 1; color: #3a4553; cursor: pointer; padding: 0; }
  .img-btn:hover:not(:disabled) { border-color: #1b3a57; color: #1b3a57; background: #f2f6fa; }
  .img-btn:disabled { opacity: .3; cursor: default; }
  .img-btn[data-act="primary"] { color: #b7791f; }
  .img-btn[data-act="primary"]:hover:not(:disabled) { color: #1b3a57; }
  .img-btn[data-act="delete"]:hover { border-color: #d93025; color: #d93025; background: #fdecea; }
  .img-alt { font-size: 12px; padding: 6px 8px; }
  .img-alt.is-saved { border-color: #1e8e3e; }
  .img-empty { margin: 0; font-size: 13px; color: #8a919d; padding: 6px 0; }
</style>
@endpush

<section class="db-panel" id="prodImages"
         data-upload-url="{{ $product->exists ? route('admin.products.images.store', $product) : '' }}"
         data-reorder-url="{{ $product->exists ? route('admin.products.images.reorder', $product) : '' }}"
         data-primary-url="{{ $product->exists ? route('admin.products.images.primary', [$product, '__ID__']) : '' }}"
         data-alt-url="{{ $product->exists ? route('admin.products.images.update', [$product, '__ID__']) : '' }}"
         data-delete-url="{{ $product->exists ? route('admin.products.images.destroy', [$product, '__ID__']) : '' }}"
         data-csrf="{{ csrf_token() }}"
         data-max="{{ \App\Services\Media\ProductImageService::MAX_PER_PRODUCT }}"
         data-images="{{ json_encode($imgItems) }}">
  <div class="db-panel-head">
    <h2>Product Images</h2>
    <span class="img-count" id="imgCount">{{ count($imgItems) }} / {{ \App\Services\Media\ProductImageService::MAX_PER_PRODUCT }}</span>
  </div>
  <div class="db-panel-body">
    @if ($product->exists)
      <div class="img-drop" id="imgDrop" tabindex="0" role="button" aria-label="Upload product images">
        <svg width="30" height="30" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="18" height="18" rx="3"/><circle cx="8.5" cy="8.5" r="1.6"/><path d="M21 15l-5-5L5 21"/></svg>
        <div class="img-drop-text"><b>Drop images here</b> or click to browse</div>
        <div class="img-drop-hint">JPG, PNG or WebP · up to 4 MB each · the first image becomes the cover · auto-resized</div>
        <input type="file" id="imgFile" accept="image/jpeg,image/png,image/webp" multiple hidden>
      </div>
      <div class="img-msg" id="imgMsg" hidden></div>
      <div class="img-grid" id="imgGrid"></div>
      <p class="img-empty" id="imgEmpty" style="margin-top:10px;">Cover + gallery photos show on the product page, listing cards, cart and wishlist. Products without an uploaded photo keep the template placeholder artwork.</p>
    @else
      <p class="img-empty">Save the product first — then come back to this page to upload a cover image and gallery photos.</p>
    @endif
  </div>
</section>

@if ($product->exists)
  @push('scripts')
    <script src="{{ asset('js/admin-images.js') }}" defer></script>
  @endpush
@endif
