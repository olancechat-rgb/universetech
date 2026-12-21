@extends('layouts.public')

@section('title', 'PC Builder — Build Your Custom PC | Universe Tech')
@section('description', 'Build your custom PC step by step with live compatibility checks. Free assembly and stress testing at Universe Tech.')

@push('styles')
<style>
    /* ---- PC builder page ---- */
    .pb-head { margin: 4px 0 16px; }
    .pb-head h1 { font-size: 26px; font-weight: 800; margin-bottom: 4px; }
    .pb-head p { color: var(--muted); font-size: 14.5px; margin: 0; }

    .pb-progress { display: flex; align-items: center; gap: 12px; margin-bottom: 16px; flex-wrap: wrap; }
    .pb-bar { flex: 1 1 220px; height: 10px; border-radius: 8px; background: var(--line); overflow: hidden; }
    .pb-bar span { display: block; height: 100%; width: 0; background: linear-gradient(90deg, var(--orange), #f9ab00); transition: width .3s; }
    .pb-progress-label { font-size: 13px; color: var(--muted); font-weight: 600; white-space: nowrap; }

    .pb-layout { display: grid; grid-template-columns: minmax(0, 1fr) 360px; gap: 16px; align-items: start; }

    .pb-steps { display: grid; gap: 14px; }
    .pb-step { background: #fff; border: 1px solid var(--line); border-radius: var(--radius-lg); box-shadow: var(--shadow-sm); overflow: hidden; }
    .pb-step-head { display: flex; align-items: center; gap: 14px; padding: 14px 16px; flex-wrap: wrap; }
    .pb-num {
      width: 38px; height: 38px; border-radius: 50%; background: var(--navy); color: #fff;
      font-weight: 800; font-size: 15px; display: flex; align-items: center; justify-content: center; flex: none;
    }
    .pb-step.done .pb-num { background: var(--green); }
    .pb-step.mismatch .pb-num { background: var(--red); }
    .pb-ico {
      width: 44px; height: 44px; border-radius: 10px; background: var(--orange-soft); color: var(--orange-600);
      display: flex; align-items: center; justify-content: center; flex: none;
    }
    .pb-t { font-weight: 800; font-size: 15.5px; }
    .pb-d { font-size: 12.5px; color: var(--muted); }
    .pb-choose { margin-left: auto; }

    .chosen-empty { padding: 0 16px 14px 72px; color: var(--faint); font-size: 13px; font-style: italic; }
    .pb-chosen { display: none; align-items: center; gap: 12px; padding: 10px 16px 14px 72px; }
    .pb-step.done .pb-chosen { display: flex; }
    .pb-step.done .chosen-empty { display: none; }
    .pb-chosen .cname { font-weight: 700; font-size: 14.5px; }
    .pb-chosen .cspec { font-size: 12.5px; color: var(--muted); }
    .pb-chosen .price { margin-left: auto; flex: none; }
    .pb-remove { background: none; border: 0; color: var(--red); font-size: 12.5px; font-weight: 600; padding: 0; flex: none; }
    .pb-remove:hover { text-decoration: underline; }

    .pb-opts { display: none; border-top: 1px solid var(--line); background: var(--bg); }
    .pb-step.open .pb-opts { display: block; }
    .pb-opts-title { padding: 10px 16px 2px; font-size: 12px; font-weight: 800; text-transform: uppercase; letter-spacing: .8px; color: var(--faint); }
    .pb-opt { display: flex; align-items: center; gap: 12px; padding: 11px 16px; background: #fff; border-top: 1px solid var(--line); }
    .pb-opt .oname { font-weight: 700; font-size: 14px; }
    .pb-opt .ospec { font-size: 12.5px; color: var(--muted); }
    .pb-opt .price { margin-left: auto; flex: none; }
    .pb-opt .btn { flex: none; }

    /* summary sidebar */
    .pb-summary { position: sticky; top: 118px; display: grid; gap: 14px; }
    .sum-panel { background: #fff; border: 1px solid var(--line); border-radius: var(--radius-lg); box-shadow: var(--shadow-sm); overflow: hidden; }
    .sum-head { padding: 14px 18px; border-bottom: 1px solid var(--line); font-weight: 800; font-size: 15.5px; display: flex; justify-content: space-between; align-items: baseline; }
    .sum-head .parts { font-size: 12.5px; color: var(--muted); font-weight: 600; }
    .sum-body { padding: 12px 18px 16px; }
    .sum-row { display: flex; justify-content: space-between; align-items: baseline; gap: 10px; padding: 7px 0; border-bottom: 1px dashed var(--line); font-size: 13.5px; }
    .sum-row .slabel { color: var(--muted); }
    .sum-row .sitem { font-weight: 600; text-align: right; }
    .sum-row .sitem.none { color: var(--faint); font-weight: 400; font-style: italic; }
    .sum-total-row { display: flex; justify-content: space-between; align-items: center; padding: 14px 0 4px; }
    .sum-total-row .tlabel { font-weight: 800; font-size: 16px; }
    .sum-total { font-size: 22px; font-weight: 800; color: var(--price); }
    .sum-note { font-size: 12.5px; color: var(--muted); margin-top: 8px; }
    .sum-actions { display: grid; gap: 10px; padding: 0 18px 18px; }

    .compat-list { list-style: none; display: grid; gap: 8px; margin: 0; }
    .compat-list li { padding: 9px 12px; border-radius: var(--radius); font-size: 13px; line-height: 1.45; display: flex; gap: 9px; }
    .compat-list li svg { flex: none; margin-top: 1px; }
    .compat-ok { background: var(--green-soft); color: #14622d; }
    .compat-warn { background: var(--yellow-soft); color: #7a5b12; }
    .compat-err { background: #fce8e6; color: var(--red); }
    .compat-idle { background: var(--bg); color: var(--muted); }

    .pb-banner { background: linear-gradient(115deg, #12406e 0%, #1a6ee0 90%); border-radius: var(--radius-lg); color: #fff; padding: 16px 20px; margin-top: 0; }
    .pb-banner .b-k { font-size: 11.5px; font-weight: 800; letter-spacing: 1.4px; text-transform: uppercase; opacity: .85; }
    .pb-banner .b-t { font-size: 16px; font-weight: 800; margin-top: 2px; }

    @media (max-width: 992px) {
      .pb-layout { grid-template-columns: 1fr; }
      .pb-summary { position: static; order: 2; }
      .pb-steps { order: 1; }
    }
    @media (max-width: 576px) {
      .pb-head h1 { font-size: 21px; }
      .pb-chosen, .chosen-empty { padding-left: 16px; }
      .pb-chosen .price { margin-left: 0; width: 100%; }
      .pb-chosen { flex-wrap: wrap; }
      .pb-opt { flex-wrap: wrap; }
      .pb-opt .price { margin-left: 0; }
      .pb-choose { margin-left: 0; width: 100%; }
    }
</style>
@endpush

@section('content')
  <!-- ============ BREADCRUMB ============ -->
  <div class="container">
    <ol class="crumbs">
      <li><a href="{{ url('/') }}">Home</a></li>
      <li class="current">PC Builder</li>
    </ol>
  </div>

  <main class="container">
    <div class="pb-head">
      <h1>PC Builder — assemble your dream machine</h1>
      <p>Pick parts step by step. We check socket, memory and power compatibility live, and our engineers assemble,
      cable-manage and stress-test the finished build free of charge at any branch.</p>
    </div>

    <div class="pb-banner">
      <div class="b-k">Assembly included</div>
      <div class="b-t">Free build, free stress test, 2-year service warranty on every custom PC over {{ \App\Support\Money::format(60000) }}</div>
    </div>

    <div class="pb-progress" style="margin-top:16px;">
      <div class="pb-bar" aria-hidden="true"><span id="pbBarFill"></span></div>
      <span class="pb-progress-label" id="pbProgressLabel">0 of 8 components selected</span>
    </div>

    <div class="pb-layout">
      <!-- ---- STEP ROWS ---- -->
      <div class="pb-steps">
        @foreach ($steps as $step)
          @php $key = $step['key']; @endphp
          <section class="pb-step" data-step="{{ $key }}">
            <div class="pb-step-head">
              <span class="pb-num">{{ $loop->index + 1 }}</span>
              <span class="pb-ico">
                @if ($key === 'cpu')
                  <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><rect x="7" y="7" width="10" height="10" rx="2"/><path d="M10 2v3M14 2v3M10 19v3M14 19v3M2 10h3M2 14h3M19 10h3M19 14h3"/></svg>
                @elseif ($key === 'mb')
                  <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M4 4h16v16H4z"/><path d="M8 8h4M8 12h8M8 16h5"/><circle cx="17" cy="9" r="1.4"/><circle cx="17" cy="14" r="1.4"/></svg>
                @elseif ($key === 'ram')
                  <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><rect x="5" y="8" width="14" height="8" rx="1.5"/><path d="M8 8v8M12 8v8M16 8v8"/><path d="M5 19h14"/></svg>
                @elseif ($key === 'storage')
                  <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><rect x="4" y="6" width="16" height="12" rx="2"/><circle cx="9" cy="12" r="2.2"/><path d="M14 10h4M14 14h4"/></svg>
                @elseif ($key === 'gpu')
                  <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><rect x="3" y="7" width="18" height="9" rx="2"/><circle cx="9" cy="11.5" r="2.4"/><circle cx="15.5" cy="11.5" r="2.4"/><path d="M5 16v3M19 16v3"/></svg>
                @elseif ($key === 'psu')
                  <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><path d="M13 2 4 14h6l-1 8 9-12h-6z"/></svg>
                @elseif ($key === 'case')
                  <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><rect x="5" y="3" width="14" height="18" rx="2"/><circle cx="12" cy="9" r="2.2"/><path d="M9 15h6M9 18h4"/></svg>
                @else
                  <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><rect x="3" y="4" width="18" height="12" rx="2"/><path d="M9 21h6M12 16v5"/></svg>
                @endif
              </span>
              <span><span class="pb-t">{{ $step['title'] }}</span><br><span class="pb-d">{{ $step['subtitle'] }}</span></span>
              <button class="btn btn-outline btn-sm pb-choose" type="button">Choose {{ explode('(', $step['title'])[0] }}</button>
            </div>
            <div class="chosen-empty">No {{ strtolower(explode('(', $step['title'])[0]) }} selected yet.</div>
            <div class="pb-chosen"><span class="cname"></span><span class="cspec"></span><span class="price"></span><button class="pb-remove" type="button">Remove</button></div>
            <div class="pb-opts">
              <div class="pb-opts-title">Available in this category ({{ $step['products']->count() }})</div>
              @if ($key === 'gpu')
                <div class="pb-opt">
                  <span><span class="oname">Skip — use integrated graphics</span><br><span class="ospec">Fine for office, browsing and study</span></span>
                  <span class="price">{{ \App\Support\Money::format(0) }}</span>
                  <button class="btn btn-sm" type="button" data-name="No discrete GPU (integrated)" data-price="0" data-spec="Integrated graphics" data-watt="100">Add</button>
                </div>
              @endif
              @foreach ($step['products'] as $opt)
                <div class="pb-opt">
                  <span>
                    <span class="oname"><a href="{{ route('public.product.show', $opt['product']->slug) }}" style="color:inherit;">{{ $opt['product']->name }}</a></span><br>
                    <span class="ospec">{{ $opt['spec'] }}</span>
                  </span>
                  <span class="price">{{ \App\Support\ProductCard::money($opt['product']->price) }}</span>
                  <button class="btn btn-sm" type="button"
                          data-name="{{ $opt['product']->name }}"
                          data-slug="{{ $opt['product']->slug }}"
                          data-price="{{ (int) $opt['product']->price }}"
                          data-spec="{{ $opt['spec'] }}"
                          @if ($opt['socket']) data-socket="{{ $opt['socket'] }}" @endif
                          @if ($opt['ram']) data-ram="{{ $opt['ram'] }}" @endif
                          @if ($opt['cap']) data-cap="{{ $opt['cap'] }}" @endif
                          @if ($opt['watt']) data-watt="{{ $opt['watt'] }}" @endif>Add</button>
                </div>
              @endforeach
            </div>
          </section>
        @endforeach
      </div>

      <!-- ---- STICKY SUMMARY SIDEBAR ---- -->
      <aside class="pb-summary" aria-label="Build summary">
        <div class="sum-panel">
          <div class="sum-head"><span>Your Build</span><span class="parts" id="sumParts">0 of 8 parts</span></div>
          <div class="sum-body">
            @foreach (['cpu' => '1 · Processor', 'mb' => '2 · Motherboard', 'ram' => '3 · RAM', 'storage' => '4 · Storage', 'gpu' => '5 · Graphics card', 'psu' => '6 · Power supply', 'case' => '7 · Casing', 'monitor' => '8 · Monitor'] as $key => $label)
              <div class="sum-row"><span class="slabel">{{ $label }}</span><span class="sitem none" id="sum-{{ $key }}">Not selected</span></div>
            @endforeach
            <div class="sum-total-row">
              <span class="tlabel">Running total</span>
              <span class="sum-total" id="sumTotal">{{ \App\Support\Money::format(0) }}</span>
            </div>
            <p class="sum-note">Free assembly, cable management and stress testing included. 0% EMI available
            on builds above {{ \App\Support\Money::format(60000) }}. Delivery 1–3 working days after assembly.</p>
          </div>
          <div class="sum-actions">
            <button class="btn btn-orange btn-lg" id="buildComplete" type="button">Build Complete — Add to Cart</button>
            <button class="btn btn-outline" id="buildPrint" type="button">Print This Build</button>
            <button class="btn btn-ghost" id="buildReset" type="button">Start Over</button>
          </div>
        </div>

        <div class="sum-panel">
          <div class="sum-head"><span>Compatibility Notes</span></div>
          <div class="sum-body">
            <ul class="compat-list" id="compatList">
              <li class="compat-idle">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><circle cx="12" cy="12" r="9"/><path d="M12 8v4M12 16h.01"/></svg>
                <span>Select components to see live compatibility checks here.</span>
              </li>
            </ul>
          </div>
        </div>
      </aside>
    </div>
  </main>
@endsection

@push('scripts')
<script>
  /* ---- PC builder behaviour: selections, running total, compatibility ---- */
  window.addEventListener('DOMContentLoaded', function () {
    var steps = Array.prototype.slice.call(document.querySelectorAll('.pb-step'));
    var selection = {};
    var fmt = function (n) { return window.UT.money(n); };

    var barFill = document.getElementById('pbBarFill');
    var progressLabel = document.getElementById('pbProgressLabel');
    var sumParts = document.getElementById('sumParts');
    var sumTotal = document.getElementById('sumTotal');
    var compatList = document.getElementById('compatList');

    var okIco = '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6 9 17l-5-5"/></svg>';
    var warnIco = '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><path d="M12 3 2 20h20L12 3z"/><path d="M12 10v4M12 17h.01"/></svg>';
    var errIco = '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><circle cx="12" cy="12" r="9"/><path d="M15 9l-6 6M9 9l6 6"/></svg>';
    var idleIco = '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><circle cx="12" cy="12" r="9"/><path d="M12 8v4M12 16h.01"/></svg>';

    steps.forEach(function (stepEl) {
      var key = stepEl.getAttribute('data-step');
      var chooseBtn = stepEl.querySelector('.pb-choose');
      if (chooseBtn) {
        var baseLabel = chooseBtn.textContent.replace(/^(Choose|Close)\s+/, '');
        chooseBtn.addEventListener('click', function () {
          var wasOpen = stepEl.classList.contains('open');
          steps.forEach(function (s) { s.classList.remove('open'); });
          if (!wasOpen) stepEl.classList.add('open');
          chooseBtn.textContent = (wasOpen ? 'Choose ' : 'Close ') + baseLabel;
        });
      }

      stepEl.querySelectorAll('.pb-opt .btn').forEach(function (btn) {
        btn.addEventListener('click', function () {
          var item = { name: btn.getAttribute('data-name'), price: parseInt(btn.getAttribute('data-price'), 10) || 0, slug: btn.getAttribute('data-slug') || null };
          ['spec', 'socket', 'ram', 'watt', 'cap'].forEach(function (attr) {
            var v = btn.getAttribute('data-' + attr);
            if (v !== null && v !== '') item[attr] = v;
          });
          selection[key] = item;
          render();
        });
      });

      var rm = stepEl.querySelector('.pb-remove');
      if (rm) rm.addEventListener('click', function () {
        delete selection[key];
        render();
      });
    });

    function render() {
      var count = 0, total = 0, mismatch = false;
      steps.forEach(function (stepEl) {
        var key = stepEl.getAttribute('data-step');
        var item = selection[key];
        var chosen = stepEl.querySelector('.pb-chosen');
        stepEl.classList.toggle('done', !!item);
        if (item) {
          count++;
          total += item.price;
          if (chosen) {
            chosen.querySelector('.cname').textContent = item.name;
            chosen.querySelector('.cspec').textContent = item.spec || '';
            chosen.querySelector('.price').textContent = item.price === 0 ? 'Included' : fmt(item.price);
          }
        }
      });

      var LABELS = { cpu: 'Processor', mb: 'Motherboard', ram: 'RAM', storage: 'Storage', gpu: 'Graphics card', psu: 'Power supply', 'case': 'Casing', monitor: 'Monitor' };
      Object.keys(LABELS).forEach(function (key) {
        var row = document.getElementById('sum-' + key);
        if (!row) return;
        var item = selection[key];
        row.textContent = item ? (item.name + ' — ' + (fmt(item.price))) : 'Not selected';
        row.classList.toggle('none', !item);
        row.classList.toggle('sitem', true);
      });

      if (sumTotal) sumTotal.textContent = fmt(total);
      if (sumParts) sumParts.textContent = count + ' of 8 parts';
      if (progressLabel) progressLabel.textContent = count + ' of 8 components selected';
      if (barFill) barFill.style.width = (count / 8 * 100) + '%';

      var notes = [];
      var cpu = selection.cpu, mb = selection.mb, ram = selection.ram, gpu = selection.gpu, psu = selection.psu;

      if (cpu && mb && cpu.socket && mb.socket) {
        if (cpu.socket !== mb.socket) {
          mismatch = true;
          notes.push({ k: 'err', t: 'CPU socket ' + cpu.socket + ' does not match motherboard socket ' + mb.socket + '. Pick an ' + cpu.socket + ' board or a matching CPU.' });
        } else {
          notes.push({ k: 'ok', t: 'CPU and motherboard sockets match (' + cpu.socket + ').' });
        }
      }
      if (ram && mb && ram.ram && mb.ram) {
        if (ram.ram !== mb.ram) {
          mismatch = true;
          notes.push({ k: 'err', t: ram.ram + ' memory will not fit this ' + mb.ram + ' motherboard. Choose a ' + mb.ram + ' kit or a ' + ram.ram + ' board.' });
        } else {
          notes.push({ k: 'ok', t: 'Memory type matches the motherboard (' + mb.ram + ').' });
        }
      }
      if (gpu && psu && gpu.watt && psu.cap) {
        var need = parseInt(gpu.watt, 10), cap = parseInt(psu.cap, 10);
        if (cap < need) {
          mismatch = true;
          notes.push({ k: 'err', t: 'The ' + psu.name + ' (' + cap + 'W) is below the recommended ' + need + 'W for the ' + gpu.name + '. Move up a PSU class.' });
        } else if (cap - need < 100) {
          notes.push({ k: 'warn', t: 'PSU headroom is tight (' + (cap - need) + 'W spare). Fine for now, but upgrades later may need a stronger unit.' });
        } else {
          notes.push({ k: 'ok', t: 'Power supply has healthy headroom (' + (cap - need) + 'W spare over the ' + need + 'W recommendation).' });
        }
      }
      if (gpu && !gpu.name.match(/integrated/i) && !mb) {
        notes.push({ k: 'warn', t: 'Pick a motherboard before the GPU — some small cases limit card length.' });
      }

      steps.forEach(function (stepEl) { stepEl.classList.remove('mismatch'); });
      if (mismatch) {
        var mbStep = document.querySelector('.pb-step[data-step="mb"]');
        if (mbStep) mbStep.classList.add('mismatch');
      }

      if (compatList) {
        if (!notes.length) {
          compatList.innerHTML = '<li class="compat-idle">' + idleIco + '<span>Select components to see live compatibility checks here.</span></li>';
        } else {
          compatList.innerHTML = notes.map(function (n) {
            return '<li class="compat-' + n.k + '">' + (n.k === 'ok' ? okIco : n.k === 'warn' ? warnIco : errIco) + '<span>' + n.t + '</span></li>';
          }).join('');
        }
      }

      sumTotal.dataset.total = total;
      sumTotal.dataset.count = count;
    }

    var buildComplete = document.getElementById('buildComplete');
    if (buildComplete) buildComplete.addEventListener('click', function () {
      var count = parseInt(sumTotal.dataset.count || '0', 10);
      if (!count) { window.UT && window.UT.toast('Pick at least one part first.'); return; }
      var picks = Object.keys(selection).map(function (k) { return selection[k]; }).filter(function (p) { return p.slug; });
      if (!picks.length) { window.UT && window.UT.toast('No purchasable parts selected yet.'); return; }
      if (window.UT && window.UT.cartAdd) {
        // sequential POSTs keep the badge count consistent
        picks.reduce(function (chain, item) {
          return chain.then(function () { return window.UT.cartAdd(item.slug, 1, item.name); });
        }, Promise.resolve())
        .then(function () { window.UT.toast('Build with ' + picks.length + ' parts added to your cart.'); });
      } else {
        alert('Build total: ' + (sumTotal ? sumTotal.textContent : '') + '\n' + picks.map(function (p) { return p.name; }).join('\n'));
      }
    });

    var buildPrint = document.getElementById('buildPrint');
    if (buildPrint) buildPrint.addEventListener('click', function () { window.print(); });

    var buildReset = document.getElementById('buildReset');
    if (buildReset) buildReset.addEventListener('click', function () {
      selection = {};
      render();
    });

    render();
  });
</script>
@endpush
