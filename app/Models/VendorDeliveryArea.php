<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VendorDeliveryArea extends Model
{
    protected $fillable = [
        'vendor_id', 'division', 'city', 'area', 'delivery_fee', 'estimated_hours', 'is_active',
    ];

    protected function casts(): array
    {
        return [
            'delivery_fee' => 'integer',
            'estimated_hours' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class);
    }
}
