@extends('layouts.admin')
@section('title', 'Attendance Register — HR — Universe Tech Admin')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/hr.css') }}">
@endpush

@section('content')
  <div class="db-page-head">
    <div>
      <h1>Attendance Register</h1>
      <p>{{ $day->format('l, d M Y') }} @if ($isToday)· <span class="pill info">Today</span>@endif @if ($weekend)· <span class="pill muted">Weekend</span>@endif — mark each employee, then Save. Existing rows are updated in place.</p>
    </div>
    <div class="hr-actions">
      <a class="btn btn-ghost btn-sm" href="{{ route('admin.hr.attendance.matrix') }}">Monthly Matrix</a>
      <a class="btn btn-ghost btn-sm" href="{{ route('admin.hr.leave') }}">Leave Requests</a>
    </div>
  </div>

  <div class="hr-cards">
    <div class="hr-card">
      <span class="k">Employees</span>
      <span class="v">{{ $employees->count() }}</span>
      <span class="s">Active + anyone marked on this date</span>
    </div>
    <div class="hr-card">
      <span class="k">Marked</span>
      <span class="v">{{ $existing->count() }}</span>
      <span class="s">{{ $weekend ? 'Weekend day' : 'Attendance rows saved' }}</span>
    </div>
    @foreach (['present' => 'green', 'absent' => 'red', 'leave' => 'amber'] as $k => $tone)
      <div class="hr-card">
        <span class="k">{{ $statuses[$k]['label'] }}</span>
        <span class="v {{ $counts[$k] > 0 ? $tone : '' }}">{{ $counts[$k] }}</span>
        <span class="s">Saved rows</span>
      </div>
    @endforeach
  </div>

  <section class="db-panel">
    <div class="db-panel-body" style="display:flex;flex-wrap:wrap;gap:8px;align-items:center;justify-content:space-between;border-bottom:1px solid #eef1f5;">
      <div class="hr-actions">
        <a class="btn btn-ghost btn-sm" href="{{ route('admin.hr.attendance', ['date' => $prevDate]) }}">‹ Prev day</a>
        <form method="get" action="{{ route('admin.hr.attendance') }}" style="display:flex;gap:6px;align-items:center;">
          <input class="input" type="date" name="date" value="{{ $date }}" style="max-width:170px;">
          <button class="btn btn-sm" type="submit">Go</button>
        </form>
        <a class="btn btn-ghost btn-sm" href="{{ route('admin.hr.attendance', ['date' => $nextDate]) }}">Next day ›</a>
        @if (! $isToday)
          <a class="btn btn-ghost btn-sm" href="{{ route('admin.hr.attendance') }}">Today</a>
        @endif
      </div>
      <div class="hr-legend" style="margin:0;">
        @foreach ($statuses as $key => $meta)
          <span class="lg"><span class="sw t-{{ $meta['tone'] }}">{{ $meta['short'] }}</span> {{ $meta['label'] }}</span>
        @endforeach
      </div>
    </div>

    <form method="post" action="{{ route('admin.hr.attendance.save') }}" id="hr-reg-form">
      @csrf
      <input type="hidden" name="date" value="{{ $date }}">
      <div class="db-table-wrap">
        <table class="db-table hr-reg-table">
          <thead>
            <tr>
              <th>Employee</th>
              <th>Status</th>
              <th>Check In</th>
              <th>Check Out</th>
              <th>Note</th>
            </tr>
          </thead>
          <tbody>
            @forelse ($employees as $employee)
              @php
                $att = $existing->get($employee->id);
                $sel = old('rows.'.$employee->id.'.status', $att?->status ?? 'present');
                $dim = $employee->status !== 'active' && ! $att;
              @endphp
              <tr class="{{ $dim ? 'hr-dim' : '' }}">
                <td>
                  <div class="hr-emp-cell">
                    <span class="hr-avatar sm">
                      @if ($employee->photo_path)
                        <img src="{{ $employee->photoUrl() }}" alt="{{ $employee->name }}">
                      @else
                        {{ $employee->initials() }}
                      @endif
                    </span>
                    <div>
                      <b>{{ $employee->name }}</b>
                      <span class="hr-sub"><span class="hr-mono">{{ $employee->employee_code }}</span> · {{ $employee->department?->name ?? 'No department' }} @if ($att) · <span class="pill {{ $att->statusClass() }}" style="padding:1px 7px;">{{ $att->statusLabel() }}</span>@endif</span>
                    </div>
                  </div>
                </td>
                <td>
                  <select class="select hr-status" name="rows[{{ $employee->id }}][status]">
                    @foreach ($statuses as $key => $meta)
                      <option value="{{ $key }}" @selected($sel === $key)>{{ $meta['label'] }}</option>
                    @endforeach
                  </select>
                </td>
                <td><input class="input hr-in hr-time" type="time" name="rows[{{ $employee->id }}][check_in]" value="{{ $att?->check_in ? substr($att->check_in, 0, 5) : '' }}"></td>
                <td><input class="input hr-in hr-time" type="time" name="rows[{{ $employee->id }}][check_out]" value="{{ $att?->check_out ? substr($att->check_out, 0, 5) : '' }}"></td>
                <td><input class="input hr-note" type="text" name="rows[{{ $employee->id }}][note]" maxlength="250" value="{{ $att?->note }}" placeholder="Optional note"></td>
              </tr>
            @empty
              <tr><td colspan="5" class="hr-empty">No active employees — <a href="{{ route('admin.hr.employees.create') }}">add employees</a> first.</td></tr>
            @endforelse
          </tbody>
        </table>
      </div>

      @if ($employees->count())
        <div class="db-panel-body" style="display:flex;flex-wrap:wrap;gap:10px;align-items:center;justify-content:space-between;border-top:1px solid #eef1f5;">
          <div class="hr-actions">
            <button class="btn btn-orange" type="submit">Save Attendance</button>
            <button class="btn btn-ghost btn-sm" type="button" id="hr-all-present">Mark all Present</button>
            <button class="btn btn-ghost btn-sm" type="button" id="hr-clear-times">Clear times</button>
          </div>
          <span class="hr-sub" style="display:inline;">Every row is saved for {{ $day->format('d M Y') }} — one attendance record per employee per day.</span>
        </div>
      @endif
    </form>
  </section>
@endsection

@push('scripts')
<script>
  (function () {
    var all = document.getElementById('hr-all-present');
    if (all) all.addEventListener('click', function () {
      document.querySelectorAll('.hr-status').forEach(function (s) { s.value = 'present'; });
    });
    var clear = document.getElementById('hr-clear-times');
    if (clear) clear.addEventListener('click', function () {
      document.querySelectorAll('.hr-time').forEach(function (i) { i.value = ''; });
    });
  })();
</script>
@endpush
