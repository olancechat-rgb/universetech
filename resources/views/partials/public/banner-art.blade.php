{{-- Decorative SVG illustration for text-generated banners — @param string $art (mega|laptop|gamepad) --}}
@switch($art)
  @case('mega')
    <svg viewBox="0 0 200 170" width="100%" aria-hidden="true">
      <circle cx="100" cy="85" r="72" fill="none" stroke="rgba(255,255,255,.35)" stroke-width="2" stroke-dasharray="4 6"/>
      <ellipse cx="100" cy="85" rx="88" ry="30" fill="none" stroke="rgba(255,255,255,.5)" stroke-width="3" transform="rotate(-18 100 85)"/>
      <circle cx="158" cy="42" r="7" fill="#f9ab00"/>
      <circle cx="100" cy="85" r="34" fill="rgba(255,255,255,.16)"/>
      <text x="100" y="80" font-family="Segoe UI,Arial" font-size="15" font-weight="800" fill="#fff" text-anchor="middle">MEGA</text>
      <text x="100" y="99" font-family="Segoe UI,Arial" font-size="15" font-weight="800" fill="#f9ab00" text-anchor="middle">SALE</text>
      <g fill="#fff" opacity=".85">
        <circle cx="38" cy="30" r="3"/><circle cx="170" cy="120" r="2.5"/><circle cx="26" cy="120" r="2.5"/><circle cx="150" cy="14" r="2.5"/>
      </g>
    </svg>
    @break
  @case('laptop')
    <svg viewBox="0 0 200 170" width="100%" aria-hidden="true">
      <rect x="55" y="45" width="90" height="58" rx="6" fill="rgba(255,255,255,.2)" stroke="rgba(255,255,255,.6)" stroke-width="3"/>
      <rect x="66" y="56" width="68" height="36" rx="3" fill="rgba(255,255,255,.35)"/>
      <path d="M42 110 h116 l12 16 h-140 z" fill="rgba(255,255,255,.25)"/>
      <rect x="140" y="118" width="34" height="24" rx="4" fill="rgba(255,255,255,.2)" stroke="rgba(255,255,255,.5)" stroke-width="2.5"/>
      <circle cx="160" cy="26" r="6" fill="#f9ab00"/>
    </svg>
    @break
  @case('gamepad')
    <svg viewBox="0 0 200 170" width="100%" aria-hidden="true">
      <path d="M62 62 h76 a16 16 0 0 1 16 16 v34 a16 16 0 0 1 -16 16 h-18 l-8 -12 h-24 l-8 12 h-18 a16 16 0 0 1 -16 -16 v-34 a16 16 0 0 1 16 -16 z" fill="rgba(255,255,255,.2)" stroke="rgba(255,255,255,.65)" stroke-width="3"/>
      <circle cx="70" cy="92" r="7" fill="#fff" opacity=".8"/>
      <circle cx="130" cy="92" r="7" fill="#fff" opacity=".8"/>
      <rect x="90" y="86" width="20" height="12" rx="5" fill="#fff" opacity=".8"/>
      <circle cx="170" cy="30" r="6" fill="#fdeadd"/>
    </svg>
    @break
@endswitch
