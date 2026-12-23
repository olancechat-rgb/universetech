@extends('layouts.admin')
@section('title', 'Mail Settings (SMTP) — SMS & Mail — Universe Tech Admin')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/messaging.css') }}">
@endpush

@section('content')
  @php $canManage = auth('admin')->user()?->role?->hasPermission('messaging.manage'); @endphp

  <div class="db-page-head">
    <div>
      <h1>Mail Settings (SMTP)</h1>
      <p>The outgoing email account for the whole store — OTP codes, welcome mails, password reset links, order and payment updates. Connect any SMTP server (your hosting mailbox, Gmail, Brevo, SendGrid…) and every mail is logged under <a href="{{ route('admin.messaging.mail.logs') }}">Mail Logs</a>.</p>
    </div>
    <div class="msg-actions">
      <a class="btn btn-ghost btn-sm" href="{{ route('admin.messaging.mail.templates') }}">Mail Templates</a>
      <a class="btn btn-ghost btn-sm" href="{{ route('admin.messaging.mail.logs') }}">Mail Logs</a>
    </div>
  </div>

  @include('admin.messaging._tabs', ['active' => 'mail'])

  @if ($configured)
    <div class="msg-note ok">
      <b>SMTP is live:</b> outgoing email is being sent through <b>{{ $values['mail_host'] }}:{{ $values['mail_port'] }}</b> ({{ strtoupper($values['mail_encryption']) }}). Every message is logged with its result.
    </div>
  @else
    <div class="msg-note warn">
      <b>SMTP is not enabled yet.</b> Mail currently goes through Laravel's default mailer (<span class="msg-code">{{ config('mail.default') }}</span>) — on this local setup that writes each email to the application log only (the <b>Mail Logs</b> page still records every attempt as “sent · log”, useful for checking template content). Tick <b>Enable real SMTP delivery</b>, fill in the server details and send a test email to start real delivery.
    </div>
  @endif

  <div class="msg-cols">
    <section class="db-panel">
      <div class="db-panel-head">
        <h2>SMTP Server</h2>
        <span class="pill {{ $configured ? 'success' : 'muted' }}">{{ $configured ? 'Live' : 'Not enabled' }}</span>
      </div>
      <div class="db-panel-body">
        <form method="post" action="{{ route('admin.messaging.mail.update') }}" autocomplete="off">
          @csrf
          <div class="msg-form-grid">
            <div class="msg-field full">
              <input type="hidden" name="mail_enabled" value="0">
              <label class="msg-check">
                <input type="checkbox" name="mail_enabled" value="1" @checked((string) old('mail_enabled', $values['mail_enabled']) === '1') @disabled(! $canManage)>
                Enable real SMTP delivery — send email through the server below
              </label>
            </div>
            <label class="msg-field"><span>SMTP host *</span>
              <input class="input" type="text" name="mail_host" maxlength="190" value="{{ old('mail_host', $values['mail_host']) }}" placeholder="smtp.gmail.com · mail.yourdomain.com" @disabled(! $canManage)>
            </label>
            <label class="msg-field"><span>Port</span>
              <input class="input" type="number" name="mail_port" min="1" max="65535" value="{{ old('mail_port', $values['mail_port'] ?: '587') }}" placeholder="587" @disabled(! $canManage)>
            </label>
            <label class="msg-field"><span>Encryption</span>
              <select class="select" name="mail_encryption" @disabled(! $canManage)>
                <option value="tls" @selected(old('mail_encryption', $values['mail_encryption']) === 'tls')>TLS / STARTTLS — usually port 587</option>
                <option value="ssl" @selected(old('mail_encryption', $values['mail_encryption']) === 'ssl')>SSL — usually port 465</option>
                <option value="none" @selected(old('mail_encryption', $values['mail_encryption']) === 'none')>None — plain (not recommended)</option>
              </select>
            </label>
            <label class="msg-field"><span>Username</span>
              <input class="input" type="text" name="mail_username" maxlength="190" value="{{ old('mail_username', $values['mail_username']) }}" placeholder="you@yourdomain.com" autocomplete="off" @disabled(! $canManage)>
            </label>
            <label class="msg-field full"><span>Password @if ($hasPassword)<span class="msg-secret-saved">✓ saved (encrypted)</span>@endif</span>
              <input class="input" type="text" name="mail_password" maxlength="190" value="" placeholder="{{ $hasPassword ? '••••••••••  Leave blank to keep the saved password' : 'SMTP password / app password' }}" autocomplete="new-password" @disabled(! $canManage)>
              <small class="msg-hint">Stored encrypted at rest and never shown again. For Gmail use an <b>App password</b> (Google Account → Security → 2-Step Verification → App passwords), not your normal password.</small>
            </label>
            <label class="msg-field"><span>From address</span>
              <input class="input" type="email" name="mail_from_address" maxlength="190" value="{{ old('mail_from_address', $values['mail_from_address']) }}" placeholder="support@universetech.com.bd" @disabled(! $canManage)>
            </label>
            <label class="msg-field"><span>From name</span>
              <input class="input" type="text" name="mail_from_name" maxlength="120" value="{{ old('mail_from_name', $values['mail_from_name']) }}" placeholder="Universe Tech" @disabled(! $canManage)>
            </label>
          </div>

          @if ($canManage)
            <div class="msg-tpl-foot">
              <button class="btn btn-orange btn-sm" type="submit">Save Mail Settings</button>
              <span class="msg-hint">Turning the switch off keeps every value saved — mail simply falls back to the default mailer.</span>
            </div>
          @endif
        </form>

        <details class="msg-details" style="margin-top:14px;">
          <summary>Common SMTP setups</summary>
          <div class="msg-details-body">
            <table class="db-table">
              <thead><tr><th>Provider</th><th>Host</th><th>Port</th><th>Encryption</th></tr></thead>
              <tbody>
                <tr><td><b>Gmail / Google Workspace</b></td><td>smtp.gmail.com</td><td>587</td><td>TLS (app password)</td></tr>
                <tr><td><b>cPanel / hosting mailbox</b></td><td>mail.yourdomain.com</td><td>465</td><td>SSL (or 587 TLS)</td></tr>
                <tr><td><b>Brevo (Sendinblue)</b></td><td>smtp-relay.brevo.com</td><td>587</td><td>TLS</td></tr>
                <tr><td><b>SendGrid</b></td><td>smtp.sendgrid.net</td><td>587</td><td>TLS (username: apikey)</td></tr>
                <tr><td><b>Mailgun</b></td><td>smtp.mailgun.org</td><td>587</td><td>TLS</td></tr>
              </tbody>
            </table>
          </div>
        </details>
      </div>
    </section>

    <div class="msg-stack">
      <section class="db-panel" id="test">
        <div class="db-panel-head">
          <h2>Send a Test Email</h2>
          <span class="pill muted">{{ $configured ? 'SMTP '.$values['mail_host'] : 'default mailer · '.config('mail.default') }}</span>
        </div>
        <div class="db-panel-body">
          <form method="post" action="{{ route('admin.messaging.mail.test') }}" class="msg-inline">
            @csrf
            <label style="flex:1;min-width:200px;">Send to *
              <input class="input" type="email" name="to" required maxlength="190" value="{{ old('to', $values['mail_from_address']) }}" placeholder="you@example.com">
            </label>
            <button class="btn btn-orange btn-sm" type="submit">Send test email</button>
          </form>
          <p class="msg-hint" style="margin-top:8px;">Saves a row in <a href="{{ route('admin.messaging.mail.logs') }}">Mail Logs</a> with the result. Save any changes above first — the test uses the saved settings.</p>
        </div>
      </section>

      <section class="db-panel">
        <div class="db-panel-head">
          <h2>Latest Mail Activity</h2>
          <a class="btn btn-ghost btn-sm" href="{{ route('admin.messaging.mail.logs') }}">All mail logs →</a>
        </div>
        <div class="db-table-wrap">
          <table class="db-table">
            <thead><tr><th>When</th><th>To</th><th>Subject</th><th>Status</th></tr></thead>
            <tbody>
              @forelse ($recentLogs as $log)
                <tr>
                  <td style="white-space:nowrap;">{{ \App\Support\Clock::display($log->created_at, 'd M, H:i') }}</td>
                  <td>{{ $log->to_email }}@if ($log->template_key)<span class="msg-sub">{{ $log->template_key }}</span>@endif</td>
                  <td class="msg-log-msg">{{ \Illuminate\Support\Str::limit($log->subject, 60) }}</td>
                  <td>
                    <span class="pill {{ $log->status === 'sent' ? 'success' : 'danger' }}">{{ ucfirst($log->status) }}</span>
                    <span class="msg-sub">{{ $log->mailer }}</span>
                  </td>
                </tr>
              @empty
                <tr><td colspan="4" class="msg-empty">No email logged yet — send a test email above.</td></tr>
              @endforelse
            </tbody>
          </table>
        </div>
      </section>
    </div>
  </div>
@endsection
