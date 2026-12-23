<?php

namespace App\Http\Controllers\Admin\Hr;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Department;
use App\Models\Designation;
use App\Models\Employee;
use App\Models\LeaveRequest;
use App\Models\SalaryComponent;
use App\Models\User;
use App\Models\Warehouse;
use App\Support\Clock;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Admin → HR → Employees (Phase 15).
 */
class EmployeeController extends Controller
{
    public function index(Request $request): View
    {
        $q = trim((string) $request->query('q'));
        $departmentId = (int) $request->query('department_id', 0);
        $status = (string) $request->query('status');

        $query = Employee::query()->with(['department:id,name', 'designation:id,name']);

        if ($q !== '') {
            $query->where(function ($w) use ($q) {
                $w->where('name', 'like', '%'.$q.'%')
                    ->orWhere('employee_code', 'like', '%'.$q.'%')
                    ->orWhere('phone', 'like', '%'.$q.'%')
                    ->orWhere('email', 'like', '%'.$q.'%')
                    ->orWhere('nid', 'like', '%'.$q.'%');
            });
        }
        if ($departmentId > 0) {
            $query->where('department_id', $departmentId);
        }
        if (in_array($status, array_keys((array) config('hr.statuses', [])), true)) {
            $query->where('status', $status);
        }

        $employees = $query->orderBy('employee_code')->paginate(15)->withQueryString();

        $today = Clock::now()->format('Y-m-d');
        $onLeaveToday = LeaveRequest::query()
            ->where('status', LeaveRequest::STATUS_APPROVED)
            ->whereDate('from_date', '<=', $today)
            ->whereDate('to_date', '>=', $today)
            ->distinct()
            ->count('employee_id');

        return view('admin.hr.employees.index', [
            'employees' => $employees,
            'departments' => Department::query()->orderBy('name')->get(['id', 'name']),
            'statuses' => config('hr.statuses'),
            'search' => $q,
            'departmentId' => $departmentId,
            'status' => $status,
            'stats' => [
                'total' => Employee::query()->count(),
                'active' => Employee::query()->where('status', Employee::STATUS_ACTIVE)->count(),
                'inactive' => Employee::query()->where('status', Employee::STATUS_INACTIVE)->count(),
                'resigned' => Employee::query()->where('status', Employee::STATUS_RESIGNED)->count(),
                'on_leave_today' => $onLeaveToday,
            ],
        ]);
    }

    public function create(): View
    {
        return view('admin.hr.employees.form', $this->formData(new Employee([
            'employment_type' => 'full_time',
            'status' => Employee::STATUS_ACTIVE,
            'joining_date' => Clock::now()->format('Y-m-d'),
            'basic_salary' => 0,
        ])));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);

        $employee = new Employee($this->fillableFields($data));
        $employee->employee_code = Employee::nextCode();
        $employee->status = $data['status'];
        $employee->joining_date = $data['joining_date'];

        if ($request->hasFile('photo')) {
            $employee->photo_path = $request->file('photo')->store('employees', 'public');
        }

        $employee->save();
        $employee->salaryComponents()->sync($data['components'] ?? []);

        ActivityLog::log('hr.employee.created', auth('admin')->id(), [
            'employee_code' => $employee->employee_code, 'name' => $employee->name,
        ]);

