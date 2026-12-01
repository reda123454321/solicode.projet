<?php
declare(strict_types=1);

/**
 * LAMARTI COIFFURE application bootstrap.
 * Loads private configuration, registers the app namespace and applies baseline headers.
 * Never commit the real .env file or expose server-side exception details to visitors.
 */

define('LAMARTI_ROOT', dirname(__DIR__));

// Load local environment values before reading timezone or database settings.
require_once __DIR__ . '/Config/Environment.php';
\Lamarti\Config\Environment::load(LAMARTI_ROOT . '/.env');

// Resolve Lamarti\\ classes to their matching files inside the app/ directory.
spl_autoload_register(static function (string $class): void {
    $prefix = 'Lamarti\\';

    if (!str_starts_with($class, $prefix)) {
        return;
    }

    $relativeClass = substr($class, strlen($prefix));
    $file = LAMARTI_ROOT . '/app/' . str_replace('\\\\', '/', $relativeClass) . '.php';

    if (is_file($file)) {
        require_once $file;
    }
});

// Use the shop's configured timezone; Casablanca is the local development default.
date_default_timezone_set(getenv('APP_TIMEZONE') ?: 'Africa/Casablanca');

if (PHP_SAPI !== 'cli' && !headers_sent()) {
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
}
