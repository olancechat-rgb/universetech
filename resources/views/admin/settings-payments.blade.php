@extends('layouts.admin')
@section('title', 'Payment Gateways — Universe Tech Admin')

@push('styles')
<style>
    .gw-card { scroll-margin-top: 90px; }
    .gw-card + .gw-card { margin-top: 16px; }
    .gw-head { display: flex; align-items: center; gap: 10px; flex-wrap: wrap; }
    .gw-head h2 { margin: 0; font-size: 16px; }
    .gw-code { font-family: ui-monospace, Consolas, monospace; font-size: 12px; color: #69707c; background: #f1f3f5; padding: 2px 7px; border-radius: 6px; }
    .gw-body { display: grid; grid-template-columns: 1fr 1fr; gap: 14px 18px; align-items: start; }
    .gw-field { display: block; }
    .gw-field > span.lbl { display: block; font-size: 13px; font-weight: 700; margin-bottom: 4px; color: #232a33; }
    .gw-field .hint { display: block; font-size: 11.5px; color: #8a919d; margin-top: 3px; line-height: 1.45; }
    .gw-field.full { grid-column: 1 / -1; }
    .gw-sec-title { grid-column: 1 / -1; font-size: 11.5px; font-weight: 800; letter-spacing: .5px; text-transform: uppercase; color: #7b8490; border-top: 1px dashed #e2e6ea; padding-top: 11px; margin-top: 2px; }
    .gw-actions { display: flex; gap: 12px; align-items: center; flex-wrap: wrap; margin-top: 14px; padding-top: 13px; border-top: 1px solid #eef0f3; }
    .gw-toggle { display: inline-flex; align-items: center; gap: 8px; font-size: 13px; font-weight: 700; cursor: pointer; }
    .gw-toggle input { width: 17px; height: 17px; accent-color: #24a148; }
    .gw-test-msg { margin-top: 11px; border-radius: 9px; padding: 9px 12px; font-size: 13px; line-height: 1.5; border: 1px solid transparent; }
    .gw-test-msg.ok { background: #f0faf3; border-color: #b7e4c7; color: #166534; }
    .gw-test-msg.fail { background: #fdf3f3; border-color: #f5c2c7; color: #a12530; }
    .gw-saved { display: inline-flex; align-items: center; gap: 6px; font-size: 11.5px; font-weight: 700; color: #166534; background: #e6f4ea; border-radius: 999px; padding: 2px 9px; }
    .gw-note { background: #eef4fd; border: 1px solid #c5d9f5; color: #1c4e9c; border-radius: 10px; padding: 10px 14px; font-size: 13px; line-height: 1.55; margin-bottom: 16px; }
    @media (max-width: 860px) { .gw-body { grid-template-columns: 1fr; } }
</style>
@endpush

@section('content')
  @php
    use App\Models\PaymentGateway;

    $test = session('payment_test');
    $typeTone = [PaymentGateway::TYPE_COD => 'muted', PaymentGateway::TYPE_MANUAL => 'pending', PaymentGateway::TYPE_GATEWAY => 'info'];
    $enabledCount = $gateways->filter(fn ($g) => $g['model']->is_enabled)->count();
  @endphp

  <a class="back-link" href="{{ route('admin.settings') }}">
    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M15 5l-7 7 7 7"/></svg>
    Back to Settings
  </a>

  <div class="db-page-head">
    <div>
      <h1>Payment Gateways</h1>
      <p>{{ $gateways->count() }} payment methods configured — {{ $enabledCount }} enabled on the checkout. Credentials are stored encrypted and never shown again after saving.</p>
    </div>
    <div style="display:flex;gap:8px;flex-wrap:wrap;">
      <a class="btn btn-sm" href="{{ route('admin.transactions') }}">Transactions</a>
    </div>
  </div>

  <div class="gw-note">
    <b>How this page works:</b> every enabled method appears on the checkout in sort order.
    <b>Cash on Delivery</b> needs no setup. <b>Manual</b> methods (bKash / Nagad Personal, Bank Transfer) show your instructions to the customer, who then submits the sender number + TrxID on the payment page — you verify it under
    <a href="{{ route('admin.transactions', ['status' => 'awaiting_verification']) }}">Transactions → Awaiting verification</a>.
    <b>Online gateways</b> (SSLCommerz, bKash PGW, Nagad PGW, Stripe, PayPal) redirect the customer to the gateway's hosted page; fill in the credentials and switch to <b>Live</b> only after testing in sandbox mode.
  </div>

  @foreach ($gateways as $row)
    @php
      $gw = $row['model'];
      $fields = $row['fields'];
      $creds = $row['credentials'];
      $isCod = $gw->isCod();
      $isGateway = $gw->isGateway();
      [$tag, $tagClass] = $gw->tag();
      $fieldPrefix = 'cred_';
    @endphp
    <section class="db-panel gw-card" id="gw-{{ $gw->code }}">
      <div class="db-panel-head">
        <div class="gw-head">
          <h2>{{ $gw->name }}</h2>
          <span class="gw-code">{{ $gw->code }}</span>
          <span class="pill {{ $typeTone[$gw->type] ?? 'muted' }}">{{ $gw->typeLabel() }}</span>
          @if ($gw->is_enabled)
            <span class="pill success">Enabled</span>
          @else
            <span class="pill muted">Disabled</span>
          @endif
          <span class="pill {{ $gw->mode === 'live' ? 'success' : 'info' }}">{{ ucfirst($gw->mode) }}</span>
        </div>
      </div>
      <div class="db-panel-body">
        @if ($test && ($test['code'] ?? null) === $gw->code)
          <div class="gw-test-msg {{ $test['ok'] ? 'ok' : 'fail' }}">
            <b>{{ $test['ok'] ? '✓ Connection test passed' : '⚠ Connection test failed' }}</b> — {{ $test['message'] ?: 'No details returned.' }}
          </div>
        @endif

        <form method="post" action="{{ route('admin.settings.payments.update', $gw) }}" style="margin:0;">
          @csrf
          <input type="hidden" name="is_enabled" value="0">
          <div class="gw-body">
            <label class="gw-field">
              <span class="lbl">Display name</span>
              <input class="input" type="text" name="name" value="{{ $gw->name }}" maxlength="60" required>
              <span class="hint">Shown to customers on the checkout and payment page.</span>
            </label>
            <label class="gw-field">
              <span class="lbl">Short description</span>
              <input class="input" type="text" name="description" value="{{ $gw->description }}" maxlength="255" placeholder="e.g. Pay with bKash Personal — verified by our team">
            </label>
            <label class="gw-field">
              <span class="lbl">Sort order</span>
              <input class="input" type="number" name="sort_order" value="{{ $gw->sort_order }}" min="0" max="999">
              <span class="hint">Lower numbers appear first.</span>
            </label>
            <label class="gw-field">
              <span class="lbl">Mode</span>
              <select class="select" name="mode">
                <option value="sandbox" {{ $gw->mode !== 'live' ? 'selected' : '' }}>Sandbox (test)</option>
                <option value="live" {{ $gw->mode === 'live' ? 'selected' : '' }}>Live (real money)</option>
              </select>
              <span class="hint">{{ $isGateway ? 'Sandbox uses the gateway\'s test endpoints.' : 'Only relevant for online gateways.' }}</span>
            </label>

            @if ($gw->type === PaymentGateway::TYPE_MANUAL || $gw->type === PaymentGateway::TYPE_COD || $gw->type === PaymentGateway::TYPE_GATEWAY)
              <label class="gw-field full">
                <span class="lbl">{{ $gw->type === PaymentGateway::TYPE_MANUAL ? 'Payment instructions (shown to the customer)' : ($gw->type === PaymentGateway::TYPE_COD ? 'Note shown on the pay page (optional)' : 'Note / instructions (optional)') }}</span>
                <textarea class="textarea" name="instructions" rows="5" placeholder="{{ $isCod ? 'Pay the rider in cash when the parcel arrives.' : ($isGateway ? 'Optional note shown on the payment page.' : 'Send Money to 01XXXXXXXXX (bKash Personal), then enter the number you sent from, the TrxID and attach the screenshot below.') }}">{{ $gw->instructions }}</textarea>
                <span class="hint">Line breaks are kept. For manual methods, put the exact number / account and step-by-step instructions here — customers see this before submitting their payment info.</span>
              </label>
            @endif

            @if (count($fields))
              <div class="gw-sec-title">{{ $gw->typeLabel() }} credentials (stored encrypted)</div>
              @foreach ($fields as $field)
                @php
                  $key = $field['key'];
                  $saved = ! empty($creds[$key]);
                  $val = $field['type'] === 'secret' ? '' : ($creds[$key] ?? '');
                @endphp
                <label class="gw-field {{ $field['type'] === 'textarea' ? 'full' : '' }}">
                  <span class="lbl">{{ $field['label'] }} @if ($saved)<span class="gw-saved" style="margin-left:4px;">● saved</span>@endif</span>
                  @if ($field['type'] === 'textarea')
                    <textarea class="textarea" name="{{ $fieldPrefix.$key }}" rows="4" placeholder="{{ $field['hint'] ?? '' }}">{{ $val }}</textarea>
                  @elseif ($field['type'] === 'secret')
                    <input class="input" type="password" name="{{ $fieldPrefix.$key }}" value="" maxlength="4000" autocomplete="new-password" placeholder="{{ $saved ? '•••••••• saved — leave blank to keep' : ($field['hint'] ?? 'Enter '.strtolower($field['label'])) }}">
                  @else
                    <input class="input" type="text" name="{{ $fieldPrefix.$key }}" value="{{ $val }}" maxlength="4000" placeholder="{{ $field['hint'] ?? '' }}" autocomplete="off">
                  @endif
                  @if (! empty($field['hint']))
                    <span class="hint">{{ $field['hint'] }}</span>
                  @endif
                  @if ($field['type'] === 'secret' && $saved)
                    <span class="hint">A value is saved. Only type here to replace it.</span>
                  @endif
                </label>
              @endforeach
            @elseif (! $isCod)
              <div class="gw-sec-title">Credentials</div>
              <p style="margin:0;font-size:12.5px;color:#8a919d;grid-column:1 / -1;">This method has no credential fields. @if ($gw->type === PaymentGateway::TYPE_MANUAL) Customers submit their payment info from the order's payment page and you verify it manually in Transactions. @endif</p>
            @endif
          </div>

          <div class="gw-actions">
            <button class="btn btn-orange" type="submit">Save {{ $gw->name }}</button>
            <label class="gw-toggle">
              <input type="checkbox" name="is_enabled" value="1" {{ $gw->is_enabled ? 'checked' : '' }}>
              Show on checkout
            </label>
            <span style="font-size:12px;color:#8a919d;">Last updated {{ $gw->updated_at ? \App\Support\Clock::display($gw->updated_at, 'd M Y, h:i A') : '—' }}</span>
          </div>
        </form>

        @if (count($fields))
          <form method="post" action="{{ route('admin.settings.payments.test', $gw) }}" style="margin:12px 0 0;">
            @csrf
            <button class="btn btn-ghost btn-sm" type="submit">Test connection</button>
            <span style="font-size:12px;color:#8a919d;margin-left:6px;">Uses the saved credentials above @if ($gw->mode !== 'live') (sandbox mode) @endif.</span>
          </form>
        @endif
      </div>
    </section>
  @endforeach
@endsection
