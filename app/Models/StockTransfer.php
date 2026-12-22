<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class StockTransfer extends Model
{
    public const STATUS_DRAFT = 'draft';
    public const STATUS_IN_TRANSIT = 'in_transit';
    public const STATUS_COMPLETED = 'completed';
    public const STATUS_CANCELLED = 'cancelled';

    public const STATUSES = [
        self::STATUS_DRAFT => ['Draft', 'muted'],
        self::STATUS_IN_TRANSIT => ['In transit', 'info'],
        self::STATUS_COMPLETED => ['Completed', 'success'],
        self::STATUS_CANCELLED => ['Cancelled', 'danger'],
    ];

    protected $fillable = [
        'transfer_no', 'from_warehouse_id', 'to_warehouse_id', 'to_vendor_id', 'status',
        'note', 'created_by', 'sent_at', 'completed_at',
    ];

    protected function casts(): array
    {
        return [
            'sent_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    public function fromWarehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class, 'from_warehouse_id');
    }

    public function toWarehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class, 'to_warehouse_id');
    }

    public function toVendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class, 'to_vendor_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function items(): HasMany
    {
        return $this->hasMany(StockTransferItem::class);
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status][0] ?? ucfirst(str_replace('_', ' ', (string) $this->status));
    }

    public function statusClass(): string
    {
        return self::STATUSES[$this->status][1] ?? 'muted';
    }

    /** "Central Warehouse — Dhaka → Universe Hub — Dhanmondi" */
    public function routeLabel(): string
    {
        $to = $this->to_warehouse_id
            ? ($this->toWarehouse?->name ?? 'Warehouse #'.$this->to_warehouse_id)
            : ($this->to_vendor_id ? ($this->toVendor?->shop_name ?? 'Hub #'.$this->to_vendor_id) : '—');

        return ($this->fromWarehouse?->name ?? '—').' → '.$to;
    }

    public function isVendorDest(): bool
    {
        return $this->to_vendor_id !== null;
    }
}
