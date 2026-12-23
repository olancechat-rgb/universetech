@php
  /** @var \App\Models\Banner $banner */
  /** @var array<string, array{label:string, hint:string}> $positions */
  /** @var array<string, array{label:string, css:string}> $tones */
  $isImg = $banner->mode === \App\Models\Banner::MODE_IMAGE && $banner->image_path;
  $thumb = $isImg ? \App\Services\Media\BannerImageService::thumbUrl($banner->image_path) : null;
  $isEditing = $editing && $editing->id === $banner->id;
@endphp
<article class="bn-card {{ $banner->position === \App\Models\Banner::POSITION_HERO_SIDE ? 'side' : '' }} {{ $isEditing ? 'is-editing' : '' }}" id="banner-{{ $banner->id }}">
  @if ($isImg)
    <div class="bn-thumb bn-thumb-img">
      @if ($thumb)
        <img src="{{ $thumb }}" alt="{{ $banner->imageAlt() }}" loading="lazy">
      @else
        <span class="bn-thumb-none">Image file missing</span>
      @endif
      <span class="bn-thumb-tag">🖼 Image</span>
    </div>
  @else
    <div class="bn-thumb" style="background: {{ $banner->toneGradient() }};">
      <div class="bn-thumb-copy">
        @if (filled($banner->badge))<span class="t-badge">{{ $banner->badge }}</span>@endif
        <span class="t-title">{!! nl2br(e($banner->title)) !!}</span>
        @if (filled($banner->subtitle))<span class="t-sub">{{ $banner->subtitle }}</span>@endif
        @if (filled($banner->cta_label))<span class="t-cta">{{ $banner->cta_label }}</span>@endif
      </div>
      @if ($banner->artKey())
        <div class="bn-thumb-art">@include('partials.public.banner-art', ['art' => $banner->artKey()])</div>
      @endif
      <span class="bn-thumb-tag">✨ Text</span>
    </div>
  @endif

  <div class="bn-body">
    <div class="bn-title">{{ \Illuminate\Support\Str::limit($banner->title, 80) }}</div>
    <div class="bn-meta">
      <span class="pill {{ $banner->statusPill() }}">{{ $banner->statusLabel() }}</span>
      <span class="pill muted">{{ $banner->mode === \App\Models\Banner::MODE_IMAGE ? 'Image' : 'Text' }}</span>
      <span title="Order in this section">#{{ $banner->sort_order + 1 }}</span>
      <span>· {{ $banner->windowLabel() }}</span>
    </div>
    <div class="bn-meta">
      @if (filled($banner->link))
        <a class="bn-link" href="{{ \App\Support\SiteAppearance::href($banner->link) }}" target="_blank" rel="noopener">→ {{ \Illuminate\Support\Str::limit($banner->link, 44) }}</a>
      @else
        <span>No link</span>
      @endif
    </div>
    <div class="bn-actions">
      <a class="btn btn-ghost btn-sm" href="{{ route('admin.banners', ['edit' => $banner->id]) }}#banner-form">Edit</a>
      <form method="post" action="{{ route('admin.banners.move', [$banner, 'up']) }}">
        @csrf
        <button class="btn btn-ghost btn-sm bn-move" type="submit" title="Move up" aria-label="Move up" @if ($first) disabled @endif>↑</button>
      </form>
      <form method="post" action="{{ route('admin.banners.move', [$banner, 'down']) }}">
        @csrf
        <button class="btn btn-ghost btn-sm bn-move" type="submit" title="Move down" aria-label="Move down" @if ($last) disabled @endif>↓</button>
      </form>
      <form method="post" action="{{ route('admin.banners.toggle', $banner) }}">
        @csrf
        <button class="btn btn-ghost btn-sm" type="submit">{{ $banner->is_active ? 'Hide' : 'Show' }}</button>
      </form>
      <form method="post" action="{{ route('admin.banners.destroy', $banner) }}" onsubmit="return confirm('Delete this banner? Its uploaded image (if any) is removed too.');">
        @csrf
        @method('DELETE')
        <button class="btn btn-ghost btn-sm bn-del" type="submit">Delete</button>
      </form>
    </div>
  </div>
</article>
