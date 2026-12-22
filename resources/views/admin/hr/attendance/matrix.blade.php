@extends('layouts.admin')
@section('title', 'Attendance Matrix — HR — Universe Tech Admin')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/hr.css') }}">
@endpush

@section('content')
  <div class="db-page-head">
    <div>
      <h1>Attendance Matrix — {{ $label }}</h1>
      <p>{{ $employees->count() }} {{ \Illuminate\Support\Str::plural('employee', $employees->count()) }} × {{ $days }} days. Approved leave days without a saved attendance row show dashed (overlay). Weekend days are shaded.</p>
    </div>
    <div class="hr-actions">
      <a class="btn btn-ghost btn-sm" href="{{ route('admin.hr.attendance.matrix', ['month' => $prevMonth]) }}">‹ {{ \App\Models\Payroll::monthLabel($prevMonth) }}</a>
      <form method="get" action="{{ route('admin.hr.attendance.matrix') }}" style="display:flex;gap:6px;align-items:center;">
        <input class="input" type="month" name="month" value="{{ $month }}" style="max-width:160px;">
        <button class="btn btn-sm" type="submit">Go</button>
      </form>
      <a class="btn btn-ghost btn-sm" href="{{ route('admin.hr.attendance.matrix', ['month' => $nextMonth]) }}">{{ \App\Models\Payroll::monthLabel($nextMonth) }} ›</a>
      <a class="btn btn-ghost btn-sm" href="{{ route('admin.hr.attendance') }}">Daily Register</a>
    </div>
  </div>

  <div class="hr-legend">
    @foreach ($statuses as $key => $meta)
      <span class="lg"><span class="sw t-{{ $meta['tone'] }}">{{ $meta['short'] }}</span> {{ $meta['label'] }}</span>
    @endforeach
    <span class="lg"><span class="sw t-leave" style="outline:1px dashed #5b2a91;outline-offset:-2px;">L</span> Approved leave (overlay)</span>
    <span class="lg"><span class="hr-mblank">·</span> Not marked</span>
  </div>

  <section class="db-panel" style="padding:10px;">
    <div class="hr-matrix-wrap">
      <table class="hr-matrix">
        <thead>
          <tr>
            <th class="hr-m-name" rowspan="2">Employee</th>
            @foreach ($dayMeta as $d => $meta)
              <th class="{{ $meta['weekend'] ? 'hr-wk' : '' }}" title="{{ \Carbon\Carbon::createFromFormat('!Y-m-d', $meta['date'])->format('l, d M Y') }}">
                <span class="dow">{{ $meta['weekday'] }}</span>{{ $d }}
              </th>
            @endforeach
            @foreach ($statuses as $key => $meta)
              <th class="hr-m-tot hr-m-sep" rowspan="2" title="{{ $meta['label'] }}">{{ $meta['short'] }}</th>
            @endforeach
          </tr>
        </thead>
        <tbody>
          @forelse ($employees as $employee)
            <tr>
              <td class="hr-m-name">
                <div class="hr-emp-cell">
                  <span class="hr-avatar sm">{{ $employee->initials() }}</span>
                  <div>
                    <b style="font-size:12.5px;"><a href="{{ route('admin.hr.employees.show', $employee) }}">{{ $employee->name }}</a></b>
                    <span class="hr-sub"><span class="hr-mono">{{ $employee->employee_code }}</span> · {{ $employee->department?->name ?? '—' }}</span>
                  </div>
                </div>
              </td>
              @foreach ($dayMeta as $d => $meta)
                @php
                  $cell = $cells[$employee->id][$d] ?? null;
                  $wk = $meta['weekend'] ? 'hr-wk' : '';
                @endphp
                @if ($cell)
                  @php
                    $st = $statuses[$cell['status']] ?? ['label' => ucfirst($cell['status']), 'short' => '?', 'tone' => 'holiday'];
                    $title = $st['label'];
                    if ($cell['type']) { $title .= ' — '.$cell['type']; }
                    if ($cell['att'] && $cell['att']->note) { $title .= ' · '.$cell['att']->note; }
                    if ($cell['att'] && $cell['att']->check_in) { $title .= ' · in '.substr($cell['att']->check_in, 0, 5); }
                  @endphp
                  <td class="{{ $wk }}" title="{{ $title }}">
                    <span class="hr-mcell t-{{ $st['tone'] }} {{ $cell['leave'] ? 'overlay' : '' }}">{{ $st['short'] }}</span>
                  </td>
                @else
                  <td class="{{ $wk }}"><span class="hr-mblank">·</span></td>
                @endif
              @endforeach
              @foreach ($statuses as $key => $meta)
                <td class="hr-m-tot hr-m-sep">{{ ($totals[$employee->id][$key] ?? 0) ?: '–' }}</td>
              @endforeach
            </tr>
          @empty
            <tr><td colspan="{{ $days + 1 + count($statuses) }}" class="hr-empty">No employees for {{ $label }} — add employees or record attendance first.</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </section>
@endsection
