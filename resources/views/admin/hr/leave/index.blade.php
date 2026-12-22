@extends('layouts.admin')
@section('title', 'Leave Requests — HR — Universe Tech Admin')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/hr.css') }}">
@endpush

@section('content')
  <div class="db-page-head">
    <div>
      <h1>Leave Requests</h1>
      <p>{{ number_format($total) }} {{ \Illuminate\Support\Str::plural('request', $total) }} — approving a request marks its days as <b>Leave</b> in the attendance register (days already marked Present / Late / Half Day / Holiday / Weekend are kept).</p>
    </div>
    <div class="hr-actions">
      <a class="btn btn-ghost btn-sm" href="{{ route('admin.hr.attendance') }}">Attendance Register</a>
      <a class="btn btn-ghost btn-sm" href="{{ route('admin.hr.attendance.matrix') }}">Attendance Matrix</a>
      <a class="btn btn-orange btn-sm" href="{{ route('admin.hr.leave-types') }}">Leave Types</a>
    </div>
  </div>

  <div class="hr-tabs">
    <a class="hr-tab {{ $status === '' ? 'active' : '' }}" href="{{ route('admin.hr.leave', array_filter(['employee_id' => $employeeId ?: null])) }}">All <span class="n">{{ $total }}</span></a>
    @foreach ($statuses as $key => $meta)
      <a class="hr-tab {{ $status === $key ? 'active' : '' }}" href="{{ route('admin.hr.leave', array_filter(['status' => $key, 'employee_id' => $employeeId ?: null])) }}">{{ $meta['label'] }} <span class="n">{{ $counts[$key] ?? 0 }}</span></a>
    @endforeach
  </div>

  <section class="db-panel">
    <div class="db-panel-head">
      <h2>New Leave Request</h2>
      <span class="pill muted">Quota checked per year</span>
    </div>
    <div class="db-panel-body" style="border-bottom:1px solid #eef1f5;">
      <form method="post" action="{{ route('admin.hr.leave.store') }}">
        @csrf
        <div style="display:grid;grid-template-columns:1.3fr 1fr 150px 150px 1.4fr auto;gap:10px;align-items:end;">
          <label style="font-size:12px;font-weight:600;color:#55606e;">Employee *
            <select class="select" name="employee_id" required style="margin-top:4px;">
              <option value="">— Pick employee —</option>
              @foreach ($employees as $emp)
                <option value="{{ $emp->id }}" @selected((int) old('employee_id', $employeeId) === $emp->id)>{{ $emp->name }} ({{ $emp->employee_code }})@if ($emp->status !== 'active') — {{ ucfirst($emp->status) }}@endif</option>
              @endforeach
            </select>
          </label>
          <label style="font-size:12px;font-weight:600;color:#55606e;">Leave type *
            <select class="select" name="leave_type_id" required style="margin-top:4px;">
              <option value="">— Pick type —</option>
              @foreach ($leaveTypes as $type)
                <option value="{{ $type->id }}" @selected((int) old('leave_type_id') === $type->id)>{{ $type->name }} · {{ (int) $type->days_per_year > 0 ? $type->days_per_year.' d/yr' : 'Unlimited' }} · {{ $type->is_paid ? 'Paid' : 'Unpaid' }}</option>
              @endforeach
            </select>
          </label>
          <label style="font-size:12px;font-weight:600;color:#55606e;">From *
            <input class="input" type="date" name="from_date" required value="{{ old('from_date') }}" style="margin-top:4px;">
          </label>
          <label style="font-size:12px;font-weight:600;color:#55606e;">To *
            <input class="input" type="date" name="to_date" required value="{{ old('to_date') }}" style="margin-top:4px;">
          </label>
          <label style="font-size:12px;font-weight:600;color:#55606e;">Reason
            <input class="input" type="text" name="reason" maxlength="500" value="{{ old('reason') }}" placeholder="Optional — e.g. family trip" style="margin-top:4px;">
          </label>
          <button class="btn btn-orange" type="submit">Record Request</button>
        </div>
        <p class="hr-sub" style="margin:8px 0 0;">Days are counted as calendar days from From to To (inclusive). A type with a yearly quota rejects requests that would exceed it; overlapping pending/approved leave for the same employee is also blocked.</p>
      </form>
    </div>

    <div class="db-table-wrap">
      <table class="db-table">
        <thead>
          <tr>
            <th>Employee</th>
            <th>Leave</th>
            <th>Dates</th>
            <th>Reason</th>
            <th>Status</th>
            <th style="min-width:250px;">Action</th>
          </tr>
        </thead>
        <tbody>
          @forelse ($requests as $leave)
            <tr class="{{ $leave->status === 'cancelled' ? 'hr-dim' : '' }}">
              <td>
                <div class="hr-emp-cell">
                  <span class="hr-avatar sm">{{ $leave->employee ? $leave->employee->initials() : '?' }}</span>
                  <div>
                    <b><a href="{{ $leave->employee ? route('admin.hr.employees.show', $leave->employee) : '#' }}">{{ $leave->employee?->name ?? 'Deleted employee' }}</a></b>
                    <span class="hr-sub"><span class="hr-mono">{{ $leave->employee?->employee_code }}</span> · {{ $leave->employee?->department?->name ?? '—' }}</span>
                  </div>
                </div>
              </td>
              <td>
                <b>{{ $leave->leaveType?->name ?? '—' }}</b>
                <span class="hr-sub">{{ $leave->leaveType ? ($leave->leaveType->is_paid ? 'Paid leave' : 'Unpaid leave') : '' }}</span>
              </td>
              <td style="white-space:nowrap;">
                {{ $leave->from_date?->format('d M Y') }} → {{ $leave->to_date?->format('d M Y') }}
                <span class="hr-sub"><b>{{ (float) $leave->days }}</b> {{ \Illuminate\Support\Str::plural('day', (int) $leave->days) }}</span>
              </td>
              <td>{{ $leave->reason ? \Illuminate\Support\Str::limit($leave->reason, 70) : '—' }}</td>
              <td>
                <span class="pill {{ $leave->statusClass() }}">{{ $leave->statusLabel() }}</span>
                @if ($leave->admin_note)<span class="hr-sub">Note: {{ $leave->admin_note }}</span>@endif
                @if ($leave->approved_at)<span class="hr-sub">{{ $leave->approver?->name ?? 'Admin' }} · {{ \App\Support\Clock::display($leave->approved_at, 'd M Y') }}</span>@endif
              </td>
              <td>
                @if ($leave->isPending())
                  <form method="post" action="{{ route('admin.hr.leave.approve', $leave) }}" class="hr-actions" style="gap:6px;">
                    @csrf
                    <input class="input" type="text" name="admin_note" maxlength="250" placeholder="Note (optional)" style="width:120px;padding:5px 8px;">
                    <button class="btn btn-orange btn-sm" type="submit">Approve</button>
                    <button class="btn btn-ghost btn-sm" type="submit" formaction="{{ route('admin.hr.leave.reject', $leave) }}">Reject</button>
                  </form>
                  <form method="post" action="{{ route('admin.hr.leave.cancel', $leave) }}" style="margin-top:6px;">
                    @csrf
                    <button class="btn btn-ghost btn-sm" type="submit">Cancel request</button>
                  </form>
                @else
                  <span class="hr-sub">No action needed</span>
                @endif
              </td>
            </tr>
          @empty
            <tr><td colspan="6" class="hr-empty">
              {{ $status !== '' ? 'No '.$statuses[$status]['label'].' leave requests.' : 'No leave requests yet — record one above.' }}
            </td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
    @include('partials.pagination', ['paginator' => $requests, 'noun' => 'requests'])
  </section>
@endsection
