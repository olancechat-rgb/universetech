@extends('layouts.admin')
@section('title', 'Stock Adjustments — Universe Tech Admin')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/inventory.css') }}">
@endpush

@section('content')
  <div class="db-page-head">
    <div>
      <h1>Stock Adjustments</h1>
      <p>Opening stock, count corrections, damage / loss write-offs and customer returns — every document posts its lines to the stock ledger immediately.</p>
    </div>
    <div class="inv-head-actions">
      <a class="btn btn-ghost btn-sm" href="{{ route('admin.inventory.movements', ['type' => 'opening']) }}">Opening Movements</a>
      <a class="btn btn-orange btn-sm" href="{{ route('admin.inventory.adjustments.create') }}">+ New Adjustment</a>
    </div>
  </div>

  <section class="db-panel">
    <div class="db-tabs">
      <a class="{{ $type === '' ? 'active' : '' }}" href="{{ route('admin.inventory.adjustments') }}">All <span class="badge-count">{{ $counts->sum() }}</span></a>
      @foreach ($types as $key => $label)
        <a class="{{ $type === $key ? 'active' : '' }}" href="{{ route('admin.inventory.adjustments', ['type' => $key]) }}">{{ \App\Models\StockAdjustment::TONES[$key][1] ?? $label }} @if (($counts[$key] ?? 0) > 0)<span class="badge-count">{{ $counts[$key] }}</span>@endif</a>
      @endforeach
    </div>

    <div class="db-table-wrap">
      <table class="db-table">
        <thead>
          <tr>
            <th>Adjustment</th>
            <th>Type</th>
            <th>Warehouse</th>
            <th>Reason</th>
            <th class="num">Lines</th>
            <th class="num">Net qty</th>
            <th>Posted by</th>
            <th>When</th>
            <th></th>
          </tr>
        </thead>
        <tbody>
          @forelse ($adjustments as $adj)
            @php $net = (int) $adj->qty_sum; @endphp
            <tr>
              <td><a href="{{ route('admin.inventory.adjustments.show', $adj) }}"><b class="inv-mono">{{ $adj->adjustment_no }}</b></a></td>
              <td><span class="pill {{ $adj->typeClass() }}">{{ $adj->typeShort() }}</span></td>
              <td>{{ $adj->warehouse?->name ?? '—' }}<br><span class="inv-prod-meta inv-mono">{{ $adj->warehouse?->code }}</span></td>
              <td>{{ \Illuminate\Support\Str::limit($adj->reason, 42) }}@if ($adj->note)<br><span class="inv-prod-meta">{{ \Illuminate\Support\Str::limit($adj->note, 48) }}</span>@endif</td>
              <td class="num">{{ $adj->items_count }}</td>
              <td class="num"><span class="inv-change {{ $net >= 0 ? 'plus' : 'minus' }}">{{ $net >= 0 ? '+' : '−' }}{{ number_format(abs($net)) }}</span></td>
              <td>{{ $adj->creator?->name ?? '—' }}</td>
              <td>{{ \App\Support\Clock::display($adj->adjusted_at, 'd M Y, h:i A') }}</td>
              <td>
                <div class="inv-actions">
                  <a class="btn btn-ghost btn-sm" href="{{ route('admin.inventory.adjustments.show', $adj) }}">View</a>
                </div>
              </td>
            </tr>
          @empty
            <tr><td colspan="9" style="text-align:center;padding:30px;color:#69707c;">No adjustments{{ $type !== '' ? ' of this type' : '' }} yet.</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
    @include('partials.pagination', ['paginator' => $adjustments])
  </section>
@endsection
