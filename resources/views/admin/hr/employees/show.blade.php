@extends('layouts.admin')
@section('title', $employee->name.' — Employees — Universe Tech Admin')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/hr.css') }}">
@endpush

@section('content')
  <a class="back-link" href="{{ route('admin.hr.employees') }}">
    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M15 5l-7 7 7 7"/></svg>
    Back to Employees
  </a>

  <div class="db-page-head">
    <div class="hr-emp-cell" style="gap:16px;">
      <span class="hr-avatar lg">
        @if ($employee->photo_path)
          <img src="{{ $employee->photoUrl() }}" alt="{{ $employee->name }}">
        @else
          {{ $employee->initials() }}
        @endif
      </span>
      <div>
        <h1 style="margin:0;">{{ $employee->name }} <span class="pill {{ $employee->statusClass() }}" style="vertical-align:middle;">{{ $employee->statusLabel() }}</span></h1>
        <p style="margin:4px 0 0;">
          <b class="hr-mono">{{ $employee->employee_code }}</b> · {{ $employee->designation?->name ?? 'No designation' }}@if ($employee->department) · {{ $employee->department->name }}@endif · {{ $employee->employmentTypeLabel() }} · joined {{ $employee->joining_date?->format('d M Y') }}
        </p>
      </div>
    </div>
    <div class="hr-actions">
      <a class="btn btn-ghost btn-sm" href="{{ route('admin.hr.leave', ['employee_id' => $employee->id]) }}">Leave History</a>
      <form method="post" action="{{ route('admin.hr.employees.toggle', $employee) }}" style="display:inline;">
        @csrf
        <button class="btn btn-ghost btn-sm" type="submit">{{ $employee->status === 'active' ? 'Mark Inactive' : 'Mark Active' }}</button>
      </form>
      <a class="btn btn-orange btn-sm" href="{{ route('admin.hr.employees.edit', $employee) }}">Edit Employee</a>
    </div>
  </div>

  <div class="hr-cards">
    <div class="hr-card">
      <span class="k">Basic Salary</span>
      <span class="v">{{ \App\Support\Money::format((float) $employee->basic_salary) }}</span>
      <span class="s">Per month</span>
    </div>
    <div class="hr-card">
      <span class="k">Present — {{ \Carbon\Carbon::createFromFormat('!Y-m', $summaryMonth)->format('M Y') }}</span>
      <span class="v green">{{ $summary['present'] }}</span>
      <span class="s">{{ $summary['late'] }} late · {{ $summary['half_day'] }} half day</span>
    </div>
    <div class="hr-card">
      <span class="k">Absent — {{ \Carbon\Carbon::createFromFormat('!Y-m', $summaryMonth)->format('M Y') }}</span>
      <span class="v {{ $summary['absent'] > 0 ? 'red' : '' }}">{{ $summary['absent'] }}</span>
      <span class="s">{{ $summary['working_days'] }} working days this month</span>
    </div>
    <div class="hr-card">
      <span class="k">Leave Days — {{ \Carbon\Carbon::createFromFormat('!Y-m', $summaryMonth)->format('M Y') }}</span>
      <span class="v">{{ $summary['paid_leave_days'] + $summary['unpaid_leave_days'] }}</span>
      <span class="s">{{ $summary['paid_leave_days'] }} paid · {{ $summary['unpaid_leave_days'] }} unpaid</span>
    </div>
  </div>

  <div class="hr-grid">
    <div class="hr-stack">
      <section class="db-panel">
        <div class="db-panel-head">
          <h2>Recent Attendance</h2>
          <a class="btn btn-ghost btn-sm" href="{{ route('admin.hr.attendance') }}">Daily Register</a>
        </div>
        <div class="db-table-wrap">
          <table class="db-table">
            <thead>
              <tr><th>Date</th><th>Status</th><th>Check In</th><th>Check Out</th><th>Note</th></tr>
            </thead>
            <tbody>
              @forelse ($attendance as $row)
                <tr>
                  <td style="white-space:nowrap;">{{ \Carbon\Carbon::createFromFormat('!Y-m-d', $row->date)->format('d M Y') }} <span class="hr-sub" style="display:inline;">{{ \Carbon\Carbon::createFromFormat('!Y-m-d', $row->date)->format('D') }}</span></td>
                  <td><span class="pill {{ $row->statusClass() }}">{{ $row->statusLabel() }}</span></td>
                  <td>{{ $row->check_in ? substr($row->check_in, 0, 5) : '—' }}</td>
                  <td>{{ $row->check_out ? substr($row->check_out, 0, 5) : '—' }}</td>
                  <td>{{ $row->note ?: '—' }}</td>
                </tr>
              @empty
                <tr><td colspan="5" class="hr-empty">No attendance recorded for this employee yet.</td></tr>
              @endforelse
            </tbody>
          </table>
        </div>
      </section>

      <section class="db-panel">
        <div class="db-panel-head">
          <h2>Payslips</h2>
          <span class="pill muted">{{ $payslips->count() }} {{ \Illuminate\Support\Str::plural('line', $payslips->count()) }}</span>
        </div>
        <div class="db-table-wrap">
          <table class="db-table">
            <thead>
              <tr><th>Payroll Month</th><th class="hr-num">Gross</th><th class="hr-num">Net Pay</th><th>Payment</th><th></th></tr>
            </thead>
            <tbody>
              @forelse ($payslips as $item)
                <tr>
                  <td>
                    <b>{{ $item->payroll ? \App\Models\Payroll::monthLabel($item->payroll->month) : '—' }}</b>
                    @if ($item->payroll)<span class="hr-sub">{{ $item->payroll->title }} · {{ $item->payroll->statusLabel() }}</span>@endif
                  </td>
                  <td class="hr-num">{{ \App\Support\Money::format((float) $item->gross) }}</td>
                  <td class="hr-num"><b>{{ \App\Support\Money::format((float) $item->net_pay) }}</b></td>
                  <td>
                    @if ($item->isPaid())
                      <span class="pill success">Paid</span> <span class="hr-sub" style="display:inline;">{{ $item->paymentMethodLabel() }} · {{ \App\Support\Clock::display($item->paid_at, 'd M Y') }}</span>
                    @else
                      <span class="pill pending">Unpaid</span>
                    @endif
                  </td>
                  <td><a class="btn btn-ghost btn-sm" href="{{ route('admin.hr.payslips.show', $item) }}">Payslip</a></td>
                </tr>
              @empty
                <tr><td colspan="5" class="hr-empty">No payslips yet — this employee joins a payroll draft when one is created for a month.</td></tr>
              @endforelse
            </tbody>
          </table>
        </div>
      </section>
    </div>

    <div class="hr-stack">
      <section class="db-panel">
        <div class="db-panel-head"><h2>Employee Details</h2></div>
        <div class="db-panel-body">
          <div class="hr-info">
            <div class="item"><span class="k">Phone</span><span class="v">{{ $employee->phone ?: '—' }}</span></div>
            <div class="item"><span class="k">Email</span><span class="v">{{ $employee->email ?: '—' }}</span></div>
            <div class="item"><span class="k">NID</span><span class="v hr-mono">{{ $employee->nid ?: '—' }}</span></div>
            <div class="item"><span class="k">Employment type</span><span class="v">{{ $employee->employmentTypeLabel() }}</span></div>
            <div class="item"><span class="k">Department</span><span class="v">{{ $employee->department?->name ?? '—' }}</span></div>
            <div class="item"><span class="k">Designation</span><span class="v">{{ $employee->designation?->name ?? '—' }}</span></div>
            <div class="item"><span class="k">Branch / Warehouse</span><span class="v">{{ $employee->warehouse?->name ?? '—' }}</span></div>
            <div class="item"><span class="k">Sales staff</span><span class="v">{{ $employee->is_sales_staff ? 'Yes — earns POS commission' : 'No' }}</span></div>
            <div class="item"><span class="k">Linked admin user</span><span class="v">{{ $employee->user?->name ?? '—' }}</span></div>
            <div class="item"><span class="k">Bank</span><span class="v">{{ $employee->bank_name ?: '—' }}</span></div>
            <div class="item"><span class="k">Bank account</span><span class="v hr-mono">{{ $employee->bank_account ?: '—' }}</span></div>
            <div class="item"><span class="k">bKash</span><span class="v">{{ $employee->bkash_number ?: '—' }}</span></div>
            <div class="item" style="grid-column:1/-1;"><span class="k">Address</span><span class="v" style="font-weight:500;">{{ $employee->address ?: '—' }}</span></div>
            @if ($employee->note)
              <div class="item" style="grid-column:1/-1;"><span class="k">Note</span><span class="v" style="font-weight:500;">{{ $employee->note }}</span></div>
            @endif
          </div>
        </div>
      </section>

      <section class="db-panel">
        <div class="db-panel-head">
          <h2>Salary Components</h2>
          <a class="btn btn-ghost btn-sm" href="{{ route('admin.hr.employees.edit', $employee) }}">Change</a>
        </div>
        <div class="db-panel-body">
          @forelse ($employee->salaryComponents as $comp)
            <div style="display:flex;justify-content:space-between;gap:10px;padding:6px 0;border-bottom:1px solid #eef1f5;font-size:13px;">
              <span>{{ $comp->name }} <span class="pill {{ $comp->typeClass() }}" style="margin-left:4px;">{{ $comp->typeLabel() }}</span>@if (! $comp->is_active) <span class="pill muted">Inactive</span>@endif</span>
              <b>{{ $comp->valueLabel() }}</b>
            </div>
          @empty
            <p class="hr-sub" style="margin:0;">No salary components assigned — payroll will use basic salary only.</p>
          @endforelse
        </div>
      </section>

      <section class="db-panel">
        <div class="db-panel-head">
          <h2>Leave Requests</h2>
          <a class="btn btn-ghost btn-sm" href="{{ route('admin.hr.leave', ['employee_id' => $employee->id]) }}">All</a>
        </div>
        <div class="db-panel-body">
          <ul class="hr-list">
            @forelse ($leaves as $leave)
              <li>
                <div class="l">
                  <b>{{ $leave->leaveType?->name ?? 'Leave' }}</b> <span class="hr-muted">· {{ (float) $leave->days }} day(s)</span>
                  <span class="hr-sub">{{ $leave->from_date?->format('d M') }} – {{ $leave->to_date?->format('d M Y') }}</span>
                </div>
                <div class="r"><span class="pill {{ $leave->statusClass() }}">{{ $leave->statusLabel() }}</span></div>
              </li>
            @empty
              <li><span class="hr-sub">No leave requests yet.</span></li>
            @endforelse
          </ul>
        </div>
      </section>
    </div>
  </div>
@endsection
