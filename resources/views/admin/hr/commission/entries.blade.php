@extends('layouts.admin')
@section('title', 'Commission Entries — HR — Universe Tech Admin')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/hr.css') }}">
@endpush

@section('content')
  @php $canManage = auth('admin')->user()?->role?->hasPermission('commission.manage'); @endphp

  <div class="db-page-head">
    <div>
      <h1>Commission Entries</h1>
      <p>The signed staff-commission ledger. Every POS sale line credited to a “Sold by” staff member creates a positive <b>earned</b> row; a POS return adds a negative <b>reversed</b> clawback row pointing at the original. Payroll pulls the unpaid rows up to the month end into <span class="hr-mono">payroll_items.commission</span> and marks them <b>paid</b>.</p>
    </div>
    <div class="hr-actions">
      <a class="btn btn-ghost btn-sm" href="{{ route('admin.hr.commission.rules') }}">Commission Rules</a>
      <a class="btn btn-ghost btn-sm" href="{{ route('admin.hr.commission.statement') }}">Staff Sales Statement</a>
    </div>
  </div>

  <div class="hr-tabs">
    <a class="hr-tab {{ $status === '' ? 'active' : '' }}" href="{{ route('admin.hr.commission.entries', array_filter(['employee_id' => $employeeId ?: null, 'from' => $from, 'to' => $to, 'q' => $q ?: null])) }}">All <span class="n">{{ $total }}</span></a>
    @foreach ($statuses as $key => $label)
      <a class="hr-tab {{ $status === $key ? 'active' : '' }}" href="{{ route('admin.hr.commission.entries', array_filter(['status' => $key, 'employee_id' => $employeeId ?: null, 'from' => $from, 'to' => $to, 'q' => $q ?: null])) }}">{{ $label }} <span class="n">{{ $counts[$key] ?? 0 }}</span></a>
    @endforeach
  </div>

  <div class="hr-totbar">
    <div class="hr-tot"><span class="k">Entries (filtered)</span><span class="v">{{ number_format($summary['count']) }}</span></div>
    <div class="hr-tot"><span class="k">Net units</span><span class="v">{{ number_format($summary['units']) }}</span></div>
    <div class="hr-tot"><span class="k">Net sale value</span><span class="v">{{ \App\Support\Money::format($summary['sales']) }}</span></div>
    <div class="hr-tot primary"><span class="k">Net commission</span><span class="v">{{ \App\Support\Money::format($summary['commission']) }}</span></div>
  </div>

  <section class="db-panel">
    <div class="db-panel-head">
      <h2>Filter</h2>
      @if ($canManage && $earnedCount > 0)
        <form method="post" action="{{ route('admin.hr.commission.entries.approve-all') }}" onsubmit="return confirm('Approve every earned commission entry ({{ $earnedCount }})? Approved rows stay payable in payroll.');" style="display:inline;">
          @csrf
          <input type="hidden" name="employee_id" value="{{ $employeeId ?: '' }}">
          <input type="hidden" name="from" value="{{ $from }}">
          <input type="hidden" name="to" value="{{ $to }}">
          <button class="btn btn-orange btn-sm" type="submit">Approve all earned ({{ $earnedCount }})</button>
        </form>
      @endif
    </div>
    <div class="db-panel-body">
      <form class="filter-row" method="get" action="{{ route('admin.hr.commission.entries') }}" style="flex-wrap:wrap;">
        @if ($status !== '')<input type="hidden" name="status" value="{{ $status }}">@endif
        <label style="font-size:12px;font-weight:600;color:#55606e;">Staff
          <select class="select" name="employee_id" style="margin-top:4px;min-width:200px;">
            <option value="">All staff</option>
            @foreach ($employees as $emp)
              <option value="{{ $emp->id }}" @selected($employeeId === $emp->id)>{{ $emp->name }} ({{ $emp->employee_code }})</option>
            @endforeach
          </select>
        </label>
        <label style="font-size:12px;font-weight:600;color:#55606e;">From
          <input class="input" type="date" name="from" value="{{ $from }}" style="margin-top:4px;">
        </label>
        <label style="font-size:12px;font-weight:600;color:#55606e;">To
          <input class="input" type="date" name="to" value="{{ $to }}" style="margin-top:4px;">
        </label>
        <label style="font-size:12px;font-weight:600;color:#55606e;">Search
          <input class="input" type="search" name="q" value="{{ $q }}" placeholder="Staff, order no or product…" style="margin-top:4px;min-width:210px;">
        </label>
        <button class="btn btn-orange btn-sm" type="submit">Apply</button>
        <a class="btn btn-ghost btn-sm" href="{{ route('admin.hr.commission.entries') }}">Reset</a>
      </form>
    </div>

    <div class="db-table-wrap">
      <table class="db-table">
        <thead>
          <tr>
            <th>Date</th>
            <th>Staff</th>
            <th>Order</th>
            <th>Product</th>
            <th class="hr-num">Qty</th>
            <th class="hr-num">Sale value</th>
            <th class="hr-num">Rule</th>
            <th class="hr-num">Commission</th>
            <th>Status</th>
            <th>Payroll</th>
            <th></th>
          </tr>
        </thead>
        <tbody>
          @forelse ($entries as $entry)
            <tr class="{{ $entry->isReversal() ? 'hr-dim' : '' }}">
              <td style="white-space:nowrap;">{{ $entry->entry_date?->format('d M Y') }}</td>
              <td>
                <b>{{ $entry->employee?->name ?? 'Employee #'.$entry->employee_id }}</b>
                <span class="hr-sub"><span class="hr-mono">{{ $entry->employee?->employee_code }}</span></span>
              </td>
              <td>
                @if ($entry->order)
                  <a href="{{ route('admin.pos.sales.show', ['order' => $entry->order->order_no]) }}" class="hr-mono">{{ $entry->order->order_no }}</a>
                @else
                  #{{ $entry->order_id }}
                @endif
                @if ($entry->reversalOf)<span class="hr-sub">clawback of #{{ $entry->reversalOf->id }}</span>@endif
              </td>
              <td>
                {{ $entry->product?->name ?? 'Product #'.$entry->product_id }}
                @if ($entry->note)<span class="hr-sub">{{ $entry->note }}</span>@endif
              </td>
              <td class="hr-num">{{ $entry->qty > 0 ? '+' : '' }}{{ (int) $entry->qty }}</td>
              <td class="hr-num">{{ \App\Support\Money::format((float) $entry->sale_amount) }}</td>
              <td class="hr-num">
                {{ $entry->rateLabel() }}
                @if ($entry->rule)<span class="hr-sub">{{ $entry->rule->name }}</span>@endif
              </td>
              <td class="hr-num"><b>{{ \App\Support\Money::format((float) $entry->commission_amount) }}</b></td>
              <td>
                <span class="pill {{ $entry->pillClass() }}">{{ $entry->statusLabel() }}</span>
                @if ($entry->settled_at)<span class="hr-sub">{{ \App\Support\Clock::display($entry->settled_at, 'd M Y') }}</span>@endif
              </td>
              <td>
                @if ($entry->payroll)
                  <a href="{{ route('admin.hr.payrolls.show', $entry->payroll) }}">{{ \App\Models\Payroll::monthLabel((string) $entry->payroll->month) }}</a>
                @else
                  —
                @endif
              </td>
              <td>
                @if ($canManage && $entry->status === \App\Models\CommissionEntry::STATUS_EARNED)
                  <form method="post" action="{{ route('admin.hr.commission.entries.approve', $entry) }}" style="display:inline;">
                    @csrf
                    <button class="btn btn-ghost btn-sm" type="submit">Approve</button>
                  </form>
                @endif
              </td>
            </tr>
          @empty
            <tr><td colspan="11" class="hr-empty">No commission entries match this view. Sell on the POS terminal with a “Sold by” staff member picked and the rows land here automatically.</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>

    @if ($entries->total() > 0)
      <div class="db-panel-body" style="padding-top:0;">
        @include('partials.pagination', ['paginator' => $entries, 'noun' => 'commission entries'])
      </div>
    @endif
  </section>
@endsection
