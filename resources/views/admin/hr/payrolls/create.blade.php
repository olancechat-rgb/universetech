@extends('layouts.admin')
@section('title', 'New Payroll — HR — Universe Tech Admin')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/hr.css') }}">
@endpush

@section('content')
  <a class="back-link" href="{{ route('admin.hr.payrolls') }}">
    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M15 5l-7 7 7 7"/></svg>
    Back to Payroll
  </a>

  <div class="db-page-head">
    <div>
      <h1>New Payroll</h1>
      <p>Pick the month — a draft run is built for every active employee who joined on or before the last day of that month.</p>
    </div>
  </div>

  <div class="hr-grid">
    <section class="db-panel">
      <div class="db-panel-head"><h2>Payroll Details</h2></div>
      <div class="db-panel-body">
        @if (empty($months))
          <p class="hr-empty" style="padding:10px 0;">Every month from the last year already has a payroll run — no free month left to create.</p>
        @else
          <form method="post" action="{{ route('admin.hr.payrolls.store') }}" style="display:grid;gap:14px;max-width:520px;">
            @csrf
            <label style="font-size:12.5px;font-weight:600;color:#55606e;">Payroll month *
              <select class="select" name="month" required style="margin-top:4px;">
                @foreach ($months as $key => $label)
                  <option value="{{ $key }}" @selected(old('month', $defaultMonth) === $key)>{{ $label }}</option>
                @endforeach
              </select>
              <span class="hr-sub">Only months without a payroll run are listed. One run per month.</span>
            </label>
            <label style="font-size:12.5px;font-weight:600;color:#55606e;">Title (optional)
              <input class="input" type="text" name="title" maxlength="150" value="{{ old('title') }}" placeholder="Default: Salary — Month YYYY" style="margin-top:4px;">
              <span class="hr-sub">Printed on the worksheet and payslips.</span>
            </label>
            <div class="hr-actions">
              <button class="btn btn-orange" type="submit">Create Draft Payroll</button>
              <a class="btn btn-ghost" href="{{ route('admin.hr.payrolls') }}">Cancel</a>
            </div>
          </form>
        @endif
      </div>
    </section>

    <section class="db-panel">
      <div class="db-panel-head"><h2>What the Draft Includes</h2></div>
      <div class="db-panel-body">
        <ul class="hr-list">
          <li><div class="l"><b>{{ $activeCount }}</b> active {{ \Illuminate\Support\Str::plural('employee', $activeCount) }} currently on the payroll</div></li>
          <li><div class="l"><b>Basic salary</b><span class="hr-sub">From the employee profile</span></div></li>
          <li><div class="l"><b>Allowances &amp; deductions</b><span class="hr-sub">Tick-marked salary components (fixed or % of basic)</span></div></li>
          <li><div class="l"><b>Absent deduction</b><span class="hr-sub">(basic ÷ working days) × (absent + ½ half-day + unpaid leave days)</span></div></li>
          <li><div class="l"><b>Working days</b><span class="hr-sub">Days in month − weekend rows − holiday rows from the attendance register</span></div></li>
          <li><div class="l"><b>Manual extras</b><span class="hr-sub">Bonus, overtime &amp; adjustment stay 0 until you edit the draft worksheet</span></div></li>
        </ul>
        <p class="hr-sub" style="margin:10px 0 0;">Formulas: <b>gross = basic + allowances + bonus + overtime</b> · <b>net = gross − absent deduction − deductions + adjustment</b>.</p>
      </div>
    </section>
  </div>
@endsection
