<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VendorStockMovement extends Model
{
    protected $fillable = [
        'product_vendor_stock_id', 'type', 'quantity_change', 'quantity_after', 'note', 'user_id',
    ];

    public function stock(): BelongsTo
    {
        return $this->belongsTo(ProductVendorStock::class, 'product_vendor_stock_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
