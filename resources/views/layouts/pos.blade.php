@php
    $posUser = auth('admin')->user();
    $posShift = $shift ?? null;
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="csrf-token" content="{{ csrf_token() }}">
  <title>@yield('title', 'POS Terminal — Universe Tech')</title>
  <link rel="icon" type="image/svg+xml" href="{{ asset('assets/favicon.svg') }}">
  <link rel="stylesheet" href="{{ asset('css/style.css') }}">
  <link rel="stylesheet" href="{{ asset('css/pos.css') }}">
  @stack('styles')
</head>
<body class="pos-body">

<header class="pos-topbar">
  <div class="pos-topbar-left">
    <a class="pos-brand" href="{{ route('admin.pos.terminal') }}">
      <span class="pos-brand-mark">UT</span>
      <span class="pos-brand-text"><b>Universe Tech</b><small>Point of Sale</small></span>
    </a>
    @if ($posShift)
      <span class="pos-top-chip" title="Warehouse">
        <svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 21V8l9-5 9 5v13"/><path d="M3 21h18"/><path d="M9 21v-7h6v7"/></svg>
        {{ $posShift->warehouse?->name ?? 'Warehouse' }}
      </span>
      <span class="pos-top-chip pos-top-shift">Shift {{ $posShift->shift_no }}</span>
    @endif
  </div>
  <div class="pos-topbar-right">
    @if ($posShift)
      <span class="pos-top-meta">Cashier <b>{{ $posUser?->name }}</b></span>
    @endif
    <span class="pos-clock" id="posClock">--:--:--</span>
    @if ($posShift)
      <a class="pos-top-link" href="{{ route('admin.pos.sales') }}">POS Sales</a>
      <a class="pos-top-link" href="{{ route('admin.pos.shifts') }}">Shifts</a>
      <button class="pos-top-link pos-top-close" type="button" data-open="posCloseModal">Close Shift</button>
    @endif
    <a class="pos-top-link pos-top-exit" href="{{ route('admin.dashboard') }}">Exit</a>
  </div>
</header>

<div class="pos-alerts">
  @include('partials.public.alerts')
</div>

@yield('content')

@if ($posShift)
  {{-- Close Shift modal — expected = opening + cash sales − cash refunds --}}
  <div class="pos-modal" id="posCloseModal" hidden>
    <div class="pos-modal-card">
      <div class="pos-modal-head">
        <h3>Close Shift — {{ $posShift->shift_no }}</h3>
        <button type="button" class="pos-modal-x" data-close="posCloseModal" aria-label="Close">✕</button>
      </div>
      <form method="post" action="{{ route('admin.pos.shift.close') }}" class="pos-modal-body" id="posCloseForm"
            data-opening="{{ (float) $posShift->opening_cash }}"
            data-cash="{{ (float) $posShift->cash_sales }}"
            data-refunds="{{ (float) $posShift->refunds_total }}">
        @csrf
        <div class="pos-close-facts">
          <div><span>Opening cash</span><b>{{ \App\Support\Money::format($posShift->opening_cash) }}</b></div>
          <div><span>Cash sales</span><b>+ {{ \App\Support\Money::format($posShift->cash_sales) }}</b></div>
          <div><span>Other tenders (bKash / Card / Bank)</span><b>{{ \App\Support\Money::format($posShift->other_sales) }}</b></div>
          <div><span>Cash refunds</span><b>− {{ \App\Support\Money::format($posShift->refunds_total) }}</b></div>
          <div class="grand"><span>Expected in drawer</span><b>{{ \App\Support\Money::format($posShift->runningExpected()) }}</b></div>
        </div>
        <label class="pos-field"><span>Counted cash in drawer</span>
          <input class="input" type="number" step="0.01" min="0" name="counted_cash" id="posCountedCash" required placeholder="0.00" autocomplete="off">
        </label>
        <div class="pos-close-diff" id="posCloseDiff">Difference: —</div>
        <label class="pos-field"><span>Note (optional)</span>
          <input class="input" type="text" name="note" maxlength="500" placeholder="e.g. drawer short by 50, extra change given">
        </label>
        <div class="pos-modal-actions">
          <button type="button" class="btn btn-ghost" data-close="posCloseModal">Cancel</button>
          <button type="submit" class="btn pos-btn-danger">Confirm Close Shift</button>
        </div>
        <p class="pos-modal-hint">Closing locks the shift. The expected, counted and difference figures are saved to the shift report.</p>
      </form>
    </div>
  </div>
@endif

<script>
  (function () {
    var clock = document.getElementById('posClock');
    function tick() {
      if (!clock) return;
      var d = new Date();
      function p(n) { return n < 10 ? '0' + n : '' + n; }
      clock.textContent = p(d.getHours()) + ':' + p(d.getMinutes()) + ':' + p(d.getSeconds());
    }
    tick();
    setInterval(tick, 1000);

    document.addEventListener('click', function (e) {
      var opener = e.target.closest('[data-open]');
      if (opener) {
        var m = document.getElementById(opener.getAttribute('data-open'));
        if (m) { m.hidden = false; var f = m.querySelector('input,select,textarea'); if (f) setTimeout(function () { f.focus(); }, 40); }
      }
      var closer = e.target.closest('[data-close]');
      if (closer) {
        var c = document.getElementById(closer.getAttribute('data-close'));
        if (c) c.hidden = true;
      }
      if (e.target.classList && e.target.classList.contains('pos-modal')) e.target.hidden = true;
    });
    document.addEventListener('keydown', function (e) {
      if (e.key === 'Escape') {
        document.querySelectorAll('.pos-modal:not([hidden])').forEach(function (m) { m.hidden = true; });
      }
    });

    var form = document.getElementById('posCloseForm');
    if (form) {
      var expected = Number(form.dataset.opening) + Number(form.dataset.cash) - Number(form.dataset.refunds);
      var counted = document.getElementById('posCountedCash');
      var diffEl = document.getElementById('posCloseDiff');
      var symbol = @json(\App\Support\Money::symbol());
      function fmt(v) {
        var n = Math.abs(v).toLocaleString('en-IN', { maximumFractionDigits: 2 });
        return (v < 0 ? '−' : '') + symbol + n;
      }
      function updateDiff() {
        if (counted.value === '') { diffEl.textContent = 'Difference: —'; diffEl.className = 'pos-close-diff'; return; }
        var diff = Math.round((Number(counted.value) - expected) * 100) / 100;
        diffEl.textContent = 'Difference: ' + fmt(diff) + (diff === 0 ? ' — perfectly balanced' : (diff > 0 ? ' — over' : ' — short'));
        diffEl.className = 'pos-close-diff ' + (diff === 0 ? 'ok' : (diff > 0 ? 'over' : 'short'));
      }
      counted.addEventListener('input', updateDiff);
    }
  })();
</script>
@stack('scripts')
</body>
</html>
