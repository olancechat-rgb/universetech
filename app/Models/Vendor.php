<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Vendor extends Model
{
    public const STATUS_PENDING = 'pending';
    public const STATUS_UNDER_REVIEW = 'under_review';
    public const STATUS_APPROVED = 'approved';
    public const STATUS_REJECTED = 'rejected';
    public const STATUS_SUSPENDED = 'suspended';

    /** Verification states in the order the admin tabs show them. */
    public const STATUSES = [
        self::STATUS_PENDING => 'Pending',
        self::STATUS_UNDER_REVIEW => 'Under review',
        self::STATUS_APPROVED => 'Approved',
        self::STATUS_REJECTED => 'Rejected',
        self::STATUS_SUSPENDED => 'Suspended',
    ];

    /** Approved for selling: verification passed AND not blocked by the admin (Phase 24). */
    public function scopeApproved($query)
    {
        return $query->where('status', self::STATUS_APPROVED)->whereNull('blocked_at');
    }

    /** Merchants whose login is blocked (Phase 24). */
    public function scopeBlocked($query)
    {
        return $query->whereNotNull('blocked_at');
    }

    protected $fillable = [
        'user_id', 'shop_name', 'slug', 'trade_license_no', 'phone', 'email',
        'division', 'city', 'area', 'address',
        'bank_account_name', 'bank_account_number', 'bank_name', 'bank_branch',
        'bank_routing_no', 'mobile_wallet_number',
        'status', 'rejection_reason', 'commission_percent',
        'admin_note', 'blocked_at', 'blocked_reason', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'commission_percent' => 'decimal:2',
            'approved_at' => 'datetime',
            'rejected_at' => 'datetime',
            'blocked_at' => 'datetime',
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

    /** The hub warehouse bound to this vendor (Phase 19), when one exists. */
    public function warehouse(): HasOne
    {
        return $this->hasOne(Warehouse::class, 'vendor_id');
    }

    public function isApproved(): bool
    {
        return $this->status === self::STATUS_APPROVED;
    }

    /** Blocked = the admin has blocked the merchant account (login refused). */
    public function isBlocked(): bool
    {
        return $this->blocked_at !== null;
    }

    /** One key for pills/tabs: the block wins over the verification status. */
    public function statusKey(): string
    {
        return $this->isBlocked() ? 'blocked' : (string) $this->status;
    }

    public function statusLabel(): string
    {
        if ($this->isBlocked()) {
            return 'Blocked';
        }

        return self::STATUSES[$this->status] ?? ucfirst((string) $this->status);
    }

    /** Pill tone used across the admin (success / info / pending / danger / muted). */
    public function statusPill(): string
    {
        if ($this->isBlocked()) {
            return 'danger';
        }

        return match ($this->status) {
            self::STATUS_APPROVED => 'success',
            self::STATUS_PENDING => 'pending',
            self::STATUS_UNDER_REVIEW => 'info',
            self::STATUS_REJECTED, self::STATUS_SUSPENDED => 'danger',
            default => 'muted',
        };
    }

    /** Two-letter avatar for lists (e.g. "Tech Hub BD" → "TH"). */
    public function initials(): string
    {
        return collect(explode(' ', trim((string) $this->shop_name)))
            ->filter()
            ->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))
            ->take(2)
            ->implode('') ?: 'V';
    }
}
