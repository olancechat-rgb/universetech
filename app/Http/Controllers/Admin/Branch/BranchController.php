<?php

namespace App\Http\Controllers\Admin\Branch;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\User;
use App\Models\Vendor;
use App\Models\Warehouse;
use App\Services\Branch\BranchReportService;
use App\Support\Clock;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Admin → Branch & Hub Network → Branches & Hubs Directory (Phase 19).
 *
 * One directory for every stock location: company branches / showrooms / central warehouse
 * and the vendor hubs (warehouse rows of type hub bound to one vendor, vendor_id set).
 */
class BranchController extends Controller
{
    public const DIVISIONS = ['Dhaka', 'Chattogram', 'Sylhet', 'Khulna', 'Rajshahi', 'Barishal', 'Rangpur', 'Mymensingh'];

    public function __construct(private readonly BranchReportService $reports)
    {
    }

    public function index(Request $request): View
    {
        $q = trim((string) $request->query('q'));
        $type = (string) $request->query('type');
        if (! array_key_exists($type, Warehouse::TYPES)) {
            $type = '';
        }
        $status = (string) $request->query('status');
        if (! in_array($status, ['active', 'inactive'], true)) {
            $status = '';
        }

        $warehouses = Warehouse::query()
            ->with(['manager:id,name', 'vendor:id,shop_name,status'])
            ->when($q !== '', function ($w) use ($q) {
                $w->where(function ($x) use ($q) {
                    $x->where('name', 'like', '%'.$q.'%')->orWhere('code', 'like', '%'.$q.'%')
                        ->orWhere('city', 'like', '%'.$q.'%')->orWhere('area', 'like', '%'.$q.'%');
                });
            })
            ->when($type !== '', fn ($w) => $w->where('type', $type))
            ->when($status === 'active', fn ($w) => $w->where('is_active', true))
            ->when($status === 'inactive', fn ($w) => $w->where('is_active', false))
            ->orderByRaw("CASE WHEN type = 'hub' THEN 1 ELSE 0 END")
            ->orderByDesc('is_default')
            ->orderBy('name')
            ->get();

        $stock = $this->reports->stockByWarehouse();

        [$from, $to] = $this->reports->range(Clock::now()->startOfMonth()->format('Y-m-d'), Clock::now()->format('Y-m-d'));
        $sales = $this->reports->summary($from, $to);
        $salesRows = $sales['rows'];

        $counts = [
            'total' => Warehouse::query()->count(),
            'own' => Warehouse::query()->where('type', '!=', 'hub')->count(),
            'hub' => Warehouse::query()->where('type', 'hub')->count(),
            'active' => Warehouse::query()->where('is_active', true)->count(),
        ];

        return view('admin.branches.index', [
            'warehouses' => $warehouses,
            'stock' => $stock,
            'salesRows' => $salesRows,
            'salesTotals' => $sales['totals'],
            'salesFrom' => $from,
            'salesTo' => $to,
            'counts' => $counts,
            'search' => $q,
            'type' => $type,
            'status' => $status,
        ]);
    }

