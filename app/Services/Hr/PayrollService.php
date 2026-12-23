<?php

namespace App\Services\Hr;

use App\Models\Employee;
use App\Models\Payroll;
use App\Models\PayrollItem;
use App\Models\SalaryComponent;
use App\Models\Voucher;
use App\Services\Accounts\LedgerService;
use App\Support\Clock;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Monthly payroll (Phase 15).
 *
 *   createDraft()      one payroll per month → payroll_items for active employees (joined on/before month end)
 *   compute()          basic, allowances, deductions, absent deduction + attendance snapshot for one employee
 *   saveDraft()        manual bonus / overtime / adjustment / note edits (live totals)
 *   recalculateDraft() re-pull attendance + components, keep manual fields
 *   finalize()         lock the worksheet
 *   markPaid()         mark all / one employee paid (payment method) → payroll becomes paid when everyone is paid
 *   postVoucher()      optional Accounts voucher: Dr Salary Expense, Cr Cash / Bank  (key payroll:{id})
 *
 *   gross   = basic + total_allowance + bonus + overtime + commission
 *   net_pay = gross − absent_deduction − total_deduction + adjustment
 *
 *   commission (Phase 21) = unpaid staff commission ledger rows up to the month end
 *                           (earned + approved + reversed clawbacks, payroll_id NULL);
 *                           locked (payroll_id stamped) at finalize, settled (status paid) at markPaid.
 *
 *   absent_deduction = (basic ÷ working_days) × (absent days + ½ per half_day + unpaid leave days)
 *   working_days     = days in month − weekend rows − holiday rows (from attendance)
 */
class PayrollService
{
    public function __construct(
        private readonly AttendanceService $attendance,
        private readonly LedgerService $ledger,
        private readonly CommissionService $commission,
    ) {
    }

    public function createDraft(string $month, ?string $title = null, ?int $actorId = null): Payroll
    {
        $bounds = Payroll::monthBounds($month);
        if (! $bounds) {
            throw new HrException('Pick a valid payroll month.');
        }
        [$start, $end] = $bounds;
        $month = $start->format('Y-m');
        $label = Payroll::monthLabel($month);

        if (Payroll::query()->where('month', $month)->exists()) {
            throw new HrException('A payroll for '.$label.' already exists — open that run instead.');
        }

        $employees = Employee::query()
            ->where('status', Employee::STATUS_ACTIVE)
            ->whereDate('joining_date', '<=', $end->format('Y-m-d'))
            ->with('salaryComponents')
            ->orderBy('employee_code')
            ->get();
        if ($employees->isEmpty()) {
            throw new HrException('No active employees who joined on or before '.$end->format('d M Y').' — add employees first.');
        }

        $title = $title !== null ? trim($title) : '';

        return DB::transaction(function () use ($month, $label, $title, $actorId, $employees): Payroll {
            $payroll = Payroll::query()->create([
                'month' => $month,
                'title' => $title !== '' ? Str::limit($title, 150, '') : 'Salary — '.$label,
                'status' => Payroll::STATUS_DRAFT,
                'created_by' => $actorId,
            ]);

            foreach ($employees as $employee) {
                $calc = $this->compute($employee, $month);
                $payroll->items()->create($calc + ['employee_id' => $employee->id]);
            }

            return $payroll->load('items');
        });
    }

    /**
     * Attendance + salary components calculation for one employee (manual fields start at 0).
     *
     * @return array<string, mixed>
     */
    public function compute(Employee $employee, string $month): array
    {
        $summary = $this->attendance->monthSummary($employee, $month);
        $basic = round((float) $employee->basic_salary, 2);

        $allowance = 0.0;
        $deduction = 0.0;
        foreach ($employee->salaryComponents as $component) {
            if (! $component->is_active) {
                continue;
            }
            $value = $component->valueFor($basic);
            if ($component->type === SalaryComponent::TYPE_ALLOWANCE) {
                $allowance += $value;
            } elseif ($component->type === SalaryComponent::TYPE_DEDUCTION) {
                $deduction += $value;
            }
        }
        $allowance = round($allowance, 2);
        $deduction = round($deduction, 2);

        $workingDays = max(0, (int) $summary['working_days']);
        $deductDays = round((float) $summary['absent'] + 0.5 * (float) $summary['half_day'] + (float) $summary['unpaid_leave_days'], 1);
        $perDay = $workingDays > 0 ? $basic / $workingDays : 0.0;
        $absentDeduction = min($basic, round($perDay * $deductDays, 2));

        $snapshot = $summary + [
            'absent_days_deducted' => $deductDays,
            'per_day' => round($perDay, 2),
        ];

        // Phase 21 — staff sales commission: every unpaid ledger row up to the month end.
        $bounds = Payroll::monthBounds($month);
        $monthEnd = $bounds ? $bounds[1]->format('Y-m-d') : Clock::now()->endOfMonth()->format('Y-m-d');
        $commission = $this->commission->pendingForPayroll($employee->id, $monthEnd);

        return [
            'basic' => $basic,
            'total_allowance' => $allowance,
            'total_deduction' => $deduction,
            'absent_deduction' => $absentDeduction,
            'bonus' => 0.0,
            'overtime' => 0.0,
            'commission' => $commission,
            'adjustment' => 0.0,
            'gross' => round($basic + $allowance + $commission, 2),
            'net_pay' => round($basic + $allowance + $commission - $absentDeduction - $deduction, 2),
            'attendance_snapshot' => $snapshot,
        ];
    }

