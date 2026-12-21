@extends('layouts.dashboard', ['dashSection' => 'admin'])
@section('title', 'Inbox — Universe Tech Admin')

@section('content')
  <div class="db-page-head">
    <div>
      <h1>Messages</h1>
      <p>Contact-form messages — {{ $newCount }} unread</p>
    </div>
    <div style="display:flex;gap:8px;flex-wrap:wrap;">
      <a class="btn btn-ghost btn-sm" href="{{ route('admin.inbox', ['status' => 'new']) }}">Unread</a>
      <a class="btn btn-ghost btn-sm" href="{{ route('admin.inbox', ['status' => 'read']) }}">Read</a>
      <a class="btn btn-ghost btn-sm" href="{{ route('admin.inbox', ['status' => 'all']) }}">All</a>
      <a class="btn btn-ghost btn-sm" href="{{ route('admin.tickets') }}">Service Tickets →</a>
    </div>
  </div>

  <section class="db-panel">
    @forelse ($messages as $message)
      <div style="padding:16px 18px;border-bottom:1px solid #eef0f3;">
        <div style="display:flex;gap:10px;align-items:center;flex-wrap:wrap;margin-bottom:4px;">
          @if (! $message->is_read)<span class="pill pending">New</span>@else<span class="pill muted">Read</span>@endif
          <b style="font-size:14.5px;">{{ $message->subject }}</b>
          <span style="font-size:12.5px;color:#69707c;">{{ $message->name }} &lt;{{ $message->email }}&gt; {{ $message->phone ? '· '.$message->phone : '' }} · {{ $message->created_at->format('d M, h:i A') }}</span>
        </div>
        <p style="margin:0 0 10px;font-size:13.5px;color:#454c56;line-height:1.6;">{{ \Illuminate\Support\Str::limit($message->message, 500) }}</p>
        <div style="display:flex;gap:8px;flex-wrap:wrap;">
          <a class="btn btn-ghost btn-sm" href="mailto:{{ $message->email }}?subject=Re: {{ rawurlencode($message->subject) }}">Reply by Email</a>
          @if (! $message->is_read)
            <form method="post" action="{{ route('admin.inbox.read', $message) }}" style="display:inline;">
              @csrf
              <button class="btn btn-ghost btn-sm" type="submit">Mark Read</button>
            </form>
          @endif
          <form method="post" action="{{ route('admin.inbox.destroy', $message) }}" style="display:inline;" onsubmit="return confirm('Delete this message?');">
            @csrf
            @method('DELETE')
            <button class="btn btn-ghost btn-sm" type="submit" style="color:var(--red);">Delete</button>
          </form>
        </div>
      </div>
    @empty
      <div class="db-panel-body" style="text-align:center;padding:42px 20px;color:#69707c;">
        <p style="margin:0;font-weight:700;color:#454c56;">No {{ $status === 'all' ? '' : $status }} messages</p>
      </div>
    @endforelse
    @include('partials.pagination', ['paginator' => $messages])
  </section>
@endsection
