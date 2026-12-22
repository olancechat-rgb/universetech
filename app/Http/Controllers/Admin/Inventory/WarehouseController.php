<?php

namespace App\Http\Controllers\Admin\Inventory;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\User;
use App\Models\Warehouse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Admin → Inventory → Warehouses (Phase 12): company-owned stock locations.
 */
class WarehouseController extends Controller
{
    public const DIVISIONS = ['Dhaka', 'Chattogram', 'Sylhet', 'Khulna', 'Rajshahi', 'Barishal', 'Rangpur', 'Mymensingh'];

    public function index(Request $request): View
    {
        $q = trim((string) $request->query('q'));

        $warehouses = Warehouse::query()
            ->with('manager')
            ->withCount('stock')
            ->withSum('stock as stock_units', 'quantity')
            ->when($q !== '', function ($w) use ($q) {
                $w->where(function ($x) use ($q) {
                    $x->where('name', 'like', '%'.$q.'%')->orWhere('code', 'like', '%'.$q.'%')
                        ->orWhere('city', 'like', '%'.$q.'%')->orWhere('area', 'like', '%'.$q.'%');
                });
            })
            ->orderByDesc('is_default')
            ->orderBy('name')
            ->get();

        return view('admin.inventory.warehouses', [
            'warehouses' => $warehouses,
            'search' => $q,
        ]);
    }

    public function create(): View
    {
        return view('admin.inventory.warehouse-form', [
            'warehouse' => new Warehouse(['type' => 'branch', 'is_active' => true, 'is_default' => false]),
            'managers' => $this->managers(),
            'divisions' => self::DIVISIONS,
            'types' => Warehouse::OWN_TYPES,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validated($request);
        $warehouse = Warehouse::query()->create($validated);

        if ($warehouse->is_default) {
            Warehouse::query()->where('id', '!=', $warehouse->id)->update(['is_default' => false]);
        }

        ActivityLog::log('inventory.warehouse.created', auth('admin')->id(), ['warehouse' => $warehouse->code]);

        return redirect()->route('admin.inventory.warehouses')->with('success', 'Warehouse '.$warehouse->name.' ('.$warehouse->code.') created.');
    }

    public function edit(Warehouse $warehouse): View|RedirectResponse
    {
        // Phase 19 — vendor hubs are managed from Branch & Hub Network (they carry a vendor link).
        if ($warehouse->isHub()) {
            return redirect()->route('admin.branches.edit', $warehouse);
        }

        return view('admin.inventory.warehouse-form', [
            'warehouse' => $warehouse,
            'managers' => $this->managers(),
            'divisions' => self::DIVISIONS,
            'types' => Warehouse::OWN_TYPES,
        ]);
    }

    public function update(Request $request, Warehouse $warehouse): RedirectResponse
    {
        if ($warehouse->isHub()) {
            return redirect()->route('admin.branches.edit', $warehouse)
                ->with('error', 'Vendor hubs are edited from Branches & Hubs — the hub keeps its vendor link there.');
        }

        $validated = $this->validated($request, $warehouse->id);

        if ($warehouse->is_default && ! $validated['is_default']) {
            // Keep exactly one default — move the flag to another warehouse first.
            return back()->withInput()->with('error', 'This is the default warehouse — make another warehouse the default before un-flagging it.');
        }

        $warehouse->update($validated);

        if ($warehouse->is_default) {
            Warehouse::query()->where('id', '!=', $warehouse->id)->update(['is_default' => false]);
        }

        ActivityLog::log('inventory.warehouse.updated', auth('admin')->id(), ['warehouse' => $warehouse->code]);

        return redirect()->route('admin.inventory.warehouses')->with('success', 'Warehouse '.$warehouse->name.' updated.');
    }

    public function toggle(Warehouse $warehouse): RedirectResponse
    {
        if ($warehouse->is_default && $warehouse->is_active) {
            return back()->with('error', 'The default warehouse cannot be deactivated — make another warehouse default first.');
        }

        $warehouse->update(['is_active' => ! $warehouse->is_active]);

        return back()->with('success', $warehouse->name.' is now '.($warehouse->is_active ? 'active' : 'inactive').'.');
    }

    public function makeDefault(Warehouse $warehouse): RedirectResponse
    {
        if (! $warehouse->is_active) {
            return back()->with('error', 'Activate '.$warehouse->name.' before making it the default warehouse.');
        }

        Warehouse::query()->where('id', '!=', $warehouse->id)->update(['is_default' => false]);
        $warehouse->update(['is_default' => true]);

        return back()->with('success', $warehouse->name.' is now the default warehouse.');
    }

    /** @return array<string, mixed> */
    private function validated(Request $request, ?int $ignoreId = null): array
    {
        $code = strtoupper(trim((string) $request->input('code')));
        $request->merge(['code' => $code]);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'code' => ['required', 'string', 'max:30', 'regex:/^[A-Z0-9][A-Z0-9\-_]*$/', Rule::unique('warehouses', 'code')->ignore($ignoreId)],
            'type' => ['required', 'string', Rule::in(array_keys(Warehouse::OWN_TYPES))],
            'division' => ['nullable', 'string', 'max:60'],
            'city' => ['nullable', 'string', 'max:80'],
            'area' => ['nullable', 'string', 'max:100'],
            'address' => ['nullable', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
            'manager_id' => ['nullable', 'integer', 'exists:users,id'],
            'is_default' => ['nullable', 'boolean'],
            'is_active' => ['nullable', 'boolean'],
            'note' => ['nullable', 'string', 'max:1000'],
        ], [
            'code.regex' => 'Code may contain capital letters, numbers, dashes and underscores only (e.g. WH-DHK-03).',
            'code.unique' => 'That warehouse code is already in use.',
        ]);

        $validated['is_default'] = $request->boolean('is_default');
        $validated['is_active'] = $request->boolean('is_active');

        return $validated;
    }

    /** Admin-role staff available as warehouse managers. */
    private function managers()
    {
        return User::query()
            ->whereHas('role', fn ($q) => $q->where('key', 'admin'))
            ->orderBy('name')
            ->get(['id', 'name', 'email']);
    }
}
