<?php
declare(strict_types=1);

namespace Lamarti\Services;

use Lamarti\Database\Connection;
use Lamarti\Security\Session;
use PDO;
use RuntimeException;

/**
 * Handles Client registration and email/password authentication.
 * Admin accounts are provisioned separately through a CLI command.
 */
final class AuthService
{
    public static function register(array $input): array
    {
        $name = trim((string) ($input['full_name'] ?? ''));
        $email = strtolower(trim((string) ($input['email'] ?? '')));
        $phone = trim((string) ($input['phone'] ?? ''));
        $password = (string) ($input['password'] ?? '');

        if (mb_strlen($name) < 2 || mb_strlen($name) > 160) {
            throw new RuntimeException('Enter a name between 2 and 160 characters.');
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 190) {
            throw new RuntimeException('Enter a valid email address.');
        }

        if (strlen($password) < 12 || strlen($password) > 200) {
            throw new RuntimeException('Your password must contain at least 12 characters.');
        }

        if ($phone !== '' && !preg_match('/^[+0-9() .-]{7,32}$/', $phone)) {
            throw new RuntimeException('Enter a valid phone number.');
        }

        $pdo = Connection::get();
        $statement = $pdo->prepare(
            'INSERT INTO users (full_name, email, phone, password_hash, role, status)
             VALUES (:name, :email, :phone, :password, \'client\', \'active\')'
        );

        try {
            $statement->execute([
                'name' => $name,
                'email' => $email,
                'phone' => $phone !== '' ? $phone : null,
                'password' => self::hashPassword($password),
            ]);
        } catch (\PDOException $exception) {
            if ($exception->getCode() === '23000') {
                throw new RuntimeException('An account with this email already exists.');
            }
            throw $exception;
        }

        Session::regenerate();
        $_SESSION['user_id'] = (int) $pdo->lastInsertId();

        return self::publicUser((int) $_SESSION['user_id']);
    }

    public static function login(string $email, string $password): array
    {
        $email = strtolower(trim($email));

        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || $password === '') {
            throw new RuntimeException('The email or password is incorrect.');
        }

        $pdo = Connection::get();
        $statement = $pdo->prepare(
            'SELECT id, password_hash, role, status, mfa_enabled
             FROM users WHERE email = :email LIMIT 1'
        );
        $statement->execute(['email' => $email]);
        $user = $statement->fetch(PDO::FETCH_ASSOC);

        // Use a dummy hash verification to reduce account-enumeration timing differences.
        $hash = $user['password_hash'] ?? password_hash(bin2hex(random_bytes(16)), PASSWORD_DEFAULT);

        if (!$user || !password_verify($password, $hash) || $user['status'] !== 'active') {
            throw new RuntimeException('The email or password is incorrect.');
        }

        if ($user['role'] === 'admin' && (int) $user['mfa_enabled'] === 1) {
            throw new RuntimeException('Admin MFA is enabled but the MFA challenge flow must be configured before this account can sign in.');
        }

        Session::regenerate();
        $_SESSION['user_id'] = (int) $user['id'];

        if (password_needs_rehash($user['password_hash'], self::passwordAlgorithm())) {
            $update = $pdo->prepare('UPDATE users SET password_hash = :hash WHERE id = :id');
            $update->execute([
                'hash' => self::hashPassword($password),
                'id' => (int) $user['id'],
            ]);
        }

        return self::publicUser((int) $user['id']);
    }

    public static function logout(): void
    {
        Session::destroy();
    }

    private static function publicUser(int $id): array
    {
        $statement = Connection::get()->prepare(
            'SELECT id, full_name, email, phone, role FROM users WHERE id = :id LIMIT 1'
        );
        $statement->execute(['id' => $id]);

        return $statement->fetch(PDO::FETCH_ASSOC) ?: [];
    }

    private static function passwordAlgorithm(): string|int
    {
        return defined('PASSWORD_ARGON2ID') ? PASSWORD_ARGON2ID : PASSWORD_DEFAULT;
    }

    private static function hashPassword(string $password): string
    {
        return password_hash($password, self::passwordAlgorithm());
    }
}
