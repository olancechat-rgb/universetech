<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * One employee's payslip line inside a payroll run (Phase 15).
 *
 *   gross   = basic + total_allowance + bonus + overtime + commission
 *   net_pay = gross − absent_deduction − total_deduction + adjustment
 */
class PayrollItem extends Model
{
    protected $fillable = [
        'payroll_id', 'employee_id', 'basic', 'total_allowance', 'total_deduction', 'absent_deduction',
        'bonus', 'overtime', 'commission', 'adjustment', 'gross', 'net_pay', 'attendance_snapshot',
        'paid_at', 'payment_method', 'note',
    ];

    protected function casts(): array
    {
        return [
            'basic' => 'decimal:2',
            'total_allowance' => 'decimal:2',
            'total_deduction' => 'decimal:2',
            'absent_deduction' => 'decimal:2',
            'bonus' => 'decimal:2',
            'overtime' => 'decimal:2',
            'commission' => 'decimal:2',
            'adjustment' => 'decimal:2',
            'gross' => 'decimal:2',
            'net_pay' => 'decimal:2',
            'attendance_snapshot' => 'array',
            'paid_at' => 'datetime',
        ];
    }

    public function payroll(): BelongsTo
    {
        return $this->belongsTo(Payroll::class);
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    /** Commission ledger rows locked into this payslip at payroll finalize (Phase 21). */
    public function commissionEntries(): HasMany
    {
        return $this->hasMany(CommissionEntry::class, 'employee_id', 'employee_id');
    }

    public function isPaid(): bool
    {
        return $this->paid_at !== null;
    }

    public function paymentMethodLabel(): string
    {
        return (string) config('hr.payment_methods.'.$this->payment_method, '—');
    }

    /** Read one value out of the stored attendance snapshot. */
    public function snapshot(string $key, mixed $default = 0): mixed
    {
        $snap = $this->attendance_snapshot ?? [];

        return $snap[$key] ?? $default;
    }

    /** Total of the other deductions (components + absent) — payslip convenience. */
    public function otherDeductions(): float
    {
        return round((float) $this->total_deduction + (float) $this->absent_deduction, 2);
    }

    /** Total additions on top of basic + allowances. */
    public function extras(): float
    {
        return round((float) $this->bonus + (float) $this->overtime + (float) $this->commission, 2);
    }
}
