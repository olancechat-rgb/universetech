@extends('layouts.admin')
@section('title', 'Transactions — Universe Tech Admin')

@section('content')
  @php
    use App\Models\PaymentGateway;
    use App\Support\ProductCard;
    use App\Support\Clock;

    $statusLabels = [
        'pending' => 'Pending',
        'awaiting_verification' => 'Awaiting verification',
        'paid' => 'Paid',
        'failed' => 'Failed',
        'cancelled' => 'Cancelled',
        'refunded' => 'Refunded',
    ];
    $allCount = collect($statusCounts)->sum();
    $hasFilter = $search !== '' || $gateway !== '' || $status !== null || $from || $to;
  @endphp

  <div class="db-page-head">
    <div>
      <h1>Transactions</h1>
      <p>Every payment attempt across the marketplace — {{ $allCount }} total. Manual bKash / Nagad / bank submissions land here for verification.</p>
    </div>
    <div style="display:flex;gap:8px;flex-wrap:wrap;">
      <a class="btn btn-orange btn-sm" href="{{ route('admin.transactions', ['status' => 'awaiting_verification']) }}">Awaiting verification @if ($stats['awaiting'] > 0)<span class="ad-quick-count" style="margin-left:6px;">{{ $stats['awaiting'] }}</span>@endif</a>
      <a class="btn btn-sm" href="{{ route('admin.settings.payments') }}">Payment Gateways</a>
    </div>
  </div>

  <div class="stat-grid">
    <div class="stat-card"><span class="stat-ico orange">⏳</span><span><span class="stat-value">{{ number_format($stats['awaiting']) }}</span><br><span class="stat-label">Awaiting verification</span></span></div>
    <div class="stat-card"><span class="stat-ico green">✓</span><span><span class="stat-value">{{ ProductCard::money($stats['paid_today_sum']) }}</span><br><span class="stat-label">Paid today · {{ number_format($stats['paid_today_count']) }} {{ \Illuminate\Support\Str::plural('payment', $stats['paid_today_count']) }}</span></span></div>
    <div class="stat-card"><span class="stat-ico blue">৳</span><span><span class="stat-value">{{ number_format($statusCounts['paid'] ?? 0) }}</span><br><span class="stat-label">Paid (all time)</span></span></div>
    <div class="stat-card"><span class="stat-ico red">↩</span><span><span class="stat-value">{{ ProductCard::money($stats['refunded_sum']) }}</span><br><span class="stat-label">Refunded · {{ number_format($stats['refunded_count']) }} {{ \Illuminate\Support\Str::plural('payment', $stats['refunded_count']) }}</span></span></div>
  </div>

  <section class="db-panel">
    <div class="db-tabs">
      <a class="{{ $status === null ? 'active' : '' }}" href="{{ route('admin.transactions', array_filter(['gateway' => $gateway, 'q' => $search, 'from' => $from, 'to' => $to])) }}">All <span class="badge-count">{{ $allCount }}</span></a>
      @foreach ($statuses as $st)
        <a class="{{ $status === $st ? 'active' : '' }}" href="{{ route('admin.transactions', array_filter(['status' => $st, 'gateway' => $gateway, 'q' => $search, 'from' => $from, 'to' => $to])) }}">{{ $statusLabels[$st] ?? ucfirst($st) }} @if (($statusCounts[$st] ?? 0) > 0)<span class="badge-count">{{ $statusCounts[$st] }}</span>@endif</a>
      @endforeach
    </div>

    <form class="filter-row" method="get" action="{{ route('admin.transactions') }}">
      @if ($status)<input type="hidden" name="status" value="{{ $status }}">@endif
      <input class="input" type="search" name="q" value="{{ $search }}" placeholder="Search TrxID, sender number, reference, order no, customer…" style="min-width:260px;">
      <select class="select" name="gateway">
        <option value="">All gateways</option>
        @foreach ($gateways as $code)
          <option value="{{ $code }}" {{ $gateway === $code ? 'selected' : '' }}>{{ PaymentGateway::label($code) }}</option>
        @endforeach
      </select>
      <label style="font-size:12.5px;color:#69707c;display:flex;align-items:center;gap:5px;">From <input class="input" type="date" name="from" value="{{ $from }}" style="width:auto;"></label>
      <label style="font-size:12.5px;color:#69707c;display:flex;align-items:center;gap:5px;">To <input class="input" type="date" name="to" value="{{ $to }}" style="width:auto;"></label>
      <button class="btn btn-sm" type="submit">Filter</button>
      @if ($hasFilter)
        <a class="btn btn-ghost btn-sm" href="{{ route('admin.transactions') }}">Reset</a>
      @endif
    </form>

    <div class="db-table-wrap">
      <table class="db-table">
        <thead>
          <tr>
            <th>Payment</th>
            <th>Order</th>
            <th>Gateway</th>
            <th>Amount</th>
            <th>Status</th>
            <th>TrxID / Sender</th>
            <th>Time</th>
            <th></th>
          </tr>
        </thead>
        <tbody>
          @forelse ($payments as $p)
            <tr>
              <td><a href="{{ route('admin.transactions.show', $p) }}"><b>#{{ $p->id }}</b></a></td>
              <td>
                @if ($p->order)
                  <a href="{{ route('admin.orders.show', $p->order) }}"><b>{{ $p->order->order_no }}</b></a><br>
                  <span style="font-size:12px;color:#69707c;">{{ \Illuminate\Support\Str::limit($p->order->customer_name, 18) }} · {{ $p->order->customer_phone }}</span>
                @else
                  <span style="color:#69707c;">—</span>
                @endif
              </td>
              <td>{{ $p->gatewayLabel() }}</td>
              <td class="num"><b>{{ ProductCard::money($p->amount) }}</b></td>
              <td><span class="pill {{ $p->statusClass() }}">{{ $p->statusLabel() }}</span></td>
              <td>
                @if ($p->transaction_id)<span style="font-family:ui-monospace,Consolas,monospace;font-size:12.5px;">{{ $p->transaction_id }}</span><br>@endif
                @if ($p->sender_number)<span style="font-size:12px;color:#69707c;">{{ $p->sender_number }}</span>@elseif (! $p->transaction_id)<span style="color:#69707c;">—</span>@endif
              </td>
              <td>{{ Clock::display($p->created_at, 'd M, h:i A') }}</td>
              <td><a class="btn btn-ghost btn-sm" href="{{ route('admin.transactions.show', $p) }}">View</a></td>
            </tr>
          @empty
            <tr><td colspan="8" style="text-align:center;padding:30px;color:#69707c;">No transactions match.</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
    @include('partials.pagination', ['paginator' => $payments])
  </section>
@endsection
