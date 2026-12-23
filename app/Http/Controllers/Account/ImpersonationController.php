<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Phase 22A — ends "Login as customer" impersonation and returns the admin to the
 * customer's profile in the admin console. The admin guard session is never touched.
 */
class ImpersonationController extends Controller
{
    public function stop(Request $request): RedirectResponse
    {
        $adminId = $request->session()->get('impersonator_admin_id');
        $customerId = $request->session()->get('impersonator_customer_id');

        if (! $adminId) {
            return redirect()->route('account.dashboard');
        }

        // log the customer guard out only — do NOT invalidate the session (that would drop the admin login too)
        auth('web')->logout();
        $request->session()->forget(['impersonator_admin_id', 'impersonator_customer_id']);
        $request->session()->regenerateToken();

        // make sure the admin guard is still signed in (it normally is — separate guard key)
        if (! auth('admin')->check()) {
            $admin = User::query()->find($adminId);
            if ($admin && $admin->role?->is_admin_role && $admin->is_active) {
                auth('admin')->login($admin);
            } else {
                return redirect()->route('admin.login')->withErrors(['email' => 'Admin session expired — please sign in again.']);
            }
        }

        ActivityLog::log('customers.impersonation.stopped', (int) $adminId, [
            'customer_id' => $customerId ? (int) $customerId : null,
        ], $request->ip());

        if ($customerId && ($customer = User::query()->find($customerId))) {
            return redirect()->route('admin.customers.show', $customer)
                ->with('success', 'Back in the admin console — you are no longer signed in as '.$customer->name.'.');
        }

        return redirect()->route('admin.customers')->with('success', 'Back in the admin console.');
    }
}
