<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Phase 22B — one parcel booking for an order at a courier.
 *
 * status is the normalized status shown everywhere in the admin:
 *   booked → in_transit → delivered | returned | cancelled | hold | failed
 * courier_status keeps the raw text the courier API returned.
 */
class CourierConsignment extends Model
{
    public const STATUS_BOOKED = 'booked';
    public const STATUS_IN_TRANSIT = 'in_transit';
    public const STATUS_HOLD = 'hold';
    public const STATUS_DELIVERED = 'delivered';
    public const STATUS_RETURNED = 'returned';
    public const STATUS_CANCELLED = 'cancelled';
    public const STATUS_FAILED = 'failed';

    /** @var array<string, array{0: string, 1: string}> status => [label, pill tone] */
    public const STATUSES = [
        self::STATUS_BOOKED => ['Booked', 'info'],
        self::STATUS_IN_TRANSIT => ['In transit', 'pending'],
        self::STATUS_HOLD => ['On hold', 'warn'],
        self::STATUS_DELIVERED => ['Delivered', 'success'],
        self::STATUS_RETURNED => ['Returned', 'danger'],
        self::STATUS_CANCELLED => ['Cancelled', 'muted'],
        self::STATUS_FAILED => ['Failed', 'danger'],
    ];

    public const OPEN_STATUSES = [self::STATUS_BOOKED, self::STATUS_IN_TRANSIT, self::STATUS_HOLD];

    public const FINAL_STATUSES = [self::STATUS_DELIVERED, self::STATUS_RETURNED, self::STATUS_CANCELLED, self::STATUS_FAILED];

    protected $fillable = [
        'order_id', 'courier_id', 'courier_code', 'courier_name', 'tracking_code', 'consignment_id',
        'status', 'courier_status', 'recipient_name', 'recipient_phone', 'recipient_address',
        'cod_amount', 'weight', 'delivery_type', 'note', 'request_payload', 'response_payload',
        'booked_by', 'booked_at', 'last_synced_at', 'delivered_at',
    ];

    protected function casts(): array
    {
        return [
            'request_payload' => 'array',
            'response_payload' => 'array',
            'cod_amount' => 'float',
            'weight' => 'float',
            'booked_at' => 'datetime',
            'last_synced_at' => 'datetime',
            'delivered_at' => 'datetime',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function courier(): BelongsTo
    {
        return $this->belongsTo(Courier::class);
    }

    public function booker(): BelongsTo
    {
        return $this->belongsTo(User::class, 'booked_by');
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status][0] ?? ucfirst((string) $this->status);
    }

    public function statusTone(): string
    {
        return self::STATUSES[$this->status][1] ?? 'muted';
    }

    public function isOpen(): bool
    {
        return in_array($this->status, self::OPEN_STATUSES, true);
    }

    public function isFinal(): bool
    {
        return in_array($this->status, self::FINAL_STATUSES, true);
    }

    public function scopeOpen($query)
    {
        return $query->whereIn('status', self::OPEN_STATUSES);
    }

    /** Tracking code shown to the customer / admin — falls back to the courier's consignment id. */
    public function trackingLabel(): string
    {
        return (string) ($this->tracking_code ?: $this->consignment_id ?: '—');
    }
}
