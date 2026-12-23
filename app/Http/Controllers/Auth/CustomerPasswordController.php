<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Messaging\NotificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Password;
use Illuminate\View\View;

/**
 * Forgot / reset password for every account type (customer, vendor, admin).
 * The reset link is emailed through the Mail Centre (password_reset template,
 * SMTP from Admin → SMS & Mail → Mail Settings) and a confirmation is sent
 * once the new password has been saved.
 */
class CustomerPasswordController extends Controller
{
    /** Panels that can start a password reset. */
    private const PANELS = ['customer', 'vendor', 'admin'];

    public function requestForm(Request $request): View
    {
        return view('auth.forgot', ['panel' => $this->panel($request)]);
    }

    public function sendResetLink(Request $request): RedirectResponse
    {
        $request->validate(['email' => ['required', 'email']]);

        $status = Password::broker('users')->sendResetLink(
            $request->only('email'),
        );

        return $status === Password::RESET_LINK_SENT
            ? back()->with('status', __($status))
            : back()->withErrors(['email' => __($status)])->withInput($request->only('email'));
    }

    public function resetForm(Request $request, string $token): View
    {
        return view('auth.reset', [
            'token' => $token,
            'email' => $request->query('email'),
            'panel' => $this->panel($request),
        ]);
    }

    public function reset(Request $request): RedirectResponse
    {
        $request->validate([
            'token' => ['required'],
            'email' => ['required', 'email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $resetUser = null;
        $status = Password::broker('users')->reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function ($user, string $password) use (&$resetUser) {
                $user->forceFill(['password' => Hash::make($password)])->save();
                $resetUser = $user;
            },
        );

        if ($status !== Password::PASSWORD_RESET) {
            return back()->withErrors(['email' => __($status)])->withInput($request->only('email'));
        }

        // Phase 26 — "your password was changed" confirmation through the Mail Centre.
        if ($resetUser) {
            try {
                app(NotificationService::class)->passwordChanged($resetUser);
            } catch (\Throwable $e) {
                Log::warning('Password changed notification failed: '.$e->getMessage());
            }
        }

        $panel = $resetUser ? $this->panelForUser($resetUser) : $this->panel($request);
        $loginRoute = match ($panel) {
            'admin' => 'admin.login',
            'vendor' => 'vendor.login',
            default => 'login',
        };

        return redirect()->route($loginRoute)
            ->with('status', 'Your password has been changed. Sign in with your new password.');
    }

    private function panel(Request $request): string
    {
        $panel = (string) $request->input('panel', $request->query('panel', 'customer'));

        return in_array($panel, self::PANELS, true) ? $panel : 'customer';
    }

    private function panelForUser(User $user): string
    {
        $role = $user->role;
        if ($role?->is_admin_role) {
            return 'admin';
        }

        return $role?->key === 'vendor' ? 'vendor' : 'customer';
    }
}
