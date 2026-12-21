<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\User;
use App\Services\Auth\TwoFactorService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TwoFactorController extends Controller
{
    public function __construct(private readonly TwoFactorService $twoFactor)
    {
    }

    /** Step after password: setup (first enrollment) or challenge (every later login). */
    public function show(Request $request): View
    {
        $user = $this->pendingUser($request);
        if (! $user) {
            return view('auth.two-factor-expired');
        }

        if ($this->twoFactor->needsSetup($user)) {
            $secret = $this->twoFactor->startSetup($user);

            return view('auth.two-factor-setup', [
                'user' => $user,
                'secret' => $secret,
                'otpauth' => $this->twoFactor->otpauthUri($user, $secret),
            ]);
        }

        return view('auth.two-factor-challenge', ['user' => $user]);
    }

    /** First enrollment: verify the authenticator code, hand out recovery codes. */
    public function confirm(Request $request): RedirectResponse
    {
        $user = $this->pendingUser($request);
        if (! $user) {
            return redirect()->route('admin.login')->withErrors(['email' => 'Session expired — please sign in again.']);
        }

        $validated = $request->validate(['code' => ['required', 'digits:6']], [
            'code.required' => 'Enter the 6-digit code from your authenticator app.',
            'code.digits' => 'The code must be exactly 6 digits.',
        ]);

        $codes = $this->twoFactor->confirm($user, $validated['code']);
        if ($codes === []) {
            ActivityLog::log('admin.2fa.confirm_failed', $user->id, [], $request->ip());

            return back()->withErrors(['code' => 'That code did not match. Check your app time and try again.']);
        }

        ActivityLog::log('admin.2fa.confirmed', $user->id, [], $request->ip());
        $this->finishLogin($request, $user);

        return redirect()->to(session()->pull('admin_2fa_intended', route('admin.dashboard')))
            ->with('two_factor_recovery_codes', $codes);
    }

    /** Every later login: TOTP or recovery code. */
    public function verify(Request $request): RedirectResponse
    {
        $user = $this->pendingUser($request);
        if (! $user) {
            return redirect()->route('admin.login')->withErrors(['email' => 'Session expired — please sign in again.']);
        }

        $validated = $request->validate(['code' => ['required', 'string', 'max:12']]);

        if (! $this->twoFactor->challenge($user, $validated['code'])) {
            ActivityLog::log('admin.2fa.challenge_failed', $user->id, [], $request->ip());

            return back()->withErrors(['code' => 'Invalid code — try the current one, or use a recovery code.']);
        }

        ActivityLog::log('admin.2fa.challenge_passed', $user->id, [], $request->ip());
        $this->finishLogin($request, $user);

        return redirect()->to(session()->pull('admin_2fa_intended', route('admin.dashboard')));
    }

    /** Abort the pending login. */
    public function cancel(Request $request): RedirectResponse
    {
        $request->session()->forget(['admin_2fa_user', 'admin_2fa_remember', 'admin_2fa_intended']);

        return redirect()->route('admin.login');
    }

    private function pendingUser(Request $request): ?User
    {
        $id = $request->session()->get('admin_2fa_user');
        if (! $id) {
            return null;
        }
        $user = User::query()->find($id);
        if (! $user || $user->role?->key !== 'admin' || ! $user->is_active) {
            return null;
        }

        return $user;
    }

    private function finishLogin(Request $request, User $user): void
    {
        auth('admin')->login($user, (bool) $request->session()->pull('admin_2fa_remember', false));
        $request->session()->forget('admin_2fa_user');
        ActivityLog::log('admin.login.success', $user->id, [], $request->ip());
    }
}
