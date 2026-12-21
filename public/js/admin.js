/* ==========================================================================
   Universe Tech — Super Admin shell behaviours (js/admin.js)
   Loaded only by layouts/admin.blade.php (after dashboard.js).
   - Header menu dropdowns: hover works via CSS; click toggles for touch
   - Sidebar collapsible groups (accordion feel, multiple may stay open)
   - Mobile: tapping a sidebar link closes the off-canvas drawer
   Pure vanilla JS, no dependencies.
   ========================================================================== */
(function () {
  'use strict';

  /* ---------- 1. Header dropdown menus ---------- */
  function initHeaderMenus() {
    var items = Array.prototype.slice.call(document.querySelectorAll('.ad-menu-item'));
    if (!items.length) return;

    function closeAll(except) {
      items.forEach(function (it) {
        if (it !== except) it.classList.remove('open');
      });
    }

    items.forEach(function (item) {
      var link = item.querySelector('.ad-menu-link');
      if (!link) return;
      link.addEventListener('click', function (e) {
        // if the menu item has no dropdown, let the link behave normally
        if (!item.querySelector('.ad-drop')) return;
        e.preventDefault();
        e.stopPropagation();
        var isOpen = item.classList.contains('open');
        closeAll(item);
        item.classList.toggle('open', !isOpen);
      });
    });

    document.addEventListener('click', function (e) {
      if (!e.target.closest || !e.target.closest('.ad-menu-item')) closeAll(null);
    });
    document.addEventListener('keydown', function (e) {
      if (e.key === 'Escape') closeAll(null);
    });
  }

  /* ---------- 2. Sidebar collapsible groups ---------- */
  function initSidebarGroups() {
    document.querySelectorAll('.ad-group-btn').forEach(function (btn) {
      btn.addEventListener('click', function () {
        var group = btn.closest('.ad-group');
        if (!group) return;
        group.classList.toggle('open');
      });
    });
  }

  /* ---------- 3. Close the mobile drawer after tapping a sidebar link ---------- */
  function initDrawerClose() {
    document.querySelectorAll('.ad-sidebar a').forEach(function (a) {
      a.addEventListener('click', function () {
        if (window.innerWidth <= 992) document.body.classList.remove('db-open');
      });
    });
  }

  function boot() {
    initHeaderMenus();
    initSidebarGroups();
    initDrawerClose();
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', boot);
  } else {
    boot();
  }
})();
