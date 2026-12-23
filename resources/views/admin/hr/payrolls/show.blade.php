@extends('layouts.admin')
@section('title', 'Payroll '.$monthLabel.' — HR — Universe Tech Admin')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/hr.css') }}">
@endpush

@section('content')
  <a class="back-link" href="{{ route('admin.hr.payrolls') }}">
    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M15 5l-7 7 7 7"/></svg>
    Back to Payroll
  </a>

  <div class="db-page-head">
    <div>
      <h1>Payroll — {{ $monthLabel }} <span class="pill {{ $payroll->statusClass() }}" style="vertical-align:middle;">{{ $payroll->statusLabel() }}</span></h1>
      <p>
        {{ $payroll->title }}
        @if ($payroll->creator) · created by {{ $payroll->creator->name }} on {{ \App\Support\Clock::display($payroll->created_at, 'd M Y') }}@endif
        @if ($payroll->processed_at) · finalized {{ \App\Support\Clock::display($payroll->processed_at, 'd M Y, h:i A') }}@endif
      </p>
    </div>
    <div class="hr-actions">
      <a class="btn btn-ghost btn-sm" href="{{ route('admin.hr.attendance.matrix', ['month' => $payroll->month]) }}">Attendance Matrix</a>
      <a class="btn btn-ghost btn-sm" href="{{ route('admin.hr.employees') }}">Employees</a>
    </div>
  </div>

  <div class="hr-totbar">
    <div class="hr-tot"><span class="k">Employees</span><span class="v">{{ $totals['count'] }}</span></div>
    <div class="hr-tot"><span class="k">Paid</span><span class="v {{ $totals['paid'] === $totals['count'] && $totals['count'] > 0 ? 'green' : '' }}">{{ $totals['paid'] }} / {{ $totals['count'] }}</span></div>
    <div class="hr-tot"><span class="k">Basic</span><span class="v">{{ \App\Support\Money::format($totals['basic']) }}</span></div>
    <div class="hr-tot"><span class="k">Allowances</span><span class="v">{{ \App\Support\Money::format($totals['allowance']) }}</span></div>
    <div class="hr-tot"><span class="k">Deductions</span><span class="v">{{ \App\Support\Money::format($totals['deduction']) }}</span></div>
    <div class="hr-tot"><span class="k">Absent Deduction</span><span class="v red">{{ \App\Support\Money::format($totals['absent']) }}</span></div>
    <div class="hr-tot"><span class="k">Bonus + Overtime</span><span class="v">{{ \App\Support\Money::format($totals['bonus'] + $totals['overtime']) }}</span></div>
    <div class="hr-tot"><span class="k">Commission</span><span class="v">{{ \App\Support\Money::format($totals['commission']) }}</span></div>
    <div class="hr-tot"><span class="k">Adjustment</span><span class="v">{{ \App\Support\Money::format($totals['adjustment']) }}</span></div>
    <div class="hr-tot"><span class="k">Gross</span><span class="v">{{ \App\Support\Money::format($totals['gross']) }}</span></div>
    <div class="hr-tot primary"><span class="k">Net Pay Total</span><span class="v">{{ \App\Support\Money::format($totals['net']) }}</span></div>
  </div>

  @if ($payroll->isDraft())
    {{-- ============================================================ DRAFT WORKSHEET (editable) --}}
    <section class="db-panel">
      <div class="db-panel-head">
        <h2>Draft Worksheet</h2>
        <span class="pill muted">Edit bonus / overtime / adjustment / note, then Save Draft</span>
      </div>
      <form method="post" action="{{ route('admin.hr.payrolls.save', $payroll) }}" id="hr-pay-form">
        @csrf
        <div class="db-table-wrap">
          <table class="hr-pay-table">
            <thead>
              <tr>
                <th>Employee</th>
                <th class="r">Basic</th>
                <th class="r">Allowances</th>
                <th class="r">Deductions</th>
                <th class="r">Absent Ded.</th>
                <th class="r">Bonus</th>
                <th class="r">Overtime</th>
                <th class="r">Commission</th>
                <th class="r">Adjustment</th>
                <th class="r">Gross</th>
                <th class="r">Net Pay</th>
                <th>Note</th>
                <th></th>
              </tr>
            </thead>
            <tbody>
              @forelse ($payroll->items as $item)
                @php $snap = $item->attendance_snapshot ?? []; @endphp
                <tr data-row="{{ $item->id }}" data-base="{{ (float) $item->basic + (float) $item->total_allowance }}" data-absent="{{ (float) $item->absent_deduction }}" data-deduct="{{ (float) $item->total_deduction }}" data-commission="{{ (float) $item->commission }}">
                  <td>
                    <div class="hr-emp-cell">
                      <span class="hr-avatar sm">{{ $item->employee ? $item->employee->initials() : '?' }}</span>
                      <div>
                        <b>{{ $item->employee?->name ?? 'Deleted employee' }}</b>
                        <span class="hr-sub"><span class="hr-mono">{{ $item->employee?->employee_code }}</span> · {{ $item->employee?->designation?->name ?? '—' }}</span>
                      </div>
                    </div>
                  </td>
                  <td class="hr-pay-amt r">{{ \App\Support\Money::format((float) $item->basic) }}</td>
                  <td class="hr-pay-amt r">{{ \App\Support\Money::format((float) $item->total_allowance) }}</td>
                  <td class="hr-pay-amt r">{{ \App\Support\Money::format((float) $item->total_deduction) }}</td>
                  <td class="hr-pay-amt r">
                    {{ \App\Support\Money::format((float) $item->absent_deduction) }}
                    <small title="Attendance snapshot">WD {{ (int) ($snap['working_days'] ?? 0) }} · A {{ (int) ($snap['absent'] ?? 0) }} · ½ {{ (int) ($snap['half_day'] ?? 0) }} · UL {{ (int) ($snap['unpaid_leave_days'] ?? 0) }}</small>
                  </td>
                  <td class="r"><input class="input hr-pay-inp" type="number" step="0.01" min="0" name="rows[{{ $item->id }}][bonus]" value="{{ (float) $item->bonus }}" data-calc="bonus"></td>
                  <td class="r"><input class="input hr-pay-inp" type="number" step="0.01" min="0" name="rows[{{ $item->id }}][overtime]" value="{{ (float) $item->overtime }}" data-calc="overtime"></td>
                  <td class="hr-pay-amt r" title="Unpaid commission entries locked into this payslip at finalize">{{ \App\Support\Money::format((float) $item->commission) }}</td>
                  <td class="r"><input class="input hr-pay-inp" type="number" step="0.01" name="rows[{{ $item->id }}][adjustment]" value="{{ (float) $item->adjustment }}" data-calc="adjustment"></td>
                  <td class="hr-pay-amt r"><b data-gross>{{ \App\Support\Money::format((float) $item->gross) }}</b></td>
                  <td class="hr-pay-amt r"><b data-net>{{ \App\Support\Money::format((float) $item->net_pay) }}</b></td>
                  <td><input class="input hr-pay-note" type="text" name="rows[{{ $item->id }}][note]" maxlength="250" value="{{ $item->note }}" placeholder="Optional"></td>
                  <td><a class="btn btn-ghost btn-sm" href="{{ route('admin.hr.payslips.show', $item) }}" target="_blank" rel="noopener">Payslip</a></td>
                </tr>
              @empty
                <tr><td colspan="13" class="hr-empty">No payslip lines in this payroll.</td></tr>
              @endforelse
            </tbody>
          </table>
        </div>
        <div class="db-panel-body" style="display:flex;flex-wrap:wrap;gap:10px;align-items:center;border-top:1px solid #eef1f5;">
          <button class="btn btn-orange" type="submit">Save Draft</button>
          <span class="hr-sub" style="display:inline;">Gross = basic + allowances + commission + bonus + overtime · Net = gross − absent deduction − deductions + adjustment (a negative adjustment deducts, positive adds). Commission = unpaid ledger rows up to month end — it refreshes from the ledger when you Recalculate or Finalize.</span>
        </div>
      </form>

      <div class="db-panel-body" style="display:flex;flex-wrap:wrap;gap:10px;align-items:center;border-top:1px solid #eef1f5;">
        <form method="post" action="{{ route('admin.hr.payrolls.recalculate', $payroll) }}" style="display:inline;">
          @csrf
          <button class="btn btn-ghost btn-sm" type="submit">Recalculate from Attendance</button>
        </form>
        <form method="post" action="{{ route('admin.hr.payrolls.finalize', $payroll) }}" style="display:inline;" onsubmit="return confirm('Finalize this payroll? The worksheet becomes read-only and employees can be marked paid.');">
          @csrf
          <button class="btn btn-orange btn-sm" type="submit">Finalize Payroll</button>
        </form>
        <form method="post" action="{{ route('admin.hr.payrolls.destroy', $payroll) }}" style="display:inline;margin-left:auto;" onsubmit="return confirm('Delete this draft payroll? All {{ $payroll->items->count() }} payslip lines are removed.');">
          @csrf
          <button class="btn btn-ghost btn-sm" type="submit">Delete Draft</button>
        </form>
      </div>
    </section>
  @else
    {{-- ============================================================ FINALIZED / PAID (locked) --}}
    <section class="db-panel">
      <div class="db-panel-head">
        <h2>{{ $payroll->isPaid() ? 'Paid Payslips' : 'Finalized Worksheet' }}</h2>
        <span class="pill {{ $payroll->statusClass() }}">{{ $payroll->statusLabel() }}</span>
      </div>

      @if ($payroll->isFinalized())
        <div class="db-panel-body" style="display:flex;flex-wrap:wrap;gap:10px;align-items:flex-end;border-bottom:1px solid #eef1f5;">
          <form method="post" action="{{ route('admin.hr.payrolls.paid', $payroll) }}" class="hr-inline-form" onsubmit="return confirm('Mark every unpaid employee as paid with the selected method?');">
            @csrf
            <label>Payment method
              <select class="select" name="method" required>
                @foreach ($paymentMethods as $key => $label)
                  <option value="{{ $key }}">{{ $label }}</option>
                @endforeach
              </select>
            </label>
            <label class="hr-check" style="padding-bottom:8px;">
              <input type="checkbox" name="post_voucher" value="1" checked> Post salary voucher when everyone is paid
            </label>
            <button class="btn btn-orange btn-sm" type="submit">Mark All Unpaid as Paid</button>
          </form>
          <span class="hr-sub" style="display:inline;padding-bottom:8px;">{{ $totals['count'] - $totals['paid'] }} of {{ $totals['count'] }} still unpaid — you can also pay one employee at a time in the table.</span>
        </div>
      @endif

      <div class="db-table-wrap">
        <table class="hr-pay-table">
          <thead>
            <tr>
              <th>Employee</th>
              <th class="r">Basic</th>
              <th class="r">Allowances</th>
              <th class="r">Deductions</th>
              <th class="r">Absent Ded.</th>
              <th class="r">Bonus</th>
              <th class="r">Overtime</th>
              <th class="r">Commission</th>
              <th class="r">Adjustment</th>
              <th class="r">Gross</th>
              <th class="r">Net Pay</th>
              <th>Payment</th>
              <th></th>
            </tr>
          </thead>
          <tbody>
            @forelse ($payroll->items as $item)
              @php $snap = $item->attendance_snapshot ?? []; @endphp
              <tr class="{{ $item->isPaid() ? 'paid' : '' }}">
                <td>
                  <div class="hr-emp-cell">
                    <span class="hr-avatar sm">{{ $item->employee ? $item->employee->initials() : '?' }}</span>
                    <div>
                      <b>{{ $item->employee?->name ?? 'Deleted employee' }}</b>
                      <span class="hr-sub"><span class="hr-mono">{{ $item->employee?->employee_code }}</span> · {{ $item->employee?->designation?->name ?? '—' }}@if ($item->note) · {{ $item->note }}@endif</span>
                    </div>
                  </div>
                </td>
                <td class="hr-pay-amt r">{{ \App\Support\Money::format((float) $item->basic) }}</td>
                <td class="hr-pay-amt r">{{ \App\Support\Money::format((float) $item->total_allowance) }}</td>
                <td class="hr-pay-amt r">{{ \App\Support\Money::format((float) $item->total_deduction) }}</td>
                <td class="hr-pay-amt r">
                  {{ \App\Support\Money::format((float) $item->absent_deduction) }}
                  <small title="Attendance snapshot">WD {{ (int) ($snap['working_days'] ?? 0) }} · A {{ (int) ($snap['absent'] ?? 0) }} · ½ {{ (int) ($snap['half_day'] ?? 0) }} · UL {{ (int) ($snap['unpaid_leave_days'] ?? 0) }}</small>
                </td>
                <td class="hr-pay-amt r">{{ \App\Support\Money::format((float) $item->bonus) }}</td>
                <td class="hr-pay-amt r">{{ \App\Support\Money::format((float) $item->overtime) }}</td>
                <td class="hr-pay-amt r">{{ \App\Support\Money::format((float) $item->commission) }}</td>
                <td class="hr-pay-amt r">{{ \App\Support\Money::format((float) $item->adjustment) }}</td>
                <td class="hr-pay-amt r">{{ \App\Support\Money::format((float) $item->gross) }}</td>
                <td class="hr-pay-amt r"><b>{{ \App\Support\Money::format((float) $item->net_pay) }}</b></td>
                <td>
                  @if ($item->isPaid())
                    <span class="pill success">Paid</span>
                    <span class="hr-sub">{{ $item->paymentMethodLabel() }} · {{ \App\Support\Clock::display($item->paid_at, 'd M Y') }}</span>
                  @elseif ($payroll->isFinalized())
                    <form method="post" action="{{ route('admin.hr.payrolls.paid', $payroll) }}" class="hr-actions" style="gap:5px;">
                      @csrf
                      <input type="hidden" name="item_id" value="{{ $item->id }}">
                      <select class="select" name="method" style="padding:4px 6px;font-size:12px;">
                        @foreach ($paymentMethods as $key => $label)
                          <option value="{{ $key }}">{{ $label }}</option>
                        @endforeach
                      </select>
                      <button class="btn btn-orange btn-sm" type="submit">Mark Paid</button>
                    </form>
                  @else
                    <span class="pill pending">Unpaid</span>
                  @endif
                </td>
                <td>
                  <div class="hr-pay-actions">
                    <a class="btn btn-ghost btn-sm" href="{{ route('admin.hr.payslips.show', $item) }}" target="_blank" rel="noopener">Payslip</a>
                  </div>
                </td>
              </tr>
            @empty
              <tr><td colspan="13" class="hr-empty">No payslip lines in this payroll.</td></tr>
            @endforelse
          </tbody>
          <tfoot>
            <tr>
              <td>Totals ({{ $totals['count'] }} employees)</td>
              <td class="r">{{ \App\Support\Money::format($totals['basic']) }}</td>
              <td class="r">{{ \App\Support\Money::format($totals['allowance']) }}</td>
              <td class="r">{{ \App\Support\Money::format($totals['deduction']) }}</td>
              <td class="r">{{ \App\Support\Money::format($totals['absent']) }}</td>
              <td class="r">{{ \App\Support\Money::format($totals['bonus']) }}</td>
              <td class="r">{{ \App\Support\Money::format($totals['overtime']) }}</td>
              <td class="r">{{ \App\Support\Money::format($totals['commission']) }}</td>
              <td class="r">{{ \App\Support\Money::format($totals['adjustment']) }}</td>
              <td class="r">{{ \App\Support\Money::format($totals['gross']) }}</td>
              <td class="r">{{ \App\Support\Money::format($totals['net']) }}</td>
              <td colspan="2"></td>
            </tr>
          </tfoot>
        </table>
      </div>
    </section>

    {{-- ============================================================ SALARY VOUCHER --}}
    <section class="db-panel">
      <div class="db-panel-head">
        <h2>Salary Voucher (Accounts)</h2>
        @if ($voucher)
          <span class="pill {{ $voucher->statusClass() }}">{{ $voucher->statusLabel() }}</span>
        @else
          <span class="pill muted">Not posted</span>
        @endif
      </div>
      <div class="db-panel-body">
        @if ($voucher)
          <div style="display:flex;flex-wrap:wrap;gap:18px;align-items:center;justify-content:space-between;">
            <div>
              <b class="hr-mono">{{ $voucher->voucher_no }}</b> · {{ $voucher->typeLabel() }} · {{ $voucher->date?->format('d M Y') }} · <b>{{ \App\Support\Money::format((float) $voucher->total_amount) }}</b>
              <span class="hr-sub">{{ $voucher->narration }} — Dr Salary Expense, Cr Cash (cash-paid lines) / Bank (bank &amp; bKash lines).</span>
            </div>
            <a class="btn btn-ghost btn-sm" href="{{ route('admin.accounts.vouchers.show', $voucher) }}">Open Voucher</a>
          </div>
        @elseif ($payroll->isPaid())
          <form method="post" action="{{ route('admin.hr.payrolls.voucher', $payroll) }}" style="display:flex;flex-wrap:wrap;gap:10px;align-items:center;">
            @csrf
            <button class="btn btn-orange btn-sm" type="submit">Post Salary Voucher</button>
            <span class="hr-sub" style="display:inline;">Posts {{ \App\Support\Money::format($totals['net']) }} — Dr Salary Expense, Cr Cash / Bank, split by each payslip's payment method. Voucher key <span class="hr-mono">payroll:{{ $payroll->id }}</span> (posted once).</span>
          </form>
        @else
          <p class="hr-sub" style="margin:0;">The salary voucher can be posted after every employee is marked paid. Then this panel shows the voucher — Dr Salary Expense, Cr Cash / Bank — or lets you post it with one click.</p>
        @endif
      </div>
    </section>
  @endif
