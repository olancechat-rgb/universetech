@extends('layouts.dashboard', ['dashSection' => 'admin'])
@section('title', 'RMA / Returns — Universe Tech Admin')

@section('content')
  <div class="db-page-head">
    <div>
      <h1>RMA / Returns</h1>
      <p>Customer return, replacement and warranty requests — {{ $pendingTotal = 0 }} waiting</p>
    </div>
  </div>

  <section class="db-panel">
    <div class="db-tabs" style="display:flex;gap:2px;padding:0 12px;border-bottom:1px solid #e4e7ec;overflow-x:auto;">
      <a style="padding:12px 16px;font-size:13.5px;font-weight:600;text-decoration:none;border-bottom:2px solid {{ $status === null ? '#d5541a' : 'transparent' }};color:{{ $status === null ? '#d5541a' : '#69707c' }};" href="{{ route('admin.rmas') }}">All</a>
      @foreach (['requested' => 'Requested', 'approved' => 'Pickup scheduled', 'completed' => 'Completed', 'rejected' => 'Rejected'] as $key => $label)
        <a style="padding:12px 16px;font-size:13.5px;font-weight:600;text-decoration:none;border-bottom:2px solid {{ $status === $key ? '#d5541a' : 'transparent' }};color:{{ $status === $key ? '#d5541a' : '#69707c' }};" href="{{ route('admin.rmas', ['status' => $key]) }}">{{ $label }} @if (($counts[$key] ?? 0) > 0)<span class="badge-count">{{ $counts[$key] }}</span>@endif</a>
      @endforeach
    </div>

    @forelse ($rmas as $rma)
      <div style="padding:16px 18px;border-bottom:1px solid #eef0f3;">
        <div style="display:flex;gap:10px;align-items:center;flex-wrap:wrap;margin-bottom:6px;">
          <b>{{ $rma->rma_no }}</b>
          <span class="pill muted">{{ $rma->type }}</span>
          <span class="pill {{ $rma->status === 'requested' ? 'pending' : ($rma->status === 'approved' ? 'info' : ($rma->status === 'completed' ? 'success' : 'danger')) }}">{{ ucfirst($rma->status) }}</span>
          <a href="{{ route('admin.orders.show', $rma->order) }}" style="font-size:12.5px;color:#1558b8;">order {{ $rma->order->order_no }}</a>
          <span style="font-size:12.5px;color:#69707c;">by {{ $rma->user?->name }} · {{ $rma->created_at->format('d M Y') }}</span>
        </div>
        <p style="margin:0 0 8px;font-size:13.5px;color:#454c56;"><b>{{ $rma->product?->name ?? $rma->orderItem?->name }}</b> — {{ $rma->reason }}</p>
        @if ($rma->resolution_note)
          <p style="margin:0 0 8px;font-size:12.5px;color:#69707c;"><b>Resolution:</b> {{ $rma->resolution_note }}</p>
        @endif

        <div style="display:flex;gap:8px;flex-wrap:wrap;">
          @if ($rma->status === 'requested')
            <form method="post" action="{{ route('admin.rmas.approve', $rma) }}" style="display:flex;gap:6px;">
              @csrf
              <input class="input" style="width:240px;" type="text" name="note" placeholder="optional pickup note" maxlength="300">
              <button class="btn btn-sm btn-orange" type="submit">✓ Approve &amp; Schedule Pickup</button>
            </form>
            <form method="post" action="{{ route('admin.rmas.reject', $rma) }}" style="display:flex;gap:6px;">
              @csrf
              <input class="input" style="width:240px;" type="text" name="note" required placeholder="rejection reason" maxlength="300">
              <button class="btn btn-sm btn-ghost" type="submit">Reject</button>
            </form>
          @elseif ($rma->status === 'approved')
            <form method="post" action="{{ route('admin.rmas.complete', $rma) }}" style="display:flex;gap:6px;">
              @csrf
              <input class="input" style="width:240px;" type="text" name="note" placeholder="optional closing note" maxlength="300">
              <button class="btn btn-sm btn-orange" type="submit">Mark Completed</button>
            </form>
            <form method="post" action="{{ route('admin.rmas.reject', $rma) }}" style="display:flex;gap:6px;">
              @csrf
              <input class="input" style="width:240px;" type="text" name="note" required placeholder="rejection reason" maxlength="300">
              <button class="btn btn-sm btn-ghost" type="submit">Reject</button>
            </form>
          @endif
        </div>
      </div>
    @empty
      <div class="db-panel-body" style="text-align:center;padding:42px 20px;">
        <div style="font-size:34px;margin-bottom:8px;">⟲</div>
        <p style="margin:0;font-weight:700;">No {{ $status ?? '' }} RMA requests</p>
        <p style="color:#69707c;font-size:13.5px;margin:4px 0 0;">Customer returns land here for processing.</p>
      </div>
    @endforelse

    @include('partials.pagination', ['paginator' => $rmas])
  </section>
@endsection
