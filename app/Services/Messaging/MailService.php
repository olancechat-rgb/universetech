<?php

namespace App\Services\Messaging;

use App\Models\MailLog;
use App\Models\MailTemplate;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

/**
 * Phase 22C — Mail centre.
 *
 * When SMTP is configured (SMS & Mail → Mail Settings + enabled) outgoing mail is sent through
 * that SMTP server by rebuilding Laravel's default mailer at runtime. Otherwise the app's
 * default mailer (MAIL_MAILER — "log" on local) is used so nothing breaks. Every attempt is
 * written to mail_logs with status + error.
 */
class MailService
{
    /**
     * Point Laravel's mailer at the saved SMTP settings. Returns the mailer name used.
     */
    public function applyConfig(): string
    {
        if (! MailSettings::isConfigured()) {
            return (string) config('mail.default', 'log');
        }

        $encryption = MailSettings::get('mail_encryption', 'tls');

        config([
            'mail.default' => 'smtp',
            'mail.mailers.smtp.transport' => 'smtp',
            'mail.mailers.smtp.scheme' => $encryption === 'ssl' ? 'smtps' : 'smtp',
            'mail.mailers.smtp.host' => MailSettings::get('mail_host'),
            'mail.mailers.smtp.port' => (int) MailSettings::get('mail_port', '587'),
            'mail.mailers.smtp.username' => MailSettings::get('mail_username') ?: null,
            'mail.mailers.smtp.password' => MailSettings::password() ?: null,
            'mail.mailers.smtp.timeout' => 20,
            'mail.from.address' => MailSettings::get('mail_from_address', 'support@universetech.com.bd'),
            'mail.from.name' => MailSettings::get('mail_from_name', 'Universe Tech'),
        ]);

        // drop any mailer built with the old config so the next send uses the SMTP transport
        app('mail.manager')->forgetMailers();

        return 'smtp';
    }

    /**
     * Send one plain-text email and log it.
     *
     * @return array{ok: bool, message: string, log: ?MailLog}
     */
    public function send(string $to, ?string $toName, string $subject, string $body, ?string $templateKey = null): array
    {
        $to = trim($to);
        $subject = trim($subject);
        $ok = false;
        $error = null;
        $mailer = (string) config('mail.default', 'log');

        if (! filter_var($to, FILTER_VALIDATE_EMAIL)) {
            $error = 'Enter a valid email address.';
        } elseif ($subject === '') {
            $error = 'The email subject is empty.';
        } else {
            try {
                $mailer = $this->applyConfig();
                Mail::raw($body, function ($message) use ($to, $toName, $subject) {
                    $message->to($to, $toName ?: null);
                    $message->subject($subject);
                });
                $ok = true;
            } catch (\Throwable $e) {
                $error = Str::limit($e->getMessage(), 950, '');
                Log::warning('Mail send failed: '.$e->getMessage());
            }
        }

        $log = MailLog::query()->create([
            'to_email' => $to !== '' ? $to : '(empty)',
            'to_name' => $toName,
            'subject' => $subject !== '' ? Str::limit($subject, 250, '') : '(no subject)',
            'body' => Str::limit($body, 60000, ''),
            'template_key' => $templateKey,
            'status' => $ok ? 'sent' : 'failed',
            'mailer' => $mailer,
            'error' => $ok ? null : $error,
        ]);

        $note = $ok && $mailer === 'log'
            ? ' (log mailer — configure SMTP under Mail Settings to deliver for real)'
            : '';

        return [
            'ok' => $ok,
            'message' => $ok ? 'Email sent to '.$to.' via '.$mailer.$note.'.' : 'Email failed: '.$error,
            'log' => $log,
        ];
    }

    /** Render an active mail_templates row and send it (null when paused/missing). */
    public function sendTemplate(string $templateKey, string $to, array $vars = [], ?string $toName = null): ?array
    {
        $template = MailTemplate::query()->where('key', $templateKey)->where('is_active', true)->first();
        if (! $template) {
            return null;
        }

        return $this->send($to, $toName, $template->renderSubject($vars), $template->renderBody($vars), $templateKey);
    }

    /** Admin "Send test email" button. */
    public function test(string $to): array
    {
        $body = "This is a test email from Universe Tech.\n\n"
            .'Mailer: '.(MailSettings::isConfigured() ? 'SMTP '.MailSettings::get('mail_host').':'.MailSettings::get('mail_port') : 'default '.config('mail.default').' (SMTP not configured)')."\n"
            .'Sent at: '.\App\Support\Clock::display(now())."\n\n"
            .'If you received this, the Mail Centre configuration works.';

        return $this->send($to, null, MailSettings::get('mail_from_name', 'Universe Tech').' — SMTP test email', $body, 'test');
    }
}
