/* ==========================================================================
   Universe Tech — marketing popup (js/popup.js)
   Pure vanilla JS, no dependencies. Reads the JSON config rendered by
   partials/public/popup.blade.php, picks at most ONE popup per page view
   (sort_order is already applied server-side), honours frequency limits and
   triggers: delay | on_load | exit_intent | scroll.
   ========================================================================== */
(function () {
  'use strict';

  var root = document.getElementById('utPopupRoot');
  if (!root) return;

  var popups = [];
  try { popups = JSON.parse(root.getAttribute('data-popups') || '[]') || []; } catch (e) { popups = []; }
  if (!popups.length) return;

  var impUrl = root.getAttribute('data-impression-url') || '';
  var meta = document.querySelector('meta[name="csrf-token"]');
  var csrf = meta ? meta.getAttribute('content') : '';

  function lsGet(k) { try { return window.localStorage.getItem(k); } catch (e) { return null; } }
  function lsSet(k, v) { try { window.localStorage.setItem(k, v); } catch (e) {} }
  function ssGet(k) { try { return window.sessionStorage.getItem(k); } catch (e) { return null; } }
  function ssSet(k, v) { try { window.sessionStorage.setItem(k, v); } catch (e) {} }

  var DAY = 24 * 60 * 60 * 1000;

  function isSuppressed(p) {
    var key = 'ut_popup_' + p.id;
    var freq = p.frequency || 'once_session';
    var t;
    if (freq === 'once_session' || freq === 'once_user') {
      // once_user is filtered server-side for logged-in customers; guests fall back to once per session
      return ssGet(key) === '1';
    }
    if (freq === 'once_day') {
      t = parseInt(lsGet(key) || '0', 10);
      return t > 0 && (Date.now() - t) < DAY;
    }
    if (freq === 'once_week') {
      t = parseInt(lsGet(key) || '0', 10);
      return t > 0 && (Date.now() - t) < 7 * DAY;
    }
    return false; // always
  }

  function markSeen(p) {
    var key = 'ut_popup_' + p.id;
    var freq = p.frequency || 'once_session';
    if (freq === 'once_session' || freq === 'once_user') ssSet(key, '1');
    if (freq === 'once_day' || freq === 'once_week') lsSet(key, String(Date.now()));
  }

  // First popup (lowest sort_order) that this visitor has not already used up.
  var popup = null;
  for (var i = 0; i < popups.length; i++) {
    if (!isSuppressed(popups[i])) { popup = popups[i]; break; }
  }
  if (!popup) return;

  var shown = false;
  var timer = null;
  var lastFocus = null;
  var dialog = null;

  function el(tag, cls) {
    var node = document.createElement(tag);
    if (cls) node.className = cls;
    return node;
  }

  function cleanupTriggers() {
    if (timer) { clearTimeout(timer); timer = null; }
    document.removeEventListener('mouseout', onMouseOut);
    window.removeEventListener('scroll', onScroll);
  }

  function build() {
    var backdrop = el('div', 'ut-popup-backdrop');
    backdrop.setAttribute('data-ut-popup-backdrop', '1');

    dialog = el('div', 'ut-popup');
    dialog.setAttribute('role', 'dialog');
    dialog.setAttribute('aria-modal', 'true');
    dialog.setAttribute('aria-labelledby', 'utPopupTitle');
    dialog.setAttribute('tabindex', '-1');

    var close = el('button', 'ut-popup-close');
    close.type = 'button';
    close.setAttribute('aria-label', 'Close popup');
    close.innerHTML = '&times;';
    close.addEventListener('click', hide);
    dialog.appendChild(close);

    if (popup.image) {
      var media = el('div', 'ut-popup-media');
      var img = el('img');
      img.src = popup.image;
      img.alt = popup.title || 'Promotion';
      img.loading = 'lazy';
      media.appendChild(img);
      dialog.appendChild(media);
    }

    var content = el('div', 'ut-popup-content');
    if (popup.title) {
      var h = el('h2', 'ut-popup-title');
      h.id = 'utPopupTitle';
      h.textContent = popup.title;
      content.appendChild(h);
    }
    if (popup.body) {
      var body = el('div', 'ut-popup-body');
      body.innerHTML = popup.body;
      content.appendChild(body);
    }
    if (popup.button_text) {
      var form = el('form', 'ut-popup-form');
      form.method = 'post';
      form.action = popup.click_url;
      if (popup.new_tab) {
        form.target = '_blank';
      }
      var token = el('input');
      token.type = 'hidden';
      token.name = '_token';
      token.value = csrf;
      form.appendChild(token);

      var btn = el('button', 'ut-popup-btn');
      btn.type = 'submit';
      btn.textContent = popup.button_text;
      form.appendChild(btn);
      content.appendChild(form);
    }

    dialog.appendChild(content);
    backdrop.addEventListener('click', hide);
    root.appendChild(backdrop);
    root.appendChild(dialog);
  }

  function trackImpression() {
    if (!impUrl) return;
    var url = impUrl.replace('__ID__', encodeURIComponent(String(popup.id)));
    try {
      fetch(url, {
        method: 'POST',
        credentials: 'same-origin',
        keepalive: true,
        headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json', 'Content-Type': 'application/json' },
        body: '{}'
      });
    } catch (e) { /* tracking must never break the page */ }
  }

  function onKeyDown(e) {
    if (e.key === 'Escape' || e.keyCode === 27) { hide(); return; }
    if ((e.key === 'Tab' || e.keyCode === 9) && dialog) {
      var focusables = dialog.querySelectorAll('button, [href], input, select, textarea, [tabindex]:not([tabindex="-1"])');
      if (!focusables.length) return;
      var first = focusables[0], last = focusables[focusables.length - 1];
      if (e.shiftKey && document.activeElement === first) { e.preventDefault(); last.focus(); }
      else if (!e.shiftKey && document.activeElement === last) { e.preventDefault(); first.focus(); }
    }
  }

  function show() {
    if (shown) return;
    shown = true;
    cleanupTriggers();

    lastFocus = document.activeElement;
    build();
    root.hidden = false;
    root.removeAttribute('hidden');
    document.documentElement.classList.add('ut-popup-lock');
    document.addEventListener('keydown', onKeyDown);
    try { dialog.focus(); } catch (e) {}

    markSeen(popup);
    trackImpression();
  }

  function hide() {
    root.hidden = true;
    root.setAttribute('hidden', '');
    document.documentElement.classList.remove('ut-popup-lock');
    document.removeEventListener('keydown', onKeyDown);
    if (lastFocus && typeof lastFocus.focus === 'function') {
      try { lastFocus.focus(); } catch (e) {}
    }
  }

  function onScroll() {
    var doc = document.documentElement;
    var max = doc.scrollHeight - window.innerHeight;
    if (max <= 0) { show(); return; }
    var pct = (window.scrollY || doc.scrollTop || 0) / max * 100;
    if (pct >= (parseInt(popup.trigger_value, 10) || 50)) show();
  }

  function onMouseOut(e) {
    if (!e.relatedTarget && (e.clientY === undefined || e.clientY <= 0)) show();
  }

  function arm() {
    var type = popup.trigger_type || 'delay';
    var value = parseInt(popup.trigger_value, 10) || 0;

    if (type === 'on_load') {
      timer = setTimeout(show, 350);
    } else if (type === 'scroll') {
      window.addEventListener('scroll', onScroll, { passive: true });
      onScroll();
    } else if (type === 'exit_intent') {
      var touch = ('ontouchstart' in window) || (navigator.maxTouchPoints > 0);
      if (touch) {
        // no mouse to leave the window — show after a short fallback delay
        timer = setTimeout(show, Math.max(5, value || 15) * 1000);
      } else {
        document.addEventListener('mouseout', onMouseOut);
      }
    } else { // delay
      timer = setTimeout(show, Math.max(0, value) * 1000);
    }
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', arm);
  } else {
    arm();
  }
})();
