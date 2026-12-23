<?php

namespace App\Http\Controllers\Vendor;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\User;
use App\Models\Vendor;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Phase 24 — ends "Login as merchant" impersonation and returns the admin to the
 * merchant's profile in the admin console. The admin guard session is never touched.
 */
class ImpersonationController extends Controller
{
    public function stop(Request $request): RedirectResponse
    {
        $adminId = $request->session()->get('impersonator_admin_id');
        $vendorId = $request->session()->get('impersonator_vendor_id');

        if (! $adminId) {
            return redirect()->route('vendor.dashboard');
        }

        // log the vendor guard out only — do NOT invalidate the session (that would drop the admin login too)
        auth('vendor')->logout();
        $request->session()->forget(['impersonator_admin_id', 'impersonator_vendor_id']);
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

        ActivityLog::log('merchants.impersonation.stopped', (int) $adminId, [
            'vendor_id' => $vendorId ? (int) $vendorId : null,
        ], $request->ip());

        if ($vendorId && ($vendor = Vendor::query()->find($vendorId))) {
            return redirect()->route('admin.merchants.show', $vendor)
                ->with('success', 'Back in the admin console — you are no longer signed in as '.$vendor->shop_name.'.');
        }

        return redirect()->route('admin.merchants')->with('success', 'Back in the admin console.');
    }
}
