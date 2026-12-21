@extends('layouts.dashboard', ['dashSection' => 'admin'])
@section('title', 'Coupons — Universe Tech Admin')

@section('content')
  <div class="db-page-head">
    <div>
      <h1>Coupons</h1>
      <p>Discount codes customers can apply at checkout — {{ $coupons->total() }} total</p>
    </div>
  </div>

  <div style="display:grid;grid-template-columns:350px 1fr;gap:16px;align-items:start;">
    <section class="db-panel">
      <div class="db-panel-head"><h2>New Coupon</h2></div>
      <form class="db-panel-body" style="display:grid;gap:10px;" method="post" action="{{ route('admin.coupons.store') }}">
        @csrf
        <label>Code <input class="input" type="text" name="code" required maxlength="20" placeholder="e.g. UTSAVE10" style="text-transform:uppercase;margin-top:4px;"></label>
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;">
          <label>Type
            <select class="select" name="type" style="margin-top:4px;">
              <option value="fixed">Fixed ৳</option>
              <option value="percent">Percent %</option>
              <option value="freeship">Free delivery</option>
            </select>
          </label>
          <label>Value <input class="input" type="number" name="value" min="0" step="0.01" placeholder="10" style="margin-top:4px;"></label>
        </div>
        <label>Min order ৳ <input class="input" type="number" name="min_order_amount" min="0" step="0.01" placeholder="0" style="margin-top:4px;"></label>
        <label>Max discount ৳ (percent only) <input class="input" type="number" name="max_discount" min="0" step="0.01" placeholder="500" style="margin-top:4px;"></label>
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;">
          <label>Usage limit <input class="input" type="number" name="usage_limit" min="1" placeholder="100" style="margin-top:4px;"></label>
          <label>Per user <input class="input" type="number" name="per_user_limit" min="1" placeholder="1" style="margin-top:4px;"></label>
        </div>
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;">
          <label>Starts <input class="input" type="date" name="starts_at" style="margin-top:4px;"></label>
          <label>Expires <input class="input" type="date" name="expires_at" style="margin-top:4px;"></label>
        </div>
        <button class="btn btn-orange" type="submit">Create Coupon</button>
      </form>
    </section>

    <section class="db-panel">
      <div class="db-table-wrap">
        <table class="db-table">
          <thead><tr><th>Code</th><th>Discount</th><th>Min order</th><th>Used</th><th>Window</th><th>Status</th><th></th></tr></thead>
          <tbody>
            @forelse ($coupons as $coupon)
              <tr>
                <td>
                  <form method="post" action="{{ route('admin.coupons.update', $coupon) }}" style="display:flex;gap:6px;align-items:center;">
                    @csrf
                    <input class="input" type="text" name="code" value="{{ $coupon->code }}" maxlength="20" style="width:120px;text-transform:uppercase;font-weight:700;">
                    <select class="select" name="type" style="width:90px;">
                      <option value="fixed" {{ $coupon->type === 'fixed' ? 'selected' : '' }}>Fixed</option>
                      <option value="percent" {{ $coupon->type === 'percent' ? 'selected' : '' }}>Percent</option>
                      <option value="freeship" {{ $coupon->type === 'freeship' ? 'selected' : '' }}>Freeship</option>
                    </select>
                    <input class="input" type="number" name="value" value="{{ $coupon->value }}" min="0" step="0.01" style="width:80px;">
                    <button class="btn btn-ghost btn-sm" type="submit" title="Save edits">Save</button>
                  </form>
                </td>
                <td class="num">
                  @if ($coupon->type === 'fixed'){{ \App\Support\ProductCard::money($coupon->value) }}
                  @elseif ($coupon->type === 'percent'){{ rtrim(rtrim(number_format($coupon->value, 1), '0'), '.') }}% @if ($coupon->max_discount)<span style="font-size:11.5px;color:#69707c;">(max {{ \App\Support\ProductCard::money($coupon->max_discount) }})</span>@endif
                  @else{{ 'Free delivery' }}@endif
                </td>
                <td class="num">{{ (float) $coupon->min_order_amount > 0 ? \App\Support\ProductCard::money($coupon->min_order_amount) : '—' }}</td>
                <td>{{ $coupon->used_count }}@if ($coupon->usage_limit)/{{ $coupon->usage_limit }}@endif</td>
                <td style="font-size:12.5px;">{{ $coupon->starts_at?->format('d M') ?? '∞' }} → {{ $coupon->expires_at?->format('d M y') ?? '∞' }}</td>
                <td><span class="pill {{ $coupon->is_active ? 'success' : 'danger' }}">{{ $coupon->is_active ? 'Active' : 'Off' }}</span></td>
                <td style="white-space:nowrap;">
                  <form method="post" action="{{ route('admin.coupons.toggle', $coupon) }}" style="display:inline;">
                    @csrf
                    <button class="btn btn-ghost btn-sm" type="submit">{{ $coupon->is_active ? 'Disable' : 'Enable' }}</button>
                  </form>
                  <form method="post" action="{{ route('admin.coupons.destroy', $coupon) }}" style="display:inline;" onsubmit="return confirm('Delete coupon {{ $coupon->code }}?');">
                    @csrf
                    @method('DELETE')
                    <button class="btn btn-ghost btn-sm" type="submit" style="color:var(--red);">Del</button>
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
