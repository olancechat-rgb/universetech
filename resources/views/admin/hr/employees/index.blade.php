@extends('layouts.admin')
@section('title', 'Employees — HR — Universe Tech Admin')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/hr.css') }}">
@endpush

@section('content')
  <div class="db-page-head">
    <div>
      <h1>Employees</h1>
      <p>HR directory — {{ number_format($stats['total']) }} {{ \Illuminate\Support\Str::plural('employee', $stats['total']) }} on record. Employee codes are generated automatically (EMP-0001, EMP-0002 …).</p>
    </div>
    <div class="hr-actions">
      <a class="btn btn-ghost btn-sm" href="{{ route('admin.hr.departments') }}">Departments &amp; Designations</a>
      <a class="btn btn-ghost btn-sm" href="{{ route('admin.hr.attendance') }}">Attendance Register</a>
      <a class="btn btn-orange btn-sm" href="{{ route('admin.hr.employees.create') }}">+ Add Employee</a>
    </div>
  </div>

  <div class="hr-cards">
    <div class="hr-card">
      <span class="k">Total Employees</span>
      <span class="v">{{ number_format($stats['total']) }}</span>
      <span class="s">All records</span>
    </div>
    <div class="hr-card">
      <span class="k">Active</span>
      <span class="v green">{{ number_format($stats['active']) }}</span>
      <span class="s">Currently working</span>
    </div>
    <div class="hr-card">
      <span class="k">On Leave Today</span>
      <span class="v amber">{{ number_format($stats['on_leave_today']) }}</span>
      <span class="s">Approved leave covering today</span>
    </div>
    <div class="hr-card">
      <span class="k">Inactive</span>
      <span class="v">{{ number_format($stats['inactive']) }}</span>
      <span class="s">Not on payroll</span>
    </div>
    <div class="hr-card">
      <span class="k">Resigned</span>
      <span class="v">{{ number_format($stats['resigned']) }}</span>
      <span class="s">Left the company</span>
    </div>
  </div>

  <section class="db-panel">
    <form class="filter-row" method="get" action="{{ route('admin.hr.employees') }}" style="flex-wrap:wrap;">
      <input class="input" type="search" name="q" value="{{ $search }}" placeholder="Search name, code, phone, email or NID…" style="max-width:290px;">
      <select class="select" name="department_id" style="max-width:200px;">
        <option value="">Any department</option>
        @foreach ($departments as $dept)
          <option value="{{ $dept->id }}" @selected($departmentId === $dept->id)>{{ $dept->name }}</option>
        @endforeach
      </select>
      <select class="select" name="status" style="max-width:160px;">
        <option value="">Any status</option>
        @foreach ($statuses as $key => $meta)
          <option value="{{ $key }}" @selected($status === $key)>{{ $meta['label'] }}</option>
        @endforeach
      </select>
      <button class="btn btn-sm" type="submit">Apply</button>
      @if ($search !== '' || $departmentId > 0 || $status !== '')
        <a class="btn btn-ghost btn-sm" href="{{ route('admin.hr.employees') }}">Reset</a>
      @endif
    </form>

    <div class="db-table-wrap">
      <table class="db-table">
        <thead>
          <tr>
            <th>Employee</th>
            <th>Department / Designation</th>
            <th>Contact</th>
            <th>Joined</th>
            <th class="hr-num">Basic Salary</th>
            <th>Status</th>
            <th></th>
          </tr>
        </thead>
        <tbody>
          @forelse ($employees as $employee)
            <tr class="{{ $employee->status === 'active' ? '' : 'hr-dim' }}">
              <td>
                <div class="hr-emp-cell">
                  <span class="hr-avatar">
                    @if ($employee->photo_path)
                      <img src="{{ $employee->photoUrl() }}" alt="{{ $employee->name }}">
                    @else
                      {{ $employee->initials() }}
                    @endif
                  </span>
                  <div>
                    <b><a href="{{ route('admin.hr.employees.show', $employee) }}">{{ $employee->name }}</a></b>
                    <span class="hr-sub hr-mono">{{ $employee->employee_code }} · {{ $employee->employmentTypeLabel() }}</span>
                  </div>
                </div>
              </td>
              <td>
                {{ $employee->department?->name ?? '—' }}
                <span class="hr-sub">{{ $employee->designation?->name ?? 'No designation' }}</span>
              </td>
              <td>
                {{ $employee->phone ?: '—' }}
                @if ($employee->email)<span class="hr-sub">{{ $employee->email }}</span>@endif
              </td>
              <td style="white-space:nowrap;">{{ $employee->joining_date?->format('d M Y') }}</td>
              <td class="hr-num"><b>{{ \App\Support\Money::format((float) $employee->basic_salary) }}</b></td>
              <td><span class="pill {{ $employee->statusClass() }}">{{ $employee->statusLabel() }}</span></td>
              <td>
                <div class="hr-actions">
                  <a class="btn btn-ghost btn-sm" href="{{ route('admin.hr.employees.show', $employee) }}">View</a>
                  <a class="btn btn-ghost btn-sm" href="{{ route('admin.hr.employees.edit', $employee) }}">Edit</a>
                </div>
              </td>
            </tr>
          @empty
            <tr><td colspan="7" class="hr-empty">
              @if ($search !== '' || $departmentId > 0 || $status !== '')
                No employee matches these filters.
              @else
                No employees yet — <a href="{{ route('admin.hr.employees.create') }}">add your first employee</a>.
              @endif
            </td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
    @include('partials.pagination', ['paginator' => $employees, 'noun' => 'employees'])
  </section>
@endsection
