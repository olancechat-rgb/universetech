@php
    $lcWidget = \App\Services\LiveChat\LiveChatConfig::widgetConfig();
@endphp
@if ($lcWidget['enabled'])
@php
    $lcTheme = $lcWidget['theme'];
    $lcStyle = '--utlc-primary:'.$lcTheme['primary'].';--utlc-header-text:'.$lcTheme['headerText'].';--utlc-bg:'.$lcTheme['bg'].';--utlc-text:'.$lcTheme['text'].';--utlc-bot:'.$lcTheme['botBubble'].';--utlc-user-bg:'.$lcTheme['userBubble'].';--utlc-user-text:'.$lcTheme['userText'].';';
    $lcPanelStyle = 'width:'.$lcWidget['width'].'px;height:'.$lcWidget['height'].'vh;';
    $lcSiteName = \App\Models\Setting::get('site_name', 'Universe Tech');
    $lcInitial = mb_strtoupper(mb_substr($lcWidget['aiName'] !== '' ? $lcWidget['aiName'] : 'A', 0, 1));
    $lcBoot = [
        'base' => url('/livechat'),
        'csrf' => csrf_token(),
        'auto' => $lcWidget['auto'],
        'aiName' => $lcWidget['aiName'],
        'title' => $lcWidget['title'],
        'welcome' => $lcWidget['welcome'],
    ];
@endphp
<link rel="stylesheet" href="{{ asset('css/livechat-widget.css') }}">
<div id="ut-livechat" class="utlc-root utlc-panel-{{ $lcWidget['side'] }} utlc-launch-{{ $lcWidget['launcherSide'] }}" style="{{ $lcStyle }}">

  {{-- Floating launcher (right side by default) --}}
  <button type="button" class="utlc-launcher" id="utlc-launcher" aria-label="Open live chat" aria-expanded="false" aria-controls="utlc-panel">
    <span class="utlc-launcher-ring" aria-hidden="true"></span>
    <svg class="utlc-ico-chat" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 11.5a8.4 8.4 0 0 1-9 8.4 9 9 0 0 1-3.8-.8L3 21l1.9-4.6A8.2 8.2 0 0 1 3.6 11.5 8.4 8.4 0 0 1 12 3a8.4 8.4 0 0 1 9 8.5z"/><path d="M8.5 10.5h7M8.5 13.5h4.5"/></svg>
    <svg class="utlc-ico-close" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg>
  </button>

  <div class="utlc-backdrop" id="utlc-backdrop" aria-hidden="true"></div>

  {{-- Full-height chat panel (left side, top to bottom by default) --}}
  <section class="utlc-panel" id="utlc-panel" role="dialog" aria-modal="true" aria-label="{{ $lcWidget['title'] }}" style="{{ $lcPanelStyle }}" hidden>
    <header class="utlc-head">
      <span class="utlc-avatar" id="utlc-avatar" aria-hidden="true">{{ $lcInitial }}</span>
      <div class="utlc-head-txt">
        <b>{{ $lcWidget['title'] }}</b>
        <small><span class="utlc-dot" aria-hidden="true"></span>{{ $lcWidget['subtitle'] }}</small>
      </div>
      <button type="button" class="utlc-head-btn" id="utlc-close" aria-label="Close chat">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg>
      </button>
    </header>

    <div class="utlc-body">
      <div class="utlc-messages" id="utlc-messages" aria-live="polite"></div>
    </div>

    <div class="utlc-closed" id="utlc-closed" hidden>
      <p>This chat was closed by our support team.</p>
      <button type="button" class="utlc-newchat" id="utlc-newchat">Start a new chat</button>
    </div>

    <form class="utlc-composer" id="utlc-form" autocomplete="off">
      <textarea class="utlc-input" id="utlc-input" rows="1" maxlength="2000" placeholder="Type your message…" aria-label="Type your message"></textarea>
      <button class="utlc-send" type="submit" id="utlc-send" aria-label="Send message">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M22 2L11 13"/><path d="M22 2l-7 20-4-9-9-4 20-7z"/></svg>
      </button>
    </form>

    <div class="utlc-foot">Powered by <b>{{ $lcWidget['aiName'] }}</b> · {{ $lcSiteName }} Live Chat</div>
  </section>
</div>

<script>
window.UTLiveChat = @json($lcBoot);
</script>
<script src="{{ asset('js/livechat-widget.js') }}" defer></script>
@endif
