<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Checks a guard is authenticated AND the user has the expected role.
 *
 * Usage: ->middleware('role:web,customer') | 'role:vendor,vendor' | 'role:admin,admin'
 * Not authenticated -> login page of that guard; wrong role -> role warning + logout.
 */
class EnsureGuardRole
{
    private const LOGIN_ROUTES = [
        'web' => 'login',
        'vendor' => 'vendor.login',
        'admin' => 'admin.login',
    ];

    public function handle(Request $request, Closure $next, string $guard, string $role): Response
    {
        $auth = auth($guard);

        if (! $auth->check()) {
            return redirect()->guest(route(self::LOGIN_ROUTES[$guard] ?? 'login'));
        }

        $user = $auth->user();

        if ($user->role?->key !== $role) {
            $auth->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route(self::LOGIN_ROUTES[$guard] ?? 'login')
                ->with('error', 'This account is not allowed to access that area.');
        }

        if (! $user->is_active) {
            $auth->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route(self::LOGIN_ROUTES[$guard] ?? 'login')
                ->with('error', 'Your account is suspended. Contact support.');
        }

        return $next($request);
    }
}
