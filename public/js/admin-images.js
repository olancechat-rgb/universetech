/* ==========================================================================
   Universe Tech — Admin product image manager (Phase 9)
   Handles: drag-drop / click upload (multi), set cover, reorder, alt text, delete.
   Talks JSON to Admin\ProductImageController; re-renders the grid from the
   `images` array every response returns. Vanilla JS, no dependencies.
   ========================================================================== */
(function () {
  'use strict';

  var root = document.getElementById('prodImages');
  if (!root) return;

  var csrf = root.getAttribute('data-csrf') || '';
  var max = parseInt(root.getAttribute('data-max'), 10) || 12;
  var urls = {
    upload: root.getAttribute('data-upload-url') || '',
    reorder: root.getAttribute('data-reorder-url') || '',
    primary: root.getAttribute('data-primary-url') || '',
    alt: root.getAttribute('data-alt-url') || '',
    del: root.getAttribute('data-delete-url') || ''
  };

  var drop = document.getElementById('imgDrop');
  var fileInput = document.getElementById('imgFile');
  var grid = document.getElementById('imgGrid');
  var msg = document.getElementById('imgMsg');
  var countEl = document.getElementById('imgCount');
  var emptyEl = document.getElementById('imgEmpty');

  var images = [];
  try { images = JSON.parse(root.getAttribute('data-images') || '[]') || []; } catch (e) { images = []; }
  var busy = false;
  var EMPTY_TEXT = 'No images yet — upload a cover photo to replace the placeholder artwork.';
  var INFO_TEXT = 'Cover + gallery photos show on the product page, listing cards, cart and wishlist. Products without an uploaded photo keep the template placeholder artwork.';

  function showMsg(text, isError) {
    if (!msg) return;
    if (!text) { msg.hidden = true; msg.textContent = ''; return; }
    msg.hidden = false;
    msg.textContent = text;
    msg.className = 'img-msg ' + (isError ? 'is-error' : 'is-ok');
  }

  function withId(template, id) {
    return template.replace('__ID__', String(id));
  }

  function request(url, options) {
    return fetch(url, options).then(function (res) {
      return res.json().catch(function () { return {}; }).then(function (data) {
        if (!res.ok) {
          var err = new Error(data.message || ('Request failed (' + res.status + ')'));
          err.data = data;
          throw err;
        }
        return data;
      });
    });
  }

  function postForm(url, formData) {
    formData.append('_token', csrf);
    return request(url, {
      method: 'POST',
      headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
      body: formData
    });
  }

  function apply(payload) {
    if (payload && payload.images) {
      images = payload.images;
    }
    render();
  }

  function makeBtn(act, glyph, title, disabled) {
    var b = document.createElement('button');
    b.type = 'button';
    b.className = 'img-btn';
    b.setAttribute('data-act', act);
    b.setAttribute('title', title);
    b.setAttribute('aria-label', title);
    b.textContent = glyph;
    if (disabled) b.disabled = true;
    return b;
  }

  function render() {
    if (!grid) return;

    if (countEl) countEl.textContent = images.length + ' / ' + max;

    grid.innerHTML = '';

    if (emptyEl) {
      if (images.length === 0) { emptyEl.textContent = EMPTY_TEXT; emptyEl.hidden = false; }
      else { emptyEl.textContent = INFO_TEXT; emptyEl.hidden = true; }
    }

    images.forEach(function (img, idx) {
      var card = document.createElement('div');
      card.className = 'img-card' + (img.primary ? ' is-cover' : '');
      card.setAttribute('data-id', String(img.id));

      var thumb = document.createElement('div');
      thumb.className = 'img-thumb';
      var pic = document.createElement('img');
      pic.src = img.thumb_url;
      pic.alt = img.alt || '';
      pic.loading = 'lazy';
      thumb.appendChild(pic);
      if (img.primary) {
        var tag = document.createElement('span');
        tag.className = 'img-cover-tag';
        tag.textContent = 'Cover';
        thumb.appendChild(tag);
      }
      card.appendChild(thumb);

      var row = document.createElement('div');
      row.className = 'img-row';
      row.appendChild(makeBtn('primary', '★', 'Set as cover', !!img.primary));
      row.appendChild(makeBtn('left', '←', 'Move left', idx === 0));
      row.appendChild(makeBtn('right', '→', 'Move right', idx === images.length - 1));
      row.appendChild(makeBtn('delete', '✕', 'Delete image', false));
      card.appendChild(row);

      var alt = document.createElement('input');
      alt.type = 'text';
      alt.className = 'input img-alt';
      alt.placeholder = 'Alt text';
      alt.maxLength = 150;
      alt.setAttribute('aria-label', 'Alt text');
      alt.value = img.alt || '';
      alt.addEventListener('change', function () { saveAlt(img.id, alt.value.trim(), alt); });
      card.appendChild(alt);

      grid.appendChild(card);
    });
  }

  function uploadFiles(fileList) {
    var files = Array.prototype.slice.call(fileList || []);
    if (!files.length || busy) return;

    var room = max - images.length;
    if (room <= 0) {
      showMsg('Maximum ' + max + ' images per product. Delete one first.', true);
      return;
    }
    var skipped = 0;
    if (files.length > room) {
      skipped = files.length - room;
      files = files.slice(0, room);
    }

    busy = true;
    if (drop) drop.classList.add('is-busy');
    showMsg('Uploading ' + files.length + ' image' + (files.length > 1 ? 's' : '') + '…', false);

    var fd = new FormData();
    files.forEach(function (f) { fd.append('images[]', f); });

    postForm(urls.upload, fd)
      .then(function (data) {
        apply(data);
        showMsg((data.message || 'Images uploaded.') + (skipped ? ' ' + skipped + ' extra file(s) skipped — limit ' + max + '.' : ''), false);
      })
      .catch(function (err) {
        if (err.data && err.data.images) apply(err.data);
        showMsg(err.message, true);
      })
      .then(function () {
        busy = false;
        if (drop) drop.classList.remove('is-busy');
        if (fileInput) fileInput.value = '';
      });
  }

  function setPrimary(id) {
    if (busy) return;
    busy = true;
    postForm(withId(urls.primary, id), new FormData())
      .then(function (data) { apply(data); showMsg(data.message || 'Cover image updated.', false); })
      .catch(function (err) { showMsg(err.message, true); })
      .then(function () { busy = false; });
  }

  function removeImage(id) {
    if (busy) return;
    if (!window.confirm('Delete this image? The file is removed permanently.')) return;
    busy = true;
    var fd = new FormData();
    fd.append('_method', 'DELETE');
    postForm(withId(urls.del, id), fd)
      .then(function (data) { apply(data); showMsg(data.message || 'Image deleted.', false); })
      .catch(function (err) { showMsg(err.message, true); })
      .then(function () { busy = false; });
  }

  function moveImage(from, to) {
    if (busy || to < 0 || to >= images.length) return;
    var next = images.slice();
    var moved = next.splice(from, 1)[0];
    next.splice(to, 0, moved);
    images = next;
    render();
    busy = true;
    var fd = new FormData();
    images.forEach(function (img) { fd.append('ids[]', img.id); });
    postForm(urls.reorder, fd)
      .then(function (data) { apply(data); })
      .catch(function (err) { showMsg(err.message, true); })
      .then(function () { busy = false; });
  }

  function saveAlt(id, value, inputEl) {
    var fd = new FormData();
    fd.append('alt', value);
    postForm(withId(urls.alt, id), fd)
      .then(function (data) {
        images = images.map(function (img) {
          if (img.id === id) img.alt = value;
          return img;
        });
        inputEl.classList.add('is-saved');
        window.setTimeout(function () { inputEl.classList.remove('is-saved'); }, 1200);
      })
      .catch(function (err) { showMsg(err.message, true); });
  }

  if (grid) {
    grid.addEventListener('click', function (ev) {
      var btn = ev.target && ev.target.closest ? ev.target.closest('.img-btn') : null;
      if (!btn || btn.disabled || busy) return;
      var card = btn.closest('.img-card');
      var id = parseInt(card.getAttribute('data-id'), 10);
      var idx = -1;
      images.forEach(function (img, i) { if (img.id === id) idx = i; });
      if (idx < 0) return;

      var act = btn.getAttribute('data-act');
      if (act === 'primary') setPrimary(id);
      else if (act === 'left') moveImage(idx, idx - 1);
      else if (act === 'right') moveImage(idx, idx + 1);
      else if (act === 'delete') removeImage(id);
    });
  }

  if (drop) {
    drop.addEventListener('click', function () { if (fileInput) fileInput.click(); });
    drop.addEventListener('keydown', function (ev) {
      if (ev.key === 'Enter' || ev.key === ' ') { ev.preventDefault(); if (fileInput) fileInput.click(); }
    });
    ['dragenter', 'dragover'].forEach(function (name) {
      drop.addEventListener(name, function (ev) { ev.preventDefault(); drop.classList.add('is-over'); });
    });
    ['dragleave', 'dragend', 'drop'].forEach(function (name) {
      drop.addEventListener(name, function (ev) { ev.preventDefault(); drop.classList.remove('is-over'); });
    });
    drop.addEventListener('drop', function (ev) {
      var files = ev.dataTransfer ? ev.dataTransfer.files : null;
      uploadFiles(files);
    });
  }

  if (fileInput) {
    fileInput.addEventListener('change', function () { uploadFiles(fileInput.files); });
  }

  render();
})();
