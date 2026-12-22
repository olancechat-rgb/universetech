<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Accounting voucher (Phase 14): journal / payment / receipt / contra.
 * Posted vouchers are never edited — a mistake is corrected by voiding it, which posts a reversal.
 * reference_key makes automatic postings idempotent (e.g. pos_sale:17, order_paid:4).
 */
class Voucher extends Model
{
    public const STATUS_POSTED = 'posted';
    public const STATUS_VOID = 'void';

    protected $fillable = [
        'voucher_no', 'type', 'date', 'reference', 'narration', 'total_amount', 'status', 'reference_key',
        'source', 'void_of_id', 'branch_id', 'created_by', 'posted_at', 'voided_at',
    ];

    protected function casts(): array
    {
        return [
            'date' => 'date',
            'total_amount' => 'decimal:2',
            'posted_at' => 'datetime',
            'voided_at' => 'datetime',
        ];
    }

    /* ------------------------------------------------------------------ relations */

    public function lines(): HasMany
    {
        return $this->hasMany(VoucherLine::class)->orderBy('id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /** Original voucher when this row is a reversal. */
    public function voidOf(): BelongsTo
    {
        return $this->belongsTo(self::class, 'void_of_id');
    }

    /** Branch / hub this voucher is tagged to (Phase 19) — null = company-wide. */
    public function branch(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class, 'branch_id');
    }

    /** The reversal voucher that voided this one (if any). */
    public function reversal(): HasMany
    {
        return $this->hasMany(self::class, 'void_of_id');
    }

    /* ------------------------------------------------------------------ scopes */

    public function scopePosted(Builder $q): Builder
    {
        return $q->where('status', self::STATUS_POSTED);
    }

    /* ------------------------------------------------------------------ labels */

    /** @return array{label:string,short:string,prefix:string,class:string} */
    public static function typeMeta(string $type): array
    {
        $meta = config('accounts.types.'.$type);

        return is_array($meta) ? $meta : ['label' => ucfirst($type), 'short' => ucfirst($type), 'prefix' => 'JV', 'class' => 'muted'];
    }

    public function typeLabel(): string
    {
        return self::typeMeta((string) $this->type)['label'];
    }

    public function typeShort(): string
    {
        return self::typeMeta((string) $this->type)['short'];
    }

    public function typeClass(): string
    {
        return self::typeMeta((string) $this->type)['class'];
    }

    public function isVoid(): bool
    {
        return $this->status === self::STATUS_VOID;
    }

    public function statusLabel(): string
    {
        if ($this->isVoid()) {
            return 'Void';
        }

        return $this->void_of_id ? 'Reversal' : 'Posted';
    }

    public function statusClass(): string
    {
        if ($this->isVoid()) {
            return 'danger';
        }

        return $this->void_of_id ? 'pending' : 'success';
    }

    public function sourceLabel(): string
    {
        return match ($this->source) {
            'auto' => 'Auto',
            'expense' => 'Expense',
            'void' => 'Reversal',
            'supplier_bill' => 'Supplier Bill',
            'supplier_payment' => 'Supplier Payment',
            default => 'Manual',
        };
    }
}
