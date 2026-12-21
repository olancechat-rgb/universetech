<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Coupon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CouponController extends Controller
{
    public function index(): View
    {
        return view('admin.coupons', [
            'coupons' => Coupon::query()->latest()->paginate(15),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validated($request);
        $validated['code'] = strtoupper(trim($validated['code']));

        if (Coupon::query()->where('code', $validated['code'])->exists()) {
            return back()->withInput()->with('error', 'Coupon code '.$validated['code'].' already exists.');
        }

        Coupon::query()->create($validated + ['used_count' => 0, 'is_active' => $validated['is_active'] ?? true]);

        return back()->with('success', $validated['code'].' created — customers can apply it at checkout.');
    }

    public function update(Request $request, Coupon $coupon): RedirectResponse
    {
        $validated = $this->validated($request);

        $coupon->update($validated);

        return back()->with('success', $coupon->code.' saved.');
    }

    public function toggle(Coupon $coupon): RedirectResponse
    {
        $coupon->update(['is_active' => ! $coupon->is_active]);

        return back()->with('success', $coupon->code.' is now '.($coupon->is_active ? 'active' : 'paused').'.');
    }

    public function destroy(Coupon $coupon): RedirectResponse
    {
        $coupon->delete();

        return back()->with('success', $coupon->code.' deleted.');
    }

    private function validated(Request $request): array
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:30', 'alpha_dash'],
            'type' => ['required', 'in:fixed,percent,freeship'],
            'value' => ['required_if:type,fixed,percent', 'nullable', 'numeric', 'min:0'],
            'min_order_amount' => ['nullable', 'numeric', 'min:0'],
            'max_discount' => ['nullable', 'numeric', 'min:0'],
            'usage_limit' => ['nullable', 'integer', 'min:1'],
            'per_user_limit' => ['nullable', 'integer', 'min:1'],
            'starts_at' => ['nullable', 'date'],
            'expires_at' => ['nullable', 'date', 'after:starts_at'],
            'is_active' => ['nullable', 'boolean'],
        ], [
            'code.alpha_dash' => 'Codes may contain letters, numbers and dashes only.',
            'value.required_if' => 'Fixed and percent coupons need a value.',
            'expires_at.after' => 'Expiry must be after the start date.',
        ]);

        // Date-only inputs are calendar days in the store timezone → convert to UTC bounds.
        if (! empty($validated['starts_at'])) {
            $validated['starts_at'] = \App\Support\Clock::startOfLocalDay($validated['starts_at']);
        }
        if (! empty($validated['expires_at'])) {
            $validated['expires_at'] = \App\Support\Clock::endOfLocalDay($validated['expires_at']);
        }

        return $validated;
    }
}
