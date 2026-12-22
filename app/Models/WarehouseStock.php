<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Per-warehouse stock row (Phase 12). One row per warehouse × product × variant.
 */
class WarehouseStock extends Model
{
    protected $table = 'warehouse_stock';

    protected $fillable = [
        'warehouse_id', 'product_id', 'variant_id', 'quantity', 'low_stock_threshold', 'bin_code', 'avg_cost',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
            'low_stock_threshold' => 'integer',
            'avg_cost' => 'decimal:2',
        ];
    }

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function variant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class);
    }

    /** "out" | "low" | "ok" — used for the stock badges. */
    public function statusKey(): string
    {
        if ((int) $this->quantity <= 0) {
            return 'out';
        }

        return (int) $this->quantity <= (int) $this->low_stock_threshold ? 'low' : 'ok';
    }

    public function statusLabel(): string
    {
        return match ($this->statusKey()) {
            'out' => 'Out of stock',
            'low' => 'Low stock',
            default => 'In stock',
        };
    }

    public function statusClass(): string
    {
        return match ($this->statusKey()) {
            'out' => 'danger',
            'low' => 'pending',
            default => 'success',
        };
    }

    public function stockValue(): float
    {
        return round((int) $this->quantity * (float) ($this->avg_cost ?? 0), 2);
    }
}
