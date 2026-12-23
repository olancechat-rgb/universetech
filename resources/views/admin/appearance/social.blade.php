@extends('layouts.admin')
@section('title', 'Social & Payments — Universe Tech Admin')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/appearance.css') }}">
@endpush

@section('content')
  <div class="db-page-head">
    <div>
      <h1>Social &amp; Payment Logos</h1>
      <p>Header &amp; Footer Management — the social icons beside the footer about text and the payment badges in the footer bottom bar</p>
    </div>
    <div style="display:flex;gap:8px;flex-wrap:wrap;">
      <a class="btn btn-ghost btn-sm" href="{{ route('admin.banners') }}">Banners</a>
      <a class="btn btn-orange btn-sm" href="{{ url('/') }}" target="_blank" rel="noopener">View Storefront ↗</a>
    </div>
  </div>

  @include('admin.appearance._nav')

  <form method="post" action="{{ route('admin.appearance.social.update') }}" enctype="multipart/form-data" class="ap-grid" autocomplete="off">
    @csrf

    <div class="ap-stack" style="gap:16px;">

      {{-- ---------------- social links ---------------- --}}
      <section class="db-panel">
        <div class="db-panel-head"><h2>Social media links</h2></div>
        <div class="db-panel-body ap-stack">
          <div class="ap-rep" data-ap-rows="social">
            @foreach ($socialLinks as $i => $row)
              <div class="ap-row" data-ap-item>
                <select class="select ap-soc-pick" name="social_links[{{ $i }}][network]">
                  @foreach ($networks as $key => $label)
                    <option value="{{ $key }}" @selected(($row['network'] ?? '') === $key)>{{ $label }}</option>
                  @endforeach
                </select>
                <input class="input" type="text" name="social_links[{{ $i }}][url]" maxlength="255" value="{{ $row['url'] ?? '' }}" placeholder="https://facebook.com/yourpage  (or # for now)">
                <button class="ap-remove" type="button" data-ap-remove title="Remove network" aria-label="Remove network">×</button>
              </div>
            @endforeach
          </div>
          <div>
            <button class="ap-add" type="button" data-ap-add="social" data-ap-target="[data-ap-rows='social']">＋ Add social link</button>
          </div>
          <span class="ap-hint">Each row draws the round icon of the chosen network in the footer (Facebook, X, YouTube, LinkedIn, Instagram, TikTok, WhatsApp, Telegram, Pinterest). Rows with an empty URL are skipped — use <code>#</code> to show an icon without a destination yet. External links open in a new tab.</span>
        </div>
      </section>

      {{-- ---------------- payment badges ---------------- --}}
      <section class="db-panel">
        <div class="db-panel-head"><h2>Payment method badges</h2></div>
        <div class="db-panel-body ap-stack">
          <div class="ap-rep" data-ap-rows="badges">
            @foreach ($badges as $i => $row)
              @php
                $bImg = trim((string) ($row['image'] ?? ''));
                $bTone = isset($tones[$row['tone'] ?? '']) ? $row['tone'] : 'plain';
                $bLabel = trim((string) ($row['label'] ?? ''));
              @endphp
              <div class="ap-badge-card" data-ap-item>
                <input type="hidden" name="payment_badges[{{ $i }}][image]" value="{{ $bImg }}">
                <input class="input" type="text" name="payment_badges[{{ $i }}][label]" maxlength="30" value="{{ $bLabel }}" placeholder="Label — e.g. bKash">
                <select class="select" name="payment_badges[{{ $i }}][tone]" title="Text badge colour (used when no logo image is uploaded)">
                  @foreach ($tones as $toneKey => $toneLabel)
                    <option value="{{ $toneKey }}" @selected($bTone === $toneKey)>{{ $toneLabel }}</option>
                  @endforeach
                </select>
                <span class="ap-badge-cur">
                  @if ($bImg !== '')
                    <span class="pay-badge pay-img"><img src="{{ asset('storage/'.$bImg) }}" alt="{{ $bLabel ?: 'Payment logo' }}"></span>
                  @else
                    <span class="pay-badge pay-{{ $bTone }}">{{ $bLabel !== '' ? $bLabel : 'Badge' }}</span>
                  @endif
                </span>
                <div class="ap-badge-img">
                  <span>Logo image {{ $bImg !== '' ? '(replaces the current logo)' : '(optional)' }}</span>
                  <input type="file" name="badge_images[{{ $i }}]" accept="image/png,image/jpeg,image/webp,image/svg+xml">
                  @if ($bImg !== '')
                    <label class="ap-check" style="font-weight:500;font-size:12px;"><input type="checkbox" name="remove_badge_image[{{ $i }}]" value="1"> Remove logo — use the text badge</label>
                  @endif
                </div>
                <button class="ap-remove" type="button" data-ap-remove title="Remove badge" aria-label="Remove badge">×</button>
              </div>
            @endforeach
          </div>
          <div>
            <button class="ap-add" type="button" data-ap-add="badge" data-ap-target="[data-ap-rows='badges']">＋ Add payment badge</button>
          </div>
          <span class="ap-hint">Two ways to show a payment method: a <b>coloured text badge</b> (pick a colour preset, e.g. bKash pink) or an <b>uploaded logo</b> — PNG / JPG / WebP / SVG up to 2 MB, white/transparent background works best at about 120×44 px. When a logo is uploaded it replaces the text badge. The footer shows them in this order.</span>
        </div>
        <div class="db-panel-body ap-savebar">
          <span class="ap-hint" style="margin:0;">The footer social icons and payment row update instantly.</span>
          <button class="btn btn-orange" type="submit">Save Social &amp; Payments</button>
        </div>
      </section>
    </div>

    <div class="ap-stack" style="gap:16px;">
      <section class="db-panel">
        <div class="db-panel-head"><h2>Footer preview</h2></div>
        <div class="db-panel-body ap-stack" style="background:#16202e;border-radius:12px;padding:18px;margin:14px;">
          <div style="color:#dfe5ec;font-size:12px;font-weight:700;letter-spacing:.6px;text-transform:uppercase;opacity:.7;">Social icons</div>
          <div class="f-social" style="margin-top:0;">
            @forelse ($socialLinks as $row)
              @if (isset($networks[$row['network'] ?? '']) && trim((string) ($row['url'] ?? '')) !== '')
                <a href="{{ \App\Support\SiteAppearance::href($row['url']) }}" aria-label="{{ $networks[$row['network']] }}" onclick="return false;">@include('partials.public.social-icon', ['network' => $row['network']])</a>
              @endif
            @empty
              <span style="color:#8a919d;font-size:12.5px;">No social links yet.</span>
            @endforelse
          </div>
          <div style="color:#dfe5ec;font-size:12px;font-weight:700;letter-spacing:.6px;text-transform:uppercase;opacity:.7;margin-top:8px;">Payment badges</div>
          <div class="pay-row">
            @forelse ($badges as $row)
              @php $pImg = trim((string) ($row['image'] ?? '')); $pTone = isset($tones[$row['tone'] ?? '']) ? $row['tone'] : 'plain'; @endphp
              @if ($pImg !== '')
                <span class="pay-badge pay-img"><img src="{{ asset('storage/'.$pImg) }}" alt="{{ $row['label'] ?? 'Payment' }}"></span>
              @elseif (trim((string) ($row['label'] ?? '')) !== '')
                <span class="pay-badge pay-{{ $pTone }}">{{ $row['label'] }}</span>
              @endif
            @empty
              <span style="color:#8a919d;font-size:12.5px;">No payment badges yet.</span>
            @endforelse
          </div>
        </div>
        <div class="db-panel-body">
          <div class="ap-note">💡 The preview reflects the <b>saved</b> values — save to see new rows here.</div>
        </div>
      </section>
    </div>
  </form>
@endsection

@push('scripts')
<script>
  window.UT_AP_NETWORKS = @json($networks);
  window.UT_AP_TONES = @json($tones);
</script>
<script src="{{ asset('js/appearance.js') }}" defer></script>
@endpush
