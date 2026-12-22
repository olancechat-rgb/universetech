<?php

namespace App\Http\Controllers\Admin\Hr;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\SalaryComponent;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Admin → HR → Salary Components (Phase 15) — allowances & deductions applied on payroll.
 */
class SalaryComponentController extends Controller
{
    public function index(): View
    {
        return view('admin.hr.salary-components', [
            'allowances' => SalaryComponent::query()->where('type', SalaryComponent::TYPE_ALLOWANCE)->withCount('employees')->orderBy('name')->get(),
            'deductions' => SalaryComponent::query()->where('type', SalaryComponent::TYPE_DEDUCTION)->withCount('employees')->orderBy('name')->get(),
            'types' => config('hr.component_types'),
            'amountTypes' => config('hr.amount_types'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $component = SalaryComponent::query()->create($data);

        ActivityLog::log('hr.salary_component.created', auth('admin')->id(), ['name' => $component->name, 'type' => $component->type]);

        return back()->with('success', 'Salary component "'.$component->name.'" added.');
    }

    public function update(Request $request, SalaryComponent $salaryComponent): RedirectResponse
    {
        $data = $this->validated($request);
        $salaryComponent->update($data);

        return back()->with('success', 'Salary component "'.$salaryComponent->name.'" updated.');
    }

    public function toggle(SalaryComponent $salaryComponent): RedirectResponse
    {
        $salaryComponent->is_active = ! $salaryComponent->is_active;
        $salaryComponent->save();

        return back()->with('success', 'Salary component "'.$salaryComponent->name.'" is now '.($salaryComponent->is_active ? 'active' : 'inactive').'.');
    }

    /** @return array<string, mixed> */
    private function validated(Request $request): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'type' => ['required', Rule::in([SalaryComponent::TYPE_ALLOWANCE, SalaryComponent::TYPE_DEDUCTION])],
            'amount_type' => ['required', Rule::in([SalaryComponent::AMOUNT_FIXED, SalaryComponent::AMOUNT_PERCENT])],
            'amount' => ['required', 'numeric', 'min:0', 'max:10000000'],
            'is_active' => ['nullable', 'boolean'],
        ], [
            'name.required' => 'Component name is required.',
            'amount.required' => 'Enter the amount or percentage.',
        ]);

        $amount = round((float) $data['amount'], 2);
        if ($data['amount_type'] === SalaryComponent::AMOUNT_PERCENT) {
            $amount = min(100.0, $amount);
        }

        return [
            'name' => trim((string) $data['name']),
            'type' => $data['type'],
            'amount_type' => $data['amount_type'],
            'amount' => $amount,
            'is_active' => $request->has('is_active') ? $request->boolean('is_active') : true,
        ];
    }
}
