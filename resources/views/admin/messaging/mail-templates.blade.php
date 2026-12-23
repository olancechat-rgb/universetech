@extends('layouts.admin')
@section('title', 'Mail Templates — SMS & Mail — Universe Tech Admin')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/messaging.css') }}">
@endpush

@section('content')
  @php $canManage = auth('admin')->user()?->role?->hasPermission('messaging.manage'); @endphp

  <div class="db-page-head">
    <div>
      <h1>Mail Templates</h1>
      <p>The subject and body of every automatic email. Placeholders in curly braces — <span class="msg-code">{name}</span>, <span class="msg-code">{order_no}</span>, <span class="msg-code">{reset_link}</span> — are replaced with real values at send time. Emails are sent as plain text, so write normal paragraphs and line breaks.</p>
    </div>
    <div class="msg-actions">
      <a class="btn btn-ghost btn-sm" href="{{ route('admin.messaging.mail.settings') }}">Mail Settings</a>
      <a class="btn btn-ghost btn-sm" href="{{ route('admin.messaging.mail.logs') }}">Mail Logs</a>
    </div>
  </div>

  @include('admin.messaging._tabs', ['active' => 'mail-templates'])

  @foreach ($templates as $tpl)
    @php
      $meta = $keys[$tpl->key] ?? ['label' => $tpl->name, 'vars' => []];
      $used = array_values(array_unique(array_merge(
          \App\Models\MailTemplate::placeholdersIn($tpl->subject),
          \App\Models\MailTemplate::placeholdersIn($tpl->body)
      )));
    @endphp
    <section class="db-panel msg-tpl" id="tpl-{{ $tpl->key }}">
      <div class="db-panel-head">
        <div class="msg-tpl-head">
          <h2>{{ $tpl->name }}</h2>
          <span class="msg-tpl-key">{{ $tpl->key }}</span>
          <span class="pill {{ $tpl->is_active ? 'success' : 'muted' }}">{{ $tpl->is_active ? 'Active' : 'Paused' }}</span>
          <span class="msg-tpl-label">{{ $meta['label'] }}</span>
        </div>
      </div>
      <div class="db-panel-body">
        <ul class="msg-vars" aria-label="Available placeholders">
          @foreach (($meta['vars'] ?? []) as $var)
            <li class="{{ in_array($var, $used, true) ? '' : 'unused' }}" title="{{ in_array($var, $used, true) ? 'Used in this template' : 'Available but not used' }}">{{ '{'.$var.'}' }}</li>
          @endforeach
        </ul>

        <form method="post" action="{{ route('admin.messaging.mail.templates.update', $tpl) }}" autocomplete="off">
          @csrf
          <div class="msg-form-grid">
            <label class="msg-field"><span>Template name</span>
              <input class="input" type="text" name="name" required maxlength="100" value="{{ old('name', $tpl->name) }}" @disabled(! $canManage)>
            </label>
            <label class="msg-field"><span>Description (admin only)</span>
              <input class="input" type="text" name="description" maxlength="255" value="{{ old('description', $tpl->description) }}" @disabled(! $canManage)>
            </label>
            <label class="msg-field full"><span>Subject *</span>
              <input class="input" type="text" name="subject" required maxlength="200" value="{{ old('subject', $tpl->subject) }}" @disabled(! $canManage)>
            </label>
            <label class="msg-field full"><span>Email body *</span>
              <textarea class="plain" name="body" rows="9" required maxlength="12000" @disabled(! $canManage)>{{ old('body', $tpl->body) }}</textarea>
              <small class="msg-hint">Plain-text email — press Enter for a new paragraph. Links like <span class="msg-code">{reset_link}</span> and <span class="msg-code">{url}</span> are inserted as clickable URLs by the mail reader.</small>
            </label>
          </div>
          @if ($canManage)
            <div class="msg-tpl-foot">
              <input type="hidden" name="is_active" value="0">
              <label class="msg-check"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $tpl->is_active ? '1' : '0') === '1')> Active — send this email</label>
              <button class="btn btn-orange btn-sm" type="submit" style="margin-left:auto;">Save template</button>
            </div>
          @endif
        </form>
      </div>
    </section>
  @endforeach
@endsection
