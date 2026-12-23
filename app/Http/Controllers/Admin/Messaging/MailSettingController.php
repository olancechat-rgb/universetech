<?php

namespace App\Http\Controllers\Admin\Messaging;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\MailLog;
use App\Services\Messaging\MailService;
use App\Services\Messaging\MailSettings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

/** Phase 22C — Mail Settings: SMTP configuration stored in settings (password encrypted) + test email. */
class MailSettingController extends Controller
{
    public function index(): View
    {
        $values = [];
        foreach (array_keys(MailSettings::DEFAULTS) as $key) {
            $values[$key] = MailSettings::get($key);
        }

        $stats = [
            'sent' => MailLog::query()->where('status', 'sent')->count(),
            'failed' => MailLog::query()->where('status', 'failed')->count(),
            'today' => MailLog::query()->whereDate('created_at', now()->toDateString())->count(),
        ];

        return view('admin.messaging.mail-settings', [
            'values' => $values,
            'hasPassword' => MailSettings::hasPassword(),
            'configured' => MailSettings::isConfigured(),
            'stats' => $stats,
            'recentLogs' => MailLog::query()->latest('id')->limit(8)->get(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'mail_enabled' => ['nullable', 'in:0,1'],
            'mail_host' => ['nullable', 'string', 'max:190'],
            'mail_port' => ['nullable', 'integer', 'min:1', 'max:65535'],
            'mail_encryption' => ['nullable', 'in:tls,ssl,none'],
            'mail_username' => ['nullable', 'string', 'max:190'],
            'mail_password' => ['nullable', 'string', 'max:190'],
            'mail_from_address' => ['nullable', 'email', 'max:190'],
            'mail_from_name' => ['nullable', 'string', 'max:120'],
        ], [
            'mail_from_address.email' => 'The From address must be a valid email address.',
        ]);

        $enabled = $request->input('mail_enabled', '0') === '1';
        $host = trim((string) ($data['mail_host'] ?? ''));

        if ($enabled && $host === '') {
            return back()->withInput()->with('error', 'Enter the SMTP host before enabling real mail delivery.');
        }

        MailSettings::save([
            'mail_enabled' => $enabled ? '1' : '0',
            'mail_host' => $host,
            'mail_port' => (string) ((int) ($data['mail_port'] ?? 587)),
            'mail_encryption' => $data['mail_encryption'] ?? 'tls',
            'mail_username' => trim((string) ($data['mail_username'] ?? '')),
            'mail_from_address' => trim((string) ($data['mail_from_address'] ?? '')) ?: 'support@universetech.com.bd',
            'mail_from_name' => trim((string) ($data['mail_from_name'] ?? '')) ?: 'Universe Tech',
        ]);

        // blank password input = keep the saved (encrypted) password
        if (isset($data['mail_password']) && $data['mail_password'] !== '') {
            MailSettings::setPassword($data['mail_password']);
        }

        ActivityLog::log('messaging.mail.settings.updated', auth('admin')->id(), [
            'enabled' => $enabled,
            'host' => $host,
            'port' => (int) ($data['mail_port'] ?? 587),
            'encryption' => $data['mail_encryption'] ?? 'tls',
            'password_changed' => isset($data['mail_password']) && $data['mail_password'] !== '',
        ], $request->ip());

        return redirect()->route('admin.messaging.mail.settings')
            ->with('success', $enabled ? 'Mail settings saved — outgoing email now goes through '.$host.'.' : 'Mail settings saved. Real SMTP delivery is off — emails are written to the application log only.');
    }

    public function test(Request $request, MailService $mail): RedirectResponse
    {
        $data = $request->validate([
            'to' => ['required', 'email', 'max:190'],
        ], [
            'to.required' => 'Enter the email address that should receive the test email.',
            'to.email' => 'Enter a valid email address.',
        ]);

        $result = $mail->test($data['to']);

        ActivityLog::log('messaging.mail.tested', auth('admin')->id(), [
            'ok' => $result['ok'],
            'to' => $data['to'],
        ], $request->ip());

        return redirect()->to(route('admin.messaging.mail.settings').'#test')
            ->with($result['ok'] ? 'success' : 'error', Str::limit($result['message'], 500, ''));
    }
}
