<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function index(): View
    {
        $user = auth('web')->user();

        return view('account.profile', [
            'user' => $user,
            'orderCount' => $user->orders()->count(),
            'reviewCount' => $user->reviews()->count(),
            'points' => (int) $user->reward_points,
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $user = auth('web')->user();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['required', 'string', 'max:30', 'regex:/^01[3-9]\d{8}$/'],
            'email' => ['required', 'email', 'max:150', 'unique:users,email,'.$user->id],
        ], [
            'phone.regex' => 'Enter a valid 11-digit Bangladeshi mobile number (e.g. 01712345678).',
        ]);

        $user->update($validated);

        return back()->with('success', 'Profile updated.');
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $user = auth('web')->user();

        $validated = $request->validate([
            'current_password' => ['required', 'string'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'current_password.required' => 'Enter your current password to change it.',
            'password.min' => 'New password must be at least 8 characters.',
        ]);

        if (! Hash::check($validated['current_password'], $user->password)) {
            return back()->withErrors(['current_password' => 'Your current password is not correct.']);
        }

        $user->update(['password' => $validated['password']]);

        return back()->with('success', 'Password changed. Use the new password next time you sign in.');
    }
}
