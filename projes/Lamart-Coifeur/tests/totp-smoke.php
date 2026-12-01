<?php
declare(strict_types=1);
require __DIR__ . '/../app/bootstrap.php';
require __DIR__ . '/../app/Mfa.php';

$secret = random_bytes(20);
$timestamp = 1_700_000_000;
$code = totp_code($secret, $timestamp);
$wrong = $code === '000000' ? '000001' : '000000';
assert(verify_totp($secret, $code, $timestamp));
assert(!verify_totp($secret, $wrong, $timestamp));
$encoded = base32_encode_secret($secret);
assert(hash_equals($secret, base32_decode_secret($encoded)));
echo "LAMARTI TOTP smoke checks passed.\n";
