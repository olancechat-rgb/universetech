@extends('layouts.admin')
@section('title', 'Mail Logs — SMS & Mail — Universe Tech Admin')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/messaging.css') }}">
@endpush

@section('content')
  <div class="db-page-head">
    <div>
      <h1>Mail Logs</h1>
      <p>Every email the system tried to send — OTP codes, welcome mails, password resets, order and payment updates and your test emails — with the exact subject, body, mailer used and the error if it failed. Perfect for checking what the customer actually received while testing.</p>
    </div>
    <div class="msg-actions">
      <a class="btn btn-ghost btn-sm" href="{{ route('admin.messaging.mail.settings') }}">Mail Settings</a>
      <a class="btn btn-ghost btn-sm" href="{{ route('admin.messaging.mail.templates') }}">Mail Templates</a>
    </div>
  </div>

  @include('admin.messaging._tabs', ['active' => 'mail-logs'])

  <div class="stat-grid">
    <div class="stat-card">
      <span class="stat-ico blue">✉️</span>
      <span><span class="stat-value">{{ number_format($stats['total']) }}</span><br><span class="stat-label">Emails logged</span></span>
    </div>
    <div class="stat-card">
      <span class="stat-ico green">✓</span>
      <span><span class="stat-value">{{ number_format($stats['sent']) }}</span><br><span class="stat-label">Sent (incl. log-mailer during testing)</span></span>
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
    <form class="filter-row" method="get" action="{{ route('admin.messaging.mail.logs') }}" style="display:flex;gap:10px;padding:14px 18px;border-bottom:1px solid #eef0f3;flex-wrap:wrap;align-items:center;">
      <input class="input" style="flex:1;min-width:180px;max-width:280px;" type="search" name="q" value="{{ $q }}" placeholder="Search email, name or subject…">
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
      @if ($q !== '' || $template !== '' || $status !== '')
        <a class="btn btn-ghost btn-sm" href="{{ route('admin.messaging.mail.logs') }}">Clear</a>
      @endif
    </form>

    <div class="db-table-wrap">
      <table class="db-table">
        <thead>
          <tr><th>When</th><th>To</th><th>Template</th><th>Subject &amp; body</th><th>Status</th><th>Mailer</th></tr>
        </thead>
        <tbody>
          @forelse ($logs as $log)
            <tr>
              <td style="white-space:nowrap;">{{ \App\Support\Clock::display($log->created_at, 'd M Y') }}<span class="msg-sub">{{ \App\Support\Clock::display($log->created_at, 'H:i:s') }}</span></td>
              <td>{{ $log->to_email }}@if ($log->to_name)<span class="msg-sub">{{ $log->to_name }}</span>@endif</td>
              <td>@if ($log->template_key)<span class="msg-code">{{ $log->template_key }}</span>@else<span style="color:#9aa1ab;">—</span>@endif</td>
              <td class="msg-log-msg">
                <b>{{ $log->subject }}</b>
                <details class="msg-json">
                  <summary>Read the email body</summary>
                  <pre class="msg-pre">{{ $log->body }}</pre>
                </details>
              </td>
              <td>
                @if ($log->status === 'sent')
                  <span class="pill success">Sent</span>
                @else
                  <span class="pill danger">Failed</span>
                @endif
                @if ($log->error)<span class="msg-sub" style="color:#a12530;">{{ \Illuminate\Support\Str::limit($log->error, 90) }}</span>@endif
              </td>
              <td>{{ $log->mailer }}@if ($log->mailer === 'log')<span class="msg-sub">written to laravel.log — SMTP off</span>@endif</td>
            </tr>
          @empty
            <tr><td colspan="6" class="msg-empty">No emails logged yet. Send a test email from <a href="{{ route('admin.messaging.mail.settings') }}">Mail Settings</a> or trigger a registration / order / password reset to see entries here.</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
    @include('partials.pagination', ['paginator' => $logs, 'noun' => 'mail logs'])
  </section>
@endsection
