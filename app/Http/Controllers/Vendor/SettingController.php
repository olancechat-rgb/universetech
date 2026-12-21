<?php

namespace App\Http\Controllers\Vendor;

use App\Http\Controllers\Controller;
use App\Models\VendorDeliveryArea;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SettingController extends Controller
{
    public function index(): View
    {
        $vendor = auth('vendor')->user()->vendor;

        return view('vendor.settings', [
            'vendor' => $vendor,
            'areas' => $vendor->deliveryAreas()->orderBy('city')->orderBy('area')->get(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $vendor = auth('vendor')->user()->vendor;

        $validated = $request->validate([
            'shop_name' => ['required', 'string', 'max:120'],
            'phone' => ['required', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:150'],
            'division' => ['required', 'string', 'max:60'],
            'city' => ['required', 'string', 'max:80'],
            'area' => ['nullable', 'string', 'max:100'],
            'address' => ['required', 'string', 'max:250'],
        ]);

        unset($validated['email']);
        if ($request->filled('email')) {
            $validated['email'] = $request->input('email');
        }

        $vendor->fill($validated)->save();

        return back()->with('success', 'Store settings saved.');
    }

    /** Save only the payout (bank / wallet) account. */
    public function updatePayout(Request $request): RedirectResponse
    {
        $vendor = auth('vendor')->user()->vendor;

        $validated = $request->validate([
            'bank_account_name' => ['nullable', 'string', 'max:120'],
            'bank_account_number' => ['nullable', 'string', 'max:40'],
            'bank_name' => ['nullable', 'string', 'max:120'],
            'bank_branch' => ['nullable', 'string', 'max:120'],
            'bank_routing_no' => ['nullable', 'string', 'max:20'],
            'mobile_wallet_number' => ['nullable', 'string', 'max:30'],
        ]);

        $vendor->fill($validated)->save();

        return back()->with('success', 'Payout account saved.');
    }

    public function storeArea(Request $request): RedirectResponse
    {
        $vendor = auth('vendor')->user()->vendor;

        $validated = $request->validate([
            'city' => ['required', 'string', 'max:80'],
            'area' => ['required', 'string', 'max:100'],
            'delivery_fee' => ['required', 'integer', 'min:0', 'max:2000'],
            'estimated_hours' => ['required', 'integer', 'min:1', 'max:96'],
        ]);

        $exists = $vendor->deliveryAreas()
            ->where('city', $validated['city'])
            ->where('area', $validated['area'])
            ->exists();
        if ($exists) {
            return back()->with('error', 'A delivery area for '.$validated['area'].', '.$validated['city'].' already exists.');
        }

        VendorDeliveryArea::query()->create([
            'vendor_id' => $vendor->id,
            'division' => $vendor->division,
            'city' => $validated['city'],
            'area' => $validated['area'],
            'delivery_fee' => $validated['delivery_fee'],
            'estimated_hours' => $validated['estimated_hours'],
            'is_active' => true,
        ]);

        return back()->with('success', 'Delivery area '.$validated['area'].' added.');
    }

    public function toggleArea(VendorDeliveryArea $area): RedirectResponse
    {
        $vendor = auth('vendor')->user()->vendor;
        if ((int) $area->vendor_id !== (int) $vendor->id) {
            abort(404);
        }

        $area->update(['is_active' => ! $area->is_active]);

        return back()->with('success', 'Delivery area '.($area->is_active ? 'enabled' : 'disabled').'.');
    }
}
