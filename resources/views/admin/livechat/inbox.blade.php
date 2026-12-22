@extends('layouts.admin')
@section('title', 'Live Chat Dashboard — Universe Tech Admin')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/livechat-admin.css') }}">
@endpush

@section('content')
  <div class="db-page-head">
    <div>
      <h1>Live Chat Dashboard</h1>
      <p>
        Answer visitors manually from here — every staff member with <b>livechat.view</b> can chat.
        @if ($auto)
          <b>Live Chat Auto is ON</b> — the AI answers new chats automatically; use <b>Take over</b> to pause the AI on any chat and reply yourself.
        @else
          <b>Live Chat Auto is OFF</b> — every chat waits for a staff reply.
        @endif
      </p>
    </div>
    <div class="lc-head-actions">
      <span class="pill {{ $enabled ? 'success' : 'muted' }}">Widget {{ $enabled ? 'enabled' : 'disabled' }}</span>
      <span class="pill {{ $auto ? 'success' : 'info' }}">Live Chat Auto {{ $auto ? 'ON' : 'OFF' }}</span>
      <a class="btn btn-ghost btn-sm" href="{{ route('admin.livechat.settings') }}">Live Chat Settings</a>
      <a class="btn btn-ghost btn-sm" href="{{ route('admin.livechat.university.index') }}">University</a>
      <a class="btn btn-ghost btn-sm" href="{{ route('admin.livechat.providers') }}">AI Providers</a>
    </div>
  </div>

  <div class="lc-shell" id="lc-shell" data-open-id="{{ $openId }}">
    <aside class="lc-list-pane">
      <div class="lc-pane-head">
        <h2>Conversations</h2>
        <span class="lc-total" id="lc-total">{{ $counts['open'] }} open · {{ $counts['awaiting'] }} awaiting reply</span>
      </div>
      <div class="lc-folders" id="lc-folders">
        @foreach ($folders as $key => $label)
          <button type="button" class="lc-folder {{ $folder === $key ? 'is-active' : '' }}" data-folder="{{ $key }}">
            {{ $label }} <span class="lc-folder-count" data-count="{{ $key }}">{{ $counts[$key] ?? 0 }}</span>
          </button>
        @endforeach
      </div>
      <form class="lc-search" id="lc-search-form" action="{{ route('admin.livechat.index') }}" method="get" onsubmit="return false;">
        <input class="input" type="search" id="lc-q" placeholder="Search visitor, phone, order or message…" value="{{ $q }}" autocomplete="off">
      </form>
      <div class="lc-list" id="lc-list">
        <div class="lc-empty">Loading conversations…</div>
      </div>
    </aside>

    <section class="lc-thread-pane">
      <div class="lc-thread-empty" id="lc-thread-empty">
        <svg width="46" height="46" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M21 11.5a8.4 8.4 0 0 1-9 8.4 9 9 0 0 1-3.8-.8L3 21l1.9-4.6A8.2 8.2 0 0 1 3.6 11.5 8.4 8.4 0 0 1 12 3a8.4 8.4 0 0 1 9 8.5z"/></svg>
        <b>Select a conversation</b>
        <p>Pick a chat from the list to read the full history and reply. New visitor messages arrive here in real time — this page checks for new chats every few seconds.</p>
      </div>

      <div class="lc-thread-wrap" id="lc-thread-wrap" hidden>
        <header class="lc-thread-head">
          <div class="lc-thread-who">
            <span class="lc-avatar" id="lc-th-avatar">V</span>
            <div>
              <b id="lc-th-name">Visitor</b>
              <small id="lc-th-meta"></small>
            </div>
          </div>
          <div class="lc-thread-tags" id="lc-th-badges"></div>
          <div class="lc-thread-actions">
            <button class="btn btn-ghost btn-sm" id="lc-btn-takeover" type="button" title="Pause the AI and assign this chat to you">Take over</button>
            <button class="btn btn-ghost btn-sm" id="lc-btn-resume" type="button" title="Let the AI answer this chat again">Resume AI</button>
            <button class="btn btn-ghost btn-sm" id="lc-btn-close" type="button">Close chat</button>
            <button class="btn btn-orange btn-sm" id="lc-btn-reopen" type="button">Reopen</button>
          </div>
        </header>

        <div class="lc-order-bar" id="lc-order-bar" hidden></div>

        <div class="lc-messages" id="lc-messages"></div>
        <div class="lc-reply-error" id="lc-reply-error" hidden></div>

        <form class="lc-composer" id="lc-composer" autocomplete="off">
          <textarea class="textarea" id="lc-input" rows="2" maxlength="2000" placeholder="Type your reply… (Enter to send, Shift+Enter for a new line)"></textarea>
          <button class="btn btn-orange" type="submit" id="lc-send">Send</button>
        </form>
        <div class="lc-closed-note" id="lc-closed-note" hidden>This conversation is closed. Use <b>Reopen</b> to continue chatting with this visitor.</div>
      </div>
    </section>
  </div>
@endsection

@push('scripts')
<script>
window.LC_ADMIN = {
  csrf: document.querySelector('meta[name="csrf-token"]')?.content || '',
  folder: @json($folder),
  q: @json($q),
  openId: {{ (int) $openId }},
  auto: {{ $auto ? 'true' : 'false' }},
  folders: @json(array_keys($folders)),
  routes: {
    conversations: @json(route('admin.livechat.conversations')),
    base: @json(url('/admin/livechat/conversations'))
  }
};
</script>
<script src="{{ asset('js/livechat-admin.js') }}" defer></script>
@endpush
