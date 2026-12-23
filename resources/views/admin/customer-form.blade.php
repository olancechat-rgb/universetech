@extends('layouts.admin')
@section('title', ($mode === 'edit' ? 'Edit '.$customer->name : 'Add Customer').' — Universe Tech Admin')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/crm.css') }}">
@endpush

@section('content')
  <a class="back-link" href="{{ $mode === 'edit' ? route('admin.customers.show', $customer) : route('admin.customers') }}">
    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M15 5l-7 7 7 7"/></svg>
    {{ $mode === 'edit' ? 'Back to '.$customer->name : 'Back to Customers' }}
  </a>

  <div class="db-page-head">
    <div>
      <h1>{{ $mode === 'edit' ? 'Edit Customer' : 'Add Customer' }}</h1>
      <p>{{ $mode === 'edit' ? 'Update contact details, account status or set a new password for '.$customer->name.'.' : 'Create a storefront account with full contact details — the customer can sign in immediately.' }}</p>
    </div>
  </div>

  <form method="post" action="{{ $mode === 'edit' ? route('admin.customers.update', $customer) : route('admin.customers.store') }}" autocomplete="off">
    @csrf

    <section class="db-panel" style="margin-bottom:16px;">
      <div class="db-panel-head">
        <h2>Basic Information</h2>
        <span class="pill muted">{{ $mode === 'edit' ? 'Customer #'.$customer->id : 'New account' }}</span>
      </div>
      <div class="db-panel-body">
        <div class="crm-form-grid">
          <label class="crm-field">
            <span>Full name *</span>
            <input class="input" type="text" name="name" required maxlength="120" value="{{ old('name', $customer->name) }}" placeholder="e.g. Nusrat Jahan">
          </label>
          <label class="crm-field">
            <span>Email address *</span>
            <input class="input" type="email" name="email" required maxlength="150" value="{{ old('email', $customer->email) }}" placeholder="name@example.com">
          </label>
          <label class="crm-field">
            <span>Mobile number *</span>
            <input class="input" type="text" name="phone" required maxlength="30" value="{{ old('phone', $customer->phone) }}" placeholder="01XXXXXXXXX">
          </label>
          <label class="crm-field">
            <span>Alternate number</span>
            <input class="input" type="text" name="alt_phone" maxlength="30" value="{{ old('alt_phone', $customer->alt_phone) }}" placeholder="Optional">
          </label>

          <div class="crm-field">
            <span>Gender</span>
            <div class="crm-radio-row">
              @php $g = old('gender', $customer->gender); @endphp
              <label><input type="radio" name="gender" value="" @checked($g === null || $g === '')> Not set</label>
              <label><input type="radio" name="gender" value="male" @checked($g === 'male')> Male</label>
              <label><input type="radio" name="gender" value="female" @checked($g === 'female')> Female</label>
              <label><input type="radio" name="gender" value="other" @checked($g === 'other')> Other</label>
            </div>
          </div>
          <label class="crm-field">
            <span>Date of birth</span>
            <input class="input" type="date" name="date_of_birth" max="{{ now()->subDay()->toDateString() }}" value="{{ old('date_of_birth', $customer->date_of_birth?->format('Y-m-d')) }}">
          </label>
        </div>
      </div>
    </section>

    <section class="db-panel" style="margin-bottom:16px;">
      <div class="db-panel-head">
        <h2>Account &amp; Access</h2>
        <span class="pill muted">Sign-in details</span>
      </div>
      <div class="db-panel-body">
        <div class="crm-form-grid">
          <label class="crm-field">
            <span>Password {{ $mode === 'edit' ? '(leave blank to keep the current password)' : '(leave blank to generate a strong password)' }}</span>
            <input class="input" type="text" name="password" minlength="8" maxlength="60" autocomplete="new-password" placeholder="{{ $mode === 'edit' ? '••••••••  (unchanged)' : 'Auto-generated if left empty' }}">
          </label>

          <div class="crm-field">
            <span>Account status</span>
            <input type="hidden" name="is_active" value="0">
            <label class="crm-check" style="padding-top:6px;">
              <input type="checkbox" name="is_active" value="1" @checked((string) old('is_active', $customer->is_active ? '1' : '0') === '1')>
              Active — the customer can sign in and place orders
            </label>
          </div>

          @if ($mode === 'create')
            <label class="crm-field">
              <span>Opening wallet balance (points)</span>
              <input class="input" type="number" name="reward_points" min="0" max="1000000" step="1" value="{{ old('reward_points', 0) }}">
            </label>
            <p class="crm-hint" style="align-self:end;padding-bottom:6px;">1 point = {{ \App\Support\Money::format(1) }}. Recorded in the wallet history as “Opening wallet balance — added by admin”. You can credit or debit later from the customer profile.</p>
          @else
            <p class="crm-hint" style="align-self:end;padding-bottom:6px;">Wallet balance ({{ number_format((int) $customer->reward_points) }} pts) is adjusted with <b>Credit / Debit</b> on the <a href="{{ route('admin.customers.show', $customer) }}#wallet">customer profile</a>, so every change carries a reason in the history.</p>
          @endif
        </div>
      </div>
    </section>

    @if ($mode === 'create')
      <section class="db-panel" style="margin-bottom:16px;">
        <div class="db-panel-head">
          <h2>Present Address <span class="crm-sub" style="display:inline;font-weight:500;">(optional — saved as the default address)</span></h2>
        </div>
        <div class="db-panel-body">
          <div class="crm-form-grid three">
            <label class="crm-field">
              <span>Address label</span>
              <input class="input" type="text" name="address_label" maxlength="60" value="{{ old('address_label', 'Home') }}" placeholder="Home / Office">
            </label>
            <label class="crm-field">
              <span>Division</span>
              <input class="input" type="text" name="address_division" maxlength="60" value="{{ old('address_division', 'Dhaka') }}" placeholder="Dhaka">
            </label>
            <label class="crm-field">
              <span>City / District</span>
              <input class="input" type="text" name="address_city" maxlength="80" value="{{ old('address_city') }}" placeholder="e.g. Dhaka">
            </label>
            <label class="crm-field">
              <span>Area / Thana</span>
              <input class="input" type="text" name="address_area" maxlength="100" value="{{ old('address_area') }}" placeholder="e.g. Dhanmondi">
            </label>
            <label class="crm-field" style="grid-column:span 2;">
              <span>Street address</span>
              <input class="input" type="text" name="address_street" maxlength="200" value="{{ old('address_street') }}" placeholder="House, road, block…">
            </label>
            <label class="crm-field">
              <span>Post code</span>
              <input class="input" type="text" name="address_postcode" maxlength="12" value="{{ old('address_postcode') }}" placeholder="e.g. 1209">
            </label>
          </div>
          <p class="crm-hint" style="margin-top:10px;">Leave the street or city empty to skip the address — the customer can add addresses later from “My Account → Addresses”.</p>
        </div>
      </section>
    @endif

    <section class="db-panel" style="margin-bottom:16px;">
      <div class="db-panel-head">
        <h2>Internal Note <span class="crm-sub" style="display:inline;font-weight:500;">(admin only — never shown to the customer)</span></h2>
      </div>
      <div class="db-panel-body">
        <label class="crm-field">
          <textarea class="input" name="admin_note" maxlength="1000" rows="3" placeholder="e.g. Prefers bKash · deal on laptops · VIP">{{ old('admin_note', $customer->admin_note) }}</textarea>
        </label>
      </div>
    </section>

    <div class="crm-actions" style="margin-bottom:24px;">
      <button class="btn btn-orange" type="submit">{{ $mode === 'edit' ? 'Save Changes' : 'Create Customer' }}</button>
      <a class="btn btn-ghost" href="{{ $mode === 'edit' ? route('admin.customers.show', $customer) : route('admin.customers') }}">Cancel</a>
    </div>
  </form>
@endsection
