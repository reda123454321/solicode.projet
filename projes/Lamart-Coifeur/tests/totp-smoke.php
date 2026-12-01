<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/app/bootstrap.php';

use Lamarti\Security\Totp;

// RFC 6238 SHA-1 test vector at Unix time 59, truncated to six digits.
$secret = 'GEZDGNBVGY3TQOJQGEZDGNBVGY3TQOJQ';
if (!Totp::verify($secret, '287082', 59)) {
    throw new RuntimeException('The TOTP RFC 6238 verification vector failed.');
}

if (Totp::verify($secret, '000000', 59)) {
    throw new RuntimeException('An invalid TOTP code was accepted.');
}

// Exercise authenticated encryption with a test-only key.
putenv('APP_KEY=' . str_repeat('a', 64));
$encrypted = Totp::encryptSecret($secret);
if (Totp::decryptSecret($encrypted) !== $secret) {
    throw new RuntimeException('TOTP secret encryption round-trip failed.');
}

echo "LAMARTI TOTP security checks passed.\n";
