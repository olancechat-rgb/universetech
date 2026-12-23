<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Phase 20 — Inter-branch stock request.
 *
 * The requesting branch (to_warehouse) asks the fulfilling branch (from_warehouse) to send stock:
 *
 *   pending → approved → dispatched (in transit) → received
 *   pending → rejected
 *   pending / approved → cancelled   (stock has not moved yet)
 */
class StockRequest extends Model
{
    public const STATUS_PENDING = 'pending';
    public const STATUS_APPROVED = 'approved';
    public const STATUS_REJECTED = 'rejected';
    public const STATUS_DISPATCHED = 'dispatched';
    public const STATUS_RECEIVED = 'received';
    public const STATUS_CANCELLED = 'cancelled';

    public const STATUSES = [
        self::STATUS_PENDING => ['Pending review', 'pending'],
        self::STATUS_APPROVED => ['Approved', 'info'],
        self::STATUS_REJECTED => ['Rejected', 'danger'],
        self::STATUS_DISPATCHED => ['In transit', 'info'],
        self::STATUS_RECEIVED => ['Received', 'success'],
        self::STATUS_CANCELLED => ['Cancelled', 'muted'],
    ];

    public const PRIORITIES = [
        'normal' => 'Normal',
        'urgent' => 'Urgent',
    ];

    public const PRIORITY_TONES = [
        'normal' => 'muted',
        'urgent' => 'danger',
    ];

    protected $fillable = [
        'request_no', 'from_warehouse_id', 'to_warehouse_id', 'priority', 'needed_by', 'note', 'status',
        'requested_by', 'reviewed_by', 'reviewed_at', 'review_note',
        'dispatched_by', 'dispatched_at', 'received_by', 'received_at',
        'cancelled_by', 'cancelled_at', 'cancel_note',
    ];

    protected function casts(): array
    {
        return [
            'needed_by' => 'date:Y-m-d',
            'reviewed_at' => 'datetime',
            'dispatched_at' => 'datetime',
            'received_at' => 'datetime',
            'cancelled_at' => 'datetime',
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

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function dispatcher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dispatched_by');
    }

    public function receiver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'received_by');
    }

    public function canceller(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cancelled_by');
    }

    public function items(): HasMany
    {
        return $this->hasMany(StockRequestItem::class);
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status][0] ?? ucfirst(str_replace('_', ' ', (string) $this->status));
    }

    public function statusClass(): string
    {
        return self::STATUSES[$this->status][1] ?? 'muted';
    }

    public function priorityLabel(): string
    {
        return self::PRIORITIES[$this->priority] ?? ucfirst((string) $this->priority);
    }

    public function priorityClass(): string
    {
        return self::PRIORITY_TONES[$this->priority] ?? 'muted';
    }

    public function isUrgent(): bool
    {
        return $this->priority === 'urgent';
    }

    /** Open = still waiting for somebody to act (review, dispatch or receipt). */
    public function isOpen(): bool
    {
        return in_array($this->status, [self::STATUS_PENDING, self::STATUS_APPROVED, self::STATUS_DISPATCHED], true);
    }

    /** "Central Warehouse — Dhaka → Banani Showroom" */
    public function routeLabel(): string
    {
        return ($this->fromWarehouse?->name ?? '—').' → '.($this->toWarehouse?->name ?? '—');
    }

    /** Units requested / approved / dispatched / received across all lines. */
    public function unitsRequested(): int
    {
        return (int) $this->items->sum('quantity');
    }

    public function unitsApproved(): int
    {
        return (int) $this->items->sum(fn ($i) => (int) ($i->approved_quantity ?? 0));
    }

    public function unitsDispatched(): int
    {
        return (int) $this->items->sum(fn ($i) => (int) ($i->dispatched_quantity ?? 0));
    }

    public function unitsReceived(): int
    {
        return (int) $this->items->sum(fn ($i) => (int) ($i->received_quantity ?? 0));
    }
}
