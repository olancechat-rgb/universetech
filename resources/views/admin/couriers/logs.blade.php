@extends('layouts.admin')
@section('title', 'Courier API Logs — Universe Tech Admin')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/courier.css') }}">
@endpush

@section('content')
  <div class="db-page-head">
    <div>
      <h1>Courier API Logs</h1>
      <p>Every call made to Pathao / Steadfast / RedX — connection tests, parcel bookings and tracking syncs — with the HTTP status, duration and the raw response for troubleshooting.</p>
    </div>
    <div class="cr-actions">
      <a class="btn btn-ghost btn-sm" href="{{ route('admin.couriers.index') }}">Couriers</a>
      <a class="btn btn-ghost btn-sm" href="{{ route('admin.couriers.consignments') }}">Consignments</a>
    </div>
  </div>

  <div class="stat-grid">
    <div class="stat-card">
      <span class="stat-ico blue">📡</span>
      <span><span class="stat-value">{{ number_format($stats['total']) }}</span><br><span class="stat-label">API calls logged</span></span>
    </div>
    <div class="stat-card">
      <span class="stat-ico green">✓</span>
      <span><span class="stat-value">{{ number_format($stats['ok']) }}</span><br><span class="stat-label">Successful calls</span></span>
    </div>
    <div class="stat-card">
      <span class="stat-ico red">⚠</span>
      <span><span class="stat-value">{{ number_format($stats['failed']) }}</span><br><span class="stat-label">Failed calls</span></span>
    </div>
    <div class="stat-card">
      <span class="stat-ico orange">📅</span>
      <span><span class="stat-value">{{ number_format($stats['today']) }}</span><br><span class="stat-label">Calls today</span></span>
    </div>
  </div>

  <section class="db-panel">
    <form class="filter-row" method="get" action="{{ route('admin.couriers.logs') }}" style="display:flex;gap:10px;padding:14px 18px;border-bottom:1px solid #eef0f3;flex-wrap:wrap;align-items:center;">
      <input class="input" style="flex:1;min-width:180px;max-width:260px;" type="search" name="q" value="{{ $q }}" placeholder="Order number…">
      <select class="select" name="courier" style="flex:0 0 auto;width:auto;min-width:150px;">
        <option value="">All couriers</option>
        @foreach ($couriers as $c)
          <option value="{{ $c->code }}" @selected($courierCode === $c->code)>{{ $c->name }}</option>
        @endforeach
      </select>
      <select class="select" name="action" style="flex:0 0 auto;width:auto;min-width:150px;">
        <option value="">All actions</option>
        <option value="test" @selected($action === 'test')>Connection test</option>
        <option value="create_order" @selected($action === 'create_order')>Book parcel</option>
        <option value="track" @selected($action === 'track')>Track status</option>
      </select>
      <select class="select" name="result" style="flex:0 0 auto;width:auto;min-width:140px;">
        <option value="">Any result</option>
        <option value="ok" @selected($result === 'ok')>Successful only</option>
        <option value="failed" @selected($result === 'failed')>Failed only</option>
      </select>
      <button class="btn btn-sm" type="submit">Filter</button>
      @if ($q !== '' || $courierCode !== '' || $action !== '' || $result !== '')
        <a class="btn btn-ghost btn-sm" href="{{ route('admin.couriers.logs') }}">Clear</a>
      @endif
    </form>

    <div class="db-table-wrap">
      <table class="db-table">
        <thead>
          <tr><th>When</th><th>Courier</th><th>Action</th><th>Order</th><th>Result</th><th>HTTP</th><th class="cr-num">Time</th><th>Details</th></tr>
        </thead>
        <tbody>
          @forelse ($logs as $log)
            <tr>
              <td style="white-space:nowrap;">{{ \App\Support\Clock::display($log->created_at, 'd M Y') }}<span class="cr-sub">{{ \App\Support\Clock::display($log->created_at, 'H:i:s') }}</span></td>
              <td><b>{{ $log->courier_code }}</b></td>
              <td>{{ $log->actionLabel() }}</td>
              <td>{{ $log->order_no ?: '—' }}</td>
              <td>
                @if ($log->ok)
                  <span class="pill success">OK</span>
                @else
                  <span class="pill danger">Failed</span>
                @endif
              </td>
              <td>{{ $log->http_status ?? '—' }}</td>
              <td class="cr-num">{{ number_format((int) $log->duration_ms) }} ms</td>
              <td>
                @if ($log->error)
                  <span class="cr-sub" style="color:#a12530;max-width:260px;">{{ \Illuminate\Support\Str::limit($log->error, 90) }}</span>
                @endif
                @if (is_array($log->request) || is_array($log->response))
                  <details class="cr-json">
                    <summary>Request / response</summary>
                    @if (is_array($log->request))
                      <pre class="cr-pre">{{ json_encode($log->request, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) }}</pre>
                    @endif
                    @if (is_array($log->response))
                      <pre class="cr-pre" style="margin-top:6px;">{{ json_encode($log->response, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) }}</pre>
                    @endif
                  </details>
                @endif
              </td>
            </tr>
          @empty
            <tr><td colspan="8" class="cr-empty-box">No API calls match the filters.</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
    @include('partials.pagination', ['paginator' => $logs, 'noun' => 'log entries'])
  </section>
@endsection