    /** Re-pull attendance + salary components for every line (draft only). Manual fields are kept. */
    public function recalculateDraft(Payroll $payroll): Payroll
    {
        if (! $payroll->isDraft()) {
            throw new HrException('Only draft payrolls can be recalculated — this one is '.strtolower($payroll->statusLabel()).'.');
        }
        $payroll->loadMissing('items.employee.salaryComponents');

        DB::transaction(function () use ($payroll): void {
            // Any commission rows linked by an earlier finalize are released first.
            $this->commission->releasePayroll($payroll);

            foreach ($payroll->items as $item) {
                $employee = $item->employee;
                if (! $employee) {
                    continue;
                }
                $calc = $this->compute($employee, $payroll->month);
                // manual worksheet fields (bonus / overtime / adjustment) and note are kept
                unset($calc['bonus'], $calc['overtime'], $calc['adjustment']);
                $item->fill($calc);
                $this->applyTotals($item);
                $item->save();
            }
        });

        return $payroll->refresh()->load('items');
    }

    /**
     * Save manual worksheet edits (draft only).
     * $rows = [payroll_item_id => ['bonus' => …, 'overtime' => …, 'adjustment' => …, 'note' => '…']]
     */
    public function saveDraft(Payroll $payroll, array $rows): Payroll
    {
        if (! $payroll->isDraft()) {
            throw new HrException('This payroll is '.strtolower($payroll->statusLabel()).' — the worksheet is locked.');
        }

        DB::transaction(function () use ($payroll, $rows): void {
            $items = $payroll->items()->get()->keyBy('id');
            foreach ($rows as $itemId => $row) {
                $item = $items->get((int) $itemId);
                if (! $item || ! is_array($row)) {
                    continue;
                }
                $bonus = max(0.0, round((float) ($row['bonus'] ?? 0), 2));
                $overtime = max(0.0, round((float) ($row['overtime'] ?? 0), 2));
                $adjustment = round((float) ($row['adjustment'] ?? 0), 2);
                $note = trim((string) ($row['note'] ?? ''));

                $item->bonus = $bonus;
                $item->overtime = $overtime;
                $item->adjustment = $adjustment;
                $item->note = $note !== '' ? Str::limit($note, 250, '') : null;
                $this->applyTotals($item);
                $item->save();
            }
        });

        return $payroll->refresh();
    }

    public function finalize(Payroll $payroll, ?int $actorId = null): Payroll
    {
        if (! $payroll->isDraft()) {
            throw new HrException('Only a draft payroll can be finalized — this one is '.strtolower($payroll->statusLabel()).'.');
        }
        if (! $payroll->items()->exists()) {
            throw new HrException('This payroll has no payslip lines to finalize.');
        }

        $bounds = Payroll::monthBounds((string) $payroll->month);
        $monthEnd = $bounds ? $bounds[1]->format('Y-m-d') : Clock::now()->endOfMonth()->format('Y-m-d');

        DB::transaction(function () use ($payroll, $monthEnd): void {
            $lock = Payroll::query()->whereKey($payroll->id)->lockForUpdate()->firstOrFail();
            if (! $lock->isDraft()) {
                throw new HrException('Only a draft payroll can be finalized — this one is '.strtolower($lock->statusLabel()).'.');
            }

            // Phase 21 — refresh each line's commission from the ledger, then lock the rows.
            $lock->load('items.employee');
            foreach ($lock->items as $item) {
                $item->commission = $this->commission->pendingForPayroll((int) $item->employee_id, $monthEnd);
                $this->applyTotals($item);
                $item->save();
            }
            $this->commission->linkForPayroll($lock, $monthEnd);

            $lock->update([
                'status' => Payroll::STATUS_FINALIZED,
                'processed_at' => now(),
            ]);
        });

        return $payroll->refresh();
    }

