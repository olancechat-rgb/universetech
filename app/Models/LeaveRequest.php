<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Leave request (Phase 15): pending → approved | rejected | cancelled.
 * Approved requests turn the days in [from_date, to_date] into attendance status "leave".
 */
class LeaveRequest extends Model
{
    public const STATUS_PENDING = 'pending';
    public const STATUS_APPROVED = 'approved';
    public const STATUS_REJECTED = 'rejected';
    public const STATUS_CANCELLED = 'cancelled';

    public const STATUSES = [self::STATUS_PENDING, self::STATUS_APPROVED, self::STATUS_REJECTED, self::STATUS_CANCELLED];

    protected $fillable = [
        'employee_id', 'leave_type_id', 'from_date', 'to_date', 'days', 'reason',
        'status', 'approved_by', 'approved_at', 'admin_note',
    ];

    protected function casts(): array
    {
        return [
            'from_date' => 'date',
            'to_date' => 'date',
            'approved_at' => 'datetime',
            'days' => 'decimal:1',
        ];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function leaveType(): BelongsTo
    {
        return $this->belongsTo(LeaveType::class);
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function statusLabel(): string
    {
        return (string) config('hr.leave_statuses.'.$this->status.'.label', ucfirst((string) $this->status));
    }

    public function statusClass(): string
    {
        return (string) config('hr.leave_statuses.'.$this->status.'.class', 'muted');
    }

    public function isPending(): bool
    {
        return $this->status === self::STATUS_PENDING;
    }
}