    public function create(): View
    {
        return view('admin.branches.form', [
            'warehouse' => new Warehouse(['type' => 'branch', 'is_active' => true, 'is_default' => false]),
            'vendors' => Vendor::query()->orderBy('shop_name')->get(['id', 'shop_name', 'status', 'city', 'area']),
            'managers' => $this->managers(),
            'divisions' => self::DIVISIONS,
            'types' => Warehouse::TYPES,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $warehouse = Warehouse::query()->create($this->validated($request));

        if ($warehouse->is_default) {
            Warehouse::query()->where('id', '!=', $warehouse->id)->update(['is_default' => false]);
        }

        ActivityLog::log('branch.created', auth('admin')->id(), ['branch' => $warehouse->code, 'type' => $warehouse->type]);

        return redirect()->route('admin.branches.index')
            ->with('success', ($warehouse->isHub() ? 'Hub ' : 'Branch ').$warehouse->name.' ('.$warehouse->code.') created.');
    }

    public function edit(Warehouse $warehouse): View
    {
        return view('admin.branches.form', [
            'warehouse' => $warehouse,
            'vendors' => Vendor::query()->orderBy('shop_name')->get(['id', 'shop_name', 'status', 'city', 'area']),
            'managers' => $this->managers(),
            'divisions' => self::DIVISIONS,
            'types' => Warehouse::TYPES,
        ]);
    }

    public function update(Request $request, Warehouse $warehouse): RedirectResponse
    {
        // A hub can never lose its vendor link (stock ledger + mirror depend on it).
        if ($warehouse->isHub()) {
            $request->merge(['type' => 'hub', 'vendor_id' => $warehouse->vendor_id]);
        }

        $validated = $this->validated($request, $warehouse);

        if ($warehouse->is_default && ! $validated['is_default']) {
            return back()->withInput()->with('error', 'This is the default warehouse — make another branch the default before un-flagging it.');
        }

        $warehouse->update($validated);

        if ($warehouse->is_default) {
            Warehouse::query()->where('id', '!=', $warehouse->id)->update(['is_default' => false]);
        }

        ActivityLog::log('branch.updated', auth('admin')->id(), ['branch' => $warehouse->code, 'type' => $warehouse->type]);

        return redirect()->route('admin.branches.index')->with('success', $warehouse->name.' updated.');
    }

    public function toggle(Warehouse $warehouse): RedirectResponse
    {
        if ($warehouse->is_default && $warehouse->is_active) {
            return back()->with('error', 'The default warehouse cannot be deactivated — make another warehouse default first.');
        }

        $warehouse->update(['is_active' => ! $warehouse->is_active]);

        ActivityLog::log('branch.toggled', auth('admin')->id(), ['branch' => $warehouse->code, 'active' => $warehouse->is_active]);

        return back()->with('success', $warehouse->name.' is now '.($warehouse->is_active ? 'active' : 'inactive').'.');
    }

    /** @return array<string, mixed> */
    private function validated(Request $request, ?Warehouse $existing = null): array
    {
        $code = strtoupper(trim((string) $request->input('code')));
        $request->merge(['code' => $code]);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'code' => ['required', 'string', 'max:30', 'regex:/^[A-Z0-9][A-Z0-9\-_]*$/', Rule::unique('warehouses', 'code')->ignore($existing?->id)],
            'type' => ['required', 'string', Rule::in(array_keys(Warehouse::TYPES))],
            'vendor_id' => ['nullable', 'integer', 'exists:vendors,id'],
            'division' => ['nullable', 'string', 'max:60'],
            'city' => ['nullable', 'string', 'max:80'],
            'area' => ['nullable', 'string', 'max:100'],
            'address' => ['nullable', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
            'is_default' => ['nullable', 'boolean'],
            'is_active' => ['nullable', 'boolean'],
            'note' => ['nullable', 'string', 'max:1000'],
        ], [
            'code.regex' => 'Code may contain capital letters, numbers, dashes and underscores only (e.g. WH-CTG-01, HUB-005).',
            'code.unique' => 'That branch code is already in use.',
            'type.in' => 'Pick a valid location type.',
        ]);

        $validated['is_default'] = $request->boolean('is_default');
        $validated['is_active'] = $request->boolean('is_active');

        if ($validated['type'] === 'hub') {
            $vendorId = (int) ($validated['vendor_id'] ?? 0);
            if ($vendorId <= 0) {
                throw ValidationException::withMessages(['vendor_id' => 'Pick the vendor this hub belongs to.']);
            }

            $taken = Warehouse::query()->where('type', 'hub')->where('vendor_id', $vendorId)
                ->when($existing, fn ($q) => $q->where('id', '!=', $existing->id))
                ->exists();
            if ($taken) {
                throw ValidationException::withMessages(['vendor_id' => 'That vendor already has a hub warehouse — one hub per vendor.']);
            }

            $vendor = Vendor::query()->find($vendorId);
            $validated['vendor_id'] = $vendorId;
            $validated['manager_id'] = $vendor?->user_id; // hub manager = the vendor owner
            $validated['is_default'] = false;             // a hub is never the default company warehouse
        } else {
            $validated['vendor_id'] = null;
            $managerId = $request->input('manager_id');
            $managerId = $managerId !== null && $managerId !== '' ? (int) $managerId : null;
            if ($managerId && ! User::query()->whereKey($managerId)->exists()) {
                throw ValidationException::withMessages(['manager_id' => 'Pick a valid manager.']);
            }
            $validated['manager_id'] = $managerId;
        }

        return $validated;
    }

    /** Admin-role staff available as branch managers. */
    private function managers()
    {
        return User::query()
            ->whereHas('role', fn ($q) => $q->where('key', 'admin'))
            ->orderBy('name')
            ->get(['id', 'name', 'email']);
    }
}
