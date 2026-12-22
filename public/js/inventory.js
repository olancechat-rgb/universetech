/* Phase 12 — inventory document forms: product picker + dynamic lines (adjustment / transfer / PO) */
(function () {
  'use strict';

  function fmtMoney(value, symbol) {
    // Shared formatter (js/money.js) mirrors Settings → Currency; fall back to a simple symbol+n when not loaded.
    if (window.UT && typeof window.UT.money === 'function') return window.UT.money(value);
    var n = isFinite(value) ? value : 0;
    return symbol + Number(n).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
  }

  function el(tag, attrs, children) {
    var node = document.createElement(tag);
    if (attrs) {
      Object.keys(attrs).forEach(function (k) {
        if (k === 'text') { node.textContent = attrs[k]; return; }
        if (k === 'class') { node.className = attrs[k]; return; }
        node.setAttribute(k, attrs[k]);
      });
    }
    (children || []).forEach(function (c) { if (c) node.appendChild(c); });
    return node;
  }

  function flash(tr) {
    tr.classList.remove('inv-flash');
    void tr.offsetWidth;
    tr.classList.add('inv-flash');
  }

  document.querySelectorAll('[data-inv-form]').forEach(function (form) {
    var mode = form.getAttribute('data-mode');
    var searchUrl = form.getAttribute('data-search-url');
    var symbol = form.getAttribute('data-currency') || '\u09F3';
    var input = form.querySelector('[data-inv-search]');
    var results = form.querySelector('[data-inv-results]');
    var rows = form.querySelector('[data-inv-rows]');
    var emptyEl = form.querySelector('[data-inv-empty]');
    var whSelect = form.querySelector('[data-inv-warehouse]');
    var typeSelect = form.querySelector('[data-inv-type]');
    if (!input || !results || !rows) return;

    var timer = null, controller = null, lastItems = [];

    var HINTS = {
      adjustment: 'Enter a positive number to add stock, or a negative number to remove it.',
      damage: 'Damages always subtract from stock — just enter the quantity.',
      opening: 'Opening stock always adds to stock — just enter the quantity.',
      'return': 'Enter + for restocked items, or − for a write-off.'
    };

    function refreshHint() {
      var hint = form.querySelector('[data-inv-mode-hint]');
      if (!hint || !typeSelect) return;
      hint.textContent = HINTS[typeSelect.value] || '';
    }

    function nextIndex() {
      var max = -1;
      rows.querySelectorAll('[data-inv-row]').forEach(function (tr) {
        var idx = parseInt(tr.getAttribute('data-inv-row'), 10);
        if (!isNaN(idx) && idx > max) max = idx;
      });
      return max + 1;
    }

    function rowCount() { return rows.querySelectorAll('[data-inv-row]').length; }

    function updateEmpty() {
      if (emptyEl) emptyEl.style.display = rowCount() === 0 ? '' : 'none';
    }

    function addRow(index, item) {
      var base = 'items[' + index + ']';
      var tr = el('tr', { 'data-inv-row': index, 'data-product-id': item.id });

      // Product cell
      var nameEl = el('div', { class: 'inv-prod-name', text: item.name });
      var metaBits = [];
      if (item.sku) metaBits.push(item.sku);
      if (item.model) metaBits.push(item.model);
      if (item.brand) metaBits.push(item.brand);
      var metaEl = el('div', { class: 'inv-prod-meta', text: metaBits.join(' · ') });
      var cellProduct = el('td', null, [
        el('div', { class: 'inv-prod' }, [el('div', null, [nameEl, metaEl])]),
        el('input', { type: 'hidden', name: base + '[product_id]', value: item.id })
      ]);
      tr.appendChild(cellProduct);

      if (mode === 'adjustment') {
        tr.appendChild(el('td', { class: 'num', 'data-inv-cur-stock': '', text: item.stock === null || item.stock === undefined ? '—' : String(item.stock) }));
        tr.appendChild(el('td', { class: 'num' }, [
          el('input', { class: 'input inv-qty-input', type: 'number', name: base + '[quantity_change]', step: '1', required: 'required', placeholder: '+ / −', 'aria-label': 'Quantity change' })
        ]));
        tr.appendChild(el('td', { class: 'num' }, [
          el('input', { class: 'input inv-cost-input', type: 'number', name: base + '[unit_cost]', min: '0', step: '0.01', placeholder: 'optional', 'aria-label': 'Unit cost' })
        ]));
      } else if (mode === 'transfer') {
        tr.appendChild(el('td', { class: 'num', 'data-inv-cur-stock': '', text: item.stock === null || item.stock === undefined ? '—' : String(item.stock) }));
        tr.appendChild(el('td', { class: 'num' }, [
          el('input', { class: 'input inv-qty-input', type: 'number', name: base + '[quantity]', min: '1', step: '1', required: 'required', value: '1', 'aria-label': 'Quantity' })
        ]));
      } else if (mode === 'po') {
        tr.appendChild(el('td', { class: 'num' }, [
          el('input', { class: 'input inv-qty-input', type: 'number', name: base + '[quantity_ordered]', min: '1', step: '1', required: 'required', value: '1', 'aria-label': 'Quantity ordered' })
        ]));
        tr.appendChild(el('td', { class: 'num' }, [
          el('input', { class: 'input inv-cost-input', type: 'number', name: base + '[unit_cost]', min: '0', step: '0.01', required: 'required', value: (item.price || 0).toFixed(2), 'aria-label': 'Unit cost' })
        ]));
        tr.appendChild(el('td', { class: 'num inv-line-total', 'data-inv-line-total': '', text: fmtMoney(item.price || 0, symbol) }));
      }

      tr.appendChild(el('td', { class: 'num' }, [
        el('button', { type: 'button', class: 'inv-remove', 'data-inv-remove': '', title: 'Remove line', 'aria-label': 'Remove line', text: '×' })
      ]));

      return tr;
    }

    function recalc() {
      if (mode !== 'po') return;
      var subtotal = 0;
      rows.querySelectorAll('[data-inv-row]').forEach(function (tr) {
        var qtyInput = tr.querySelector('input[name$="[quantity_ordered]"]');
        var costInput = tr.querySelector('input[name$="[unit_cost]"]');
        var qty = parseFloat(qtyInput ? qtyInput.value : '0') || 0;
        var cost = parseFloat(costInput ? costInput.value : '0') || 0;
        var line = qty * cost;
        subtotal += line;
        var cell = tr.querySelector('[data-inv-line-total]');
        if (cell) cell.textContent = fmtMoney(line, symbol);
      });
      var discEl = form.querySelector('[data-inv-discount]');
      var transEl = form.querySelector('[data-inv-transport]');
      var discount = Math.max(0, parseFloat(discEl ? discEl.value : '0') || 0);
      var transport = Math.max(0, parseFloat(transEl ? transEl.value : '0') || 0);
      var subEl = form.querySelector('[data-inv-subtotal]');
      var totEl = form.querySelector('[data-inv-total]');
      var discView = form.querySelector('[data-inv-discount-view]');
      var transView = form.querySelector('[data-inv-transport-view]');
      if (subEl) subEl.textContent = fmtMoney(subtotal, symbol);
      if (totEl) totEl.textContent = fmtMoney(Math.max(0, subtotal - discount + transport), symbol);
      if (discView) discView.textContent = '\u2212 ' + fmtMoney(discount, symbol);
      if (transView) transView.textContent = '+ ' + fmtMoney(transport, symbol);
    }

    function addItem(item) {
      var existing = rows.querySelector('[data-inv-row][data-product-id="' + item.id + '"]');
      if (existing) {
        flash(existing);
        var q = existing.querySelector('input[type="number"]');
        if (q) { q.focus(); if (q.select) q.select(); }
        return;
      }
      var tr = addRow(nextIndex(), item);
      rows.appendChild(tr);
      updateEmpty();
      recalc();
      flash(tr);
      var first = tr.querySelector('input[type="number"]');
      if (first) { first.focus(); if (first.select) first.select(); }
    }

    function hideResults() {
      results.hidden = true;
      results.innerHTML = '';
      lastItems = [];
    }

    function renderResults(items, q) {
      lastItems = items;
      results.innerHTML = '';
      if (!items.length) {
        results.appendChild(el('div', { class: 'inv-result-empty', text: 'No active products match “' + q + '”.' }));
        results.hidden = false;
        return;
      }
      items.forEach(function (item) {
        var meta = [item.sku, item.model, item.brand].filter(Boolean).join(' · ');
        var right = el('div', { class: 'inv-result-right' });
        if (item.stock !== null && item.stock !== undefined) {
          var stockEl = el('div', { class: 'inv-result-stock' + (item.stock <= 0 ? ' out' : ''), text: (item.stock <= 0 ? 'Out of stock' : 'In stock: ' + item.stock) });
          right.appendChild(stockEl);
        }
        right.appendChild(el('div', { text: fmtMoney(item.price, symbol) }));
        var btn = el('button', { type: 'button', class: 'inv-result' }, [
          el('div', null, [el('div', { class: 'inv-result-name', text: item.name }), el('div', { class: 'inv-result-meta', text: meta })]),
          right
        ]);
        btn.addEventListener('click', function () {
          addItem(item);
          input.value = '';
          hideResults();
          input.focus();
        });
        results.appendChild(btn);
      });
      results.hidden = false;
    }

    function search(q) {
      if (controller) { try { controller.abort(); } catch (e) {} }
      controller = new AbortController();
      var url = searchUrl + (searchUrl.indexOf('?') === -1 ? '?' : '&') + 'q=' + encodeURIComponent(q);
      var wh = whSelect && whSelect.value ? whSelect.value : '';
      if (wh) url += '&warehouse_id=' + encodeURIComponent(wh);
      fetch(url, { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin', signal: controller.signal })
        .then(function (r) { return r.ok ? r.json() : []; })
        .then(function (items) { if (input.value.trim() === q) renderResults(Array.isArray(items) ? items : [], q); })
        .catch(function () { /* aborted or offline — silent */ });
    }

    input.addEventListener('input', function () {
      var q = input.value.trim();
      clearTimeout(timer);
      if (q === '') { hideResults(); return; }
      timer = setTimeout(function () { search(q); }, 220);
    });

    input.addEventListener('keydown', function (e) {
      if (e.key === 'Enter') {
        e.preventDefault();
        if (!results.hidden && lastItems.length) {
          addItem(lastItems[0]);
          input.value = '';
          hideResults();
        }
      } else if (e.key === 'Escape') {
        hideResults();
      }
    });

    document.addEventListener('click', function (e) {
      if (!form.contains(e.target)) hideResults();
    });

    rows.addEventListener('click', function (e) {
      var btn = e.target.closest('[data-inv-remove]');
      if (!btn) return;
      var tr = btn.closest('[data-inv-row]');
      if (tr) tr.remove();
      updateEmpty();
      recalc();
    });

    rows.addEventListener('input', function (e) {
      if (mode === 'po') recalc();
    });

    if (mode === 'po') {
      var discEl = form.querySelector('[data-inv-discount]');
      var transEl = form.querySelector('[data-inv-transport]');
      if (discEl) discEl.addEventListener('input', recalc);
      if (transEl) transEl.addEventListener('input', recalc);
    }

    if (typeSelect) {
      typeSelect.addEventListener('change', refreshHint);
      refreshHint();
    }

    form.addEventListener('submit', function (e) {
      if (rowCount() === 0) {
        e.preventDefault();
        alert('Add at least one product line first.');
        input.focus();
      }
    });

    updateEmpty();
    recalc();
  });
})();
