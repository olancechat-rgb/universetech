<?php

namespace App\Http\Controllers\Admin\Hr;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Employee;
use App\Models\LeaveRequest;
use App\Models\LeaveType;
use App\Services\Hr\HrException;
use App\Services\Hr\LeaveService;
use App\Support\Clock;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Admin → HR → Leave requests + leave types (Phase 15).
 */
class LeaveController extends Controller
{
    public function index(Request $request): View
    {
        $status = (string) $request->query('status');
        if (! array_key_exists($status, (array) config('hr.leave_statuses', []))) {
            $status = '';
        }
        $employeeId = (int) $request->query('employee_id', 0);

        $query = LeaveRequest::query()->with(['employee:id,name,employee_code,department_id', 'employee.department:id,name', 'leaveType:id,name,is_paid', 'approver:id,name']);

        if ($status !== '') {
            $query->where('status', $status);
        }
        if ($employeeId > 0) {
            $query->where('employee_id', $employeeId);
        }

        $requests = $query->orderByDesc('from_date')->orderByDesc('id')->paginate(15)->withQueryString();

        $counts = LeaveRequest::query()
            ->selectRaw('status, COUNT(*) as n')
            ->groupBy('status')
            ->pluck('n', 'status')
            ->all();

        $year = (int) Clock::now()->format('Y');

        return view('admin.hr.leave.index', [
            'requests' => $requests,
            'status' => $status,
            'statuses' => config('hr.leave_statuses'),
            'counts' => $counts,
            'total' => array_sum($counts),
            'employees' => Employee::query()->orderBy('employee_code')->get(['id', 'name', 'employee_code', 'status']),
            'leaveTypes' => LeaveType::query()->where('is_active', true)->orderBy('name')->get(),
            'employeeId' => $employeeId,
            'today' => Clock::now()->format('Y-m-d'),
            'usedThisYear' => $this->usedMap($year),
        ]);
    }

