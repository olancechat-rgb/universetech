<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * POS cashier shift / cash drawer session (Phase 13).
 *
 * expected cash = opening_cash + cash_sales − refunds_total (POS refunds are paid out in cash).
 */
class PosShift extends Model
{
    public const STATUS_OPEN = 'open';
    public const STATUS_CLOSED = 'closed';

    public const STATUSES = [self::STATUS_OPEN, self::STATUS_CLOSED];

    protected $fillable = [
        'shift_no', 'warehouse_id', 'user_id', 'opened_at', 'opening_cash', 'closed_at',
        'counted_cash', 'expected_cash', 'cash_sales', 'other_sales', 'refunds_total',
        'difference', 'status', 'note',
    ];

    protected function casts(): array
    {
        return [
            'opened_at' => 'datetime',
            'closed_at' => 'datetime',
            'opening_cash' => 'decimal:2',
            'counted_cash' => 'decimal:2',
            'expected_cash' => 'decimal:2',
            'cash_sales' => 'decimal:2',
            'other_sales' => 'decimal:2',
            'refunds_total' => 'decimal:2',
            'difference' => 'decimal:2',
        ];
    }

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class);
    }

    /** Cashier who owns the shift. */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class, 'pos_shift_id');
    }

    public function returns(): HasMany
    {
        return $this->hasMany(PosReturn::class, 'pos_shift_id');
    }

    public function isOpen(): bool
    {
        return $this->status === self::STATUS_OPEN;
    }

    public function scopeOpen(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_OPEN);
    }

    /** Opening + cash sales − cash refunds (live value while the shift is open). */
    public function runningExpected(): float
    {
        return round((float) $this->opening_cash + (float) $this->cash_sales - (float) $this->refunds_total, 2);
    }

    /** Everything collected during the shift (cash + other tenders). */
    public function totalCollected(): float
    {
        return round((float) $this->cash_sales + (float) $this->other_sales, 2);
    }

    public function statusLabel(): string
    {
        return $this->status === self::STATUS_OPEN ? 'Open' : 'Closed';
    }

    public function statusClass(): string
    {
        return $this->status === self::STATUS_OPEN ? 'success' : 'muted';
    }
}
