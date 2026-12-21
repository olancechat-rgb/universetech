@extends('layouts.dashboard', ['dashSection' => 'admin'])
@section('title', 'Settings — Universe Tech Admin')

@section('content')
  <div class="db-page-head">
    <div>
      <h1>Settings</h1>
      <p>Store-wide configuration — applies instantly (cached)</p>
    </div>
  </div>

  <form method="post" action="{{ route('admin.settings.update') }}">
    @csrf
    <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;align-items:start;">
      @foreach ($groups as $group => $items)
        <section class="db-panel">
          <div class="db-panel-head"><h2>{{ ucfirst($group) }}</h2></div>
          <div class="db-panel-body" style="display:grid;gap:12px;">
            @foreach ($items as $setting)
              @php [$key, $label, $type, $groupName, $hint] = [$setting[0], $setting[1], $setting[2], $setting[3], $setting[4] ?? null]; @endphp
              <label style="display:block;">
                <span style="font-size:13.5px;font-weight:600;">{{ $label }}</span>
                @if ($type === 'bool')
                  <span style="display:flex;gap:10px;align-items:center;margin-top:4px;">
                    <input type="hidden" name="{{ $key }}" value="0">
                    <input type="checkbox" name="{{ $key }}" value="1" {{ (string) old($key, $setting['value']) === '1' ? 'checked' : '' }} style="width:17px;height:17px;">
                    <span style="font-size:13px;color:#69707c;">Enabled</span>
                  </span>
                @elseif ($type === 'number')
                  <input class="input" type="number" name="{{ $key }}" value="{{ old($key, $setting['value']) }}" min="0" step="{{ $key === 'vendor_commission_percent' ? '0.1' : '1' }}" style="margin-top:4px;">
                @else
                  <input class="input" type="text" name="{{ $key }}" value="{{ old($key, $setting['value']) }}" style="margin-top:4px;">
                @endif
                @if ($hint)<span style="display:block;font-size:12px;color:#8a919d;margin-top:3px;">{{ $hint }}</span>@endif
              </label>
            @endforeach
          </div>
        </section>
      @endforeach
    </div>
    <div style="margin-top:16px;display:flex;gap:10px;">
      <button class="btn btn-orange" type="submit">Save All Settings</button>
    </div>
  </form>
@endsection
