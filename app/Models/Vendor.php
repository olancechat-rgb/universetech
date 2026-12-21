<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Vendor extends Model
{
    public const STATUS_PENDING = 'pending';
    public const STATUS_UNDER_REVIEW = 'under_review';
    public const STATUS_APPROVED = 'approved';
    public const STATUS_REJECTED = 'rejected';
    public const STATUS_SUSPENDED = 'suspended';

    public function scopeApproved($query)
    {
        return $query->where('status', self::STATUS_APPROVED);
    }

    protected $fillable = [
        'user_id', 'shop_name', 'slug', 'trade_license_no', 'phone', 'email',
        'division', 'city', 'area', 'address',
        'bank_account_name', 'bank_account_number', 'bank_name', 'bank_branch',
        'bank_routing_no', 'mobile_wallet_number',
        'status', 'rejection_reason', 'commission_percent',
    ];

    protected function casts(): array
    {
        return [
            'commission_percent' => 'decimal:2',
            'approved_at' => 'datetime',
            'rejected_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function documents(): HasMany
    {
        return $this->hasMany(VendorDocument::class);
    }

    public function deliveryAreas(): HasMany
    {
        return $this->hasMany(VendorDeliveryArea::class);
    }

    public function payouts(): HasMany
    {
        return $this->hasMany(VendorPayout::class);
    }

    public function walletTransactions(): HasMany
    {
        return $this->hasMany(VendorWalletTransaction::class)->latest();
    }

    public function stocks(): HasMany
    {
        return $this->hasMany(ProductVendorStock::class);
    }

    /** Alias for stocks() (stock management context). */
    public function stockRows(): HasMany
    {
        return $this->stocks();
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function isApproved(): bool
    {
        return $this->status === self::STATUS_APPROVED;
    }
}
