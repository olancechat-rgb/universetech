<?php

namespace App\Http\Controllers\Admin\Hr;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Brand;
use App\Models\Category;
use App\Models\CommissionEntry;
use App\Models\CommissionRule;
use App\Models\Employee;
use App\Models\Product;
use App\Services\Hr\CommissionService;
use App\Support\Clock;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Admin → HR → Staff Sales & Commission (Phase 21).
 *
 *   rules()        commission rules: scope (all / category / brand / product), % or ৳ per unit, date window
 *   entries()      the signed commission ledger: earned / approved / paid rows + reversed clawbacks
 *   statement()    monthly staff sales leaderboard (units, sales, commission, paid, outstanding)
 */
class CommissionController extends Controller
{
    /* ------------------------------------------------------------------ rules */

    public function rules(): View
    {
        $rules = CommissionRule::query()
            ->orderByRaw("FIELD(scope, 'product', 'brand', 'category', 'all')")
            ->orderByDesc('priority')
            ->orderByDesc('id')
            ->get();

        $categories = Category::query()->orderBy('name')->get(['id', 'name']);
        $brands = Brand::query()->orderBy('name')->get(['id', 'name']);
        $products = Product::query()->orderBy('name')->get(['id', 'name']);

        $catNames = $categories->pluck('name', 'id');
        $brandNames = $brands->pluck('name', 'id');
        $prodNames = $products->pluck('name', 'id');

        $targets = [];
        foreach ($rules as $rule) {
            $targets[$rule->id] = match ($rule->scope) {
                CommissionRule::SCOPE_PRODUCT => (string) ($prodNames[$rule->scope_id] ?? 'Product #'.$rule->scope_id),
                CommissionRule::SCOPE_BRAND => (string) ($brandNames[$rule->scope_id] ?? 'Brand #'.$rule->scope_id),
                CommissionRule::SCOPE_CATEGORY => (string) ($catNames[$rule->scope_id] ?? 'Category #'.$rule->scope_id),
                default => 'All products',
            };
        }

        return view('admin.hr.commission.rules', [
            'rules' => $rules,
            'targets' => $targets,
            'categories' => $categories,
            'brands' => $brands,
            'products' => $products,
            'scopes' => CommissionRule::SCOPES,
            'types' => CommissionRule::TYPES,
        ]);
    }

    public function storeRule(Request $request): RedirectResponse
    {
        $rule = CommissionRule::query()->create($this->validatedRule($request) + [
            'created_by' => (int) auth('admin')->id(),
        ]);

        ActivityLog::log('hr.commission_rule.created', auth('admin')->id(), ['name' => $rule->name, 'scope' => $rule->scope, 'rate' => (float) $rule->rate]);

        return back()->with('success', 'Commission rule “'.$rule->name.'” added.');
    }

    public function updateRule(Request $request, CommissionRule $commissionRule): RedirectResponse
    {
        $commissionRule->update($this->validatedRule($request));

        ActivityLog::log('hr.commission_rule.updated', auth('admin')->id(), ['id' => $commissionRule->id, 'name' => $commissionRule->name]);

        return back()->with('success', 'Commission rule “'.$commissionRule->name.'” updated.');
    }

    public function toggleRule(CommissionRule $commissionRule): RedirectResponse
    {
        $commissionRule->is_active = ! $commissionRule->is_active;
        $commissionRule->save();

        return back()->with('success', 'Rule “'.$commissionRule->name.'” is now '.($commissionRule->is_active ? 'active' : 'inactive').'.');
    }

    public function destroyRule(CommissionRule $commissionRule): RedirectResponse
    {
        $name = $commissionRule->name;
        $commissionRule->delete(); // ledger rows keep rule_id snapshot; relation simply resolves to null

        ActivityLog::log('hr.commission_rule.deleted', auth('admin')->id(), ['id' => $commissionRule->id, 'name' => $name]);

        return back()->with('success', 'Commission rule “'.$name.'” removed. Past ledger entries are kept.');
    }

