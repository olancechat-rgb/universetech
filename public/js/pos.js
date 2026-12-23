/* ==========================================================================
   Universe Tech — POS Terminal (Phase 13)
   Cart, product grid/search (barcode + SKU exact match), split tenders,
   held sales, customer lookup and checkout against /admin/pos/* JSON routes.
   ========================================================================== */
(function () {
  'use strict';

  var boot = window.POS_BOOT;
  var root = document.getElementById('posTerminal');
  if (!boot || !root) return;

  var money = (window.UT && window.UT.money) ? window.UT.money : function (n) { return '৳' + Number(n || 0).toLocaleString('en-IN'); };

  function $(id) { return document.getElementById(id); }
  function esc(s) {
    return String(s == null ? '' : s).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;').replace(/'/g, '&#39;');
  }
  function round2(n) { return Math.round((Number(n) || 0) * 100) / 100; }
  function num(v) { var n = parseFloat(v); return isFinite(n) ? n : 0; }
  function csrf() {
    var m = document.querySelector('meta[name="csrf-token"]');
    return m ? m.getAttribute('content') : '';
  }
  function jsonHeaders(extra) {
    var h = { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' };
    if (extra) for (var k in extra) h[k] = extra[k];
    return h;
  }

  /* ------------------------------------------------------------------ state */

  var state = {
    cart: [],           // { id, name, sku, price, stock, qty }
    tenders: [],        // { method, amount, reference }
    products: [],       // current grid rows
    productIndex: {},   // id -> product row (cache across fetches)
    exactId: null,
    lastKey: '',        // category|query of the last rendered grid
    query: '',
    categoryId: '',
    submitting: false,
    lastOrder: null,
    holds: []
  };

  /* ------------------------------------------------------------------ toast */

  var toastTimer = null;
  function toast(msg, type) {
    var el = $('posToast');
    if (!el) return;
    el.textContent = msg;
    el.className = 'pos-toast' + (type ? ' ' + type : '');
    el.hidden = false;
    clearTimeout(toastTimer);
    toastTimer = setTimeout(function () { el.hidden = true; }, 4200);
  }

  /* ------------------------------------------------------------------ helpers */

  function findCart(id) {
    for (var i = 0; i < state.cart.length; i++) {
      if (state.cart[i].id === id) return state.cart[i];
    }
    return null;
  }
  function findProduct(id) {
    if (state.productIndex[id]) return state.productIndex[id];
    for (var i = 0; i < state.products.length; i++) {
      if (state.products[i].id === id) return state.products[i];
    }
    return null;
  }
  function indexProducts(rows) {
    (rows || []).forEach(function (p) { state.productIndex[p.id] = p; });
  }
  function stockClass(s) { return s <= 0 ? 'out' : (s <= 3 ? 'low' : 'ok'); }

  /* ------------------------------------------------------------------ product grid */

  var fetchSeq = 0;

  function renderGrid() {
    var grid = $('posGrid'), meta = $('posGridMeta');
    var keepScroll = grid.scrollTop;
    if (!state.products.length) {
      grid.innerHTML = '<div class="pos-grid-empty">No products found' +
        (state.query ? ' for “' + esc(state.query) + '”' : '') + ' in this warehouse' +
        (state.categoryId ? ' for the selected category' : '') + '.</div>';
    } else {
      grid.innerHTML = state.products.map(function (p) {
        var s = parseInt(p.stock, 10) || 0;
        var c = findCart(p.id);
        var thumb = p.image
          ? '<img src="' + esc(p.image) + '" alt="" loading="lazy">'
          : '<img data-ph="' + esc(p.name) + '" data-tone="' + (p.tone || 1) + '" data-mode="' + esc(p.mode || 'generic') + '" data-w="160" data-h="120" alt="">';
        var badgeClass = 'pos-stock ' + (s <= 0 ? 'out' : (c ? 'ok' : stockClass(s)));
        var badgeText = s <= 0 ? 'Out' : (c ? c.qty + ' in cart' : s + ' in stock');
        return '<button type="button" class="pos-card' + (s <= 0 ? ' out' : '') + '" data-add="' + p.id + '" title="' + esc(p.name) + '">' +
          '<span class="pos-card-thumb">' + thumb + '</span>' +
          '<span class="pos-card-name">' + esc(p.name) + '</span>' +
          '<span class="pos-card-meta">' + esc([p.brand, p.sku].filter(Boolean).join(' · ')) + '</span>' +
          '<span class="pos-card-foot"><b class="pos-card-price">' + money(p.price) + '</b><span class="' + badgeClass + '">' + badgeText + '</span></span>' +
          '</button>';
      }).join('');
    }
    grid.scrollTop = keepScroll;
    if (window.UT && window.UT.placeholder && window.UT.placeholder.apply) window.UT.placeholder.apply();

    if (meta) {
      var bits = ['<b>' + state.products.length + '</b> product' + (state.products.length === 1 ? '' : 's')];
      if (state.query) bits.push('for “' + esc(state.query) + '”');
      if (state.products.length >= 300) bits.push('showing first 300 — type to search');
      meta.innerHTML = bits.join(' · ');
    }
  }

  function refreshCardBadges() {
    var cards = $('posGrid').querySelectorAll('.pos-card');
    for (var i = 0; i < cards.length; i++) {
      var id = parseInt(cards[i].getAttribute('data-add'), 10);
      var p = findProduct(id);
      var badge = cards[i].querySelector('.pos-stock');
      if (!p || !badge) continue;
      var s = parseInt(p.stock, 10) || 0;
      var c = findCart(id);
      if (s <= 0) { badge.className = 'pos-stock out'; badge.textContent = 'Out'; }
      else if (c) { badge.className = 'pos-stock ok'; badge.textContent = c.qty + ' in cart'; }
      else { badge.className = 'pos-stock ' + stockClass(s); badge.textContent = s + ' in stock'; }
    }
  }

  function loadProducts(opts) {
    opts = opts || {};
    var q = opts.q !== undefined ? opts.q : state.query;
    var cat = opts.categoryId !== undefined ? opts.categoryId : state.categoryId;
    var key = (cat || '') + '|' + (q || '');
    var url = boot.urls.products + '?category_id=' + encodeURIComponent(cat || '') + '&q=' + encodeURIComponent(q || '');
    var seq = ++fetchSeq;

    return fetch(url, { headers: jsonHeaders(), credentials: 'same-origin' })
      .then(function (r) { return r.json().catch(function () { return null; }); })
      .then(function (data) {
        if (seq !== fetchSeq) return null;
        if (!data || !data.ok) {
          toast((data && data.message) || 'Could not load products.', 'error');
          return null;
        }
        state.products = data.rows || [];
        state.exactId = data.exact_id || null;
        state.lastKey = key;
        indexProducts(state.products);
        renderGrid();
        return data;
      })
      .catch(function () {
        if (seq === fetchSeq) toast('Network error while loading products.', 'error');
        return null;
      });
  }

  /* ------------------------------------------------------------------ cart */

  function addToCart(p) {
    var stock = parseInt(p.stock, 10) || 0;
    var row = findCart(p.id);
    if (!boot.allowNegative && stock <= 0) {
      toast('“' + p.name + '” is out of stock at this warehouse.', 'error');
      return;
    }
    if (row) {
      if (row.qty >= 999) return;
      row.qty += 1;
    } else {
      state.cart.push({ id: p.id, name: p.name, sku: p.sku || '', price: num(p.price), stock: stock, qty: 1 });
    }
    renderCart();
  }

  function removeFromCart(id) {
    state.cart = state.cart.filter(function (c) { return c.id !== id; });
    renderCart();
  }

  function setQty(c, q) {
    if (!isFinite(q) || q <= 0) { removeFromCart(c.id); return; }
    c.qty = Math.min(999, Math.max(1, Math.round(q)));
    renderCart();
  }

  function renderCart() {
    var box = $('posCart');
    if (!state.cart.length) {
      box.innerHTML = '';
      $('posCartEmpty').hidden = false;
    } else {
      $('posCartEmpty').hidden = true;
      box.innerHTML = state.cart.map(function (c) {
        var over = !boot.allowNegative && c.qty > c.stock;
        return '<div class="pos-cart-row' + (over ? ' over' : '') + '" data-row="' + c.id + '">' +
          '<div class="pos-cart-info">' +
            '<div class="pos-cart-name">' + esc(c.name) + '</div>' +
            '<div class="pos-cart-unit">' + money(c.price) + ' each' + (c.sku ? ' · ' + esc(c.sku) : '') +
              (over ? ' · <span class="warn">only ' + c.stock + ' in stock</span>' : '') + '</div>' +
          '</div>' +
          '<div class="pos-cart-qty">' +
            '<button type="button" data-act="dec" aria-label="Decrease quantity">−</button>' +
            '<input type="number" min="1" max="999" step="1" value="' + c.qty + '" data-act="qty" aria-label="Quantity">' +
            '<button type="button" data-act="inc" aria-label="Increase quantity">+</button>' +
          '</div>' +
          '<div class="pos-cart-line">' + money(c.price * c.qty) + '</div>' +
          '<button type="button" class="pos-cart-x" data-act="remove" aria-label="Remove line">✖</button>' +
        '</div>';
      }).join('');
    }
    refreshCardBadges();
    updateTotals();
  }

  /* ------------------------------------------------------------------ totals */

  function computeTotals() {
    var subtotal = 0;
    state.cart.forEach(function (c) { subtotal += num(c.price) * c.qty; });
    subtotal = round2(subtotal);

    var discType = $('posDiscType').value === 'percent' ? 'percent' : 'fixed';
    var discValue = round2(num($('posDiscValue').value));
    var discAmount = 0;
    if (discValue > 0 && subtotal > 0) {
      discAmount = discType === 'percent'
        ? round2(subtotal * Math.min(discValue, 100) / 100)
        : Math.min(discValue, subtotal);
      discAmount = round2(discAmount);
    }
    var total = round2(Math.max(0, subtotal - discAmount));

    return { subtotal: subtotal, discount: discAmount, total: total, discType: discType, discValue: discValue };
  }

  function updateTotals() {
    var t = computeTotals();

    $('posSubtotal').textContent = money(t.subtotal);
    $('posDiscount').textContent = t.discount > 0 ? '− ' + money(t.discount) : money(0);
    $('posTotal').textContent = money(t.total);

    var tendered = 0;
    state.tenders.forEach(function (x) { tendered += num(x.amount); });
    tendered = round2(tendered);

    var box = $('posChangeBox'), label = $('posChangeLabel'), due = $('posChangeDue');
    if (!state.tenders.length) {
      box.className = 'pos-change';
      label.textContent = 'Change due';
      due.textContent = '—';
    } else if (tendered + 0.001 < t.total) {
      box.className = 'pos-change due';
      label.textContent = 'Still due';
      due.textContent = money(round2(t.total - tendered));
    } else {
      var change = round2(Math.max(0, tendered - t.total));
      box.className = change > 0 ? 'pos-change ok' : 'pos-change';
      label.textContent = 'Change due';
      due.textContent = money(change);
    }

    // discount hint (limit feedback)
    var maxP = num(boot.discountMaxPercent);
    var hint = $('posDiscHint');
    var tooMuch = false;
    if (t.discount > 0 && t.subtotal > 0) {
      tooMuch = (t.discount / t.subtotal * 100) > (maxP + 0.0001);
    }
    var maxText = (Math.round(maxP * 100) / 100).toString();
    hint.textContent = 'Max discount ' + maxText + '% of the bill' +
      (tooMuch ? ' — this discount exceeds the limit and will be rejected.' : ' (' + money(round2(t.subtotal * maxP / 100)) + ' on this bill)');
    hint.style.color = tooMuch ? '#b42318' : '';
  }

  /* ------------------------------------------------------------------ tenders */

  function addTender(method) {
    var t = computeTotals();
    var paid = 0;
    state.tenders.forEach(function (x) { paid += num(x.amount); });
    var remaining = round2(Math.max(0, t.total - paid));
    state.tenders.push({ method: method, amount: remaining > 0 ? remaining : '', reference: '' });
    renderTenders();
    var rows = $('posTenders').querySelectorAll('.pos-tender');
    var last = rows[rows.length - 1];
    if (last) {
      var inp = last.querySelector('.pos-tender-amount');
      if (inp) { inp.focus(); inp.select(); }
    }
  }

  function renderTenders() {
    var box = $('posTenders');
    box.innerHTML = state.tenders.map(function (t, i) {
      return '<div class="pos-tender" data-tidx="' + i + '">' +
        '<span class="pos-tender-tag ' + t.method + '">' + t.method + '</span>' +
        '<input class="input pos-tender-amount" type="number" min="0" step="0.01" placeholder="Amount" value="' + (t.amount === '' ? '' : esc(t.amount)) + '" data-tfield="amount">' +
        '<input class="input" type="text" maxlength="100" placeholder="Ref / TrxID (optional)" value="' + esc(t.reference || '') + '" data-tfield="reference">' +
        '<button type="button" class="pos-tender-x" data-tremove="' + i + '" aria-label="Remove payment">✖</button>' +
      '</div>';
    }).join('');
    $('posTenderEmpty').hidden = state.tenders.length > 0;
    updateTotals();
  }

  /* ------------------------------------------------------------------ customer */

  function refreshCustMode() {
    var name = $('posCustName').value.trim();
    var mode = $('posCustMode');
    if (name !== '' && $('posCustId').value) {
      mode.textContent = name + ' · saved';
      mode.className = 'pos-cust-mode named';
    } else if (name !== '') {
      mode.textContent = name;
      mode.className = 'pos-cust-mode named';
    } else {
      mode.textContent = 'Walk-in Customer';
      mode.className = 'pos-cust-mode';
    }
  }

  function resetCustomer() {
    $('posCustId').value = '';
    $('posCustName').value = '';
    $('posCustPhone').value = '';
    $('posCustEmail').value = '';
    $('posCustSearch').value = '';
    $('posCustResults').hidden = true;
    refreshCustMode();
  }

  var custTimer = null, custSeq = 0;

  function searchCustomers(q) {
    var seq = ++custSeq;
    fetch(boot.urls.customers + '?q=' + encodeURIComponent(q), { headers: jsonHeaders(), credentials: 'same-origin' })
      .then(function (r) { return r.json(); })
      .then(function (data) {
        if (seq !== custSeq) return;
        var box = $('posCustResults');
        var rows = (data && data.customers) || [];
        if (!rows.length) {
          box.innerHTML = '<div class="pos-cust-result"><small>No saved customer matches.</small></div>';
        } else {
          box.innerHTML = rows.map(function (c) {
            return '<button type="button" class="pos-cust-result" data-cust="' + c.id + '" data-name="' + esc(c.name) + '" data-phone="' + esc(c.phone) + '" data-email="' + esc(c.email) + '">' +
              '<b>' + esc(c.name) + '</b><small>' + esc([c.phone, c.email].filter(Boolean).join(' · ')) + '</small></button>';
          }).join('');
        }
        box.hidden = false;
      })
      .catch(function () { /* quiet */ });
  }

  /* ------------------------------------------------------------------ complete sale */

  function completeSale() {
    if (state.submitting) return;
    if (!state.cart.length) { toast('Cart is empty — add products first.', 'error'); $('posSearch').focus(); return; }

    var t = computeTotals();
    var tenders = [];
    state.tenders.forEach(function (x) {
      var amt = round2(num(x.amount));
      if (amt > 0) tenders.push({ method: x.method, amount: amt, reference: (x.reference || '').trim() || null });
    });
    var tendered = 0;
    tenders.forEach(function (x) { tendered += x.amount; });
    tendered = round2(tendered);

    if (t.total > 0 && !tenders.length) { toast('Add a payment before completing the sale.', 'error'); return; }
    if (tendered + 0.001 < t.total) { toast('Payment is short by ' + money(round2(t.total - tendered)) + ' — collect the full amount.', 'error'); return; }

    var payload = {
      items: state.cart.map(function (c) { return { product_id: c.id, quantity: c.qty }; }),
      customer_name: $('posCustName').value.trim() || null,
      customer_phone: $('posCustPhone').value.trim() || null,
      customer_email: $('posCustEmail').value.trim() || null,
      user_id: $('posCustId').value ? parseInt($('posCustId').value, 10) : null,
      discount_type: t.discount > 0 ? t.discType : null,
      discount_value: t.discount > 0 ? t.discValue : 0,
      note: $('posNote').value.trim() || null,
      sold_by: ($('posSoldBy') && $('posSoldBy').value) ? parseInt($('posSoldBy').value, 10) : null,
      tenders: tenders
    };

    state.submitting = true;
    var btn = $('posCompleteBtn');
    btn.disabled = true;

    // Reserve the receipt window while we still have the user gesture (popup blockers).
    var printWin = null;
    if (boot.autoPrint) {
      try { printWin = window.open('about:blank', 'pos_receipt_win', 'width=430,height=700,menubar=no,toolbar=no,location=no,status=no,resizable=yes,scrollbars=yes'); } catch (e) { printWin = null; }
    }

    fetch(boot.urls.sale, {
      method: 'POST',
      headers: jsonHeaders({ 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf() }),
      credentials: 'same-origin',
      body: JSON.stringify(payload)
    })
      .then(function (r) {
        return r.json().catch(function () {
          return { ok: false, message: 'Server error (' + r.status + ') — the sale was NOT saved.' };
        });
      })
      .then(function (data) {
        state.submitting = false;
        btn.disabled = false;
        if (!data || !data.ok) {
          if (printWin) { try { printWin.close(); } catch (e) {} }
          toast((data && data.message) || 'Could not complete the sale.', 'error');
          return;
        }
        onSaleComplete(data, printWin);
      })
      .catch(function () {
        state.submitting = false;
        btn.disabled = false;
        if (printWin) { try { printWin.close(); } catch (e) {} }
        toast('Network error — the sale was NOT saved. Check the connection and try again.', 'error');
      });
  }

  function receiptPrintUrl(url) {
    return url + (url.indexOf('?') >= 0 ? '&' : '?') + 'print=1';
  }

  function openReceipt(url) {
    window.open(receiptPrintUrl(url), 'pos_receipt_' + Date.now(), 'width=430,height=700,menubar=no,toolbar=no,location=no,status=no,resizable=yes,scrollbars=yes');
  }

  function onSaleComplete(data, printWin) {
    state.lastOrder = data;
    $('posSuccessOrderNo').textContent = data.order_no;
    $('posSuccessTotal').textContent = money(data.total);
    $('posSuccessChange').textContent = money(data.change || 0);
    $('posSuccessModal').hidden = false;

    if (printWin) {
      try { printWin.location.href = receiptPrintUrl(data.receipt_url); } catch (e) { openReceipt(data.receipt_url); }
    } else if (data.auto_print) {
      openReceipt(data.receipt_url);
    }

    // Ready for the next sale: clear cart, customer, discount, note & tenders; refresh stock badges.
    clearSale();
    refreshHoldsCount();
  }

  function clearSale() {
    state.cart = [];
    state.tenders = [];
    resetCustomer();
    $('posDiscValue').value = '';
    $('posDiscType').value = 'fixed';
    $('posNote').value = '';
    if ($('posSoldBy')) $('posSoldBy').value = boot.soldByDefault ? String(boot.soldByDefault) : '';
    $('posSearch').value = '';
    state.query = '';
    renderCart();
    renderTenders();
    loadProducts({ q: '', categoryId: state.categoryId });
  }

  /* ------------------------------------------------------------------ holds */

  function buildHoldPayload() {
    return {
      items: state.cart.map(function (c) {
        return { product_id: c.id, quantity: c.qty, name: c.name, price: c.price, sku: c.sku, stock: c.stock };
      }),
      customer: {
        user_id: $('posCustId').value ? parseInt($('posCustId').value, 10) : null,
        name: $('posCustName').value.trim(),
        phone: $('posCustPhone').value.trim(),
        email: $('posCustEmail').value.trim()
      },
      discount_type: $('posDiscValue').value !== '' && num($('posDiscValue').value) > 0 ? ($('posDiscType').value === 'percent' ? 'percent' : 'fixed') : null,
      discount_value: num($('posDiscValue').value),
      sold_by: ($('posSoldBy') && $('posSoldBy').value) ? parseInt($('posSoldBy').value, 10) : null,
      note: $('posNote').value.trim()
    };
  }

  function refreshHoldsCount() {
    return fetch(boot.urls.holds, { headers: jsonHeaders(), credentials: 'same-origin' })
      .then(function (r) { return r.json(); })
      .then(function (data) {
        state.holds = (data && data.holds) || [];
        $('posHeldCount').textContent = state.holds.length;
        return state.holds;
      })
      .catch(function () { return []; });
  }

  function renderHolds() {
    var list = $('posHoldsList');
    var empty = $('posHoldsEmpty');
    if (!state.holds.length) {
      list.innerHTML = '';
      empty.hidden = false;
      return;
    }
    empty.hidden = true;
    list.innerHTML = state.holds.map(function (h) {
      return '<div class="pos-hold-row">' +
        '<div><b>' + esc(h.label) + '</b><small>' + (h.items || 0) + ' item' + ((h.items || 0) === 1 ? '' : 's') + ' · ' + esc(h.at || '') + '</small></div>' +
        '<div class="pos-hold-actions">' +
          '<button type="button" class="btn btn-sm pos-btn-primary" data-resume="' + h.id + '">Resume</button>' +
          '<button type="button" class="btn btn-ghost btn-sm" data-delhold="' + h.id + '">Delete</button>' +
        '</div>' +
      '</div>';
    }).join('');
  }

  function saveHold(label) {
    var btn = $('posHoldConfirm');
    btn.disabled = true;
    fetch(boot.urls.holds, {
      method: 'POST',
      headers: jsonHeaders({ 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf() }),
      credentials: 'same-origin',
      body: JSON.stringify({ label: label, payload: buildHoldPayload() })
    })
      .then(function (r) { return r.json(); })
      .then(function (data) {
        btn.disabled = false;
        if (!data || !data.ok) { toast((data && data.message) || 'Could not hold the sale.', 'error'); return; }
        $('posHoldLabelModal').hidden = true;
        clearSale();
        refreshHoldsCount();
        toast('Sale held — find it under “Held”.', 'ok');
      })
      .catch(function () { btn.disabled = false; toast('Network error while holding the sale.', 'error'); });
  }

  function resumeHold(id) {
    var hold = null;
    state.holds.forEach(function (h) { if (h.id === id) hold = h; });
    if (!hold || !hold.payload) return;
    var p = hold.payload;

    state.cart = [];
    (p.items || []).forEach(function (it) {
      var fresh = findProduct(it.product_id);
      state.cart.push({
        id: it.product_id,
        name: fresh ? fresh.name : (it.name || ('Product #' + it.product_id)),
        sku: fresh ? (fresh.sku || '') : (it.sku || ''),
        price: fresh ? num(fresh.price) : num(it.price),
        stock: fresh ? (parseInt(fresh.stock, 10) || 0) : (parseInt(it.stock, 10) || 0),
        qty: parseInt(it.quantity, 10) || 1
      });
    });

    var c = p.customer || {};
    $('posCustId').value = c.user_id ? c.user_id : '';
    $('posCustName').value = c.name || '';
    $('posCustPhone').value = c.phone || '';
    $('posCustEmail').value = c.email || '';
    $('posDiscType').value = p.discount_type === 'percent' ? 'percent' : 'fixed';
    $('posDiscValue').value = (p.discount_type && num(p.discount_value) > 0) ? p.discount_value : '';
    $('posNote').value = p.note || '';
    if ($('posSoldBy')) $('posSoldBy').value = p.sold_by ? String(p.sold_by) : (boot.soldByDefault ? String(boot.soldByDefault) : '');
    state.tenders = [];

    refreshCustMode();
    renderCart();
    renderTenders();

    // The hold has been picked up — remove it.
    fetch(boot.urls.holds + '/' + id, { method: 'DELETE', headers: jsonHeaders({ 'X-CSRF-TOKEN': csrf() }), credentials: 'same-origin' })
      .then(function () { return refreshHoldsCount(); })
      .then(function () { renderHolds(); })
      .catch(function () { refreshHoldsCount(); });

    $('posHeldModal').hidden = true;
    toast('Held sale resumed.', 'ok');
    $('posSearch').focus();
  }

  function deleteHold(id) {
    fetch(boot.urls.holds + '/' + id, { method: 'DELETE', headers: jsonHeaders({ 'X-CSRF-TOKEN': csrf() }), credentials: 'same-origin' })
      .then(function (r) { return r.json(); })
      .then(function (data) {
        if (data && data.ok) {
          refreshHoldsCount().then(renderHolds);
          toast('Held sale deleted.');
        } else {
          toast((data && data.message) || 'Could not delete the held sale.', 'error');
        }
      })
      .catch(function () { toast('Network error.', 'error'); });
  }

  /* ------------------------------------------------------------------ wiring: search + grid */

  var searchInput = $('posSearch');
  var searchTimer = null;

  searchInput.addEventListener('input', function () {
    clearTimeout(searchTimer);
    searchTimer = setTimeout(function () {
      state.query = searchInput.value.trim();
      loadProducts();
    }, 200);
  });

  function handleQuickPick() {
    var pick = null;
    if (state.exactId) {
      for (var i = 0; i < state.products.length; i++) {
        if (state.products[i].id === state.exactId) { pick = state.products[i]; break; }
      }
    }
    if (!pick) pick = state.products[0] || null;
    if (!pick) { toast('No product matches “' + state.query + '”.', 'error'); return; }

    addToCart(pick);

    // Clean search so the next barcode scan starts fresh and the grid returns to the category.
    searchInput.value = '';
    state.query = '';
    clearTimeout(searchTimer);
    loadProducts({ q: '' });
    searchInput.focus();
  }

  searchInput.addEventListener('keydown', function (e) {
    if (e.key === 'Enter') {
      e.preventDefault();
      clearTimeout(searchTimer);
      var q = searchInput.value.trim();
      if (q === '') return;
      state.query = q;
      var key = (state.categoryId || '') + '|' + q;
      if (state.lastKey === key && (state.products.length || state.exactId)) {
        handleQuickPick();
      } else {
        loadProducts({ q: q }).then(function () {
          if (state.lastKey === key) handleQuickPick();
        });
      }
    }
  });

  $('posGrid').addEventListener('click', function (e) {
    var card = e.target.closest('[data-add]');
    if (!card) return;
    var id = parseInt(card.getAttribute('data-add'), 10);
    var p = findProduct(id);
    if (p) addToCart(p);
  });

  $('posCats').addEventListener('click', function (e) {
    var chip = e.target.closest('[data-cat]');
    if (!chip) return;
    var chips = $('posCats').querySelectorAll('[data-cat]');
    for (var i = 0; i < chips.length; i++) chips[i].classList.remove('active');
    chip.classList.add('active');
    state.categoryId = chip.getAttribute('data-cat') || '';
    searchInput.value = '';
    state.query = '';
    loadProducts({ categoryId: state.categoryId, q: '' });
  });

  /* ------------------------------------------------------------------ wiring: cart */

  $('posCart').addEventListener('click', function (e) {
    var btn = e.target.closest('button[data-act]');
    if (!btn) return;
    var rowEl = btn.closest('[data-row]');
    if (!rowEl) return;
    var id = parseInt(rowEl.getAttribute('data-row'), 10);
    var c = findCart(id);
    if (!c) return;
    var act = btn.getAttribute('data-act');
    if (act === 'inc') setQty(c, c.qty + 1);
    else if (act === 'dec') setQty(c, c.qty - 1);
    else if (act === 'remove') removeFromCart(id);
  });

  $('posCart').addEventListener('change', function (e) {
    var inp = e.target.closest('input[data-act="qty"]');
    if (!inp) return;
    var rowEl = inp.closest('[data-row]');
    if (!rowEl) return;
    var c = findCart(parseInt(rowEl.getAttribute('data-row'), 10));
    if (!c) return;
    setQty(c, parseInt(inp.value, 10) || 1);
  });

  /* ------------------------------------------------------------------ wiring: discount + note */

  $('posDiscValue').addEventListener('input', updateTotals);
  $('posDiscType').addEventListener('change', function () {
    // keep the current number, just re-evaluate
    updateTotals();
  });
  $('posNote').addEventListener('input', function () { /* read on submit */ });

  /* ------------------------------------------------------------------ wiring: customer block */

  ['posCustName', 'posCustPhone', 'posCustEmail'].forEach(function (id) {
    $(id).addEventListener('input', function () {
      // Manual typing detaches the sale from a saved customer account.
      $('posCustId').value = '';
      refreshCustMode();
    });
  });

  $('posCustReset').addEventListener('click', function () {
    resetCustomer();
    $('posSearch').focus();
  });

  $('posCustSearch').addEventListener('input', function () {
    var q = $('posCustSearch').value.trim();
    clearTimeout(custTimer);
    if (q.length < 2) { $('posCustResults').hidden = true; return; }
    custTimer = setTimeout(function () { searchCustomers(q); }, 250);
  });

  $('posCustResults').addEventListener('click', function (e) {
    var btn = e.target.closest('[data-cust]');
    if (!btn) return;
    $('posCustId').value = btn.getAttribute('data-cust');
    $('posCustName').value = btn.getAttribute('data-name') || '';
    $('posCustPhone').value = btn.getAttribute('data-phone') || '';
    $('posCustEmail').value = btn.getAttribute('data-email') || '';
    $('posCustSearch').value = '';
    $('posCustResults').hidden = true;
    refreshCustMode();
  });

  document.addEventListener('click', function (e) {
    if (!e.target.closest('.pos-cust-search')) $('posCustResults').hidden = true;
  });

  /* ------------------------------------------------------------------ wiring: tenders */

  document.querySelectorAll('[data-add-tender]').forEach(function (btn) {
    btn.addEventListener('click', function () { addTender(btn.getAttribute('data-add-tender')); });
  });

  $('posTenders').addEventListener('input', function (e) {
    var field = e.target.getAttribute('data-tfield');
    if (!field) return;
    var wrap = e.target.closest('[data-tidx]');
    if (!wrap) return;
    var i = parseInt(wrap.getAttribute('data-tidx'), 10);
    if (!state.tenders[i]) return;
    if (field === 'amount') state.tenders[i].amount = e.target.value;
    else state.tenders[i].reference = e.target.value;
    updateTotals();
  });

  $('posTenders').addEventListener('click', function (e) {
    var btn = e.target.closest('[data-tremove]');
    if (!btn) return;
    var i = parseInt(btn.getAttribute('data-tremove'), 10);
    if (isNaN(i)) return;
    state.tenders.splice(i, 1);
    renderTenders();
  });

  /* ------------------------------------------------------------------ wiring: buttons */

  $('posCompleteBtn').addEventListener('click', completeSale);

  $('posClearBtn').addEventListener('click', function () {
    if (!state.cart.length && !state.tenders.length) { $('posSearch').focus(); return; }
    clearSale();
    toast('Sale cleared.');
    $('posSearch').focus();
  });

  $('posHoldBtn').addEventListener('click', function () {
    if (!state.cart.length) { toast('Cart is empty — nothing to hold.', 'error'); return; }
    var suggested = $('posCustName').value.trim();
    $('posHoldLabel').value = suggested !== '' ? suggested : '';
    $('posHoldLabelModal').hidden = false;
    setTimeout(function () { $('posHoldLabel').focus(); }, 40);
  });

  $('posHoldConfirm').addEventListener('click', function () {
    saveHold($('posHoldLabel').value.trim());
  });

  $('posHoldLabel').addEventListener('keydown', function (e) {
    if (e.key === 'Enter') { e.preventDefault(); saveHold($('posHoldLabel').value.trim()); }
  });

  $('posHeldBtn').addEventListener('click', function () {
    $('posHeldModal').hidden = false;
    refreshHoldsCount().then(renderHolds);
    renderHolds();
  });

  $('posHoldsList').addEventListener('click', function (e) {
    var res = e.target.closest('[data-resume]');
    if (res) { resumeHold(parseInt(res.getAttribute('data-resume'), 10)); return; }
    var del = e.target.closest('[data-delhold]');
    if (del) { deleteHold(parseInt(del.getAttribute('data-delhold'), 10)); }
  });

  $('posSuccessPrint').addEventListener('click', function () {
    if (state.lastOrder && state.lastOrder.receipt_url) openReceipt(state.lastOrder.receipt_url);
  });
  $('posSuccessSaleLink').addEventListener('click', function () {
    if (state.lastOrder && state.lastOrder.sale_url) window.open(state.lastOrder.sale_url, '_blank', 'noopener');
  });
  $('posSuccessNew').addEventListener('click', function () {
    $('posSuccessModal').hidden = true;
    $('posSearch').focus();
  });

  /* ------------------------------------------------------------------ keyboard shortcuts */

  document.addEventListener('keydown', function (e) {
    if (e.key === 'F9') {
      e.preventDefault();
      if (!$('posSuccessModal').hidden) return;
      if (!$('posHeldModal').hidden || !$('posHoldLabelModal').hidden) return;
      completeSale();
    }
  });

  /* ------------------------------------------------------------------ boot */

  state.products = boot.products || [];
  indexProducts(state.products);
  state.lastKey = '|';
  renderGrid();
  renderCart();
  renderTenders();
  refreshCustMode();
  refreshHoldsCount();
  setTimeout(function () { searchInput.focus(); }, 50);
})();
