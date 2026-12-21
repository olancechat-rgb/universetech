@extends('layouts.dashboard', ['dashSection' => 'admin'])
@section('title', 'Service Tickets — Universe Tech Admin')

@section('content')
  <div class="db-page-head">
    <div>
      <h1>Service Tickets</h1>
      <p>Service Center requests — {{ ($counts['new'] ?? 0) + ($counts['in_progress'] ?? 0) }} open</p>
    </div>
  </div>

  <section class="db-panel">
    <div class="db-tabs" style="display:flex;gap:2px;padding:0 12px;border-bottom:1px solid #e4e7ec;overflow-x:auto;">
      <a style="padding:12px 16px;font-size:13.5px;font-weight:600;text-decoration:none;border-bottom:2px solid {{ $status === null ? '#d5541a' : 'transparent' }};color:{{ $status === null ? '#d5541a' : '#69707c' }};" href="{{ route('admin.tickets') }}">All</a>
      @foreach (['new' => 'New', 'in_progress' => 'In progress', 'done' => 'Done', 'cancelled' => 'Cancelled'] as $key => $label)
        <a style="padding:12px 16px;font-size:13.5px;font-weight:600;text-decoration:none;border-bottom:2px solid {{ $status === $key ? '#d5541a' : 'transparent' }};color:{{ $status === $key ? '#d5541a' : '#69707c' }};" href="{{ route('admin.tickets', ['status' => $key]) }}">{{ $label }} @if (($counts[$key] ?? 0) > 0)<span class="badge-count">{{ $counts[$key] }}</span>@endif</a>
      @endforeach
    </div>

    <div class="db-table-wrap">
      <table class="db-table">
        <thead><tr><th>Ticket</th><th>Customer</th><th>Device</th><th>Issue</th><th>Hub</th><th>Pickup</th><th>Status</th><th></th></tr></thead>
        <tbody>
          @forelse ($tickets as $ticket)
            <tr>
              <td><b>{{ $ticket->ticket_no }}</b><br><span style="font-size:12px;color:#69707c;">{{ $ticket->created_at->format('d M Y') }}</span></td>
              <td>{{ $ticket->name }}<br><span style="font-size:12px;color:#69707c;">{{ $ticket->phone }}</span></td>
              <td>{{ $ticket->device_type }}</td>
              <td style="max-width:280px;">{{ \Illuminate\Support\Str::limit($ticket->issue, 80) }}</td>
              <td>{{ $ticket->vendor?->shop_name ?? 'any' }}</td>
              <td>{{ $ticket->needs_pickup ? '🏠 Yes' : '—' }}</td>
              <td>
                @if ($ticket->status === 'new')<span class="pill pending">New</span>
                @elseif ($ticket->status === 'in_progress')<span class="pill info">In progress</span>
                @elseif ($ticket->status === 'done')<span class="pill success">Done</span>
                @else<span class="pill danger">Cancelled</span>@endif
              </td>
              <td>
                <form method="post" action="{{ route('admin.tickets.advance', $ticket) }}" style="display:flex;gap:6px;align-items:center;">
                  @csrf
                  <select class="select" name="status" style="width:130px;">
                    @foreach (['new' => 'New', 'in_progress' => 'In progress', 'done' => 'Done', 'cancelled' => 'Cancelled'] as $key => $label)
                      <option value="{{ $key }}" {{ $ticket->status === $key ? 'selected' : '' }}>{{ $label }}</option>
                    @endforeach
                  </select>
                  <button class="btn btn-ghost btn-sm" type="submit">Set</button>
                </form>
              </td>
            </tr>
          @empty
            <tr><td colspan="8" style="text-align:center;padding:30px;color:#69707c;">No tickets.</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
    @include('partials.pagination', ['paginator' => $tickets])
  </section>
@endsection
