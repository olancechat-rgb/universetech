<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Payment made to a supplier (Phase 18) — against a bill, or an unallocated advance.
 * Saving posts a payment voucher Dr Accounts Payable (party supplier) / Cr Cash or Bank.
 * Voiding reverses the voucher and keeps the row for the audit trail.
 */
class SupplierPayment extends Model
{
    /** method → label. cash pays from Cash in Hand; everything else from the Bank account. */
    public const METHODS = [
        'cash' => 'Cash',
        'bank' => 'Bank Transfer',
        'bkash' => 'bKash',
        'nagad' => 'Nagad',
        'cheque' => 'Cheque',
        'other' => 'Other',
    ];

    protected $fillable = [
        'payment_no', 'supplier_id', 'supplier_bill_id', 'purchase_order_id', 'date', 'amount', 'method',
        'reference', 'note', 'voucher_id', 'created_by', 'voided_at', 'voided_by',
    ];

    protected function casts(): array
    {
        return [
            'date' => 'date',
            'amount' => 'decimal:2',
            'voided_at' => 'datetime',
        ];
    }

    /* ------------------------------------------------------------------ relations */

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    public function bill(): BelongsTo
    {
        return $this->belongsTo(SupplierBill::class, 'supplier_bill_id');
    }

    public function purchaseOrder(): BelongsTo
    {
        return $this->belongsTo(PurchaseOrder::class);
    }

    public function voucher(): BelongsTo
    {
        return $this->belongsTo(Voucher::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /* ------------------------------------------------------------------ scopes & labels */

    public function scopeActive(Builder $q): Builder
    {
        return $q->whereNull('voided_at');
    }

    public function isVoid(): bool
    {
        return $this->voided_at !== null;
    }

    public function methodLabel(): string
    {
        return self::METHODS[$this->method] ?? ucfirst((string) $this->method);
    }
}
