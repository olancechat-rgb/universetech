<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Supplier extends Model
{
    protected $fillable = [
        'name', 'contact_person', 'phone', 'email', 'address', 'country', 'payment_terms_days', 'currency',
        'bank_account', 'mobile_wallet', 'opening_balance', 'is_active', 'note',
    ];

    protected function casts(): array
    {
        return [
            'opening_balance' => 'decimal:2',
            'payment_terms_days' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function purchaseOrders(): HasMany
    {
        return $this->hasMany(PurchaseOrder::class);
    }

    public function bills(): HasMany
    {
        return $this->hasMany(SupplierBill::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(SupplierPayment::class);
    }

    public function products(): HasMany
    {
        return $this->hasMany(SupplierProduct::class);
    }

    /** "Net 30" style credit terms label. */
    public function termsLabel(): string
    {
        $days = (int) $this->payment_terms_days;

        return $days > 0 ? 'Net '.$days.' '.($days === 1 ? 'day' : 'days') : 'Due on bill';
    }
}
