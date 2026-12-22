@extends('layouts.admin')
@section('title', ($role ? 'Edit Role — '.$role->name : 'New Role').' — Staff & Roles — Universe Tech Admin')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/staff.css') }}">
@endpush

@php
    $editing = $role !== null;
    $isSystem = $editing && $role->isSystem();
    $selectedIds = array_map('intval', (array) old('permissions', $selected ?? []));
    $totalPermissions = collect($groups)->sum(fn ($g) => $g['permissions']->count());
@endphp

@section('content')
  <a class="back-link" href="{{ route('admin.roles.index') }}">
    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M15 5l-7 7 7 7"/></svg>
    Back to Roles &amp; Permissions
  </a>

  <div class="db-page-head">
    <div>
      <h1>{{ $editing ? ($readonly ? 'View Role' : 'Edit Role').' — '.$role->name : 'New Role' }}</h1>
      <p>{{ $isSystem
          ? 'The built-in Super Admin role is a system role. It always holds every permission and cannot be modified or deleted.'
          : ($readonly
              ? 'Read-only view — your role can see roles but cannot change them. Ask a staff manager to edit permissions.'
              : 'Name the role, give it a key and tick the permissions it should have. Staff on this role can only open the screens those permissions allow.') }}</p>
    </div>
  </div>

  @if ($isSystem)
    <div class="stf-note info" style="margin-bottom:16px;">
      <b>System role — read only.</b> Super Admin always holds the complete permission catalog ({{ $totalPermissions }} permissions) and is protected from edits and deletion.
    </div>
  @elseif ($readonly)
    <div class="stf-note" style="margin-bottom:16px;">
      <b>Read-only.</b> You can view this role’s permissions but not change them — that needs the <code>staff.manage</code> permission.
    </div>
  @endif

  <form method="post" action="{{ $editing ? route('admin.roles.update', $role) : route('admin.roles.store') }}" id="role-form" autocomplete="off">
    @csrf

    <section class="db-panel" style="margin-bottom:16px;">
      <div class="db-panel-head"><h2>Role Details</h2></div>
      <div class="db-panel-body">
        <div class="stf-form">
          <div class="field">
            <label for="name">Role Name <span class="req">*</span></label>
            <input class="input" id="name" type="text" name="name" required maxlength="80" value="{{ old('name', $role?->name) }}" placeholder="e.g. Order Manager" @disabled($readonly)>
            <span class="hint">Shown in the staff list and in the header menu.</span>
          </div>
          <div class="field">
            <label for="key">Role Key <span class="req">*</span></label>
            <input class="input" id="key" type="text" name="key" required maxlength="40" value="{{ old('key', $role?->key) }}" placeholder="e.g. order_manager" pattern="[a-z][a-z0-9_]*" @disabled($readonly)>
            <span class="hint">Lowercase letters, numbers and underscores only, starting with a letter. The key is a stable identifier — changing it later is possible but not recommended.</span>
          </div>
        </div>
      </div>
    </section>

    <section class="db-panel" style="margin-bottom:16px;">
      <div class="db-panel-head">
        <h2>Permissions</h2>
        <span class="stf-num-txt"><b id="perm-count">{{ count($selectedIds) }}</b> of {{ $totalPermissions }} selected</span>
      </div>
      <div class="db-panel-body">
        @if (! $readonly)
          <div class="stf-perm-bar">
            <span class="stf-muted" style="font-size:12.5px;">Tick a group header to select or clear every permission in that group. A staff member with no permission can still open the Dashboard.</span>
            <div class="stf-link-btns">
              <button type="button" id="perm-all">Select all</button>
              <button type="button" id="perm-none">Clear all</button>
            </div>
          </div>
        @endif

        <div class="stf-perm-groups" id="perm-groups">
          @foreach ($groups as $groupKey => $group)
            @php
              $groupIds = $group['permissions']->pluck('id')->map(fn ($id) => (int) $id)->all();
              $groupChecked = count(array_intersect($groupIds, $selectedIds));
            @endphp
            <div class="stf-perm-group" data-group="{{ $groupKey }}">
              <div class="stf-perm-head">
                <label>
                  <input type="checkbox" class="stf-group-toggle" data-group="{{ $groupKey }}"
                         @checked($groupChecked === count($groupIds)) @disabled($readonly)>
                  <span>{{ $group['label'] }}</span>
                </label>
                <span class="stf-perm-count">{{ $groupChecked }}/{{ count($groupIds) }}</span>
              </div>
              <div class="stf-perm-body">
                @foreach ($group['permissions'] as $perm)
                  <label class="stf-perm-item">
                    <input type="checkbox" name="permissions[]" value="{{ $perm->id }}" class="stf-perm-cb"
                           data-group="{{ $groupKey }}" @checked(in_array((int) $perm->id, $selectedIds, true)) @disabled($readonly)>
                    <span>
                      <b>{{ $perm->name }}</b>
                      <code>{{ $perm->key }}</code>
                    </span>
                  </label>
                @endforeach
              </div>
            </div>
          @endforeach
        </div>
      </div>
    </section>

    @if (! $readonly)
      <div class="stf-form-foot">
        <button class="btn btn-orange" type="submit">{{ $editing ? 'Save Role' : 'Create Role' }}</button>
        <a class="btn btn-ghost" href="{{ route('admin.roles.index') }}">Cancel</a>
      </div>
    @else
      <div class="stf-form-foot">
        <a class="btn btn-ghost" href="{{ route('admin.roles.index') }}">← Back to Roles</a>
      </div>
    @endif
  </form>
@endsection

@push('scripts')
<script>
(function () {
  var groups = document.getElementById('perm-groups');
  if (!groups) return;

  var countEl = document.getElementById('perm-count');
  var checkedOf = function (groupKey) {
    return groups.querySelectorAll('.stf-perm-cb[data-group="' + groupKey + '"]:checked').length;
  };
  var totalOf = function (groupKey) {
    return groups.querySelectorAll('.stf-perm-cb[data-group="' + groupKey + '"]').length;
  };

  function refresh() {
    var all = groups.querySelectorAll('.stf-perm-cb');
    var checked = groups.querySelectorAll('.stf-perm-cb:checked').length;
    if (countEl) countEl.textContent = String(checked);

    groups.querySelectorAll('.stf-perm-group').forEach(function (box) {
      var key = box.getAttribute('data-group');
      var toggle = box.querySelector('.stf-group-toggle');
      var badge = box.querySelector('.stf-perm-count');
      var n = checkedOf(key), t = totalOf(key);
      if (badge) badge.textContent = n + '/' + t;
      if (toggle) {
        toggle.checked = t > 0 && n === t;
        toggle.indeterminate = n > 0 && n < t;
      }
    });
  }

  groups.addEventListener('change', function (e) {
    var el = e.target;
    if (el.classList.contains('stf-group-toggle')) {
      var key = el.getAttribute('data-group');
      groups.querySelectorAll('.stf-perm-cb[data-group="' + key + '"]').forEach(function (cb) {
        cb.checked = el.checked;
      });
    }
    refresh();
  });

  var allBtn = document.getElementById('perm-all');
  var noneBtn = document.getElementById('perm-none');
  if (allBtn) allBtn.addEventListener('click', function () {
    groups.querySelectorAll('.stf-perm-cb').forEach(function (cb) { cb.checked = true; });
    refresh();
  });
  if (noneBtn) noneBtn.addEventListener('click', function () {
    groups.querySelectorAll('.stf-perm-cb').forEach(function (cb) { cb.checked = false; });
    refresh();
  });

  refresh();
})();
</script>
@endpush
