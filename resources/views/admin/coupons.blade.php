@extends('layouts.admin')
@section('title', 'Coupons — Universe Tech Admin')

@push('styles')
<style>
    .cp-layout { display: grid; grid-template-columns: 350px 1fr; gap: 14px; align-items: start; }
    .cp-form { display: grid; gap: 10px; }
    .cp-form label { font-size: 12.5px; font-weight: 700; color: #3d4650; }
    .cp-two { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; }
    .cp-edit-row { display: none; }
    .cp-edit-row.open { display: table-row; }
    .cp-edit-row > td { background: #f7f9fb; padding: 13px 14px !important; white-space: normal !important; }
    .cp-edit-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(118px, 1fr)); gap: 9px 10px; align-items: end; }
    .cp-edit-grid label { display: block; font-size: 11.5px; font-weight: 700; color: #5f6874; margin-bottom: 3px; }
    .cp-edit-actions { display: flex; gap: 6px; align-items: end; }
    .cp-code { font-weight: 800; color: #1b3a57; }
    .cp-muted { color: #7b8490; font-size: 12px; }
    .cp-acts { white-space: nowrap; text-align: right; }
    .cp-acts form { display: inline; }
    .cp-del { color: var(--red); }
    @media (max-width: 1100px) { .cp-layout { grid-template-columns: 1fr; } }
</style>
@endpush

@section('content')
  <div class="db-page-head">
    <div>
      <h1>Coupons</h1>
      <p>Discount codes customers can apply at checkout — {{ $coupons->total() }} total</p>
    </div>
  </div>

  <div class="cp-layout">
    <section class="db-panel">
      <div class="db-panel-head"><h2>New Coupon</h2></div>
      <form class="db-panel-body cp-form" method="post" action="{{ route('admin.coupons.store') }}">
        @csrf
        <label>Code <input class="input" type="text" name="code" required maxlength="20" placeholder="e.g. UTSAVE10" style="text-transform:uppercase;margin-top:4px;"></label>
        <div class="cp-two">
          <label>Type
            <select class="select" name="type" style="margin-top:4px;">
              <option value="fixed">Fixed {{ \App\Support\Money::symbol() }}</option>
              <option value="percent">Percent %</option>
              <option value="freeship">Free delivery</option>
            </select>
          </label>
          <label>Value <input class="input" type="number" name="value" min="0" step="0.01" placeholder="10" style="margin-top:4px;"></label>
        </div>
        <label>Min order ({{ \App\Support\Money::symbol() }}) <input class="input" type="number" name="min_order_amount" min="0" step="0.01" placeholder="0" style="margin-top:4px;"></label>
        <label>Max discount ({{ \App\Support\Money::symbol() }}) (percent only) <input class="input" type="number" name="max_discount" min="0" step="0.01" placeholder="500" style="margin-top:4px;"></label>
        <div class="cp-two">
          <label>Usage limit <input class="input" type="number" name="usage_limit" min="1" placeholder="100" style="margin-top:4px;"></label>
          <label>Per user <input class="input" type="number" name="per_user_limit" min="1" placeholder="1" style="margin-top:4px;"></label>
        </div>
        <div class="cp-two">
          <label>Starts <input class="input" type="date" name="starts_at" style="margin-top:4px;"></label>
          <label>Expires <input class="input" type="date" name="expires_at" style="margin-top:4px;"></label>
        </div>
        <button class="btn btn-orange" type="submit">Create Coupon</button>
      </form>
    </section>

    <section class="db-panel">
      <div class="db-panel-head">
        <h2>Existing Coupons</h2>
        <span class="pill muted">{{ $coupons->total() }} total</span>
      </div>
      <div class="db-table-wrap">
        <table class="db-table">
          <thead><tr><th>Code</th><th>Discount</th><th>Min order</th><th>Used</th><th>Window</th><th>Status</th><th></th></tr></thead>
          <tbody>
            @forelse ($coupons as $coupon)
              <tr>
                <td><span class="cp-code">{{ $coupon->code }}</span></td>
                <td>
                  @if ($coupon->type === 'fixed'){{ \App\Support\ProductCard::money($coupon->value) }}
                  @elseif ($coupon->type === 'percent'){{ rtrim(rtrim(number_format($coupon->value, 1), '0'), '.') }}% @if ($coupon->max_discount)<br><span class="cp-muted">max {{ \App\Support\ProductCard::money($coupon->max_discount) }}</span>@endif
                  @else{{ 'Free delivery' }}@endif
                </td>
                <td>{{ (float) $coupon->min_order_amount > 0 ? \App\Support\ProductCard::money($coupon->min_order_amount) : '—' }}</td>
                <td>{{ $coupon->used_count }}@if ($coupon->usage_limit)<span class="cp-muted">/{{ $coupon->usage_limit }}</span>@endif</td>
                <td style="font-size:12.5px;">{{ ($coupon->starts_at ? \App\Support\Clock::display($coupon->starts_at, 'd M') : '∞') }} → {{ ($coupon->expires_at ? \App\Support\Clock::display($coupon->expires_at, 'd M y') : '∞') }}</td>
                <td><span class="pill {{ $coupon->is_active ? 'success' : 'danger' }}">{{ $coupon->is_active ? 'Active' : 'Off' }}</span></td>
                <td class="cp-acts">
                  <button class="btn btn-ghost btn-sm" type="button" onclick="var r=this.closest('tr').nextElementSibling; r.classList.toggle('open');">Edit</button>
                  <form method="post" action="{{ route('admin.coupons.toggle', $coupon) }}">
                    @csrf
                    <button class="btn btn-ghost btn-sm" type="submit">{{ $coupon->is_active ? 'Disable' : 'Enable' }}</button>
                  </form>
                  <form method="post" action="{{ route('admin.coupons.destroy', $coupon) }}" onsubmit="return confirm('Delete coupon {{ $coupon->code }}?');">
                    @csrf
                    @method('DELETE')
                    <button class="btn btn-ghost btn-sm cp-del" type="submit">Del</button>
                  </form>
                </td>
              </tr>
              <tr class="cp-edit-row">
                <td colspan="7">
                  <form class="cp-edit-grid" method="post" action="{{ route('admin.coupons.update', $coupon) }}">
                    @csrf
                    <div><label>Code</label><input class="input" type="text" name="code" value="{{ $coupon->code }}" maxlength="30" required style="text-transform:uppercase;"></div>
                    <div><label>Type</label><select class="select" name="type">
                      <option value="fixed" {{ $coupon->type === 'fixed' ? 'selected' : '' }}>Fixed</option>
                      <option value="percent" {{ $coupon->type === 'percent' ? 'selected' : '' }}>Percent</option>
                      <option value="freeship" {{ $coupon->type === 'freeship' ? 'selected' : '' }}>Freeship</option>
                    </select></div>
                    <div><label>Value</label><input class="input" type="number" name="value" value="{{ $coupon->value }}" min="0" step="0.01"></div>
                    <div><label>Min order ({{ \App\Support\Money::symbol() }})</label><input class="input" type="number" name="min_order_amount" value="{{ $coupon->min_order_amount }}" min="0" step="0.01"></div>
                    <div><label>Max discount ({{ \App\Support\Money::symbol() }})</label><input class="input" type="number" name="max_discount" value="{{ $coupon->max_discount }}" min="0" step="0.01"></div>
                    <div><label>Usage limit</label><input class="input" type="number" name="usage_limit" value="{{ $coupon->usage_limit }}" min="1"></div>
                    <div><label>Per user</label><input class="input" type="number" name="per_user_limit" value="{{ $coupon->per_user_limit }}" min="1"></div>
                    <div><label>Starts</label><input class="input" type="date" name="starts_at" value="{{ \App\Support\Clock::display($coupon->starts_at, 'Y-m-d') }}"></div>
                    <div><label>Expires</label><input class="input" type="date" name="expires_at" value="{{ \App\Support\Clock::display($coupon->expires_at, 'Y-m-d') }}"></div>
                    <div class="cp-edit-actions"><button class="btn btn-sm" type="submit">Save Changes</button></div>
                  </form>
                </td>
              </tr>
            @empty
              <tr><td colspan="7" style="text-align:center;padding:34px;color:#69707c;">No coupons yet — create the first one.</td></tr>
            @endforelse
          </tbody>
        </table>
      </div>
      @include('partials.pagination', ['paginator' => $coupons])
    </section>
  </div>
@endsection
