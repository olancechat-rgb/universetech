@extends('layouts.admin')
@section('title', 'Settings — Universe Tech Admin')

@push('styles')
<style>
    .set-preview { border: 1px dashed #c9d2dd; border-radius: 10px; padding: 12px 14px; background: #f8fafc; }
    .set-preview-label { display: block; font-size: 11.5px; font-weight: 700; letter-spacing: .4px; text-transform: uppercase; color: #7b8490; }
    .set-preview-value { font-size: 24px; font-weight: 800; color: #17355c; margin-top: 3px; line-height: 1.2; word-break: break-word; }
    .set-preview-sub { font-size: 12.5px; color: #69707c; margin-top: 4px; }
    .set-hint { display: block; font-size: 12px; color: #8a919d; margin-top: 3px; }
</style>
@endpush

@section('content')
  <div class="db-page-head">
    <div>
      <h1>Settings</h1>
      <p>Store-wide configuration — applies instantly (cached)</p>
    </div>
    <div style="display:flex;gap:8px;flex-wrap:wrap;">
      <a class="btn btn-orange btn-sm" href="{{ route('admin.settings.payments') }}">Payment Gateways</a>
      <a class="btn btn-sm" href="{{ route('admin.transactions') }}">Transactions</a>
    </div>
  </div>

  <form method="post" action="{{ route('admin.settings.update') }}" id="settingsForm" class="set-form">
    @csrf
    <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;align-items:start;">
      @foreach ($groups as $group => $items)
        <section class="db-panel">
          <div class="db-panel-head">
            <h2>
              @if ($group === 'currency')
                Currency
              @elseif ($group === 'general')
                General &amp; Timezone
              @elseif ($group === 'pos')
                POS Terminal
              @elseif ($group === 'accounts')
                Accounts Mapping
              @else
                {{ ucfirst($group) }}
              @endif
            </h2>
          </div>
          <div class="db-panel-body" style="display:grid;gap:12px;">
            @foreach ($items as $setting)
              @php
                $key = $setting['key'];
                $label = $setting['label'];
                $type = $setting['type'];
                $hint = $setting['hint'] ?? null;
                $current = old($key, $setting['value']);
              @endphp
              <label style="display:block;">
                <span style="font-size:13.5px;font-weight:600;">{{ $label }}</span>
                @if ($type === 'bool')
                  <span style="display:flex;gap:10px;align-items:center;margin-top:4px;">
                    <input type="hidden" name="{{ $key }}" value="0">
                    <input type="checkbox" name="{{ $key }}" value="1" {{ (string) $current === '1' ? 'checked' : '' }} style="width:17px;height:17px;">
                    <span style="font-size:13px;color:#69707c;">Enabled</span>
                  </span>
                @elseif ($type === 'number')
                  <input class="input" type="number" name="{{ $key }}" value="{{ $current }}" min="{{ $setting['min'] ?? 0 }}" @if (isset($setting['max'])) max="{{ $setting['max'] }}" @endif step="{{ $setting['step'] ?? 1 }}" style="margin-top:4px;">
                @elseif ($type === 'textarea')
                  <textarea class="textarea" name="{{ $key }}" rows="3" style="margin-top:4px;min-height:84px;">{{ $current }}</textarea>
                @elseif ($type === 'select')
                  <select class="select" name="{{ $key }}" style="margin-top:4px;">
                    @foreach ($setting['options'] as $optValue => $optLabel)
                      <option value="{{ $optValue }}" {{ (string) $current === (string) $optValue ? 'selected' : '' }}>{{ $optLabel }}</option>
                    @endforeach
                  </select>
                @elseif ($type === 'timezone')
                  <select class="select" name="{{ $key }}" style="margin-top:4px;">
                    @foreach ($timezones as $tzName)
                      <option value="{{ $tzName }}" {{ (string) $current === $tzName ? 'selected' : '' }}>{{ $tzName }} ({{ \Carbon\Carbon::now($tzName)->format('P') }})</option>
                    @endforeach
                  </select>
                @else
                  <input class="input" type="text" name="{{ $key }}" value="{{ $current }}" maxlength="{{ $key === 'currency_symbol' ? '8' : ($key === 'currency_thousand_sep' ? '3' : '255') }}" style="margin-top:4px;">
                @endif
                @if ($hint)<span class="set-hint">{{ $hint }}</span>@endif
              </label>
            @endforeach

            @if ($group === 'general')
              <div class="set-preview">
                <span class="set-preview-label">Current time in this timezone</span>
                <div class="set-preview-value" id="tzPreview">{{ $clockPreview }}</div>
                <div class="set-preview-sub" id="tzDatePreview">Today is @dt(now(), 'l, d F Y')</div>
              </div>
            @endif

            @if ($group === 'currency')
              <div class="set-preview">
                <span class="set-preview-label">Live preview</span>
                <div class="set-preview-value" id="curPreview">{{ $currencyPreview }}</div>
                <div class="set-preview-sub" id="curPreviewSub"></div>
              </div>
            @endif

            @if ($group === 'payments')
              <p style="margin:0;font-size:12.5px;color:#8a919d;">Currency symbol, position and decimals are configured in the Currency panel.</p>
            @endif
          </div>
        </section>
      @endforeach
    </div>
    <div style="margin-top:16px;display:flex;gap:10px;">
      <button class="btn btn-orange" type="submit">Save All Settings</button>
    </div>
  </form>
@endsection

@push('scripts')
<script>
  (function () {
    var form = document.getElementById('settingsForm');
    if (!form) return;

    function field(name) { return form.querySelector('[name="' + name + '"]'); }

    /* Mirror of App\Support\Money::format() so the preview matches the server. */
    function fmtMoney(n) {
      var symEl = field('currency_symbol'), posEl = field('currency_position'), decEl = field('currency_decimals'),
          sepEl = field('currency_thousand_sep'), grpEl = field('currency_grouping');
      var sym = (symEl && symEl.value) ? symEl.value : '৳';
      var pos = posEl ? posEl.value : 'before';
      var dec = decEl ? Math.max(0, Math.min(4, parseInt(decEl.value || '0', 10) || 0)) : 0;
      var sep = sepEl ? sepEl.value : ',';
      var grouping = grpEl ? grpEl.value : 'south_asian';
      var v = Number(n) || 0;
      var neg = v < 0;
      v = Math.abs(v);
      var s = v.toFixed(dec);
      var dot = s.indexOf('.');
      var int = dot >= 0 ? s.slice(0, dot) : s;
      var frac = dot >= 0 ? s.slice(dot + 1) : null;
      if (sep !== '') {
        if (grouping === 'south_asian') {
          if (int.length > 3) {
            var tail = int.slice(-3), head = int.slice(0, -3);
            head = head.replace(/\B(?=(\d{2})+(?!\d))/g, function () { return sep; });
            int = head + sep + tail;
          }
        } else {
          int = int.replace(/\B(?=(\d{3})+(?!\d))/g, function () { return sep; });
        }
      }
      var num = int + (frac !== null ? '.' + frac : '');
      var out = pos === 'after' ? num + ' ' + sym : sym + num;
      return (neg ? '-' : '') + out;
    }

    function updateMoney() {
      var main = document.getElementById('curPreview');
      var sub = document.getElementById('curPreviewSub');
      if (!main) return;
      main.textContent = fmtMoney(121000);
      if (sub) sub.textContent = 'Also: ' + fmtMoney(1234567.89) + ' · ' + fmtMoney(250.5) + ' · ' + fmtMoney(0) + ' · ' + fmtMoney(-4500);
    }

    var tzSel = field('app_timezone');
    function updateTz() {
      if (!tzSel) return;
      var out = document.getElementById('tzPreview');
      var dateOut = document.getElementById('tzDatePreview');
      try {
        var now = new Date();
        var parts = new Intl.DateTimeFormat('en-GB', {
          timeZone: tzSel.value, day: '2-digit', month: 'short', year: 'numeric',
          hour: '2-digit', minute: '2-digit', second: '2-digit', hour12: true, timeZoneName: 'shortOffset'
        }).formatToParts(now);
        var map = {};
        parts.forEach(function (p) { map[p.type] = p.value; });
        if (out) out.textContent = map.day + ' ' + map.month + ' ' + map.year + ', ' + map.hour + ':' + map.minute + ':' + map.second + ' ' + (map.dayPeriod || '').toUpperCase() + ' (' + (map.timeZoneName || tzSel.value) + ')';
        var parts2 = new Intl.DateTimeFormat('en-GB', { timeZone: tzSel.value, weekday: 'long', day: '2-digit', month: 'long', year: 'numeric' }).formatToParts(now);
        var map2 = {};
        parts2.forEach(function (p) { map2[p.type] = p.value; });
        if (dateOut) dateOut.textContent = 'Today is ' + map2.weekday + ', ' + map2.day + ' ' + map2.month + ' ' + map2.year;
      } catch (e) {
        if (out) out.textContent = '—';
      }
    }

    form.addEventListener('input', updateMoney);
    form.addEventListener('change', function (e) {
      updateMoney();
      if (e.target === tzSel) updateTz();
    });
    updateMoney();
    updateTz();
    setInterval(updateTz, 1000);
  })();
</script>
@endpush
