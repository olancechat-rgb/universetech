@extends('layouts.admin')
@section('title', 'Consignment '.$consignment->trackingLabel().' — '.$consignment->courier_name.' — Universe Tech Admin')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/courier.css') }}">
@endpush

@section('content')
  @php
    $canManage = auth('admin')->user()?->role?->hasPermission('courier.manage');
    $c = $consignment;
    $order = $c->order;
    $toneClass = ['info' => 'info', 'pending' => 'pending', 'warn' => 'pending', 'success' => 'success', 'danger' => 'danger', 'muted' => 'muted'];
    $pretty = function ($payload) {
        if (! is_array($payload) || $payload === []) return null;
        return json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    };
  @endphp

  <a class="back-link" href="{{ route('admin.couriers.consignments') }}">
    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M15 5l-7 7 7 7"/></svg>
    Back to Consignments
  </a>

  <div class="db-page-head">
    <div>
      <h1>Consignment <span class="cr-code" style="font-size:16px;vertical-align:middle;">{{ $c->trackingLabel() }}</span>
        <span class="pill {{ $toneClass[$c->statusTone()] ?? 'muted' }}" style="vertical-align:middle;margin-left:6px;">{{ $c->statusLabel() }}</span>
      </h1>
      <p>{{ $c->courier_name }} · booked {{ \App\Support\Clock::display($c->booked_at ?? $c->created_at, 'd M Y, h:i A') }}@if ($order) · order <a href="{{ route('admin.orders.show', $order) }}"><b>{{ $order->order_no }}</b></a>@endif</p>
    </div>
    <div class="cr-actions">
      @if ($order)
        <a class="btn btn-ghost btn-sm" href="{{ route('admin.orders.show', $order) }}">View Order</a>
      @endif
      @if ($canManage && $c->isOpen() && $c->courier?->isApi())
        <form method="post" action="{{ route('admin.couriers.consignments.sync', $c) }}">
          @csrf
          <button class="btn btn-orange btn-sm" type="submit">⟳ Sync now</button>
        </form>
      @endif
      @if ($canManage && $c->isOpen())
        <form method="post" action="{{ route('admin.couriers.consignments.cancel', $c) }}" onsubmit="return confirm('Cancel this consignment? The order can then be booked again with another courier.');">
          @csrf
          <button class="btn btn-ghost btn-sm" type="submit" style="color:#c0392b;">Cancel consignment</button>
        </form>
      @endif
    </div>
  </div>

  <div style="display:grid;grid-template-columns:1.45fr 1fr;gap:16px;align-items:start;">
    {{-- ------------------------------------------------ left --}}
    <div class="side-stack" style="display:grid;gap:16px;">
      <section class="db-panel">
        <div class="db-panel-head">
          <h2>Parcel Details</h2>
          <span class="pill {{ $c->courier?->isApi() ? 'info' : 'muted' }}">{{ $c->courier?->isApi() ? 'API booking · '.$c->courier?->modeLabel() : 'Manual booking' }}</span>
        </div>
        <div class="db-panel-body">
          <div class="cr-kv">
            <div class="item"><span class="k">Order</span><span class="v">@if ($order)<a href="{{ route('admin.orders.show', $order) }}">{{ $order->order_no }}</a>@else — @endif</span></div>
            <div class="item"><span class="k">Courier</span><span class="v">{{ $c->courier_name }} @if ($c->courier_code)<span class="cr-sub" style="display:inline;">({{ $c->courier_code }})</span>@endif</span></div>
            <div class="item"><span class="k">Tracking code</span><span class="v"><span class="cr-code">{{ $c->tracking_code ?: '—' }}</span></span></div>
            <div class="item"><span class="k">Courier consignment ID</span><span class="v">{{ $c->consignment_id ?: '—' }}</span></div>
            <div class="item"><span class="k">Courier's own status</span><span class="v">{{ $c->courier_status ?: '—' }}</span></div>
            <div class="item"><span class="k">Delivery type</span><span class="v">{{ $c->delivery_type ?: '—' }}</span></div>
            <div class="item"><span class="k">Recipient</span><span class="v">{{ $c->recipient_name }}</span></div>
            <div class="item"><span class="k">Recipient phone</span><span class="v">{{ $c->recipient_phone }}</span></div>
            <div class="item" style="grid-column:1/-1;"><span class="k">Delivery address</span><span class="v">{{ $c->recipient_address }}</span></div>
            <div class="item"><span class="k">Cash on delivery</span><span class="v">{{ \App\Support\ProductCard::money((float) $c->cod_amount) }}</span></div>
            <div class="item"><span class="k">Weight</span><span class="v">{{ $c->weight ? rtrim(rtrim(number_format((float) $c->weight, 2), '0'), '.').' kg' : '—' }}</span></div>
            <div class="item"><span class="k">Booked by</span><span class="v">{{ $c->booker?->name ?? 'System' }}</span></div>
            <div class="item"><span class="k">Booked at</span><span class="v">{{ \App\Support\Clock::display($c->booked_at ?? $c->created_at, 'd M Y, h:i A') }}</span></div>
            <div class="item"><span class="k">Last synced</span><span class="v">{{ $c->last_synced_at ? \App\Support\Clock::display($c->last_synced_at, 'd M Y, h:i A') : '—' }}</span></div>
            <div class="item"><span class="k">Delivered at</span><span class="v">{{ $c->delivered_at ? \App\Support\Clock::display($c->delivered_at, 'd M Y, h:i A') : '—' }}</span></div>
            @if ($c->note)
              <div class="item" style="grid-column:1/-1;"><span class="k">Instruction / note</span><span class="v" style="font-weight:500;">{{ $c->note }}</span></div>
            @endif
          </div>
        </div>
      </section>

      <section class="db-panel">
        <div class="db-panel-head">
          <h2>API Payloads</h2>
          <span class="pill muted">Raw request &amp; response</span>
        </div>
        <div class="db-panel-body" style="display:grid;gap:10px;">
          @php $req = $pretty($c->request_payload); $res = $pretty($c->response_payload); @endphp
          @if ($req)
            <details class="cr-json" open>
              <summary>Request sent to {{ $c->courier_name }}</summary>
              <pre class="cr-pre">{{ $req }}</pre>
            </details>
          @endif
          @if ($res)
            <details class="cr-json" open>
              <summary>Response from {{ $c->courier_name }}</summary>
              <pre class="cr-pre">{{ $res }}</pre>
            </details>
          @endif
          @if (! $req && ! $res)
            <p class="cr-hint">Nothing was sent over an API — this is a manual booking. The note box is used when the parcel changes hands.</p>
          @endif
        </div>
      </section>

      <section class="db-panel">
        <div class="db-panel-head">
          <h2>API Logs for this Order</h2>
          <a class="btn btn-ghost btn-sm" href="{{ route('admin.couriers.logs', ['q' => $order?->order_no]) }}">All logs →</a>
        </div>
        <div class="db-table-wrap">
          <table class="db-table">
            <thead><tr><th>When</th><th>Action</th><th>Result</th><th>HTTP</th><th class="cr-num">Time</th></tr></thead>
            <tbody>
              @forelse ($logs as $log)
                <tr>
                  <td style="white-space:nowrap;">{{ \App\Support\Clock::display($log->created_at, 'd M Y, H:i:s') }}</td>
                  <td>{{ $log->actionLabel() }}@if ($log->order_no)<span class="cr-sub">{{ $log->order_no }}</span>@endif</td>
                  <td>
                    @if ($log->ok)<span class="pill success">OK</span>@else<span class="pill danger">Failed</span><span class="cr-sub">{{ \Illuminate\Support\Str::limit($log->error, 70) }}</span>@endif
                  </td>
                  <td>{{ $log->http_status ?? '—' }}</td>
                  <td class="cr-num">{{ $log->duration_ms }} ms</td>
                </tr>
              @empty
                <tr><td colspan="5" class="cr-empty-box">No API calls recorded for this consignment yet.</td></tr>
              @endforelse
            </tbody>
          </table>
        </div>
      </section>
    </div>

    {{-- ------------------------------------------------ right --}}
    <div class="side-stack" style="display:grid;gap:16px;">
      <section class="db-panel">
        <div class="db-panel-head">
          <h2>Status &amp; Tracking</h2>
          <span class="pill {{ $toneClass[$c->statusTone()] ?? 'muted' }}">{{ $c->statusLabel() }}</span>
        </div>
        <div class="db-panel-body">
          <p style="margin:0 0 8px;font-size:13px;color:#3c4654;line-height:1.6;">
            @if ($c->courier?->isApi())
              The courier's own status text is shown as <b>“{{ $c->courier_status ?: '—' }}”</b> and mapped to the admin status <b>{{ $c->statusLabel() }}</b>.
              Press <b>Sync now</b> to ask {{ $c->courier_name }} for the latest update.
            @else
              Manual courier — update the status below whenever your team gets news from the counter. The tracking code <span class="cr-code">{{ $c->trackingLabel() }}</span> is what the customer can quote.
            @endif
          </p>
          <p class="cr-hint">
            <b>Auto status sync is {{ $autoStatus ? 'ON' : 'OFF' }}.</b>
            @if ($autoStatus)
              When a sync reports <b>Delivered</b> or <b>Returned</b>, the order follows automatically (Delivered collects COD and credits the hub wallet).
            @else
              Syncing only updates this consignment and the shipment record — the order status has to be changed by hand in Order Management.
            @endif
          </p>
        </div>
      </section>

      @if ($canManage && $c->courier?->isManual() && $c->isOpen())
        <section class="db-panel">
          <div class="db-panel-head"><h2>Update Status (manual courier)</h2></div>
          <div class="db-panel-body">
            <form method="post" action="{{ route('admin.couriers.consignments.status', $c) }}" class="cr-form-grid" style="grid-template-columns:1fr;">
              @csrf
              <label class="cr-field"><span>New status</span>
                <select class="select" name="status" required>
                  @foreach (\App\Models\CourierConsignment::STATUSES as $skey => [$slabel, $stone])
                    @if ($skey !== 'failed' || $c->status === 'failed')
                      <option value="{{ $skey }}" @selected($c->status === $skey)>{{ $slabel }}</option>
                    @endif
                  @endforeach
                </select>
              </label>
              <label class="cr-field"><span>Note (optional)</span>
                <input class="input" type="text" name="note" maxlength="200" placeholder="e.g. Parcel received by the branch · delivered to the customer">
              </label>
              <div>
                <button class="btn btn-orange btn-sm" type="submit">Update status</button>
              </div>
              <p class="cr-hint">This updates the consignment and the order's shipment record. It does not move the order status — use Order Management → Update Status for that.</p>
            </form>
          </div>
        </section>
      @endif

      @if ($order)
        <section class="db-panel">
          <div class="db-panel-head"><h2>Order Snapshot</h2></div>
          <div class="db-panel-body">
            <div class="cr-kv">
              <div class="item"><span class="k">Order</span><span class="v"><a href="{{ route('admin.orders.show', $order) }}">{{ $order->order_no }}</a></span></div>
              <div class="item"><span class="k">Order status</span><span class="v">@include('partials.account.order-status-pill', ['status' => $order->status])</span></div>
              <div class="item"><span class="k">Order total</span><span class="v">{{ \App\Support\ProductCard::money($order->total) }}</span></div>
              <div class="item"><span class="k">Payment</span><span class="v">{{ ucfirst((string) $order->payment_status) }} · {{ \App\Models\PaymentGateway::label($order->payment_method) }}</span></div>
            </div>
            <div style="margin-top:12px;">
              <a class="btn btn-ghost btn-sm" href="{{ route('admin.orders.show', $order) }}">Open order →</a>
            </div>
          </div>
        </section>
      @endif
    </div>
  </div>
@endsection
