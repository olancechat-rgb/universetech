<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\User;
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

        if (! $user->role?->is_admin_role) {
            ActivityLog::log('admin.login.role_mismatch', $user->id, [], $request->ip());

            return back()->withErrors(['email' => 'This account has no admin access.'])
                ->withInput($request->only('email'));
        }

        if (! $user->is_active) {
            return back()->withErrors(['email' => 'This admin account is disabled.']);
        }

        // OTP gate: every admin confirms a one-time code (email, SMS or
        // authenticator — any one) before entering the console.
        $request->session()->put([
            'admin_2fa_user' => $user->id,
            'admin_2fa_remember' => $request->boolean('remember'),
            'admin_2fa_intended' => session()->pull('url.intended', route('admin.dashboard')),
        ]);

        return redirect()->route('admin.two-factor');
    }

    public function logout(Request $request): RedirectResponse
    {
        auth('admin')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('admin.login');
    }
}
