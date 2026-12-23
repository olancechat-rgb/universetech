@extends('layouts.admin')
@section('title', 'Configure '.$courier->name.' — Universe Tech Admin')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/courier.css') }}">
@endpush

@section('content')
  <a class="back-link" href="{{ route('admin.couriers.index') }}">
    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M15 5l-7 7 7 7"/></svg>
    Back to Courier Management
  </a>

  <div class="db-page-head">
    <div>
      <h1>{{ $courier->name }}
        <span class="pill {{ $courier->is_active ? 'success' : 'muted' }}" style="vertical-align:middle;margin-left:6px;">{{ $courier->is_active ? 'Active' : 'Inactive' }}</span>
      </h1>
      <p>{{ $courier->isApi() ? $courier->driverLabel().' · '.$courier->modeLabel().' mode' : 'Manual courier — no API; the tracking number is typed in when booking.' }}</p>
    </div>
    <div class="cr-actions">
      <a class="btn btn-ghost btn-sm" href="{{ route('admin.couriers.consignments', ['courier' => $courier->code]) }}">Consignments</a>
    </div>
  </div>

  @if ($courier->isApi())
    <section class="db-panel" style="margin-bottom:16px;">
      <div class="db-panel-head">
        <h2>Connection Test</h2>
        @if ($courier->last_tested_at)
          <span class="pill {{ $courier->last_test_ok ? 'success' : 'danger' }}">{{ $courier->last_test_ok ? 'Last test OK' : 'Last test failed' }} · {{ \App\Support\Clock::display($courier->last_tested_at, 'd M Y, H:i') }}</span>
        @else
          <span class="pill muted">Never tested</span>
        @endif
      </div>
      <div class="db-panel-body">
        @if ($courier->last_test_message)
          <div class="cr-test-note {{ $courier->last_test_ok ? 'ok' : 'fail' }}" style="margin:0 0 12px;">{{ $courier->last_test_ok ? '✓' : '⚠' }} {{ $courier->last_test_message }}</div>
        @endif
        <form method="post" action="{{ route('admin.couriers.test', $courier) }}" class="cr-inline-form">
          @csrf
          <button class="btn btn-orange btn-sm" type="submit">Test connection</button>
          <p class="cr-hint" style="max-width:640px;">
            {{ $courier->driver === 'pathao' ? 'Pathao: issues an access token with the merchant email + password, then loads your pickup stores (GET /aladdin/api/v1/stores). Nothing is booked by a test.' : '' }}
            {{ $courier->driver === 'steadfast' ? 'Steadfast: calls GET /get_balance with your Api-Key + Secret-Key headers and shows the current balance. Nothing is booked by a test.' : '' }}
            {{ $courier->driver === 'redx' ? 'RedX: calls GET /pickup/stores with the API-ACCESS-TOKEN header and counts your pickup stores. Nothing is booked by a test.' : '' }}
            Uses the saved credentials below — save changes first, then test.
          </p>
        </form>
      </div>
    </section>
  @endif

  <form method="post" action="{{ route('admin.couriers.update', $courier) }}" autocomplete="off">
    @csrf

    <section class="db-panel" style="margin-bottom:16px;">
      <div class="db-panel-head">
        <h2>Courier Details</h2>
        <span class="pill muted">{{ $courier->isApi() ? 'API courier' : 'Manual courier' }} · code {{ $courier->code }}</span>
      </div>
      <div class="db-panel-body">
        <div class="cr-form-grid">
          <label class="cr-field"><span>Display name *</span>
            <input class="input" type="text" name="name" required maxlength="80" value="{{ old('name', $courier->name) }}">
          </label>
          <label class="cr-field"><span>Sort order</span>
            <input class="input" type="number" name="sort_order" min="0" max="999" step="1" value="{{ old('sort_order', $courier->sort_order) }}">
          </label>
          <label class="cr-field full"><span>Short description</span>
            <input class="input" type="text" name="description" maxlength="255" value="{{ old('description', $courier->description) }}">
          </label>
          <label class="cr-field full"><span>Note</span>
            <textarea class="input" name="note" rows="2" maxlength="500">{{ old('note', $courier->note) }}</textarea>
          </label>

          @if ($courier->isApi())
            <label class="cr-field"><span>Mode</span>
              <select class="select" name="mode">
                <option value="sandbox" @selected(old('mode', $courier->mode) === 'sandbox')>Sandbox — test credentials / sandbox base URL</option>
                <option value="live" @selected(old('mode', $courier->mode) === 'live')>Live — real parcels, real charges</option>
              </select>
            </label>
          @endif

          <div class="cr-field">
            <span>Status</span>
            <input type="hidden" name="is_active" value="0">
            <label class="cr-check" style="padding-top:6px;">
              <input type="checkbox" name="is_active" value="1" @checked((string) old('is_active', $courier->is_active ? '1' : '0') === '1')>
              Active — show this courier on the booking form
            </label>
          </div>
        </div>
      </div>
    </section>

    @if ($courier->isApi() && count($fields))
      <section class="db-panel" style="margin-bottom:16px;">
        <div class="db-panel-head">
          <h2>API Credentials</h2>
          <span class="pill info">🔒 Stored encrypted · secret fields are never shown again</span>
        </div>
        <div class="db-panel-body">
          <div class="cr-form-grid">
            @foreach ($fields as $field)
              @php
                $key = $field['key'];
                $type = $field['type'] ?? 'text';
                $saved = $courier->hasCredential($key);
                $current = $courier->cred($key, $field['default'] ?? null);
              @endphp
              @if ($type === 'select')
                <label class="cr-field">
                  <span>{{ $field['label'] }}</span>
                  <select class="select" name="credentials[{{ $key }}]">
                    @foreach (($field['options'] ?? []) as $optVal => $optLabel)
                      <option value="{{ $optVal }}" @selected((string) old('credentials.'.$key, $current) === (string) $optVal)>{{ $optLabel }}</option>
                    @endforeach
                  </select>
                  @if (! empty($field['hint']))<small class="cr-hint">{{ $field['hint'] }}</small>@endif
                </label>
              @elseif ($type === 'secret')
                <label class="cr-field">
                  <span>{{ $field['label'] }} @if ($saved)<span class="cr-secret-saved">✓ saved</span>@endif</span>
                  <input class="input" type="text" name="credentials[{{ $key }}]" value="" maxlength="255" autocomplete="new-password"
                    placeholder="{{ $saved ? '••••••••••  Leave blank to keep the saved value' : 'Enter '.strtolower($field['label']) }}">
                  @if (! empty($field['hint']))<small class="cr-hint">{{ $field['hint'] }}</small>@endif
                </label>
              @else
                <label class="cr-field">
                  <span>{{ $field['label'] }}</span>
                  <input class="input" type="text" name="credentials[{{ $key }}]" value="{{ old('credentials.'.$key, $current) }}" maxlength="255" placeholder="{{ $field['default'] ?? '' }}">
                  @if (! empty($field['hint']))<small class="cr-hint">{{ $field['hint'] }}</small>@endif
                </label>
              @endif
            @endforeach
          </div>
          <p class="cr-hint" style="margin-top:12px;">
            Credentials are saved encrypted in the database and never echoed back — a blank secret field keeps the value already saved.
            @if ($courier->driver === 'pathao') <br>Sandbox base URL: <span class="cr-code">https://courier-api-sandbox.pathao.com</span> · Live: <span class="cr-code">https://api-hermes.pathao.com</span>. @endif
            @if ($courier->driver === 'steadfast') <br>Base URL: <span class="cr-code">https://portal.packzy.com/api/v1</span> — Api-Key and Secret-Key come from Steadfast merchant panel → API. @endif
            @if ($courier->driver === 'redx') <br>Sandbox base URL: <span class="cr-code">https://sandbox.redx.com.bd/v1.0.0-beta</span> · Live: <span class="cr-code">https://openapi.redx.com.bd/v1.0.0-beta</span>. @endif
          </p>
        </div>
      </section>
    @endif

    <div class="cr-actions" style="margin-bottom:24px;">
      <button class="btn btn-orange" type="submit">Save {{ $courier->name }}</button>
      <a class="btn btn-ghost" href="{{ route('admin.couriers.index') }}">Cancel</a>
    </div>
  </form>
@endsection
