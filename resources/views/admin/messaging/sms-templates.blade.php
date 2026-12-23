@extends('layouts.admin')
@section('title', 'SMS Templates — SMS & Mail — Universe Tech Admin')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/messaging.css') }}">
@endpush

@section('content')
  @php $canManage = auth('admin')->user()?->role?->hasPermission('messaging.manage'); @endphp

  <div class="db-page-head">
    <div>
      <h1>SMS Templates</h1>
      <p>The text of every automatic SMS. Placeholders in curly braces — like <span class="msg-code">{name}</span>, <span class="msg-code">{order_no}</span>, <span class="msg-code">{code}</span> — are replaced with real values at send time. Untick <b>Active</b> to pause a message without deleting it.</p>
    </div>
    <div class="msg-actions">
      <a class="btn btn-ghost btn-sm" href="{{ route('admin.messaging.sms.index') }}">SMS Gateways</a>
      <a class="btn btn-ghost btn-sm" href="{{ route('admin.messaging.sms.logs') }}">SMS Logs</a>
    </div>
  </div>

  @include('admin.messaging._tabs', ['active' => 'sms-templates'])

  <div class="msg-note">
    <b>Where each template fires:</b> <span class="msg-code">otp_code</span> — login / sign-up / checkout OTP (falls back to the built-in text only when this template is missing); <span class="msg-code">welcome</span> — new customer registration; <span class="msg-code">password_reset</span> — “Forgot password”; <span class="msg-code">order_placed</span> — checkout completed; <span class="msg-code">order_confirmed</span>, <span class="msg-code">order_shipped</span>, <span class="msg-code">order_delivered</span>, <span class="msg-code">order_cancelled</span>, <span class="msg-code">order_returned</span> — when the order status engine moves the order to that status (only for statuses marked “Notify customer”); <span class="msg-code">payment_received</span> — the moment a payment is marked paid.
  </div>

  @foreach ($templates as $tpl)
    @php
      $meta = $keys[$tpl->key] ?? ['label' => $tpl->name, 'vars' => []];
      $used = \App\Models\SmsTemplate::placeholdersIn($tpl->body);
      $len = mb_strlen((string) $tpl->body);
    @endphp
    <section class="db-panel msg-tpl" id="tpl-{{ $tpl->key }}">
      <div class="db-panel-head">
        <div class="msg-tpl-head">
          <h2>{{ $tpl->name }}</h2>
          <span class="msg-tpl-key">{{ $tpl->key }}</span>
          <span class="pill {{ $tpl->is_active ? 'success' : 'muted' }}">{{ $tpl->is_active ? 'Active' : 'Paused' }}</span>
          <span class="msg-tpl-label">{{ $meta['label'] }}</span>
        </div>
        <span class="pill {{ $len > 160 ? 'pending' : 'muted' }}">{{ $len }} chars · {{ (int) ceil(max(1, $len) / 160) }} SMS part{{ (int) ceil(max(1, $len) / 160) === 1 ? '' : 's' }}</span>
      </div>
      <div class="db-panel-body">
        <ul class="msg-vars" aria-label="Available placeholders">
          @foreach (($meta['vars'] ?? []) as $var)
            <li class="{{ in_array($var, $used, true) ? '' : 'unused' }}" title="{{ in_array($var, $used, true) ? 'Used in this template' : 'Available but not used' }}">{{ '{'.$var.'}' }}</li>
          @endforeach
        </ul>

        <form method="post" action="{{ route('admin.messaging.sms.templates.update', $tpl) }}" autocomplete="off">
          @csrf
          <div class="msg-form-grid">
            <label class="msg-field"><span>Template name</span>
              <input class="input" type="text" name="name" required maxlength="100" value="{{ old('name', $tpl->name) }}" @disabled(! $canManage)>
            </label>
            <label class="msg-field"><span>Description (shown to admins only)</span>
              <input class="input" type="text" name="description" maxlength="255" value="{{ old('description', $tpl->description) }}" @disabled(! $canManage)>
            </label>
            <label class="msg-field full"><span>SMS text *</span>
              <textarea name="body" rows="4" required maxlength="800" @disabled(! $canManage)>{{ old('body', $tpl->body) }}</textarea>
              <small class="msg-hint">Keep it under 160 characters for a single SMS part. Bangla text needs Unicode — check with your gateway whether that costs 2–3 parts.</small>
            </label>
          </div>
          @if ($canManage)
            <div class="msg-tpl-foot">
              <input type="hidden" name="is_active" value="0">
              <label class="msg-check"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $tpl->is_active ? '1' : '0') === '1')> Active — send this SMS</label>
              <button class="btn btn-orange btn-sm" type="submit" style="margin-left:auto;">Save template</button>
            </div>
          @endif
        </form>
      </div>
    </section>
  @endforeach
@endsection
