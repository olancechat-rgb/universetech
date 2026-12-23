@extends('layouts.admin')
@section('title', $sr->request_no.' — Stock Request — Universe Tech Admin')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/inventory.css') }}">
<link rel="stylesheet" href="{{ asset('css/branches.css') }}">
@endpush

@php
    $fromName = $sr->fromWarehouse?->name ?? '—';
    $toName = $sr->toWarehouse?->name ?? '—';
    $status = $sr->status;
    $isPending = $status === \App\Models\StockRequest::STATUS_PENDING;
    $isApproved = $status === \App\Models\StockRequest::STATUS_APPROVED;
    $isDispatched = $status === \App\Models\StockRequest::STATUS_DISPATCHED;
    $isReceived = $status === \App\Models\StockRequest::STATUS_RECEIVED;
    $isRejected = $status === \App\Models\StockRequest::STATUS_REJECTED;
    $isCancelled = $status === \App\Models\StockRequest::STATUS_CANCELLED;
    $canReview = $isPending && $canManage;
    $showQtyCols = in_array($status, [\App\Models\StockRequest::STATUS_APPROVED, \App\Models\StockRequest::STATUS_DISPATCHED, \App\Models\StockRequest::STATUS_RECEIVED], true);

    $shortLines = ($isPending || $isApproved)
        ? $sr->items->filter(function ($i) use ($sourceStock) {
            $need = $i->approved_quantity ?? $i->quantity;
            return (int) ($sourceStock[$i->product_id] ?? 0) < (int) $need;
        })
        : collect();
@endphp

