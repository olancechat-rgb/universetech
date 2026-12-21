<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Payment attempt / transaction (Phase 11B).
 *
 * Status flow: pending → awaiting_verification (manual info submitted) → paid
 *              pending/awaiting → failed (rejected / gateway failure) | cancelled (superseded / gateway cancel)
 *              paid → refunded
 */
class Payment extends Model
{
    public const STATUS_PENDING = 'pending';
    public const STATUS_AWAITING = 'awaiting_verification';
    public const STATUS_PAID = 'paid';
    public const STATUS_FAILED = 'failed';
    public const STATUS_CANCELLED = 'cancelled';
    public const STATUS_REFUNDED = 'refunded';

    /** Backwards-compatible alias — older code referred to a collected payment as "confirmed". */
    public const STATUS_CONFIRMED = self::STATUS_PAID;

    /** @var string[] every valid payment status */
    public const STATUSES = [
        self::STATUS_PENDING,
        self::STATUS_AWAITING,
        self::STATUS_PAID,
        self::STATUS_FAILED,
        self::STATUS_CANCELLED,
        self::STATUS_REFUNDED,
    ];

    protected $fillable = [
        'order_id', 'method', 'gateway_code', 'transaction_id', 'sender_number', 'screenshot_path',
        'amount', 'status', 'reference', 'confirmed_by', 'paid_at', 'note',
        'verified_by', 'verified_at', 'raw_response',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'paid_at' => 'datetime',
            'verified_at' => 'datetime',
            'raw_response' => 'array',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    /** Human label for the status pill (awaiting_verification → "Awaiting verification"). */
    public function statusLabel(): string
    {
        return match ($this->status) {
            self::STATUS_AWAITING => 'Awaiting verification',
            default => ucfirst((string) $this->status),
        };
    }

    /** Pill tone class used across the admin, account and vendor views. */
    public function statusClass(): string
    {
        return match ($this->status) {
            self::STATUS_PAID => 'success',
            self::STATUS_AWAITING => 'info',
            self::STATUS_FAILED, self::STATUS_REFUNDED => 'danger',
            self::STATUS_CANCELLED => 'muted',
            default => 'pending',
        };
    }

    public function gatewayLabel(): string
    {
        return PaymentGateway::label($this->gateway_code ?: $this->method);
    }

    /** True when the payment is still waiting for money (pending / awaiting verification / failed retry). */
    public function isOpen(): bool
    {
        return in_array($this->status, [self::STATUS_PENDING, self::STATUS_AWAITING, self::STATUS_FAILED], true);
    }
}
