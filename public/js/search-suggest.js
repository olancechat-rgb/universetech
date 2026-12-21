/* ==========================================================================
   Universe Tech — header search suggest (js/search-suggest.js)
   Typeahead for the header search input. No dependencies.
   ========================================================================== */
(function () {
  'use strict';

  var input = document.querySelector('.search input[name="q"]');
  if (!input) return;

  var form = input.closest('form');
  var box = document.createElement('div');
  box.className = 'ut-suggest';
  box.setAttribute('role', 'listbox');
  box.hidden = true;
  input.parentElement.style.position = 'relative';
  input.parentElement.appendChild(box);

  var timer = null;
  var lastQuery = '';

  function esc(s) {
    return String(s).replace(/[&<>"']/g, function (c) {
      return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
    });
  }

  function money(n) {
    return (window.UT && window.UT.money) ? window.UT.money(n) : String(n);
  }

  function render(data) {
    var items = [];
    (data.categories || []).forEach(function (c) {
      items.push('<a class="ut-sg-item ut-sg-cat" href="' + c.url + '"><span class="ut-sg-ico">⊞</span><span>' + esc(c.name) + '</span><span class="ut-sg-sub">Category</span></a>');
    });
    (data.products || []).forEach(function (p) {
      items.push('<a class="ut-sg-item" href="' + p.url + '"><span class="ut-sg-ico">▣</span><span>' + esc(p.name) + '</span><span class="ut-sg-sub">' + esc(p.brand || '') + ' · ' + money(p.price) + '</span></a>');
    });
    if (!items.length) {
      items.push('<div class="ut-sg-item ut-sg-empty">No matches — press Enter for full search</div>');
    }
    box.innerHTML = items.join('');
    box.hidden = false;
  }

  function fetchSuggest() {
    var q = input.value.trim();
    if (q === lastQuery) return;
    lastQuery = q;
    if (q.length < 2) { box.hidden = true; return; }

    fetch('/search/suggest?q=' + encodeURIComponent(q), { headers: { 'Accept': 'application/json' } })
      .then(function (r) { return r.ok ? r.json() : { products: [], categories: [] }; })
      .then(render)
      .catch(function () { box.hidden = true; });
  }

  input.addEventListener('input', function () {
    clearTimeout(timer);
    timer = setTimeout(fetchSuggest, 180);
  });

  document.addEventListener('click', function (e) {
    if (box.hidden) return;
    if (!box.contains(e.target) && e.target !== input) box.hidden = true;
  });

  input.addEventListener('focus', function () {
    if (input.value.trim().length >= 2 && box.innerHTML) box.hidden = false;
  });

  input.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') box.hidden = true;
    if (e.key === 'ArrowDown') {
      var first = box.querySelector('.ut-sg-item');
      if (first && !box.hidden) { e.preventDefault(); first.focus(); }
    }
  });

  box.addEventListener('keydown', function (e) {
    var items = Array.prototype.slice.call(box.querySelectorAll('.ut-sg-item'));
    var idx = items.indexOf(document.activeElement);
    if (e.key === 'ArrowDown' && items[idx + 1]) { e.preventDefault(); items[idx + 1].focus(); }
    if (e.key === 'ArrowUp') {
      e.preventDefault();
      if (idx > 0) items[idx - 1].focus(); else input.focus();
    }
    if (e.key === 'Escape') { box.hidden = true; input.focus(); }
  });
})();
