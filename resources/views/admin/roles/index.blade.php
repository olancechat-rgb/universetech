@extends('layouts.admin')
@section('title', 'Roles & Permissions — Staff & Roles — Universe Tech Admin')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/staff.css') }}">
@endpush

@php
    $canManage = (bool) auth('admin')->user()?->role?->hasPermission('staff.manage');
    $groupLabels = \App\Http\Controllers\Admin\RoleController::GROUP_LABELS;
@endphp

@section('content')
  <div class="db-page-head">
    <div>
      <h1>Roles &amp; Permissions</h1>
      <p>Admin roles decide what a staff member can open in the console. Every staff account has one admin role; the built-in <b>Super Admin</b> role always holds every permission.</p>
    </div>
    <div class="stf-actions">
      <a class="btn btn-ghost btn-sm" href="{{ route('admin.staff.index') }}">Staff Members</a>
      @if ($canManage)
        <a class="btn btn-orange btn-sm" href="{{ route('admin.roles.create') }}">+ New Role</a>
      @endif
    </div>
  </div>

  <div class="stf-cards">
    <div class="stf-card">
      <span class="k">Admin Roles</span>
      <span class="v">{{ number_format($stats['roles']) }}</span>
      <span class="s">Can sign in to /admin</span>
    </div>
    <div class="stf-card">
      <span class="k">Custom Roles</span>
      <span class="v green">{{ number_format($stats['custom']) }}</span>
      <span class="s">Created by you</span>
    </div>
    <div class="stf-card">
      <span class="k">Staff Accounts</span>
      <span class="v">{{ number_format($stats['staff']) }}</span>
      <span class="s">Across all admin roles</span>
    </div>
    <div class="stf-card">
      <span class="k">Permissions</span>
      <span class="v">{{ number_format($stats['permissions']) }}</span>
      <span class="s">{{ $groupCounts->count() }} groups</span>
    </div>
  </div>

  <section class="db-panel">
    <div class="db-panel-head">
      <h2>Admin Role List</h2>
      <span class="stf-muted" style="font-size:12px;">A role that is still assigned to staff cannot be deleted</span>
    </div>
    <div class="db-table-wrap">
      <table class="db-table" id="roles-table">
        <thead>
          <tr>
            <th>Role</th>
            <th>Permissions</th>
            <th class="stf-num">Staff</th>
            <th class="stf-num">Added</th>
            <th style="text-align:right;">Actions</th>
          </tr>
        </thead>
        <tbody>
          @forelse ($roles as $role)
            @php
              $isSystem = $role->isSystem();
              $deletable = $canManage && ! $isSystem && (int) $role->users_count === 0;
            @endphp
            <tr data-role-id="{{ $role->id }}" data-role-key="{{ $role->key }}">
              <td class="stf-role-cell">
                <b>{{ $role->name }} @if ($isSystem)<span class="pill info" style="font-size:10px;padding:1px 6px;margin-left:4px;">System</span>@endif</b>
                <small><span class="stf-key">{{ $role->key }}</span></small>
              </td>
              <td style="white-space:normal;min-width:260px;">
                <b style="font-size:12.5px;">{{ $role->permissions_count }} {{ \Illuminate\Support\Str::plural('permission', $role->permissions_count) }}</b>
                <div style="margin-top:4px;">
                  @foreach ($role->permissions->groupBy('group') as $group => $perms)
                    <span class="stf-chip">{{ $groupLabels[$group] ?? ucfirst($group) }} · {{ $perms->count() }}</span>
                  @endforeach
                  @if ($role->permissions_count === 0)
                    <span class="stf-muted" style="font-size:12px;">No permissions — this role can only open the dashboard.</span>
                  @endif
                </div>
              </td>
              <td class="stf-num">
                @if ((int) $role->users_count > 0)
                  <a href="{{ route('admin.staff.index', ['role' => $role->id]) }}"><b>{{ $role->users_count }}</b></a>
                @else
                  <span class="stf-muted">0</span>
                @endif
              </td>
              <td class="stf-num stf-muted">{{ $role->created_at?->format('d M Y') ?? '—' }}</td>
              <td>
                <div class="stf-row-actions">
                  <a class="btn btn-ghost btn-sm" href="{{ route('admin.roles.edit', $role) }}">{{ $isSystem || ! $canManage ? 'View' : 'Edit' }}</a>
                  @if ($canManage)
                    @if ($isSystem)
                      <button class="btn btn-ghost btn-sm stf-off" type="button" disabled title="System role — always has every permission">Protected</button>
                    @elseif ($deletable)
                      <form method="post" action="{{ route('admin.roles.destroy', $role) }}"
                            onsubmit="return confirm('Delete this role? This cannot be undone.');">
                        @csrf
                        @method('DELETE')
                        <button class="btn btn-ghost btn-sm stf-danger" type="submit">Delete</button>
                      </form>
                    @else
                      <button class="btn btn-ghost btn-sm stf-off" type="button" disabled title="Assigned to {{ $role->users_count }} staff member(s) — move them first">In use</button>
                    @endif
                  @endif
                </div>
              </td>
            </tr>
          @empty
            <tr><td colspan="5" class="stf-muted" style="text-align:center;padding:30px 12px;">No admin roles yet.</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </section>

  <p class="stf-muted" style="font-size:12px;margin-top:12px;">
    Every permission key in the catalog: {{ $permissions->pluck('key')->implode(', ') }}.
  </p>
@endsection
