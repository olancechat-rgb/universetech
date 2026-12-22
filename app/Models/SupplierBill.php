<?php

namespace App\Models;

use App\Support\Clock;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Supplier bill / invoice (Phase 18).
 *
 * PO-linked bills bill the value of goods already received against a purchase order (the receipt voucher
 * already posted Dr Inventory / Cr Accounts Payable) — so no extra voucher is posted.
 * Direct bills (no purchase order) post their own journal voucher Dr Inventory / Cr Accounts Payable (supplier).
 * paid_amount + status are refreshed from the non-voided supplier_payments allocated to the bill.
 */
class SupplierBill extends Model
{
    public const STATUS_UNPAID = 'unpaid';
    public const STATUS_PARTIAL = 'partial';
    public const STATUS_PAID = 'paid';

    /** status → [label, pill class] */
    public const STATUSES = [
        self::STATUS_UNPAID => ['Unpaid', 'pending'],
        self::STATUS_PARTIAL => ['Partially paid', 'info'],
        self::STATUS_PAID => ['Paid', 'success'],
    ];

    protected $fillable = [
        'bill_no', 'supplier_id', 'purchase_order_id', 'bill_date', 'due_date', 'amount', 'paid_amount',
        'status', 'note', 'voucher_id', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'bill_date' => 'date',
            'due_date' => 'date',
            'amount' => 'decimal:2',
            'paid_amount' => 'decimal:2',
        ];
    }

    /* ------------------------------------------------------------------ relations */

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    public function purchaseOrder(): BelongsTo
    {
        return $this->belongsTo(PurchaseOrder::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(SupplierPayment::class);
    }

    /* ------------------------------------------------------------------ state */

    public function dueAmount(): float
    {
        return max(0.0, round((float) $this->amount - (float) $this->paid_amount, 2));
    }

    public function isPaid(): bool
    {
        return $this->dueAmount() <= 0.004;
    }

    /** Past its due date and still not fully paid. */
    public function isOverdue(): bool
    {
        return ! $this->isPaid() && $this->due_date !== null && $this->due_date->lt(Clock::today()->startOfDay());
    }

    public function daysOverdue(): int
    {
        if (! $this->isOverdue()) {
            return 0;
        }

        return (int) $this->due_date->diffInDays(Clock::today()->startOfDay());
    }

    public function statusLabel(): string
    {
        if ($this->isOverdue()) {
            return 'Overdue';
        }

        return self::STATUSES[$this->status][0] ?? ucfirst((string) $this->status);
    }

    public function statusClass(): string
    {
        if ($this->isOverdue()) {
            return 'danger';
        }

        return self::STATUSES[$this->status][1] ?? 'muted';
    }

    /** Recompute paid_amount + status from the non-voided payments allocated to this bill. */
    public function refreshPaymentState(): self
    {
        $paid = round((float) SupplierPayment::query()
            ->where('supplier_bill_id', $this->id)
            ->whereNull('voided_at')
            ->sum('amount'), 2);
        $amount = round((float) $this->amount, 2);
        $paid = min($paid, $amount);

        $this->paid_amount = $paid;
        $this->status = $paid >= $amount - 0.004
            ? self::STATUS_PAID
            : ($paid > 0.004 ? self::STATUS_PARTIAL : self::STATUS_UNPAID);
        $this->save();

        return $this;
    }
}
