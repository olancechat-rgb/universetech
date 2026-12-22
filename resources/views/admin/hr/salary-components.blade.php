@extends('layouts.admin')
@section('title', 'Salary Components — HR — Universe Tech Admin')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/hr.css') }}">
@endpush

@section('content')
  <div class="db-page-head">
    <div>
      <h1>Salary Components</h1>
      <p>Allowances are added to basic salary; deductions are subtracted. A fixed amount applies as-is, a % of basic is calculated on each employee's basic salary when a payroll draft is created.</p>
    </div>
    <div class="hr-actions">
      <a class="btn btn-ghost btn-sm" href="{{ route('admin.hr.employees') }}">Employees</a>
      <a class="btn btn-ghost btn-sm" href="{{ route('admin.hr.payrolls') }}">Payroll</a>
    </div>
  </div>

  <section class="db-panel">
    <div class="db-panel-head"><h2>Add Salary Component</h2></div>
    <div class="db-panel-body">
      <form method="post" action="{{ route('admin.hr.salary-components.store') }}" class="hr-inline-form">
        @csrf
        <label>Name *<input class="input" type="text" name="name" required maxlength="100" placeholder="e.g. Meal Allowance" value="{{ old('name') }}"></label>
        <label>Type *
          <select class="select" name="type" required>
            @foreach ($types as $key => $meta)
              <option value="{{ $key }}" @selected(old('type', 'allowance') === $key)>{{ $meta['label'] }}</option>
            @endforeach
          </select>
        </label>
        <label>Amount type *
          <select class="select" name="amount_type" required>
            @foreach ($amountTypes as $key => $label)
              <option value="{{ $key }}" @selected(old('amount_type', 'fixed') === $key)>{{ $label }}</option>
            @endforeach
          </select>
        </label>
        <label>Amount *
          <input class="input" type="number" name="amount" required min="0" step="0.01" value="{{ old('amount') }}" style="width:120px;">
        </label>
        <button class="btn btn-orange btn-sm" type="submit">+ Add Component</button>
      </form>
    </div>
  </section>

  <div class="hr-grid" style="grid-template-columns:1fr 1fr;">
    @foreach ([['list' => $allowances, 'title' => 'Allowances', 'typeKey' => 'allowance'], ['list' => $deductions, 'title' => 'Deductions', 'typeKey' => 'deduction']] as $sec)
      @php $list = $sec['list']; $title = $sec['title']; $typeKey = $sec['typeKey']; @endphp
      <section class="db-panel">
        <div class="db-panel-head">
          <h2>{{ $title }}</h2>
          <span class="pill {{ $types[$typeKey]['class'] }}">{{ $list->count() }}</span>
        </div>
        <div class="db-table-wrap">
          <table class="db-table">
            <thead>
              <tr><th>Component</th><th class="hr-num">Value</th><th class="hr-num">Employees</th><th>Status</th><th></th></tr>
            </thead>
            <tbody>
              @forelse ($list as $comp)
                <tr class="{{ $comp->is_active ? '' : 'hr-dim' }}">
                  <td><b>{{ $comp->name }}</b></td>
                  <td class="hr-num">{{ $comp->valueLabel() }}</td>
                  <td class="hr-num">{{ $comp->employees_count }}</td>
                  <td><span class="pill {{ $comp->is_active ? 'success' : 'muted' }}">{{ $comp->is_active ? 'Active' : 'Inactive' }}</span></td>
                  <td>
                    <div class="hr-actions">
                      <button class="btn btn-ghost btn-sm" type="button" data-edit-toggle="sc-{{ $comp->id }}">Edit</button>
                      <form method="post" action="{{ route('admin.hr.salary-components.toggle', $comp) }}" style="display:inline;">
                        @csrf
                        <button class="btn btn-ghost btn-sm" type="submit">{{ $comp->is_active ? 'Deactivate' : 'Activate' }}</button>
                      </form>
                    </div>
                  </td>
                </tr>
                <tr class="hr-edit-row" id="sc-{{ $comp->id }}">
                  <td colspan="5">
                    <form method="post" action="{{ route('admin.hr.salary-components.update', $comp) }}">
                      @csrf
                      <input type="hidden" name="is_active" value="0">
                      <label>Name *<input class="input" type="text" name="name" required maxlength="100" value="{{ $comp->name }}"></label>
                      <label>Type
                        <select class="select" name="type">
                          @foreach ($types as $key => $meta)
                            <option value="{{ $key }}" @selected($comp->type === $key)>{{ $meta['label'] }}</option>
                          @endforeach
                        </select>
                      </label>
                      <label>Amount type
                        <select class="select" name="amount_type">
                          @foreach ($amountTypes as $key => $label)
                            <option value="{{ $key }}" @selected($comp->amount_type === $key)>{{ $label }}</option>
                          @endforeach
                        </select>
                      </label>
                      <label>Amount *<input class="input" type="number" name="amount" required min="0" step="0.01" value="{{ (float) $comp->amount }}" style="width:110px;"></label>
                      <label class="hr-check" style="padding-bottom:8px;"><input type="checkbox" name="is_active" value="1" @checked($comp->is_active)> Active</label>
                      <button class="btn btn-orange btn-sm" type="submit">Save</button>
                    </form>
                  </td>
                </tr>
              @empty
                <tr><td colspan="5" class="hr-empty">No {{ strtolower($title) }} yet.</td></tr>
              @endforelse
            </tbody>
          </table>
        </div>
      </section>
    @endforeach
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
