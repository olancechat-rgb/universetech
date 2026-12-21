<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\ContactMessage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ContactController extends Controller
{
    public function index(): View
    {
        return view('public.contact', ['title' => 'Contact Us']);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:160'],
            'phone' => ['nullable', 'string', 'max:30'],
            'subject' => ['required', 'string', 'max:150'],
            'message' => ['required', 'string', 'max:3000'],
        ], [
            'name.required' => 'আপনার নাম লিখুন।',
            'email.required' => 'ইমেইল ঠিকানা দিন — উত্তর সেখানেই পাঠাব।',
            'subject.required' => 'কী বিষয়ে যোগাযোগ করছেন, সংক্ষেপে লিখুন।',
            'message.required' => 'বিস্তারিত লিখুন।',
        ]);

        ContactMessage::query()->create($validated);

        return back()->with('success', 'ধন্যবাদ '. $validated['name'] .'! আপনার মেসেজ পৌঁছেছে — আমরা ২৪ ঘণ্টার মধ্যে '.$validated['email'].'-এ উত্তর দিই।');
    }
}
