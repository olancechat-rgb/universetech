@extends('layouts.admin')
@section('title', 'Return '.$order->order_no.' — Universe Tech Admin')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/pos.css') }}">
@endpush

@section('content')
  <div class="db-page-head">
    <div>
      <a class="back-link" href="{{ route('admin.pos.sales.show', ['order' => $order->order_no]) }}">&larr; Back to sale {{ $order->order_no }}</a>
      <h1>Return / Refund</h1>
      <p>Enter the quantity being returned. Stock goes back into <b>{{ $order->warehouse?->name ?? 'the sale warehouse' }}</b> (<span class="pos-mono">return_in</span>), the paid payments are refunded, and the sale is marked <b>Returned</b>.</p>
    </div>
  </div>

  <form method="post" action="{{ route('admin.pos.sales.return.store', ['order' => $order->order_no]) }}" id="posReturnForm">
    @csrf

    <section class="db-panel">
      <div class="db-panel-head">
        <h2>Items on {{ $order->order_no }}</h2>
        <span class="pill muted">Sold {{ \App\Support\Clock::display($order->placed_at ?? $order->created_at, 'd M Y, h:i A') }} · {{ $order->customer_name }}</span>
      </div>
      <div class="db-table-wrap">
        <table class="db-table">
          <thead>
            <tr>
              <th>Product</th>
              <th class="num">Unit price</th>
              <th class="num">Sold</th>
              <th class="num">Already returned</th>
              <th class="num">Returnable</th>
              <th class="num" style="width:130px;">Return qty</th>
              <th class="num">Refund</th>
            </tr>
          </thead>
          <tbody>
            @foreach ($order->items as $item)
              @php $remain = $remaining[$item->id] ?? 0; $done = (int) ($returned[$item->id] ?? 0); @endphp
              <tr class="{{ $remain <= 0 ? 'inv-dim' : '' }}">
                <td>
                  <div class="inv-prod-name">{{ $item->name }}</div>
                  @if ($item->model_number)<div class="inv-prod-meta pos-mono">{{ $item->model_number }}</div>@endif
                </td>
                <td class="num">{{ \App\Support\Money::format($item->unit_price) }}</td>
                <td class="num">{{ (int) $item->quantity }}</td>
                <td class="num">{{ $done }}</td>
                <td class="num"><b>{{ $remain }}</b></td>
                <td class="num">
                  @if ($remain > 0)
                    <input class="input pos-qty-input" type="number" name="qty[{{ $item->id }}]" min="0" max="{{ $remain }}" step="1"
                           value="{{ old('qty.'.$item->id, 0) }}" data-price="{{ (float) $item->unit_price }}" data-line="{{ $item->id }}">
                  @else
                    <span class="pos-sub">fully returned</span>
                  @endif
                </td>
                <td class="num" data-refund-line="{{ $item->id }}">—</td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>
      <div class="db-panel-body">
        <div class="pos-return-total">
          <span>Total refund (paid out in cash from the drawer)</span>
          <b id="posReturnTotal">{{ \App\Support\Money::format(0) }}</b>
        </div>
      </div>
    </section>

    <section class="db-panel">
      <div class="db-panel-head"><h2>Reason &amp; Note</h2></div>
      <div class="db-panel-body inv-stack">
        <label class="pos-field">
          <span>Reason</span>
          <select class="select" name="reason">
            <option value="">— Select a reason —</option>
            @foreach ($reasons as $r)
              <option value="{{ $r }}" @selected(old('reason') === $r)>{{ $r }}</option>
            @endforeach
          </select>
        </label>
        <label class="pos-field">
          <span>Note (optional)</span>
          <textarea class="textarea" name="note" rows="2" maxlength="500" placeholder="Anything the accounts team should know about this return">{{ old('note') }}</textarea>
        </label>
        <div class="pos-head-actions">
          <a class="btn btn-ghost" href="{{ route('admin.pos.sales.show', ['order' => $order->order_no]) }}">Cancel</a>
          <button class="btn btn-orange" type="submit" id="posReturnSubmit">Process Return &amp; Refund</button>
        </div>
        <p class="pos-sub" style="margin:0;">Only POS sales can be returned here. Online (web) order returns continue to use the RMA flow.</p>
      </div>
    </section>
  </form>

  @if ($returns->isNotEmpty())
    <section class="db-panel">
      <div class="db-panel-head"><h2>Earlier returns on this sale</h2></div>
      <div class="db-table-wrap">
        <table class="db-table">
          <thead><tr><th>Return</th><th>When</th><th>Items</th><th class="num">Refund</th></tr></thead>
          <tbody>
            @foreach ($returns as $ret)
              <tr>
                <td class="pos-mono">{{ $ret->return_no }}</td>
                <td>{{ \App\Support\Clock::display($ret->returned_at ?? $ret->created_at, 'd M Y, h:i A') }}</td>
                <td>{{ $ret->items->sum('quantity') }} {{ \Illuminate\Support\Str::plural('unit', $ret->items->sum('quantity')) }}</td>
                <td class="num">{{ \App\Support\Money::format($ret->amount) }}</td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>
    </section>
  @endif
@endsection

@push('scripts')
<script>window.UT = { currency: @json(\App\Support\Money::jsConfig()) };</script>
<script src="{{ asset('js/money.js') }}"></script>
<script>
  (function () {
    var form = document.getElementById('posReturnForm');
    if (!form) return;
    var inputs = form.querySelectorAll('input.pos-qty-input');
    var totalEl = document.getElementById('posReturnTotal');
    var submit = document.getElementById('posReturnSubmit');

    function money(v) {
      if (window.UT && window.UT.money) return window.UT.money(v);
      return '৳' + Number(v).toLocaleString('en-IN');
    }
    function refresh() {
      var total = 0, any = false;
      inputs.forEach(function (inp) {
        var max = parseInt(inp.getAttribute('max'), 10) || 0;
        var q = parseInt(inp.value, 10) || 0;
        if (q < 0) { q = 0; inp.value = 0; }
        if (q > max) { q = max; inp.value = max; }
        var refund = q * (parseFloat(inp.dataset.price) || 0);
        var cell = form.querySelector('[data-refund-line="' + inp.dataset.line + '"]');
        if (cell) cell.textContent = q > 0 ? money(refund) : '—';
        total += refund;
        if (q > 0) any = true;
      });
      totalEl.textContent = money(total);
      submit.disabled = !any;
    }
    inputs.forEach(function (inp) { inp.addEventListener('input', refresh); inp.addEventListener('change', refresh); });
    refresh();
  })();
</script>
@endpush
