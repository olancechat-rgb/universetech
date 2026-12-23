<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Role;
use App\Models\User;
use App\Models\Vendor;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\View\View;

class VendorAuthController extends Controller
{
    public function showLogin(): View
    {
        return view('auth.vendor-login');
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

        if ($user->role?->key !== 'vendor') {
            return back()->withErrors(['email' => 'This email is not a vendor account. Use the customer sign-in instead.'])
                ->withInput($request->only('email'));
        }

        if (! $user->is_active) {
            $vendor = $user->vendor;
            if ($vendor && $vendor->isBlocked()) {
                $reason = trim((string) $vendor->blocked_reason);

                return back()->withErrors(['email' => 'Your merchant account has been blocked.'.($reason !== '' ? ' Reason: '.$reason : ' Contact support for help.')]);
            }

            return back()->withErrors(['email' => 'Your account is suspended. Contact support.']);
        }

        // Phase 26 — every sign-in is confirmed with a 6-digit code emailed to the
        // account. The session only starts after the code is entered on the
        // verification screen (LoginOtpController).
        return app(LoginOtpController::class)->begin(
            $request,
            $user,
            'vendor',
            $request->boolean('remember'),
            (string) session()->pull('url.intended', route('vendor.dashboard')),
        );
    }

    public function showRegister(): View
    {
        return view('auth.vendor-register');
    }

    public function register(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'owner_name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:150', 'unique:users,email'],
            'phone' => ['required', 'string', 'max:30'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'shop_name' => ['required', 'string', 'max:150'],
            'trade_license_no' => ['required', 'string', 'max:80'],
            'division' => ['required', 'string', 'max:60'],
            'city' => ['required', 'string', 'max:80'],
            'area' => ['nullable', 'string', 'max:100'],
            'address' => ['required', 'string', 'max:250'],
            'bank_account_name' => ['nullable', 'string', 'max:120'],
            'bank_account_number' => ['nullable', 'string', 'max:60'],
            'bank_name' => ['nullable', 'string', 'max:120'],
            'mobile_wallet_number' => ['nullable', 'string', 'max:30'],
        ]);

        $vendorRole = Role::query()->where('key', 'vendor')->firstOrFail();

        $result = DB::transaction(function () use ($data, $vendorRole) {
            $user = User::query()->create([
                'name' => $data['owner_name'],
                'email' => $data['email'],
                'phone' => $data['phone'],
                'password' => Hash::make($data['password']),
                'role_id' => $vendorRole->id,
                'email_verified_at' => now(),
            ]);

            $vendor = Vendor::query()->create([
                'user_id' => $user->id,
                'shop_name' => $data['shop_name'],
                'slug' => Str::slug($data['shop_name']).'-'.Str::lower(Str::random(4)),
                'trade_license_no' => $data['trade_license_no'],
                'phone' => $data['phone'],
                'email' => $data['email'],
                'division' => $data['division'],
                'city' => $data['city'],
                'area' => $data['area'] ?? null,
                'address' => $data['address'],
                'bank_account_name' => $data['bank_account_name'] ?? null,
                'bank_account_number' => $data['bank_account_number'] ?? null,
                'bank_name' => $data['bank_name'] ?? null,
                'mobile_wallet_number' => $data['mobile_wallet_number'] ?? null,
                'status' => Vendor::STATUS_PENDING,
            ]);

            return [$user, $vendor];
        });

        [$user, $vendor] = $result;

        auth('vendor')->login($user);

        // Phase 26 — application acknowledgement email through the Mail Centre.
        try {
            app(\App\Services\Messaging\NotificationService::class)->vendorEvent($vendor, 'vendor_welcome');
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('Vendor welcome notification failed: '.$e->getMessage());
        }

        return redirect()->route('vendor.dashboard')
            ->with('success', 'Vendor application received! Our team reviews new hubs within 2 working days.');
    }

    public function logout(Request $request): RedirectResponse
    {
        auth('vendor')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home')->with('success', 'You have been signed out of the vendor console.');
    }
}
