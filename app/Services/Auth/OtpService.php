<?php

namespace App\Services\Auth;

use App\Models\OtpCode;
use App\Models\User;
use App\Services\Messaging\MailService;
use App\Services\Messaging\SmsService;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/**
 * One-time passcodes over email / SMS for the login verification gate.
 *
 * The plain code NEVER leaves this class: it is delivered to the user's inbox
 * (SMTP configured under Admin → SMS & Mail → Mail Settings) or mobile number
 * and has to be read from there. Nothing is ever displayed on screen.
 */
class OtpService
{
    public const TTL_MINUTES = 10;
    public const MAX_ATTEMPTS = 5;

    /**
     * Issue a fresh 6-digit code and send it over the chosen channel.
     *
     * @return array{ok: bool, message: string}
     */
    public function issue(User $user, string $channel): array
    {
        if (! in_array($channel, [OtpCode::CHANNEL_EMAIL, OtpCode::CHANNEL_SMS], true)) {
            return ['ok' => false, 'message' => 'Unknown verification channel.'];
        }

        if ($channel === OtpCode::CHANNEL_SMS && ! $user->phone) {
            return ['ok' => false, 'message' => 'No mobile number is on file for this account — use the email option instead.'];
        }

        // invalidate previous pending codes of this channel
        OtpCode::query()
            ->where('user_id', $user->id)
            ->where('channel', $channel)
            ->whereNull('consumed_at')
            ->update(['consumed_at' => now()]);

        $code = str_pad((string) random_int(0, 999_999), 6, '0', STR_PAD_LEFT);

        OtpCode::query()->create([
            'user_id' => $user->id,
            'channel' => $channel,
            'code_hash' => hash('sha256', $code),
            'expires_at' => now()->addMinutes(self::TTL_MINUTES),
        ]);

        return $channel === OtpCode::CHANNEL_EMAIL
            ? $this->deliverEmail($user, $code)
            : $this->deliverSms($user, $code);
    }

    /** Check + consume a pending code (any channel) for this user. */
    public function verify(User $user, string $code): bool
    {
        $pending = OtpCode::query()
            ->where('user_id', $user->id)
            ->whereNull('consumed_at')
            ->where('expires_at', '>', now())
            ->orderByDesc('id')
            ->get();

        $needle = hash('sha256', preg_replace('/\D/', '', $code));

        foreach ($pending as $row) {
            if ($row->attempts >= self::MAX_ATTEMPTS) {
                continue;
            }
            if (hash_equals($row->code_hash, $needle)) {
                $row->forceFill(['consumed_at' => now()])->save();

                return true;
            }
            $row->forceFill(['attempts' => $row->attempts + 1])->save();
        }

        return false;
    }

    /** @return array{ok: bool, message: string} */
    private function deliverEmail(User $user, string $code): array
    {
        $to = trim((string) $user->email);
        if ($to === '' || ! filter_var($to, FILTER_VALIDATE_EMAIL)) {
            return ['ok' => false, 'message' => 'This account has no valid email address on file — contact support.'];
        }

        $vars = ['name' => $user->name, 'code' => $code, 'minutes' => self::TTL_MINUTES];

        try {
            // Phase 22C — OTP email goes through the Mail Centre (editable template + SMTP + mail logs).
            $mail = app(MailService::class);
            $result = $mail->sendTemplate('otp_code', $to, $vars, $user->name);
            if ($result === null) {
                // template paused or removed → plain fallback so login still works
                $mail->applyConfig();
                Mail::raw(
                    "Your Universe Tech verification code is {$code}. It expires in ".self::TTL_MINUTES.' minutes.',
                    function ($message) use ($to) {
                        $message->to($to)->subject('Universe Tech — Login Verification Code');
                    }
                );
            } elseif (! ($result['ok'] ?? false)) {
                Log::warning('OTP email delivery failed for '.$to.': '.($result['message'] ?? 'unknown error'));

                return ['ok' => false, 'message' => 'We could not send the verification email right now. Please try again in a moment.'];
            }
        } catch (\Throwable $e) {
            Log::warning('OTP email delivery error for '.$to.': '.$e->getMessage());

            return ['ok' => false, 'message' => 'We could not send the verification email right now. Please try again in a moment.'];
        }

        return ['ok' => true, 'message' => 'A 6-digit code was sent to your email address.'];
    }

    /** @return array{ok: bool, message: string} */
    private function deliverSms(User $user, string $code): array
    {
        $vars = ['name' => $user->name, 'code' => $code, 'minutes' => self::TTL_MINUTES];

        try {
            $result = app(SmsService::class)->sendTemplate('otp_code', (string) $user->phone, $vars, $user->id);
        } catch (\Throwable $e) {
            Log::warning('OTP SMS delivery error: '.$e->getMessage());
            $result = null;
        }

        if ($result === null) {
            Log::warning("OTP sms template is paused or missing — cannot send the login code to {$user->phone}.");

            return ['ok' => false, 'message' => 'SMS codes are not available right now — use the email option instead.'];
        }
        if (! ($result['ok'] ?? false)) {
            Log::warning('OTP sms delivery failed: '.($result['message'] ?? 'unknown error'));

            return ['ok' => false, 'message' => 'We could not send the SMS code right now — use the email option instead.'];
        }

        return ['ok' => true, 'message' => 'A 6-digit code was sent to your mobile number.'];
    }
}
