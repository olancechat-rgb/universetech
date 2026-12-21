<?php

namespace App\Services\Auth;

/**
 * RFC 6238 TOTP (SHA1, 6 digits, 30s step) — Google Authenticator compatible.
 */
class TotpService
{
    public function generateSecret(int $length = 32): string
    {
        $bytes = random_bytes(20); // 160 bits

        return substr(Base32::encode($bytes), 0, $length);
    }

    /** Current valid 6-digit code. */
    public function code(string $secret, ?int $time = null): string
    {
        return $this->hotp(Base32::decode($secret), intdiv($time ?? time(), 30));
    }

    /** Verify a code with a ±1 step (30s) window. */
    public function verify(string $secret, string $code, ?int $time = null): bool
    {
        $time ??= time();
        foreach ([-1, 0, 1] as $drift) {
            if (hash_equals($this->code($secret, $time + $drift * 30), $code)) {
                return true;
            }
        }

        return false;
    }

    private function hotp(string $key, int $counter): string
    {
        $counterBytes = pack('N2', 0, $counter);
        $hash = hash_hmac('sha1', $counterBytes, $key, true);
        $offset = ord(substr($hash, -1)) & 0x0F;
        $value = unpack('N', substr($hash, $offset, 4))[1] & 0x7FFFFFFF;

        return str_pad((string) ($value % 1_000_000), 6, '0', STR_PAD_LEFT);
    }
}

/**
 * RFC 4648 base32, no padding.
 */
class Base32
{
    private const ALPHABET = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';

    public static function encode(string $bytes): string
    {
        $out = '';
        $bits = '';
        foreach (str_split($bytes) as $byte) {
            $bits .= str_pad(decbin(ord($byte)), 8, '0', STR_PAD_LEFT);
            while (strlen($bits) >= 5) {
                $out .= self::ALPHABET[bindec(substr($bits, 0, 5))];
                $bits = substr($bits, 5);
            }
        }
        // flush remaining (<5) bits, padded with zeros
        if ($bits !== '') {
            $out .= self::ALPHABET[bindec(str_pad($bits, 5, '0'))];
        }

        return $out;
    }

    public static function decode(string $base32): string
    {
        $base32 = strtoupper(preg_replace('/[^A-Z2-7]/i', '', $base32));
        $bits = '';
        $out = '';
        foreach (str_split($base32) as $char) {
            $bits .= str_pad(decbin(strpos(self::ALPHABET, $char) ?: 0), 5, '0', STR_PAD_LEFT);
            while (strlen($bits) >= 8) {
                $out .= chr(bindec(substr($bits, 0, 8)));
                $bits = substr($bits, 8);
            }
        }

        return $out;
    }
}
