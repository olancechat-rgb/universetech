/* Phase 17 — Live Chat admin inbox (vanilla JS, no dependencies) */
(function () {
  'use strict';

  var CFG = window.LC_ADMIN || {};
  var byId = function (id) { return document.getElementById(id); };

  var state = {
    folder: CFG.folder || 'all',
    q: CFG.q || '',
    conversations: [],
    activeId: null,
    conv: null,
    messages: [],
    lastId: 0,
    seen: {},
    sending: false,
    loadingThread: false,
    tickCount: 0,
    searchTimer: null
  };

  function esc(value) {
    var d = document.createElement('div');
    d.textContent = value == null ? '' : String(value);
    return d.innerHTML;
  }

  function jsonHeaders() {
    return {
      'Accept': 'application/json',
      'X-Requested-With': 'XMLHttpRequest',
      'X-CSRF-TOKEN': CFG.csrf || ''
    };
  }

  function getJson(url) {
    return fetch(url, { headers: jsonHeaders(), credentials: 'same-origin' }).then(function (r) {
      return r.json().catch(function () { return {}; }).then(function (data) { return { status: r.status, ok: r.ok, data: data }; });
    });
  }

  function postJson(url, payload) {
    return fetch(url, {
      method: 'POST',
      credentials: 'same-origin',
      headers: Object.assign({ 'Content-Type': 'application/json' }, jsonHeaders()),
      body: JSON.stringify(payload || {})
    }).then(function (r) {
      return r.json().catch(function () { return {}; }).then(function (data) { return { status: r.status, ok: r.ok, data: data }; });
    });
  }

  function firstError(data, fallback) {
    if (data && data.message && typeof data.message === 'string' && data.message !== '') { return data.message; }
    if (data && data.errors) {
      var keys = Object.keys(data.errors);
      if (keys.length && data.errors[keys[0]] && data.errors[keys[0]].length) { return data.errors[keys[0]][0]; }
    }
    return fallback || 'Something went wrong. Please try again.';
  }

  function initials(name) {
    var parts = String(name || '').replace(/[^A-Za-z0-9\u0980-\u09FF ]/g, ' ').trim().split(/\s+/).filter(Boolean);
    if (!parts.length) { return 'V'; }
    if (parts.length === 1) { return parts[0].slice(0, 2).toUpperCase(); }
    return (parts[0][0] + parts[parts.length - 1][0]).toUpperCase();
  }

  var PALETTE = ['#63788f', '#7b5ea7', '#2f855a', '#b7791f', '#c05621', '#2b6cb0', '#b83280', '#4c6ef5', '#0f766e'];
  function avatarColor(id) { return PALETTE[Math.abs(Number(id) || 0) % PALETTE.length]; }

  /* ------------------------------------------------------------ list rendering */

  function renderCounts(counts) {
    (CFG.folders || []).forEach(function (key) {
      var el = document.querySelector('[data-count="' + key + '"]');
      if (el) {
        el.textContent = counts[key] != null ? counts[key] : 0;
        el.classList.toggle('has-unread', key === 'awaiting' && Number(counts[key]) > 0);
      }
    });
    var total = byId('lc-total');
    if (total) {
      total.textContent = (counts.open || 0) + ' open · ' + (counts.awaiting || 0) + ' awaiting reply';
    }
  }

  function renderList() {
    var box = byId('lc-list');
    if (!box) { return; }

    if (!state.conversations.length) {
      box.innerHTML = '<div class="lc-empty">No conversations in this view yet.<br>When a visitor opens the chat widget (or you enable it in Live Chat Settings), the chat appears here.</div>';
      return;
    }

    var html = '';
    state.conversations.forEach(function (c) {
      var tags = '';
      if (c.status === 'closed') {
        tags += '<span class="lc-tag closed">Closed</span>';
      } else if (c.ai_active) {
        tags += '<span class="lc-tag ai">AI handling</span>';
      } else {
        tags += '<span class="lc-tag human">Needs reply</span>';
      }
      if (c.unread > 0) { tags += '<span class="lc-tag unread">' + c.unread + ' new</span>'; }
      if (c.assigned) { tags += '<span class="lc-tag assigned">' + esc(c.assigned) + '</span>'; }
      if (c.order_no) { tags += '<span class="lc-tag order">' + esc(c.order_no) + '</span>'; }

      html += '<button type="button" class="lc-item' + (Number(c.id) === Number(state.activeId) ? ' is-active' : '') + '" data-id="' + c.id + '">' +
        '<div class="lc-item-top">' +
          '<span class="lc-avatar" style="background:' + avatarColor(c.id) + '">' + esc(initials(c.name)) + '</span>' +
          '<div class="lc-item-main">' +
            '<div class="lc-item-line"><span class="lc-item-name">' + esc(c.name) + '</span><span class="lc-item-time">' + esc(c.time) + '</span></div>' +
            '<div class="lc-item-preview">' + esc(c.preview || 'No messages yet') + '</div>' +
            '<div class="lc-item-tags">' + tags + '</div>' +
          '</div>' +
        '</div>' +
      '</button>';
    });
    box.innerHTML = html;
  }

  function loadConversations() {
    var url = CFG.routes.conversations + '?folder=' + encodeURIComponent(state.folder) + '&q=' + encodeURIComponent(state.q);
    return getJson(url).then(function (res) {
      if (!res.ok || !res.data.ok) { return; }
      state.conversations = res.data.conversations || [];
      renderCounts(res.data.counts || {});
      renderList();
    }).catch(function () { /* keep the current list on a transient network error */ });
  }

  /* ------------------------------------------------------------ thread rendering */

  function renderThreadHeader() {
    var conv = state.conv;
    if (!conv) { return; }

    byId('lc-th-name').textContent = conv.name || 'Visitor';
    var meta = '#' + conv.id;
    if (conv.department) { meta += ' · ' + conv.department; }
    if (conv.phone) { meta += ' · ' + conv.phone; }
    if (conv.assigned) { meta += ' · assigned to ' + conv.assigned; }
    byId('lc-th-meta').textContent = meta;

    var av = byId('lc-th-avatar');
    av.textContent = initials(conv.name);
    av.style.background = avatarColor(conv.id);

    var badges = '';
    if (conv.closed) {
      badges += '<span class="lc-tag closed">Closed</span>';
    } else if (conv.ai_active) {
      badges += '<span class="lc-tag ai">AI handling' + (conv.auto ? '' : ' (Auto off)') + '</span>';
    } else if (conv.needs_human) {
      badges += '<span class="lc-tag human">Waiting for staff</span>';
    } else {
      badges += '<span class="lc-tag human">Needs reply</span>';
    }
    if (!conv.closed && !conv.ai_active && conv.assigned) { badges += '<span class="lc-tag assigned">' + esc(conv.assigned) + '</span>'; }
    byId('lc-th-badges').innerHTML = badges;

    byId('lc-btn-takeover').hidden = conv.closed || !conv.ai_active;
    byId('lc-btn-resume').hidden = conv.closed || conv.ai_active || !conv.auto;
    byId('lc-btn-close').hidden = conv.closed;
    byId('lc-btn-reopen').hidden = !conv.closed;

    var composer = byId('lc-composer');
    var closedNote = byId('lc-closed-note');
    if (conv.closed) {
      composer.style.display = 'none';
      closedNote.hidden = false;
    } else {
      composer.style.display = '';
      closedNote.hidden = true;
    }

    var orderBar = byId('lc-order-bar');
    if (conv.order_no) {
      orderBar.hidden = false;
      orderBar.innerHTML = 'Order created in this chat: <b>' + esc(conv.order_no) + '</b>' +
        ' <a href="' + esc('/admin/orders/' + encodeURIComponent(conv.order_no)) + '" target="_blank" rel="noopener" style="font-weight:800;color:#5b2ea6;">Open order ↗</a>';
    } else {
      orderBar.hidden = true;
      orderBar.innerHTML = '';
    }
  }

  function senderLabel(m) {
    if (m.sender === 'visitor') { return state.conv ? state.conv.name : 'Visitor'; }
    if (m.sender === 'staff') { return (m.admin_name || 'Staff') + ' · Staff'; }
    if (m.sender === 'ai') { return 'AI' + (state.conv && state.conv.ai_name ? ' · ' + state.conv.ai_name : ''); }
    return '';
  }

  function buildMessage(m) {
    if (m.sender === 'system') {
      var sys = document.createElement('div');
      sys.className = 'lc-msg system';
      sys.innerHTML = '<div class="lc-bubble-box"><div class="lc-bubble">' + esc(m.body) + '</div></div>';
      return sys;
    }

    var wrap = document.createElement('div');
    wrap.className = 'lc-msg ' + (m.sender === 'staff' ? 'out staff' : (m.sender === 'ai' ? 'ai' : 'visitor'));

    var av = document.createElement('span');
    av.className = 'lc-av';
    av.textContent = m.sender === 'ai' ? 'AI' : (m.sender === 'staff' ? initials(m.admin_name || 'Staff') : initials(state.conv ? state.conv.name : 'V'));

    var box = document.createElement('div');
    box.className = 'lc-bubble-box';

    var bubble = document.createElement('div');
    bubble.className = 'lc-bubble';
    bubble.textContent = m.body;
    box.appendChild(bubble);

    var meta = document.createElement('div');
    meta.className = 'lc-msg-meta';
    var metaHtml = esc(senderLabel(m)) + ' · ' + esc(m.time || '');
    if (m.tools && m.tools.length) {
      metaHtml += '<span class="lc-msg-tools">tool: ' + esc(m.tools.join(', ')) + '</span>';
    }
    meta.innerHTML = metaHtml;
    box.appendChild(meta);

    if (m.error) {
      var err = document.createElement('span');
      err.className = 'lc-msg-err';
      err.textContent = 'AI error: ' + m.error;
      box.appendChild(err);
    }

    wrap.appendChild(av);
    wrap.appendChild(box);
    return wrap;
  }

  function scrollToBottom(force) {
    var box = byId('lc-messages');
    if (!box) { return; }
    var nearBottom = (box.scrollHeight - box.scrollTop - box.clientHeight) < 140;
    if (force || nearBottom) { box.scrollTop = box.scrollHeight; }
  }

  function appendMessage(m, forceScroll) {
    if (!m || state.seen[m.id]) { return false; }
    state.seen[m.id] = true;
    state.messages.push(m);
    if (Number(m.id) > state.lastId) { state.lastId = Number(m.id); }
    var box = byId('lc-messages');
    box.appendChild(buildMessage(m));
    scrollToBottom(!!forceScroll);
    return true;
  }

  function showTyping() {
    var box = byId('lc-messages');
    var holder = document.createElement('div');
    holder.className = 'lc-msg ai';
    holder.id = 'lc-typing-row';
    holder.innerHTML = '<span class="lc-av">AI</span><div class="lc-bubble-box"><div class="lc-bubble lc-typing"><i></i><i></i><i></i></div></div>';
    box.appendChild(holder);
    scrollToBottom(true);
  }

  function removeTyping() {
    var row = byId('lc-typing-row');
    if (row && row.parentNode) { row.parentNode.removeChild(row); }
  }

  /* ------------------------------------------------------------ thread loading / polling */

  function openConversation(id) {
    var numId = Number(id);
    if (!numId) { return; }
    if (state.activeId === numId && state.conv) {
      renderThreadHeader();
      return;
    }

    state.activeId = numId;
    state.conv = null;
    state.messages = [];
    state.seen = {};
    state.lastId = 0;
    state.loadingThread = true;

    byId('lc-thread-empty').hidden = true;
    byId('lc-thread-wrap').hidden = false;
    byId('lc-messages').innerHTML = '<div class="lc-empty">Loading messages…</div>';
    byId('lc-order-bar').hidden = true;
    hideError();
    renderList();

    getJson(CFG.routes.base + '/' + numId + '/messages?after_id=0').then(function (res) {
      state.loadingThread = false;
      if (!res.ok || !res.data.ok) {
        state.activeId = null;
        byId('lc-thread-wrap').hidden = true;
        byId('lc-thread-empty').hidden = false;
        byId('lc-messages').innerHTML = '';
        loadConversations();
        return;
      }
      state.conv = res.data.conversation;
      state.seen = {};
      state.lastId = 0;
      state.messages = [];
      byId('lc-messages').innerHTML = '';
      (res.data.messages || []).forEach(function (m) { appendMessage(m, false); });
      scrollToBottom(true);
      renderThreadHeader();
      renderList();
      // the thread fetch marks the chat read on the server — refresh the folder counters
      refreshCountsSoon();
    }).catch(function () {
      state.loadingThread = false;
    });
  }

  var countsTimer = null;
  function refreshCountsSoon() {
    if (countsTimer) { clearTimeout(countsTimer); }
    countsTimer = setTimeout(function () { loadConversations(); }, 700);
  }

  function pollThread() {
    if (!state.activeId || state.loadingThread) { return; }
    var id = state.activeId;
    getJson(CFG.routes.base + '/' + id + '/messages?after_id=' + state.lastId).then(function (res) {
      if (!res.ok || !res.data.ok || state.activeId !== id) { return; }
      if (res.data.conversation) {
        state.conv = res.data.conversation;
        renderThreadHeader();
      }
      var added = (res.data.messages || []).filter(function (m) { return appendMessage(m, false); });
      if (added.length) { scrollToBottom(false); }
    }).catch(function () {});
  }

  /* ------------------------------------------------------------ actions */

  function showError(msg) {
    var el = byId('lc-reply-error');
    if (!el) { return; }
    el.textContent = msg;
    el.hidden = false;
  }

  function hideError() {
    var el = byId('lc-reply-error');
    if (el) { el.hidden = true; el.textContent = ''; }
  }

  function sendReply(ev) {
    if (ev) { ev.preventDefault(); }
    var input = byId('lc-input');
    var body = (input.value || '').trim();
    if (!body || !state.activeId || state.sending) { return; }
    if (state.conv && state.conv.closed) { return; }

    state.sending = true;
    byId('lc-send').disabled = true;
    hideError();

    postJson(CFG.routes.base + '/' + state.activeId + '/reply', { body: body }).then(function (res) {
      if (!res.ok || !res.data.ok) {
        showError(firstError(res.data, 'Could not send the reply.'));
        return;
      }
      input.value = '';
      if (res.data.message) { appendMessage(res.data.message, true); }
      if (res.data.conversation) {
        state.conv = res.data.conversation;
        renderThreadHeader();
      }
      refreshCountsSoon();
    }).catch(function () {
      showError('Network error — the reply was not sent. Please try again.');
    }).then(function () {
      state.sending = false;
      byId('lc-send').disabled = false;
      input.focus();
    });
  }

  function runAction(action) {
    if (!state.activeId) { return; }
    hideError();
    postJson(CFG.routes.base + '/' + state.activeId + '/' + action, {}).then(function (res) {
      if (!res.ok || !res.data.ok) {
        showError(firstError(res.data, 'The action could not be completed.'));
        return;
      }
      if (res.data.conversation) {
        state.conv = res.data.conversation;
        renderThreadHeader();
      }
      pollThread();
      refreshCountsSoon();
    }).catch(function () {
      showError('Network error — please try again.');
    });
  }

  /* ------------------------------------------------------------ boot */

  function tick() {
    state.tickCount++;
    if (state.activeId) {
      pollThread();
      if (state.tickCount % 3 === 0) { loadConversations(); }
    } else if (state.tickCount % 2 === 0) {
      loadConversations();
    }
  }

  function boot() {
    var folders = byId('lc-folders');
    if (folders) {
      folders.addEventListener('click', function (ev) {
        var btn = ev.target.closest ? ev.target.closest('.lc-folder') : null;
        if (!btn) { return; }
        state.folder = btn.getAttribute('data-folder') || 'all';
        Array.prototype.forEach.call(folders.querySelectorAll('.lc-folder'), function (b) {
          b.classList.toggle('is-active', b === btn);
        });
        loadConversations();
      });
    }

    var list = byId('lc-list');
    if (list) {
      list.addEventListener('click', function (ev) {
        var item = ev.target.closest ? ev.target.closest('.lc-item') : null;
        if (item) { openConversation(item.getAttribute('data-id')); }
      });
    }

    var q = byId('lc-q');
    if (q) {
      q.addEventListener('input', function () {
        if (state.searchTimer) { clearTimeout(state.searchTimer); }
        state.searchTimer = setTimeout(function () {
          state.q = (q.value || '').trim();
          loadConversations();
        }, 280);
      });
    }

    var composer = byId('lc-composer');
    if (composer) { composer.addEventListener('submit', sendReply); }

    var input = byId('lc-input');
    if (input) {
      input.addEventListener('keydown', function (ev) {
        if (ev.key === 'Enter' && !ev.shiftKey) {
          ev.preventDefault();
          sendReply(ev);
        }
      });
      input.addEventListener('input', function () {
        input.style.height = 'auto';
        input.style.height = Math.min(140, input.scrollHeight) + 'px';
      });
    }

    var map = { 'lc-btn-takeover': 'takeover', 'lc-btn-resume': 'resume-ai', 'lc-btn-close': 'close', 'lc-btn-reopen': 'reopen' };
    Object.keys(map).forEach(function (btnId) {
      var btn = byId(btnId);
      if (btn) { btn.addEventListener('click', function () { runAction(map[btnId]); }); }
    });

    loadConversations().then(function () {
      var wanted = Number(CFG.openId) || 0;
      if (wanted) {
        openConversation(wanted);
      } else if (state.conversations.length && window.innerWidth > 980) {
        openConversation(state.conversations[0].id);
      }
    });

    setInterval(tick, 2600);
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', boot);
  } else {
    boot();
  }
})();