    /** @return array<string, mixed> */
    private function validatedRule(Request $request): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'scope' => ['required', Rule::in(array_keys(CommissionRule::SCOPES))],
            'scope_id' => ['nullable', 'integer', 'min:1'],
            'type' => ['required', Rule::in(array_keys(CommissionRule::TYPES))],
            'rate' => ['required', 'numeric', 'min:0', 'max:10000000'],
            'priority' => ['nullable', 'integer', 'min:0', 'max:1000'],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date', 'after_or_equal:starts_at'],
            'is_active' => ['nullable', 'boolean'],
            'note' => ['nullable', 'string', 'max:255'],
        ], [
            'name.required' => 'Rule name is required.',
            'rate.required' => 'Enter the rate.',
            'ends_at.after_or_equal' => 'End date cannot be before the start date.',
        ]);

        $scope = $data['scope'];
        $scopeId = null;
        if ($scope !== CommissionRule::SCOPE_ALL) {
            $scopeId = (int) ($data['scope_id'] ?? 0);
            $exists = match ($scope) {
                CommissionRule::SCOPE_CATEGORY => $scopeId > 0 && Category::query()->whereKey($scopeId)->exists(),
                CommissionRule::SCOPE_BRAND => $scopeId > 0 && Brand::query()->whereKey($scopeId)->exists(),
                CommissionRule::SCOPE_PRODUCT => $scopeId > 0 && Product::query()->whereKey($scopeId)->exists(),
                default => false,
            };
            if (! $exists) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'scope_id' => 'Pick the '.strtolower(CommissionRule::SCOPES[$scope]).' this rule applies to.',
                ]);
            }
        }

        $rate = round((float) $data['rate'], 2);
        if ($data['type'] === CommissionRule::TYPE_PERCENT && $rate > 100) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'rate' => 'A percent rate cannot exceed 100%.',
            ]);
        }

        return [
            'name' => trim((string) $data['name']),
            'scope' => $scope,
            'scope_id' => $scopeId,
            'type' => $data['type'],
            'rate' => $rate,
            'priority' => (int) ($data['priority'] ?? 0),
            'starts_at' => $data['starts_at'] ?? null,
            'ends_at' => $data['ends_at'] ?? null,
            'is_active' => $request->has('is_active') ? $request->boolean('is_active') : true,
            'note' => trim((string) ($data['note'] ?? '')) !== '' ? trim((string) $data['note']) : null,
        ];
    }

    /* ------------------------------------------------------------------ entries */

    public function entries(Request $request): View
    {
        $status = (string) $request->query('status', '');
        if (! array_key_exists($status, CommissionEntry::STATUSES)) {
            $status = '';
        }
        $employeeId = (int) $request->query('employee_id', 0);
        $from = $this->dateOrNull($request->query('from'));
        $to = $this->dateOrNull($request->query('to'));
        $q = trim((string) $request->query('q', ''));

        $base = CommissionEntry::query();
        if ($employeeId > 0) {
            $base->where('employee_id', $employeeId);
        }
        if ($from) {
            $base->whereDate('entry_date', '>=', $from);
        }
        if ($to) {
            $base->whereDate('entry_date', '<=', $to);
        }

        $counts = (clone $base)->selectRaw('status, COUNT(*) as c')->groupBy('status')->pluck('c', 'status')->all();
        $total = array_sum($counts);

        $query = (clone $base)->with([
            'employee:id,name,employee_code',
            'order:id,order_no,channel',
            'product:id,name',
            'rule:id,name',
            'payroll:id,month,title',
        ]);
        if ($status !== '') {
            $query->where('status', $status);
        }
        if ($q !== '') {
            $like = '%'.str_replace(['%', '_'], ['\\%', '\\_'], $q).'%';
            $query->where(function ($w) use ($like) {
                $w->whereHas('employee', fn ($e) => $e->where('name', 'like', $like)->orWhere('employee_code', 'like', $like))
                    ->orWhereHas('order', fn ($o) => $o->where('order_no', 'like', $like))
                    ->orWhereHas('product', fn ($p) => $p->where('name', 'like', $like));
            });
        }

        $summary = [
            'count' => (clone $query)->count(),
            'units' => (int) (clone $query)->sum('qty'),
            'sales' => round((float) (clone $query)->sum('sale_amount'), 2),
            'commission' => round((float) (clone $query)->sum('commission_amount'), 2),
        ];

        $entries = $query->orderByDesc('entry_date')->orderByDesc('id')->paginate(25)->withQueryString();

        return view('admin.hr.commission.entries', [
            'entries' => $entries,
            'status' => $status,
            'statuses' => CommissionEntry::STATUSES,
            'counts' => $counts,
            'total' => $total,
            'employees' => Employee::query()->orderBy('name')->get(['id', 'name', 'employee_code']),
            'employeeId' => $employeeId,
            'from' => $from,
            'to' => $to,
            'q' => $q,
            'summary' => $summary,
            // Bulk approve targets the earned rows of the current employee / date filters.
            'earnedCount' => (int) (clone $base)->where('status', CommissionEntry::STATUS_EARNED)->count(),
        ]);
    }

    /** Approve one earned row (review marker; approved rows are still payable). */
    public function approveEntry(CommissionEntry $entry): RedirectResponse
    {
        if ($entry->status !== CommissionEntry::STATUS_EARNED) {
            return back()->with('error', 'Only earned entries can be approved — this one is '.strtolower($entry->statusLabel()).'.');
        }
        $entry->update(['status' => CommissionEntry::STATUS_APPROVED]);

        ActivityLog::log('hr.commission.approved', auth('admin')->id(), ['entry' => $entry->id, 'employee_id' => $entry->employee_id, 'amount' => (float) $entry->commission_amount]);

        return back()->with('success', 'Commission entry #'.$entry->id.' approved.');
    }

    /** Approve every earned row (optional employee / from / to scope from the filter bar). */
    public function approveAll(Request $request): RedirectResponse
    {
        $query = CommissionEntry::query()->where('status', CommissionEntry::STATUS_EARNED);
        $employeeId = (int) $request->input('employee_id', 0);
        $from = $this->dateOrNull($request->input('from'));
        $to = $this->dateOrNull($request->input('to'));
        if ($employeeId > 0) {
            $query->where('employee_id', $employeeId);
        }
        if ($from) {
            $query->whereDate('entry_date', '>=', $from);
        }
        if ($to) {
            $query->whereDate('entry_date', '<=', $to);
        }

        $ids = $query->pluck('id')->all();
        if ($ids === []) {
            return back()->with('error', 'No earned commission entries to approve.');
        }
        $n = CommissionEntry::query()->whereIn('id', $ids)->update(['status' => CommissionEntry::STATUS_APPROVED, 'updated_at' => now()]);

        ActivityLog::log('hr.commission.approved_bulk', auth('admin')->id(), ['count' => $n]);

        return back()->with('success', $n.' earned '.($n === 1 ? 'entry' : 'entries').' approved.');
    }

    /* ------------------------------------------------------------------ statement */

    public function statement(Request $request, CommissionService $commission): View
    {
        $month = (string) $request->query('month', '');
        if (! preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $month)) {
            $month = Clock::now()->format('Y-m');
        }
        $data = $commission->statement($month);

        return view('admin.hr.commission.statement', $data + [
            'prevMonth' => date('Y-m', strtotime($data['start'].' -1 month')),
            'nextMonth' => date('Y-m', strtotime($data['start'].' +1 month')),
        ]);
    }

    /* ------------------------------------------------------------------ helpers */

    private function dateOrNull(mixed $value): ?string
    {
        $value = trim((string) $value);
        if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
            return null;
        }

        return $value;
    }
}
