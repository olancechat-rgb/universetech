<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Receipt {{ $order->order_no }} — Universe Tech</title>
  <style>
    @page { size: 80mm auto; margin: 0; }
    * { box-sizing: border-box; }
    html, body { margin: 0; padding: 0; }
    body { font-family: 'Courier New', ui-monospace, Menlo, monospace; font-size: 12px; color: #000; background: #eef0f3; }
    .rc-toolbar { position: sticky; top: 0; z-index: 5; display: flex; gap: 8px; justify-content: center; padding: 10px; background: #1f2937; }
    .rc-toolbar button { font-family: 'Segoe UI', Arial, sans-serif; font-size: 13px; font-weight: 700; padding: 8px 18px; border-radius: 7px; border: 1px solid #374151; background: #111827; color: #fff; cursor: pointer; }
    .rc-toolbar button.primary { background: #24a148; border-color: #24a148; }
    .rc-paper { width: 80mm; margin: 12px auto 30px; background: #fff; padding: 5mm 4mm 6mm; box-shadow: 0 4px 18px rgba(0, 0, 0, .15); }
    .rc-center { text-align: center; }
    .rc-shop { font-size: 16px; font-weight: 700; letter-spacing: .3px; }
    .rc-line { font-size: 11px; line-height: 1.5; }
    .rc-rule { border: 0; border-top: 1px dashed #000; margin: 6px 0; }
    .rc-meta { display: flex; justify-content: space-between; gap: 8px; font-size: 11px; line-height: 1.65; }
    .rc-meta span:last-child, .rc-meta b { text-align: right; }
    .rc-items { width: 100%; border-collapse: collapse; font-size: 11px; }
    .rc-items th { text-align: left; font-weight: 700; padding: 2px 0; border-bottom: 1px dashed #000; font-size: 10px; text-transform: uppercase; }
    .rc-items td { padding: 3px 0; vertical-align: top; }
    .rc-items .r { text-align: right; white-space: nowrap; padding-left: 6px; }
    .rc-name { font-weight: 700; }
    .rc-sub { font-size: 10px; color: #333; }
    .rc-totals { font-size: 12px; }
    .rc-total-row { display: flex; justify-content: space-between; gap: 8px; padding: 2px 0; }
    .rc-total-row.grand { font-size: 16px; font-weight: 700; border-top: 1px dashed #000; border-bottom: 1px dashed #000; padding: 5px 0; margin: 4px 0; }
    .rc-paid { font-size: 11px; }
    .rc-footer { text-align: center; font-size: 11px; line-height: 1.55; margin-top: 5px; }
    .rc-badge { display: inline-block; border: 1px solid #000; padding: 0 5px; font-size: 10px; font-weight: 700; letter-spacing: .6px; }
    @media print {
      body { background: #fff; }
      .rc-toolbar { display: none; }
      .rc-paper { width: auto; margin: 0; padding: 0 2mm; box-shadow: none; }
    }
  </style>
</head>
<body>
  <div class="rc-toolbar">
    <button type="button" class="primary" onclick="window.print()">Print Receipt</button>
    <button type="button" onclick="window.close()">Close</button>
  </div>

  <div class="rc-paper">
    <div class="rc-center">
      @php
        $header = $headerLines;
        $shopName = count($header) ? $header[0] : \App\Models\Setting::get('site_name', 'Universe Tech');
      @endphp
      <div class="rc-shop">{{ $shopName }}</div>
      @foreach (array_slice($header, 1) as $line)
        <div class="rc-line">{{ $line }}</div>
      @endforeach
      @if (count($header) <= 1 && $hotline !== '')
        <div class="rc-line">Hotline: {{ $hotline }}</div>
      @endif
    </div>

    <hr class="rc-rule">

    <div class="rc-meta"><span>Order</span><b>{{ $order->order_no }}</b></div>
    <div class="rc-meta"><span>Date</span><span>{{ \App\Support\Clock::display($order->placed_at ?? $order->created_at, 'd M Y, h:i A') }}</span></div>
    <div class="rc-meta"><span>Cashier</span><span>{{ $order->creator?->name ?? '—' }}</span></div>
    @if ($order->posShift)
      <div class="rc-meta"><span>Shift</span><span>{{ $order->posShift->shift_no }}</span></div>
    @endif
    <div class="rc-meta"><span>Customer</span><span>{{ $order->customer_name }}@if ((string) $order->customer_phone !== '') · {{ $order->customer_phone }}@endif</span></div>

    <hr class="rc-rule">

    <table class="rc-items">
      <thead>
        <tr><th>Item</th><th class="r">Qty</th><th class="r">Price</th><th class="r">Total</th></tr>
      </thead>
      <tbody>
        @foreach ($order->items as $item)
          <tr>
            <td>
              <div class="rc-name">{{ $item->name }}</div>
              @if ($item->model_number)<div class="rc-sub">{{ $item->model_number }}</div>@endif
            </td>
            <td class="r">{{ $item->quantity }}</td>
            <td class="r">{{ number_format((float) $item->unit_price, 2) }}</td>
            <td class="r">{{ number_format((float) $item->line_total, 2) }}</td>
          </tr>
        @endforeach
      </tbody>
    </table>

    <hr class="rc-rule">

    @php
      $paidTotal = (float) $order->payments->sum('amount');
      $cashPaid = (float) $order->payments->where('method', 'cash')->sum('amount');
      $change = max(0.0, round($paidTotal - (float) $order->total, 2));
    @endphp

    <div class="rc-totals">
      <div class="rc-total-row"><span>Subtotal</span><span>{{ number_format((float) $order->subtotal, 2) }}</span></div>
      @if ((float) $order->discount > 0)
        <div class="rc-total-row"><span>Discount</span><span>− {{ number_format((float) $order->discount, 2) }}</span></div>
      @endif
      <div class="rc-total-row grand"><span>TOTAL</span><span>{{ \App\Support\Money::format($order->total) }}</span></div>
    </div>

    <div class="rc-paid">
      @foreach ($order->payments as $payment)
        <div class="rc-total-row">
          <span>Paid · {{ strtoupper($payment->method) }}@if ($payment->reference) ({{ $payment->reference }})@endif</span>
          <span>{{ number_format((float) $payment->amount, 2) }}</span>
        </div>
      @endforeach
      @if ($change > 0)
        <div class="rc-total-row"><span>Cash received</span><span>{{ number_format($cashPaid, 2) }}</span></div>
        <div class="rc-total-row"><b>Change</b><b>{{ number_format($change, 2) }}</b></div>
      @endif
    </div>

    <hr class="rc-rule">

    @if ($returnPolicy !== '')
      <div class="rc-footer">{{ $returnPolicy }}</div>
    @endif
    @if ($footerText !== '')
      <div class="rc-footer">{{ $footerText }}</div>
    @endif
    <div class="rc-footer"><span class="rc-badge">POS SALE</span></div>
    @if ($order->status === \App\Models\Order::STATUS_RETURNED)
      <div class="rc-footer"><b>*** RETURNED ***</b></div>
    @endif
  </div>

  @if ($autoPrint || request()->boolean('print'))
    <script>
      window.addEventListener('load', function () {
        setTimeout(function () { window.print(); }, 300);
      });
    </script>
  @endif
</body>
</html>
