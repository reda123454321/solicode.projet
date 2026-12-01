<?php
declare(strict_types=1);

namespace Lamarti\Security;

use RuntimeException;

/**
 * Small RFC 6238 TOTP helper for Admin MFA.
 * Secrets are encrypted at rest with sodium secretbox and APP_KEY.
 */
final class Totp
{
    private const BASE32 = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';

    public static function generateSecret(): string
    {
        return self::base32Encode(random_bytes(20));
    }

    public static function encryptSecret(string $secret): string
    {
        $key = self::encryptionKey();
        $nonce = random_bytes(SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);
        $ciphertext = sodium_crypto_secretbox($secret, $nonce, $key);

        return base64_encode($nonce . $ciphertext);
    }

    public static function decryptSecret(string $encrypted): string
    {
        $binary = base64_decode($encrypted, true);
        if ($binary === false || strlen($binary) <= SODIUM_CRYPTO_SECRETBOX_NONCEBYTES) {
            throw new RuntimeException('The Admin MFA secret could not be read.');
        }

        $nonce = substr($binary, 0, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);
        $ciphertext = substr($binary, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);
        $secret = sodium_crypto_secretbox_open($ciphertext, $nonce, self::encryptionKey());

        if ($secret === false) {
            throw new RuntimeException('The Admin MFA secret could not be decrypted. Check APP_KEY.');
        }

        return $secret;
    }

    public static function verify(string $secret, string $code, ?int $timestamp = null): bool
    {
        if (!preg_match('/^\d{6}$/', $code)) {
            return false;
        }

        $key = self::base32Decode($secret);
        $timeCounter = intdiv($timestamp ?? time(), 30);

        // Allow one 30-second step on either side for normal clock drift.
        for ($offset = -1; $offset <= 1; $offset++) {
            $counter = $timeCounter + $offset;
            $message = pack('N2', ($counter >> 32) & 0xffffffff, $counter & 0xffffffff);
            $hash = hash_hmac('sha1', $message, $key, true);
            $position = ord($hash[19]) & 0x0f;
            $binary = (
                ((ord($hash[$position]) & 0x7f) << 24)
                | ((ord($hash[$position + 1]) & 0xff) << 16)
                | ((ord($hash[$position + 2]) & 0xff) << 8)
                | (ord($hash[$position + 3]) & 0xff)
            );
            $expected = str_pad((string) ($binary % 1000000), 6, '0', STR_PAD_LEFT);

            if (hash_equals($expected, $code)) {
                return true;
            }
        }

        return false;
    }

    public static function provisioningUri(string $secret, string $email): string
    {
        $label = rawurlencode('LAMARTI COIFFURE:' . $email);

        return 'otpauth://totp/' . $label
            . '?secret=' . $secret
            . '&issuer=LAMARTI%20COIFFURE&algorithm=SHA1&digits=6&period=30';
    }

    private static function encryptionKey(): string
    {
        $configuredKey = getenv('APP_KEY') ?: '';
        if (!preg_match('/^[a-fA-F0-9]{64}$/', $configuredKey)) {
            throw new RuntimeException('Set APP_KEY to a random 64-character hexadecimal key before configuring Admin MFA.');
        }

        $key = hex2bin($configuredKey);
        if ($key === false || strlen($key) !== SODIUM_CRYPTO_SECRETBOX_KEYBYTES) {
            throw new RuntimeException('APP_KEY must decode to exactly 32 bytes.');
        }

        return $key;
    }

    private static function base32Encode(string $binary): string
    {
        $bits = '';
        foreach (str_split($binary) as $character) {
            $bits .= str_pad(decbin(ord($character)), 8, '0', STR_PAD_LEFT);
        }

        $encoded = '';
        foreach (str_split($bits, 5) as $chunk) {
            if (strlen($chunk) < 5) {
                $chunk = str_pad($chunk, 5, '0', STR_PAD_RIGHT);
            }
            $encoded .= self::BASE32[bindec($chunk)];
        }

        return $encoded;
    }

    private static function base32Decode(string $encoded): string
    {
        $encoded = strtoupper(rtrim($encoded, '='));
        $bits = '';

        foreach (str_split($encoded) as $character) {
            $position = strpos(self::BASE32, $character);
            if ($position === false) {
                throw new RuntimeException('Invalid Admin MFA secret.');
            }
            $bits .= str_pad(decbin($position), 5, '0', STR_PAD_LEFT);
        }

        $binary = '';
        foreach (str_split($bits, 8) as $chunk) {
            if (strlen($chunk) === 8) {
                $binary .= chr(bindec($chunk));
            }
        }

        return $binary;
    }

    private function __construct()
    {
    }
}
