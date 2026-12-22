@extends('layouts.admin')
@section('title', 'Leave Types — HR — Universe Tech Admin')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/hr.css') }}">
@endpush

@section('content')
  <a class="back-link" href="{{ route('admin.hr.leave') }}">
    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M15 5l-7 7 7 7"/></svg>
    Back to Leave Requests
  </a>

  <div class="db-page-head">
    <div>
      <h1>Leave Types</h1>
      <p>{{ $types->count() }} {{ \Illuminate\Support\Str::plural('type', $types->count()) }} — yearly quota (0 = unlimited), paid or unpaid. Unpaid leave days are deducted from the month's payroll.</p>
    </div>
  </div>

  <section class="db-panel">
    <div class="db-panel-head"><h2>Add Leave Type</h2></div>
    <div class="db-panel-body">
      <form method="post" action="{{ route('admin.hr.leave-types.store') }}" class="hr-inline-form">
        @csrf
        <label>Name *<input class="input" type="text" name="name" required maxlength="80" placeholder="e.g. Maternity Leave" value="{{ old('name') }}"></label>
        <label>Days / year *<input class="input" type="number" name="days_per_year" required min="0" max="365" step="1" value="{{ old('days_per_year', 10) }}" style="width:110px;"></label>
        <input type="hidden" name="is_paid" value="0">
        <label class="hr-check" style="padding-bottom:8px;"><input type="checkbox" name="is_paid" value="1" @checked(old('is_paid', '1') == '1')> Paid</label>
        <button class="btn btn-orange btn-sm" type="submit">+ Add Leave Type</button>
      </form>
    </div>
  </section>

  <section class="db-panel">
    <div class="db-table-wrap">
      <table class="db-table">
        <thead>
          <tr>
            <th>Leave Type</th>
            <th class="hr-num">Quota / Year</th>
            <th>Paid</th>
            <th class="hr-num">Approved {{ $year }}</th>
            <th class="hr-num">Requests</th>
            <th>Status</th>
            <th></th>
          </tr>
        </thead>
        <tbody>
          @forelse ($types as $type)
            @php $stat = $approvedThisYear->get($type->id); @endphp
            <tr class="{{ $type->is_active ? '' : 'hr-dim' }}">
              <td><b>{{ $type->name }}</b></td>
              <td class="hr-num">{{ (int) $type->days_per_year > 0 ? $type->days_per_year.' days' : 'Unlimited' }}</td>
              <td><span class="pill {{ $type->is_paid ? 'success' : 'pending' }}">{{ $type->is_paid ? 'Paid' : 'Unpaid' }}</span></td>
              <td class="hr-num">{{ $stat ? (float) $stat->d.' d' : '—' }} <span class="hr-muted">{{ $stat ? '· '.$stat->n.' req' : '' }}</span></td>
              <td class="hr-num">{{ $type->leave_requests_count }}</td>
              <td><span class="pill {{ $type->is_active ? 'success' : 'muted' }}">{{ $type->is_active ? 'Active' : 'Inactive' }}</span></td>
              <td>
                <div class="hr-actions">
                  <button class="btn btn-ghost btn-sm" type="button" data-edit-toggle="lt-{{ $type->id }}">Edit</button>
                  <form method="post" action="{{ route('admin.hr.leave-types.toggle', $type) }}" style="display:inline;">
                    @csrf
                    <button class="btn btn-ghost btn-sm" type="submit">{{ $type->is_active ? 'Deactivate' : 'Activate' }}</button>
                  </form>
                </div>
              </td>
            </tr>
            <tr class="hr-edit-row" id="lt-{{ $type->id }}">
              <td colspan="7">
                <form method="post" action="{{ route('admin.hr.leave-types.update', $type) }}">
                  @csrf
                  <input type="hidden" name="is_active" value="0">
                  <label>Name *<input class="input" type="text" name="name" required maxlength="80" value="{{ $type->name }}"></label>
                  <label>Days / year *<input class="input" type="number" name="days_per_year" required min="0" max="365" step="1" value="{{ $type->days_per_year }}" style="width:110px;"></label>
                  <label class="hr-check" style="padding-bottom:8px;"><input type="checkbox" name="is_paid" value="1" @checked($type->is_paid)> Paid</label>
                  <label class="hr-check" style="padding-bottom:8px;"><input type="checkbox" name="is_active" value="1" @checked($type->is_active)> Active</label>
                  <button class="btn btn-orange btn-sm" type="submit">Save</button>
                </form>
              </td>
            </tr>
          @empty
            <tr><td colspan="7" class="hr-empty">No leave types yet — add one above.</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </section>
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
