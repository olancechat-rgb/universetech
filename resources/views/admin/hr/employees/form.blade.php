@extends('layouts.admin')
@section('title', ($employee->exists ? 'Edit '.$employee->name : 'Add Employee').' — HR — Universe Tech Admin')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/hr.css') }}">
@endpush

@php
  $selected = array_map('intval', (array) old('components', $selectedComponents));
@endphp

@section('content')
  <a class="back-link" href="{{ $employee->exists ? route('admin.hr.employees.show', $employee) : route('admin.hr.employees') }}">
    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M15 5l-7 7 7 7"/></svg>
    {{ $employee->exists ? 'Back to '.$employee->name : 'Back to Employees' }}
  </a>

  <div class="db-page-head">
    <div>
      <h1>{{ $employee->exists ? 'Edit Employee' : 'Add Employee' }}</h1>
      <p>
        @if ($employee->exists)
          {{ $employee->employee_code }} — {{ $employee->name }} · joined {{ $employee->joining_date?->format('d M Y') }}
        @else
          New HR record — employee code <b class="hr-mono">{{ $nextCode }}</b> will be assigned on save
        @endif
      </p>
    </div>
  </div>

  <form method="post" enctype="multipart/form-data"
        action="{{ $employee->exists ? route('admin.hr.employees.update', $employee) : route('admin.hr.employees.store') }}">
    @csrf
    <div class="hr-grid">
      <div class="hr-stack">
        <section class="db-panel">
          <div class="db-panel-head"><h2>Personal Information</h2></div>
          <div class="db-panel-body">
            <div class="hr-emp-cell" style="margin-bottom:14px; gap:14px;">
              <span class="hr-avatar lg">
                @if ($employee->exists && $employee->photo_path && ! old('remove_photo'))
                  <img src="{{ $employee->photoUrl() }}" alt="{{ $employee->name }}">
                @else
                  {{ $employee->exists ? $employee->initials() : 'NEW' }}
                @endif
              </span>
              <div style="display:grid; gap:6px;">
                <label style="font-size:12px;font-weight:600;color:#55606e;">Photo (optional — JPG, PNG or WebP, max 2 MB)
                  <input class="input" type="file" name="photo" accept="image/jpeg,image/png,image/webp" style="margin-top:4px;padding:6px;">
                </label>
                @if ($employee->exists && $employee->photo_path)
                  <label class="hr-check"><input type="checkbox" name="remove_photo" value="1" @checked(old('remove_photo'))> Remove current photo</label>
                @endif
              </div>
            </div>

            <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px 14px;">
              <label style="grid-column:1/-1;">Full name *
                <input class="input" type="text" name="name" required maxlength="120" value="{{ old('name', $employee->name) }}" placeholder="e.g. Rahim Uddin" style="margin-top:4px;">
              </label>
              <label>Phone
                <input class="input" type="text" name="phone" maxlength="30" value="{{ old('phone', $employee->phone) }}" placeholder="01XXXXXXXXX" style="margin-top:4px;">
              </label>
              <label>Email
                <input class="input" type="email" name="email" maxlength="120" value="{{ old('email', $employee->email) }}" placeholder="name@example.com" style="margin-top:4px;">
              </label>
              <label>NID number
                <input class="input" type="text" name="nid" maxlength="40" value="{{ old('nid', $employee->nid) }}" placeholder="National ID / passport" style="margin-top:4px;">
              </label>
              <label>Address
                <input class="input" type="text" name="address" maxlength="500" value="{{ old('address', $employee->address) }}" placeholder="Present address" style="margin-top:4px;">
              </label>
            </div>
          </div>
        </section>

        <section class="db-panel">
          <div class="db-panel-head"><h2>Employment Details</h2></div>
          <div class="db-panel-body">
            <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:12px 14px;">
              <label>Employee code
                <input class="input hr-mono" type="text" value="{{ $nextCode }}" readonly style="margin-top:4px;background:#f4f6f9;color:#55606e;">
              </label>
              <label>Department
                <select class="select" name="department_id" style="margin-top:4px;">
                  <option value="">— None —</option>
                  @foreach ($departments as $dept)
                    <option value="{{ $dept->id }}" @selected((int) old('department_id', $employee->department_id) === $dept->id)>{{ $dept->name }}</option>
                  @endforeach
                </select>
              </label>
              <label>Designation
                <select class="select" name="designation_id" style="margin-top:4px;">
                  <option value="">— None —</option>
                  @foreach ($designations as $desig)
                    <option value="{{ $desig->id }}" @selected((int) old('designation_id', $employee->designation_id) === $desig->id)>{{ $desig->name }}@if ($desig->department) ({{ $desig->department->name }})@endif</option>
                  @endforeach
                </select>
              </label>
              <label>Branch / Warehouse
                <select class="select" name="warehouse_id" style="margin-top:4px;">
                  <option value="">— None —</option>
                  @foreach ($warehouses as $wh)
                    <option value="{{ $wh->id }}" @selected((int) old('warehouse_id', $employee->warehouse_id) === $wh->id)>{{ $wh->name }}@if ($wh->code) ({{ $wh->code }})@endif</option>
                  @endforeach
                </select>
                <span class="hr-sub">Used on the staff sales statement and commission rows.</span>
              </label>
              <label>Linked admin user
                <select class="select" name="user_id" style="margin-top:4px;">
                  <option value="">— Not linked —</option>
                  @foreach ($adminUsers as $u)
                    <option value="{{ $u->id }}" @selected((int) old('user_id', $employee->user_id) === $u->id)>{{ $u->name }} — {{ $u->email }}</option>
                  @endforeach
                </select>
                <span class="hr-sub">The POS “Sold by” defaults to the cashier's linked employee.</span>
              </label>
              <label class="hr-check" style="grid-column:span 3;padding:4px 0;">
                <input type="hidden" name="is_sales_staff" value="0">
                <input type="checkbox" name="is_sales_staff" value="1" @checked(old('is_sales_staff', $employee->is_sales_staff))>
                <span><b>Sales staff</b> — can be picked as “Sold by” on POS sales and earns commission</span>
              </label>
              <label>Joining date *
                <input class="input" type="date" name="joining_date" required value="{{ old('joining_date', $employee->joining_date?->format('Y-m-d') ?? now()->format('Y-m-d')) }}" style="margin-top:4px;">
              </label>
              <label>Employment type *
                <select class="select" name="employment_type" required style="margin-top:4px;">
                  @foreach ($employmentTypes as $key => $label)
                    <option value="{{ $key }}" @selected(old('employment_type', $employee->employment_type) === $key)>{{ $label }}</option>
                  @endforeach
                </select>
              </label>
              <label>Status *
                <select class="select" name="status" required style="margin-top:4px;">
                  @foreach ($statuses as $key => $meta)
                    <option value="{{ $key }}" @selected(old('status', $employee->status) === $key)>{{ $meta['label'] }}</option>
                  @endforeach
                </select>
              </label>
              <label>Basic salary (BDT) *
                <input class="input" type="number" name="basic_salary" required min="0" step="0.01" value="{{ old('basic_salary', (float) $employee->basic_salary) }}" style="margin-top:4px;">
                <span class="hr-sub">Used for % components and the daily absent deduction.</span>
              </label>
              <label style="grid-column:span 2;">Note
                <input class="input" type="text" name="note" maxlength="1000" value="{{ old('note', $employee->note) }}" placeholder="Optional internal note" style="margin-top:4px;">
              </label>
            </div>
          </div>
        </section>
      </div>

      <div class="hr-stack">
        <section class="db-panel">
          <div class="db-panel-head">
            <h2>Salary Components</h2>
            <span class="pill muted">{{ count($selected) }} selected</span>
          </div>
          <div class="db-panel-body">
            <p class="hr-sub" style="margin:0 0 10px;">Tick the allowances &amp; deductions that apply to this employee. They are picked up automatically on every payroll draft.</p>

            <b style="display:block;font-size:11.5px;letter-spacing:.4px;text-transform:uppercase;color:#7b8490;margin-bottom:6px;">Allowances</b>
            <div style="display:grid;gap:7px;margin-bottom:14px;">
              @forelse ($allowances as $comp)
                <label class="hr-check">
                  <input type="checkbox" name="components[]" value="{{ $comp->id }}" @checked(in_array($comp->id, $selected, true))>
                  <span>{{ $comp->name }} <span class="hr-muted">— {{ $comp->valueLabel() }}</span></span>
                  @if (! $comp->is_active)<span class="pill muted">Inactive</span>@endif
                </label>
              @empty
                <span class="hr-sub">No allowances defined yet — <a href="{{ route('admin.hr.salary-components') }}">add salary components</a>.</span>
              @endforelse
            </div>

            <b style="display:block;font-size:11.5px;letter-spacing:.4px;text-transform:uppercase;color:#7b8490;margin-bottom:6px;">Deductions</b>
            <div style="display:grid;gap:7px;">
              @forelse ($deductions as $comp)
                <label class="hr-check">
                  <input type="checkbox" name="components[]" value="{{ $comp->id }}" @checked(in_array($comp->id, $selected, true))>
                  <span>{{ $comp->name }} <span class="hr-muted">— {{ $comp->valueLabel() }}</span></span>
                  @if (! $comp->is_active)<span class="pill muted">Inactive</span>@endif
                </label>
              @empty
                <span class="hr-sub">No deductions defined yet.</span>
              @endforelse
            </div>
          </div>
        </section>

        <section class="db-panel">
          <div class="db-panel-head"><h2>Payment Details</h2></div>
          <div class="db-panel-body" style="display:grid;gap:12px;">
            <label>Bank name
              <input class="input" type="text" name="bank_name" maxlength="100" value="{{ old('bank_name', $employee->bank_name) }}" placeholder="e.g. Dutch-Bangla Bank" style="margin-top:4px;">
            </label>
            <label>Bank account number
              <input class="input hr-mono" type="text" name="bank_account" maxlength="60" value="{{ old('bank_account', $employee->bank_account) }}" placeholder="Account / routing" style="margin-top:4px;">
            </label>
            <label>bKash number
              <input class="input" type="text" name="bkash_number" maxlength="30" value="{{ old('bkash_number', $employee->bkash_number) }}" placeholder="01XXXXXXXXX" style="margin-top:4px;">
            </label>
          </div>
        </section>

        <div class="hr-actions">
          <button class="btn btn-orange" type="submit">{{ $employee->exists ? 'Save Changes' : 'Add Employee' }}</button>
          <a class="btn btn-ghost" href="{{ $employee->exists ? route('admin.hr.employees.show', $employee) : route('admin.hr.employees') }}">Cancel</a>
        </div>
      </div>
    </div>
  </form>

  @if ($employee->exists)
    <form method="post" action="{{ route('admin.hr.employees.toggle', $employee) }}" style="margin-top:14px;">
      @csrf
      <button class="btn btn-ghost btn-sm" type="submit">{{ $employee->status === 'active' ? 'Mark Inactive' : 'Mark Active' }}</button>
      <span class="hr-sub" style="display:inline;margin-left:8px;">Inactive employees are skipped by new attendance registers and payroll drafts.</span>
    </form>
  @endif
@endsection
