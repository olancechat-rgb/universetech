<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Chart of accounts (Phase 14). type: asset | liability | equity | income | expense.
 * is_system accounts (seeded) keep their code/type locked; only name, active and opening stay editable.
 */
class Account extends Model
{
    public const TYPE_ASSET = 'asset';
    public const TYPE_LIABILITY = 'liability';
    public const TYPE_EQUITY = 'equity';
    public const TYPE_INCOME = 'income';
    public const TYPE_EXPENSE = 'expense';

    public const TYPES = [self::TYPE_ASSET, self::TYPE_LIABILITY, self::TYPE_EQUITY, self::TYPE_INCOME, self::TYPE_EXPENSE];

    protected $fillable = [
        'code', 'name', 'type', 'parent_id', 'is_system', 'is_cash', 'is_bank', 'is_active',
        'opening_balance', 'opening_type', 'note',
    ];

    protected function casts(): array
    {
        return [
            'is_system' => 'boolean',
            'is_cash' => 'boolean',
            'is_bank' => 'boolean',
            'is_active' => 'boolean',
            'opening_balance' => 'decimal:2',
        ];
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id');
    }

    public function lines(): HasMany
    {
        return $this->hasMany(VoucherLine::class);
    }

    public function scopeActive(Builder $q): Builder
    {
        return $q->where('is_active', true);
    }

    /** @return array{label:string,single:string,class:string} */
    public static function typeMeta(string $type): array
    {
        $meta = config('accounts.account_types.'.$type);

        return is_array($meta) ? $meta : ['label' => ucfirst($type), 'single' => ucfirst($type), 'class' => 'muted'];
    }

    public function typeLabel(): string
    {
        return self::typeMeta((string) $this->type)['single'];
    }

    public function typeClass(): string
    {
        return self::typeMeta((string) $this->type)['class'];
    }

    /** Assets & expenses grow on the debit side; the rest on the credit side. */
    public function isDebitNormal(): bool
    {
        return in_array($this->type, [self::TYPE_ASSET, self::TYPE_EXPENSE], true);
    }

    /** Opening balance as a signed number (debit positive, credit negative). */
    public function openingSigned(): float
    {
        $amount = (float) $this->opening_balance;
        if ($amount == 0.0) {
            return 0.0;
        }

        return $this->opening_type === 'credit' ? -$amount : $amount;
    }

    public function flagLabel(): string
    {
        $flags = [];
        if ($this->is_cash) {
            $flags[] = 'Cash';
        }
        if ($this->is_bank) {
            $flags[] = 'Bank';
        }

        return implode(' · ', $flags);
    }
}