@section('content')
  <a class="back-link" href="{{ route('admin.branches.requests.index') }}">
    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M15 5l-7 7 7 7"/></svg>
    Back to Stock Requests
  </a>

  <div class="db-page-head">
    <div>
      <h1>
        <span class="br-mono">{{ $sr->request_no }}</span>
        <span class="pill {{ $sr->statusClass() }}" style="vertical-align:middle;">{{ $sr->statusLabel() }}</span>
        @if ($sr->isUrgent())<span class="pill danger" style="vertical-align:middle;">Urgent</span>@endif
      </h1>
      <p>{{ $fromName }} → {{ $toName }} · {{ $sr->items->count() }} {{ \Illuminate\Support\Str::plural('line', $sr->items->count()) }} · {{ number_format($sr->unitsRequested()) }} requested units</p>
    </div>
    <div class="br-head-actions">
      @if ($isApproved && $canManage)
        <form method="post" action="{{ route('admin.branches.requests.dispatch', $sr) }}" onsubmit='return confirm({{ \Illuminate\Support\Js::from('Dispatch '.$sr->request_no.'? '.number_format($sr->unitsApproved()).' units will leave '.$fromName.'.') }})'>
          @csrf
          <button class="btn btn-orange btn-sm" type="submit">Dispatch Request →</button>
        </form>
      @endif
      @if ($isDispatched && $canRequest)
        <form method="post" action="{{ route('admin.branches.requests.receive', $sr) }}" onsubmit='return confirm({{ \Illuminate\Support\Js::from('Confirm receipt of '.$sr->request_no.'? '.number_format($sr->unitsDispatched()).' units will be added to '.$toName.'.') }})'>
          @csrf
          <button class="btn btn-orange btn-sm" type="submit">Confirm Receipt</button>
        </form>
      @endif
    </div>
  </div>

  @if ($shortLines->isNotEmpty())
    <div class="inv-warn" style="margin-bottom:14px;">
      ⚠️ {{ $shortLines->count() }} {{ \Illuminate\Support\Str::plural('line', $shortLines->count()) }} exceed the stock currently at {{ $fromName }} —
      {{ $isApproved ? 'dispatch will be blocked' : 'the source branch can approve a lower quantity' }} unless stock is added first (see “At source now” below).
    </div>
  @endif

  <div style="display:grid;grid-template-columns:1fr 330px;gap:16px;align-items:start;">
    <div class="side-stack">

      @if ($canReview)
      <form method="post" action="{{ route('admin.branches.requests.approve', $sr) }}">
        @csrf
      @endif

      <section class="db-panel">
        <div class="db-panel-head">
          <h2>Items</h2>
          <span class="pill muted">{{ $sr->items->count() }} {{ \Illuminate\Support\Str::plural('line', $sr->items->count()) }} · {{ number_format($sr->unitsRequested()) }} requested units</span>
        </div>
        <div class="db-table-wrap">
          <table class="db-table">
            <thead>
              <tr>
                <th>Product</th>
                <th class="br-num">Requested</th>
                <th class="br-num">{{ $canReview ? 'Approve qty' : 'Approved' }}</th>
                @if ($showQtyCols)
                  <th class="br-num">Dispatched</th>
                  <th class="br-num">Received</th>
                @endif
                <th class="br-num">Unit cost</th>
                <th class="br-num">At source now</th>
              </tr>
            </thead>
            <tbody>
              @foreach ($sr->items as $item)
                @php
                  $product = $item->product;
                  $avail = (int) ($sourceStock[$item->product_id] ?? 0);
                  $needQty = $item->approved_quantity !== null ? (int) $item->approved_quantity : (int) $item->quantity;
                  $isShort = ($isPending || $isApproved) && $avail < $needQty;
                @endphp
                <tr class="{{ $isShort ? 'inv-row-low' : '' }}">
                  <td>
                    @if ($product)
                      <div class="inv-prod-name">{{ $product->name }}</div>
                      <div class="inv-prod-meta"><span class="inv-mono">{{ $product->sku() }}</span>@if ($product->model_number) · {{ $product->model_number }}@endif @if ($product->brand) · {{ $product->brand->name }}@endif</div>
                    @else
                      <span class="inv-prod-meta">Product #{{ $item->product_id }} (removed)</span>
                    @endif
                  </td>
                  <td class="br-num"><b>{{ number_format((int) $item->quantity) }}</b></td>
                  <td class="br-num">
                    @if ($canReview)
                      <input class="input sr-qty-input" type="number" name="approved[{{ $item->id }}]" min="0" max="{{ (int) $item->quantity }}" step="1" value="{{ old('approved.'.$item->id, $item->approved_quantity ?? $item->quantity) }}" aria-label="Approved quantity">
                    @elseif ($item->approved_quantity !== null)
                      {{ number_format((int) $item->approved_quantity) }}
                    @else
                      <span class="br-muted">—</span>
                    @endif
                  </td>
                  @if ($showQtyCols)
                    <td class="br-num">{{ $item->dispatched_quantity !== null ? number_format((int) $item->dispatched_quantity) : '—' }}</td>
                    <td class="br-num">{{ $item->received_quantity !== null ? number_format((int) $item->received_quantity) : '—' }}</td>
                  @endif
                  <td class="br-num">{{ $item->unit_cost !== null ? \App\Support\ProductCard::money($item->unit_cost) : '—' }}</td>
                  <td class="br-num">{{ number_format($avail) }} @if ($isShort)<span class="pill danger">Short</span>@endif</td>
                </tr>
              @endforeach
            </tbody>
          </table>
        </div>

        @if ($canReview)
          <div class="db-panel-body sr-review-bar">
            <label style="flex:1;">Review note (optional)
              <input class="input" type="text" name="review_note" maxlength="500" value="{{ old('review_note') }}" placeholder="e.g. Sending 3 of 5 — the rest arrives next week" style="margin-top:4px;">
            </label>
            <button class="btn btn-orange" type="submit">Approve Request</button>
            <span class="sr-review-hint">Set a line to 0 if you cannot supply it. The requesting branch is notified of the approval.</span>
          </div>
        @endif
      </section>

      @if ($canReview)
      </form>
      @endif

      @if ($sr->note)
        <section class="db-panel">
          <div class="db-panel-head"><h2>Note from {{ $sr->requester?->name ?? 'the requesting branch' }}</h2></div>
          <div class="db-panel-body"><div class="inv-note-box">{{ $sr->note }}</div></div>
        </section>
      @endif
    </div>

    <div class="side-stack">
      <section class="db-panel">
        <div class="db-panel-head"><h2>Status Timeline</h2></div>
        <div class="db-panel-body">
          <ol class="tl">
            <li class="tl-step done">
              <span class="tl-dot" style="background:#64748b;border-color:#64748b;color:#fff;"><svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6 9 17l-5-5"/></svg></span>
              <span class="tl-text">
                <span class="tl-title">Requested</span>
                <span class="tl-date">{{ \App\Support\Clock::display($sr->created_at, 'd M Y, h:i A') }}@if ($sr->requester) · by {{ $sr->requester->name }}@endif</span>
              </span>
            </li>

            @if ($isRejected)
              <li class="tl-step done">
                <span class="tl-dot" style="background:#b42318;border-color:#b42318;color:#fff;"><svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><path d="M18 6 6 18M6 6l12 12"/></svg></span>
                <span class="tl-text">
                  <span class="tl-title">Rejected</span>
                  <span class="tl-date">{{ $sr->reviewed_at ? \App\Support\Clock::display($sr->reviewed_at, 'd M Y, h:i A') : '' }}@if ($sr->reviewer) · by {{ $sr->reviewer->name }}@endif</span>
                  @if ($sr->review_note)<span class="tl-note">Reason: {{ $sr->review_note }}</span>@endif
                </span>
              </li>
            @elseif ($isCancelled)
              @if ($sr->reviewed_at)
                <li class="tl-step done">
                  <span class="tl-dot" style="background:#0e7490;border-color:#0e7490;color:#fff;"><svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6 9 17l-5-5"/></svg></span>
                  <span class="tl-text">
                    <span class="tl-title">Approved</span>
                    <span class="tl-date">{{ \App\Support\Clock::display($sr->reviewed_at, 'd M Y, h:i A') }}@if ($sr->reviewer) · by {{ $sr->reviewer->name }}@endif</span>
                    @if ($sr->review_note)<span class="tl-note">{{ $sr->review_note }}</span>@endif
                  </span>
                </li>
              @endif
              <li class="tl-step done">
                <span class="tl-dot" style="background:#64748b;border-color:#64748b;color:#fff;"><svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><path d="M18 6 6 18M6 6l12 12"/></svg></span>
                <span class="tl-text">
                  <span class="tl-title">Cancelled</span>
                  <span class="tl-date">{{ $sr->cancelled_at ? \App\Support\Clock::display($sr->cancelled_at, 'd M Y, h:i A') : '' }}@if ($sr->canceller) · by {{ $sr->canceller->name }}@endif · no stock moved</span>
                  @if ($sr->cancel_note)<span class="tl-note">{{ $sr->cancel_note }}</span>@endif
                </span>
              </li>
            @else
              <li class="tl-step {{ $sr->reviewed_at ? 'done' : '' }}">
                <span class="tl-dot" @if ($sr->reviewed_at) style="background:#0e7490;border-color:#0e7490;color:#fff;" @endif>@if ($sr->reviewed_at)<svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6 9 17l-5-5"/></svg>@else 2 @endif</span>
                <span class="tl-text">
                  <span class="tl-title">Approved</span>
                  <span class="tl-date">{{ $sr->reviewed_at ? \App\Support\Clock::display($sr->reviewed_at, 'd M Y, h:i A').($sr->reviewer ? ' · by '.$sr->reviewer->name : '') : $fromName.' reviews the request' }}</span>
                  @if ($sr->review_note)<span class="tl-note">{{ $sr->review_note }}</span>@endif
                </span>
              </li>
              <li class="tl-step {{ $sr->dispatched_at ? 'done' : '' }}">
                <span class="tl-dot" @if ($sr->dispatched_at) style="background:#0e7490;border-color:#0e7490;color:#fff;" @endif>@if ($sr->dispatched_at)<svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6 9 17l-5-5"/></svg>@else 3 @endif</span>
                <span class="tl-text">
                  <span class="tl-title">Dispatched</span>
                  <span class="tl-date">{{ $sr->dispatched_at ? \App\Support\Clock::display($sr->dispatched_at, 'd M Y, h:i A').($sr->dispatcher ? ' · by '.$sr->dispatcher->name : '') : 'Stock leaves '.$fromName.' on dispatch' }}</span>
                </span>
              </li>
              <li class="tl-step {{ $sr->received_at ? 'done' : '' }}">
                <span class="tl-dot" @if ($sr->received_at) style="background:#15803d;border-color:#15803d;color:#fff;" @endif>@if ($sr->received_at)<svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6 9 17l-5-5"/></svg>@else 4 @endif</span>
                <span class="tl-text">
                  <span class="tl-title">Received</span>
                  <span class="tl-date">{{ $sr->received_at ? \App\Support\Clock::display($sr->received_at, 'd M Y, h:i A').($sr->receiver ? ' · by '.$sr->receiver->name : '') : 'Stock arrives at '.$toName.' when receipt is confirmed' }}</span>
                </span>
              </li>
            @endif
          </ol>
        </div>
      </section>

      <section class="db-panel">
        <div class="db-panel-head"><h2>Details</h2></div>
        <div class="db-panel-body">
          <ul class="info-list">
            <li><span class="k">Source branch</span><span class="v">{{ $fromName }}</span></li>
            <li><span class="k">Requesting branch</span><span class="v">{{ $toName }}</span></li>
            <li><span class="k">Priority</span><span class="v"><span class="pill {{ $sr->priorityClass() }}">{{ $sr->priorityLabel() }}</span></span></li>
            <li><span class="k">Needed by</span><span class="v">{{ $sr->needed_by ? $sr->needed_by->format('d M Y') : '—' }}</span></li>
            <li><span class="k">Requested by</span><span class="v">{{ $sr->requester?->name ?? 'System' }}</span></li>
            <li><span class="k">Reviewed by</span><span class="v">{{ $sr->reviewer?->name ?? '—' }}</span></li>
            <li><span class="k">Dispatched by</span><span class="v">{{ $sr->dispatcher?->name ?? '—' }}</span></li>
            <li><span class="k">Received by</span><span class="v">{{ $sr->receiver?->name ?? '—' }}</span></li>
            @if ($isCancelled)
              <li><span class="k">Cancelled by</span><span class="v">{{ $sr->canceller?->name ?? '—' }}</span></li>
            @endif
          </ul>
        </div>
      </section>

      @if ($canReview)
        <section class="db-panel">
          <div class="db-panel-head"><h2>Reject Request</h2></div>
          <div class="db-panel-body">
            <form method="post" action="{{ route('admin.branches.requests.reject', $sr) }}">
              @csrf
              <label style="display:block;font-size:12px;font-weight:700;color:#2b3440;">Reason *
                <input class="input" type="text" name="reason" required minlength="3" maxlength="500" value="{{ old('reason') }}" placeholder="e.g. out of stock at our branch" style="margin-top:4px;font-weight:400;">
              </label>
              <button class="btn btn-ghost btn-sm sr-reject-btn" type="submit" style="margin-top:10px;">Reject Request</button>
            </form>
            <span class="inv-hint" style="display:block;margin-top:8px;">The requesting branch sees your reason. Nothing moves.</span>
          </div>
        </section>
      @endif

      @if (($isPending || $isApproved) && $canRequest)
        <section class="db-panel">
          <div class="db-panel-head"><h2>Cancel Request</h2></div>
          <div class="db-panel-body">
            <form method="post" action="{{ route('admin.branches.requests.cancel', $sr) }}">
              @csrf
              <label style="display:block;font-size:12px;font-weight:700;color:#2b3440;">Reason (optional)
                <input class="input" type="text" name="cancel_note" maxlength="500" value="{{ old('cancel_note') }}" placeholder="e.g. found stock elsewhere" style="margin-top:4px;font-weight:400;">
              </label>
              <button class="btn btn-ghost btn-sm" type="submit" style="margin-top:10px;">Cancel this request</button>
            </form>
            <span class="inv-hint" style="display:block;margin-top:8px;">Only possible before dispatch — no stock has moved yet.</span>
          </div>
        </section>
      @endif
    </div>
  </div>
@endsection
