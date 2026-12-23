@extends('layouts.admin')
@section('title', 'Notifications — Universe Tech Admin')

@section('content')
  <div class="db-page-head">
    <div>
      <h1>Notifications</h1>
      <p>Updates that need your attention — stock requests waiting for review, approvals, dispatches and receipts.</p>
    </div>
    <div class="br-head-actions">
      @if ($unreadCount > 0)
        <form method="post" action="{{ route('admin.notifications.readAll') }}">
          @csrf
          <button class="btn btn-ghost btn-sm" type="submit">Mark all as read</button>
        </form>
      @endif
    </div>
  </div>

  <section class="db-panel">
    <div class="db-tabs">
      <a class="{{ $filter === 'all' ? 'active' : '' }}" href="{{ route('admin.notifications.index') }}">All <span class="badge-count">{{ $totalCount }}</span></a>
      <a class="{{ $filter === 'unread' ? 'active' : '' }}" href="{{ route('admin.notifications.index', ['filter' => 'unread']) }}">Unread @if ($unreadCount > 0)<span class="badge-count">{{ $unreadCount }}</span>@endif</a>
    </div>

    <div class="nt-list">
      @forelse ($items as $n)
        @php
          $d = is_array($n->data) ? $n->data : [];
          $unread = $n->read_at === null;
        @endphp
        <div class="nt-item {{ $unread ? 'unread' : '' }}">
          <span class="nt-dot" aria-hidden="true"></span>
          <div class="nt-main">
            <div class="nt-title">{{ $d['title'] ?? 'Notification' }}</div>
            @if (! empty($d['message']))<div class="nt-msg">{{ $d['message'] }}</div>@endif
            <div class="nt-meta">{{ $unread ? 'Unread' : 'Read' }} · {{ \App\Support\Clock::display($n->created_at, 'd M Y, h:i A') }}@if (! empty($d['request_no'])) · <span class="br-mono">{{ $d['request_no'] }}</span>@endif</div>
          </div>
          <div class="nt-actions">
            @if (! empty($d['url']))
              <a class="btn btn-ghost btn-sm" href="{{ route('admin.notifications.open', $n->id) }}">Open</a>
            @endif
            @if ($unread)
              <form method="post" action="{{ route('admin.notifications.read', $n->id) }}">
                @csrf
                <button class="btn btn-ghost btn-sm" type="submit">Mark read</button>
              </form>
            @endif
          </div>
        </div>
      @empty
        <div class="nt-empty">{{ $filter === 'unread' ? 'You are all caught up — no unread notifications.' : 'No notifications yet.' }}</div>
      @endforelse
    </div>
    @include('partials.pagination', ['paginator' => $items])
  </section>
@endsection
