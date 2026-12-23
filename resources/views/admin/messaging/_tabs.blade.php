@php
  $msgTabs = [
    ['key' => 'sms', 'grp' => 'SMS', 'label' => 'SMS Gateways', 'route' => 'admin.messaging.sms.index'],
    ['key' => 'sms-templates', 'grp' => 'SMS', 'label' => 'SMS Templates', 'route' => 'admin.messaging.sms.templates'],
    ['key' => 'sms-logs', 'grp' => 'SMS', 'label' => 'SMS Logs', 'route' => 'admin.messaging.sms.logs'],
    ['key' => 'mail', 'grp' => 'Mail', 'label' => 'Mail Settings (SMTP)', 'route' => 'admin.messaging.mail.settings'],
    ['key' => 'mail-templates', 'grp' => 'Mail', 'label' => 'Mail Templates', 'route' => 'admin.messaging.mail.templates'],
    ['key' => 'mail-logs', 'grp' => 'Mail', 'label' => 'Mail Logs', 'route' => 'admin.messaging.mail.logs'],
  ];
@endphp
<div class="msg-tabs">
  @foreach ($msgTabs as $i => $tab)
    @if ($i === 3)<span class="msg-tab-sep" aria-hidden="true"></span>@endif
    <a class="msg-tab {{ ($active ?? '') === $tab['key'] ? 'active' : '' }}" href="{{ route($tab['route']) }}">
      <span class="grp">{{ $tab['grp'] }}</span>{{ $tab['label'] }}
    </a>
  @endforeach
</div>
