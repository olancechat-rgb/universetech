<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Role;
use App\Models\User;
use App\Services\CartService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class CustomerAuthController extends Controller
{
    public function showLogin(): View
    {
        return view('auth.login');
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

        if ($user->role?->key !== 'customer') {
            return back()->withErrors(['email' => 'This email is not a customer account.'])
                ->withInput($request->only('email'));
        }

        if (! $user->is_active) {
            return back()->withErrors(['email' => 'Your account is suspended. Contact hotline 16793.']);
        }

        $user->forceFill(['last_login_at' => now()])->save();

        auth('web')->login($user, $request->boolean('remember'));

        // Carry the guest cart into the account
        app(CartService::class)->mergeGuestCart($request, $user->id);

        return redirect()->intended(route('account.dashboard'));
    }

    public function showRegister(): View
    {
        return view('auth.register');
    }

    public function register(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:150', 'unique:users,email'],
            'phone' => ['required', 'string', 'max:30'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $customerRole = Role::query()->where('key', 'customer')->firstOrFail();

        $user = User::query()->create([
            'name' => $data['name'],
            'email' => $data['email'],
            'phone' => $data['phone'],
            'password' => Hash::make($data['password']),
            'role_id' => $customerRole->id,
            'email_verified_at' => now(),
        ]);

        $user->forceFill(['last_login_at' => now()])->save();

        auth('web')->login($user);

        // Carry the guest cart into the new account
        app(CartService::class)->mergeGuestCart($request, $user->id);

        // Phase 22C — welcome SMS + email through the Mail & SMS centre.
        try {
            app(\App\Services\Messaging\NotificationService::class)->welcome($user);
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('Welcome notification failed: '.$e->getMessage());
        }

        return redirect()->route('account.dashboard')
            ->with('success', 'Welcome to Universe Tech, '.$user->name.'! Your account is ready.');
    }

    public function logout(Request $request): RedirectResponse
    {
        auth('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home')->with('success', 'You have been signed out.');
    }
}
