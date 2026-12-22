<?php

namespace App\Http\Controllers\Admin\Hr;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Department;
use App\Models\Designation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Admin → HR → Departments & Designations (Phase 15).
 */
class DepartmentController extends Controller
{
    public function index(): View
    {
        return view('admin.hr.departments', [
            'departments' => Department::query()->withCount(['designations', 'employees'])->orderBy('name')->get(),
            'designations' => Designation::query()->with('department:id,name')->withCount('employees')->orderBy('name')->get(),
        ]);
    }

    public function storeDepartment(Request $request): RedirectResponse
    {
        $data = $this->validatedDepartment($request);

        $department = Department::query()->create($data);

        ActivityLog::log('hr.department.created', auth('admin')->id(), ['name' => $department->name, 'code' => $department->code]);

        return back()->with('success', 'Department "'.$department->name.'" added.');
    }

    public function updateDepartment(Request $request, Department $department): RedirectResponse
    {
        $data = $this->validatedDepartment($request, $department);
        $department->update($data);

        ActivityLog::log('hr.department.updated', auth('admin')->id(), ['name' => $department->name, 'code' => $department->code]);

        return back()->with('success', 'Department "'.$department->name.'" updated.');
    }

    public function toggleDepartment(Department $department): RedirectResponse
    {
        $department->is_active = ! $department->is_active;
        $department->save();

        return back()->with('success', 'Department "'.$department->name.'" is now '.($department->is_active ? 'active' : 'inactive').'.');
    }

    public function storeDesignation(Request $request): RedirectResponse
    {
        $data = $this->validatedDesignation($request);

        $designation = Designation::query()->create($data);

        ActivityLog::log('hr.designation.created', auth('admin')->id(), ['name' => $designation->name]);

        return back()->with('success', 'Designation "'.$designation->name.'" added.');
    }

    public function updateDesignation(Request $request, Designation $designation): RedirectResponse
    {
        $data = $this->validatedDesignation($request);
        $designation->update($data);

        ActivityLog::log('hr.designation.updated', auth('admin')->id(), ['name' => $designation->name]);

        return back()->with('success', 'Designation "'.$designation->name.'" updated.');
    }

    public function toggleDesignation(Designation $designation): RedirectResponse
    {
        $designation->is_active = ! $designation->is_active;
        $designation->save();

        return back()->with('success', 'Designation "'.$designation->name.'" is now '.($designation->is_active ? 'active' : 'inactive').'.');
    }

    /** @return array<string, mixed> */
    private function validatedDepartment(Request $request, ?Department $department = null): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'code' => ['required', 'string', 'max:20', 'alpha_dash', Rule::unique('departments', 'code')->ignore($department?->id)],
            'description' => ['nullable', 'string', 'max:500'],
        ], [
            'name.required' => 'Department name is required.',
            'code.required' => 'Department code is required (e.g. HR, ACC, SALES).',
            'code.alpha_dash' => 'Department code may only contain letters, numbers, dashes and underscores.',
            'code.unique' => 'That department code is already taken.',
        ]);

        $data['code'] = strtoupper(trim((string) $data['code']));
        $data['description'] = isset($data['description']) && trim((string) $data['description']) !== '' ? trim((string) $data['description']) : null;
        if ($department === null) {
            $data['is_active'] = true;
        }

        return $data;
    }

    /** @return array<string, mixed> */
    private function validatedDesignation(Request $request): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'department_id' => ['nullable', 'integer', 'exists:departments,id'],
        ], [
            'name.required' => 'Designation name is required.',
        ]);
        $data['department_id'] = ! empty($data['department_id']) ? (int) $data['department_id'] : null;

        return $data;
    }
}