    /**
     * Mark all unpaid employees (or one $itemId) as paid with a payment method.
     * When every line is paid the payroll becomes "paid"; $postVoucher then posts the salary voucher.
     */
    public function markPaid(Payroll $payroll, ?int $itemId, string $method, bool $postVoucher = false): Payroll
    {
        if (! in_array($method, array_keys((array) config('hr.payment_methods', [])), true)) {
            throw new HrException('Pick a payment method — cash, bank or bKash.');
        }
        if ($payroll->isDraft()) {
            throw new HrException('Finalize the payroll before marking employees paid.');
        }

        DB::transaction(function () use ($payroll, $itemId, $method): void {
            $lock = Payroll::query()->whereKey($payroll->id)->lockForUpdate()->firstOrFail();

            if ($itemId !== null) {
                $item = $lock->items()->whereKey($itemId)->first();
                if (! $item) {
                    throw new HrException('That payslip line does not belong to this payroll.');
                }
                if ($item->isPaid()) {
                    throw new HrException('This employee is already marked paid.');
                }
                $item->update(['paid_at' => now(), 'payment_method' => $method]);
                $this->commission->settleItem($lock, $item);
            } else {
                $unpaid = $lock->items()->whereNull('paid_at')->get();
                if ($unpaid->isEmpty()) {
                    throw new HrException('All payslips in this payroll are already paid.');
                }
                foreach ($unpaid as $item) {
                    $item->update(['paid_at' => now(), 'payment_method' => $method]);
                    $this->commission->settleItem($lock, $item);
                }
            }

            if ($lock->items()->whereNull('paid_at')->doesntExist() && $lock->status !== Payroll::STATUS_PAID) {
                $lock->update(['status' => Payroll::STATUS_PAID]);
            }
        });

        $payroll->refresh();

        if ($postVoucher && $payroll->isPaid()) {
            $this->ledger->auto('payroll', ['payroll' => $payroll]);
        }

        return $payroll;
    }

    /** Post the salary voucher for a fully paid payroll (idempotent key payroll:{id}). */
    public function postVoucher(Payroll $payroll): Voucher
    {
        if (! $payroll->isPaid()) {
            throw new HrException('Mark every employee paid before posting the salary voucher.');
        }
        $existing = $payroll->voucher();
        if ($existing) {
            throw new HrException('Voucher '.$existing->voucher_no.' is already posted for this payroll.');
        }
        $voucher = $this->ledger->auto('payroll', ['payroll' => $payroll]);
        if (! $voucher) {
            throw new HrException('The salary voucher could not be posted — check the Salary Expense mapping in Settings → Accounts and that auto-posting is on.');
        }

        return $voucher;
    }

    public function deleteDraft(Payroll $payroll): void
    {
        if (! $payroll->isDraft()) {
            throw new HrException('Only a draft payroll can be deleted — this one is '.strtolower($payroll->statusLabel()).'.');
        }
        // Release any commission rows linked to this draft before removing it.
        $this->commission->releasePayroll($payroll);
        $payroll->delete();
    }

    /** @return array<string, int|float> */
    public function totals(Payroll $payroll): array
    {
        $items = $payroll->relationLoaded('items') ? $payroll->items : $payroll->items()->get();

        return [
            'count' => $items->count(),
            'paid' => $items->filter(fn (PayrollItem $i): bool => $i->isPaid())->count(),
            'basic' => round((float) $items->sum('basic'), 2),
            'allowance' => round((float) $items->sum('total_allowance'), 2),
            'deduction' => round((float) $items->sum('total_deduction'), 2),
            'absent' => round((float) $items->sum('absent_deduction'), 2),
            'bonus' => round((float) $items->sum('bonus'), 2),
            'overtime' => round((float) $items->sum('overtime'), 2),
            'commission' => round((float) $items->sum('commission'), 2),
            'adjustment' => round((float) $items->sum('adjustment'), 2),
            'gross' => round((float) $items->sum('gross'), 2),
            'net' => round((float) $items->sum('net_pay'), 2),
        ];
    }

    /** gross = basic + allowance + bonus + overtime + commission; net = gross − absent − deduction + adjustment */
    private function applyTotals(PayrollItem $item): void
    {
        $gross = round((float) $item->basic + (float) $item->total_allowance + (float) $item->bonus + (float) $item->overtime + (float) $item->commission, 2);
        $item->gross = $gross;
        $item->net_pay = round($gross - (float) $item->absent_deduction - (float) $item->total_deduction + (float) $item->adjustment, 2);
    }
}
