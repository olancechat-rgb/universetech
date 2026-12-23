<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Commission ledger entry (Phase 21).
 *
 * One row per POS sale line (qty +, commission +, status earned) and one negative
 * "clawback" row per return (qty −, commission −, status reversed, reversal_of_id → original).
 * Net commission = SUM(commission_amount) over the employee's rows.
 *
 *   earned    → sale recorded, not yet reviewed
 *   approved  → reviewed by an admin (still payable)
 *   paid      → settled by a payroll run (payroll_id + settled_at set)
 *   reversed  → negative clawback row created by a POS return
 */
class CommissionEntry extends Model
{
    public const STATUS_EARNED = 'earned';
    public const STATUS_APPROVED = 'approved';
    public const STATUS_PAID = 'paid';
    public const STATUS_REVERSED = 'reversed';

    public const STATUSES = [
        self::STATUS_EARNED => 'Earned',
        self::STATUS_APPROVED => 'Approved',
        self::STATUS_PAID => 'Paid',
        self::STATUS_REVERSED => 'Reversed',
    ];

    /** Pill class (Bootstrap-ish: success | info | pending | danger) */
    public const PILLS = [
        self::STATUS_EARNED => 'pending',
        self::STATUS_APPROVED => 'info',
        self::STATUS_PAID => 'success',
        self::STATUS_REVERSED => 'danger',
    ];

    /** Statuses that are still open (payable) for payroll — everything not yet settled. */
    public const OPEN_STATUSES = [
        self::STATUS_EARNED,
        self::STATUS_APPROVED,
        self::STATUS_REVERSED,
    ];

    protected $fillable = [
        'employee_id', 'order_id', 'order_item_id', 'product_id', 'warehouse_id', 'rule_id',
        'qty', 'sale_amount', 'type', 'rate', 'commission_amount', 'status', 'entry_date',
        'reversal_of_id', 'payroll_id', 'settled_at', 'created_by', 'note',
    ];

    protected function casts(): array
    {
        return [
            'qty' => 'integer',
            'sale_amount' => 'decimal:2',
            'rate' => 'decimal:2',
            'commission_amount' => 'decimal:2',
            'entry_date' => 'date:Y-m-d',
            'settled_at' => 'datetime',
        ];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'employee_id');
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class, 'order_id');
    }

    public function orderItem(): BelongsTo
    {
        return $this->belongsTo(OrderItem::class, 'order_item_id');
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'product_id');
    }

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class, 'warehouse_id');
    }

    public function rule(): BelongsTo
    {
        return $this->belongsTo(CommissionRule::class, 'rule_id');
    }

    public function payroll(): BelongsTo
    {
        return $this->belongsTo(Payroll::class, 'payroll_id');
    }

    public function reversalOf(): BelongsTo
    {
        return $this->belongsTo(self::class, 'reversal_of_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function isReversal(): bool
    {
        return $this->status === self::STATUS_REVERSED || (float) $this->commission_amount < 0;
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? ucfirst((string) $this->status);
    }

    public function pillClass(): string
    {
        return self::PILLS[$this->status] ?? 'muted';
    }

    /** "12.5%" or "৳50.00 / unit" — snapshot of the rule that produced this row. */
    public function rateLabel(): string
    {
        if ($this->type === CommissionRule::TYPE_FIXED) {
            return \App\Support\Money::format((float) $this->rate).' / unit';
        }
        $rate = rtrim(rtrim(number_format((float) $this->rate, 2, '.', ''), '0'), '.');

        return $rate.'%';
    }
}
