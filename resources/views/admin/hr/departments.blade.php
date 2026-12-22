@extends('layouts.admin')
@section('title', 'Departments & Designations — HR — Universe Tech Admin')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/hr.css') }}">
@endpush

@section('content')
  <div class="db-page-head">
    <div>
      <h1>Departments &amp; Designations</h1>
      <p>{{ $departments->count() }} {{ \Illuminate\Support\Str::plural('department', $departments->count()) }} · {{ $designations->count() }} {{ \Illuminate\Support\Str::plural('designation', $designations->count()) }} — the org structure used by employees, attendance and payroll.</p>
    </div>
    <div class="hr-actions">
      <a class="btn btn-ghost btn-sm" href="{{ route('admin.hr.employees') }}">Employees</a>
      <a class="btn btn-ghost btn-sm" href="{{ route('admin.hr.employees.create') }}">+ Add Employee</a>
    </div>
  </div>

  <div class="hr-grid" style="grid-template-columns:1fr 1fr;">
    {{-- ==================== Departments ==================== --}}
    <section class="db-panel">
      <div class="db-panel-head">
        <h2>Departments</h2>
        <span class="pill muted">{{ $departments->count() }}</span>
      </div>
      <div class="db-table-wrap">
        <table class="db-table">
          <thead>
            <tr><th>Department</th><th>Code</th><th class="hr-num">Designations</th><th class="hr-num">Employees</th><th>Status</th><th></th></tr>
          </thead>
          <tbody>
            @forelse ($departments as $dept)
              <tr class="{{ $dept->is_active ? '' : 'hr-dim' }}">
                <td>
                  <b>{{ $dept->name }}</b>
                  @if ($dept->description)<span class="hr-sub">{{ $dept->description }}</span>@endif
                </td>
                <td><span class="hr-mono">{{ $dept->code }}</span></td>
                <td class="hr-num">{{ $dept->designations_count }}</td>
                <td class="hr-num">{{ $dept->employees_count }}</td>
                <td><span class="pill {{ $dept->is_active ? 'success' : 'muted' }}">{{ $dept->is_active ? 'Active' : 'Inactive' }}</span></td>
                <td>
                  <div class="hr-actions">
                    <button class="btn btn-ghost btn-sm" type="button" data-edit-toggle="dept-{{ $dept->id }}">Edit</button>
                    <form method="post" action="{{ route('admin.hr.departments.toggle', $dept) }}" style="display:inline;">
                      @csrf
                      <button class="btn btn-ghost btn-sm" type="submit">{{ $dept->is_active ? 'Deactivate' : 'Activate' }}</button>
                    </form>
                  </div>
                </td>
              </tr>
              <tr class="hr-edit-row" id="dept-{{ $dept->id }}">
                <td colspan="6">
                  <form method="post" action="{{ route('admin.hr.departments.update', $dept) }}">
                    @csrf
                    <label>Name *<input class="input" type="text" name="name" required maxlength="120" value="{{ $dept->name }}"></label>
                    <label>Code *<input class="input hr-mono" type="text" name="code" required maxlength="20" value="{{ $dept->code }}" style="width:110px;"></label>
                    <label style="flex:1;min-width:160px;">Description<input class="input" type="text" name="description" maxlength="500" value="{{ $dept->description }}"></label>
                    <button class="btn btn-orange btn-sm" type="submit">Save</button>
                  </form>
                </td>
              </tr>
            @empty
              <tr><td colspan="6" class="hr-empty">No departments yet — add the first one below.</td></tr>
            @endforelse
          </tbody>
        </table>
      </div>
      <div class="db-panel-body" style="border-top:1px solid #eef1f5;">
        <b style="display:block;font-size:12px;letter-spacing:.4px;text-transform:uppercase;color:#7b8490;margin-bottom:8px;">Add Department</b>
        <form method="post" action="{{ route('admin.hr.departments.store') }}" class="hr-inline-form">
          @csrf
          <label>Name *<input class="input" type="text" name="name" required maxlength="120" placeholder="e.g. Sales" value="{{ old('name') }}"></label>
          <label>Code *<input class="input hr-mono" type="text" name="code" required maxlength="20" placeholder="SALES" value="{{ old('code') }}" style="width:120px;text-transform:uppercase;"></label>
          <label style="flex:1;min-width:150px;">Description<input class="input" type="text" name="description" maxlength="500" placeholder="Optional"></label>
          <button class="btn btn-orange btn-sm" type="submit">+ Add</button>
        </form>
      </div>
    </section>

    {{-- ==================== Designations ==================== --}}
    <section class="db-panel">
      <div class="db-panel-head">
        <h2>Designations</h2>
        <span class="pill muted">{{ $designations->count() }}</span>
      </div>
      <div class="db-table-wrap">
        <table class="db-table">
          <thead>
            <tr><th>Designation</th><th>Department</th><th class="hr-num">Employees</th><th>Status</th><th></th></tr>
          </thead>
          <tbody>
            @forelse ($designations as $desig)
              <tr class="{{ $desig->is_active ? '' : 'hr-dim' }}">
                <td><b>{{ $desig->name }}</b></td>
                <td>{{ $desig->department?->name ?? '—' }}</td>
                <td class="hr-num">{{ $desig->employees_count }}</td>
                <td><span class="pill {{ $desig->is_active ? 'success' : 'muted' }}">{{ $desig->is_active ? 'Active' : 'Inactive' }}</span></td>
                <td>
                  <div class="hr-actions">
                    <button class="btn btn-ghost btn-sm" type="button" data-edit-toggle="desig-{{ $desig->id }}">Edit</button>
                    <form method="post" action="{{ route('admin.hr.designations.toggle', $desig) }}" style="display:inline;">
                      @csrf
                      <button class="btn btn-ghost btn-sm" type="submit">{{ $desig->is_active ? 'Deactivate' : 'Activate' }}</button>
                    </form>
                  </div>
                </td>
              </tr>
              <tr class="hr-edit-row" id="desig-{{ $desig->id }}">
                <td colspan="5">
                  <form method="post" action="{{ route('admin.hr.designations.update', $desig) }}">
                    @csrf
                    <label>Name *<input class="input" type="text" name="name" required maxlength="120" value="{{ $desig->name }}"></label>
                    <label>Department
                      <select class="select" name="department_id">
                        <option value="">— None —</option>
                        @foreach ($departments as $dept)
                          <option value="{{ $dept->id }}" @selected($desig->department_id === $dept->id)>{{ $dept->name }}</option>
                        @endforeach
                      </select>
                    </label>
                    <button class="btn btn-orange btn-sm" type="submit">Save</button>
                  </form>
                </td>
              </tr>
            @empty
              <tr><td colspan="5" class="hr-empty">No designations yet — add the first one below.</td></tr>
            @endforelse
          </tbody>
        </table>
      </div>
      <div class="db-panel-body" style="border-top:1px solid #eef1f5;">
        <b style="display:block;font-size:12px;letter-spacing:.4px;text-transform:uppercase;color:#7b8490;margin-bottom:8px;">Add Designation</b>
        <form method="post" action="{{ route('admin.hr.designations.store') }}" class="hr-inline-form">
          @csrf
          <label>Name *<input class="input" type="text" name="name" required maxlength="120" placeholder="e.g. Sales Executive"></label>
          <label style="flex:1;min-width:160px;">Department
            <select class="select" name="department_id">
              <option value="">— None —</option>
              @foreach ($departments as $dept)
                <option value="{{ $dept->id }}">{{ $dept->name }}</option>
              @endforeach
            </select>
          </label>
          <button class="btn btn-orange btn-sm" type="submit">+ Add</button>
        </form>
      </div>
    </section>
  </div>
@endsection

@push('scripts')
<script>
  document.querySelectorAll('[data-edit-toggle]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var row = document.getElementById(btn.getAttribute('data-edit-toggle'));
      if (row) row.classList.toggle('open');
    });
  });
</script>
@endpush
