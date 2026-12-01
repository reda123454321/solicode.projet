<?php
declare(strict_types=1);

/**
 * Grant one permission to an existing Admin account.
 * Usage: php bin/grant-admin-permission.php root@example.com staff@example.com appointments.view
 * The actor must be an enrolled super-admin. Never expose this script through the web root.
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require_once dirname(__DIR__) . '/app/bootstrap.php';

use Lamarti\Database\Connection;

$actorEmail = strtolower(trim($argv[1] ?? ''));
$targetEmail = strtolower(trim($argv[2] ?? ''));
$permissionKey = trim($argv[3] ?? '');

if (!filter_var($actorEmail, FILTER_VALIDATE_EMAIL)
    || !filter_var($targetEmail, FILTER_VALIDATE_EMAIL)
    || $permissionKey === '') {
    fwrite(STDERR, "Usage: php bin/grant-admin-permission.php superadmin@example.com admin@example.com permission.key\n");
    exit(1);
}

$pdo = Connection::get();
$actorQuery = $pdo->prepare(
    'SELECT id, is_super_admin, mfa_enabled FROM users WHERE email = :email AND role = \'admin\' LIMIT 1'
);
$actorQuery->execute(['email' => $actorEmail]);
$actor = $actorQuery->fetch(PDO::FETCH_ASSOC);

if (!$actor || (int) $actor['is_super_admin'] !== 1 || (int) $actor['mfa_enabled'] !== 1) {
    fwrite(STDERR, "The acting account must be an Admin super-admin with MFA enrolled.\n");
    exit(1);
}

$targetQuery = $pdo->prepare('SELECT id FROM users WHERE email = :email AND role = \'admin\' LIMIT 1');
$targetQuery->execute(['email' => $targetEmail]);
$targetId = $targetQuery->fetchColumn();

$permissionQuery = $pdo->prepare('SELECT id FROM admin_permissions WHERE permission_key = :permission LIMIT 1');
$permissionQuery->execute(['permission' => $permissionKey]);
$permissionId = $permissionQuery->fetchColumn();

if (!$targetId || !$permissionId) {
    fwrite(STDERR, "The target Admin or permission key was not found.\n");
    exit(1);
}

$grant = $pdo->prepare(
    'INSERT IGNORE INTO admin_user_permissions (user_id, permission_id)
     VALUES (:user, :permission)'
);
$grant->execute(['user' => $targetId, 'permission' => $permissionId]);

fwrite(STDOUT, "Permission granted successfully.\n");
