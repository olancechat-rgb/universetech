<?php

namespace App\Services\Hr;

use App\Models\Attendance;
use App\Models\Employee;
use App\Models\LeaveRequest;
use App\Models\Payroll;
use App\Support\Clock;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Attendance (Phase 15).
 *
 *   saveDaily()      bulk upsert of the daily register (one row per employee per date)
 *   markLeaveDays()  an approved leave request paints its days as attendance status "leave"
 *   monthMatrix()    employee × day grid of a month for the matrix screen
 *   monthSummary()   status counts + working days of a month for one employee (payroll input)
 */
class AttendanceService
{
    /**
     * Bulk upsert attendance rows for one date.
     * $rows = [employee_id => ['status' => 'present', 'check_in' => '09:00', 'check_out' => '18:00', 'note' => '…']]
     * Rows with an empty / unknown status are skipped.
     */
    public function saveDaily(string $date, array $rows, ?int $actorId = null): int
    {
        $day = Clock::parseLocalDate($date);
        if (! $day) {
            throw new HrException('Pick a valid attendance date.');
        }
        $dateStr = $day->format('Y-m-d');
        $valid = array_keys((array) config('hr.attendance', []));

        $ids = array_values(array_filter(array_map('intval', array_keys($rows))));
        $known = Employee::query()->whereIn('id', $ids)->pluck('id')->all();

        $saved = 0;

        DB::transaction(function () use ($rows, $known, $valid, $dateStr, $actorId, &$saved): void {
            foreach ($rows as $employeeId => $row) {
                $employeeId = (int) $employeeId;
                if (! in_array($employeeId, $known, true) || ! is_array($row)) {
                    continue;
                }
                $status = (string) ($row['status'] ?? '');
                if ($status === '' || ! in_array($status, $valid, true)) {
                    continue;
                }
                $checkIn = $this->timeOrNull($row['check_in'] ?? null);
                $checkOut = $this->timeOrNull($row['check_out'] ?? null);
                $note = trim((string) ($row['note'] ?? ''));

                Attendance::query()->updateOrCreate(
                    ['employee_id' => $employeeId, 'date' => $dateStr],
                    [
                        'status' => $status,
                        'check_in' => $checkIn,
                        'check_out' => $checkOut,
                        'note' => $note !== '' ? Str::limit($note, 250, '') : null,
                        'recorded_by' => $actorId,
                    ]
                );
                $saved++;
            }
        });

        return $saved;
    }

    /**
     * Approved leave → attendance rows with status "leave" for every date in [from_date, to_date].
     * Days already marked present / late / half_day / holiday / weekend are left untouched.
     */
    public function markLeaveDays(LeaveRequest $leave): int
    {
        $leave->loadMissing('leaveType');
        $from = Carbon::parse($leave->from_date)->startOfDay();
        $to = Carbon::parse($leave->to_date)->startOfDay();
        $label = Str::limit('Approved leave — '.($leave->leaveType?->name ?? 'Leave'), 250, '');
        $protected = [
            Attendance::STATUS_PRESENT, Attendance::STATUS_LATE, Attendance::STATUS_HALF_DAY,
            Attendance::STATUS_HOLIDAY, Attendance::STATUS_WEEKEND,
        ];
        $count = 0;

        for ($d = $from->copy(); $d->lte($to); $d->addDay()) {
            $dateStr = $d->format('Y-m-d');
            $existing = Attendance::query()
                ->where('employee_id', $leave->employee_id)
                ->where('date', $dateStr)
                ->first();

            if ($existing) {
                if (in_array($existing->status, $protected, true)) {
                    continue;
                }
                $existing->update(['status' => Attendance::STATUS_LEAVE, 'note' => $label]);
            } else {
                Attendance::query()->create([
                    'employee_id' => $leave->employee_id,
                    'date' => $dateStr,
                    'status' => Attendance::STATUS_LEAVE,
                    'note' => $label,
                    'recorded_by' => $leave->approved_by,
                ]);
            }
            $count++;
        }

        return $count;
    }

