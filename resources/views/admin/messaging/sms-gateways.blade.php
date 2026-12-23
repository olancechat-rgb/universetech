@extends('layouts.admin')
@section('title', 'SMS Gateways — SMS & Mail — Universe Tech Admin')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/messaging.css') }}">
@endpush

@section('content')
  @php
    $canManage = auth('admin')->user()?->role?->hasPermission('messaging.manage');
    $logos = ['mimsms' => 'MiM', 'bulksmsbd24' => '24', 'bulksmsbd' => 'BD', 'alphasms' => 'α', 'elitbuzz' => 'EB', 'greenweb' => 'GW'];
  @endphp

  <div class="db-page-head">
    <div>
      <h1>SMS &amp; Mail Centre</h1>
      <p>Bangladesh SMS gateways, SMTP email, editable message templates and every SMS / email the system sends — OTP codes, welcome, password reset, order and payment updates.</p>
    </div>
    <div class="msg-actions">
      <a class="btn btn-ghost btn-sm" href="{{ route('admin.messaging.sms.logs') }}">SMS Logs</a>
      <a class="btn btn-ghost btn-sm" href="{{ route('admin.messaging.sms.templates') }}">SMS Templates</a>
    </div>
  </div>

  @include('admin.messaging._tabs', ['active' => 'sms'])

  <div class="msg-note">
    <b>How sending works:</b> automatic SMS (OTP at sign-up / checkout, order placed / confirmed / shipped / delivered / cancelled / returned, payment received, password reset, welcome) goes through the <b>default active gateway</b> — pick it with <b>Make default</b>. Only one gateway needs to be active; the others can stay configured with their credentials saved for later. Every send — automatic or test — is written to <a href="{{ route('admin.messaging.sms.logs') }}">SMS Logs</a> with the gateway's raw response, so you can verify delivery while testing. Nothing is sent while no gateway is active.
  </div>

  <div class="stat-grid">
    <div class="stat-card">
      <span class="stat-ico blue">💬</span>
      <span><span class="stat-value">{{ $stats['active'] }} <span style="font-size:14px;font-weight:600;color:#69707c;">/ {{ $gateways->count() }}</span></span><br><span class="stat-label">Active SMS gateways</span></span>
    </div>
    <div class="stat-card">
      <span class="stat-ico green">✓</span>
      <span><span class="stat-value">{{ number_format($stats['sent']) }}</span><br><span class="stat-label">SMS sent successfully</span></span>
    </div>
    <div class="stat-card">
      <span class="stat-ico red">⚠</span>
      <span><span class="stat-value">{{ number_format($stats['failed']) }}</span><br><span class="stat-label">Failed SMS attempts</span></span>
    </div>
    <div class="stat-card">
      <span class="stat-ico orange">📅</span>
      <span><span class="stat-value">{{ number_format($stats['today']) }}</span><br><span class="stat-label">SMS logged today</span></span>
    </div>
  </div>

  <div class="msg-cards" style="margin-bottom:16px;">
    @foreach ($gateways as $gw)
      @php
        $gwFields = $fields[$gw->driver] ?? [];
        $default = $gw->is_default;
      @endphp
      <div class="msg-card {{ $gw->is_active ? '' : 'off' }}" id="gw-{{ $gw->id }}">
        <div class="msg-card-head">
          <span class="msg-gw-logo g-{{ $gw->driver }}">{{ $logos[$gw->driver] ?? strtoupper(substr($gw->code, 0, 3)) }}</span>
          <div class="msg-gw-title">
            <b>{{ $gw->name }}</b>
            <span class="msg-sub">{{ $gw->driverLabel() }}</span>
          </div>
          <div class="msg-badges">
            @if ($default)<span class="pill info">★ Default</span>@endif
            <span class="pill {{ $gw->is_active ? 'success' : 'muted' }}">{{ $gw->is_active ? 'Active' : 'Inactive' }}</span>
          </div>
        </div>

        <div class="msg-card-body">
          @if ($gw->last_tested_at)
            <div class="msg-note {{ $gw->last_test_ok ? 'ok' : 'warn' }}" style="margin:0;padding:8px 10px;font-size:12px;">
              {{ $gw->last_test_ok ? '✓' : '⚠' }} Last test {{ \App\Support\Clock::display($gw->last_tested_at, 'd M Y, H:i') }}: {{ \Illuminate\Support\Str::limit((string) $gw->last_test_message, 150) }}
            </div>
          @endif

          <form method="post" action="{{ route('admin.messaging.sms.update', $gw) }}" autocomplete="off">
            @csrf
            <div class="msg-form-grid">
              @if ($canManage)
                @foreach ($gwFields as $field)
                  @php
                    $key = $field['key'];
                    $type = $field['type'] ?? 'text';
                    $saved = $gw->creds()[$key] ?? null;
                    $savedOk = is_string($saved) && trim($saved) !== '';
                    $current = $gw->cred($key, $field['default'] ?? null);
                  @endphp
                  @if ($type === 'select')
                    <label class="msg-field full">
                      <span>{{ $field['label'] }}</span>
                      <select class="select" name="credentials[{{ $key }}]">
                        @foreach (($field['options'] ?? []) as $optVal => $optLabel)
                          <option value="{{ $optVal }}" @selected((string) old('credentials.'.$key, $current) === (string) $optVal)>{{ $optLabel }}</option>
                        @endforeach
                      </select>
                      @if (! empty($field['hint']))<small class="msg-hint">{{ $field['hint'] }}</small>@endif
                    </label>
                  @elseif ($type === 'secret')
                    <label class="msg-field full">
                      <span>{{ $field['label'] }} @if ($savedOk)<span class="msg-secret-saved">✓ saved</span>@endif</span>
                      <input class="input" type="text" name="credentials[{{ $key }}]" value="" maxlength="255" autocomplete="new-password"
                        placeholder="{{ $savedOk ? '••••••••••  Leave blank to keep the saved value' : 'Enter '.strtolower($field['label']) }}">
                      @if (! empty($field['hint']))<small class="msg-hint">{{ $field['hint'] }}</small>@endif
                    </label>
                  @else
                    <label class="msg-field full">
                      <span>{{ $field['label'] }}</span>
                      <input class="input" type="text" name="credentials[{{ $key }}]" value="{{ old('credentials.'.$key, $current) }}" maxlength="255" placeholder="{{ $field['default'] ?? '' }}">
                      @if (! empty($field['hint']))<small class="msg-hint">{{ $field['hint'] }}</small>@endif
                    </label>
                  @endif
                @endforeach

                <div class="msg-field full">
                  <input type="hidden" name="is_active" value="0">
                  <label class="msg-check">
                    <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $gw->is_active ? '1' : '0') === '1')>
                    Active — automatic SMS may use this gateway
                  </label>
                </div>
                <div class="full">
                  <button class="btn btn-orange btn-sm" type="submit">Save {{ $gw->name }}</button>
                  <span class="msg-hint" style="margin-left:8px;">Secrets are encrypted and never shown again — leave a saved secret blank to keep it.</span>
                </div>
              @else
                <p class="msg-hint full" style="grid-column:1/-1;">Your role can view the SMS centre but not change gateway settings.</p>
              @endif
            </div>
          </form>
        </div>

        <div class="msg-card-body" style="padding-top:0;">
          <details class="msg-details msg-test-box">
            <summary>Send test SMS</summary>
            <div class="msg-details-body">
              <form method="post" action="{{ route('admin.messaging.sms.test', $gw) }}" class="msg-form-grid">
                @csrf
                <label class="msg-field"><span>To (mobile) *</span>
                  <input class="input" type="text" name="to" required maxlength="30" value="{{ old('to', '01712345678') }}" placeholder="01XXXXXXXXX">
                </label>
                <label class="msg-field"><span>Message *</span>
                  <input class="input" type="text" name="message" required maxlength="320" value="{{ old('message', 'Universe Tech test SMS — '.\App\Support\Clock::display(now(), 'd M Y H:i')) }}">
                </label>
                <div class="full">
                  <button class="btn btn-ghost btn-sm" type="submit">Send test SMS via {{ $gw->name }}</button>
                  <span class="msg-hint" style="margin-left:6px;">Goes through this gateway even if it is not the default. The result is saved in <a href="{{ route('admin.messaging.sms.logs') }}">SMS Logs</a>.</span>
                </div>
              </form>
            </div>
          </details>
        </div>

        @if ($canManage)
          <div class="msg-card-foot">
            @unless ($default)
              <form method="post" action="{{ route('admin.messaging.sms.default', $gw) }}">
                @csrf
                <button class="btn btn-ghost btn-sm" type="submit" style="{{ $gw->hasCredential() ? 'color:#1c4f9c;' : 'color:#9aa1ab;' }}" title="{{ $gw->hasCredential() ? 'Use this gateway for all automatic SMS' : 'Save the credentials first' }}">★ Make default</button>
              </form>
            @endunless
            <form method="post" action="{{ route('admin.messaging.sms.toggle', $gw) }}">
              @csrf
              <button class="btn btn-ghost btn-sm" type="submit" style="{{ $gw->is_active ? 'color:#c0392b;' : 'color:#1e8e3e;' }}">{{ $gw->is_active ? 'Deactivate' : 'Activate' }}</button>
            </form>
          </div>
        @endif
      </div>
    @endforeach
  </div>

  <section class="db-panel">
    <div class="db-panel-head">
      <h2>Latest SMS Activity</h2>
      <a class="btn btn-ghost btn-sm" href="{{ route('admin.messaging.sms.logs') }}">All SMS logs →</a>
    </div>
    <div class="db-table-wrap">
      <table class="db-table">
        <thead><tr><th>When</th><th>To</th><th>Gateway</th><th>Message</th><th>Status</th></tr></thead>
        <tbody>
          @forelse ($recentLogs as $log)
            <tr>
              <td style="white-space:nowrap;">{{ \App\Support\Clock::display($log->created_at, 'd M, H:i') }}</td>
              <td class="msg-mono">{{ $log->to_phone }}</td>
              <td>{{ $log->gateway_name }}@if ($log->template_key)<span class="msg-sub">template: {{ $log->template_key }}</span>@endif</td>
              <td class="msg-log-msg">{{ \Illuminate\Support\Str::limit($log->message, 90) }}</td>
              <td>
                <span class="pill {{ $log->status === 'sent' ? 'success' : 'danger' }}">{{ ucfirst($log->status) }}</span>
                @if ($log->error)<span class="msg-sub" style="color:#a12530;">{{ \Illuminate\Support\Str::limit($log->error, 60) }}</span>@endif
              </td>
            </tr>
          @empty
            <tr><td colspan="5" class="msg-empty">No SMS sent yet. Save a gateway's credentials, send a test SMS and the log will appear here.</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </section>
@endsection
