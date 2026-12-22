<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Monthly payroll run (Phase 15): draft (editable worksheet) → finalized (locked) → paid.
 * month is "YYYY-MM" and unique — one payroll per month.
 */
class Payroll extends Model
{
    public const STATUS_DRAFT = 'draft';
    public const STATUS_FINALIZED = 'finalized';
    public const STATUS_PAID = 'paid';

    protected $fillable = ['month', 'title', 'status', 'note', 'created_by', 'processed_at'];

    protected function casts(): array
    {
        return [
            'processed_at' => 'datetime',
        ];
    }

    public function items(): HasMany
    {
        return $this->hasMany(PayrollItem::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /** [Carbon start, Carbon end] for a YYYY-MM month, or null when the format is invalid. */
    public static function monthBounds(string $month): ?array
    {
        if (! preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $month)) {
            return null;
        }
        $start = Carbon::createFromFormat('!Y-m-d', $month.'-01');
        if (! $start) {
            return null;
        }

        return [$start->copy()->startOfMonth(), $start->copy()->startOfMonth()->endOfMonth()];
    }

    /** "2026-12" → "December 2026" */
    public static function monthLabel(string $month): string
    {
        $bounds = static::monthBounds($month);

        return $bounds ? $bounds[0]->format('F Y') : $month;
    }

    public function isDraft(): bool
    {
        return $this->status === self::STATUS_DRAFT;
    }

    public function isFinalized(): bool
    {
        return $this->status === self::STATUS_FINALIZED;
    }

    public function isPaid(): bool
    {
        return $this->status === self::STATUS_PAID;
    }

    public function statusLabel(): string
    {
        return (string) config('hr.payroll_statuses.'.$this->status.'.label', ucfirst((string) $this->status));
    }

    public function statusClass(): string
    {
        return (string) config('hr.payroll_statuses.'.$this->status.'.class', 'muted');
    }

    /** The salary voucher posted for this payroll (if any) — idempotent key payroll:{id}. */
    public function voucher(): ?Voucher
    {
        return Voucher::query()->where('reference_key', 'payroll:'.$this->id)->first();
    }
}