@endsection

@push('scripts')
@if ($payroll->isDraft())
<script>
  (function () {
    function money(n) {
      n = Math.round((Number(n) || 0) * 100) / 100;
      var neg = n < 0;
      var s = Math.abs(n).toFixed(2).split('.');
      var whole = s[0];
      var last3 = whole.slice(-3);
      var rest = whole.slice(0, -3);
      if (rest) rest = rest.replace(/\B(?=(\d{2})+(?!\d))/g, ',') + ',';
      return (neg ? '-' : '') + '\u09F3' + rest + last3 + '.' + s[1];
    }
    document.querySelectorAll('#hr-pay-form tr[data-row]').forEach(function (tr) {
      var inputs = tr.querySelectorAll('input[data-calc]');
      function recalc() {
        var vals = {};
        inputs.forEach(function (i) { vals[i.getAttribute('data-calc')] = Number(i.value) || 0; });
        var grossEl = tr.querySelector('[data-gross]');
        var netEl = tr.querySelector('[data-net]');
        var base = Number(tr.getAttribute('data-base') || 0);
        var absent = Number(tr.getAttribute('data-absent') || 0);
        var deduct = Number(tr.getAttribute('data-deduct') || 0);
        var comm = Number(tr.getAttribute('data-commission') || 0);
        var g = base + comm + (vals.bonus || 0) + (vals.overtime || 0);
        var n = g - absent - deduct + (vals.adjustment || 0);
        grossEl.textContent = money(g);
        netEl.textContent = money(n);
      }
      tr.addEventListener('input', function (e) { if (e.target.hasAttribute('data-calc')) recalc(); });
    });
  })();
</script>
@endif
@endpush
