<?php

namespace App\Http\Controllers\Vendor;

use App\Http\Controllers\Controller;
use App\Models\VendorDocument;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

/** Vendor onboarding / verification: document upload + status screen for non-approved vendors. */
class VerificationController extends Controller
{
    public function index(): View|RedirectResponse
    {
        $vendor = auth('vendor')->user()->vendor;

        if ($vendor->status === \App\Models\Vendor::STATUS_APPROVED) {
            return redirect()->route('vendor.dashboard');
        }

        return view('vendor.verification', [
            'vendor' => $vendor,
            'documents' => $vendor->documents()->latest()->get(),
        ]);
    }

    public function submit(Request $request): RedirectResponse
    {
        $vendor = auth('vendor')->user()->vendor;

        if (in_array($vendor->status, [\App\Models\Vendor::STATUS_APPROVED, \App\Models\Vendor::STATUS_SUSPENDED], true)) {
            return redirect()->route('vendor.dashboard');
        }

        $validated = $request->validate([
            'trade_license_no' => ['required', 'string', 'max:60'],
            'trade_license' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:4096'],
            'nid' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:4096'],
        ], [
            'trade_license_no.required' => 'Enter your trade license number.',
            'trade_license.required' => 'Upload a copy of your trade license (PDF or image).',
            'nid.required' => 'Upload a photo of your NID (PDF or image).',
        ]);

        $vendor->update(['trade_license_no' => $validated['trade_license_no']]);

        foreach (['trade_license' => 'trade_license', 'nid' => 'nid'] as $field => $type) {
            $file = $request->file($field);
            $path = $file->store('vendor-docs/'.$vendor->id, 'local');
            VendorDocument::query()->create([
                'vendor_id' => $vendor->id,
                'type' => $type,
                'path' => $path,
                'original_name' => $file->getClientOriginalName(),
                'status' => 'submitted',
            ]);
        }

        if ($vendor->status === \App\Models\Vendor::STATUS_REJECTED) {
            $vendor->update(['status' => \App\Models\Vendor::STATUS_PENDING, 'rejection_reason' => null]);
        }

        return back()->with('success', 'Documents submitted — our team reviews vendor applications within 2 working days.');
    }
}
