<?php
declare(strict_types=1);

require __DIR__ . '/../app/bootstrap.php';
require __DIR__ . '/../app/Security.php';

$token = csrf_token();
assert(strlen($token) === 64);
assert(hash_equals($token, csrf_token()));

$hash = password_hash('Lamarti-Test-Password-2026', PASSWORD_ARGON2ID);
assert(password_verify('Lamarti-Test-Password-2026', $hash));
assert(!password_verify('wrong-password', $hash));

login_user([
    'id' => 7,
    'full_name' => 'Test Client',
    'email' => 'test@example.invalid',
    'role' => 'client',
]);
assert(current_user()['role'] === 'client');
assert((int)current_user()['id'] === 7);

logout_user();
echo "LAMARTI security smoke checks passed.\n";