        return redirect()->route('admin.hr.employees.show', $employee)
            ->with('success', $employee->name.' added as '.$employee->employee_code.'.');
    }

    public function show(Employee $employee): View
    {
        $employee->load(['department:id,name', 'designation:id,name', 'salaryComponents', 'warehouse:id,name', 'user:id,name,email']);

        $month = Clock::now()->format('Y-m');
        $summary = app(\App\Services\Hr\AttendanceService::class)->monthSummary($employee, $month);

        return view('admin.hr.employees.show', [
            'employee' => $employee,
            'summary' => $summary,
            'summaryMonth' => $month,
            'attendance' => $employee->attendance()->orderByDesc('date')->limit(20)->get(),
            'leaves' => $employee->leaveRequests()->with('leaveType:id,name,is_paid')->orderByDesc('from_date')->limit(15)->get(),
            'payslips' => $employee->payrollItems()->with('payroll:id,month,title,status')->orderByDesc('id')->limit(18)->get(),
        ]);
    }

    public function edit(Employee $employee): View
    {
        return view('admin.hr.employees.form', $this->formData($employee));
    }

    public function update(Request $request, Employee $employee): RedirectResponse
    {
        $data = $this->validated($request, $employee);

        $employee->fill($this->fillableFields($data));
        $employee->status = $data['status'];
        $employee->joining_date = $data['joining_date'];

        if ($request->hasFile('photo')) {
            $old = $employee->photo_path;
            $employee->photo_path = $request->file('photo')->store('employees', 'public');
            if ($old && $old !== $employee->photo_path) {
                \Illuminate\Support\Facades\Storage::disk('public')->delete($old);
            }
        } elseif ($request->boolean('remove_photo') && $employee->photo_path) {
            \Illuminate\Support\Facades\Storage::disk('public')->delete($employee->photo_path);
            $employee->photo_path = null;
        }

        $employee->save();
        $employee->salaryComponents()->sync($data['components'] ?? []);

        ActivityLog::log('hr.employee.updated', auth('admin')->id(), [
            'employee_code' => $employee->employee_code, 'name' => $employee->name,
        ]);

        return redirect()->route('admin.hr.employees.show', $employee)
            ->with('success', $employee->name.' updated.');
    }

    public function toggle(Employee $employee): RedirectResponse
    {
        $employee->status = $employee->status === Employee::STATUS_ACTIVE ? Employee::STATUS_INACTIVE : Employee::STATUS_ACTIVE;
        $employee->save();

        ActivityLog::log('hr.employee.toggled', auth('admin')->id(), [
            'employee_code' => $employee->employee_code, 'status' => $employee->status,
        ]);

        return back()->with('success', $employee->name.' is now '.strtolower($employee->statusLabel()).'.');
    }

    /* ------------------------------------------------------------------ helpers */

    /** @return array<string, mixed> */
    private function formData(Employee $employee): array
    {
        return [
            'employee' => $employee,
            'departments' => Department::query()->orderBy('name')->get(['id', 'name']),
            'designations' => Designation::query()->with('department:id,name')->orderBy('name')->get(),
            'allowances' => SalaryComponent::query()->where('type', SalaryComponent::TYPE_ALLOWANCE)->orderBy('name')->get(),
            'deductions' => SalaryComponent::query()->where('type', SalaryComponent::TYPE_DEDUCTION)->orderBy('name')->get(),
            'selectedComponents' => $employee->exists ? $employee->salaryComponents()->pluck('salary_components.id')->all() : [],
            'employmentTypes' => config('hr.employment_types'),
            'statuses' => config('hr.statuses'),
            'nextCode' => $employee->exists ? $employee->employee_code : Employee::nextCode(),
            'warehouses' => Warehouse::query()->orderBy('name')->get(['id', 'name', 'code', 'type']),
            'adminUsers' => User::query()->whereHas('role', fn ($r) => $r->where('is_admin_role', true))->orderBy('name')->get(['id', 'name', 'email']),
        ];
    }

    /** @return array<string, mixed> */
    private function validated(Request $request, ?Employee $employee = null): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:120'],
            'nid' => ['nullable', 'string', 'max:30'],
            'address' => ['nullable', 'string', 'max:255'],
            'department_id' => ['nullable', 'integer', 'exists:departments,id'],
            'designation_id' => ['nullable', 'integer', 'exists:designations,id'],
            'warehouse_id' => ['nullable', 'integer', 'exists:warehouses,id'],
            'is_sales_staff' => ['nullable', 'boolean'],
            'user_id' => ['nullable', 'integer', 'exists:users,id', Rule::unique('employees', 'user_id')->ignore($employee?->id)],
            'joining_date' => ['required', 'date'],
            'employment_type' => ['required', Rule::in(array_keys((array) config('hr.employment_types', [])))],
            'basic_salary' => ['required', 'numeric', 'min:0', 'max:99999999'],
            'bank_name' => ['nullable', 'string', 'max:100'],
            'bank_account' => ['nullable', 'string', 'max:60'],
            'bkash_number' => ['nullable', 'string', 'max:30'],
            'status' => ['required', Rule::in(array_keys((array) config('hr.statuses', [])))],
            'note' => ['nullable', 'string', 'max:1000'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'remove_photo' => ['nullable', 'boolean'],
            'components' => ['nullable', 'array'],
            'components.*' => ['integer', 'exists:salary_components,id'],
        ], [
            'name.required' => 'Employee name is required.',
            'joining_date.required' => 'Pick the joining date.',
            'basic_salary.required' => 'Enter the basic salary.',
            'photo.max' => 'Photo must be 2 MB or smaller.',
            'user_id.unique' => 'That admin user is already linked to another employee.',
        ]);
    }

    /** @return array<string, mixed> */
    private function fillableFields(array $data): array
    {
        return [
            'name' => $data['name'],
            'phone' => $data['phone'] ?? null,
            'email' => $data['email'] ?? null,
            'nid' => $data['nid'] ?? null,
            'address' => $data['address'] ?? null,
            'department_id' => $data['department_id'] ?? null,
            'designation_id' => $data['designation_id'] ?? null,
            'warehouse_id' => $data['warehouse_id'] ?? null,
            'is_sales_staff' => ! empty($data['is_sales_staff']),
            'user_id' => $data['user_id'] ?? null,
            'employment_type' => $data['employment_type'],
            'basic_salary' => round((float) $data['basic_salary'], 2),
            'bank_name' => $data['bank_name'] ?? null,
            'bank_account' => $data['bank_account'] ?? null,
            'bkash_number' => $data['bkash_number'] ?? null,
            'note' => $data['note'] ?? null,
        ];
    }
}
