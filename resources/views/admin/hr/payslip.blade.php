<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Payslip {{ $employee?->employee_code }} — {{ $monthLabel }} — {{ \App\Models\Setting::get('site_name', 'Universe Tech') }}</title>
  @php
    $narrow = request()->query('size') === '80mm';
    $siteName = \App\Models\Setting::get('site_name', 'Universe Tech');
    $hotline = (string) \App\Models\Setting::get('hotline', '');
    $snap = $item->attendance_snapshot ?? [];
    $adj = (float) $item->adjustment;
  @endphp
  <style>
    @page { size: {{ $narrow ? '80mm auto' : 'A4' }}; margin: {{ $narrow ? '0' : '12mm' }}; }
    * { box-sizing: border-box; }
    html, body { margin: 0; padding: 0; }
    body { font-family: 'Segoe UI', Arial, sans-serif; font-size: 13px; color: #1f2937; background: #eef0f3; }
    .ps-toolbar { position: sticky; top: 0; z-index: 5; display: flex; gap: 8px; justify-content: center; align-items: center; padding: 10px; background: #1f2937; }
    .ps-toolbar button, .ps-toolbar a { font-family: inherit; font-size: 13px; font-weight: 700; padding: 8px 16px; border-radius: 7px; border: 1px solid #374151; background: #111827; color: #fff; cursor: pointer; text-decoration: none; }
    .ps-toolbar button.primary { background: #24a148; border-color: #24a148; }
    .ps-toolbar a.on { background: #17355c; border-color: #2f6db3; }
    .ps-paper { background: #fff; margin: 14px auto 34px; box-shadow: 0 4px 18px rgba(0,0,0,.14); }
    body:not(.narrow) .ps-paper { width: 210mm; padding: 14mm 14mm 16mm; }
    body.narrow .ps-paper { width: 80mm; padding: 5mm 4mm 6mm; font-size: 11px; }

    .ps-head { display: flex; justify-content: space-between; gap: 16px; border-bottom: 2px solid #17355c; padding-bottom: 10px; margin-bottom: 14px; }
    .ps-brand { font-size: 20px; font-weight: 800; color: #17355c; letter-spacing: .2px; }
    .ps-brand small { display: block; font-size: 11.5px; font-weight: 500; color: #69707c; margin-top: 2px; letter-spacing: 0; }
    .ps-title { text-align: right; }
    .ps-title .t { font-size: 15px; font-weight: 800; text-transform: uppercase; letter-spacing: 1px; color: #17355c; }
    .ps-title .m { font-size: 13px; font-weight: 700; color: #b4552d; margin-top: 3px; }
    .ps-title .s { display: inline-block; margin-top: 5px; padding: 2px 9px; border-radius: 999px; font-size: 10.5px; font-weight: 800; letter-spacing: .4px; text-transform: uppercase; }
    .ps-paid { background: #e2f4e9; color: #17703a; border: 1px solid #b9e2c6; }
    .ps-unpaid { background: #fff2d9; color: #8a5a00; border: 1px solid #f0d78c; }

    .ps-meta { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 4px 22px; margin-bottom: 14px; }
    .ps-meta .row { display: flex; justify-content: space-between; gap: 10px; padding: 4px 0; border-bottom: 1px dashed #e3e8ef; }
    .ps-meta .k { color: #7b8490; font-size: 11.5px; }
    .ps-meta .v { font-weight: 700; text-align: right; }

    .ps-cols { display: grid; grid-template-columns: 1fr 1fr; gap: 18px; margin-bottom: 14px; }
    .ps-box { border: 1px solid #d7dee8; border-radius: 8px; overflow: hidden; }
    .ps-box h3 { margin: 0; padding: 7px 10px; font-size: 11px; letter-spacing: .6px; text-transform: uppercase; background: #f2f6fb; color: #17355c; border-bottom: 1px solid #d7dee8; }
    .ps-box table { width: 100%; border-collapse: collapse; }
    .ps-box td { padding: 6px 10px; font-size: 12.5px; border-bottom: 1px solid #f0f3f7; }
    .ps-box td.r { text-align: right; white-space: nowrap; font-variant-numeric: tabular-nums; font-weight: 600; }
    .ps-box tr:last-child td { border-bottom: 0; }
    .ps-box tr.sum td { font-weight: 800; color: #17355c; background: #fbfcfd; border-top: 1.5px solid #d7dee8; }

    .ps-net { display: flex; justify-content: space-between; align-items: center; gap: 12px; background: #17355c; color: #fff; border-radius: 9px; padding: 11px 16px; margin-bottom: 14px; }
    .ps-net .k { font-size: 11px; letter-spacing: .8px; text-transform: uppercase; opacity: .8; font-weight: 700; }
    .ps-net .v { font-size: 22px; font-weight: 800; font-variant-numeric: tabular-nums; }
    .ps-net .words { font-size: 11px; opacity: .75; text-align: right; }

    .ps-att { width: 100%; border-collapse: collapse; margin-bottom: 14px; }
    .ps-att th { font-size: 10px; letter-spacing: .4px; text-transform: uppercase; color: #7b8490; font-weight: 800; padding: 5px 6px; border-bottom: 1px solid #d7dee8; text-align: center; }
    .ps-att td { padding: 5px 6px; border-bottom: 1px solid #f0f3f7; text-align: center; font-weight: 700; font-variant-numeric: tabular-nums; }
    .ps-att th:first-child, .ps-att td:first-child { text-align: left; }
    .ps-note { font-size: 11.5px; color: #69707c; margin: 0 0 16px; }
    .ps-sign { display: grid; grid-template-columns: 1fr 1fr; gap: 40px; margin-top: 44px; }
    .ps-sign div { border-top: 1px solid #98a1ad; padding-top: 5px; font-size: 11.5px; color: #55606e; text-align: center; }
    .ps-foot { margin-top: 16px; text-align: center; font-size: 10.5px; color: #98a1ad; }

    body.narrow .ps-head { flex-direction: column; gap: 6px; }
    body.narrow .ps-title { text-align: left; }
    body.narrow .ps-meta { grid-template-columns: 1fr; }
    body.narrow .ps-cols { grid-template-columns: 1fr; gap: 10px; }
    body.narrow .ps-net .v { font-size: 18px; }
    body.narrow .ps-net .words { display: none; }
    body.narrow .ps-sign { grid-template-columns: 1fr; gap: 26px; margin-top: 28px; }
    body.narrow .ps-att th, body.narrow .ps-att td { padding: 4px 2px; }

    @media print {
      body { background: #fff; }
      .ps-toolbar { display: none; }
      .ps-paper { width: auto; margin: 0; padding: 0; box-shadow: none; }
      body:not(.narrow) .ps-paper { padding: 0; }
      body.narrow .ps-paper { padding: 0 2mm; }
    }
  </style>
</head>
<body class="{{ $narrow ? 'narrow' : '' }}">
  <div class="ps-toolbar">
    <button type="button" class="primary" onclick="window.print()">Print Payslip</button>
    <a href="{{ route('admin.hr.payslips.show', $item) }}" class="{{ $narrow ? '' : 'on' }}">A4</a>
    <a href="{{ route('admin.hr.payslips.show', ['payrollItem' => $item->id, 'size' => '80mm']) }}" class="{{ $narrow ? 'on' : '' }}">80mm</a>
    <button type="button" onclick="window.close()">Close</button>
  </div>

  <div class="ps-paper">
    <div class="ps-head">
      <div class="ps-brand">
        {{ $siteName }}
        <small>Salary Payslip · {{ $monthLabel }}@if ($hotline !== '') · Hotline {{ $hotline }}@endif</small>
      </div>
      <div class="ps-title">
        <div class="t">Payslip</div>
        <div class="m">{{ $monthLabel }}@if ($payroll) · {{ $payroll->title }}@endif</div>
        <div>
          @if ($item->isPaid())
            <span class="s ps-paid">Paid · {{ $item->paymentMethodLabel() }} · {{ \App\Support\Clock::display($item->paid_at, 'd M Y') }}</span>
          @else
            <span class="s ps-unpaid">Unpaid · {{ $payroll?->statusLabel() ?? 'Draft' }}</span>
          @endif
        </div>
      </div>
    </div>

    <div class="ps-meta">
      <div class="row"><span class="k">Employee</span><span class="v">{{ $employee?->name ?? 'Deleted employee' }}</span></div>
      <div class="row"><span class="k">Employee code</span><span class="v">{{ $employee?->employee_code ?? '—' }}</span></div>
      <div class="row"><span class="k">Designation</span><span class="v">{{ $employee?->designation?->name ?? '—' }}</span></div>
      <div class="row"><span class="k">Department</span><span class="v">{{ $employee?->department?->name ?? '—' }}</span></div>
      <div class="row"><span class="k">Employment type</span><span class="v">{{ $employee?->employmentTypeLabel() ?? '—' }}</span></div>
      <div class="row"><span class="k">Joined</span><span class="v">{{ $employee?->joining_date?->format('d M Y') ?? '—' }}</span></div>
      <div class="row"><span class="k">Bank</span><span class="v">{{ $employee?->bank_name ?: '—' }}@if ($employee?->bank_account) · {{ $employee->bank_account }}@endif</span></div>
      <div class="row"><span class="k">bKash</span><span class="v">{{ $employee?->bkash_number ?: '—' }}</span></div>
    </div>

    <div class="ps-cols">
      <div class="ps-box">
        <h3>Earnings</h3>
        <table>
          <tr><td>Basic salary</td><td class="r">{{ \App\Support\Money::format((float) $item->basic) }}</td></tr>
          <tr><td>Allowances</td><td class="r">{{ \App\Support\Money::format((float) $item->total_allowance) }}</td></tr>
          <tr><td>Bonus</td><td class="r">{{ \App\Support\Money::format((float) $item->bonus) }}</td></tr>
          <tr><td>Overtime</td><td class="r">{{ \App\Support\Money::format((float) $item->overtime) }}</td></tr>
          <tr><td>Sales commission</td><td class="r">{{ \App\Support\Money::format((float) $item->commission) }}</td></tr>
          @if ($adj > 0)
            <tr><td>Adjustment (addition)</td><td class="r">{{ \App\Support\Money::format($adj) }}</td></tr>
          @endif
          <tr class="sum"><td>Gross earnings</td><td class="r">{{ \App\Support\Money::format((float) $item->gross) }}</td></tr>
        </table>
      </div>
      <div class="ps-box">
        <h3>Deductions</h3>
        <table>
          <tr><td>Absent deduction</td><td class="r">{{ \App\Support\Money::format((float) $item->absent_deduction) }}</td></tr>
          <tr><td>Salary deductions (tax, PF …)</td><td class="r">{{ \App\Support\Money::format((float) $item->total_deduction) }}</td></tr>
          @if ($adj < 0)
            <tr><td>Adjustment (deduction)</td><td class="r">{{ \App\Support\Money::format(abs($adj)) }}</td></tr>
          @endif
          <tr class="sum"><td>Total deductions</td><td class="r">{{ \App\Support\Money::format((float) $item->absent_deduction + (float) $item->total_deduction + ($adj < 0 ? abs($adj) : 0)) }}</td></tr>
        </table>
      </div>
    </div>

    <div class="ps-net">
      <div>
        <div class="k">Net Pay — {{ $monthLabel }}</div>
        <div class="v">{{ \App\Support\Money::format((float) $item->net_pay) }}</div>
      </div>
      <div class="words">
        @if ($item->isPaid())
          Paid by {{ $item->paymentMethodLabel() }} on {{ \App\Support\Clock::display($item->paid_at, 'd M Y') }}
        @else
          Not paid yet — {{ $payroll?->statusLabel() ?? 'Draft' }} payroll
        @endif
      </div>
    </div>

    <table class="ps-att">
      <thead>
        <tr>
          <th>Attendance ({{ $monthLabel }})</th>
          <th>Working days</th>
          <th>Present</th>
          <th>Absent</th>
          <th>Late</th>
          <th>Half day</th>
          <th>Paid leave</th>
          <th>Unpaid leave</th>
          <th>Holiday</th>
          <th>Weekend</th>
        </tr>
      </thead>
      <tbody>
        <tr>
          <td>{{ (int) ($snap['absent_days_deducted'] ?? 0) }} day(s) deducted</td>
          <td>{{ (int) ($snap['working_days'] ?? 0) }}</td>
          <td>{{ (int) ($snap['present'] ?? 0) }}</td>
          <td>{{ (int) ($snap['absent'] ?? 0) }}</td>
          <td>{{ (int) ($snap['late'] ?? 0) }}</td>
          <td>{{ (int) ($snap['half_day'] ?? 0) }}</td>
          <td>{{ (int) ($snap['paid_leave_days'] ?? 0) }}</td>
          <td>{{ (int) ($snap['unpaid_leave_days'] ?? 0) }}</td>
          <td>{{ (int) ($snap['holiday'] ?? 0) }}</td>
          <td>{{ (int) ($snap['weekend'] ?? 0) }}</td>
        </tr>
      </tbody>
    </table>

    @if ($item->note)
      <p class="ps-note"><b>Note:</b> {{ $item->note }}</p>
    @endif
    <p class="ps-note">Absent deduction = (basic ÷ working days) × (absent days + ½ per half day + unpaid leave days). Sales commission = unpaid staff commission ledger entries up to the payroll month end. Net pay = gross − absent deduction − salary deductions + adjustment.</p>

    <div class="ps-sign">
      <div>Employee signature</div>
      <div>Authorized signature</div>
    </div>

    <div class="ps-foot">Generated {{ \App\Support\Clock::display(now(), 'd M Y, h:i A') }} · {{ $siteName }} HR &amp; Payroll</div>
  </div>
</body>
</html>
