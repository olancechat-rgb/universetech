<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\User;
use App\Services\Auth\TwoFactorService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class AdminAuthController extends Controller
{
    public function showLogin(): View
    {
        return view('auth.admin-login');
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $user = User::query()->where('email', $credentials['email'])->first();

        if (! $user || ! Hash::check($credentials['password'], $user->password)) {
            return back()->withErrors(['email' => 'These credentials do not match our records.'])
                ->withInput($request->only('email'));
        }

        if ($user->role?->key !== 'admin') {
            ActivityLog::log('admin.login.role_mismatch', $user->id, [], $request->ip());

            return back()->withErrors(['email' => 'This account has no admin access.'])
                ->withInput($request->only('email'));
        }

        if (! $user->is_active) {
            return back()->withErrors(['email' => 'This admin account is disabled.']);
        }

        // Two-factor gate: every admin must have TOTP confirmed before entering.
        $twoFactor = app(TwoFactorService::class);
        if ($twoFactor->needsSetup($user)) {
            $request->session()->put([
                'admin_2fa_user' => $user->id,
                'admin_2fa_remember' => $request->boolean('remember'),
                'admin_2fa_intended' => session()->pull('url.intended', route('admin.dashboard')),
            ]);

            return redirect()->route('admin.two-factor');
        }

        if ($twoFactor->isEnrolled($user)) {
            $request->session()->put([
                'admin_2fa_user' => $user->id,
                'admin_2fa_remember' => $request->boolean('remember'),
                'admin_2fa_intended' => session()->pull('url.intended', route('admin.dashboard')),
            ]);

            return redirect()->route('admin.two-factor');
        }

        auth('admin')->login($user, $request->boolean('remember'));

        ActivityLog::log('admin.login.success', $user->id, [], $request->ip());

        return redirect()->intended(route('admin.dashboard'));
    }

    public function logout(Request $request): RedirectResponse
    {
        auth('admin')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('admin.login');
    }
}
