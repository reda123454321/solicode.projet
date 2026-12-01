<?php
declare(strict_types=1);

/*
 * Run from the project directory:
 * php bin/create-admin.php "Admin Name" admin@example.com
 * The generated TOTP secret is shown once; add it to an authenticator app.
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
require dirname(__DIR__) . '/app/bootstrap.php';
require dirname(__DIR__) . '/app/Mfa.php';

$name = trim($argv[1] ?? '');
$email = strtolower(trim($argv[2] ?? ''));
if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    fwrite(STDERR, "Usage: php bin/create-admin.php \"Admin Name\" admin@example.com\n");
    exit(1);
}
if (!function_exists('sodium_crypto_secretbox')) {
    fwrite(STDERR, "The PHP sodium extension is required.\n");
    exit(1);
}
fwrite(STDOUT, 'Temporary Admin password (min 14 characters): ');
$password = trim((string)fgets(STDIN));
if (strlen($password) < 14) {
    fwrite(STDERR, "Password must contain at least 14 characters.\n");
    exit(1);
}

try {
    $secret = random_bytes(20);
    [$nonce, $ciphertext] = encrypt_admin_secret($secret);
    $pdo = db();
    $pdo->beginTransaction();
    $stmt = $pdo->prepare("INSERT INTO users (role, full_name, email, password_hash, preferred_language) VALUES ('admin', ?, ?, ?, 'fr')");
    $stmt->execute([$name, $email, secure_password_hash($password)]);
    $id = (int)$pdo->lastInsertId();
    $mfa = $pdo->prepare('INSERT INTO admin_mfa (user_id, secret_nonce, secret_ciphertext, enabled) VALUES (?, ?, ?, 1)');
    $mfa->execute([$id, $nonce, $ciphertext]);
    $pdo->commit();

    $encoded = base32_encode_secret($secret);
    $issuer = rawurlencode('LAMARTI COIFFURE');
    $label = rawurlencode($email);
    $uri = "otpauth://totp/{$issuer}:{$label}?secret={$encoded}&issuer={$issuer}&algorithm=SHA1&digits=6&period=30";
    echo "\nAdmin created. Add this secret to your authenticator app now:\n{$encoded}\n\nProvisioning URI:\n{$uri}\n\nKeep this secret private. It will not be shown again.\n";
} catch (Throwable $error) {
    if (isset($pdo) && $pdo->inTransaction()) $pdo->rollBack();
    fwrite(STDERR, "Admin creation failed: " . $error->getMessage() . "\n");
    exit(1);
}
