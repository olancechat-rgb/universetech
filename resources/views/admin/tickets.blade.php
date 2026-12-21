@extends('layouts.admin')
@section('title', 'Service Tickets — Universe Tech Admin')

@section('content')
  <div class="db-page-head">
    <div>
      <h1>Service Tickets</h1>
      <p>Service Center requests — {{ ($counts['new'] ?? 0) + ($counts['in_progress'] ?? 0) }} open</p>
    </div>
  </div>

  <section class="db-panel">
    <div class="db-tabs">
      <a class="{{ $status === null ? 'active' : '' }}" href="{{ route('admin.tickets') }}">All</a>
      @foreach (['new' => 'New', 'in_progress' => 'In progress', 'done' => 'Done', 'cancelled' => 'Cancelled'] as $key => $label)
        <a class="{{ $status === $key ? 'active' : '' }}" href="{{ route('admin.tickets', ['status' => $key]) }}">{{ $label }} @if (($counts[$key] ?? 0) > 0)<span class="badge-count">{{ $counts[$key] }}</span>@endif</a>
      @endforeach
    </div>

    <div class="db-table-wrap">
      <table class="db-table">
          <thead><tr><th>Ticket</th><th>Customer</th><th>Device</th><th>Issue</th><th>Hub</th><th>Pickup</th><th>Status</th><th></th></tr></thead>
        <tbody>
          @forelse ($tickets as $ticket)
            <tr>
              <td><b>{{ $ticket->ticket_no }}</b><br><span style="font-size:12px;color:#7b8490;">{{ \App\Support\Clock::display($ticket->created_at, 'd M Y') }}</span></td>
              <td>{{ $ticket->name }}<br><span style="font-size:12px;color:#7b8490;">{{ $ticket->phone }}</span></td>
              <td>{{ $ticket->device_type }}</td>
              <td style="white-space:normal;min-width:180px;max-width:300px;line-height:1.4;">{{ $ticket->issue }}</td>
              <td>{{ \Illuminate\Support\Str::limit($ticket->vendor?->shop_name ?? 'any', 22) }}</td>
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
                  <select class="select" name="status" style="width:120px;">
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
