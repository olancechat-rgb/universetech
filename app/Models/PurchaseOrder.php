<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PurchaseOrder extends Model
{
    public const STATUS_DRAFT = 'draft';
    public const STATUS_ORDERED = 'ordered';
    public const STATUS_PARTIAL = 'partially_received';
    public const STATUS_RECEIVED = 'received';
    public const STATUS_CANCELLED = 'cancelled';

    /** status → [label, pill class] */
    public const STATUSES = [
        self::STATUS_DRAFT => ['Draft', 'muted'],
        self::STATUS_ORDERED => ['Ordered', 'info'],
        self::STATUS_PARTIAL => ['Partially received', 'pending'],
        self::STATUS_RECEIVED => ['Received', 'success'],
        self::STATUS_CANCELLED => ['Cancelled', 'danger'],
    ];

    protected $fillable = [
        'po_no', 'supplier_id', 'warehouse_id', 'status', 'expected_at', 'subtotal', 'discount',
        'transport_cost', 'total', 'paid_amount', 'note', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'expected_at' => 'date',
            'subtotal' => 'decimal:2',
            'discount' => 'decimal:2',
            'transport_cost' => 'decimal:2',
            'total' => 'decimal:2',
            'paid_amount' => 'decimal:2',
        ];
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function items(): HasMany
    {
        return $this->hasMany(PurchaseOrderItem::class);
    }

    /** Supplier bills raised against this purchase order (Phase 18). */
    public function bills(): HasMany
    {
        return $this->hasMany(SupplierBill::class);
    }

    /** Supplier payments allocated to bills of this purchase order (Phase 18). */
    public function supplierPayments(): HasMany
    {
        return $this->hasMany(SupplierPayment::class);
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status][0] ?? ucfirst(str_replace('_', ' ', (string) $this->status));
    }

    public function statusClass(): string
    {
        return self::STATUSES[$this->status][1] ?? 'muted';
    }

    public function isReceivable(): bool
    {
        return in_array($this->status, [self::STATUS_ORDERED, self::STATUS_PARTIAL], true);
    }

    public function isEditable(): bool
    {
        return $this->status === self::STATUS_DRAFT;
    }

    public function balanceDue(): float
    {
        return max(0.0, round((float) $this->total - (float) $this->paid_amount, 2));
    }
}
