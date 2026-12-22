@extends('layouts.admin')
@section('title', 'AI Providers — Live Chat — Universe Tech Admin')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/livechat-admin.css') }}">
@endpush

@section('content')
  @php
    $test = session('livechat_provider_test');
    $drivers = \App\Models\AiProvider::DRIVERS;
  @endphp

  <a class="back-link" href="{{ route('admin.livechat.index') }}">
    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M15 5l-7 7 7 7"/></svg>
    Back to Live Chat
  </a>

  <div class="db-page-head">
    <div>
      <h1>AI Providers</h1>
      <p>API gateways for the Live Chat AI — OpenAI, Google Gemini, xAI Grok, Mistral, DeepSeek, Anthropic Claude, OpenRouter and any OpenAI-compatible gateway. API keys are stored <b>encrypted</b> and never shown again after saving. Every provider has a live <b>Test connection</b> button.</p>
    </div>
    <div style="display:flex;gap:8px;flex-wrap:wrap;">
      <a class="btn btn-ghost btn-sm" href="{{ route('admin.livechat.settings') }}">Live Chat Settings</a>
    </div>
  </div>

  <div class="lcp-note">
    <b>How the provider is chosen:</b> each department can use its own provider (Live Chat → Departments &amp; AI Prompts). When a department has no provider (or it is disabled), the <b>default provider</b> is used — the default must be enabled. Turn on <b>Live Chat Auto</b> in Live Chat Settings for the AI to answer visitors automatically; otherwise staff answer manually from the dashboard.
  </div>

  @foreach ($providers as $provider)
    <section class="db-panel lcp-card" id="prov-{{ $provider->code }}">
      <div class="db-panel-head">
        <div class="lcp-head">
          <h2>{{ $provider->name }}</h2>
          <span class="lcd-key">{{ $provider->code }}</span>
          <span class="pill info">{{ $provider->driverLabel() }}</span>
          @if ($provider->is_enabled)
            <span class="pill success">Enabled</span>
          @else
            <span class="pill muted">Disabled</span>
          @endif
          @if ($provider->is_default)
            <span class="pill pending">Default</span>
          @endif
          @if ($provider->hasKey())
            <span class="lcp-key-pill">● key saved {{ $provider->maskedKey() }}</span>
          @else
            <span class="lcp-key-pill">no key yet</span>
          @endif
          @if ($provider->last_tested_at)
            <span class="pill {{ $provider->last_test_ok ? 'success' : 'danger' }}">Last test {{ $provider->last_test_ok ? 'passed' : 'failed' }} · {{ \App\Support\Clock::display($provider->last_tested_at, 'd M, H:i') }}</span>
          @endif
        </div>
      </div>
      <div class="db-panel-body">
        @if ($test && ($test['code'] ?? null) === $provider->code)
          <div class="lcs-test-msg {{ ! empty($test['ok']) ? 'ok' : 'fail' }}" style="margin-bottom:14px;">
            <b>{{ ! empty($test['ok']) ? '✓ Connection test passed' : '⚠ Connection test failed' }}</b> — {{ $test['message'] ?? '' }}
          </div>
        @endif

        <form method="post" action="{{ route('admin.livechat.providers.update', $provider) }}" style="margin:0;">
          @csrf
          <div class="lcs-grid">
            <label class="lcs-field">
              <span class="lbl">Display name</span>
              <input class="input" type="text" name="name" value="{{ $provider->name }}" maxlength="80" required>
            </label>
            <label class="lcs-field">
              <span class="lbl">API driver</span>
              <select class="select" name="driver">
                @foreach ($drivers as $key => $label)
                  <option value="{{ $key }}" @selected($provider->driver === $key)>{{ $label }}</option>
                @endforeach
              </select>
              <span class="hint">OpenAI-compatible covers OpenAI, Grok, Mistral, DeepSeek, OpenRouter and custom gateways.</span>
            </label>
            <label class="lcs-field">
              <span class="lbl">Model</span>
              <input class="input" type="text" name="model" value="{{ $provider->model }}" maxlength="120" placeholder="{{ $provider->driver === 'gemini' ? 'gemini-2.0-flash' : ($provider->driver === 'anthropic' ? 'claude-sonnet-4-5' : 'gpt-4o-mini') }}">
              <span class="hint">Required before the provider can be enabled.</span>
            </label>
            <label class="lcs-field">
              <span class="lbl">API key @if ($provider->hasKey())<span class="lcs-saved" style="margin-left:4px;">● saved</span>@endif</span>
              <input class="input" type="password" name="api_key" value="" maxlength="4000" autocomplete="new-password" placeholder="{{ $provider->hasKey() ? '•••••••• saved — leave blank to keep' : 'Paste the API key from the provider dashboard' }}">
              <span class="hint">Stored encrypted. Leave blank to keep the current key; type a new value to replace it.</span>
            </label>
            <label class="lcs-field full">
              <span class="lbl">API base URL</span>
              <input class="input" type="text" name="base_url" value="{{ $provider->base_url }}" maxlength="255" placeholder="{{ \App\Models\AiProvider::defaultBaseUrl($provider->driver, $provider->code) }}" autocomplete="off" style="font-family:ui-monospace,Consolas,monospace;font-size:12.5px;">
              <span class="hint">
                Gateway root URL.
                @if ($provider->driver === 'gemini')
                  Gemini calls <code>{base_url}/models/{model}:generateContent</code> — default <code>https://generativelanguage.googleapis.com/v1beta</code>.
                @elseif ($provider->driver === 'anthropic')
                  Claude calls <code>{base_url}/messages</code> — default <code>https://api.anthropic.com/v1</code>.
                @else
                  OpenAI-compatible calls <code>{base_url}/chat/completions</code> — e.g. <code>https://api.openai.com/v1</code>, <code>https://api.x.ai/v1</code>, <code>https://api.mistral.ai/v1</code>, <code>https://api.deepseek.com/v1</code>. Leave blank to use the default for this provider.
                @endif
                A custom URL (for example a local gateway) overrides the default.
              </span>
            </label>
            <label class="lcs-field">
              <span class="lbl">Temperature</span>
              <input class="input" type="number" name="temperature" value="{{ $provider->temperature !== null ? $provider->temperature : '0.40' }}" min="0" max="2" step="0.05">
              <span class="hint">0 = precise, 1 = creative. 0.3 – 0.5 works best for support.</span>
            </label>
            <label class="lcs-field">
              <span class="lbl">Max tokens</span>
              <input class="input" type="number" name="max_tokens" value="{{ $provider->max_tokens ?? 900 }}" min="64" max="8000" step="1">
              <span class="hint">Upper limit for one AI reply.</span>
            </label>
            <label class="lcs-field">
              <span class="lbl">Sort order</span>
              <input class="input" type="number" name="sort_order" value="{{ $provider->sort_order }}" min="0" max="999" step="1">
            </label>
            <div class="lcs-field">
              <span class="lbl">Status</span>
              <div style="display:flex;gap:18px;flex-wrap:wrap;padding-top:6px;">
                <label style="display:inline-flex;align-items:center;gap:7px;font-size:13px;font-weight:700;cursor:pointer;">
                  <input type="checkbox" name="is_enabled" value="1" @checked($provider->is_enabled) style="width:17px;height:17px;accent-color:#1e8e3e;"> Enabled
                </label>
                <label style="display:inline-flex;align-items:center;gap:7px;font-size:13px;font-weight:700;cursor:pointer;">
                  <input type="checkbox" name="is_default" value="1" @checked($provider->is_default) style="width:17px;height:17px;accent-color:#1e8e3e;"> Default provider
                </label>
              </div>
              <span class="hint">The default provider is used whenever a department has no provider of its own. Making a provider default enables it automatically.</span>
            </div>
          </div>

          <div class="lcs-actions">
            <button class="btn btn-orange" type="submit">Save {{ $provider->name }}</button>
            <span style="font-size:12px;color:#8a919d;">Last updated {{ $provider->updated_at ? \App\Support\Clock::display($provider->updated_at, 'd M Y, h:i A') : '—' }}</span>
          </div>
        </form>

        <form method="post" action="{{ route('admin.livechat.providers.test', $provider) }}" style="margin:12px 0 0;display:flex;align-items:center;gap:10px;flex-wrap:wrap;">
          @csrf
          <button class="btn btn-ghost btn-sm" type="submit">Test connection</button>
          <span style="font-size:12px;color:#8a919d;">Sends a 1-word prompt through the saved gateway and model — the result is stored above.</span>
        </form>

        @if (! in_array($provider->code, ['openai', 'gemini', 'grok', 'mistral', 'deepseek', 'anthropic', 'openrouter'], true))
          <form method="post" action="{{ route('admin.livechat.providers.destroy', $provider) }}" style="margin:12px 0 0;"
                onsubmit="return confirm('Remove this custom AI provider? Departments using it fall back to the default provider.');">
            @csrf
            @method('DELETE')
            <button class="btn btn-ghost btn-sm" type="submit" style="color:#a12530;">Delete provider</button>
          </form>
        @endif
      </div>
    </section>
  @endforeach

  {{-- ---------------------------------------------------- add custom provider --}}
  <section class="db-panel" id="prov-add" style="margin-top:20px;">
    <div class="db-panel-head"><h2>Add a custom provider (OpenAI-compatible gateway)</h2></div>
    <div class="db-panel-body">
      <form method="post" action="{{ route('admin.livechat.providers.store') }}" style="margin:0;">
        @csrf
        <div class="lcs-grid-3">
          <label class="lcs-field">
            <span class="lbl">Display name</span>
            <input class="input" type="text" name="name" value="{{ old('name') }}" maxlength="80" placeholder="e.g. Together AI" required>
          </label>
          <label class="lcs-field">
            <span class="lbl">Code (unique, lowercase)</span>
            <input class="input" type="text" name="code" value="{{ old('code') }}" maxlength="40" pattern="[a-z0-9_\-]+" placeholder="e.g. together" required>
          </label>
          <label class="lcs-field">
            <span class="lbl">Driver</span>
            <select class="select" name="driver">
              @foreach ($drivers as $key => $label)
                <option value="{{ $key }}">{{ $label }}</option>
              @endforeach
            </select>
          </label>
          <label class="lcs-field">
            <span class="lbl">Base URL</span>
            <input class="input" type="text" name="base_url" value="{{ old('base_url') }}" maxlength="255" placeholder="https://api.example.com/v1">
          </label>
          <label class="lcs-field">
            <span class="lbl">Model</span>
            <input class="input" type="text" name="model" value="{{ old('model') }}" maxlength="120" placeholder="model-name">
          </label>
          <label class="lcs-field">
            <span class="lbl">API key</span>
            <input class="input" type="password" name="api_key" value="" maxlength="4000" autocomplete="new-password" placeholder="Optional now — can be added later">
          </label>
        </div>
        <div class="lcs-actions">
          <button class="btn btn-orange" type="submit">Add provider</button>
          <label style="display:inline-flex;align-items:center;gap:7px;font-size:13px;font-weight:700;cursor:pointer;">
            <input type="checkbox" name="is_enabled" value="1" style="width:17px;height:17px;accent-color:#1e8e3e;"> Enable immediately
          </label>
        </div>
      </form>
    </div>
  </section>
@endsection
