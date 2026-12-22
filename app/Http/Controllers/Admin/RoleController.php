<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Phase 16 — Admin Roles & Permissions.
 *
 * Only roles with is_admin_role = 1 are managed here. The built-in Super Admin role
 * (key = 'admin') is a system role: its permissions are always the full catalog and it
 * can be neither edited nor deleted. Custom roles are editable and deletable while unused.
 */
class RoleController extends Controller
{
    /** Human labels for the permission groups shown on the role form / index. */
    public const GROUP_LABELS = [
        'catalog' => 'Catalog',
        'sales' => 'Orders & Payments',
        'vendors' => 'Vendors & Payouts',
        'people' => 'Customers',
        'marketing' => 'Content & Marketing',
        'reports' => 'Reports',
        'system' => 'System & Staff',
        'inventory' => 'Inventory',
        'pos' => 'POS',
        'accounts' => 'Accounts',
        'hr' => 'HR',
        'general' => 'General',
    ];

    public function index(): View
    {
        $roles = Role::query()
            ->where('is_admin_role', true)
            ->with(['permissions' => fn ($q) => $q->orderBy('group')->orderBy('id')])
            ->withCount(['permissions', 'users'])
            ->orderBy('id')
            ->get();

        $permissions = Permission::query()->orderBy('group')->orderBy('id')->get();
        $groupCounts = $permissions->groupBy('group')->map->count();

        $stats = [
            'roles' => $roles->count(),
            'custom' => $roles->where('key', '!=', 'admin')->count(),
            'staff' => User::query()->whereHas('role', fn ($r) => $r->where('is_admin_role', true))->count(),
            'permissions' => $permissions->count(),
        ];

        return view('admin.roles.index', [
            'roles' => $roles,
            'permissions' => $permissions,
            'groupCounts' => $groupCounts,
            'stats' => $stats,
        ]);
    }

    public function create(): View
    {
        return view('admin.roles.form', [
            'role' => null,
            'groups' => $this->groupedPermissions(),
            'selected' => [],
            'readonly' => false,
            'isSystem' => false,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'key' => ['required', 'string', 'max:40', 'regex:/^[a-z][a-z0-9_]*$/', 'unique:roles,key'],
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['integer', 'exists:permissions,id'],
        ], [
            'key.regex' => 'The key may only contain lowercase letters, numbers and underscores, and must start with a letter (e.g. order_manager).',
            'key.unique' => 'That role key is already taken.',
        ]);

        $role = Role::query()->create([
            'name' => $data['name'],
            'key' => $data['key'],
            'is_admin_role' => true,
        ]);

        $permissionIds = array_values(array_unique(array_map('intval', $data['permissions'] ?? [])));
        $role->permissions()->sync($permissionIds);

        ActivityLog::log('role.created', auth('admin')->id(), [
            'role_id' => $role->id,
            'key' => $role->key,
            'name' => $role->name,
            'permissions' => count($permissionIds),
        ], $request->ip());

        return redirect()->route('admin.roles.index')
            ->with('success', 'Role “'.$role->name.'” created with '.count($permissionIds).' '.\Illuminate\Support\Str::plural('permission', count($permissionIds)).'.');
    }

    public function edit(Role $role): View
    {
        $this->ensureAdminRole($role);

        $manage = (bool) auth('admin')->user()?->role?->hasPermission('staff.manage');

        return view('admin.roles.form', [
            'role' => $role,
            'groups' => $this->groupedPermissions(),
            'selected' => $role->permissions()->pluck('permissions.id')->map(fn ($id) => (int) $id)->all(),
            // System role: always read-only. Custom roles: read-only unless the viewer holds staff.manage.
            'readonly' => $role->isSystem() || ! $manage,
            'isSystem' => $role->isSystem(),
        ]);
    }

    public function update(Request $request, Role $role): RedirectResponse
    {
        $this->ensureAdminRole($role);

        if ($role->isSystem()) {
            return redirect()->route('admin.roles.index')
                ->with('error', 'The Super Admin role is a system role — it always holds every permission and cannot be modified.');
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'key' => ['required', 'string', 'max:40', 'regex:/^[a-z][a-z0-9_]*$/', Rule::unique('roles', 'key')->ignore($role->id)],
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['integer', 'exists:permissions,id'],
        ], [
            'key.regex' => 'The key may only contain lowercase letters, numbers and underscores, and must start with a letter (e.g. order_manager).',
            'key.unique' => 'That role key is already taken.',
        ]);

        $role->fill(['name' => $data['name'], 'key' => $data['key']])->save();

        $permissionIds = array_values(array_unique(array_map('intval', $data['permissions'] ?? [])));
        $role->permissions()->sync($permissionIds);

        ActivityLog::log('role.updated', auth('admin')->id(), [
            'role_id' => $role->id,
            'key' => $role->key,
            'name' => $role->name,
            'permissions' => count($permissionIds),
        ], $request->ip());

        return redirect()->route('admin.roles.index')
            ->with('success', 'Role “'.$role->name.'” updated — '.count($permissionIds).' '.\Illuminate\Support\Str::plural('permission', count($permissionIds)).' assigned.');
    }

    public function destroy(Request $request, Role $role): RedirectResponse
    {
        $this->ensureAdminRole($role);

        if ($role->isSystem()) {
            return back()->with('error', 'The Super Admin role is a system role and cannot be deleted.');
        }

        $inUse = $role->users()->count();
        if ($inUse > 0) {
            return back()->with('error', 'Role “'.$role->name.'” is assigned to '.$inUse.' '.\Illuminate\Support\Str::plural('staff member', $inUse).' — move them to another role before deleting it.');
        }

        $name = $role->name;
        $key = $role->key;
        $id = $role->id;

        $role->permissions()->detach();
        $role->delete();

        ActivityLog::log('role.deleted', auth('admin')->id(), [
            'role_id' => $id,
            'key' => $key,
            'name' => $name,
        ], $request->ip());

        return redirect()->route('admin.roles.index')->with('success', 'Role “'.$name.'” deleted.');
    }

    // ------------------------------------------------------------------ helpers

    private function ensureAdminRole(Role $role): void
    {
        if (! $role->is_admin_role) {
            abort(404);
        }
    }

    /**
     * Permissions grouped by their `group` column, each wrapped with a display label.
     *
     * @return array<string, array{label: string, permissions: \Illuminate\Database\Eloquent\Collection<int, Permission>}>
     */
    private function groupedPermissions(): array
    {
        $grouped = Permission::query()->orderBy('group')->orderBy('id')->get()->groupBy('group');
        $out = [];
        foreach ($grouped as $group => $permissions) {
            $out[$group] = [
                'label' => self::GROUP_LABELS[$group] ?? ucfirst((string) $group),
                'permissions' => $permissions,
            ];
        }

        return $out;
    }
}
