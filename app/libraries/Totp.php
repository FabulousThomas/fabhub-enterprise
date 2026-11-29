<?php
/*
 * Time-based one-time codes (RFC 6238), the 6-digit codes shown by authenticator apps
 * such as Google Authenticator, Microsoft Authenticator, Authy or 1Password.
 */
class Totp
{
    private const ALPHABET = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
    private const PERIOD = 30;

    // New random secret (160 bits, base32 as authenticator apps expect)
    public static function newSecret(): string
    {
        return self::base32Encode(random_bytes(20));
    }

    // Link that authenticator apps understand (encoded in the setup QR code)
    public static function uri(string $secret, string $account, string $issuer): string
    {
        return 'otpauth://totp/' . rawurlencode($issuer . ':' . $account)
            . '?secret=' . $secret . '&issuer=' . rawurlencode($issuer) . '&algorithm=SHA1&digits=6&period=' . self::PERIOD;
    }

    /*
     * Check a code, allowing one step of clock drift either way. Returns the matched time step,
     * or 0 when the code is wrong or its step is not newer than $lastStep (a code works only once).
     */
    public static function verify(string $secret, string $code, int $lastStep = 0): int
    {
        $code = preg_replace('/\s+/', '', $code);
        if (!preg_match('/^\d{6}$/', $code)) {
            return 0;
        }
        $key = self::base32Decode($secret);
        if ($key === '') {
            return 0;
        }
        $now = intdiv(time(), self::PERIOD);
        foreach ([0, -1, 1] as $offset) {
            $step = $now + $offset;
            if ($step > $lastStep && hash_equals(self::code($key, $step), $code)) {
                return $step;
            }
        }
        return 0;
    }

    // The code for a raw key at a time step
    public static function code(string $key, int $step): string
    {
        $hash = hash_hmac('sha1', pack('J', $step), $key, true);
        $offset = ord($hash[19]) & 0x0f;
        $value = ((ord($hash[$offset]) & 0x7f) << 24) | (ord($hash[$offset + 1]) << 16) | (ord($hash[$offset + 2]) << 8) | ord($hash[$offset + 3]);
        return str_pad((string) ($value % 1000000), 6, '0', STR_PAD_LEFT);
    }

    // The current code for a base32 secret (used by tests)
    public static function now(string $secret, int $offsetSteps = 0): string
    {
        return self::code(self::base32Decode($secret), intdiv(time(), self::PERIOD) + $offsetSteps);
    }

    /* ---------------- recovery codes ---------------- */

    // 8 one-time recovery codes like "7f3a-91c2", for when the phone is lost
    public static function newRecoveryCodes(int $count = 8): array
    {
        $codes = [];
        for ($i = 0; $i < $count; $i++) {
            $hex = bin2hex(random_bytes(5));
            $codes[] = substr($hex, 0, 5) . '-' . substr($hex, 5);
        }
        return $codes;
    }

    // Stored form of a recovery code (keyed hash; the codes themselves are never stored)
    public static function hashRecovery(string $code): string
    {
        $code = strtolower(preg_replace('/[^a-z0-9]/i', '', $code));
        return hash_hmac('sha256', $code, app_key());
    }

    /* ---------------- base32 ---------------- */

    public static function base32Encode(string $data): string
    {
        $bits = '';
        foreach (str_split($data) as $c) {
            $bits .= str_pad(decbin(ord($c)), 8, '0', STR_PAD_LEFT);
        }
        $out = '';
        foreach (str_split($bits, 5) as $chunk) {
            $out .= self::ALPHABET[bindec(str_pad($chunk, 5, '0'))];
        }
        return $out;
    }

    public static function base32Decode(string $text): string
    {
        $text = strtoupper(preg_replace('/[\s=-]/', '', $text));
        if ($text === '' || strspn($text, self::ALPHABET) !== strlen($text)) {
            return '';
        }
        $bits = '';
        foreach (str_split($text) as $c) {
            $bits .= str_pad(decbin(strpos(self::ALPHABET, $c)), 5, '0', STR_PAD_LEFT);
        }
        $out = '';
        foreach (str_split($bits, 8) as $byte) {
            if (strlen($byte) === 8) {
                $out .= chr(bindec($byte));
            }
        }
        return $out;
    }
}
