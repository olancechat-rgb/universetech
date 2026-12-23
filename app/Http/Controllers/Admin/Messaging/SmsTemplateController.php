<?php

namespace App\Http\Controllers\Admin\Messaging;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\SmsTemplate;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Phase 22C — editable SMS templates (OTP, welcome, password reset, order + payment events). */
class SmsTemplateController extends Controller
{
    public function index(): View
    {
        $templates = SmsTemplate::query()
            ->orderByRaw("FIELD(`key`, 'otp_code','welcome','password_reset','order_placed','order_confirmed','order_shipped','order_delivered','order_cancelled','order_returned','payment_received','password_changed','vendor_welcome','vendor_approved','vendor_rejected')")
            ->orderBy('id')
            ->get();

        return view('admin.messaging.sms-templates', [
            'templates' => $templates,
            'keys' => SmsTemplate::KEYS,
        ]);
    }

    public function update(Request $request, SmsTemplate $template): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'body' => ['required', 'string', 'max:800'],
            'description' => ['nullable', 'string', 'max:255'],
            'is_active' => ['nullable', 'boolean'],
        ], [
            'body.required' => 'The SMS text cannot be empty.',
            'body.max' => 'Keep the SMS under 800 characters (long SMS are split by the gateway and cost more).',
        ]);

        $template->fill([
            'name' => $data['name'],
            'body' => $data['body'],
            'description' => $data['description'] ?? null,
            'is_active' => $request->boolean('is_active'),
        ])->save();

        ActivityLog::log('messaging.sms_template.updated', auth('admin')->id(), [
            'key' => $template->key,
            'is_active' => $template->is_active,
        ], $request->ip());

        return redirect()->to(route('admin.messaging.sms.templates').'#tpl-'.$template->key)
            ->with('success', 'SMS template “'.$template->name.'” saved.');
    }
}
