<?php
declare(strict_types=1);

namespace Lamarti\\Security;

/**
 * Provides session-bound CSRF tokens for state-changing forms and requests.
 */
final class Csrf
{
    public static function token(): string
    {
        Session::start();

        if (!isset($_SESSION['_csrf_token']) || !is_string($_SESSION['_csrf_token'])) {
            $_SESSION['_csrf_token'] = bin2hex(random_bytes(32));
        }

        return $_SESSION['_csrf_token'];
    }

    public static function isValid(?string $submittedToken): bool
    {
        Session::start();

        $storedToken = $_SESSION['_csrf_token'] ?? null;

        return is_string($storedToken)
            && is_string($submittedToken)
            && $submittedToken !== ''
            && hash_equals($storedToken, $submittedToken);
    }

    public static function rotate(): string
    {
        Session::start();
        $_SESSION['_csrf_token'] = bin2hex(random_bytes(32));

        return $_SESSION['_csrf_token'];
    }

    private function __construct()
    {
    }
}
