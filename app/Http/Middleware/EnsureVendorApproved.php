<?php

namespace App\Http\Middleware;

use App\Models\Vendor;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Vendors must be approved before using the vendor console;
 * pending / rejected / suspended owners land on the verification screen.
 */
class EnsureVendorApproved
{
    public function handle(Request $request, Closure $next): Response
    {
        $vendor = auth('vendor')->user()?->vendor;

        if (! $vendor || $vendor->status === Vendor::STATUS_APPROVED) {
            return $next($request);
        }

        if (! $request->routeIs('vendor.verification') && ! $request->routeIs('vendor.logout')) {
            return redirect()->route('vendor.verification');
        }

        return $next($request);
    }
}
