<?php

namespace App\Support;

/** Two-step login codes (RFC 6238). */
final class Totp
{
    private const BASE32 = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';

    public static function secret(): string
    {
        return implode('', array_map(fn ($b) => self::BASE32[ord($b) & 31], str_split(random_bytes(32))));
    }

    public static function at(string $secret, int $step): string
    {
        $bits = implode('', array_map(fn ($c) => str_pad(decbin(strpos(self::BASE32, $c)), 5, '0', STR_PAD_LEFT), str_split($secret)));
        $key = implode('', array_map(fn ($b) => chr(bindec($b)), array_filter(str_split($bits, 8), fn ($b) => strlen($b) === 8)));
        $hash = hash_hmac('sha1', pack('J', $step), $key, true);
        $number = unpack('N', substr($hash, ord($hash[19]) & 15, 4))[1] & 0x7FFFFFFF;

        return str_pad((string) ($number % 1000000), 6, '0', STR_PAD_LEFT);
    }

    /** The matched time step, or 0. A step already used is refused, so a code works once. */
    public static function check(string $secret, string $code, int $last = 0): int
    {
        $now = intdiv(Clock::ms(), 30000);
        foreach ([$now, $now - 1, $now + 1] as $step) {
            if ($step > $last && hash_equals(self::at($secret, $step), $code)) {
                return $step;
            }
        }

        return 0;
    }

    /** @return list<string> */
    public static function recoveryCodes(): array
    {
        return array_map(fn () => implode('-', str_split(bin2hex(random_bytes(8)), 4)), range(1, 8));
    }
}
