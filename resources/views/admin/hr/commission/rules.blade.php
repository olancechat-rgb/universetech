@extends('layouts.admin')
@section('title', 'Commission Rules — HR — Universe Tech Admin')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/hr.css') }}">
@endpush

@section('content')
  @php $canManage = auth('admin')->user()?->role?->hasPermission('commission.manage'); @endphp

  <div class="db-page-head">
    <div>
      <h1>Commission Rules</h1>
      <p>Staff commission earned on POS sales. A rule is <b>% of the line total after discount</b> or a <b>fixed ৳ per unit</b>. When several rules match a product the winner is: <b>product → brand → category → all products</b>; inside one scope the highest priority (then the newest rule) wins.</p>
    </div>
    <div class="hr-actions">
      <a class="btn btn-ghost btn-sm" href="{{ route('admin.hr.commission.entries') }}">Commission Entries</a>
      <a class="btn btn-ghost btn-sm" href="{{ route('admin.hr.commission.statement') }}">Staff Sales Statement</a>
    </div>
  </div>

  @if ($canManage)
  <section class="db-panel">
    <div class="db-panel-head">
      <h2>Add Commission Rule</h2>
      <span class="pill muted">Active rules only</span>
    </div>
    <div class="db-panel-body">
      <form method="post" action="{{ route('admin.hr.commission.rules.store') }}" class="hr-inline-form hr-rule-form">
        @csrf
        <input type="hidden" name="is_active" value="0">
        <label>Rule name *
          <input class="input" type="text" name="name" required maxlength="120" placeholder="e.g. Laptop 3% · Accessories ৳50" value="{{ old('name') }}" style="width:230px;">
        </label>
        <label>Applies to *
          <select class="select" name="scope" data-scope>
            @foreach ($scopes as $key => $label)
              <option value="{{ $key }}" @selected(old('scope', 'all') === $key)>{{ $label }}</option>
            @endforeach
          </select>
        </label>
        <label data-scope-wrap="category" style="display:none;">Category
          <select class="select" name="scope_id" data-scope-select="category" disabled>
            <option value="">— Pick category —</option>
            @foreach ($categories as $c)
              <option value="{{ $c->id }}">{{ $c->name }}</option>
            @endforeach
          </select>
        </label>
        <label data-scope-wrap="brand" style="display:none;">Brand
          <select class="select" name="scope_id" data-scope-select="brand" disabled>
            <option value="">— Pick brand —</option>
            @foreach ($brands as $b)
              <option value="{{ $b->id }}">{{ $b->name }}</option>
            @endforeach
          </select>
        </label>
        <label data-scope-wrap="product" style="display:none;">Product
          <select class="select" name="scope_id" data-scope-select="product" disabled style="max-width:280px;">
            <option value="">— Pick product —</option>
            @foreach ($products as $p)
              <option value="{{ $p->id }}">{{ $p->name }}</option>
            @endforeach
          </select>
        </label>
        <label>Type *
          <select class="select" name="type">
            @foreach ($types as $key => $label)
              <option value="{{ $key }}" @selected(old('type', 'percent') === $key)>{{ $label }}</option>
            @endforeach
          </select>
        </label>
        <label>Rate *
          <input class="input" type="number" name="rate" required min="0" step="0.01" value="{{ old('rate') }}" placeholder="0.00" style="width:110px;">
        </label>
        <label>Priority
          <input class="input" type="number" name="priority" min="0" max="1000" step="1" value="{{ old('priority', 0) }}" style="width:90px;">
        </label>
        <label>Starts
          <input class="input" type="date" name="starts_at" value="{{ old('starts_at') }}" style="width:150px;">
        </label>
        <label>Ends
          <input class="input" type="date" name="ends_at" value="{{ old('ends_at') }}" style="width:150px;">
        </label>
        <label>Note
          <input class="input" type="text" name="note" maxlength="255" value="{{ old('note') }}" placeholder="Optional" style="width:180px;">
        </label>
        <label class="hr-check" style="padding-bottom:8px;">
          <input type="checkbox" name="is_active" value="1" @checked(old('is_active', '1') === '1')> Active
        </label>
        <button class="btn btn-orange btn-sm" type="submit">+ Add Rule</button>
      </form>
      <p class="hr-sub" style="margin:8px 0 0;">Leave the dates empty for a rule that always applies. A percent rate is calculated on the line value after the order discount (the discount is spread over the lines by value). A fixed rate is paid per unit sold.</p>
    </div>
  </section>
  @endif

  <section class="db-panel">
    <div class="db-panel-head">
      <h2>Rules</h2>
      <span class="pill muted">{{ $rules->count() }} {{ \Illuminate\Support\Str::plural('rule', $rules->count()) }}</span>
    </div>
    <div class="db-table-wrap">
      <table class="db-table">
        <thead>
          <tr>
            <th>Rule</th>
            <th>Applies to</th>
            <th>Commission</th>
            <th>Window</th>
            <th class="hr-num">Priority</th>
            <th>Status</th>
            <th></th>
          </tr>
        </thead>
        <tbody>
          @forelse ($rules as $rule)
            <tr class="{{ ($rule->is_active && $rule->coversDate()) ? '' : 'hr-dim' }}">
              <td>
                <b>{{ $rule->name }}</b>
                @if ($rule->note)<span class="hr-sub">{{ $rule->note }}</span>@endif
              </td>
              <td>
                <span class="pill muted">{{ $rule->scopeLabel() }}</span>
                <span class="hr-sub" style="display:inline;">{{ $targets[$rule->id] ?? '' }}</span>
              </td>
              <td><b>{{ $rule->rateLabel() }}</b></td>
              <td>{{ $rule->windowLabel() }}</td>
              <td class="hr-num">{{ (int) $rule->priority }}</td>
              <td>
                @if (! $rule->is_active)
                  <span class="pill muted">Inactive</span>
                @elseif (! $rule->coversDate())
                  <span class="pill pending">Out of window</span>
                @else
                  <span class="pill success">Active</span>
                @endif
              </td>
              <td>
                @if ($canManage)
                <div class="hr-actions">
                  <button class="btn btn-ghost btn-sm" type="button" data-edit-toggle="cr-{{ $rule->id }}">Edit</button>
                  <form method="post" action="{{ route('admin.hr.commission.rules.toggle', $rule) }}" style="display:inline;">
                    @csrf
                    <button class="btn btn-ghost btn-sm" type="submit">{{ $rule->is_active ? 'Deactivate' : 'Activate' }}</button>
                  </form>
                  <form method="post" action="{{ route('admin.hr.commission.rules.destroy', $rule) }}" style="display:inline;" onsubmit="return confirm('Remove the rule “{{ $rule->name }}”? Past commission entries are kept.');">
                    @csrf
                    <button class="btn btn-ghost btn-sm" type="submit">Delete</button>
                  </form>
                </div>
                @endif
              </td>
            </tr>
            @if ($canManage)
            <tr class="hr-edit-row" id="cr-{{ $rule->id }}">
              <td colspan="7">
                <form method="post" action="{{ route('admin.hr.commission.rules.update', $rule) }}" class="hr-rule-form">
                  @csrf
                  <input type="hidden" name="is_active" value="0">
                  <label>Rule name *<input class="input" type="text" name="name" required maxlength="120" value="{{ $rule->name }}"></label>
                  <label>Applies to *
                    <select class="select" name="scope" data-scope>
                      @foreach ($scopes as $key => $label)
                        <option value="{{ $key }}" @selected($rule->scope === $key)>{{ $label }}</option>
                      @endforeach
                    </select>
                  </label>
                  <label data-scope-wrap="category" @if ($rule->scope !== 'category') style="display:none;" @endif>Category
                    <select class="select" name="scope_id" data-scope-select="category" @disabled($rule->scope !== 'category')>
                      <option value="">— Pick category —</option>
                      @foreach ($categories as $c)
                        <option value="{{ $c->id }}" @selected($rule->scope === 'category' && (int) $rule->scope_id === $c->id)>{{ $c->name }}</option>
                      @endforeach
                    </select>
                  </label>
                  <label data-scope-wrap="brand" @if ($rule->scope !== 'brand') style="display:none;" @endif>Brand
                    <select class="select" name="scope_id" data-scope-select="brand" @disabled($rule->scope !== 'brand')>
                      <option value="">— Pick brand —</option>
                      @foreach ($brands as $b)
                        <option value="{{ $b->id }}" @selected($rule->scope === 'brand' && (int) $rule->scope_id === $b->id)>{{ $b->name }}</option>
                      @endforeach
                    </select>
                  </label>
                  <label data-scope-wrap="product" @if ($rule->scope !== 'product') style="display:none;" @endif>Product
                    <select class="select" name="scope_id" data-scope-select="product" @disabled($rule->scope !== 'product') style="max-width:260px;">
                      <option value="">— Pick product —</option>
                      @foreach ($products as $p)
                        <option value="{{ $p->id }}" @selected($rule->scope === 'product' && (int) $rule->scope_id === $p->id)>{{ $p->name }}</option>
                      @endforeach
                    </select>
                  </label>
                  <label>Type
                    <select class="select" name="type">
                      @foreach ($types as $key => $label)
                        <option value="{{ $key }}" @selected($rule->type === $key)>{{ $label }}</option>
                      @endforeach
                    </select>
                  </label>
                  <label>Rate *<input class="input" type="number" name="rate" required min="0" step="0.01" value="{{ (float) $rule->rate }}" style="width:110px;"></label>
                  <label>Priority<input class="input" type="number" name="priority" min="0" max="1000" step="1" value="{{ (int) $rule->priority }}" style="width:90px;"></label>
                  <label>Starts<input class="input" type="date" name="starts_at" value="{{ $rule->starts_at?->format('Y-m-d') }}" style="width:150px;"></label>
                  <label>Ends<input class="input" type="date" name="ends_at" value="{{ $rule->ends_at?->format('Y-m-d') }}" style="width:150px;"></label>
                  <label>Note<input class="input" type="text" name="note" maxlength="255" value="{{ $rule->note }}"></label>
                  <label class="hr-check" style="padding-bottom:8px;"><input type="checkbox" name="is_active" value="1" @checked($rule->is_active)> Active</label>
                  <button class="btn btn-orange btn-sm" type="submit">Save</button>
                </form>
              </td>
            </tr>
            @endif
          @empty
            <tr><td colspan="7" class="hr-empty">No commission rules yet — add one above and POS sales will start earning commission for the “Sold by” staff member.</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </section>
@endsection

@push('scripts')
<script>
  (function () {
    function syncScope(form) {
      var scopeEl = form.querySelector('[data-scope]');
      if (!scopeEl) return;
      var scope = scopeEl.value;
      form.querySelectorAll('[data-scope-wrap]').forEach(function (wrap) {
        var on = wrap.getAttribute('data-scope-wrap') === scope;
        wrap.style.display = on ? '' : 'none';
        var sel = wrap.querySelector('[data-scope-select]');
        if (sel) sel.disabled = !on;
      });
    }
    document.querySelectorAll('.hr-rule-form').forEach(function (form) {
      var scopeEl = form.querySelector('[data-scope]');
      if (scopeEl) scopeEl.addEventListener('change', function () { syncScope(form); });
      syncScope(form);
    });

    document.querySelectorAll('[data-edit-toggle]').forEach(function (btn) {
      btn.addEventListener('click', function () {
        var row = document.getElementById(btn.getAttribute('data-edit-toggle'));
        if (row) row.classList.toggle('open');
      });
    });
  })();
</script>
@endpush
