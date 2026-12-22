<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Phase 16 — Admin Staff (console users whose role has is_admin_role = 1).
 *
 * Guards: you cannot disable / delete your own account, you cannot change your own role,
 * and the last Super Admin (or last active Super Admin) can never be removed or disabled.
 */
class StaffController extends Controller
{
    public function index(Request $request): View
    {
        $q = trim((string) $request->query('q'));
        $roleId = (int) $request->query('role');
        $status = $request->query('status');
        $status = in_array($status, ['0', '1'], true) ? $status : '';

        $roles = $this->adminRoles();

        $query = User::query()
            ->whereHas('role', fn ($r) => $r->where('is_admin_role', true))
            ->with('role');

        if ($q !== '') {
            $query->where(function ($w) use ($q) {
                $w->where('name', 'like', '%'.$q.'%')
                    ->orWhere('email', 'like', '%'.$q.'%')
                    ->orWhere('phone', 'like', '%'.$q.'%');
            });
        }
        if ($roleId > 0 && $roles->contains('id', $roleId)) {
            $query->where('role_id', $roleId);
        }
        if ($status !== '') {
            $query->where('is_active', $status === '1');
        }

        $staff = $query->orderByDesc('is_active')->orderBy('name')->orderBy('id')
            ->paginate(15)->withQueryString();

        $base = fn () => User::query()->whereHas('role', fn ($r) => $r->where('is_admin_role', true));
        $stats = [
            'total' => $base()->count(),
            'active' => $base()->where('is_active', true)->count(),
            'inactive' => $base()->where('is_active', false)->count(),
            'roles' => $roles->count(),
        ];

        return view('admin.staff.index', [
            'staff' => $staff,
            'roles' => $roles,
            'q' => $q,
            'roleId' => $roleId,
            'status' => $status,
            'stats' => $stats,
        ]);
    }

    public function create(): View
    {
        return view('admin.staff.form', [
            'staffUser' => null,
            'roles' => $this->adminRoles(),
            'isSelf' => false,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:190', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:30'],
            'role_id' => ['required', 'integer', 'exists:roles,id'],
            'password_mode' => ['required', 'in:generate,own'],
            'password' => ['nullable', 'required_if:password_mode,own', 'string', 'min:8', 'confirmed'],
        ], [
            'email.unique' => 'That email address already belongs to another account (customer, vendor or staff).',
            'password.required_if' => 'Enter a password, or switch to “Generate a secure password”.',
            'password.confirmed' => 'The password confirmation does not match.',
            'password.min' => 'The password must be at least 8 characters.',
        ]);

        $role = $this->adminRoleOrFail((int) $data['role_id']);

        $generated = null;
        if ($data['password_mode'] === 'generate') {
            $generated = Str::password(12, symbols: false, spaces: false);
        }

        $isActive = $request->has('is_active') ? $request->boolean('is_active') : true;

        $user = User::query()->create([
            'name' => $data['name'],
            'email' => $data['email'],
            'phone' => ($data['phone'] ?? '') !== '' ? $data['phone'] : null,
            'password' => $generated ?? $data['password'],
            'role_id' => $role->id,
            'is_active' => $isActive,
            'email_verified_at' => now(),
        ]);

        ActivityLog::log('staff.created', auth('admin')->id(), [
            'staff_id' => $user->id,
            'email' => $user->email,
            'role' => $role->key,
            'password_generated' => $generated !== null,
        ], $request->ip());

        $redirect = redirect()->route('admin.staff.index')->with('success', $generated !== null
            ? 'Staff member '.$user->name.' created as '.$role->name.'. Copy the generated password below — it is shown only once.'
            : 'Staff member '.$user->name.' created as '.$role->name.' — they can sign in with the password you set.');

        if ($generated !== null) {
            $redirect->with('generated_password', [
                'name' => $user->name,
                'email' => $user->email,
                'password' => $generated,
            ]);
        }

