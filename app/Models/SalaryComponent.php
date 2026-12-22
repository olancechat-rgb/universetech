<?php

namespace App\Models;

use App\Support\Money;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * Payroll allowance / deduction definition (Phase 15).
 * type: allowance | deduction; amount_type: fixed | percent_basic (% of basic salary).
 */
class SalaryComponent extends Model
{
    public const TYPE_ALLOWANCE = 'allowance';
    public const TYPE_DEDUCTION = 'deduction';

    public const AMOUNT_FIXED = 'fixed';
    public const AMOUNT_PERCENT = 'percent_basic';

    protected $fillable = ['name', 'type', 'amount_type', 'amount', 'is_active'];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    public function employees(): BelongsToMany
    {
        return $this->belongsToMany(Employee::class, 'employee_salary_components');
    }

    /** Money value of this component for a given basic salary. */
    public function valueFor(float $basic): float
    {
        if ($this->amount_type === self::AMOUNT_PERCENT) {
            return round($basic * (float) $this->amount / 100, 2);
        }

        return round((float) $this->amount, 2);
    }

    /** Human readable value: "40% of basic" or "৳1,000". */
    public function valueLabel(): string
    {
        if ($this->amount_type === self::AMOUNT_PERCENT) {
            return rtrim(rtrim(number_format((float) $this->amount, 2, '.', ''), '0'), '.').'% of basic';
        }

        return Money::format((float) $this->amount);
    }

    public function typeLabel(): string
    {
        return (string) config('hr.component_types.'.$this->type.'.label', ucfirst((string) $this->type));
    }

    public function typeClass(): string
    {
        return (string) config('hr.component_types.'.$this->type.'.class', 'muted');
    }
}
