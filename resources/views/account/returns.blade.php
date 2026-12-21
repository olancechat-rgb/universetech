@extends('layouts.dashboard', ['dashSection' => 'account'])
@section('title', 'Returns & RMA — Universe Tech')

@push('styles')
<style>
    /* ---- page-specific: returns ---- */
    .ret-grid { display: grid; grid-template-columns: 380px 1fr; gap: 16px; align-items: start; }
    .ret-form .form-actions { display: flex; gap: 10px; flex-wrap: wrap; margin-top: 4px; }
    .policy-card { background: #fff; border: 1px solid #d9dde2; border-radius: 9px; margin-top: 18px; overflow: hidden; box-shadow: 0 1px 2px rgba(15,25,40,.07); }
    .policy-head { display: flex; align-items: center; gap: 12px; padding: 14px 18px; border-bottom: 1px solid #e6e9ed; background: #f7f8fa; }
    .policy-ico { width: 38px; height: 38px; border-radius: 9px; background: #e8eef6; color: #1b3a57; display: flex; align-items: center; justify-content: center; flex: none; }
    .policy-head h2 { margin: 0; font-size: 15.5px; font-weight: 800; }
    .policy-body { padding: 14px 18px; display: grid; gap: 10px; font-size: 13.5px; color: #454c56; }
    .policy-body b { color: #232a33; }
    .ret-grid .db-table th, .ret-grid .db-table td { white-space: normal; vertical-align: top; padding-left: 9px; padding-right: 9px; }
    .ret-grid .db-table td:nth-child(1), .ret-grid .db-table td:nth-child(2), .ret-grid .db-table td:nth-child(4), .ret-grid .db-table td:nth-child(6), .ret-grid .db-table td:nth-child(7) { white-space: nowrap; }
    .ret-grid .db-table td:nth-child(3) { font-size: 12.5px; min-width: 110px; max-width: 170px; line-height: 1.35; }
    .ret-grid .db-table td:nth-child(5) { font-size: 12.5px; color: #5f6874; min-width: 110px; max-width: 180px; line-height: 1.35; }
    @media (max-width: 1200px) { .ret-grid { grid-template-columns: 1fr; } }
</style>
@endpush

@section('content')
  <div class="db-page-head">
    <div>
      <h1>Returns &amp; RMA</h1>
      <p>Request a return or track an existing one · average refund time 4 working days</p>
    </div>
    <a class="btn btn-ghost btn-sm" href="{{ route('account.orders') }}">Find Order to Return</a>
  </div>

  <div class="ret-grid">
    <!-- ==== new return request ==== -->
    <section class="db-panel">
      <div class="db-panel-head">
        <h2>New Return Request</h2>
        <span class="pill info">Within 7 days</span>
      </div>
      <div class="db-panel-body ret-form">
        @if ($orders->isEmpty())
          <p style="font-size:14px;color:#69707c;margin:0;">No delivered orders to return yet. Once an order is delivered, its items become eligible here.</p>
        @else
          <form action="{{ route('account.returns.store') }}" method="post">
            @csrf
            <div class="fg">
              <label for="retItem">Order Item <span class="req">*</span></label>
              <select class="select" id="retItem" name="order_item" required>
                <option value="">Select the item to return…</option>
                @foreach ($orders as $order)
                  @foreach ($order->items as $item)
                    @continue(in_array($item->id, $existing))
                    <option value="{{ $item->id }}">{{ $item->name }} — {{ $order->order_no }} ({{ \App\Support\Clock::display($order->placed_at, 'd M Y') }})</option>
                  @endforeach
                @endforeach
              </select>
              <p class="form-note">Only delivered / shipped / confirmed orders are listed. Items with an open request are hidden.</p>
            </div>
            <div class="fg">
              <label for="retType">Request Type <span class="req">*</span></label>
              <select class="select" id="retType" name="type" required>
                <option value="return">Return for refund</option>
                <option value="replacement">Replacement (same product)</option>
                <option value="warranty">Warranty claim / repair</option>
              </select>
            </div>
            <div class="fg">
              <label for="retReason">What went wrong? <span class="req">*</span></label>
              <textarea class="textarea" id="retReason" name="reason" rows="4" required maxlength="1000" placeholder="Describe the problem — e.g. when it started, what you already tried, which accessories are missing…"></textarea>
              <p class="form-note">Please keep the original box, accessories and warranty card until pickup.</p>
            </div>
            <div class="form-actions">
              <button class="btn btn-orange" type="submit">Submit Return Request</button>
              <a class="btn btn-ghost" href="{{ url('return-policy') }}">Read Return Policy</a>
            </div>
          </form>
        @endif
      </div>
    </section>

    <!-- ==== returns status table ==== -->
    <section class="db-panel">
      <div class="db-panel-head">
        <h2>Your Return Requests</h2>
        <span class="pill muted">{{ $rmas->total() }} requests</span>
      </div>
      @if ($rmas->isEmpty())
        <div class="db-panel-body" style="text-align:center;padding:36px 20px;">
          <div style="font-size:32px;margin-bottom:8px;">⟲</div>
          <p style="margin:0;font-weight:700;">No return requests</p>
          <p style="color:#69707c;font-size:13px;margin:4px 0 0;">Hopefully it stays that way — but if something arrives wrong, we fix it fast.</p>
        </div>
      @else
        <div class="db-table-wrap">
          <table class="db-table" id="returnsTable">
            <thead>
              <tr><th>RMA</th><th>Order</th><th>Item</th><th>Type</th><th>Reason</th><th>Requested</th><th>Status</th></tr>
            </thead>
            <tbody>
              @foreach ($rmas as $rma)
                <tr>
                  <td><b>{{ $rma->rma_no }}</b></td>
                  <td><a href="{{ route('account.orders.show', $rma->order) }}">{{ $rma->order->order_no }}</a></td>
                  <td>{{ \Illuminate\Support\Str::limit($rma->product?->name ?? $rma->orderItem?->name ?? '—', 34) }}</td>
                  <td><span class="pill muted">{{ $rma->type }}</span></td>
                  <td>{{ \Illuminate\Support\Str::limit($rma->reason, 40) }}</td>
                  <td>{{ \App\Support\Clock::display($rma->created_at, 'd M Y') }}</td>
                  <td>
                    @if ($rma->status === 'requested')<span class="pill pending">Pickup pending</span>
                    @elseif ($rma->status === 'approved')<span class="pill info">Approved</span>
                    @elseif ($rma->status === 'completed')<span class="pill success">Completed</span>
                    @else<span class="pill danger">Rejected</span>@endif
                  </td>
                </tr>
              @endforeach
            </tbody>
          </table>
        </div>
        @include('partials.pagination', ['paginator' => $rmas])
      @endif
    </section>
  </div>

  <section class="policy-card">
    <div class="policy-head">
      <span class="policy-ico">
        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M6 2h12v20l-3-2-3 2-3-2-3 2V2z"/><path d="M9 7h6M9 11h6M9 15h3"/></svg>
      </span>
      <h2>Return Policy at a Glance</h2>
    </div>
    <div class="policy-body">
      <p style="margin:0;"><b>7 days</b> for returns — from the delivery date, with box and accessories intact.</p>
      <p style="margin:0;"><b>Replacement or full refund</b> for defective / dead-on-arrival items — pickup is free, we courier it back.</p>
      <p style="margin:0;"><b>Warranty claims</b> for manufacturing faults go through your nearest Universe Tech hub for the brand's own service flow.</p>
    </div>
  </section>
@endsection
