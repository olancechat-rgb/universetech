@extends('layouts.admin')
@section('title', ($staffUser ? 'Edit Staff — '.$staffUser->name : 'Add Staff Member').' — Staff & Roles — Universe Tech Admin')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/staff.css') }}">
@endpush

@php
    $editing = $staffUser !== null;
    $currentRoleId = (int) old('role_id', $staffUser?->role_id ?? $roles->first()?->id ?? 0);
    $mode = old('password_mode', 'generate');
    $activeChecked = $editing ? (bool) old('is_active', $staffUser->is_active) : (bool) old('is_active', true);
@endphp

@section('content')
  <a class="back-link" href="{{ route('admin.staff.index') }}">
    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M15 5l-7 7 7 7"/></svg>
    Back to Staff Members
  </a>

  <div class="db-page-head">
    <div>
      <h1>{{ $editing ? 'Edit Staff Member' : 'Add Staff Member' }}</h1>
      <p>{{ $editing
          ? 'Update '.$staffUser->name.'’s details, role or status.'
          : 'Create an admin console account. The new staff member signs in at /admin with two-factor verification.' }}</p>
    </div>
  </div>

  <form method="post" action="{{ $editing ? route('admin.staff.update', $staffUser) : route('admin.staff.store') }}" id="staff-form" autocomplete="off">
    @csrf

    <section class="db-panel" style="margin-bottom:16px;">
      <div class="db-panel-head"><h2>Account Details</h2></div>
      <div class="db-panel-body">
        <div class="stf-form">
          <div class="field">
            <label for="name">Full Name <span class="req">*</span></label>
            <input class="input" id="name" type="text" name="name" required maxlength="120" value="{{ old('name', $staffUser?->name) }}" placeholder="e.g. Nusrat Jahan">
          </div>
          <div class="field">
            <label for="email">Email Address <span class="req">*</span></label>
            <input class="input" id="email" type="email" name="email" required maxlength="190" value="{{ old('email', $staffUser?->email) }}" placeholder="name@universetech.com">
            <span class="hint">Used to sign in and to receive the one-time login code.</span>
          </div>
          <div class="field">
            <label for="phone">Phone <span class="stf-muted">(optional)</span></label>
            <input class="input" id="phone" type="text" name="phone" maxlength="30" value="{{ old('phone', $staffUser?->phone) }}" placeholder="01XXXXXXXXX">
            <span class="hint">Needed only for SMS verification codes.</span>
          </div>
          <div class="field">
            <label for="role_id">Role <span class="req">*</span></label>
            @if ($editing && $isSelf)
              <select class="select" id="role_id" disabled>
                @foreach ($roles as $role)
                  <option value="{{ $role->id }}" @selected($currentRoleId === (int) $role->id)>{{ $role->name }}</option>
                @endforeach
              </select>
              <input type="hidden" name="role_id" value="{{ $currentRoleId }}">
              <span class="hint">You cannot change your own role — ask another Super Admin.</span>
            @else
              <select class="select" id="role_id" name="role_id" required>
                @foreach ($roles as $role)
                  <option value="{{ $role->id }}" @selected($currentRoleId === (int) $role->id)>{{ $role->name }} ({{ $role->permissions_count ?? $role->permissions()->count() }} permissions)</option>
                @endforeach
              </select>
              <span class="hint">Permissions come from the role — manage them under <a href="{{ route('admin.roles.index') }}">Roles &amp; Permissions</a>.</span>
            @endif
          </div>

          <div class="field full">
            <input type="hidden" name="is_active" value="0">
            <label class="stf-check" for="is_active">
              <input type="checkbox" id="is_active" name="is_active" value="1" @checked($activeChecked)>
              Active — this staff member can sign in to the admin console
            </label>
            @if ($editing && $isSelf)
              <div class="stf-note info">This is your own account. You cannot deactivate yourself, change your own role or delete yourself.</div>
            @endif
          </div>
        </div>
      </div>
    </section>

    <section class="db-panel" style="margin-bottom:16px;">
      <div class="db-panel-head">
        <h2>{{ $editing ? 'Change Password (optional)' : 'Password' }}</h2>
      </div>
      <div class="db-panel-body">
        @if (! $editing)
          <div class="stf-section-title">How should the first password be set?</div>
          <label class="stf-radio {{ $mode === 'generate' ? 'is-on' : '' }}" for="pm-generate">
            <input type="radio" id="pm-generate" name="password_mode" value="generate" @checked($mode === 'generate')>
            <span>
              <b>Generate a secure random password</b>
              <small>A 12-character password is created and shown once after saving — copy it and share it with the staff member.</small>
            </span>
          </label>
          <label class="stf-radio {{ $mode === 'own' ? 'is-on' : '' }}" for="pm-own">
            <input type="radio" id="pm-own" name="password_mode" value="own" @checked($mode === 'own')>
            <span>
              <b>Set a password myself</b>
              <small>Type the password and its confirmation below (minimum 8 characters).</small>
            </span>
          </label>

          <div class="stf-own-fields {{ $mode === 'own' ? '' : 'is-hidden' }}" id="own-fields">
            <div class="field">
              <label for="password">Password <span class="req">*</span></label>
              <input class="input" id="password" type="password" name="password" minlength="8" autocomplete="new-password" {{ $mode === 'own' ? '' : 'disabled' }}>
            </div>
            <div class="field">
              <label for="password_confirmation">Confirm Password <span class="req">*</span></label>
              <input class="input" id="password_confirmation" type="password" name="password_confirmation" minlength="8" autocomplete="new-password" {{ $mode === 'own' ? '' : 'disabled' }}>
            </div>
          </div>
        @else
          <div class="stf-form">
            <div class="field">
              <label for="password">New Password <span class="stf-muted">(optional)</span></label>
              <input class="input" id="password" type="password" name="password" minlength="8" autocomplete="new-password" placeholder="Leave blank to keep the current password">
            </div>
            <div class="field">
              <label for="password_confirmation">Confirm New Password</label>
              <input class="input" id="password_confirmation" type="password" name="password_confirmation" minlength="8" autocomplete="new-password" placeholder="Repeat the new password">
            </div>
          </div>
          <div class="stf-note" style="margin-top:12px;">
            Leave both fields blank to keep {{ $staffUser->name }}’s current password. To issue a fresh random password instantly, use <b>Reset Password</b> on the staff list — the new password is shown once.
          </div>
        @endif
      </div>
    </section>

    <div class="stf-form-foot">
      <button class="btn btn-orange" type="submit">{{ $editing ? 'Save Staff Member' : 'Create Staff Member' }}</button>
      <a class="btn btn-ghost" href="{{ route('admin.staff.index') }}">Cancel</a>
    </div>
  </form>
@endsection

@push('scripts')
<script>
(function () {
  var own = document.getElementById('own-fields');
  if (!own) return;
  var radios = document.querySelectorAll('input[name="password_mode"]');
  var pwd = document.getElementById('password');
  var pwd2 = document.getElementById('password_confirmation');

  function sync() {
    var selected = document.querySelector('input[name="password_mode"]:checked');
    var isOwn = selected && selected.value === 'own';
    own.classList.toggle('is-hidden', !isOwn);
    [pwd, pwd2].forEach(function (el) {
      if (el) { el.disabled = !isOwn; el.required = isOwn; }
    });
    document.querySelectorAll('.stf-radio').forEach(function (label) {
      var input = label.querySelector('input[type="radio"]');
      label.classList.toggle('is-on', !!(input && input.checked));
    });
  }

  radios.forEach(function (r) { r.addEventListener('change', sync); });
  sync();
})();
</script>
@endpush
