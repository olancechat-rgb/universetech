@extends('layouts.admin')
@section('title', 'Staff Members — Staff & Roles — Universe Tech Admin')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/staff.css') }}">
@endpush

@php
    $me = auth('admin')->id();
    $canManage = (bool) auth('admin')->user()?->role?->hasPermission('staff.manage');
@endphp

@section('content')
  <div class="db-page-head">
    <div>
      <h1>Staff Members</h1>
      <p>Admin console accounts — {{ number_format($stats['total']) }} {{ \Illuminate\Support\Str::plural('person', $stats['total']) }} with an admin role. Staff sign in at <code>/admin</code> with two-factor verification; their role's permissions decide what they can open.</p>
    </div>
    <div class="stf-actions">
      <a class="btn btn-ghost btn-sm" href="{{ route('admin.roles.index') }}">Roles &amp; Permissions</a>
      @if ($canManage)
        <a class="btn btn-orange btn-sm" href="{{ route('admin.staff.create') }}">+ Add Staff</a>
      @endif
    </div>
  </div>

  @if (session('generated_password'))
    @php $gp = session('generated_password'); @endphp
    <div class="stf-pwd" id="generated-password">
      <b>{{ ! empty($gp['reset']) ? 'New password generated' : 'Staff account created — generated password' }}</b>
      <p>Share this with <b>{{ $gp['name'] }}</b> ({{ $gp['email'] }}) through a secure channel. It is shown only once and cannot be recovered — only reset again.</p>
      <div class="stf-pwd-row">
        <span>Email</span>
        <code>{{ $gp['email'] }}</code>
        <span>Password</span>
        <code id="gp-password">{{ $gp['password'] }}</code>
        <button class="btn btn-ghost btn-sm" type="button" id="gp-copy"
          onclick="navigator.clipboard && navigator.clipboard.writeText('{{ $gp['password'] }}'); this.textContent='Copied ✓';">Copy password</button>
      </div>
    </div>
  @endif

  <div class="stf-cards">
    <div class="stf-card">
      <span class="k">Total Staff</span>
      <span class="v">{{ number_format($stats['total']) }}</span>
      <span class="s">Admin console accounts</span>
    </div>
    <div class="stf-card">
      <span class="k">Active</span>
      <span class="v green">{{ number_format($stats['active']) }}</span>
      <span class="s">Can sign in</span>
    </div>
    <div class="stf-card">
      <span class="k">Inactive</span>
      <span class="v red">{{ number_format($stats['inactive']) }}</span>
      <span class="s">Sign-in blocked</span>
    </div>
    <div class="stf-card">
      <span class="k">Admin Roles</span>
      <span class="v">{{ number_format($stats['roles']) }}</span>
      <span class="s">Permission groups</span>
    </div>
  </div>

  <section class="db-panel">
    <form class="filter-row" method="get" action="{{ route('admin.staff.index') }}" style="flex-wrap:wrap;">
      <input class="input" type="search" name="q" value="{{ $q }}" placeholder="Search name, email or phone…" style="max-width:280px;">
      <select class="select" name="role" style="max-width:200px;">
        <option value="">Any role</option>
        @foreach ($roles as $role)
          <option value="{{ $role->id }}" @selected($roleId === (int) $role->id)>{{ $role->name }}</option>
        @endforeach
      </select>
      <select class="select" name="status" style="max-width:160px;">
        <option value="">Any status</option>
        <option value="1" @selected($status === '1')>Active</option>
        <option value="0" @selected($status === '0')>Inactive</option>
      </select>
      <button class="btn btn-sm" type="submit">Apply</button>
      @if ($q !== '' || $roleId > 0 || $status !== '')
        <a class="btn btn-ghost btn-sm" href="{{ route('admin.staff.index') }}">Reset</a>
      @endif
    </form>

    <div class="db-table-wrap">
      <table class="db-table" id="staff-table">
        <thead>
          <tr>
            <th>Staff Member</th>
            <th>Role</th>
            <th>Status</th>
            <th>Added</th>
            <th style="text-align:right;">Actions</th>
          </tr>
        </thead>
        <tbody>
          @forelse ($staff as $person)
            @php $isSelf = (int) $person->id === (int) $me; @endphp
            <tr class="{{ $person->is_active ? '' : 'stf-dim' }}" data-staff-id="{{ $person->id }}">
              <td>
                <div class="stf-cell">
                  <span class="stf-avatar {{ $person->is_active ? '' : 'muted' }}">{{ $person->initials() }}</span>
                  <div>
                    <b>{{ $person->name }} @if ($isSelf)<span class="stf-self-tag">You</span>@endif</b>
                    <small>{{ $person->email }}@if ($person->phone) · {{ $person->phone }}@endif</small>
                  </div>
                </div>
              </td>
              <td class="stf-role-cell">
                <b>{{ $person->role?->name ?? '—' }}</b>
                <small><span class="stf-key">{{ $person->role?->key }}</span></small>
              </td>
              <td>
                <span class="pill {{ $person->is_active ? 'success' : 'muted' }}">{{ $person->is_active ? 'Active' : 'Inactive' }}</span>
              </td>
              <td class="stf-muted">{{ $person->created_at?->format('d M Y') ?? '—' }}</td>
              <td>
                @if ($canManage)
                  <div class="stf-row-actions">
                    <a class="btn btn-ghost btn-sm" href="{{ route('admin.staff.edit', $person) }}">Edit</a>

                    @if ($isSelf)
                      <button class="btn btn-ghost btn-sm stf-off" type="button" disabled title="You cannot disable your own account">Deactivate</button>
                      <button class="btn btn-ghost btn-sm stf-off" type="button" disabled title="You cannot delete your own account">Delete</button>
                    @else
                      <form method="post" action="{{ route('admin.staff.toggle', $person) }}">
                        @csrf
                        <button class="btn btn-ghost btn-sm" type="submit">{{ $person->is_active ? 'Deactivate' : 'Activate' }}</button>
                      </form>
                      <form method="post" action="{{ route('admin.staff.password', $person) }}"
                            onsubmit="return confirm('Generate a new random password for this staff member? Their current password will stop working immediately.');">
                        @csrf
                        <button class="btn btn-ghost btn-sm" type="submit">Reset Password</button>
                      </form>
                      <form method="post" action="{{ route('admin.staff.destroy', $person) }}"
                            onsubmit="return confirm('Delete this staff member? Their admin access is removed immediately and this cannot be undone.');">
                        @csrf
                        @method('DELETE')
                        <button class="btn btn-ghost btn-sm stf-danger" type="submit">Delete</button>
                      </form>
                    @endif
                  </div>
                @else
                  <span class="stf-muted" style="font-size:12px;">View only</span>
                @endif
              </td>
            </tr>
          @empty
            <tr>
              <td colspan="5">
                <div class="stf-muted" style="text-align:center;padding:30px 12px;">
                  No staff members match these filters.
                  @if ($q !== '' || $roleId > 0 || $status !== '')
                    <a href="{{ route('admin.staff.index') }}">Clear filters</a>
                  @endif
                </div>
              </td>
            </tr>
          @endforelse
        </tbody>
      </table>
    </div>

    @include('partials.pagination', ['paginator' => $staff, 'noun' => 'staff'])
  </section>

  <p class="stf-muted" style="font-size:12px;margin-top:12px;">
    Protected rules: you cannot change your own role, disable or delete your own account, and the last Super Admin (or last active Super Admin) can never be removed or disabled.
  </p>
@endsection
