<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Order extends Model
{
    /** Route binding by order_no (UT-2026-00001) instead of id. */
    public function getRouteKeyName(): string
    {
        return 'order_no';
    }

    public const STATUS_PENDING = 'pending';
    public const STATUS_CONFIRMED = 'confirmed';
    public const STATUS_PROCESSING = 'processing';
    public const STATUS_SHIPPED = 'shipped';
    public const STATUS_DELIVERED = 'delivered';
    public const STATUS_CANCELLED = 'cancelled';
    public const STATUS_RETURNED = 'returned';

    public const PAYMENT_UNPAID = 'unpaid';
    public const PAYMENT_PAID = 'paid';
    public const PAYMENT_REFUNDED = 'refunded';

    /** Sales channel (Phase 13): online storefront vs POS counter sale. */
    public const CHANNEL_WEB = 'web';
    public const CHANNEL_POS = 'pos';

    public const STATUSES = [
        self::STATUS_PENDING, self::STATUS_CONFIRMED, self::STATUS_PROCESSING,
        self::STATUS_SHIPPED, self::STATUS_DELIVERED, self::STATUS_CANCELLED, self::STATUS_RETURNED,
    ];

    protected $fillable = [
        'order_no', 'user_id', 'vendor_id', 'status', 'payment_method', 'payment_status',
        'subtotal', 'discount', 'delivery_fee', 'total', 'coupon_code', 'commission_amount', 'cost_amount',
        'customer_name', 'customer_phone', 'customer_email',
        'ship_division', 'ship_city', 'ship_area', 'ship_address', 'ship_landmark', 'note',
        'placed_at', 'placed_by', 'ip_address',
        'channel', 'warehouse_id', 'pos_shift_id', 'created_by', 'sold_by_employee_id',
    ];

    protected function casts(): array
    {
        return [
            'subtotal' => 'decimal:2',
            'discount' => 'decimal:2',
            'delivery_fee' => 'decimal:2',
            'total' => 'decimal:2',
            'commission_amount' => 'decimal:2',
            'cost_amount' => 'decimal:2',
            'placed_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function shipment(): HasOne
    {
        return $this->hasOne(Shipment::class);
    }

    public function statusLogs(): HasMany
    {
        return $this->hasMany(OrderStatusLog::class)->latest();
    }

    /** DB-driven status row (order_statuses.key = orders.status). */
    public function statusRecord(): BelongsTo
    {
        return $this->belongsTo(OrderStatus::class, 'status', 'key');
    }

    /* ---------------------------------------------------------- POS (Phase 13) */

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class);
    }

    public function posShift(): BelongsTo
    {
        return $this->belongsTo(PosShift::class);
    }

    /** Staff member (cashier) who rang up a POS sale. */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /** Sales staff credited with a POS sale (Phase 21 commission engine). */
    public function soldByEmployee(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'sold_by_employee_id');
    }

    public function commissionEntries(): HasMany
    {
        return $this->hasMany(CommissionEntry::class);
    }

    public function posReturns(): HasMany
    {
        return $this->hasMany(PosReturn::class);
    }

    public function scopePos($query)
    {
        return $query->where('channel', self::CHANNEL_POS);
    }

    public function isPos(): bool
    {
        return $this->channel === self::CHANNEL_POS;
    }

    public function channelLabel(): string
    {
        return $this->isPos() ? 'POS' : 'Web';
    }

    public function statusColor(): string
    {
        return $this->statusRecord?->color ?: \App\Services\OrderStatusService::DEFAULT_COLOR;
    }

    /** pending | in_progress | completed | cancelled */
    public function stateGroup(): string
    {
        return $this->statusRecord?->state_group ?? 'pending';
    }

    /** True when the current status sits in the completed group and counts as a sale. */
    public function isCompletedSale(): bool
    {
        $record = $this->statusRecord;

        return $record !== null && $record->state_group === 'completed' && (bool) $record->counts_as_sale;
    }

    public function canBeCancelled(): bool
    {
        return in_array($this->status, [self::STATUS_PENDING, self::STATUS_CONFIRMED], true);
    }
}
