<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/app/bootstrap.php';

use Lamarti\Database\Connection;
use Lamarti\Security\Csrf;
use Lamarti\Security\Session;

assert(class_exists(Connection::class), 'The PDO connection class must autoload.');
assert(class_exists(Session::class), 'The session security class must autoload.');

$token = Csrf::token();
if (strlen($token) !== 64 || !Csrf::isValid($token)) {
    throw new RuntimeException('CSRF token generation or validation failed.');
}

if (Csrf::isValid('invalid-token')) {
    throw new RuntimeException('An invalid CSRF token was accepted.');
}

Csrf::rotate();
if (Csrf::isValid($token)) {
    throw new RuntimeException('A rotated CSRF token must invalidate the previous token.');
}

Session::destroy();

echo "LAMARTI backend security smoke checks passed.\n";
