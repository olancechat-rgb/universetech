@php
    $alerts = [];
    if (session('success')) { $alerts[] = ['type' => 'success', 'text' => session('success')]; }
    if (session('status')) { $alerts[] = ['type' => 'success', 'text' => session('status')]; }
    if (session('error')) { $alerts[] = ['type' => 'error', 'text' => session('error')]; }
    if ($errors ?? null) {
        foreach (($errors->all() ?? []) as $message) { $alerts[] = ['type' => 'error', 'text' => $message]; }
    }
@endphp
@if (! empty($alerts))
  <div class="container" style="padding:12px 0 0;max-width:960px;">
    @foreach ($alerts as $alert)
      <div style="display:flex;gap:10px;align-items:flex-start;border:1px solid {{ $alert['type'] === 'success' ? '#b7e4c7;background:#f0faf3;color:#166534' : '#f5c2c7;background:#fdf3f3;color:#a12530' }};border-radius:10px;padding:10px 14px;margin-bottom:8px;font-size:13.5px;font-weight:500;">
        <span>{{ $alert['type'] === 'success' ? '✓' : '⚠' }}</span>
        <span>{{ $alert['text'] }}</span>
      </div>
    @endforeach
  </div>
@endif
