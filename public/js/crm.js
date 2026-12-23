/* ============================================================
   Universe Tech — Customer 360 quick search (Phase 22A)
   Instant search on the admin Customers page: type a name, phone or email and
   jump straight to the customer profile (GET /admin/customers/search JSON).
   ============================================================ */
(function () {
  var input = document.getElementById('crmSearch');
  var box = document.getElementById('crmSearchResults');
  if (!input || !box) { return; }

  var url = (window.CRM_SEARCH_URL || '/admin/customers/search');
  var timer = null;
  var seq = 0;
  var rows = [];
  var hl = -1;

  function esc(s) {
    return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) {
      return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
    });
  }

  function close() {
    box.hidden = true;
    box.innerHTML = '';
    rows = [];
    hl = -1;
  }

  function mark() {
    Array.prototype.forEach.call(box.querySelectorAll('.crm-res'), function (el, i) {
      el.classList.toggle('hl', i === hl);
      if (i === hl) { el.scrollIntoView({ block: 'nearest' }); }
    });
  }

  function render(list, q) {
    rows = list;
    hl = -1;
    if (!list.length) {
      box.innerHTML = '<div class="crm-empty">No customer matches <b>' + esc(q) + '</b>. Check the spelling or <a href="/admin/customers/create">add a new customer</a>.</div>';
      box.hidden = false;
      return;
    }
    var html = '';
    list.forEach(function (c, i) {
      html += '<a class="crm-res" href="' + esc(c.url) + '" data-i="' + i + '" role="option">'
        + '<span class="crm-avatar sm">' + esc(c.initials) + '</span>'
        + '<span class="who"><b>' + esc(c.name) + '</b><small>' + esc(c.email) + ' · ' + esc(c.phone || 'no phone') + '</small></span>'
        + '<span class="meta">' + Number(c.orders || 0) + ' order' + (Number(c.orders) === 1 ? '' : 's') + '<br>'
        + (c.active ? '<span class="pill success">Active</span>' : '<span class="pill danger">Suspended</span>') + '</span>'
        + '</a>';
    });
    box.innerHTML = html;
    box.hidden = false;
  }

  function search() {
    var q = input.value.trim();
    if (q.length < 1) { close(); return; }
    var my = ++seq;
    box.hidden = false;
    box.innerHTML = '<div class="crm-empty">Searching…</div>';
    fetch(url + '?q=' + encodeURIComponent(q), { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin' })
      .then(function (r) { return r.ok ? r.json() : { rows: [] }; })
      .then(function (data) {
        if (my !== seq) { return; }
        render(data && data.rows ? data.rows : [], q);
      })
      .catch(function () {
        if (my !== seq) { return; }
        close();
      });
  }

  input.addEventListener('input', function () {
    clearTimeout(timer);
    timer = setTimeout(search, 220);
  });

  input.addEventListener('focus', function () {
    if (input.value.trim() !== '' && rows.length) { box.hidden = false; }
  });

  input.addEventListener('keydown', function (e) {
    if (e.key === 'ArrowDown' && rows.length) {
      e.preventDefault();
      hl = (hl + 1) % rows.length;
      mark();
    } else if (e.key === 'ArrowUp' && rows.length) {
      e.preventDefault();
      hl = (hl - 1 + rows.length) % rows.length;
      mark();
    } else if (e.key === 'Enter') {
      if (hl >= 0 && rows[hl]) {
        e.preventDefault();
        window.location.href = rows[hl].url;
      }
      // otherwise the form submits normally (server-side search)
    } else if (e.key === 'Escape') {
      close();
    }
  });

  document.addEventListener('click', function (e) {
    if (!box.contains(e.target) && e.target !== input) { close(); }
  });

  box.addEventListener('mousemove', function (e) {
    var a = e.target.closest ? e.target.closest('.crm-res') : null;
    if (a) {
      var i = parseInt(a.getAttribute('data-i'), 10);
      if (!isNaN(i) && i !== hl) { hl = i; mark(); }
    }
  });
})();
