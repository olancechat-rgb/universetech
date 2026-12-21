/* ==========================================================================
   Universe Tech — Public site behaviours (js/main.js)
   - Mobile menu / off-canvas category drawer
   - Hero slider (auto-advance, dots, arrows, swipe)
   - Product-row scroll arrows
   - Quantity steppers
   - Add-to-cart -> toast + persisted cart badge (localStorage)
   - Tab switcher, accordion
   - Simple client-side filter for listing pages
   Vanilla JS only, no dependencies, works from file://.
   ========================================================================== */
(function () {
  'use strict';

  var UT = window.UT = window.UT || {};

  /* ---------- 1. Off-canvas drawer (mobile menu) ---------- */
  function initDrawer() {
    var toggle = document.getElementById('menuToggle');
    var backdrop = document.querySelector('.drawer-backdrop');
    var close = document.querySelector('.drawer-close');

    function open(state) { document.body.classList.toggle('drawer-open', state); }
    if (toggle) toggle.addEventListener('click', function () { open(true); });
    if (backdrop) backdrop.addEventListener('click', function () { open(false); });
    if (close) close.addEventListener('click', function () { open(false); });
    document.addEventListener('keydown', function (e) {
      if (e.key === 'Escape') open(false);
    });
  }

  /* ---------- 2. Hero slider ---------- */
  function initHeroSlider() {
    var root = document.querySelector('.hero-slider');
    if (!root) return;
    var slides = Array.prototype.slice.call(root.querySelectorAll('.hero-slide'));
    if (slides.length < 2) return;

    var dotsBox = root.querySelector('.hs-dots');
    var dots = [];
    if (dotsBox) {
      slides.forEach(function (_, i) {
        var b = document.createElement('button');
        b.className = 'hs-dot' + (i === 0 ? ' active' : '');
        b.setAttribute('aria-label', 'Go to slide ' + (i + 1));
        b.addEventListener('click', function () { go(i); restart(); });
        dotsBox.appendChild(b);
        dots.push(b);
      });
    }

    var index = 0, timer = null;

    function render() {
      slides.forEach(function (s, i) { s.classList.toggle('active', i === index); });
      dots.forEach(function (d, i) { d.classList.toggle('active', i === index); });
    }
    function go(i) { index = (i + slides.length) % slides.length; render(); }
    function next() { go(index + 1); }
    function prev() { go(index - 1); }
    function start() { timer = setInterval(next, 5000); }
    function stop() { if (timer) { clearInterval(timer); timer = null; } }
    function restart() { stop(); start(); }

    var nextBtn = root.querySelector('.hs-next');
    var prevBtn = root.querySelector('.hs-prev');
    if (nextBtn) nextBtn.addEventListener('click', function () { next(); restart(); });
    if (prevBtn) prevBtn.addEventListener('click', function () { prev(); restart(); });

    root.addEventListener('mouseenter', stop);
    root.addEventListener('mouseleave', start);

    /* basic swipe on touch pointers */
    var x0 = null;
    root.addEventListener('pointerdown', function (e) { x0 = e.clientX; stop(); });
    root.addEventListener('pointerup', function (e) {
      if (x0 === null) return;
      var dx = e.clientX - x0;
      if (dx > 40) prev(); else if (dx < -40) next();
      x0 = null; start();
    });

    render();
    start();
  }

  /* ---------- 3. Product-row scroll arrows ---------- */
  function initRowArrows() {
    document.querySelectorAll('.prow-arrow').forEach(function (btn) {
      var track = btn.parentElement.querySelector('.prow-track');
      if (!track) return;
      btn.addEventListener('click', function () {
        var card = track.querySelector('.pcard, .brand-tile, .feat-tile');
        var step = card ? card.getBoundingClientRect().width + 14 : 300;
        track.scrollBy({ left: btn.classList.contains('prev') ? -step : step });
      });
    });
  }

  /* ---------- 4. Quantity steppers ---------- */
  function initQty() {
    document.querySelectorAll('.qty').forEach(function (box) {
      var minus = box.querySelector('.qty-minus');
      var plus = box.querySelector('.qty-plus');
      var input = box.querySelector('.qty-input');
      if (!input) return;
      function set(v) {
        v = Math.max(1, Math.min(999, v || 1));
        input.value = v;
        box.dispatchEvent(new CustomEvent('qtychange', { bubbles: true, detail: v }));
      }
      if (minus) minus.addEventListener('click', function () { set(parseInt(input.value, 10) - 1); });
      if (plus) plus.addEventListener('click', function () { set(parseInt(input.value, 10) + 1); });
      input.addEventListener('change', function () { set(parseInt(input.value, 10)); });
    });
  }

  /* ---------- 5. Cart badge + toast (localStorage) ---------- */
  var CART_KEY = 'ut-cart-count';
  var COMPARE_KEY = 'ut-compare-count';

  function getCount(key) {
    var v = null;
    try { v = window.localStorage.getItem(key); } catch (e) { /* file:// may block storage */ }
    return v === null ? 0 : (parseInt(v, 10) || 0);
  }
  function setCount(key, n) {
    try { window.localStorage.setItem(key, String(n)); } catch (e) { /* ignore */ }
  }
  function paintBadges() {
    var sc = window.UT && window.UT.serverCounts;
    var cart = (sc && typeof sc.cart === 'number') ? sc.cart : getCount(CART_KEY);
    var cmp = (sc && typeof sc.compare === 'number') ? sc.compare : getCount(COMPARE_KEY);
    document.querySelectorAll('.js-cart-count').forEach(function (el) { el.textContent = cart; });
    document.querySelectorAll('.js-compare-count').forEach(function (el) { el.textContent = cmp; });
  }

  var toastEl = null, toastTimer = null;
  UT.toast = function (msg) {
    if (!toastEl) {
      toastEl = document.createElement('div');
      toastEl.className = 'toast';
      toastEl.setAttribute('role', 'status');
      toastEl.innerHTML =
        '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" ' +
        'stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round">' +
        '<path d="M20 6 9 17l-5-5"/></svg><span></span>';
      document.body.appendChild(toastEl);
    }
    toastEl.querySelector('span').textContent = msg;
    toastEl.classList.add('show');
    clearTimeout(toastTimer);
    toastTimer = setTimeout(function () { toastEl.classList.remove('show'); }, 2800);
  };

  UT.cart = {
    add: function (name) {
      var n = getCount(CART_KEY) + 1;
      setCount(CART_KEY, n);
      paintBadges();
      UT.toast('Added to cart: ' + name);
    },
    count: function () { return getCount(CART_KEY); }
  };

  function initAddToCart() {
    document.querySelectorAll('.js-add-cart').forEach(function (btn) {
      btn.addEventListener('click', function () {
        var name = btn.getAttribute('data-name');
        if (!name) {
          var card = btn.closest('.pcard');
          var t = card && card.querySelector('.pcard-name');
          name = t ? t.textContent.trim() : 'Item';
        }
        UT.cart.add(name);
      });
    });
  }

  /* ---------- 6. Tabs ---------- */
  function initTabs() {
    document.querySelectorAll('[data-tabs]').forEach(function (group) {
      group.querySelectorAll('.tab-btn[data-tab]').forEach(function (btn) {
        btn.addEventListener('click', function () {
          var id = btn.getAttribute('data-tab');
          group.querySelectorAll('.tab-btn').forEach(function (b) { b.classList.toggle('active', b === btn); });
          var scope = group.parentElement || document;
          scope.querySelectorAll('.tab-panel').forEach(function (p) {
            p.classList.toggle('active', p.id === id);
          });
        });
      });
    });
  }

  /* ---------- 7. Accordions ---------- */
  function initAccordion() {
    document.querySelectorAll('.acc-head').forEach(function (head) {
      head.addEventListener('click', function () {
        var item = head.closest('.acc-item');
        var box = head.closest('.accordion');
        var single = box && box.hasAttribute('data-single');
        if (single && !item.classList.contains('open')) {
          box.querySelectorAll('.acc-item.open').forEach(function (o) { o.classList.remove('open'); });
        }
        item.classList.toggle('open');
      });
    });
  }

  /* ---------- 8. Simple client-side filter (listing pages) ---------- */
  function initFilter() {
    /* keyword: <input class="js-filter-input" data-target="#productGrid"> */
    document.querySelectorAll('.js-filter-input').forEach(function (input) {
      var target = document.querySelector(input.getAttribute('data-target'));
      if (!target) return;
      var items = Array.prototype.slice.call(target.children);
      input.addEventListener('input', function () {
        var q = input.value.trim().toLowerCase();
        var shown = 0;
        items.forEach(function (it) {
          var hay = (it.getAttribute('data-name') || it.textContent).toLowerCase();
          var hit = !q || hay.indexOf(q) !== -1;
          it.hidden = !hit;
          if (hit) shown++;
        });
        target.classList.toggle('is-empty', shown === 0);
        var empty = target.parentElement.querySelector('.empty');
        if (empty) empty.hidden = shown !== 0;
      });
    });

    /* category chips: .chip[data-cat] inside .filter-bar[data-target] */
    document.querySelectorAll('.filter-bar[data-target]').forEach(function (bar) {
      var target = document.querySelector(bar.getAttribute('data-target'));
      if (!target) return;
      var chips = bar.querySelectorAll('.chip[data-cat]');
      chips.forEach(function (chip) {
        chip.addEventListener('click', function () {
          chips.forEach(function (c) { c.classList.toggle('active', c === chip); });
          var val = chip.getAttribute('data-cat');
          var items = Array.prototype.slice.call(target.children);
          items.forEach(function (it) {
            var cats = (it.getAttribute('data-cat') || '').split(/\s*,\s*/);
            it.hidden = val !== 'all' && cats.indexOf(val) === -1;
          });
        });
      });
    });
  }

  /* ---------- boot ---------- */
  function boot() {
    initDrawer();
    initHeroSlider();
    initRowArrows();
    initQty();
    initAddToCart();
    initTabs();
    initAccordion();
    initFilter();
    paintBadges();
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', boot);
  } else {
    boot();
  }
})();
