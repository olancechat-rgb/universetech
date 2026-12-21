@extends('layouts.admin')
@section('title', 'Order Statuses — Universe Tech Admin')

@push('styles')
<style>
    .os-dot { display: inline-block; width: 10px; height: 10px; border-radius: 50%; flex: none; }
    .os-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 10px 12px; align-items: end; }
    .os-grid > .os-span { grid-column: 1 / -1; }
    .os-grid label, .os-edit-grid label { display: block; font-size: 11.5px; font-weight: 700; color: #5f6874; margin-bottom: 4px; }
    .os-color-row { display: flex; flex-wrap: wrap; align-items: center; gap: 7px; }
    .os-sw { width: 26px; height: 26px; border-radius: 50%; border: 2px solid #fff; box-shadow: 0 0 0 1px #d5d9df; cursor: pointer; padding: 0; transition: transform .1s ease; }
    .os-sw:hover { transform: scale(1.08); }
    .os-sw.active { box-shadow: 0 0 0 2px #17191c; }
    .os-native { width: 36px; height: 30px; padding: 1px; border: 1px solid #d5d9df; border-radius: 8px; background: #fff; cursor: pointer; }
    .os-hex { width: 96px; font-family: ui-monospace, SFMono-Regular, Menlo, monospace; text-transform: lowercase; }
    .os-check { display: flex; align-items: center; gap: 7px; font-size: 13px; font-weight: 600; color: #2b3440; }
    .os-check input { width: 16px; height: 16px; }
    .os-row-key { font-family: ui-monospace, SFMono-Regular, Menlo, monospace; font-size: 12px; background: #f1f4f8; border: 1px solid #e2e7ee; border-radius: 6px; padding: 2px 7px; color: #334155; }
    .os-muted { color: #7b8490; font-size: 12px; }
    .os-acts { white-space: nowrap; text-align: right; }
    .os-acts form { display: inline; }
    .os-del { color: var(--red); }
    .os-del[disabled] { opacity: .35; cursor: not-allowed; }
    .os-edit-row { display: none; }
    .os-edit-row.open { display: table-row; }
    .os-edit-row > td { background: #f7f9fb; padding: 14px 16px !important; white-space: normal !important; }
    .os-edit-grid { display: grid; grid-template-columns: 1.4fr 1fr 120px; gap: 10px 12px; align-items: end; }
    .os-edit-grid .os-span { grid-column: 1 / -1; }
    .os-edit-title { font-size: 13px; font-weight: 800; color: #171b21; margin: 0 0 8px; }
    @media (max-width: 980px) { .os-grid, .os-edit-grid { grid-template-columns: 1fr; } }
</style>
@endpush

@section('content')
  <div class="db-page-head">
    <div>
      <h1>Order Statuses</h1>
      <p>Order pipeline states — colours, groups, sale counting and customer notifications. Used across the admin, vendor and account views.</p>
    </div>
    <a class="btn btn-ghost btn-sm" href="{{ route('admin.orders') }}">← Orders</a>
  </div>

  {{-- ===== New Status ===== --}}
  <section class="db-panel" style="margin-bottom:16px;">
    <div class="db-panel-head">
      <h2>New Status</h2>
      <span class="pill muted">{{ $statuses->count() }} statuses</span>
    </div>
    <div class="db-panel-body">
      <form method="post" action="{{ route('admin.order-statuses.store') }}" class="os-grid">
        @csrf
        <div>
          <label for="osName">Name *</label>
          <input class="input" id="osName" type="text" name="name" value="{{ old('name') }}" required maxlength="60" placeholder="e.g. Out for Delivery">
        </div>
        <div>
          <label for="osGroup">State group *</label>
          <select class="select" id="osGroup" name="state_group" required>
            @foreach ($groups as $gKey => $gLabel)
              <option value="{{ $gKey }}" @selected(old('state_group', 'in_progress') === $gKey)>{{ $gLabel }}</option>
            @endforeach
          </select>
        </div>
        <div class="os-span">
          <label>Colour *</label>
          <div class="os-color-row" data-os-color>
            @foreach ($palette as $hex)
              <button type="button" class="os-sw" data-color="{{ $hex }}" style="background: {{ $hex }};" title="{{ $hex }}" aria-label="Use {{ $hex }}"></button>
            @endforeach
            <input type="color" class="os-native" value="{{ $palette[1] }}" data-native aria-label="Custom colour picker">
            <input class="input os-hex" type="text" name="color" value="{{ old('color', $palette[1]) }}" required pattern="#[0-9a-fA-F]{6}" maxlength="7" data-hex placeholder="#rrggbb">
          </div>
        </div>
        <div>
          <label for="osSort">Sort order</label>
          <input class="input" id="osSort" type="number" name="sort_order" value="{{ old('sort_order', 10) }}" min="0" max="999">
        </div>
        <div style="display:flex;flex-wrap:wrap;gap:14px 18px;padding-bottom:6px;">
          <input type="hidden" name="is_active" value="0">
          <label class="os-check"><input type="checkbox" name="is_active" value="1" checked> Active</label>
          <label class="os-check"><input type="checkbox" name="counts_as_sale" value="1" @checked(old('counts_as_sale'))> Counts as sale</label>
          <label class="os-check"><input type="checkbox" name="notify_customer" value="1" @checked(old('notify_customer', true))> Notify customer</label>
        </div>
        <div class="os-span" style="display:flex;align-items:center;gap:12px;flex-wrap:wrap;">
          <button class="btn btn-orange" type="submit">Create Status</button>
          <span class="os-muted">The key is generated from the name (e.g. “Out for Delivery” → <code>out_for_delivery</code>) and never changes afterwards.</span>
        </div>
      </form>
    </div>
  </section>

  {{-- ===== Existing statuses ===== --}}
  <section class="db-panel">
    <div class="db-panel-head">
      <h2>Status Pipeline</h2>
      <span class="os-muted">Sale ✓ = completed orders in this status credit the hub wallet · Notify = customer is notified on every change</span>
    </div>
    <div class="db-table-wrap">
      <table class="db-table">
        <thead>
          <tr>
            <th>Status</th>
            <th>Key</th>
            <th>Group</th>
            <th>Sale</th>
            <th>Default</th>
            <th>Type</th>
            <th class="num">Sort</th>
            <th class="num">Orders</th>
            <th>Active</th>
            <th></th>
          </tr>
        </thead>
        <tbody>
          @forelse ($statuses as $status)
            @php
              $badge = app(\App\Services\OrderStatusService::class)->badge($status->key);
              $used = (int) ($usage[$status->key] ?? 0);
            @endphp
            <tr>
              <td>
                <span class="pill st-pill" style="{{ $badge['style'] }}"><span class="st-dot" style="background: {{ $status->color }};"></span>{{ $status->name }}</span>
                <div class="os-muted" style="margin-top:3px;font-family:ui-monospace,monospace;">{{ $status->color }}</div>
              </td>
              <td><span class="os-row-key">{{ $status->key }}</span></td>
              <td>{{ $groups[$status->state_group] ?? ucfirst($status->state_group) }}</td>
              <td>
                @if ($status->counts_as_sale)<span class="pill success">Sale ✓</span>@else<span class="os-muted">—</span>@endif
              </td>
              <td>
                @if ($status->is_default)<span class="pill info">Default</span>@else<span class="os-muted">—</span>@endif
              </td>
              <td>
                @if ($status->is_system)<span class="pill muted">System</span>@else<span class="pill pending">Custom</span>@endif
                <div class="os-muted" style="margin-top:3px;">{{ $status->notify_customer ? 'Notifies customer' : 'Silent' }}</div>
              </td>
              <td class="num">{{ $status->sort_order }}</td>
              <td class="num">{{ $used }}</td>
              <td><span class="pill {{ $status->is_active ? 'success' : 'danger' }}">{{ $status->is_active ? 'Active' : 'Paused' }}</span></td>
              <td class="os-acts">
                <button class="btn btn-ghost btn-sm" type="button" onclick="var r=this.closest('tr').nextElementSibling; r.classList.toggle('open');">Edit</button>
                <form method="post" action="{{ route('admin.order-statuses.toggle', $status) }}">
                  @csrf
                  <button class="btn btn-ghost btn-sm" type="submit">{{ $status->is_active ? 'Pause' : 'Activate' }}</button>
                </form>
                <form method="post" action="{{ route('admin.order-statuses.destroy', $status) }}" onsubmit="return confirm('Delete status “{{ $status->name }}”?');">
                  @csrf
                  @method('DELETE')
                  <button class="btn btn-ghost btn-sm os-del" type="submit" @disabled($status->is_system || $used > 0) title="{{ $status->is_system ? 'System statuses cannot be deleted — pause instead' : ($used > 0 ? 'Used by '.$used.' order(s) — pause instead' : 'Delete this status') }}">Del</button>
                </form>
              </td>
            </tr>
            <tr class="os-edit-row">
              <td colspan="10">
                <form method="post" action="{{ route('admin.order-statuses.update', $status) }}" class="os-edit-grid">
                  @csrf
                  <input type="hidden" name="is_active" value="0">
                  <div>
                    <label>Name *</label>
                    <input class="input" type="text" name="name" value="{{ $status->name }}" required maxlength="60">
                  </div>
                  <div>
                    <label>State group *</label>
                    <select class="select" name="state_group" required>
                      @foreach ($groups as $gKey => $gLabel)
                        <option value="{{ $gKey }}" @selected($status->state_group === $gKey)>{{ $gLabel }}</option>
                      @endforeach
                    </select>
                  </div>
                  <div>
                    <label>Sort order</label>
                    <input class="input" type="number" name="sort_order" value="{{ $status->sort_order }}" min="0" max="999">
                  </div>
                  <div class="os-span">
                    <label>Colour * — key <code>{{ $status->key }}</code> (immutable)</label>
                    <div class="os-color-row" data-os-color>
                      @foreach ($palette as $hex)
                        <button type="button" class="os-sw" data-color="{{ $hex }}" style="background: {{ $hex }};" title="{{ $hex }}" aria-label="Use {{ $hex }}"></button>
                      @endforeach
                      <input type="color" class="os-native" value="{{ $status->color }}" data-native aria-label="Custom colour picker">
                      <input class="input os-hex" type="text" name="color" value="{{ $status->color }}" required pattern="#[0-9a-fA-F]{6}" maxlength="7" data-hex placeholder="#rrggbb">
                    </div>
                  </div>
                  <div class="os-span" style="display:flex;flex-wrap:wrap;gap:14px 18px;align-items:center;">
                    <label class="os-check"><input type="checkbox" name="is_active" value="1" @checked($status->is_active)> Active</label>
                    <label class="os-check"><input type="checkbox" name="counts_as_sale" value="1" @checked($status->counts_as_sale)> Counts as sale</label>
                    <label class="os-check"><input type="checkbox" name="notify_customer" value="1" @checked($status->notify_customer)> Notify customer</label>
                    <button class="btn btn-orange btn-sm" type="submit" style="margin-left:auto;">Save Changes</button>
                  </div>
                </form>
              </td>
            </tr>
          @empty
            <tr><td colspan="10" style="text-align:center;padding:34px;color:#69707c;">No statuses yet — create the first one above.</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
    <div class="db-panel-body" style="border-top:1px solid #e4e7ec;display:grid;gap:6px;font-size:12.5px;color:#4b5563;line-height:1.5;">
      <div><b style="color:#171b21;">Pending group</b> — fresh orders waiting for the hub (default status for new orders).</div>
      <div><b style="color:#171b21;">In progress</b> — confirmed → packed → shipped; the hub advances orders through these keys.</div>
      <div><b style="color:#171b21;">Completed</b> — final states. “Counts as sale” adds COD collection + wallet credit when the order lands here.</div>
      <div><b style="color:#171b21;">Cancelled</b> — moving an order into a cancelled-group status returns its stock to the hub and refunds paid orders.</div>
    </div>
  </section>
@endsection

@push('scripts')
<script>
(function () {
  document.querySelectorAll('[data-os-color]').forEach(function (box) {
    var hex = box.querySelector('[data-hex]');
    var native = box.querySelector('[data-native]');
    var swatches = box.querySelectorAll('.os-sw');
    function paint(v) {
      v = (v || '').toLowerCase();
      if (!/^#[0-9a-f]{6}$/.test(v)) { return; }
      swatches.forEach(function (b) { b.classList.toggle('active', b.dataset.color === v); });
    }
    swatches.forEach(function (b) {
      b.addEventListener('click', function () {
        hex.value = b.dataset.color;
        native.value = b.dataset.color;
        paint(b.dataset.color);
      });
    });
    native.addEventListener('input', function () { hex.value = native.value; paint(native.value); });
    hex.addEventListener('input', function () {
      paint(hex.value);
      if (/^#[0-9a-f]{6}$/i.test(hex.value)) { native.value = hex.value.toLowerCase(); }
    });
    paint(hex.value);
  });
})();
</script>
@endpush
