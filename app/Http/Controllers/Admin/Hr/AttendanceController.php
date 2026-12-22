<?php

namespace App\Http\Controllers\Admin\Hr;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Attendance;
use App\Models\Employee;
use App\Services\Hr\AttendanceService;
use App\Services\Hr\HrException;
use App\Support\Clock;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Admin → HR → Attendance register + monthly matrix (Phase 15).
 */
class AttendanceController extends Controller
{
    public function register(Request $request, AttendanceService $service): View
    {
        $date = Clock::parseLocalDate((string) $request->query('date', ''))?->format('Y-m-d')
            ?? Clock::now()->format('Y-m-d');
        $day = Carbon::createFromFormat('!Y-m-d', $date);

        $employees = Employee::query()
            ->with(['department:id,name', 'designation:id,name'])
            ->where(function ($w) use ($date) {
                $w->where('status', Employee::STATUS_ACTIVE)
                    ->orWhereHas('attendance', fn ($q) => $q->where('date', $date));
            })
            ->orderBy('employee_code')
            ->get();

        $existing = Attendance::query()->where('date', $date)->get()->keyBy('employee_id');

        $counts = [];
        foreach ((array) config('hr.attendance', []) as $key => $meta) {
            $counts[$key] = $existing->where('status', $key)->count();
        }

        return view('admin.hr.attendance.register', [
            'date' => $date,
            'day' => $day,
            'isToday' => $date === Clock::now()->format('Y-m-d'),
            'prevDate' => $day->copy()->subDay()->format('Y-m-d'),
            'nextDate' => $day->copy()->addDay()->format('Y-m-d'),
            'employees' => $employees,
            'existing' => $existing,
            'counts' => $counts,
            'statuses' => config('hr.attendance'),
            'weekend' => in_array($day->dayOfWeek, array_map('intval', (array) config('hr.weekend_days', [5, 6])), true),
        ]);
    }

    public function saveDaily(Request $request, AttendanceService $service): RedirectResponse
    {
        $data = $request->validate([
            'date' => ['required', 'date'],
            'rows' => ['nullable', 'array'],
            'rows.*.status' => ['nullable', 'string', 'max:20'],
            'rows.*.check_in' => ['nullable', 'string', 'max:8'],
            'rows.*.check_out' => ['nullable', 'string', 'max:8'],
            'rows.*.note' => ['nullable', 'string', 'max:250'],
        ], [
            'date.required' => 'Pick the attendance date.',
        ]);

        $date = Clock::parseLocalDate($data['date'])?->format('Y-m-d') ?? Clock::now()->format('Y-m-d');

        try {
            $saved = $service->saveDaily($date, $data['rows'] ?? [], auth('admin')->id());
        } catch (HrException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        ActivityLog::log('hr.attendance.saved', auth('admin')->id(), ['date' => $date, 'rows' => $saved]);

        return redirect()->route('admin.hr.attendance', ['date' => $date])
            ->with('success', 'Attendance saved for '.Carbon::createFromFormat('!Y-m-d', $date)->format('d M Y').' — '.$saved.' '.($saved === 1 ? 'employee' : 'employees').'.');
    }

    public function matrix(Request $request, AttendanceService $service): View
    {
        $month = (string) $request->query('month', '');
        if (! preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $month)) {
            $month = Clock::now()->format('Y-m');
        }
        $data = $service->monthMatrix($month);

        $prev = $data['start']->copy()->subMonth()->format('Y-m');
        $next = $data['start']->copy()->addMonth()->format('Y-m');

        return view('admin.hr.attendance.matrix', $data + [
            'prevMonth' => $prev,
            'nextMonth' => $next,
            'statuses' => config('hr.attendance'),
        ]);
    }
}
