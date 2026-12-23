@extends('layouts.admin')
@section('title', ($mode === 'edit' ? 'Edit '.$vendor->shop_name : 'Add Merchant').' — Universe Tech Admin')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/crm.css') }}">
<link rel="stylesheet" href="{{ asset('css/merchants.css') }}">
@endpush

@section('content')
  <a class="back-link" href="{{ $mode === 'edit' ? route('admin.merchants.show', $vendor) : route('admin.merchants') }}">
    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M15 5l-7 7 7 7"/></svg>
    {{ $mode === 'edit' ? 'Back to '.$vendor->shop_name : 'Back to Merchants' }}
  </a>

  <div class="db-page-head">
    <div>
      <h1>{{ $mode === 'edit' ? 'Edit Merchant' : 'Add Merchant' }}</h1>
      <p>{{ $mode === 'edit' ? 'Update the shop profile, owner account, payout details, commission or verification status of '.$vendor->shop_name.'.' : 'Onboard a vendor / hub manually — a vendor login is created instantly and the merchant can sign in at '.url('vendor/login').'.' }}</p>
    </div>
  </div>

  <form method="post" action="{{ $mode === 'edit' ? route('admin.merchants.update', $vendor) : route('admin.merchants.store') }}" autocomplete="off">
    @csrf

    {{-- ------------------------------------------------ owner account --}}
    <section class="db-panel" style="margin-bottom:16px;">
      <div class="db-panel-head">
        <h2>Owner Account <span class="crm-sub" style="display:inline;font-weight:500;">(vendor login)</span></h2>
        <span class="pill muted">{{ $mode === 'edit' ? 'User #'.$vendor->user_id : 'New login' }}</span>
      </div>
      <div class="db-panel-body">
        <div class="crm-form-grid">
          <label class="crm-field">
            <span>Owner full name *</span>
            <input class="input" type="text" name="owner_name" required maxlength="120" value="{{ old('owner_name', $owner->name) }}" placeholder="e.g. Mehedi Hasan">
          </label>
          <label class="crm-field">
            <span>Login email *</span>
            <input class="input" type="email" name="email" required maxlength="150" value="{{ old('email', $vendor->email ?? $owner->email) }}" placeholder="owner@shop.com">
          </label>
          <label class="crm-field">
            <span>Mobile number *</span>
            <input class="input" type="text" name="phone" required maxlength="30" value="{{ old('phone', $vendor->phone ?? $owner->phone) }}" placeholder="01XXXXXXXXX">
          </label>
          <label class="crm-field">
            <span>Password {{ $mode === 'edit' ? '(leave blank to keep the current password)' : '(leave blank to generate a strong password)' }}</span>
            <input class="input" type="text" name="password" minlength="8" maxlength="60" autocomplete="new-password" placeholder="{{ $mode === 'edit' ? '••••••••  (unchanged)' : 'Auto-generated if left empty' }}">
          </label>
          <div class="crm-field">
            <span>Account access</span>
            <input type="hidden" name="is_active" value="0">
            <label class="crm-check" style="padding-top:6px;">
              <input type="checkbox" name="is_active" value="1" @checked((string) old('is_active', ($owner->is_active ?? true) ? '1' : '0') === '1')>
              Active — the owner can sign in to the vendor console
            </label>
          </div>
          @if ($mode === 'edit')
            <p class="crm-hint" style="align-self:end;padding-bottom:6px;">
              A fresh password is generated (shown once) from <b>Reset Password</b> on the <a href="{{ route('admin.merchants.show', $vendor) }}#access">merchant profile</a>. To lock the owner out completely, use <b>Block Account</b> there.
            </p>
          @else
            <p class="crm-hint" style="align-self:end;padding-bottom:6px;">
              If you leave the password empty a 12-character password is generated and shown once after saving — share it with the merchant securely. The email must not belong to any existing customer, vendor or admin account.
            </p>
          @endif
        </div>
      </div>
    </section>

    {{-- ------------------------------------------------ shop & location --}}
    <section class="db-panel" style="margin-bottom:16px;">
      <div class="db-panel-head">
        <h2>Shop / Hub Details</h2>
        <span class="pill muted">Public profile</span>
      </div>
      <div class="db-panel-body">
        <div class="crm-form-grid three">
          <label class="crm-field" style="grid-column:span 2;">
            <span>Shop / hub name *</span>
            <input class="input" type="text" name="shop_name" required maxlength="150" value="{{ old('shop_name', $vendor->shop_name) }}" placeholder="e.g. Universe Hub — Uttara">
          </label>
          <label class="crm-field">
            <span>Trade license no.</span>
            <input class="input" type="text" name="trade_license_no" maxlength="80" value="{{ old('trade_license_no', $vendor->trade_license_no) }}" placeholder="TRAD/DNCC/…">
          </label>
          <label class="crm-field">
            <span>Division *</span>
            <input class="input" type="text" name="division" required maxlength="60" list="mrc-divisions" value="{{ old('division', $vendor->division) }}" placeholder="Dhaka">
          </label>
          <label class="crm-field">
            <span>City / District *</span>
            <input class="input" type="text" name="city" required maxlength="80" value="{{ old('city', $vendor->city) }}" placeholder="e.g. Dhaka">
          </label>
          <label class="crm-field">
            <span>Area / Thana</span>
            <input class="input" type="text" name="area" maxlength="100" value="{{ old('area', $vendor->area) }}" placeholder="e.g. Uttara">
          </label>
          <label class="crm-field" style="grid-column:span 2;">
            <span>Street address</span>
            <input class="input" type="text" name="address" maxlength="250" value="{{ old('address', $vendor->address) }}" placeholder="House, road, block…">
          </label>
          <label class="crm-field">
            <span>Commission percent <span class="crm-sub" style="display:inline;">(blank = platform default {{ rtrim(rtrim(number_format($defaultCommission, 2, '.', ''), '0'), '.') }}%)</span></span>
            <input class="input" type="number" name="commission_percent" min="0" max="60" step="0.01" value="{{ old('commission_percent', $vendor->commission_percent) }}" placeholder="{{ rtrim(rtrim(number_format($defaultCommission, 2, '.', ''), '0'), '.') }}">
          </label>
        </div>
        <datalist id="mrc-divisions">
          <option value="Dhaka"></option><option value="Chattogram"></option><option value="Rajshahi"></option>
          <option value="Khulna"></option><option value="Barishal"></option><option value="Sylhet"></option>
          <option value="Rangpur"></option><option value="Mymensingh"></option>
        </datalist>
        <p class="crm-hint" style="margin-top:10px;">The commission rate is applied to every new order this hub fulfills (order total − commission = the amount credited to the merchant's wallet on delivery).</p>
      </div>
    </section>

    {{-- ------------------------------------------------ payout account --}}
    <section class="db-panel" style="margin-bottom:16px;">
      <div class="db-panel-head">
        <h2>Payout Account <span class="crm-sub" style="display:inline;font-weight:500;">(optional — where payouts are sent)</span></h2>
      </div>
      <div class="db-panel-body">
        <div class="crm-form-grid three">
          <label class="crm-field">
            <span>Bank account name</span>
            <input class="input" type="text" name="bank_account_name" maxlength="120" value="{{ old('bank_account_name', $vendor->bank_account_name) }}" placeholder="Account holder name">
          </label>
          <label class="crm-field">
            <span>Bank account number</span>
            <input class="input" type="text" name="bank_account_number" maxlength="60" value="{{ old('bank_account_number', $vendor->bank_account_number) }}" placeholder="e.g. 0123456789012">
          </label>
          <label class="crm-field">
            <span>Bank name</span>
            <input class="input" type="text" name="bank_name" maxlength="120" value="{{ old('bank_name', $vendor->bank_name) }}" placeholder="e.g. Dutch-Bangla Bank">
          </label>
          <label class="crm-field">
            <span>Bank branch</span>
            <input class="input" type="text" name="bank_branch" maxlength="120" value="{{ old('bank_branch', $vendor->bank_branch) }}" placeholder="e.g. Dhanmondi Branch">
          </label>
          <label class="crm-field">
            <span>Routing number</span>
            <input class="input" type="text" name="bank_routing_no" maxlength="30" value="{{ old('bank_routing_no', $vendor->bank_routing_no) }}" placeholder="9-digit routing no.">
          </label>
          <label class="crm-field">
            <span>bKash / mobile wallet number</span>
            <input class="input" type="text" name="mobile_wallet_number" maxlength="30" value="{{ old('mobile_wallet_number', $vendor->mobile_wallet_number) }}" placeholder="01XXXXXXXXX">
          </label>
        </div>
      </div>
    </section>

    {{-- ------------------------------------------------ status & note --}}
    <section class="db-panel" style="margin-bottom:16px;">
      <div class="db-panel-head">
        <h2>Verification &amp; Note</h2>
        <span class="pill {{ $vendor->statusPill() }}">{{ $vendor->exists ? $vendor->statusLabel() : 'New merchant' }}</span>
      </div>
      <div class="db-panel-body">
        <div class="crm-form-grid">
          <label class="crm-field">
            <span>Verification status *</span>
            @php
              $currentStatus = old('status', $vendor->status ?? 'approved');
              $options = $mode === 'create'
                  ? array_intersect_key($statuses, array_flip(['pending', 'under_review', 'approved']))
                  : $statuses;
            @endphp
            <select class="select" name="status" required>
              @foreach ($options as $key => $label)
                <option value="{{ $key }}" @selected($currentStatus === $key)>{{ $label }}</option>
              @endforeach
            </select>
          </label>
          <label class="crm-field">
            <span>Rejection reason <span class="crm-sub" style="display:inline;">(only used when the status is Rejected)</span></span>
            <input class="input" type="text" name="rejection_reason" maxlength="500" value="{{ old('rejection_reason', $vendor->rejection_reason) }}" placeholder="e.g. Trade license expired">
          </label>
        </div>
        <p class="crm-hint" style="margin-top:10px;">
          <b>Approved</b> marks the documents verified and opens the hub for selling. <b>Pending / Under review</b> sends the merchant to the verification screen. <b>Suspended</b> hides the hub from new orders. <b>Rejected</b> shows the rejection reason to the merchant. To refuse sign-in entirely, edit the profile and use <b>Block Account</b>.
        </p>
        <div class="crm-field" style="margin-top:14px;">
          <span>Internal note <span class="crm-sub" style="display:inline;">(admin only — never shown to the merchant)</span></span>
          <textarea class="input" name="admin_note" rows="3" maxlength="1000" placeholder="e.g. Signed agreement on file · pays commission monthly · contact via WhatsApp">{{ old('admin_note', $vendor->admin_note) }}</textarea>
        </div>
      </div>
    </section>

    <div class="crm-actions" style="margin-bottom:24px;">
      <button class="btn btn-orange" type="submit">{{ $mode === 'edit' ? 'Save Changes' : 'Create Merchant' }}</button>
      <a class="btn btn-ghost" href="{{ $mode === 'edit' ? route('admin.merchants.show', $vendor) : route('admin.merchants') }}">Cancel</a>
      @if ($mode === 'edit' && $vendor->warehouse)
        <span class="crm-hint" style="margin-left:auto;align-self:center;">Hub warehouse: <b>{{ $vendor->warehouse->name }}</b> ({{ $vendor->warehouse->code }})</span>
      @endif
    </div>
  </form>
@endsection
