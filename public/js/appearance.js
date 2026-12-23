/* ============================================================
   Phase 23 — Banner Manager + Header & Footer Management (admin JS)
   Plain ES5, no dependencies. Loaded only on /admin/banners and
   /admin/appearance/* pages.
   ============================================================ */
(function () {
  'use strict';

  var seq = 0;
  function uid() { seq += 1; return 'n' + Date.now().toString(36) + seq; }
  function esc(s) {
    return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) {
      return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
    });
  }
  function closest(el, sel) {
    while (el && el !== document) { if (el.matches && el.matches(sel)) return el; el = el.parentNode; }
    return null;
  }

  /* ------------------------------------------------------------------ repeaters */

  function rowHtml(kind, i) {
    if (kind === 'topbar') {
      return '<div class="ap-row" data-ap-item>' +
        '<input class="input" type="text" name="topbar_links[' + i + '][label]" maxlength="40" placeholder="Label — e.g. About">' +
        '<input class="input" type="text" name="topbar_links[' + i + '][url]" maxlength="255" placeholder="URL — about, contact, https://…">' +
        '<button class="ap-remove" type="button" data-ap-remove title="Remove link" aria-label="Remove link">×</button></div>';
    }
    if (kind === 'branch') {
      return '<div class="ap-row" data-ap-item>' +
        '<input class="input" type="text" name="footer_branches[' + i + '][name]" maxlength="60" placeholder="Branch name — e.g. Rajshahi">' +
        '<input class="input" type="text" name="footer_branches[' + i + '][address]" maxlength="160" placeholder="Address">' +
        '<input class="input" type="text" name="footer_branches[' + i + '][phone]" maxlength="40" placeholder="Phone" style="flex:0 0 150px;">' +
        '<button class="ap-remove" type="button" data-ap-remove title="Remove branch" aria-label="Remove branch">×</button></div>';
    }
    if (kind === 'link') {
      var li = uid();
      return '<!--LINK_ROW-->' +
        '<div class="ap-row" data-ap-item>' +
        '<input class="input" type="text" name="footer_columns[__COL__][links][' + li + '][label]" maxlength="60" placeholder="Link label">' +
        '<input class="input" type="text" name="footer_columns[__COL__][links][' + li + '][url]" maxlength="255" placeholder="URL">' +
        '<button class="ap-remove" type="button" data-ap-remove title="Remove link" aria-label="Remove link">×</button></div>';
    }
    if (kind === 'social') {
      var opts = window.UT_AP_NETWORKS || {};
      var html = '';
      Object.keys(opts).forEach(function (k) { html += '<option value="' + esc(k) + '">' + esc(opts[k]) + '</option>'; });
      return '<div class="ap-row" data-ap-item>' +
        '<select class="select ap-soc-pick" name="social_links[' + i + '][network]">' + html + '</select>' +
        '<input class="input" type="text" name="social_links[' + i + '][url]" maxlength="255" placeholder="https://facebook.com/yourpage  (or # for now)">' +
        '<button class="ap-remove" type="button" data-ap-remove title="Remove network" aria-label="Remove network">×</button></div>';
    }
    if (kind === 'badge') {
      var tones = window.UT_AP_TONES || {};
      var th = '';
      Object.keys(tones).forEach(function (k) { th += '<option value="' + esc(k) + '">' + esc(tones[k]) + '</option>'; });
      return '<div class="ap-badge-card" data-ap-item>' +
        '<input type="hidden" name="payment_badges[' + i + '][image]" value="">' +
        '<input class="input" type="text" name="payment_badges[' + i + '][label]" maxlength="30" placeholder="Label — e.g. bKash">' +
        '<select class="select" name="payment_badges[' + i + '][tone]">' + th + '</select>' +
        '<div class="ap-badge-img"><span>Logo image (optional)</span><input type="file" name="badge_images[' + i + ']" accept="image/png,image/jpeg,image/webp,image/svg+xml"></div>' +
        '<button class="ap-remove" type="button" data-ap-remove title="Remove badge" aria-label="Remove badge">×</button></div>';
    }
    return '';
  }

  function colHtml(i) {
    var li = uid();
    return '<div class="ap-col" data-ap-item data-ap-col>' +
      '<div class="ap-col-head">' +
      '<input class="input" type="text" name="footer_columns[' + i + '][title]" maxlength="40" placeholder="Column title — e.g. Information">' +
      '<button class="ap-remove" type="button" data-ap-remove title="Remove column" aria-label="Remove column">×</button>' +
      '</div>' +
      '<div class="ap-links" data-ap-links>' +
      '<div class="ap-row" data-ap-item>' +
      '<input class="input" type="text" name="footer_columns[' + i + '][links][' + li + '][label]" maxlength="60" placeholder="Link label">' +
      '<input class="input" type="text" name="footer_columns[' + i + '][links][' + li + '][url]" maxlength="255" placeholder="URL">' +
      '<button class="ap-remove" type="button" data-ap-remove title="Remove link" aria-label="Remove link">×</button>' +
      '</div>' +
      '</div>' +
      '<div><button class="ap-add" type="button" data-ap-add="link">＋ Add link</button></div>' +
      '</div>';
  }

  function nextColIndex() {
    // find the highest numeric footer_columns index currently in the DOM so new columns never collide
    var max = 0;
    document.querySelectorAll('[name^="footer_columns["]').forEach(function (el) {
      var m = /^footer_columns\[([^\]]+)\]/.exec(el.getAttribute('name'));
      if (m) { var n = parseInt(m[1], 10); if (!isNaN(n) && n > max) max = n; }
    });
    return String(max + 1) + 'x' + uid();
  }

  document.addEventListener('click', function (e) {
    var addBtn = closest(e.target, '[data-ap-add]');
    if (addBtn) {
      e.preventDefault();
      var kind = addBtn.getAttribute('data-ap-add');
      if (kind === 'col') {
        var box = document.querySelector('[data-ap-cols]');
        if (box) { box.insertAdjacentHTML('beforeend', colHtml(nextColIndex())); }
        return;
      }
      if (kind === 'link') {
        var col = closest(addBtn, '[data-ap-col]');
        var links = col ? col.querySelector('[data-ap-links]') : null;
        if (links && col) {
          var m = /footer_columns\[([^\]]+)\]/.exec(col.querySelector('[name^="footer_columns["]').getAttribute('name'));
          var ci = m ? m[1] : uid();
          links.insertAdjacentHTML('beforeend', rowHtml('link', uid()).replace('<!--LINK_ROW-->', '').replace(/__COL__/g, ci));
        }
        return;
      }
      var host = addBtn.parentNode;
      var row = rowHtml(kind, uid());
      var target = addBtn.getAttribute('data-ap-target');
      if (target && document.querySelector(target)) {
        document.querySelector(target).insertAdjacentHTML('beforeend', row);
      } else if (host) {
        host.insertAdjacentHTML('beforebegin', row);
      }
      return;
    }

    var rm = closest(e.target, '[data-ap-remove]');
    if (rm) {
      e.preventDefault();
      var item = closest(rm, '[data-ap-item]');
      if (item) { item.parentNode.removeChild(item); }
    }
  });

  /* ------------------------------------------------------------------ file → image preview (logo, favicon, OG image) */

  document.querySelectorAll('input[type="file"][data-ap-preview]').forEach(function (input) {
    input.addEventListener('change', function () {
      var key = input.getAttribute('data-ap-preview');
      var img = document.querySelector('[data-ap-pv-img="' + key + '"]');
      var empty = document.querySelector('[data-ap-pv-empty="' + key + '"]');
      var f = input.files && input.files[0];
      if (!f || !img) { return; }
      var reader = new FileReader();
      reader.onload = function (ev) {
        img.src = ev.target.result;
        img.classList.remove('bn-hidden');
        if (empty) { empty.classList.add('bn-hidden'); }
      };
      reader.readAsDataURL(f);
    });
  });

  /* ------------------------------------------------------------------ SEO live preview */

  var seoBox = document.querySelector('[data-seo-form]');
  if (seoBox) {
    var pvTitle = document.querySelector('[data-seo-pv="title"]');
    var pvDesc = document.querySelector('[data-seo-pv="desc"]');
    var pvUrl = document.querySelector('[data-seo-pv="url"]');
    var pvCardTitle = document.querySelector('[data-seo-pv="card-title"]');
    var pvCardDesc = document.querySelector('[data-seo-pv="card-desc"]');
    var pvCardImg = document.querySelector('[data-seo-card-img]');
    var defTitle = seoBox.getAttribute('data-default-title') || '';
    var defDesc = seoBox.getAttribute('data-default-desc') || '';
    var homeUrl = (seoBox.getAttribute('data-url') || '').replace(/\/$/, '');

    var syncSeo = function () {
      var t = seoBox.querySelector('[name="seo_meta_title"]');
      var d = seoBox.querySelector('[name="seo_meta_description"]');
      var tv = (t && t.value.trim()) || defTitle;
      var dv = (d && d.value.trim()) || defDesc;
      var url = homeUrl + '/category/laptop';
      if (pvTitle) { pvTitle.textContent = tv; }
      if (pvDesc) { pvDesc.textContent = dv; }
      if (pvUrl) { pvUrl.textContent = url.replace(/^https?:\/\//, '').replace(/\/$/, '') + ' › category › laptop'; }
      if (pvCardTitle) { pvCardTitle.textContent = tv; }
      if (pvCardDesc) { pvCardDesc.textContent = dv; }
    };
    seoBox.addEventListener('input', syncSeo);
    var ogFile = seoBox.querySelector('input[name="og_image"]');
    if (ogFile && pvCardImg) {
      ogFile.addEventListener('change', function () {
        var f = ogFile.files && ogFile.files[0];
        if (!f) { return; }
        var r = new FileReader();
        r.onload = function (ev) { pvCardImg.style.backgroundImage = 'url(' + ev.target.result + ')'; pvCardImg.textContent = ''; };
        r.readAsDataURL(f);
      });
    }
  }

  /* ------------------------------------------------------------------ banner manager form */

  var form = document.getElementById('bnForm');
  if (!form) { return; }

  var q = function (s) { return form.querySelector(s); };
  var qa = function (s) { return Array.prototype.slice.call(form.querySelectorAll(s)); };
  var slide = q('[data-bn-pv-slide]');
  var side = q('[data-bn-pv-side]');
  var pvImg = q('[data-bn-pv-img]');
  var copy = q('[data-bn-pv-copy]');
  var artWrap = q('[data-bn-pv-art]');
  var posSel = q('select[name="position"]');
  var posHint = q('[data-bn-pos-hint]');
  var mainWrap = q('[data-bn-pv-main-wrap]');
  var sideWrap = q('[data-bn-pv-side-wrap]');
  var plan = q('[data-bn-pv-plan]');
  var hints = window.UT_BN_POSITION_HINTS || {};

  function field(name) { return form.querySelector('[name="' + name + '"]'); }
  function val(name) { var el = field(name); return el ? String(el.value || '').trim() : ''; }
  function checkedVal(name) { var el = form.querySelector('[name="' + name + '"]:checked'); return el ? el.value : ''; }
  function escHtml(s) {
    return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) {
      return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
    });
  }
  function br(s) { return escHtml(s).replace(/\r?\n/g, '<br>'); }

  function toneCss() {
    var c = form.querySelector('input[name="tone"]:checked');
    return c ? c.getAttribute('data-css') : 'linear-gradient(115deg, #16202e 0%, #1d3a5f 60%, #1a6ee0 130%)';
  }

  function renderBanner() {
    var mode = checkedVal('mode') || 'text';
    var css = toneCss();
    var isImage = mode === 'image';
    var isSide = posSel && posSel.value !== 'hero_main';

    if (slide) { slide.style.background = css; }
    if (side) { side.style.background = css; }
    var textBox = q('[data-bn-text]');
    var imgBox = q('[data-bn-image]');
    if (textBox) { textBox.classList.toggle('bn-hidden', isImage); }
    if (imgBox) { imgBox.classList.toggle('bn-hidden', !isImage); }
    if (mainWrap) { mainWrap.classList.toggle('bn-hidden', isSide); }
    if (plan) { plan.classList.toggle('bn-hidden', !isSide); }
    if (sideWrap) { sideWrap.classList.toggle('bn-hidden', !isSide); }

    if (copy) { copy.classList.toggle('bn-hidden', isImage); }
    var hasImg = !!(pvImg && pvImg.getAttribute('src'));
    if (pvImg) { pvImg.classList.toggle('bn-hidden', !(isImage && hasImg)); }

    if (artWrap) {
      var art = val('art');
      artWrap.classList.toggle('bn-hidden', isImage || !art);
      qa('[data-bn-art-svg]').forEach(function (el) {
        el.classList.toggle('bn-hidden', el.getAttribute('data-bn-art-svg') !== art);
      });
    }

    ['badge', 'sub', 'cta'].forEach(function (k) {
      var v = val(k === 'sub' ? 'subtitle' : (k === 'cta' ? 'cta_label' : 'badge'));
      var a = slide ? slide.querySelector('[data-bn-pv="' + k + '"]') : null;
      if (a) { a.textContent = v; a.classList.toggle('bn-hidden', v === ''); }
      var b = side ? side.querySelector('[data-bn-pvs="' + k + '"]') : null;
      if (b) { b.textContent = v || b.getAttribute('data-ph') || ''; }
      if (plan) { var pl = plan.querySelector('[data-bn-pvs="' + k + '"]'); if (pl) { pl.textContent = v || pl.getAttribute('data-ph') || ''; } }
    });

    var titleVal = field('title') ? String(field('title').value).replace(/\s+$/, '') : '';
    var st = slide ? slide.querySelector('[data-bn-pv="title"]') : null;
    if (st) { st.innerHTML = br(titleVal || 'Your headline here'); }
    var ss = side ? side.querySelector('[data-bn-pvs="title"]') : null;
    if (ss) { ss.innerHTML = br(titleVal || 'Your headline'); }

    if (posHint) { posHint.textContent = hints[posSel ? posSel.value : ''] || ''; }
  }

  form.addEventListener('input', renderBanner);
  form.addEventListener('change', function (e) {
    if (e.target && e.target.matches('input[type="file"][name="image"]')) { return; }
    renderBanner();
  });

  var fileInput = q('input[type="file"][name="image"]');
  if (fileInput) {
    fileInput.addEventListener('change', function () {
      var f = fileInput.files && fileInput.files[0];
      var prev = q('[data-bn-img-prev]');
      var nameEl = q('[data-bn-img-name]');
      var drop = q('[data-bn-drop]');
      if (!f) { return; }
      if (nameEl) { nameEl.textContent = f.name + ' · ' + Math.max(1, Math.round(f.size / 1024)) + ' KB'; }
      if (drop) { drop.classList.add('has-file'); }
      var reader = new FileReader();
      reader.onload = function (ev) {
        if (pvImg) { pvImg.setAttribute('src', ev.target.result); }
        if (prev) { prev.setAttribute('src', ev.target.result); prev.classList.remove('bn-hidden'); }
        renderBanner();
      };
      reader.readAsDataURL(f);
    });
  }

  /* REMOVE IMAGE checkbox: hide the current preview image */
  var removeImg = q('input[name="remove_image"]');
  if (removeImg) {
    removeImg.addEventListener('change', function () {
      if (removeImg.checked && pvImg) { pvImg.removeAttribute('src'); }
      renderBanner();
    });
  }

  renderBanner();
})();