    public function store(Request $request, LeaveService $service): RedirectResponse
    {
        $data = $request->validate([
            'employee_id' => ['required', 'integer', 'exists:employees,id'],
            'leave_type_id' => ['required', 'integer', 'exists:leave_types,id'],
            'from_date' => ['required', 'date'],
            'to_date' => ['required', 'date', 'after_or_equal:from_date'],
            'reason' => ['nullable', 'string', 'max:500'],
        ], [
            'employee_id.required' => 'Pick the employee requesting leave.',
            'leave_type_id.required' => 'Pick a leave type.',
            'from_date.required' => 'Pick the first day of leave.',
            'to_date.required' => 'Pick the last day of leave.',
            'to_date.after_or_equal' => 'The end date must be on or after the start date.',
        ]);

        try {
            $leave = $service->request(
                Employee::query()->findOrFail((int) $data['employee_id']),
                LeaveType::query()->findOrFail((int) $data['leave_type_id']),
                $data['from_date'],
                $data['to_date'],
                $data['reason'] ?? null,
            );
        } catch (HrException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        ActivityLog::log('hr.leave.requested', auth('admin')->id(), [
            'leave_id' => $leave->id, 'employee' => $leave->employee?->name, 'days' => (float) $leave->days,
        ]);

        return redirect()->route('admin.hr.leave', ['status' => 'pending'])
            ->with('success', 'Leave request recorded — '.$leave->employee?->name.', '.(float) $leave->days.' day(s) of '.$leave->leaveType?->name.' (pending approval).');
    }

    public function approve(Request $request, LeaveRequest $leaveRequest, LeaveService $service): RedirectResponse
    {
        $data = $request->validate(['admin_note' => ['nullable', 'string', 'max:250']]);

        try {
            $leave = $service->approve($leaveRequest, auth('admin')->id(), $data['admin_note'] ?? null);
        } catch (HrException $e) {
            return back()->with('error', $e->getMessage());
        }

        ActivityLog::log('hr.leave.approved', auth('admin')->id(), ['leave_id' => $leave->id, 'days' => (float) $leave->days]);

        return back()->with('success', 'Leave approved for '.$leave->employee?->name.' — '.(float) $leave->days.' day(s). Attendance updated to Leave (rows already Present / Late / Half Day / Holiday / Weekend are kept).');
    }

    public function reject(Request $request, LeaveRequest $leaveRequest, LeaveService $service): RedirectResponse
    {
        $data = $request->validate(['admin_note' => ['nullable', 'string', 'max:250']]);

        try {
            $leave = $service->reject($leaveRequest, auth('admin')->id(), $data['admin_note'] ?? null);
        } catch (HrException $e) {
            return back()->with('error', $e->getMessage());
        }

        ActivityLog::log('hr.leave.rejected', auth('admin')->id(), ['leave_id' => $leave->id]);

        return back()->with('success', 'Leave request of '.$leave->employee?->name.' rejected.');
    }

    public function cancel(LeaveRequest $leaveRequest, LeaveService $service): RedirectResponse
    {
        try {
            $leave = $service->cancel($leaveRequest);
        } catch (HrException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Leave request of '.$leave->employee?->name.' cancelled.');
    }

    /* ------------------------------------------------------------------ leave types */

    public function leaveTypes(): View
    {
        $year = (int) Clock::now()->format('Y');

        return view('admin.hr.leave.types', [
            'types' => LeaveType::query()->withCount('leaveRequests')->orderBy('name')->get(),
            'year' => $year,
            'approvedThisYear' => LeaveRequest::query()
                ->where('status', LeaveRequest::STATUS_APPROVED)
                ->whereYear('from_date', $year)
                ->selectRaw('leave_type_id, COUNT(*) as n, SUM(days) as d')
                ->groupBy('leave_type_id')
                ->get()
                ->keyBy('leave_type_id'),
        ]);
    }

    public function storeLeaveType(Request $request): RedirectResponse
    {
        $data = $this->validatedLeaveType($request);

        $type = LeaveType::query()->create($data + ['is_active' => true]);

        ActivityLog::log('hr.leave_type.created', auth('admin')->id(), ['name' => $type->name]);

        return back()->with('success', 'Leave type "'.$type->name.'" added.');
    }

    public function updateLeaveType(Request $request, LeaveType $leaveType): RedirectResponse
    {
        $data = $this->validatedLeaveType($request);
        $leaveType->update($data);

        return back()->with('success', 'Leave type "'.$leaveType->name.'" updated.');
    }

    public function toggleLeaveType(LeaveType $leaveType): RedirectResponse
    {
        $leaveType->is_active = ! $leaveType->is_active;
        $leaveType->save();

        return back()->with('success', 'Leave type "'.$leaveType->name.'" is now '.($leaveType->is_active ? 'active' : 'inactive').'.');
    }

    /** @return array<string, mixed> */
    private function validatedLeaveType(Request $request): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'days_per_year' => ['required', 'integer', 'min:0', 'max:365'],
            'is_paid' => ['nullable', 'boolean'],
            'is_active' => ['nullable', 'boolean'],
        ], [
            'name.required' => 'Leave type name is required.',
            'days_per_year.required' => 'Enter the yearly quota (0 = unlimited).',
        ]);

        return [
            'name' => trim((string) $data['name']),
            'days_per_year' => (int) $data['days_per_year'],
            'is_paid' => $request->boolean('is_paid'),
            'is_active' => $request->has('is_active') ? $request->boolean('is_active') : true,
        ];
    }

    /** employee_id → [leave_type_id → used days this year] (approved only), for the request form hint. */
    private function usedMap(int $year): array
    {
        $rows = LeaveRequest::query()
            ->where('status', LeaveRequest::STATUS_APPROVED)
            ->whereYear('from_date', $year)
            ->selectRaw('employee_id, leave_type_id, SUM(days) as d')
            ->groupBy('employee_id', 'leave_type_id')
            ->get();

        $map = [];
        foreach ($rows as $row) {
            $map[(int) $row->employee_id][(int) $row->leave_type_id] = (float) $row->d;
        }

        return $map;
    }
}
