<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\OtpCode;
use App\Models\User;
use App\Services\Auth\OtpService;
use App\Services\Auth\TwoFactorService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TwoFactorController extends Controller
{
    public function __construct(
        private readonly TwoFactorService $twoFactor,
        private readonly OtpService $otp,
    ) {
    }

    /**
     * Step after password: the OTP gate.
     * Offers email OTP, mobile SMS OTP and Google Authenticator — any one works.
     * Every code is delivered for real (email/SMS) and is never shown on screen.
     */
    public function show(Request $request): View
    {
        $user = $this->pendingUser($request);
        if (! $user) {
            return view('auth.two-factor-expired');
        }

        // keep a pending (unconfirmed) authenticator secret available without
        // regenerating it on every render
        $enrollmentSecret = null;
        if (! $this->twoFactor->isEnrolled($user)) {
            $enrollmentSecret = $this->twoFactor->secret($user) ?? $this->twoFactor->startSetup($user);
        }

        return view('auth.two-factor-challenge', [
            'user' => $user,
            'totpEnrolled' => $this->twoFactor->isEnrolled($user),
            'enrollmentSecret' => $enrollmentSecret,
            'enrollmentOtpauth' => $enrollmentSecret ? $this->twoFactor->otpauthUri($user, $enrollmentSecret) : null,
            'hasPhone' => (bool) $user->phone,
        ]);
    }

    /** Send a fresh one-time code over email or SMS. */
    public function send(Request $request): RedirectResponse
    {
        $user = $this->pendingUser($request);
        if (! $user) {
            return redirect()->route('admin.login')->withErrors(['email' => 'Session expired — please sign in again.']);
        }

        $channel = $request->input('channel');
        if (! in_array($channel, [OtpCode::CHANNEL_EMAIL, OtpCode::CHANNEL_SMS], true)) {
            return back()->withErrors(['otp' => 'Unknown verification channel.']);
        }

        $result = $this->otp->issue($user, $channel);

        ActivityLog::log('admin.otp.sent', $user->id, ['channel' => $channel, 'ok' => $result['ok']], $request->ip());

        if (! $result['ok']) {
            return back()->withErrors(['otp' => $result['message']]);
        }

        return back()->with('status', $result['message']);
    }

    /** First authenticator enrollment: verify the app code, hand out recovery codes. */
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

    /** Verify the login OTP: authenticator code, email/SMS code, or a recovery code. */
    public function verify(Request $request): RedirectResponse
    {
        $user = $this->pendingUser($request);
        if (! $user) {
            return redirect()->route('admin.login')->withErrors(['email' => 'Session expired — please sign in again.']);
        }

        $validated = $request->validate(['code' => ['required', 'string', 'max:12']]);

        if ($this->twoFactor->isEnrolled($user) && $this->twoFactor->challenge($user, $validated['code'])) {
            ActivityLog::log('admin.2fa.challenge_passed', $user->id, [], $request->ip());
            $this->finishLogin($request, $user);

            return redirect()->to(session()->pull('admin_2fa_intended', route('admin.dashboard')));
        }

        if ($this->otp->verify($user, $validated['code'])) {
            ActivityLog::log('admin.otp.passed', $user->id, [], $request->ip());
            $this->finishLogin($request, $user);

            return redirect()->to(session()->pull('admin_2fa_intended', route('admin.dashboard')));
        }

        ActivityLog::log('admin.otp.failed', $user->id, [], $request->ip());

        return back()->withErrors(['code' => 'That code is not valid — codes expire in '.OtpService::TTL_MINUTES.' minutes. Request a new one or try another method.']);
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
        if (! $user || ! $user->role?->is_admin_role || ! $user->is_active) {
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