    /**
     * Month grid for the attendance matrix.
     *
     * @return array{month: string, label: string, start: Carbon, end: Carbon, days: int, dayMeta: array<int, array{date: string, weekday: string, weekend: bool}>, employees: \Illuminate\Support\Collection, cells: array<int, array<int, array{status: string, leave: bool, type: ?string, att: ?Attendance}>>, totals: array<int, array<string, int>>}
     */
    public function monthMatrix(string $month): array
    {
        $bounds = Payroll::monthBounds($month) ?? Payroll::monthBounds(Clock::now()->format('Y-m'));
        [$start, $end] = $bounds;
        $month = $start->format('Y-m');
        $days = (int) $end->day;
        $startStr = $start->format('Y-m-d');
        $endStr = $end->format('Y-m-d');
        $weekendDays = array_map('intval', (array) config('hr.weekend_days', [5, 6]));

        $employees = Employee::query()
            ->where(function ($w) use ($startStr, $endStr) {
                $w->where('status', Employee::STATUS_ACTIVE)
                    ->orWhereHas('attendance', fn ($q) => $q->whereBetween('date', [$startStr, $endStr]))
                    ->orWhereHas('leaveRequests', fn ($q) => $q->where('status', LeaveRequest::STATUS_APPROVED)
                        ->whereDate('from_date', '<=', $endStr)->whereDate('to_date', '>=', $startStr));
            })
            ->with(['department:id,name', 'designation:id,name'])
            ->orderBy('employee_code')
            ->get();

        $keys = array_keys((array) config('hr.attendance', []));
        $cells = [];
        $totals = [];
        foreach ($employees as $e) {
            $totals[$e->id] = array_fill_keys($keys, 0);
        }

        $rows = Attendance::query()
            ->whereIn('employee_id', $employees->pluck('id'))
            ->whereBetween('date', [$startStr, $endStr])
            ->get();
        foreach ($rows as $row) {
            $day = (int) substr((string) $row->date, 8, 2);
            $cells[$row->employee_id][$day] = ['status' => $row->status, 'leave' => false, 'type' => null, 'att' => $row];
            if (isset($totals[$row->employee_id][$row->status])) {
                $totals[$row->employee_id][$row->status]++;
            }
        }

        // Approved leave overlay — days without an attendance row show as Leave (L).
        $leaves = LeaveRequest::query()
            ->whereIn('employee_id', $employees->pluck('id'))
            ->where('status', LeaveRequest::STATUS_APPROVED)
            ->whereDate('from_date', '<=', $endStr)
            ->whereDate('to_date', '>=', $startStr)
            ->with('leaveType:id,name')
            ->get();
        foreach ($leaves as $leave) {
            $from = Carbon::parse($leave->from_date)->startOfDay();
            $to = Carbon::parse($leave->to_date)->startOfDay();
            if ($from->lt($start)) {
                $from = $start->copy();
            }
            if ($to->gt($end)) {
                $to = $end->copy();
            }
            for ($d = $from->copy(); $d->lte($to); $d->addDay()) {
                $day = (int) $d->format('j');
                if (isset($cells[$leave->employee_id][$day])) {
                    continue;
                }
                $cells[$leave->employee_id][$day] = [
                    'status' => Attendance::STATUS_LEAVE, 'leave' => true, 'type' => $leave->leaveType?->name, 'att' => null,
                ];
                $totals[$leave->employee_id]['leave']++;
            }
        }

        $dayMeta = [];
        for ($d = 1; $d <= $days; $d++) {
            $c = $start->copy()->day($d);
            $dayMeta[$d] = [
                'date' => $c->format('Y-m-d'),
                'weekday' => $c->format('D'),
                'weekend' => in_array($c->dayOfWeek, $weekendDays, true),
            ];
        }

        return [
            'month' => $month,
            'label' => Payroll::monthLabel($month),
            'start' => $start,
            'end' => $end,
            'days' => $days,
            'dayMeta' => $dayMeta,
            'employees' => $employees,
            'cells' => $cells,
            'totals' => $totals,
        ];
    }

    /**
     * Attendance counts of one employee for a YYYY-MM month — payroll input.
     *
     * working_days     days in month − weekend rows − holiday rows
     * absent/…         count of attendance rows with that status
     * unpaid/paid_leave_days  approved leave request days overlapping the month (by leave type is_paid)
     *
     * @return array<string, int>
     */
    public function monthSummary(Employee $employee, string $month): array
    {
        $bounds = Payroll::monthBounds($month);
        if (! $bounds) {
            throw new HrException('Invalid month — expected YYYY-MM.');
        }
        [$start, $end] = $bounds;
        $startStr = $start->format('Y-m-d');
        $endStr = $end->format('Y-m-d');

        $keys = array_keys((array) config('hr.attendance', []));
        $counts = array_fill_keys($keys, 0);

        $rows = Attendance::query()
            ->where('employee_id', $employee->id)
            ->whereBetween('date', [$startStr, $endStr])
            ->get(['status']);
        foreach ($rows as $row) {
            if (array_key_exists($row->status, $counts)) {
                $counts[$row->status]++;
            }
        }

        $daysInMonth = (int) $end->day;
        $workingDays = max(0, $daysInMonth - $counts['weekend'] - $counts['holiday']);

        $leaves = LeaveRequest::query()
            ->where('employee_id', $employee->id)
            ->where('status', LeaveRequest::STATUS_APPROVED)
            ->whereDate('from_date', '<=', $endStr)
            ->whereDate('to_date', '>=', $startStr)
            ->with('leaveType:id,name,is_paid')
            ->get();
        $paidLeave = 0;
        $unpaidLeave = 0;
        foreach ($leaves as $leave) {
            $from = Carbon::parse($leave->from_date)->startOfDay();
            $to = Carbon::parse($leave->to_date)->startOfDay();
            if ($from->lt($start)) {
                $from = $start->copy();
            }
            if ($to->gt($end)) {
                $to = $end->copy();
            }
            if ($to->lt($from)) {
                continue;
            }
            $n = (int) $from->diffInDays($to) + 1;
            if ($leave->leaveType && ! $leave->leaveType->is_paid) {
                $unpaidLeave += $n;
            } else {
                $paidLeave += $n;
            }
        }

        return [
            'working_days' => $workingDays,
            'days_in_month' => $daysInMonth,
            'present' => $counts['present'],
            'absent' => $counts['absent'],
            'late' => $counts['late'],
            'half_day' => $counts['half_day'],
            'leave' => $counts['leave'],
            'holiday' => $counts['holiday'],
            'weekend' => $counts['weekend'],
            'paid_leave_days' => $paidLeave,
            'unpaid_leave_days' => $unpaidLeave,
        ];
    }

    /** "09:00" / "9:00" / "09:00:00" → "09:00:00" (null when empty or invalid). */
    private function timeOrNull(mixed $value): ?string
    {
        $value = is_string($value) ? trim($value) : '';
        if ($value === '') {
            return null;
        }
        if (preg_match('/^([01]?\d|2[0-3]):([0-5]\d)(?::([0-5]\d))?$/', $value, $m)) {
            return str_pad($m[1], 2, '0', STR_PAD_LEFT).':'.$m[2].':'.($m[3] ?? '00');
        }

        return null;
    }
}
