<?php

namespace App\Services\Auth;

use App\Models\User;
use Illuminate\Support\Facades\Crypt;

class TwoFactorService
{
    public function __construct(private readonly TotpService $totp)
    {
    }

    public function isEnrolled(User $user): bool
    {
        return $user->two_factor_secret !== null && $user->two_factor_confirmed_at !== null;
    }

    public function needsSetup(User $user): bool
    {
        return $user->two_factor_secret === null || $user->two_factor_confirmed_at === null;
    }

    /** Generate + persist a fresh (unconfirmed) secret for enrollment. */
    public function startSetup(User $user): string
    {
        $secret = $this->totp->generateSecret();
        $user->forceFill([
            'two_factor_secret' => Crypt::encryptString($secret),
            'two_factor_recovery_codes' => null,
            'two_factor_confirmed_at' => null,
        ])->save();

        return $secret;
    }

    public function secret(User $user): ?string
    {
        if ($user->two_factor_secret === null) {
            return null;
        }

        return Crypt::decryptString($user->two_factor_secret);
    }

    public function otpauthUri(User $user, string $secret): string
    {
        $label = rawurlencode('Universe Tech:'.($user->email ?: $user->name));

        return 'otpauth://totp/'.$label.'?secret='.$secret.'&issuer='.rawurlencode('Universe Tech').'&algorithm=SHA1&digits=6&period=30';
    }

    /** Confirm enrollment: correct code + 8 single-use recovery codes (hashed). */
    public function confirm(User $user, string $code): array
    {
        $secret = $this->secret($user);
        if ($secret === null || ! $this->totp->verify($secret, $code)) {
            return [];
        }

        $codes = [];
        $hashed = [];
        for ($i = 0; $i < 8; $i++) {
            $raw = strtoupper(substr(bin2hex(random_bytes(5)), 0, 4).'-'.substr(bin2hex(random_bytes(5)), 0, 4));
            $codes[] = $raw;
            $hashed[] = hash('sha256', str_replace('-', '', $raw));
        }
        $user->forceFill([
            'two_factor_recovery_codes' => Crypt::encryptString(json_encode($hashed)),
            'two_factor_confirmed_at' => now(),
        ])->save();

        return $codes;
    }

    /** Verify challenge code OR burn one recovery code. */
    public function challenge(User $user, string $code): bool
    {
        $secret = $this->secret($user);
        if ($secret !== null && $this->totp->verify($secret, $code)) {
            return true;
        }

        return $this->burnRecoveryCode($user, $code);
    }

    private function burnRecoveryCode(User $user, string $code): bool
    {
        if ($user->two_factor_recovery_codes === null) {
            return false;
        }
        $hashed = json_decode(Crypt::decryptString($user->two_factor_recovery_codes), true) ?: [];
        $needle = hash('sha256', preg_replace('/[^A-Z0-9]/i', '', strtoupper($code)));
        $index = array_search($needle, $hashed, true);
        if ($index === false) {
            return false;
        }
        unset($hashed[$index]);
        $user->forceFill([
            'two_factor_recovery_codes' => Crypt::encryptString(json_encode(array_values($hashed))),
        ])->save();

        return true;
    }

    /** Remaining recovery codes (count). */
    public function recoveryCodesLeft(User $user): int
    {
        if ($user->two_factor_recovery_codes === null) {
            return 0;
        }

        return count(json_decode(Crypt::decryptString($user->two_factor_recovery_codes), true) ?: []);
    }

    /** Turn 2FA completely off (break-glass / re-enroll). */
    public function disable(User $user): void
    {
        $user->forceFill([
            'two_factor_secret' => null,
            'two_factor_recovery_codes' => null,
            'two_factor_confirmed_at' => null,
        ])->save();
    }
}
