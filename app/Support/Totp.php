<?php

namespace App\Support;

/** Time-based one-time codes (RFC 6238: SHA-1, 6 digits, 30 seconds), as used by Google / Microsoft Authenticator. */
class Totp
{
    private const ALPHABET = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';

    public static function secret(): string
    {
        $out = '';
        foreach (str_split(random_bytes(32)) as $byte) {
            $out .= self::ALPHABET[ord($byte) & 31];
        }

        return $out;
    }

    public static function uri(string $secret, string $account, string $issuer = 'Libraro Admin'): string
    {
        return 'otpauth://totp/' . rawurlencode($issuer . ':' . $account)
            . '?secret=' . $secret . '&issuer=' . rawurlencode($issuer) . '&digits=6&period=30';
    }

    public static function at(string $secret, int $step): string
    {
        $hash = hash_hmac('sha1', pack('J', $step), self::decode($secret), true);
        $offset = ord($hash[19]) & 15;
        $number = unpack('N', substr($hash, $offset, 4))[1] & 0x7FFFFFFF;

        return str_pad((string) ($number % 1000000), 6, '0', STR_PAD_LEFT);
    }

    /** The 30-second step the code belongs to (one step early or late is accepted), or null when it is wrong. */
    public static function match(string $secret, string $code, ?int $time = null): ?int
    {
        $now = intdiv($time ?? time(), 30);
        $found = null;
        foreach ([$now - 1, $now, $now + 1] as $step) {
            if (hash_equals(self::at($secret, $step), $code)) {
                $found = $step;
            }
        }

        return $found;
    }

    private static function decode(string $secret): string
    {
        $bits = '';
        foreach (str_split($secret) as $char) {
            $bits .= str_pad(decbin((int) strpos(self::ALPHABET, $char)), 5, '0', STR_PAD_LEFT);
        }

        return implode('', array_map(fn ($b) => chr(bindec($b)), array_filter(str_split($bits, 8), fn ($b) => strlen($b) === 8)));
    }
}
