@extends('layouts.admin')
@section('title', 'Vouchers — Accounts — Universe Tech Admin')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/accounts.css') }}">
@endpush

@section('content')
  <div class="db-page-head">
    <div>
      <h1>Vouchers</h1>
      <p>Journal, payment, receipt and contra vouchers — {{ $vouchers->total() }} {{ \Illuminate\Support\Str::plural('voucher', $vouchers->total()) }}. Posted vouchers are read-only; mistakes are corrected by voiding (a reversal voucher is posted).</p>
    </div>
    <div class="acc-head-actions">
      <a class="btn btn-ghost btn-sm" href="{{ route('admin.accounts.reports.daybook') }}">Day Book</a>
      <a class="btn btn-ghost btn-sm" href="{{ route('admin.accounts.expenses') }}">Expenses</a>
      <a class="btn btn-orange btn-sm" href="{{ route('admin.accounts.vouchers.create', array_filter(['type' => $type])) }}">+ New Voucher</a>
    </div>
  </div>

  <div class="acc-tabs">
    <a class="acc-tab {{ $type === '' ? 'active' : '' }}" href="{{ route('admin.accounts.vouchers', array_filter(['status' => $status, 'q' => $search, 'from' => $from, 'to' => $to, 'branch' => $branchId ?: null])) }}">All types</a>
    @foreach ($types as $key => $meta)
      <a class="acc-tab {{ $type === $key ? 'active' : '' }}" href="{{ route('admin.accounts.vouchers', array_filter(['type' => $key, 'status' => $status, 'q' => $search, 'from' => $from, 'to' => $to, 'branch' => $branchId ?: null])) }}">{{ $meta['short'] }} <span class="acc-muted">{{ $meta['prefix'] }}</span></a>
    @endforeach
  </div>

  <section class="db-panel">
    <form class="filter-row" method="get" action="{{ route('admin.accounts.vouchers') }}" style="flex-wrap:wrap;">
      @if ($type !== '')<input type="hidden" name="type" value="{{ $type }}">@endif
      <input class="input" type="search" name="q" value="{{ $search }}" placeholder="Search voucher no, reference or narration…" style="max-width:280px;">
      <select class="select" name="status" style="max-width:160px;">
        <option value="">Any status</option>
        <option value="posted" @selected($status === 'posted')>Posted</option>
        <option value="void" @selected($status === 'void')>Void</option>
      </select>
      <select class="select" name="branch" style="max-width:190px;" aria-label="Branch">
        <option value="">Any branch / hub</option>
        @foreach ($branches as $br)
          <option value="{{ $br->id }}" @selected($branchId === $br->id)>{{ $br->name }}</option>
        @endforeach
      </select>
      <input class="input" type="date" name="from" value="{{ $from }}" style="max-width:160px;" title="From date">
      <input class="input" type="date" name="to" value="{{ $to }}" style="max-width:160px;" title="To date">
      <button class="btn btn-sm" type="submit">Apply</button>
      @if ($search !== '' || $status !== '' || $from !== '' || $to !== '' || $branchId > 0)
        <a class="btn btn-ghost btn-sm" href="{{ route('admin.accounts.vouchers', array_filter(['type' => $type])) }}">Reset</a>
      @endif
    </form>

    <div class="db-table-wrap">
      <table class="db-table">
        <thead>
          <tr>
            <th>Voucher</th>
            <th>Date</th>
            <th>Narration / Reference</th>
            <th>Source</th>
            <th>Branch</th>
            <th class="acc-num">Lines</th>
            <th class="acc-num">Amount</th>
            <th>Status</th>
            <th></th>
          </tr>
        </thead>
        <tbody>
          @forelse ($vouchers as $voucher)
            <tr class="{{ $voucher->status === 'void' ? 'acc-dim' : '' }}">
              <td>
                <a href="{{ route('admin.accounts.vouchers.show', $voucher) }}"><span class="acc-code">{{ $voucher->voucher_no }}</span></a>
                <span class="pill {{ $voucher->typeClass() }}" style="margin-left:4px;">{{ $voucher->typeShort() }}</span>
              </td>
              <td style="white-space:nowrap;">{{ $voucher->date?->format('d M Y') }}</td>
              <td>
                {{ \Illuminate\Support\Str::limit($voucher->narration, 80) }}
                @if ($voucher->reference)<span class="acc-sub">Ref: {{ $voucher->reference }}</span>@endif
              </td>
              <td><span class="pill {{ $voucher->source === 'auto' ? 'info' : 'muted' }}">{{ $voucher->sourceLabel() }}</span></td>
              <td>@if ($voucher->branch)<a href="{{ route('admin.accounts.vouchers', ['branch' => $voucher->branch_id]) }}">{{ $voucher->branch->name }}</a>@else<span class="acc-muted">—</span>@endif</td>
              <td class="acc-num">{{ $voucher->lines_count }}</td>
              <td class="acc-num"><b>{{ \App\Support\Money::format((float) $voucher->total_amount) }}</b></td>
              <td>
                <span class="pill {{ $voucher->statusClass() }}">{{ $voucher->statusLabel() }}</span>
              </td>
              <td>
                <div class="acc-actions">
                  <a class="btn btn-ghost btn-sm" href="{{ route('admin.accounts.vouchers.show', $voucher) }}">View</a>
                </div>
              </td>
            </tr>
          @empty
            <tr><td colspan="9" class="acc-empty">
              {{ $search !== '' || $status !== '' || $from !== '' || $to !== '' || $branchId > 0 ? 'No voucher matches these filters.' : 'No vouchers yet — post your first voucher.' }}
            </td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
    @include('partials.pagination', ['paginator' => $vouchers])
  </section>
@endsection
