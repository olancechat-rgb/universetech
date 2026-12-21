<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use App\Models\Address;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AddressController extends Controller
{
    public function index(): View
    {
        $addresses = auth('web')->user()->addresses()->latest()->get();

        return view('account.addresses', [
            'addresses' => $addresses,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validated($request);

        $user = auth('web')->user();
        if ($user->addresses()->count() === 0) {
            $validated['is_default'] = true;
        }

        Address::query()->create($validated + ['user_id' => $user->id]);

        return back()->with('success', 'Address saved.');
    }

    public function update(Request $request, Address $address): RedirectResponse
    {
        $this->authorizeAddress($address);

        $address->update($this->validated($request, $address->id));

        return back()->with('success', 'Address updated.');
    }

    public function destroy(Address $address): RedirectResponse
    {
        $this->authorizeAddress($address);

        $wasDefault = $address->is_default;
        $address->delete();

        if ($wasDefault) {
            $next = auth('web')->user()->addresses()->latest()->first();
            $next?->update(['is_default' => true]);
        }

        return back()->with('success', 'Address removed.');
    }

    public function setDefault(Address $address): RedirectResponse
    {
        $this->authorizeAddress($address);

        auth('web')->user()->addresses()->update(['is_default' => false]);
        $address->update(['is_default' => true]);

        return back()->with('success', 'Default delivery address updated.');
    }

    private function validated(Request $request, ?int $ignoreId = null): array
    {
        return $request->validate([
            'label' => ['nullable', 'string', 'max:60'],
            'receiver_name' => ['required', 'string', 'max:120'],
            'phone' => ['required', 'string', 'max:30', 'regex:/^01[3-9]\d{8}$/'],
            'division' => ['required', 'string', 'max:60'],
            'city' => ['required', 'string', 'max:80'],
            'area' => ['nullable', 'string', 'max:100'],
            'street' => ['required', 'string', 'max:200'],
            'landmark' => ['nullable', 'string', 'max:150'],
            'postcode' => ['nullable', 'string', 'max:12'],
        ], [
            'phone.regex' => 'Enter a valid 11-digit Bangladeshi mobile number (e.g. 01712345678).',
            'receiver_name.required' => 'Who should receive parcels at this address?',
            'street.required' => 'The street / house details are required.',
        ]);
    }

    private function authorizeAddress(Address $address): void
    {
        abort_unless($address->user_id === auth('web')->id(), 404);
    }
}
