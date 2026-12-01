<?php
declare(strict_types=1);

/**
 * Create an Admin account from the command line only.
 * Usage: php bin/create-admin.php "Admin Name" admin@example.com
 * The password is requested interactively and is never stored in source control.
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require_once dirname(__DIR__) . '/app/bootstrap.php';

use Lamarti\Database\Connection;

$name = trim($argv[1] ?? '');
$email = strtolower(trim($argv[2] ?? ''));

if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    fwrite(STDERR, "Usage: php bin/create-admin.php \"Admin Name\" admin@example.com\n");
    exit(1);
}

fwrite(STDOUT, 'New Admin password (12+ characters): ');
$password = trim((string) fgets(STDIN));

if (strlen($password) < 12) {
    fwrite(STDERR, "Password must contain at least 12 characters.\n");
    exit(1);
}

$algorithm = defined('PASSWORD_ARGON2ID') ? PASSWORD_ARGON2ID : PASSWORD_DEFAULT;
$adminCount = (int) Connection::get()->query("SELECT COUNT(*) FROM users WHERE role = 'admin'")->fetchColumn();
$isFirstAdmin = $adminCount === 0;
$statement = Connection::get()->prepare(
    'INSERT INTO users (full_name, email, password_hash, role, status, is_super_admin)
     VALUES (:name, :email, :hash, \'admin\', \'active\', :super_admin)'
);
$statement->execute([
    'name' => $name,
    'email' => $email,
    'hash' => password_hash($password, $algorithm),
    'super_admin' => $isFirstAdmin ? 1 : 0,
]);

fwrite(STDOUT, $isFirstAdmin ? "First Admin created as super-admin.\n" : "Admin account created with no permissions; a super-admin must grant access.\n");
fwrite(STDOUT, "Enroll MFA before signing in.\n");
