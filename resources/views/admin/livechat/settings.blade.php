@extends('layouts.admin')
@section('title', 'Live Chat Settings — Universe Tech Admin')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/livechat-admin.css') }}">
<style>
    .lcs-layout { display: grid; grid-template-columns: minmax(0, 1fr) 360px; gap: 18px; align-items: start; }
    @media (max-width: 1100px) { .lcs-layout { grid-template-columns: 1fr; } }
</style>
@endpush

@section('content')
  @php
    $s = $settings;
    $test = session('livechat_test');
  @endphp

  <a class="back-link" href="{{ route('admin.livechat.index') }}">
    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M15 5l-7 7 7 7"/></svg>
    Back to Live Chat
  </a>

  <div class="db-page-head">
    <div>
      <h1>Live Chat Settings</h1>
      <p>Master switches, widget texts, theme (side, size, colours) and AI behaviour. <b>Live Chat Auto</b> lets the AI answer and complete chats automatically — including existing manual chat history.</p>
    </div>
    <div style="display:flex;gap:8px;flex-wrap:wrap;">
      <a class="btn btn-ghost btn-sm" href="{{ route('admin.livechat.departments.index') }}">Departments &amp; AI Prompts</a>
      <a class="btn btn-ghost btn-sm" href="{{ route('admin.livechat.university.index') }}">Live Chat University</a>
      <a class="btn btn-ghost btn-sm" href="{{ route('admin.livechat.providers') }}">AI Providers</a>
    </div>
  </div>

  @if ($test)
    <div class="lcs-test-msg {{ ! empty($test['ok']) ? 'ok' : 'fail' }}">
      <b>{{ ! empty($test['ok']) ? '✓ AI connection test passed' : '⚠ AI connection test failed' }}</b> — {{ $test['message'] ?? '' }}
    </div>
  @endif

  <form method="post" action="{{ route('admin.livechat.settings.update') }}" id="lcs-form">
    @csrf
    <div class="lcs-layout">
      <div>
        {{-- ---------------------------------------------------- master switches --}}
        <section class="db-panel">
          <div class="db-panel-head"><h2>Master switches</h2></div>
          <div class="db-panel-body">
            <div class="lcs-grid">
              <div class="lcs-switch-card {{ $s['livechat_enabled'] === '1' ? 'on' : '' }}" style="grid-column:1/-1;">
                <label class="lcs-switch">
                  <input type="checkbox" name="livechat_enabled" value="1" id="sw-enabled" @checked($s['livechat_enabled'] === '1')>
                  <span></span>
                </label>
                <div class="txt">
                  <b>Live Chat widget on the public website</b>
                  <p>When ON, the live chat icon appears on the storefront (right side by default — change it under Theme → Launcher icon side). Clicking it opens the tall chat panel (Gemini / ChatGPT style) — visitors can chat with the AI and staff.</p>
                </div>
              </div>

              <div class="lcs-switch-card {{ $s['livechat_auto'] === '1' ? 'on' : '' }}" style="grid-column:1/-1;">
                <label class="lcs-switch">
                  <input type="checkbox" name="livechat_auto" value="1" id="sw-auto" @checked($s['livechat_auto'] === '1')>
                  <span></span>
                </label>
                <div class="txt">
                  <b>Live Chat Auto — AI answers automatically (no staff needed)</b>
                  <p>When ON, the AI reads every new visitor message, searches the catalog, checks orders, creates orders with the customer's confirmation and completes the chat by itself. Switching it ON also applies the AI to open <b>manual</b> chat history; switching it OFF returns every open chat to manual staff answering. Staff can still <b>Take over</b> any individual chat from the dashboard.</p>
                </div>
              </div>

              <div class="lcs-switch-card {{ $s['livechat_allow_order_create'] === '1' ? 'on' : '' }}" style="grid-column:1/-1;">
                <label class="lcs-switch">
                  <input type="checkbox" name="livechat_allow_order_create" value="1" id="sw-order" @checked($s['livechat_allow_order_create'] === '1')>
                  <span></span>
                </label>
                <div class="txt">
                  <b>Let the AI create orders (create_order tool)</b>
                  <p>When ON, the AI can place a real order through the normal checkout engine (stock lock, delivery fee, payment record) after confirming product, quantity, name, phone, address and payment method with the customer. Turn OFF to make the AI explain checkout steps and hand over instead.</p>
                </div>
              </div>
            </div>
          </div>
        </section>

        {{-- ---------------------------------------------------- texts --}}
        <section class="db-panel" style="margin-top:16px;">
          <div class="db-panel-head"><h2>Widget texts &amp; AI identity</h2></div>
          <div class="db-panel-body">
            <div class="lcs-grid">
              <label class="lcs-field">
                <span class="lbl">AI assistant name</span>
                <input class="input" type="text" name="livechat_ai_name" id="f-ai-name" value="{{ $s['livechat_ai_name'] }}" maxlength="40" required>
                <span class="hint">Shown in the widget header and as the AI bubble author (e.g. UniBot).</span>
              </label>
              <label class="lcs-field">
                <span class="lbl">Widget title</span>
                <input class="input" type="text" name="livechat_widget_title" id="f-title" value="{{ $s['livechat_widget_title'] }}" maxlength="80" required>
              </label>
              <label class="lcs-field">
                <span class="lbl">Widget subtitle</span>
                <input class="input" type="text" name="livechat_widget_subtitle" id="f-subtitle" value="{{ $s['livechat_widget_subtitle'] }}" maxlength="120">
                <span class="hint">Small status line under the title in the chat header.</span>
              </label>
              <label class="lcs-field">
                <span class="lbl">Welcome message</span>
                <textarea class="textarea" name="livechat_welcome" id="f-welcome" rows="3" maxlength="600" required>{{ $s['livechat_welcome'] }}</textarea>
                <span class="hint">First message a visitor sees when the chat starts (Bangla + English works well).</span>
              </label>
              <label class="lcs-field">
                <span class="lbl">Handover message</span>
                <textarea class="textarea" name="livechat_handover_message" rows="2" maxlength="300" required>{{ $s['livechat_handover_message'] }}</textarea>
                <span class="hint">Shown as a system notice when the AI (or the visitor) asks for a human agent.</span>
              </label>
              <label class="lcs-field">
                <span class="lbl">AI fallback message</span>
                <textarea class="textarea" name="livechat_fallback_message" rows="2" maxlength="300" required>{{ $s['livechat_fallback_message'] }}</textarea>
                <span class="hint">Shown when the AI gateway fails (bad key, quota, timeout) — the chat then waits for staff.</span>
              </label>
            </div>
          </div>
        </section>

        {{-- ---------------------------------------------------- appearance --}}
        <section class="db-panel" style="margin-top:16px;">
          <div class="db-panel-head"><h2>Theme — layout, size &amp; colours</h2></div>
          <div class="db-panel-body">
            <div class="lcs-grid">
              <div class="lcs-sec-title">Layout &amp; size</div>
              <label class="lcs-field">
                <span class="lbl">Chat panel side</span>
                <select class="select" name="livechat_panel_side" id="f-side">
                  <option value="left" @selected($s['livechat_panel_side'] === 'left')>Left side — slides in from the left, full height</option>
                  <option value="right" @selected($s['livechat_panel_side'] === 'right')>Right side</option>
                </select>
                <span class="hint">Default: left side, top to bottom (like Gemini / ChatGPT).</span>
              </label>
              <label class="lcs-field">
                <span class="lbl">Launcher icon side</span>
                <select class="select" name="livechat_launcher_side">
                  <option value="right" @selected($s['livechat_launcher_side'] === 'right')>Right side of the page</option>
                  <option value="left" @selected($s['livechat_launcher_side'] === 'left')>Left side of the page</option>
                </select>
                <span class="hint">The floating chat button on the public site.</span>
              </label>
              <label class="lcs-field">
                <span class="lbl">Panel width (px)</span>
                <input class="input" type="number" name="livechat_panel_width" id="f-width" value="{{ $s['livechat_panel_width'] }}" min="320" max="720" step="10" required>
                <span class="hint">320 – 720 px. On phones the panel always takes the full width.</span>
              </label>
              <label class="lcs-field">
                <span class="lbl">Panel height (% of screen height)</span>
                <input class="input" type="number" name="livechat_panel_height" id="f-height" value="{{ $s['livechat_panel_height'] }}" min="60" max="100" step="5" required>
                <span class="hint">100 = exactly top to bottom, full height.</span>
              </label>

              <div class="lcs-sec-title">Colours</div>
              <label class="lcs-field">
                <span class="lbl">Brand colour (launcher, header, send button)</span>
                <div class="lcs-color">
                  <input type="color" value="{{ $s['livechat_theme_primary'] }}" data-color-for="f-c-primary" aria-label="Pick brand colour">
                  <input class="input" type="text" id="f-c-primary" name="livechat_theme_primary" value="{{ $s['livechat_theme_primary'] }}" pattern="^#[0-9a-fA-F]{6}$" maxlength="7" required>
                </div>
              </label>
              <label class="lcs-field">
                <span class="lbl">Header text colour</span>
                <div class="lcs-color">
                  <input type="color" value="{{ $s['livechat_theme_header_text'] }}" data-color-for="f-c-headtext" aria-label="Pick header text colour">
                  <input class="input" type="text" id="f-c-headtext" name="livechat_theme_header_text" value="{{ $s['livechat_theme_header_text'] }}" pattern="^#[0-9a-fA-F]{6}$" maxlength="7" required>
                </div>
              </label>
              <label class="lcs-field">
                <span class="lbl">Panel background</span>
                <div class="lcs-color">
                  <input type="color" value="{{ $s['livechat_theme_bg'] }}" data-color-for="f-c-bg" aria-label="Pick panel background">
                  <input class="input" type="text" id="f-c-bg" name="livechat_theme_bg" value="{{ $s['livechat_theme_bg'] }}" pattern="^#[0-9a-fA-F]{6}$" maxlength="7" required>
                </div>
              </label>
              <label class="lcs-field">
                <span class="lbl">Text colour</span>
                <div class="lcs-color">
                  <input type="color" value="{{ $s['livechat_theme_text'] }}" data-color-for="f-c-text" aria-label="Pick text colour">
                  <input class="input" type="text" id="f-c-text" name="livechat_theme_text" value="{{ $s['livechat_theme_text'] }}" pattern="^#[0-9a-fA-F]{6}$" maxlength="7" required>
                </div>
              </label>
              <label class="lcs-field">
                <span class="lbl">AI / staff bubble background</span>
                <div class="lcs-color">
                  <input type="color" value="{{ $s['livechat_theme_bot_bubble'] }}" data-color-for="f-c-bot" aria-label="Pick incoming bubble colour">
                  <input class="input" type="text" id="f-c-bot" name="livechat_theme_bot_bubble" value="{{ $s['livechat_theme_bot_bubble'] }}" pattern="^#[0-9a-fA-F]{6}$" maxlength="7" required>
                </div>
              </label>
              <label class="lcs-field">
                <span class="lbl">Visitor bubble background</span>
                <div class="lcs-color">
                  <input type="color" value="{{ $s['livechat_theme_user_bubble'] }}" data-color-for="f-c-user" aria-label="Pick visitor bubble colour">
                  <input class="input" type="text" id="f-c-user" name="livechat_theme_user_bubble" value="{{ $s['livechat_theme_user_bubble'] }}" pattern="^#[0-9a-fA-F]{6}$" maxlength="7" required>
                </div>
              </label>
              <label class="lcs-field">
                <span class="lbl">Visitor bubble text colour</span>
                <div class="lcs-color">
                  <input type="color" value="{{ $s['livechat_theme_user_text'] }}" data-color-for="f-c-usertext" aria-label="Pick visitor bubble text colour">
                  <input class="input" type="text" id="f-c-usertext" name="livechat_theme_user_text" value="{{ $s['livechat_theme_user_text'] }}" pattern="^#[0-9a-fA-F]{6}$" maxlength="7" required>
                </div>
              </label>
            </div>
          </div>
        </section>

        {{-- ---------------------------------------------------- AI behaviour --}}
        <section class="db-panel" id="lc-ai" style="margin-top:16px;">
          <div class="db-panel-head"><h2>AI behaviour</h2></div>
          <div class="db-panel-body">
            <div class="lcs-grid">
              <label class="lcs-field">
                <span class="lbl">Knowledge articles injected per message (top K)</span>
                <input class="input" type="number" name="livechat_knowledge_top_k" value="{{ $s['livechat_knowledge_top_k'] }}" min="1" max="10" step="1" required>
                <span class="hint">How many matching Live Chat University Q&amp;As are added to the AI prompt (1–10).</span>
              </label>
              <label class="lcs-field">
                <span class="lbl">Max tool calls per customer message</span>
                <input class="input" type="number" name="livechat_tool_rounds" value="{{ $s['livechat_tool_rounds'] }}" min="0" max="3" step="1" required>
                <span class="hint">search_products / lookup_order / create_order / handover rounds before the AI must answer (0–3).</span>
              </label>
              <div class="lcs-field full">
                <div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap;background:#f8f9fb;border:1px solid #e4e7ec;border-radius:11px;padding:11px 14px;">
                  <span style="font-size:13px;">
                    <b>Default AI provider:</b>
                    @if ($defaultProvider)
                      {{ $defaultProvider->name }} <code style="font-size:12px;color:#69707c;">{{ $defaultProvider->model }}</code>
                      @if ($defaultProvider->last_tested_at)
                        <span class="pill {{ $defaultProvider->last_test_ok ? 'success' : 'danger' }}" style="margin-left:4px;">{{ $defaultProvider->last_test_ok ? 'Test OK' : 'Last test failed' }}</span>
                      @else
                        <span class="pill pending" style="margin-left:4px;">Not tested yet</span>
                      @endif
                    @else
                      <span class="pill danger">No enabled provider — set one in AI Providers</span>
                    @endif
                  </span>
                  <span style="margin-left:auto;display:flex;gap:8px;">
                    <button class="btn btn-ghost btn-sm" type="submit" form="lcs-test-form">Test default AI</button>
                    <a class="btn btn-ghost btn-sm" href="{{ route('admin.livechat.providers') }}">Configure providers →</a>
                  </span>
                </div>
                <span class="hint">Departments can override this with their own provider (Live Chat → Departments &amp; AI Prompts).</span>
              </div>
            </div>
          </div>
        </section>

        <div style="display:flex;gap:10px;align-items:center;margin-top:16px;">
          <button class="btn btn-orange" type="submit">Save Live Chat Settings</button>
          <span style="font-size:12px;color:#8a919d;">Saved values apply to the public widget immediately.</span>
        </div>
      </div>

      {{-- ---------------------------------------------------- live preview --}}
      <div class="lcs-preview">
        <section class="db-panel">
          <div class="db-panel-head"><h2>Live widget preview</h2></div>
          <div class="db-panel-body">
            <div class="lcs-preview-box" id="pv-box">
              <div class="lcs-preview-head" id="pv-head">
                <span class="av" id="pv-av">U</span>
                <div>
                  <b id="pv-title">{{ $s['livechat_widget_title'] }}</b>
                  <small id="pv-subtitle">{{ $s['livechat_widget_subtitle'] }}</small>
                </div>
              </div>
              <div class="lcs-preview-body" id="pv-body">
                <div class="lcs-preview-bubble" id="pv-bot">{{ $s['livechat_welcome'] }}</div>
                <div class="lcs-preview-bubble me" id="pv-user">I want to buy a laptop under ৳60,000</div>
              </div>
              <div class="lcs-preview-input" id="pv-input">
                <span>Type a message…</span>
                <i id="pv-send">➤</i>
              </div>
            </div>
            <p style="margin:12px 0 0;font-size:12px;color:#8a919d;line-height:1.5;">Preview only — the real widget follows the same colours, panel side (<span id="pv-side-label">{{ $s['livechat_panel_side'] }}</span>) and sizes.</p>
          </div>
        </section>

        <section class="db-panel" style="margin-top:14px;">
          <div class="db-panel-head"><h2>At a glance</h2></div>
          <div class="db-panel-body" style="font-size:13px;line-height:1.9;">
            <div>Open conversations: <b>{{ $stats['open'] }}</b></div>
            <div>Active University Q&amp;A: <b>{{ $stats['knowledge'] }}</b></div>
            <div>Enabled AI providers: <b>{{ $stats['providers'] }}</b></div>
            <div>Departments: <b>{{ $departments->count() }}</b></div>
          </div>
        </section>
      </div>
    </div>
  </form>

  {{-- test button posts through this form --}}
  <form method="post" action="{{ route('admin.livechat.settings.test-ai') }}" id="lcs-test-form" style="display:none;">@csrf</form>

  {{-- ---------------------------------------------------- departments overview --}}
  <section class="db-panel" style="margin-top:16px;">
    <div class="db-panel-head">
      <h2>Departments — which AI does what</h2>
      <a class="btn btn-ghost btn-sm" href="{{ route('admin.livechat.departments.index') }}">Manage departments &amp; prompts</a>
    </div>
    <div class="db-table-wrap">
      <table class="db-table">
        <thead><tr><th>Department</th><th>AI provider</th><th>Knowledge Q&amp;A</th><th>Status</th><th style="text-align:right;">Actions</th></tr></thead>
        <tbody>
          @forelse ($departments as $dept)
            <tr>
              <td><b>{{ $dept->name }}</b><br><small style="color:#8a919d;">{{ $dept->description ?: $dept->slug }}</small></td>
              <td>{{ $dept->provider?->name ?? 'Default provider' }}</td>
              <td>{{ $dept->knowledge_count }}</td>
              <td>
                @if ($dept->is_default)<span class="pill info">Default</span>@endif
                <span class="pill {{ $dept->is_active ? 'success' : 'muted' }}">{{ $dept->is_active ? 'Active' : 'Inactive' }}</span>
              </td>
              <td style="text-align:right;"><a class="btn btn-ghost btn-sm" href="{{ route('admin.livechat.departments.edit', $dept) }}">Edit prompt</a></td>
            </tr>
          @empty
            <tr><td colspan="5" style="text-align:center;color:#8a919d;padding:20px;">No departments yet — run the migration or add one.</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </section>
