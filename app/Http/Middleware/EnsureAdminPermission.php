<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Permission gate for the admin console.
 *
 * Usage: ->middleware('admin.can:orders.manage')
 * Any-of: ->middleware('admin.can:staff.view,staff.manage') — passes when the role holds at least one.
 */
class EnsureAdminPermission
{
    public function handle(Request $request, Closure $next, string ...$permissions): Response
    {
        $role = auth('admin')->user()?->role;

        foreach ($permissions as $permission) {
            if ($role && $role->hasPermission($permission)) {
                return $next($request);
            }
        }

        $label = implode('" or "', $permissions);
        abort(403, 'You do not have the "'.$label.'" permission.');
    }
}
