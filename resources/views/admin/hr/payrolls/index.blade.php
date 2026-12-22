@extends('layouts.admin')
@section('title', 'Payroll — HR — Universe Tech Admin')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/hr.css') }}">
@endpush

@section('content')
  <div class="db-page-head">
    <div>
      <h1>Payroll</h1>
      <p>One payroll run per month — draft worksheet (attendance + salary components) → finalized → paid. Paying everyone can post the salary voucher to Accounts (Dr Salary Expense, Cr Cash / Bank).</p>
    </div>
    <div class="hr-actions">
      <a class="btn btn-ghost btn-sm" href="{{ route('admin.hr.salary-components') }}">Salary Components</a>
      <a class="btn btn-ghost btn-sm" href="{{ route('admin.hr.attendance.matrix') }}">Attendance Matrix</a>
      <a class="btn btn-orange btn-sm" href="{{ route('admin.hr.payrolls.create') }}">+ New Payroll</a>
    </div>
  </div>

  <div class="hr-cards">
    <div class="hr-card"><span class="k">Payroll Runs</span><span class="v">{{ $stats['runs'] }}</span><span class="s">One per month</span></div>
    <div class="hr-card"><span class="k">Drafts</span><span class="v">{{ $stats['drafts'] }}</span><span class="s">Editable worksheets</span></div>
    <div class="hr-card"><span class="k">Finalized</span><span class="v amber">{{ $stats['finalized'] }}</span><span class="s">Locked, awaiting payment</span></div>
    <div class="hr-card"><span class="k">Paid</span><span class="v green">{{ $stats['paid'] }}</span><span class="s">Fully paid</span></div>
  </div>

  <section class="db-panel">
    <div class="db-table-wrap">
      <table class="db-table">
        <thead>
          <tr>
            <th>Payroll Month</th>
            <th>Status</th>
            <th class="hr-num">Employees</th>
            <th class="hr-num">Paid</th>
            <th class="hr-num">Net Pay Total</th>
            <th>Created</th>
            <th></th>
          </tr>
        </thead>
        <tbody>
          @forelse ($payrolls as $payroll)
            <tr>
              <td>
                <b><a href="{{ route('admin.hr.payrolls.show', $payroll) }}">{{ \App\Models\Payroll::monthLabel($payroll->month) }}</a></b>
                <span class="hr-sub">{{ $payroll->title }}</span>
              </td>
              <td><span class="pill {{ $payroll->statusClass() }}">{{ $payroll->statusLabel() }}</span></td>
              <td class="hr-num">{{ $payroll->items_count }}</td>
              <td class="hr-num">{{ $payroll->paid_items_count }} / {{ $payroll->items_count }}</td>
              <td class="hr-num"><b>{{ \App\Support\Money::format((float) $payroll->items_sum_net_pay) }}</b></td>
              <td>
                {{ $payroll->creator?->name ?? '—' }}
                <span class="hr-sub">{{ \App\Support\Clock::display($payroll->created_at, 'd M Y') }}</span>
              </td>
              <td>
                <div class="hr-actions">
                  <a class="btn btn-ghost btn-sm" href="{{ route('admin.hr.payrolls.show', $payroll) }}">Open Worksheet</a>
                </div>
              </td>
            </tr>
          @empty
            <tr><td colspan="7" class="hr-empty">No payroll runs yet — <a href="{{ route('admin.hr.payrolls.create') }}">create the first draft</a> for a month.</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
    @include('partials.pagination', ['paginator' => $payrolls, 'noun' => 'payroll runs'])
  </section>
@endsection
