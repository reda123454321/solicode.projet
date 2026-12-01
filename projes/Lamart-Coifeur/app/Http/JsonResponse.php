<?php
declare(strict_types=1);

namespace Lamarti\Http;

/**
 * Sends consistent JSON responses and stops the current request.
 */
final class JsonResponse
{
    public static function send(array $data, int $status = 200): never
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store, private');
        echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }

    public static function error(string $message, int $status = 400, array $details = []): never
    {
        self::send(['success' => false, 'message' => $message] + $details, $status);
    }

    private function __construct()
    {
    }
}
