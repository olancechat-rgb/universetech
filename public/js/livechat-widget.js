/* Phase 17 — public Live Chat widget (vanilla JS, no dependencies) */
(function () {
  'use strict';

  var CFG = window.UTLiveChat;
  if (!CFG) { return; }
  var root = document.getElementById('ut-livechat');
  if (!root) { return; }

  var byId = function (id) { return document.getElementById(id); };
  var KEY = 'ut_livechat_token';

  var state = {
    token: null,
    open: false,
    booted: false,
    booting: false,
    lastId: 0,
    seen: {},
    sending: false,
    closed: false,
    aiActive: true,
    pollTimer: null
  };

  function esc(value) {
    var d = document.createElement('div');
    d.textContent = value == null ? '' : String(value);
    return d.innerHTML;
  }

  function storeToken(token) {
    try { if (token) { localStorage.setItem(KEY, token); } else { localStorage.removeItem(KEY); } } catch (e) {}
  }

  function readToken() {
    try { return localStorage.getItem(KEY) || null; } catch (e) { return null; }
  }

  function postJson(url, payload) {
    return fetch(url, {
      method: 'POST',
      credentials: 'same-origin',
      headers: {
        'Accept': 'application/json',
        'Content-Type': 'application/json',
        'X-CSRF-TOKEN': CFG.csrf || '',
        'X-Requested-With': 'XMLHttpRequest'
      },
      body: JSON.stringify(payload || {})
    }).then(function (r) {
      return r.json().catch(function () { return {}; }).then(function (data) { return { status: r.status, ok: r.ok, data: data }; });
    });
  }

  function getJson(url) {
    return fetch(url, {
      credentials: 'same-origin',
      headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
    }).then(function (r) {
      return r.json().catch(function () { return {}; }).then(function (data) { return { status: r.status, ok: r.ok, data: data }; });
    });
  }

  /* ------------------------------------------------------------------ rendering */

  function scrollToBottom(force) {
    var box = byId('utlc-messages');
    if (!box) { return; }
    var near = (box.scrollHeight - box.scrollTop - box.clientHeight) < 120;
    if (force || near) { box.scrollTop = box.scrollHeight; }
  }

  function aiInitial() {
    var name = (CFG.aiName || 'AI').trim();
    return name ? name.charAt(0).toUpperCase() : 'A';
  }

  function buildRow(message) {
    if (message.sender === 'system') {
      var sys = document.createElement('div');
      sys.className = 'utlc-sys';
      sys.textContent = message.body;
      return sys;
    }

    var mine = message.sender === 'visitor';
    var row = document.createElement('div');
    row.className = 'utlc-row' + (mine ? ' me' : '');

    var av = document.createElement('span');
    av.className = 'utlc-av';
    av.textContent = mine ? 'You'.charAt(0) : (message.sender === 'staff' ? 'S' : aiInitial());

    var wrap = document.createElement('div');
    wrap.className = 'utlc-wrap';

    var who = document.createElement('div');
    who.className = 'utlc-who';
    who.textContent = mine ? 'You' : (message.sender === 'staff' ? ((message.admin_name || 'Support') + ' · Support') : (CFG.aiName || 'AI'));

    var bubble = document.createElement('div');
    bubble.className = 'utlc-bubble';
    bubble.textContent = message.body;

    wrap.appendChild(who);
    wrap.appendChild(bubble);

    if (message.time) {
      var stamp = document.createElement('div');
      stamp.className = 'utlc-stamp';
      stamp.textContent = message.time;
      wrap.appendChild(stamp);
    }

    row.appendChild(av);
    row.appendChild(wrap);
    return row;
  }

  function appendMessage(message, forceScroll) {
    if (!message || state.seen[message.id]) { return false; }
    state.seen[message.id] = true;
    if (Number(message.id) > state.lastId) { state.lastId = Number(message.id); }
    var box = byId('utlc-messages');
    box.appendChild(buildRow(message));
    scrollToBottom(!!forceScroll);
    return true;
  }

  function renderMessages(list, replace) {
    var box = byId('utlc-messages');
    if (replace) {
      box.innerHTML = '';
      state.seen = {};
      state.lastId = 0;
    }
    (list || []).forEach(function (m) { appendMessage(m, false); });
    scrollToBottom(true);
  }

  function showSystem(text) {
    var box = byId('utlc-messages');
    var el = document.createElement('div');
    el.className = 'utlc-sys';
    el.textContent = text;
    box.appendChild(el);
    scrollToBottom(true);
  }

  function showTyping() {
    if (byId('utlc-typing')) { return; }
    var box = byId('utlc-messages');
    var row = document.createElement('div');
    row.className = 'utlc-row';
    row.id = 'utlc-typing';
    row.innerHTML = '<span class="utlc-av">' + esc(aiInitial()) + '</span>' +
      '<div class="utlc-wrap"><div class="utlc-bubble utlc-typing"><i></i><i></i><i></i></div></div>';
    box.appendChild(row);
    scrollToBottom(true);
  }

  function removeTyping() {
    var row = byId('utlc-typing');
    if (row && row.parentNode) { row.parentNode.removeChild(row); }
  }

  function applyConversation(conv) {
    if (!conv) { return; }
    state.closed = !!conv.closed;
    if (typeof conv.ai_active !== 'undefined') { state.aiActive = !!conv.ai_active; }

    var form = byId('utlc-form');
    var closedBox = byId('utlc-closed');
    if (state.closed) {
      form.hidden = true;
      closedBox.hidden = false;
    } else {
      form.hidden = false;
      closedBox.hidden = true;
    }
  }

  /* ------------------------------------------------------------------ conversation boot */

  function resetConversation() {
    state.token = null;
    state.booted = false;
    state.lastId = 0;
    state.seen = {};
    state.closed = false;
    byId('utlc-messages').innerHTML = '';
  }

  function loadHistory() {
    return getJson(CFG.base + '/' + state.token + '/messages?after_id=0').then(function (res) {
      if (!res.ok || !res.data.ok) {
        storeToken(null);
        resetConversation();
        return startConversation();
      }
      renderMessages(res.data.messages || [], true);
      applyConversation(res.data.conversation);
      return true;
    });
  }

  function startConversation() {
    if (state.booting) { return Promise.resolve(false); }
    state.booting = true;

    return postJson(CFG.base + '/start', {
      token: state.token || readToken() || null,
      page: (location.pathname + location.search).slice(0, 240)
    }).then(function (res) {
      state.booting = false;
      if (!res.ok || !res.data.ok) {
        showSystem((res.data && res.data.message) || 'Live chat is unavailable right now. Please try again later.');
        return false;
      }
      state.booted = true;
      state.token = res.data.token;
      storeToken(state.token);
      applyConversation(res.data.conversation);
      if (res.data.created) {
        renderMessages(res.data.messages || [], true);
        return true;
      }
      return loadHistory();
    }).catch(function () {
      state.booting = false;
      showSystem('Network error — could not start the chat. Please try again.');
      return false;
    });
  }

  function ensureBooted() {
    if (state.booted || state.booting) { return; }
    startConversation();
  }

  /* ------------------------------------------------------------------ polling */

  function poll() {
    if (!state.open || !state.booted || !state.token || state.sending) { return; }
    var token = state.token;
    getJson(CFG.base + '/' + token + '/messages?after_id=' + state.lastId).then(function (res) {
      if (state.token !== token) { return; }
      if (res.status === 404 || (res.data && res.data.not_found)) {
        storeToken(null);
        resetConversation();
        state.booted = false;
        ensureBooted();
        return;
      }
      if (!res.ok || !res.data.ok) { return; }
      var added = (res.data.messages || []).filter(function (m) { return appendMessage(m, false); });
      if (added.length) { scrollToBottom(false); }
      applyConversation(res.data.conversation);
    }).catch(function () {});
  }

  /* ------------------------------------------------------------------ send */

  function sendMessage(ev) {
    if (ev) { ev.preventDefault(); }
    var input = byId('utlc-input');
    var body = (input.value || '').trim();
    if (!body || state.sending) { return; }
    if (state.closed) { return; }

    state.sending = true;
    byId('utlc-send').disabled = true;
    if (CFG.auto && state.aiActive) { showTyping(); }

    postJson(CFG.base + '/' + state.token + '/send', { body: body }).then(function (res) {
      removeTyping();
      if (res.data && res.data.not_found) {
        // Session vanished (token unknown) — start a fresh chat and send the message again.
        storeToken(null);
        resetConversation();
        postJson(CFG.base + '/start', { token: null, page: (location.pathname + location.search).slice(0, 240) }).then(function (st) {
          if (!st.ok || !st.data.ok) { return; }
          state.booted = true;
          state.token = st.data.token;
          storeToken(state.token);
          renderMessages(st.data.messages || [], true);
          applyConversation(st.data.conversation);
          state.sending = false;
          byId('utlc-send').disabled = false;
          input.value = body;
          sendMessage();
        });
        return;
      }

      if (!res.ok || !res.data.ok) {
        if (res.data && res.data.closed) {
          applyConversation(res.data.conversation || { closed: true });
          showSystem(res.data.message || 'This chat has been closed.');
          input.value = '';
          return;
        }
        var msg = (res.data && res.data.errors && res.data.errors.body && res.data.errors.body[0]) || (res.data && res.data.message) || 'Message not sent. Please try again.';
        showSystem(msg);
        return;
      }

      input.value = '';
      input.style.height = 'auto';
      (res.data.messages || []).forEach(function (m) { appendMessage(m, false); });
      scrollToBottom(true);
      applyConversation(res.data.conversation);
    }).catch(function () {
      removeTyping();
      showSystem('Network error — the message was not sent. Please try again.');
    }).then(function () {
      state.sending = false;
      byId('utlc-send').disabled = false;
      if (state.open && !state.closed) { input.focus(); }
    });
  }

  /* ------------------------------------------------------------------ open / close */

  function openPanel() {
    if (state.open) { return; }
    state.open = true;

    var panel = byId('utlc-panel');
    panel.hidden = false;
    // force a reflow so the slide-in transition always runs
    void panel.offsetWidth;
    root.classList.add('utlc-open');
    byId('utlc-launcher').setAttribute('aria-expanded', 'true');

    ensureBooted();

    if (state.pollTimer) { clearInterval(state.pollTimer); }
    state.pollTimer = setInterval(poll, 3200);

    setTimeout(function () {
      var input = byId('utlc-input');
      if (input && !state.closed && window.innerWidth > 576) { input.focus(); }
    }, 320);
  }

  function closePanel() {
    if (!state.open) { return; }
    state.open = false;
    root.classList.remove('utlc-open');
    byId('utlc-launcher').setAttribute('aria-expanded', 'false');
    if (state.pollTimer) { clearInterval(state.pollTimer); state.pollTimer = null; }
    setTimeout(function () {
      if (!state.open) { byId('utlc-panel').hidden = true; }
    }, 320);
  }

  function newChat() {
    storeToken(null);
    resetConversation();
    byId('utlc-messages').innerHTML = '';
    state.booted = false;
    ensureBooted();
  }

  /* ------------------------------------------------------------------ events */

  byId('utlc-launcher').addEventListener('click', function () {
    if (state.open) { closePanel(); } else { openPanel(); }
  });
  byId('utlc-close').addEventListener('click', closePanel);

  var backdrop = byId('utlc-backdrop');
  if (backdrop) { backdrop.addEventListener('click', closePanel); }

  document.addEventListener('keydown', function (ev) {
    if (ev.key === 'Escape' && state.open) { closePanel(); }
  });

  var form = byId('utlc-form');
  if (form) { form.addEventListener('submit', sendMessage); }

  var input = byId('utlc-input');
  if (input) {
    input.addEventListener('keydown', function (ev) {
      if (ev.key === 'Enter' && !ev.shiftKey) {
        ev.preventDefault();
        sendMessage(ev);
      }
    });
    input.addEventListener('input', function () {
      input.style.height = 'auto';
      input.style.height = Math.min(120, input.scrollHeight) + 'px';
    });
  }

  var newChatBtn = byId('utlc-newchat');
  if (newChatBtn) { newChatBtn.addEventListener('click', newChat); }

  window.utLiveChat = { open: openPanel, close: closePanel };
})();
