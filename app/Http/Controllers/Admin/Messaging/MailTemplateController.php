<?php

namespace App\Http\Controllers\Admin\Messaging;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\MailTemplate;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Phase 22C — editable email templates (subject + body) for OTP, welcome, orders, payments. */
class MailTemplateController extends Controller
{
    public function index(): View
    {
        $templates = MailTemplate::query()
            ->orderByRaw("FIELD(`key`, 'otp_code','welcome','password_reset','order_placed','order_confirmed','order_shipped','order_delivered','order_cancelled','order_returned','payment_received','password_changed','vendor_welcome','vendor_approved','vendor_rejected')")
            ->orderBy('id')
            ->get();

        return view('admin.messaging.mail-templates', [
            'templates' => $templates,
            'keys' => MailTemplate::KEYS,
        ]);
    }

    public function update(Request $request, MailTemplate $template): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'subject' => ['required', 'string', 'max:200'],
            'body' => ['required', 'string', 'max:12000'],
            'description' => ['nullable', 'string', 'max:255'],
            'is_active' => ['nullable', 'boolean'],
        ], [
            'subject.required' => 'The email subject cannot be empty.',
            'body.required' => 'The email body cannot be empty.',
        ]);

        $template->fill([
            'name' => $data['name'],
            'subject' => $data['subject'],
            'body' => $data['body'],
            'description' => $data['description'] ?? null,
            'is_active' => $request->boolean('is_active'),
        ])->save();

        ActivityLog::log('messaging.mail_template.updated', auth('admin')->id(), [
            'key' => $template->key,
            'is_active' => $template->is_active,
        ], $request->ip());

        return redirect()->to(route('admin.messaging.mail.templates').'#tpl-'.$template->key)
            ->with('success', 'Email template “'.$template->name.'” saved.');
    }
}
