@extends('layouts.admin')
@section('title', 'Stock Requests — Universe Tech Admin')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/branches.css') }}">
@endpush

@php
    $role = auth('admin')->user()?->role;
    $canManage = (bool) $role?->hasPermission('branch.manage');
    $canRaise = $canManage || (bool) $role?->hasPermission('branch.request');
    $canView = $canManage || (bool) $role?->hasPermission('branch.view');
@endphp

@section('content')
  <div class="db-page-head">
    <div>
      <h1>Stock Requests</h1>
      <p>Inter-branch requests: a branch asks another branch to send stock — Pending review → Approved → In transit → Received.</p>
    </div>
    <div class="br-head-actions">
      @if ($canView)
        <a class="btn btn-ghost btn-sm" href="{{ route('admin.branches.dashboard') }}">Branch Dashboard</a>
        <a class="btn btn-ghost btn-sm" href="{{ route('admin.branches.stock') }}">Stock Matrix</a>
      @endif
      @if ($canRaise)
        <a class="btn btn-orange btn-sm" href="{{ route('admin.branches.requests.create') }}">+ New Stock Request</a>
      @endif
    </div>
  </div>

  <div class="br-facts">
    <div class="br-fact"><span class="k">Pending review</span><span class="v {{ ($counts['pending'] ?? 0) > 0 ? 'orange' : '' }}">{{ (int) ($counts['pending'] ?? 0) }}</span><span class="s">waiting for the source branch</span></div>
    <div class="br-fact"><span class="k">Ready to dispatch</span><span class="v blue">{{ (int) ($counts['approved'] ?? 0) }}</span><span class="s">approved · stock still at the source</span></div>
    <div class="br-fact"><span class="k">In transit</span><span class="v">{{ (int) ($counts['dispatched'] ?? 0) }}</span><span class="s">{{ number_format($unitsInTransit) }} units on the way</span></div>
    <div class="br-fact"><span class="k">Received this month</span><span class="v green">{{ $receivedThisMonth }}</span><span class="s">{{ \App\Support\Clock::now()->format('F Y') }}</span></div>
  </div>

  <section class="db-panel">
    <div class="db-tabs">
      <a class="{{ $status === '' ? 'active' : '' }}" href="{{ route('admin.branches.requests.index', array_filter(['q' => $search, 'branch' => $branch ?: null])) }}">All <span class="badge-count">{{ $counts->sum() }}</span></a>
      @foreach ($statuses as $key => $meta)
        <a class="{{ $status === $key ? 'active' : '' }}" href="{{ route('admin.branches.requests.index', array_filter(['status' => $key, 'q' => $search, 'branch' => $branch ?: null])) }}">{{ $meta[0] }} @if (($counts[$key] ?? 0) > 0)<span class="badge-count">{{ $counts[$key] }}</span>@endif</a>
      @endforeach
    </div>

    <form class="filter-row" method="get" action="{{ route('admin.branches.requests.index') }}">
      @if ($status !== '')<input type="hidden" name="status" value="{{ $status }}">@endif
      <input class="input" type="search" name="q" value="{{ $search }}" placeholder="Search request no, branch name or code…">
      <select class="select" name="branch" style="max-width:250px;" aria-label="Branch">
        <option value="">Any branch (from or to)</option>
        @foreach ($locations as $loc)
          <option value="{{ $loc->id }}" @selected($branch === (int) $loc->id)>{{ $loc->name }} ({{ $loc->code }})</option>
        @endforeach
      </select>
      <button class="btn btn-sm" type="submit">Search</button>
      @if ($search !== '' || $branch > 0 || $status !== '')
        <a class="btn btn-ghost btn-sm" href="{{ route('admin.branches.requests.index') }}">Reset</a>
      @endif
    </form>

    <div class="db-table-wrap">
      <table class="db-table">
        <thead>
          <tr>
            <th>Request</th>
            <th>Route (source → requesting)</th>
            <th class="br-num">Lines</th>
            <th class="br-num">Units</th>
            <th>Needed by</th>
            <th>Status</th>
            <th>Requested</th>
            <th></th>
          </tr>
        </thead>
        <tbody>
          @forelse ($requests as $sr)
            <tr>
              <td>
                <a href="{{ route('admin.branches.requests.show', $sr) }}"><b class="br-mono">{{ $sr->request_no }}</b></a>
                @if ($sr->isUrgent())<span class="pill danger" style="font-size:10px;margin-left:4px;">Urgent</span>@endif
              </td>
              <td>
                {{ $sr->fromWarehouse?->name ?? '—' }}
                <span class="br-muted">→</span>
                <b>{{ $sr->toWarehouse?->name ?? '—' }}</b>
              </td>
              <td class="br-num">{{ $sr->items_count }}</td>
              <td class="br-num">
                <b>{{ number_format((int) $sr->requested_units) }}</b>
                @if ($sr->approved_units !== null && in_array($sr->status, ['approved', 'dispatched', 'received'], true))
                  <span class="br-sub">approved {{ number_format((int) $sr->approved_units) }}</span>
                @endif
              </td>
              <td>{{ $sr->needed_by ? $sr->needed_by->format('d M Y') : '—' }}</td>
              <td><span class="pill {{ $sr->statusClass() }}">{{ $sr->statusLabel() }}</span></td>
              <td>
                {{ \App\Support\Clock::display($sr->created_at, 'd M Y') }}
                <span class="br-sub">{{ $sr->requester?->name }}</span>
              </td>
              <td>
                <div class="br-actions">
                  <a class="btn btn-ghost btn-sm" href="{{ route('admin.branches.requests.show', $sr) }}">View</a>
                </div>
              </td>
            </tr>
          @empty
            <tr>
              <td colspan="8" class="br-empty">
                {{ $search !== '' || $branch > 0 || $status !== '' ? 'No stock request matches your filter.' : 'No stock requests yet — raise one when a branch needs stock from another location.' }}
              </td>
            </tr>
          @endforelse
        </tbody>
      </table>
    </div>
    @include('partials.pagination', ['paginator' => $requests])
  </section>
@endsection
