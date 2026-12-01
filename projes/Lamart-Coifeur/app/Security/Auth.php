<?php
declare(strict_types=1);

namespace Lamarti\Security;

use Lamarti\Database\Connection;
use PDO;

/**
 * Reads the authenticated account from the server-side session.
 * Never accept a user ID or role from browser input as proof of identity.
 */
final class Auth
{
    public static function user(): ?array
    {
        Session::start();
        $userId = $_SESSION['user_id'] ?? null;

        if (!is_int($userId) && !ctype_digit((string) $userId)) {
            return null;
        }

        $statement = Connection::get()->prepare(
            'SELECT id, full_name, email, phone, role, status, is_super_admin FROM users WHERE id = :id LIMIT 1'
        );
        $statement->execute(['id' => (int) $userId]);
        $user = $statement->fetch(PDO::FETCH_ASSOC);

        if (!$user || $user['status'] !== 'active') {
            unset($_SESSION['user_id']);
            return null;
        }

        return $user;
    }

    public static function requireUser(): array
    {
        $user = self::user();

        if (!$user) {
            \Lamarti\Http\JsonResponse::error('Authentication is required.', 401);
        }

        return $user;
    }

    public static function requireRole(string ...$roles): array
    {
        $user = self::requireUser();

        if (!in_array($user['role'], $roles, true)) {
            \Lamarti\Http\JsonResponse::error('You are not allowed to perform this action.', 403);
        }

        return $user;
    }

    private function __construct()
    {
    }
}
