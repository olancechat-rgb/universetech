<?php

namespace App\Services\Hr;

use App\Models\Employee;
use App\Models\LeaveRequest;
use App\Models\LeaveType;
use App\Support\Clock;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Leave requests (Phase 15).
 *
 *   request()  create a pending request (overlap + annual quota checked)
 *   approve()  pending → approved; the days become attendance "leave" via AttendanceService
 *   reject()   pending → rejected (admin note kept)
 *   cancel()   pending → cancelled
 */
class LeaveService
{
    public function __construct(private readonly AttendanceService $attendance)
    {
    }

    public function request(Employee $employee, LeaveType $type, string $fromDate, string $toDate, ?string $reason = null): LeaveRequest
    {
        $from = Clock::parseLocalDate($fromDate)?->startOfDay();
        $to = Clock::parseLocalDate($toDate)?->startOfDay();
        if (! $from || ! $to) {
            throw new HrException('Pick valid from and to dates.');
        }
        if ($to->lt($from)) {
            throw new HrException('The end date must be on or after the start date.');
        }
        if (! $type->is_active) {
            throw new HrException($type->name.' is inactive — pick an active leave type.');
        }

        $fromStr = $from->format('Y-m-d');
        $toStr = $to->format('Y-m-d');
        $days = (int) $from->diffInDays($to) + 1;

        $overlap = LeaveRequest::query()
            ->where('employee_id', $employee->id)
            ->whereIn('status', [LeaveRequest::STATUS_PENDING, LeaveRequest::STATUS_APPROVED])
            ->whereDate('from_date', '<=', $toStr)
            ->whereDate('to_date', '>=', $fromStr)
            ->exists();
        if ($overlap) {
            throw new HrException($employee->name.' already has a pending or approved leave overlapping '.$from->format('d M').' – '.$to->format('d M Y').'.');
        }

        if ((int) $type->days_per_year > 0) {
            $used = $this->usedDays($employee, $type, (int) $from->format('Y'), [LeaveRequest::STATUS_PENDING, LeaveRequest::STATUS_APPROVED]);
            $left = max(0, (int) $type->days_per_year - $used);
            if ($days > $left) {
                throw new HrException(sprintf('%s requests %d day(s) but only %d of the %d-day yearly quota is left (%s).', $employee->name, $days, $left, (int) $type->days_per_year, $type->name));
            }
        }

        $reason = $reason !== null ? trim($reason) : '';

        $leave = LeaveRequest::query()->create([
            'employee_id' => $employee->id,
            'leave_type_id' => $type->id,
            'from_date' => $fromStr,
            'to_date' => $toStr,
            'days' => $days,
            'reason' => $reason !== '' ? Str::limit($reason, 1000, '') : null,
            'status' => LeaveRequest::STATUS_PENDING,
        ]);

        return $leave->load(['employee', 'leaveType']);
    }

    public function approve(LeaveRequest $leave, ?int $actorId = null, ?string $note = null): LeaveRequest
    {
        return DB::transaction(function () use ($leave, $actorId, $note): LeaveRequest {
            $lock = LeaveRequest::query()->whereKey($leave->id)->lockForUpdate()->firstOrFail();
            if (! $lock->isPending()) {
                throw new HrException('Only pending leave requests can be approved — this one is '.strtolower($lock->statusLabel()).'.');
            }
            $note = $note !== null ? trim($note) : '';

            $lock->update([
                'status' => LeaveRequest::STATUS_APPROVED,
                'approved_by' => $actorId,
                'approved_at' => now(),
                'admin_note' => $note !== '' ? Str::limit($note, 250, '') : null,
            ]);

            $marked = $this->attendance->markLeaveDays($lock->refresh()->load('leaveType'));

            Log::info('HR leave approved', ['leave_id' => $lock->id, 'employee_id' => $lock->employee_id, 'days' => (float) $lock->days, 'attendance_days' => $marked]);

            return $lock;
        });
    }

    public function reject(LeaveRequest $leave, ?int $actorId = null, ?string $note = null): LeaveRequest
    {
        $lock = LeaveRequest::query()->whereKey($leave->id)->lockForUpdate()->firstOrFail();
        if (! $lock->isPending()) {
            throw new HrException('Only pending leave requests can be rejected — this one is '.strtolower($lock->statusLabel()).'.');
        }
        $note = $note !== null ? trim($note) : '';

        $lock->update([
            'status' => LeaveRequest::STATUS_REJECTED,
            'approved_by' => $actorId,
            'approved_at' => now(),
            'admin_note' => $note !== '' ? Str::limit($note, 250, '') : null,
        ]);

        return $lock;
    }

    public function cancel(LeaveRequest $leave): LeaveRequest
    {
        $lock = LeaveRequest::query()->whereKey($leave->id)->lockForUpdate()->firstOrFail();
        if (! $lock->isPending()) {
            throw new HrException('Only pending leave requests can be cancelled — this one is '.strtolower($lock->statusLabel()).'.');
        }
        $lock->update(['status' => LeaveRequest::STATUS_CANCELLED]);

        return $lock;
    }

    /** Sum of request days of one type for an employee in a calendar year (default: approved only). */
    public function usedDays(Employee $employee, LeaveType $type, int $year, array $statuses = [LeaveRequest::STATUS_APPROVED]): float
    {
        $sum = LeaveRequest::query()
            ->where('employee_id', $employee->id)
            ->where('leave_type_id', $type->id)
            ->whereIn('status', $statuses)
            ->whereYear('from_date', $year)
            ->sum('days');

        return round((float) $sum, 1);
    }
}