@endsection

@push('scripts')
<script>
(function () {
  function $(id) { return document.getElementById(id); }

  // Sync each colour picker with its hex text field
  document.querySelectorAll('input[type=color][data-color-for]').forEach(function (picker) {
    var text = $(picker.getAttribute('data-color-for'));
    if (!text) { return; }
    picker.addEventListener('input', function () {
      text.value = picker.value;
      updatePreview();
    });
    text.addEventListener('input', function () {
      if (/^#[0-9a-fA-F]{6}$/.test(text.value.trim())) { picker.value = text.value.trim(); }
      updatePreview();
    });
  });

  function val(id, fallback) { var el = $(id); return el && el.value ? el.value : fallback; }

  function updatePreview() {
    var primary = val('f-c-primary', '#f26522');
    var headText = val('f-c-headtext', '#ffffff');
    var bg = val('f-c-bg', '#ffffff');
    var text = val('f-c-text', '#232a33');
    var bot = val('f-c-bot', '#f1f3f6');
    var user = val('f-c-user', '#f26522');
    var userText = val('f-c-usertext', '#ffffff');

    $('pv-head').style.background = primary;
    $('pv-head').style.color = headText;
    $('pv-body').style.background = bg;
    $('pv-body').style.color = text;
    $('pv-bot').style.background = bot;
    $('pv-bot').style.color = text;
    $('pv-user').style.background = user;
    $('pv-user').style.color = userText;
    $('pv-send').style.background = primary;
    $('pv-title').textContent = val('f-title', 'Universe Tech Support');
    $('pv-subtitle').textContent = val('f-subtitle', '');
    $('pv-bot').textContent = val('f-welcome', '');
    var name = val('f-ai-name', 'U');
    $('pv-av').textContent = name ? name.trim().charAt(0).toUpperCase() : 'U';
    $('pv-side-label').textContent = $('f-side') ? $('f-side').value : 'left';
  }

  ['f-title', 'f-subtitle', 'f-welcome', 'f-ai-name', 'f-side'].forEach(function (id) {
    var el = $(id);
    if (el) { el.addEventListener('input', updatePreview); el.addEventListener('change', updatePreview); }
  });

  // Toggle card highlight + confirm when Live Chat Auto flips
  document.querySelectorAll('.lcs-switch input[type=checkbox]').forEach(function (cb) {
    cb.addEventListener('change', function () {
      var card = cb.closest('.lcs-switch-card');
      if (card) { card.classList.toggle('on', cb.checked); }
    });
  });

  updatePreview();
})();
</script>
@endpush