        return $redirect;
    }

    public function edit(Request $request, User $staff): View
    {
        $this->ensureStaff($staff);

        return view('admin.staff.form', [
            'staffUser' => $staff,
            'roles' => $this->adminRoles(),
            'isSelf' => (int) $staff->id === (int) auth('admin')->id(),
        ]);
    }

    public function update(Request $request, User $staff): RedirectResponse
    {
        $this->ensureStaff($staff);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:190', 'unique:users,email,'.$staff->id],
            'phone' => ['nullable', 'string', 'max:30'],
            'role_id' => ['required', 'integer', 'exists:roles,id'],
            'password' => ['nullable', 'string', 'min:8', 'confirmed'],
        ], [
            'email.unique' => 'That email address already belongs to another account (customer, vendor or staff).',
            'password.confirmed' => 'The password confirmation does not match.',
            'password.min' => 'The password must be at least 8 characters.',
        ]);

        $role = $this->adminRoleOrFail((int) $data['role_id']);
        $isSelf = (int) $staff->id === (int) auth('admin')->id();

        if ($isSelf && (int) $staff->role_id !== (int) $role->id) {
            return back()->withInput()->with('error', 'You cannot change your own role — ask another Super Admin to do it.');
        }

        // Moving a Super Admin to another role must never remove the last Super Admin.
        if ($staff->role?->key === 'admin' && $role->key !== 'admin' && $this->isLastSuperAdmin($staff)) {
            return back()->withInput()->with('error', 'At least one Super Admin must remain — assign another Super Admin first.');
        }

        $isActive = $request->boolean('is_active');

        // Never let the last active Super Admin deactivate themselves via the edit form.
        if ($isSelf && ! $isActive) {
            return back()->withInput()->with('error', 'You cannot deactivate your own account.');
        }

        $staff->fill([
            'name' => $data['name'],
            'email' => $data['email'],
            'phone' => ($data['phone'] ?? '') !== '' ? $data['phone'] : null,
            'role_id' => $role->id,
            'is_active' => $isActive,
        ]);

        $passwordChanged = false;
        if (! empty($data['password'])) {
            $staff->password = $data['password'];
            $staff->remember_token = null;
            $passwordChanged = true;
        }
        $staff->save();

        ActivityLog::log('staff.updated', auth('admin')->id(), [
            'staff_id' => $staff->id,
            'email' => $staff->email,
            'role' => $role->key,
            'password_changed' => $passwordChanged,
        ], $request->ip());

        return redirect()->route('admin.staff.index')->with('success', 'Staff member '.$staff->name.' updated.'
            .($passwordChanged ? ' Their password was changed.' : ''));
    }

    /** Activate / deactivate a staff account. */
    public function toggle(Request $request, User $staff): RedirectResponse
    {
        $this->ensureStaff($staff);

        if ((int) $staff->id === (int) auth('admin')->id()) {
            return back()->with('error', 'You cannot disable your own account.');
        }

        if ($staff->is_active && $staff->role?->key === 'admin' && $this->isLastActiveSuperAdmin($staff)) {
            return back()->with('error', 'At least one active Super Admin is required — enable another Super Admin first.');
        }

        $staff->is_active = ! $staff->is_active;
        if (! $staff->is_active) {
            $staff->remember_token = null;
        }
        $staff->save();

        ActivityLog::log('staff.toggled', auth('admin')->id(), [
            'staff_id' => $staff->id,
            'email' => $staff->email,
            'active' => (bool) $staff->is_active,
        ], $request->ip());

        return back()->with('success', $staff->name.' has been '.($staff->is_active ? 'activated' : 'deactivated').'.');
    }

    /** Replace the password with a fresh random one (shown once). */
    public function resetPassword(Request $request, User $staff): RedirectResponse
    {
        $this->ensureStaff($staff);

        $plain = Str::password(12, symbols: false, spaces: false);
        $staff->password = $plain;
        $staff->remember_token = null;
        $staff->save();

        ActivityLog::log('staff.password_reset', auth('admin')->id(), [
            'staff_id' => $staff->id,
            'email' => $staff->email,
        ], $request->ip());

        return back()
            ->with('success', 'Password reset for '.$staff->name.'. Copy the new password below — it is shown only once.')
            ->with('generated_password', [
                'name' => $staff->name,
                'email' => $staff->email,
                'password' => $plain,
                'reset' => true,
            ]);
    }

    public function destroy(Request $request, User $staff): RedirectResponse
    {
        $this->ensureStaff($staff);

        if ((int) $staff->id === (int) auth('admin')->id()) {
            return back()->with('error', 'You cannot delete your own account.');
        }

        if ($staff->role?->key === 'admin' && $this->isLastSuperAdmin($staff)) {
            return back()->with('error', 'The last Super Admin cannot be deleted — assign another Super Admin first.');
        }

        $name = $staff->name;
        $email = $staff->email;
        $id = $staff->id;

        try {
            $staff->delete();
        } catch (\Illuminate\Database\QueryException $e) {
            return back()->with('error', $name.' has linked records (payments, payouts, posts or pages) and cannot be deleted — deactivate the account instead.');
        }

        ActivityLog::log('staff.deleted', auth('admin')->id(), [
            'staff_id' => $id,
            'email' => $email,
        ], $request->ip());

        return redirect()->route('admin.staff.index')->with('success', 'Staff member '.$name.' deleted.');
    }

    // ------------------------------------------------------------------ helpers

    /** @return \Illuminate\Database\Eloquent\Collection<int, Role> */
    private function adminRoles()
    {
        return Role::query()->where('is_admin_role', true)->orderBy('id')->get();
    }

    private function adminRoleOrFail(int $roleId): Role
    {
        $role = Role::query()->where('is_admin_role', true)->find($roleId);
        if (! $role) {
            throw ValidationException::withMessages(['role_id' => 'Choose an admin role (custom roles must have admin-console access enabled).']);
        }

        return $role;
    }

    private function ensureStaff(User $user): void
    {
        if (! $user->role?->is_admin_role) {
            abort(404);
        }
    }

    /** True when no other user holds the built-in Super Admin (admin) role. */
    private function isLastSuperAdmin(User $user): bool
    {
        $adminRoleId = Role::query()->where('key', 'admin')->value('id');

        return User::query()
            ->where('role_id', $adminRoleId)
            ->where('id', '!=', $user->id)
            ->count() === 0;
    }

    /** True when no other ACTIVE user holds the built-in Super Admin (admin) role. */
    private function isLastActiveSuperAdmin(User $user): bool
    {
        $adminRoleId = Role::query()->where('key', 'admin')->value('id');

        return User::query()
            ->where('role_id', $adminRoleId)
            ->where('is_active', true)
            ->where('id', '!=', $user->id)
            ->count() === 0;
    }
}
