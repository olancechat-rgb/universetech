<?php

namespace App\Models;

use App\Support\Clock;
use App\Support\Money;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Commission rule (Phase 21) — who earns what on a POS sale line.
 *
 *   scope   all → every product · category · brand · product (scope_id = the category/brand/product)
 *   type    percent → % of the line total after the order discount · fixed → ৳ per unit
 *   window  starts_at / ends_at (both optional, local dates, inclusive)
 *   priority  higher wins among the rules of the SAME scope (then the newest rule)
 *
 * Resolution order (first scope that has a matching rule): product → brand → category → all.
 */
class CommissionRule extends Model
{
    public const SCOPE_ALL = 'all';
    public const SCOPE_CATEGORY = 'category';
    public const SCOPE_BRAND = 'brand';
    public const SCOPE_PRODUCT = 'product';

    public const SCOPES = [
        self::SCOPE_ALL => 'All products',
        self::SCOPE_CATEGORY => 'Category',
        self::SCOPE_BRAND => 'Brand',
        self::SCOPE_PRODUCT => 'Product',
    ];

    public const TYPE_PERCENT = 'percent';
    public const TYPE_FIXED = 'fixed';

    public const TYPES = [
        self::TYPE_PERCENT => '% of line total',
        self::TYPE_FIXED => '৳ per unit',
    ];

    protected $fillable = [
        'name', 'scope', 'scope_id', 'type', 'rate', 'priority',
        'starts_at', 'ends_at', 'is_active', 'note', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'scope_id' => 'integer',
            'rate' => 'decimal:2',
            'priority' => 'integer',
            'is_active' => 'boolean',
            'starts_at' => 'date:Y-m-d',
            'ends_at' => 'date:Y-m-d',
        ];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function scopeLabel(): string
    {
        return self::SCOPES[$this->scope] ?? ucfirst((string) $this->scope);
    }

    public function typeLabel(): string
    {
        return self::TYPES[$this->type] ?? (string) $this->type;
    }

    /** "12% of line total" / "৳50.00 per unit" */
    public function rateLabel(): string
    {
        if ($this->type === self::TYPE_FIXED) {
            return Money::format((float) $this->rate).' per unit';
        }
        $rate = rtrim(rtrim(number_format((float) $this->rate, 2, '.', ''), '0'), '.');

        return $rate.'% of line total';
    }

    /** "Always" / "from 01 Dec 2026" / "until 31 Dec 2026" / "01 Dec 2026 → 31 Dec 2026" */
    public function windowLabel(): string
    {
        $from = $this->starts_at?->format('d M Y');
        $to = $this->ends_at?->format('d M Y');
        if ($from && $to) {
            return $from.' → '.$to;
        }
        if ($from) {
            return 'from '.$from;
        }
        if ($to) {
            return 'until '.$to;
        }

        return 'Always';
    }

    /** Does this rule apply on the given local date (Y-m-d)? */
    public function coversDate(?string $date = null): bool
    {
        $date = $date ?: Clock::now()->format('Y-m-d');
        if ($this->starts_at && $this->starts_at->format('Y-m-d') > $date) {
            return false;
        }
        if ($this->ends_at && $this->ends_at->format('Y-m-d') < $date) {
            return false;
        }

        return true;
    }
}
