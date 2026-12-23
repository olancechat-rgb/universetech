<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One product line of a stock request (Phase 20).
 * requested → approved (may be less, 0 = can't supply) → dispatched → received.
 */
class StockRequestItem extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'stock_request_id', 'product_id', 'variant_id',
        'quantity', 'approved_quantity', 'dispatched_quantity', 'received_quantity', 'unit_cost',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
            'approved_quantity' => 'integer',
            'dispatched_quantity' => 'integer',
            'received_quantity' => 'integer',
            'unit_cost' => 'float',
        ];
    }

    public function stockRequest(): BelongsTo
    {
        return $this->belongsTo(StockRequest::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class)->withTrashed();
    }

    /** The quantity that will actually move: approved while approved/dispatched/received, else the requested qty. */
    public function effectiveQuantity(): int
    {
        if ($this->dispatched_quantity !== null) {
            return (int) $this->dispatched_quantity;
        }
        if ($this->approved_quantity !== null) {
            return (int) $this->approved_quantity;
        }

        return (int) $this->quantity;
    }
}
