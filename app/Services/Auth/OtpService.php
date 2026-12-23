<?php

namespace App\Services\Auth;

use App\Models\OtpCode;
use App\Models\User;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/**
 * One-time passcodes over email / SMS for the login OTP gate.
 *
 * DEMO MODE (default while developing): the plain code is returned to the
 * caller so the login screen can show it in a copyable box instead of
 * actually delivering it. Set OTP_DEMO_MODE=false in production.
 */
class OtpService
{
    public const TTL_MINUTES = 10;
    public const MAX_ATTEMPTS = 5;

    public function demoMode(): bool
    {
        return (bool) config('auth.otp_demo_mode');
    }

    /**
     * Issue a fresh 6-digit code. Returns the plain code ONLY in demo mode
     * (null otherwise — the code travels only through the channel).
     */
    public function issue(User $user, string $channel): ?string
    {
        if (! in_array($channel, [OtpCode::CHANNEL_EMAIL, OtpCode::CHANNEL_SMS], true)) {
            return null;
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

        if ($this->demoMode()) {
            Log::info("OTP demo mode: {$channel} code for {$user->email} shown on screen.");

            return $code;
        }

        $this->deliver($user, $channel, $code);

        return null;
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

    private function deliver(User $user, string $channel, string $code): void
    {
        $vars = ['name' => $user->name, 'code' => $code, 'minutes' => self::TTL_MINUTES];

        if ($channel === OtpCode::CHANNEL_EMAIL) {
            // Phase 22C — the OTP email goes through the Mail Centre (editable template + mail logs).
            $result = app(\App\Services\Messaging\MailService::class)->sendTemplate('otp_code', $user->email, $vars, $user->name);
            if ($result === null) {
                // template paused or removed → plain fallback so login still works
                Mail::raw(
                    "Your Universe Tech verification code is {$code}. It expires in ".self::TTL_MINUTES.' minutes.',
                    function ($message) use ($user) {
                        $message->to($user->email)->subject('Universe Tech — Login Verification Code');
                    }
                );
            }

            return;
        }

        // Phase 22C — SMS OTP through the active SMS gateway (SMS & Mail → SMS Gateways).
        if (! $user->phone) {
            Log::warning("OTP sms delivery requested for {$user->email} but no mobile number is on file.");

            return;
        }

        $result = app(\App\Services\Messaging\SmsService::class)->sendTemplate('otp_code', $user->phone, $vars, $user->id);
        if ($result === null) {
            Log::warning("OTP sms template is paused or missing — cannot send the login code to {$user->phone}.");
        } elseif (! $result['ok']) {
            Log::warning('OTP sms delivery failed: '.$result['message']);
        }
    }
}
