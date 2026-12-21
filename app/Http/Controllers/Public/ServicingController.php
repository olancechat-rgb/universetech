<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\ServiceRequest;
use App\Models\Vendor;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class ServicingController extends Controller
{
    public function index(): View
    {
        return view('public.servicing', [
            'hubs' => Vendor::query()->approved()->orderBy('city')->get(['id', 'shop_name', 'city', 'area', 'phone']),
            'title' => 'Service Center',
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['required', 'string', 'max:30'],
            'device_type' => ['required', 'string', 'max:60'],
            'issue' => ['required', 'string', 'max:300'],
            'needs_pickup' => ['nullable', 'boolean'],
            'vendor_id' => ['nullable', 'integer', 'exists:vendors,id'],
        ], [
            'name.required' => 'আপনার নাম লিখুন।',
            'phone.required' => 'মোবাইল নম্বর দিন — সার্ভিস টিম কল করবে।',
            'device_type.required' => 'ডিভাইসের ধরন বাছুন।',
            'issue.required' => 'সমস্যাটা সংক্ষেপে লিখুন।',
        ]);

        $validated['ticket_no'] = $this->ticketNo();
        $validated['needs_pickup'] = $request->boolean('needs_pickup');
        $validated['user_id'] = auth('web')->id();

        ServiceRequest::query()->create($validated);

        return back()->with('success', 'সার্ভিস রিকোয়েস্ট নেওয়া হয়েছে — টিকিট '.$validated['ticket_no'].'. আমাদের টেকনিশিয়ান ২ কর্মদিবসের মধ্যে কল করবেন।');
    }

    private function ticketNo(): string
    {
        do {
            $no = 'SR-'.now()->format('Y').'-'.strtoupper(Str::random(5));
        } while (ServiceRequest::query()->where('ticket_no', $no)->exists());

        return $no;
    }
}
