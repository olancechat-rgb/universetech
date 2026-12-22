<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Supplier price list (Phase 18): what a supplier sells us, agreed purchase price and last purchase.
 * last_purchase_price / last_purchased_at are touched automatically when a purchase order is received.
 */
class SupplierProduct extends Model
{
    protected $fillable = [
        'supplier_id', 'product_id', 'purchase_price', 'lead_time_days', 'moq', 'is_preferred',
        'last_purchase_price', 'last_purchased_at', 'note',
    ];

    protected function casts(): array
    {
        return [
            'purchase_price' => 'decimal:2',
            'last_purchase_price' => 'decimal:2',
            'last_purchased_at' => 'date',
            'lead_time_days' => 'integer',
            'moq' => 'integer',
            'is_preferred' => 'boolean',
        ];
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class)->withTrashed();
    }
}
