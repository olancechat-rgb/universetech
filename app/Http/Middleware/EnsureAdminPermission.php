<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Permission gate for the admin console.
 * Usage: ->middleware('admin.can:orders.manage')
 */
class EnsureAdminPermission
{
    public function handle(Request $request, Closure $next, string $permission): Response
    {
        $role = auth('admin')->user()?->role;

        if (! $role || ! $role->hasPermission($permission)) {
            abort(403, 'You do not have the "'.$permission.'" permission.');
        }

        return $next($request);
    }
}
