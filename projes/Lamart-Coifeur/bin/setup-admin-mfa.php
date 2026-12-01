<?php
declare(strict_types=1);

/**
 * Enroll an existing Admin in TOTP MFA.
 * Usage: php bin/setup-admin-mfa.php admin@example.com
 * Keep the displayed secret private and add a fresh random APP_KEY to .env.
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require_once dirname(__DIR__) . '/app/bootstrap.php';

use Lamarti\Database\Connection;
use Lamarti\Security\Totp;

$email = strtolower(trim($argv[1] ?? ''));
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    fwrite(STDERR, "Usage: php bin/setup-admin-mfa.php admin@example.com\n");
    exit(1);
}

$pdo = Connection::get();
$userQuery = $pdo->prepare('SELECT id, email, role FROM users WHERE email = :email LIMIT 1');
$userQuery->execute(['email' => $email]);
$user = $userQuery->fetch(PDO::FETCH_ASSOC);

if (!$user || $user['role'] !== 'admin') {
    fwrite(STDERR, "No Admin account was found for that email.\n");
    exit(1);
}

$secret = Totp::generateSecret();
$encrypted = Totp::encryptSecret($secret);

$pdo->beginTransaction();
try {
    $save = $pdo->prepare(
        'INSERT INTO admin_mfa (user_id, secret_ciphertext, enabled_at)
         VALUES (:user, :secret, NOW())
         ON DUPLICATE KEY UPDATE secret_ciphertext = VALUES(secret_ciphertext), enabled_at = NOW()'
    );
    $save->execute(['user' => $user['id'], 'secret' => $encrypted]);

    $enable = $pdo->prepare('UPDATE users SET mfa_enabled = 1 WHERE id = :id');
    $enable->execute(['id' => $user['id']]);
    $pdo->commit();
} catch (Throwable $exception) {
    $pdo->rollBack();
    throw $exception;
}

fwrite(STDOUT, "Admin MFA has been enabled.\n");
fwrite(STDOUT, "Add a random 64-character hex APP_KEY to the project .env before using MFA.\n");
fwrite(STDOUT, "Authenticator secret: " . $secret . "\n");
fwrite(STDOUT, "Provisioning URI: " . Totp::provisioningUri($secret, $email) . "\n");
fwrite(STDOUT, "Store the secret safely; it will not be displayed again.\n");
