<?php
declare(strict_types=1);

/* RFC 6238 TOTP helpers. Admin secrets are encrypted at rest. */
function base32_encode_secret(string $data): string {
    $alphabet = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
    $bits = '';
    foreach (str_split($data) as $char) $bits .= str_pad(decbin(ord($char)), 8, '0', STR_PAD_LEFT);
    $encoded = '';
    foreach (str_split($bits, 5) as $chunk) {
        if (strlen($chunk) < 5) $chunk = str_pad($chunk, 5, '0', STR_PAD_RIGHT);
        $encoded .= $alphabet[bindec($chunk)];
    }
    return $encoded;
}

function base32_decode_secret(string $input): string {
    $alphabet = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
    $input = strtoupper(preg_replace('/[^A-Z2-7]/', '', $input) ?? '');
    $bits = '';
    foreach (str_split($input) as $char) {
        $position = strpos($alphabet, $char);
        if ($position === false) throw new RuntimeException('Invalid MFA secret.');
        $bits .= str_pad(decbin($position), 5, '0', STR_PAD_LEFT);
    }
    $result = '';
    foreach (str_split($bits, 8) as $byte) {
        if (strlen($byte) === 8) $result .= chr(bindec($byte));
    }
    return $result;
}

function app_encryption_key(): string {
    $configured = env_value('APP_KEY');
    if (strlen($configured) < 32) throw new RuntimeException('APP_KEY must contain at least 32 characters.');
    return hash('sha256', $configured, true);
}

function encrypt_admin_secret(string $secret): array {
    $nonce = random_bytes(SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);
    $ciphertext = sodium_crypto_secretbox($secret, $nonce, app_encryption_key());
    return [$nonce, $ciphertext];
}

function decrypt_admin_secret(string $nonce, string $ciphertext): string {
    $plain = sodium_crypto_secretbox_open($ciphertext, $nonce, app_encryption_key());
    if ($plain === false) throw new RuntimeException('Unable to decrypt Admin MFA secret. Check APP_KEY.');
    return $plain;
}

function totp_code(string $secret, ?int $timestamp = null): string {
    $counter = intdiv($timestamp ?? time(), 30);
    $binaryCounter = pack('N2', ($counter >> 32) & 0xffffffff, $counter & 0xffffffff);
    $hash = hash_hmac('sha1', $binaryCounter, $secret, true);
    $offset = ord($hash[19]) & 0x0f;
    $value = ((ord($hash[$offset]) & 0x7f) << 24)
        | ((ord($hash[$offset + 1]) & 0xff) << 16)
        | ((ord($hash[$offset + 2]) & 0xff) << 8)
        | (ord($hash[$offset + 3]) & 0xff);
    return str_pad((string)($value % 1000000), 6, '0', STR_PAD_LEFT);
}

function verify_totp(string $secret, string $code, ?int $timestamp = null): bool {
    if (!preg_match('/^\d{6}$/', $code)) return false;
    $now = $timestamp ?? time();
    foreach ([-30, 0, 30] as $window) {
        if (hash_equals(totp_code($secret, $now + $window), $code)) return true;
    }
    return false;
}
