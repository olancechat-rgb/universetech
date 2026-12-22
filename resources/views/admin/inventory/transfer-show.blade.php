@extends('layouts.admin')
@section('title', $transfer->transfer_no.' — Stock Transfer — Universe Tech Admin')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/inventory.css') }}">
@endpush

@section('content')
  <a class="back-link" href="{{ route('admin.inventory.transfers') }}">
    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M15 5l-7 7 7 7"/></svg>
    Back to Stock Transfers
  </a>

  @php
    $toName = $transfer->to_warehouse_id ? ($transfer->toWarehouse?->name ?? 'Warehouse #'.$transfer->to_warehouse_id) : ($transfer->toVendor?->shop_name ?? 'Hub #'.$transfer->to_vendor_id);
    $fromName = $transfer->fromWarehouse?->name ?? '—';
    $totalUnits = (int) $transfer->items->sum('quantity');
  @endphp

  <div class="db-page-head">
    <div>
      <h1><span class="inv-mono">{{ $transfer->transfer_no }}</span> <span class="pill {{ $transfer->statusClass() }}" style="vertical-align:middle;">{{ $transfer->statusLabel() }}</span></h1>
      <p>{{ $fromName }} → {{ $toName }} · {{ $transfer->items->count() }} {{ \Illuminate\Support\Str::plural('line', $transfer->items->count()) }} · {{ number_format($totalUnits) }} units</p>
    </div>
    <div class="inv-head-actions">
      @if ($transfer->status === \App\Models\StockTransfer::STATUS_DRAFT)
        <form method="post" action="{{ route('admin.inventory.transfers.dispatch', $transfer) }}" onsubmit='return confirm({{ \Illuminate\Support\Js::from('Dispatch '.$transfer->transfer_no.'? '.$totalUnits.' units will leave '.$fromName.'.') }})'>
          @csrf
          <button class="btn btn-orange btn-sm" type="submit">Dispatch Transfer →</button>
        </form>
        <form method="post" action="{{ route('admin.inventory.transfers.cancel', $transfer) }}" onsubmit='return confirm({{ \Illuminate\Support\Js::from('Cancel draft transfer '.$transfer->transfer_no.'? No stock has moved yet.') }})'>
          @csrf
          <button class="btn btn-ghost btn-sm" type="submit">Cancel Draft</button>
        </form>
      @elseif ($transfer->status === \App\Models\StockTransfer::STATUS_IN_TRANSIT)
        <form method="post" action="{{ route('admin.inventory.transfers.complete', $transfer) }}" onsubmit='return confirm({{ \Illuminate\Support\Js::from($transfer->isVendorDest() ? 'Complete '.$transfer->transfer_no.'? '.$totalUnits.' units will be added to the vendor hub '.$toName.' sellable stock.' : 'Complete '.$transfer->transfer_no.'? '.$totalUnits.' units will be added to '.$toName.'.') }})'>
          @csrf
          <button class="btn btn-orange btn-sm" type="submit">{{ $transfer->isVendorDest() ? 'Receive at Hub & Complete' : 'Mark Completed' }}</button>
        </form>
        <form method="post" action="{{ route('admin.inventory.transfers.cancel', $transfer) }}" onsubmit='return confirm({{ \Illuminate\Support\Js::from('Cancel '.$transfer->transfer_no.'? The dispatched stock will be returned to '.$fromName.'.') }})'>
          @csrf
          <button class="btn btn-ghost btn-sm" type="submit">Cancel &amp; Return Stock</button>
        </form>
      @endif
    </div>
  </div>

  @if ($transfer->status === \App\Models\StockTransfer::STATUS_DRAFT)
    @php
      $short = $transfer->items->filter(fn ($i) => (int) ($sourceStock[$i->product_id] ?? 0) < (int) $i->quantity);
    @endphp
    @if ($short->isNotEmpty())
      <div class="inv-warn" style="margin-bottom:14px;">⚠️ {{ $short->count() }} {{ \Illuminate\Support\Str::plural('line', $short->count()) }} exceed the stock currently at {{ $fromName }} — dispatch will be blocked unless stock is added first (see “Available now” below).</div>
    @endif
  @endif

  <div style="display:grid;grid-template-columns:1fr 330px;gap:16px;align-items:start;">
    <div class="side-stack">
      <section class="db-panel">
        <div class="db-panel-head">
          <h2>Items</h2>
          <span class="pill muted">{{ number_format($totalUnits) }} units</span>
        </div>
        <div class="db-table-wrap">
          <table class="db-table">
            <thead>
              <tr>
                <th>Product</th>
                <th class="num">Quantity</th>
                <th class="num">Available now at source</th>
                <th></th>
              </tr>
            </thead>
            <tbody>
              @foreach ($transfer->items as $item)
                @php
                  $product = $item->product;
                  $avail = (int) ($sourceStock[$item->product_id] ?? 0);
                  $isShort = $transfer->status === \App\Models\StockTransfer::STATUS_DRAFT && $avail < (int) $item->quantity;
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
                  <td class="num"><b>{{ number_format((int) $item->quantity) }}</b></td>
                  <td class="num">{{ number_format($avail) }} @if ($isShort)<span class="pill danger">Short</span>@endif</td>
                  <td class="num">
                    @if ($product)
                      <a class="btn btn-ghost btn-sm" href="{{ route('admin.inventory.stock', ['warehouse' => $transfer->from_warehouse_id, 'q' => 'UT-'.str_pad((string) $product->id, 5, '0', STR_PAD_LEFT)]) }}">Stock</a>
                    @endif
                  </td>
                </tr>
              @endforeach
            </tbody>
          </table>
        </div>
      </section>

      @if ($transfer->note)
        <section class="db-panel">
          <div class="db-panel-head"><h2>Note</h2></div>
          <div class="db-panel-body"><div class="inv-note-box">{{ $transfer->note }}</div></div>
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
                <span class="tl-title">Draft created</span>
                <span class="tl-date">{{ \App\Support\Clock::display($transfer->created_at, 'd M Y, h:i A') }}@if ($transfer->creator) · by {{ $transfer->creator->name }}@endif</span>
              </span>
            </li>
            <li class="tl-step {{ $transfer->sent_at ? 'done' : '' }}">
              <span class="tl-dot" @if ($transfer->sent_at) style="background:#0e7490;border-color:#0e7490;color:#fff;" @endif>@if ($transfer->sent_at)<svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6 9 17l-5-5"/></svg>@else 2 @endif</span>
              <span class="tl-text">
                <span class="tl-title">Dispatched</span>
                <span class="tl-date">{{ $transfer->sent_at ? \App\Support\Clock::display($transfer->sent_at, 'd M Y, h:i A') : 'Stock leaves '.$fromName.' on dispatch' }}</span>
              </span>
            </li>
            @if ($transfer->status === \App\Models\StockTransfer::STATUS_CANCELLED)
              <li class="tl-step done">
                <span class="tl-dot" style="background:#b42318;border-color:#b42318;color:#fff;"><svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><path d="M18 6 6 18M6 6l12 12"/></svg></span>
                <span class="tl-text">
                  <span class="tl-title">Cancelled</span>
                  <span class="tl-date">{{ $transfer->sent_at ? 'Dispatched stock was returned to '.$fromName.'.' : 'No stock moved.' }}</span>
                </span>
              </li>
            @else
              <li class="tl-step {{ $transfer->completed_at ? 'done' : '' }}">
                <span class="tl-dot" @if ($transfer->completed_at) style="background:#15803d;border-color:#15803d;color:#fff;" @endif>@if ($transfer->completed_at)<svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6 9 17l-5-5"/></svg>@else 3 @endif</span>
                <span class="tl-text">
                  <span class="tl-title">Completed</span>
                  <span class="tl-date">{{ $transfer->completed_at ? \App\Support\Clock::display($transfer->completed_at, 'd M Y, h:i A') : ($transfer->isVendorDest() ? 'Adds to hub sellable stock on completion' : 'Stock arrives at '.$toName.' on completion') }}</span>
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
            <li><span class="k">From</span><span class="v">{{ $fromName }}</span></li>
            <li><span class="k">To</span><span class="v">{{ $toName }}@if ($transfer->isVendorDest()) <span class="pill info">Vendor hub</span>@endif</span></li>
            <li><span class="k">Created by</span><span class="v">{{ $transfer->creator?->name ?? 'System' }}</span></li>
            <li><span class="k">Dispatched</span><span class="v">{{ $transfer->sent_at ? \App\Support\Clock::display($transfer->sent_at, 'd M Y, h:i A') : '—' }}</span></li>
            <li><span class="k">Completed</span><span class="v">{{ $transfer->completed_at ? \App\Support\Clock::display($transfer->completed_at, 'd M Y, h:i A') : '—' }}</span></li>
          </ul>
        </div>
      </section>
    </div>
  </div>
@endsection
