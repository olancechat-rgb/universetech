@extends('layouts.admin')
@section('title', 'Courier Management — Universe Tech Admin')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/courier.css') }}">
@endpush

@section('content')
  @php
    $canManage = auth('admin')->user()?->role?->hasPermission('courier.manage');
    $logos = ['pathao' => ['Pa', 't-pathao'], 'steadfast' => ['St', 't-steadfast'], 'redx' => ['RX', 't-redx']];
    $courierCount = $couriers->count();
    $activeCount = $couriers->where('is_active', true)->count();
  @endphp

  <div class="db-page-head">
    <div>
      <h1>Courier Management</h1>
      <p>Bangladesh couriers in one place — <b>Pathao</b>, <b>Steadfast</b> and <b>RedX</b> book parcels and pull tracking status automatically through their APIs; manual couriers (e-courier, Sundarban, SA Paribahan, Janani, Karatoa or your own) are booked by hand. Every API call is logged.</p>
    </div>
    <div class="cr-actions">
      <a class="btn btn-ghost btn-sm" href="{{ route('admin.couriers.consignments') }}">Consignments</a>
      <a class="btn btn-ghost btn-sm" href="{{ route('admin.couriers.logs') }}">API Logs</a>
    </div>
  </div>

  <div class="stat-grid">
    <div class="stat-card">
      <span class="stat-ico blue">🚚</span>
      <span><span class="stat-value">{{ $activeCount }} <span style="font-size:14px;font-weight:600;color:#69707c;">/ {{ $courierCount }}</span></span><br><span class="stat-label">Active couriers</span></span>
    </div>
    <div class="stat-card">
      <span class="stat-ico orange">📦</span>
      <span><span class="stat-value">{{ $openTotal }}</span><br><span class="stat-label">Open consignments (booked / in transit / hold)</span></span>
    </div>
    <div class="stat-card">
      <span class="stat-ico green">✓</span>
      <span><span class="stat-value">{{ $deliveredTotal }}</span><br><span class="stat-label">Delivered parcels</span></span>
    </div>
    <div class="stat-card">
      <span class="stat-ico red">↩</span>
      <span><span class="stat-value">{{ $returnedTotal }}</span><br><span class="stat-label">Returned parcels · {{ $totalConsignments }} booked in total</span></span>
    </div>
  </div>

  <section class="db-panel" style="margin-bottom:16px;">
    <div class="db-panel-head">
      <h2>Couriers</h2>
      <span class="pill {{ $autoStatus ? 'success' : 'muted' }}">Auto status sync: {{ $autoStatus ? 'ON' : 'OFF' }}</span>
    </div>
    <div class="db-panel-body">
      <div class="cr-cards">
        @foreach ($couriers as $courier)
          @php
            [$logoText, $logoTone] = $logos[$courier->code] ?? [strtoupper(substr($courier->code, 0, 2)), 't-manual'];
          @endphp
          <div class="cr-card {{ $courier->is_active ? '' : 'off' }}" id="courier-{{ $courier->id }}">
            <div class="cr-card-head">
              <span class="cr-logo {{ $logoTone }}">{{ $logoText }}</span>
              <div class="cr-card-title">
                <b>{{ $courier->name }}</b>
                <span class="cr-sub">{{ $courier->isApi() ? 'API integration · '.$courier->driverLabel() : 'Manual courier — record the tracking number by hand' }}</span>
              </div>
              <div class="cr-badges">
                <span class="pill {{ $courier->is_active ? 'success' : 'muted' }}">{{ $courier->is_active ? 'Active' : 'Inactive' }}</span>
              </div>
            </div>

            <div class="cr-meta">
              @if ($courier->isApi())
                <div><span class="k">Mode</span><span class="v">{{ $courier->modeLabel() }}</span></div>
                <div><span class="k">Last API test</span><span class="v">{{ $courier->last_tested_at ? \App\Support\Clock::display($courier->last_tested_at, 'd M Y, H:i') : 'Never tested' }}</span></div>
              @else
                <div><span class="k">Type</span><span class="v">Manual booking</span></div>
                <div><span class="k">Sort order</span><span class="v">{{ $courier->sort_order }}</span></div>
              @endif
              <div><span class="k">Consignments</span><span class="v">{{ $courier->consignments_count }} total · {{ $courier->open_consignments_count }} open</span></div>
              <div><span class="k">Bookings</span><span class="v">{{ $courier->is_active ? 'Available on the order page' : 'Hidden from booking' }}</span></div>
            </div>

            @if ($courier->isApi() && $courier->last_test_message)
              <div class="cr-test-note {{ $courier->last_test_ok ? 'ok' : 'fail' }}">
                {{ $courier->last_test_ok ? '✓' : '⚠' }} {{ \Illuminate\Support\Str::limit($courier->last_test_message, 170) }}
              </div>
            @endif

            <div class="cr-card-foot">
              @if ($canManage)
                <a class="btn btn-ghost btn-sm" href="{{ route('admin.couriers.edit', $courier) }}">{{ $courier->isApi() ? 'Configure' : 'Edit' }}</a>
                @if ($courier->isApi())
                  <form method="post" action="{{ route('admin.couriers.test', $courier) }}">
                    @csrf
                    <button class="btn btn-ghost btn-sm" type="submit">Test connection</button>
                  </form>
                @endif
                <form method="post" action="{{ route('admin.couriers.toggle', $courier) }}">
                  @csrf
                  <button class="btn btn-ghost btn-sm" type="submit" style="{{ $courier->is_active ? 'color:#c0392b;' : 'color:#1e8e3e;' }}">{{ $courier->is_active ? 'Deactivate' : 'Activate' }}</button>
                </form>
              @endif
              <a class="btn btn-ghost btn-sm" style="margin-left:auto;" href="{{ route('admin.couriers.consignments', ['courier' => $courier->code]) }}">Consignments →</a>
            </div>
          </div>
        @endforeach
      </div>
    </div>
  </section>

  <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;align-items:start;">
    <div class="side-stack" style="display:grid;gap:16px;">
      <section class="db-panel">
        <div class="db-panel-head">
          <h2>Booking Defaults</h2>
          <span class="pill muted">Used on every parcel</span>
        </div>
        <div class="db-panel-body">
          @if ($canManage)
            <form method="post" action="{{ route('admin.couriers.settings') }}">
              @csrf
              <div class="cr-inline-form" style="margin-bottom:12px;">
                <input type="hidden" name="courier_auto_status" value="0">
                <label class="cr-check" style="padding-bottom:4px;">
                  <input type="checkbox" name="courier_auto_status" value="1" @checked($autoStatus)>
                  Auto-advance orders when the courier reports Delivered / Returned
                </label>
              </div>
              <p class="cr-hint" style="margin-bottom:12px;">When tracking is synced (manually or via “Sync all”), a <b>Delivered</b> courier status moves the order to <b>Delivered</b> — the existing hooks then collect cash-on-delivery, credit the hub wallet and send the customer the order_delivered SMS/email. <b>Returned</b> moves the order to <b>Returned</b>. Nothing happens while this is off.</p>
              <div class="cr-form-grid">
                <label class="cr-field"><span>Pickup / sender name</span>
                  <input class="input" type="text" name="courier_sender_name" maxlength="100" value="{{ old('courier_sender_name', $senderName) }}" placeholder="Universe Tech">
                </label>
                <label class="cr-field"><span>Pickup phone</span>
                  <input class="input" type="text" name="courier_sender_phone" maxlength="30" value="{{ old('courier_sender_phone', $senderPhone) }}" placeholder="01XXXXXXXXX">
                </label>
                <label class="cr-field full"><span>Pickup address</span>
                  <input class="input" type="text" name="courier_sender_address" maxlength="255" value="{{ old('courier_sender_address', $senderAddress) }}" placeholder="House, road, area, city">
                </label>
              </div>
              <div style="margin-top:12px;">
                <button class="btn btn-orange btn-sm" type="submit">Save Defaults</button>
              </div>
            </form>
          @else
            <p class="cr-hint">Your role can view couriers but not change these settings.</p>
          @endif
        </div>
      </section>

      @if ($canManage)
        <section class="db-panel">
          <div class="db-panel-head">
            <h2>Add a Manual Courier</h2>
            <span class="pill muted">No API needed</span>
          </div>
          <div class="db-panel-body">
            <form method="post" action="{{ route('admin.couriers.store') }}" class="cr-form-grid">
              @csrf
              <label class="cr-field"><span>Courier name *</span>
                <input class="input" type="text" name="name" required maxlength="80" value="{{ old('name') }}" placeholder="e.g. Sundarban Courier · Dhaka local">
              </label>
              <label class="cr-field"><span>Short description</span>
                <input class="input" type="text" name="description" maxlength="255" value="{{ old('description') }}" placeholder="Counter drop at New Market branch">
              </label>
              <label class="cr-field full"><span>Note (optional)</span>
                <input class="input" type="text" name="note" maxlength="500" value="{{ old('note') }}" placeholder="Phone, rate card or anything your team should know">
              </label>
              <div class="full">
                <button class="btn btn-orange btn-sm" type="submit">+ Add Manual Courier</button>
              </div>
            </form>
          </div>
        </section>
      @endif
    </div>

    <section class="db-panel">
      <div class="db-panel-head">
        <h2>Recent API Activity</h2>
        <a class="btn btn-ghost btn-sm" href="{{ route('admin.couriers.logs') }}">All logs →</a>
      </div>
      <div class="db-table-wrap">
        <table class="db-table">
          <thead><tr><th>When</th><th>Courier</th><th>Action</th><th>Result</th></tr></thead>
          <tbody>
            @forelse ($lastLogs as $log)
              <tr>
                <td style="white-space:nowrap;">{{ \App\Support\Clock::display($log->created_at, 'd M, H:i') }}<br><span class="cr-sub">{{ $log->duration_ms }} ms · {{ $log->http_status ? 'HTTP '.$log->http_status : 'no response' }}</span></td>
                <td><b>{{ $log->courier_code }}</b>@if ($log->order_no)<br><span class="cr-sub">{{ $log->order_no }}</span>@endif</td>
                <td>{{ $log->actionLabel() }}</td>
                <td>
                  @if ($log->ok)
                    <span class="pill success">OK</span>
                  @else
                    <span class="pill danger">Failed</span>
                    <span class="cr-sub">{{ \Illuminate\Support\Str::limit($log->error, 70) }}</span>
                  @endif
                </td>
              </tr>
            @empty
              <tr><td colspan="4" class="cr-empty-box">No API calls yet. Configure Pathao / Steadfast / RedX and press “Test connection”.</td></tr>
            @endforelse
          </tbody>
        </table>
      </div>
    </section>
  </div>
@endsection
