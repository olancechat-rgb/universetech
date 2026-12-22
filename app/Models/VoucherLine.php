<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One debit or credit line of a voucher (Phase 14). */
class VoucherLine extends Model
{
    public const PARTY_TYPES = [
        'customer' => 'Customer',
        'vendor' => 'Vendor',
        'supplier' => 'Supplier',
        'employee' => 'Employee',
    ];

    protected $fillable = ['voucher_id', 'account_id', 'debit', 'credit', 'party_type', 'party_id', 'memo'];

    protected function casts(): array
    {
        return [
            'debit' => 'decimal:2',
            'credit' => 'decimal:2',
        ];
    }

    public function voucher(): BelongsTo
    {
        return $this->belongsTo(Voucher::class);
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class);
    }
}
