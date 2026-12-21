/* ==========================================================================
   Universe Tech — Dashboard behaviours (js/dashboard.js)
   Used by account/, merchant/ and admin/ pages (load with dashboard.css).
   - Sidebar off-canvas toggle (under 992px) + backdrop close
   - Profile dropdown in the topbar
   - Table search filter: <input data-table-search data-target="#myTable">
   - Checkbox bulk-select: <th><input class="js-check-all"></th>
   - confirm() on destructive buttons: class="js-confirm" (optional data-confirm)
   Vanilla JS only, works from file://.
   ========================================================================== */
(function () {
  'use strict';

  /* ---------- 1. Sidebar toggle / off-canvas ---------- */
  function initSidebar() {
    var menuBtn = document.querySelector('.db-menu');
    var backdrop = document.querySelector('.db-backdrop');

    function close() { document.body.classList.remove('db-open'); }
    function toggle() { document.body.classList.toggle('db-open'); }

    if (menuBtn) menuBtn.addEventListener('click', toggle);
    if (backdrop) backdrop.addEventListener('click', close);

    /* clicking a sidebar link closes the drawer on small screens */
    document.querySelectorAll('.db-sidebar .nav-item').forEach(function (a) {
      a.addEventListener('click', function () {
        if (window.innerWidth <= 992) close();
      });
    });
    document.addEventListener('keydown', function (e) {
      if (e.key === 'Escape') close();
    });
  }

  /* ---------- 2. Profile dropdown ---------- */
  function initProfile() {
    var wrap = document.querySelector('.db-profile');
    if (!wrap) return;
    var btn = wrap.querySelector('.db-profile-btn');
    if (btn) {
      btn.addEventListener('click', function (e) {
        e.stopPropagation();
        wrap.classList.toggle('open');
      });
    }
    document.addEventListener('click', function (e) {
      if (!wrap.contains(e.target)) wrap.classList.remove('open');
    });
  }

  /* ---------- 3. Table search filter ---------- */
  function initTableSearch() {
    document.querySelectorAll('[data-table-search]').forEach(function (input) {
      var table = document.querySelector(input.getAttribute('data-target'));
      if (!table) return;
      var rows = table.querySelectorAll('tbody tr');
      input.addEventListener('input', function () {
        var q = input.value.trim().toLowerCase();
        var shown = 0;
        rows.forEach(function (row) {
          var hit = !q || row.textContent.toLowerCase().indexOf(q) !== -1;
          row.hidden = !hit;
          if (hit) shown++;
        });
        var foot = table.querySelector('tfoot .db-filter-count');
        if (foot) foot.textContent = shown + ' of ' + rows.length + ' rows';
      });
    });
  }

  /* ---------- 4. Checkbox bulk select ---------- */
  function initBulkSelect() {
    document.querySelectorAll('input.js-check-all').forEach(function (master) {
      var table = master.closest('table');
      if (!table) return;
      var boxes = table.querySelectorAll('tbody input[type="checkbox"]');
      master.addEventListener('change', function () {
        boxes.forEach(function (b) {
          b.checked = master.checked;
          var tr = b.closest('tr');
          if (tr) tr.classList.toggle('row-selected', b.checked);
        });
        table.dispatchEvent(new CustomEvent('bulkchange', {
          bubbles: true,
          detail: table.querySelectorAll('tbody input[type="checkbox"]:checked').length
        }));
      });
      /* keep the master checkbox honest when rows change individually */
      boxes.forEach(function (b) {
        b.addEventListener('change', function () {
          var tr = b.closest('tr');
          if (tr) tr.classList.toggle('row-selected', b.checked);
          var checked = table.querySelectorAll('tbody input[type="checkbox"]:checked').length;
          master.checked = checked === boxes.length && boxes.length > 0;
          master.indeterminate = checked > 0 && checked < boxes.length;
        });
      });
    });
  }

  /* ---------- 5. confirm() on destructive buttons ---------- */
  function initConfirm() {
    document.addEventListener('click', function (e) {
      var btn = e.target.closest('.js-confirm');
      if (!btn) return;
      var msg = btn.getAttribute('data-confirm') ||
        'Are you sure? This action cannot be undone.';
      if (!window.confirm(msg)) {
        e.preventDefault();
        e.stopPropagation();
      }
    }, true);
  }

  /* ---------- boot ---------- */
  function boot() {
    initSidebar();
    initProfile();
    initTableSearch();
    initBulkSelect();
    initConfirm();
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', boot);
  } else {
    boot();
  }
})();
