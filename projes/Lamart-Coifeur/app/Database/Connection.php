<?php
declare(strict_types=1);

namespace Lamarti\\Database;

use PDO;
use PDOException;
use RuntimeException;

/**
 * Creates one reusable PDO connection for the current PHP request.
 * All application queries must use prepared statements through this connection.
 */
final class Connection
{
    private static ?PDO $connection = null;

    public static function get(): PDO
    {
        if (self::$connection instanceof PDO) {
            return self::$connection;
        }

        $host = getenv('DB_HOST') ?: '127.0.0.1';
        $port = getenv('DB_PORT') ?: '3306';
        $database = getenv('DB_DATABASE') ?: 'lamarti_coiffure';
        $username = getenv('DB_USERNAME') ?: 'root';
        $password = getenv('DB_PASSWORD') ?: '';

        $dsn = sprintf(
            'mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
            $host,
            $port,
            $database
        );

        try {
            self::$connection = new PDO($dsn, $username, $password, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
                PDO::ATTR_STRINGIFY_FETCHES => false,
            ]);
        } catch (PDOException $exception) {
            // Log technical details on the server; never expose credentials or SQL to visitors.
            error_log('[LAMARTI] Database connection failed: ' . $exception->getMessage());
            throw new RuntimeException('The service is temporarily unavailable.', 0, $exception);
        }

        return self::$connection;
    }

    private function __construct()
    {
    }
}
