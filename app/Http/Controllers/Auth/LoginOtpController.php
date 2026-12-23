<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\OtpCode;
use App\Models\User;
use App\Services\Auth\OtpService;
use App\Services\CartService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Phase 26 — email OTP gate for customer and vendor sign-in.
 *
 * After a correct password the visitor is NOT signed in yet: a 6-digit code is
 * emailed to the account address and has to be entered on /login/verify
 * (customers) or /vendor/login/verify (vendors) before the session starts.
 * Codes are never displayed on screen — only the inbox receives them.
 */
class LoginOtpController extends Controller
{
    private const SESSION_KEY = 'login_otp';

    public function __construct(private readonly OtpService $otp)
    {
    }

    /**
     * Step 1 — called by the sign-in controllers once the password checks pass:
     * remember who is about to sign in and email them a fresh 6-digit code.
     */
    public function begin(Request $request, User $user, string $guard, bool $remember, string $intended): RedirectResponse
    {
        $request->session()->put(self::SESSION_KEY, [
            'guard' => $guard,
            'user_id' => $user->id,
            'email' => $user->email,
            'remember' => $remember,
            'intended' => $intended,
        ]);

        $result = $this->otp->issue($user, OtpCode::CHANNEL_EMAIL);
        $route = $guard === 'vendor' ? 'vendor.login.otp.show' : 'login.otp.show';

        if (! $result['ok']) {
            return redirect()->route($route)->withErrors(['otp' => $result['message']]);
        }

        return redirect()->route($route)->with('status', $result['message']);
    }

    /** Verification screen — enter the code that was emailed. */
    public function show(Request $request, string $guard = 'web'): View|RedirectResponse
    {
        $pending = $this->pending($request, $guard);
        if (! $pending) {
            return $this->expired($request, $guard);
        }

        $vendor = $guard === 'vendor';

        return view('auth.login-otp', [
            'guard' => $guard,
            'maskedEmail' => $this->maskEmail($pending['email']),
            'verifyUrl' => route($vendor ? 'vendor.login.otp.verify' : 'login.otp.verify'),
            'sendUrl' => route($vendor ? 'vendor.login.otp.send' : 'login.otp.send'),
            'cancelUrl' => route($vendor ? 'vendor.login.otp.cancel' : 'login.otp.cancel'),
            'loginUrl' => route($vendor ? 'vendor.login' : 'login'),
        ]);
    }

    /** Resend a fresh code to the same inbox. */
    public function send(Request $request, string $guard = 'web'): RedirectResponse
    {
        $pending = $this->pending($request, $guard);
        if (! $pending) {
            return $this->expired($request, $guard);
        }

        $result = $this->otp->issue($pending['user'], OtpCode::CHANNEL_EMAIL);
        if (! $result['ok']) {
            return back()->withErrors(['otp' => $result['message']]);
        }

        return back()->with('status', $result['message']);
    }

    /** Check the code and complete the sign-in. */
    public function verify(Request $request, string $guard = 'web'): RedirectResponse
    {
        $pending = $this->pending($request, $guard);
        if (! $pending) {
            return $this->expired($request, $guard);
        }

        $validated = $request->validate(['code' => ['required', 'string', 'max:12']]);

        if (! $this->otp->verify($pending['user'], $validated['code'])) {
            return back()->withErrors(['code' => 'That code is not valid — codes expire in '.OtpService::TTL_MINUTES.' minutes. Request a new one and try again.']);
        }

        $user = $pending['user'];
        $request->session()->forget(self::SESSION_KEY);

        $user->forceFill(['last_login_at' => now()])->save();
        auth($guard === 'vendor' ? 'vendor' : 'web')->login($user, (bool) ($pending['remember'] ?? false));

        if ($guard !== 'vendor') {
            // Carry the guest cart into the account
            app(CartService::class)->mergeGuestCart($request, $user->id);
        }

        $fallback = $guard === 'vendor' ? route('vendor.dashboard') : route('account.dashboard');

        return redirect()->to($this->safeUrl($pending['intended']) ?: $fallback)
            ->with('success', 'Welcome back, '.$user->name.'!');
    }

    /** Abort the pending sign-in and go back to the login screen. */
    public function cancel(Request $request, string $guard = 'web'): RedirectResponse
    {
        $request->session()->forget(self::SESSION_KEY);

        return redirect()->route($guard === 'vendor' ? 'vendor.login' : 'login');
    }

    /**
     * @return array{guard: string, user: User, email: string, remember: bool, intended: string}|null
     */
    private function pending(Request $request, string $guard): ?array
    {
        $data = $request->session()->get(self::SESSION_KEY);
        if (! is_array($data) || ($data['guard'] ?? null) !== $guard) {
            return null;
        }

        $user = User::query()->find($data['user_id'] ?? null);
        if (! $user || ! $user->is_active) {
            return null;
        }

        $roleOk = $guard === 'vendor' ? $user->role?->key === 'vendor' : $user->role?->key === 'customer';
        if (! $roleOk) {
            return null;
        }

        return [
            'guard' => $guard,
            'user' => $user,
            'email' => (string) $user->email,
            'remember' => (bool) ($data['remember'] ?? false),
            'intended' => (string) ($data['intended'] ?? ''),
        ];
    }

    private function expired(Request $request, string $guard): RedirectResponse
    {
        $request->session()->forget(self::SESSION_KEY);

        return redirect()->route($guard === 'vendor' ? 'vendor.login' : 'login')
            ->withErrors(['email' => 'Your verification session expired — please sign in again.']);
    }

    private function maskEmail(string $email): string
    {
        $at = strpos($email, '@');
        if ($at === false) {
            return $email;
        }

        return substr($email, 0, min(2, $at)).'***'.substr($email, $at);
    }

    /** Only follow "intended" URLs that point back to this site. */
    private function safeUrl(string $url): ?string
    {
        $url = trim($url);
        if ($url === '') {
            return null;
        }
        if (str_starts_with($url, '/') && ! str_starts_with($url, '//')) {
            return $url;
        }
        $host = parse_url($url, PHP_URL_HOST);

        return $host !== null && strcasecmp($host, request()->getHost()) === 0 ? $url : null;
    }
}
