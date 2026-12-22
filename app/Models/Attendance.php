<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One attendance row per employee per day (Phase 15) — unique(employee_id, date).
 * status: present | absent | late | half_day | leave | holiday | weekend
 */
class Attendance extends Model
{
    public const STATUS_PRESENT = 'present';
    public const STATUS_ABSENT = 'absent';
    public const STATUS_LATE = 'late';
    public const STATUS_HALF_DAY = 'half_day';
    public const STATUS_LEAVE = 'leave';
    public const STATUS_HOLIDAY = 'holiday';
    public const STATUS_WEEKEND = 'weekend';

    protected $table = 'attendance';

    protected $fillable = ['employee_id', 'date', 'status', 'check_in', 'check_out', 'note', 'recorded_by'];

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }

    public function scopeOnDate(Builder $query, string $date): Builder
    {
        return $query->where('date', $date);
    }

    public static function statuses(): array
    {
        return (array) config('hr.attendance', []);
    }

    public function statusLabel(): string
    {
        return (string) config('hr.attendance.'.$this->status.'.label', ucfirst((string) $this->status));
    }

    public function statusShort(): string
    {
        return (string) config('hr.attendance.'.$this->status.'.short', '?');
    }

    public function statusClass(): string
    {
        return (string) config('hr.attendance.'.$this->status.'.class', 'muted');
    }

    public function statusTone(): string
    {
        return (string) config('hr.attendance.'.$this->status.'.tone', 'none');
    }
}
