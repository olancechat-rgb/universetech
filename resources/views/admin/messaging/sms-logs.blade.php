@extends('layouts.admin')
@section('title', 'SMS Logs — SMS & Mail — Universe Tech Admin')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/messaging.css') }}">
@endpush

@section('content')
  <div class="db-page-head">
    <div>
      <h1>SMS Logs</h1>
      <p>Every SMS the system tried to send — OTP codes, order updates, payment confirmations, password resets and your test messages. Each row keeps the message text, the gateway's raw response and the error (if any), so delivery can be verified while testing.</p>
    </div>
    <div class="msg-actions">
      <a class="btn btn-ghost btn-sm" href="{{ route('admin.messaging.sms.index') }}">SMS Gateways</a>
      <a class="btn btn-ghost btn-sm" href="{{ route('admin.messaging.sms.templates') }}">SMS Templates</a>
    </div>
  </div>

  @include('admin.messaging._tabs', ['active' => 'sms-logs'])

  <div class="stat-grid">
    <div class="stat-card">
      <span class="stat-ico blue">💬</span>
      <span><span class="stat-value">{{ number_format($stats['total']) }}</span><br><span class="stat-label">SMS attempts logged</span></span>
    </div>
    <div class="stat-card">
      <span class="stat-ico green">✓</span>
      <span><span class="stat-value">{{ number_format($stats['sent']) }}</span><br><span class="stat-label">Sent successfully</span></span>
    </div>
    <div class="stat-card">
      <span class="stat-ico red">⚠</span>
      <span><span class="stat-value">{{ number_format($stats['failed']) }}</span><br><span class="stat-label">Failed</span></span>
    </div>
    <div class="stat-card">
      <span class="stat-ico orange">📅</span>
      <span><span class="stat-value">{{ number_format($stats['today']) }}</span><br><span class="stat-label">Today</span></span>
    </div>
  </div>

  <section class="db-panel">
    <form class="filter-row" method="get" action="{{ route('admin.messaging.sms.logs') }}" style="display:flex;gap:10px;padding:14px 18px;border-bottom:1px solid #eef0f3;flex-wrap:wrap;align-items:center;">
      <input class="input" style="flex:1;min-width:180px;max-width:260px;" type="search" name="q" value="{{ $q }}" placeholder="Search number, message, gateway…">
      <select class="select" name="gateway" style="flex:0 0 auto;width:auto;min-width:160px;">
        <option value="">All gateways</option>
        @foreach ($gateways as $gw)
          <option value="{{ $gw->code }}" @selected($gateway === $gw->code)>{{ $gw->name }}</option>
        @endforeach
      </select>
      <select class="select" name="template" style="flex:0 0 auto;width:auto;min-width:160px;">
        <option value="">All templates</option>
        @foreach ($templates as $tk)
          <option value="{{ $tk }}" @selected($template === $tk)>{{ $tk }}</option>
        @endforeach
      </select>
      <select class="select" name="status" style="flex:0 0 auto;width:auto;min-width:130px;">
        <option value="">Any status</option>
        <option value="sent" @selected($status === 'sent')>Sent only</option>
        <option value="failed" @selected($status === 'failed')>Failed only</option>
      </select>
      <button class="btn btn-sm" type="submit">Filter</button>
      @if ($q !== '' || $gateway !== '' || $template !== '' || $status !== '')
        <a class="btn btn-ghost btn-sm" href="{{ route('admin.messaging.sms.logs') }}">Clear</a>
      @endif
    </form>

    <div class="db-table-wrap">
      <table class="db-table">
        <thead>
          <tr><th>When</th><th>To</th><th>Gateway</th><th>Template</th><th>Message</th><th>Status</th><th>Response</th></tr>
        </thead>
        <tbody>
          @forelse ($logs as $log)
            <tr>
              <td style="white-space:nowrap;">{{ \App\Support\Clock::display($log->created_at, 'd M Y') }}<span class="msg-sub">{{ \App\Support\Clock::display($log->created_at, 'H:i:s') }}</span></td>
              <td class="msg-mono">{{ $log->to_phone }}@if ($log->user_id)<span class="msg-sub">user #{{ $log->user_id }}</span>@endif</td>
              <td>{{ $log->gateway_name }}<span class="msg-sub">{{ $log->gateway_code }}</span></td>
              <td>@if ($log->template_key)<span class="msg-code">{{ $log->template_key }}</span>@else<span style="color:#9aa1ab;">—</span>@endif</td>
              <td class="msg-log-msg">{{ $log->message }}</td>
              <td>
                @if ($log->status === 'sent')
                  <span class="pill success">Sent</span>
                @else
                  <span class="pill danger">Failed</span>
                @endif
                @if ($log->http_status)<span class="msg-sub">HTTP {{ $log->http_status }}</span>@endif
                @if ($log->error)<span class="msg-sub" style="color:#a12530;">{{ \Illuminate\Support\Str::limit($log->error, 80) }}</span>@endif
              </td>
              <td>
                @if ($log->provider_response)
                  <details class="msg-json">
                    <summary>Provider response</summary>
                    <pre class="msg-pre">{{ \Illuminate\Support\Str::limit($log->provider_response, 4000) }}</pre>
                  </details>
                @else
                  <span style="color:#9aa1ab;">—</span>
                @endif
              </td>
            </tr>
          @empty
            <tr><td colspan="7" class="msg-empty">No SMS logs match. Send a test SMS from <a href="{{ route('admin.messaging.sms.index') }}">SMS Gateways</a> or trigger an OTP / order update to see entries here.</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
    @include('partials.pagination', ['paginator' => $logs, 'noun' => 'SMS logs'])
  </section>
@endsection
