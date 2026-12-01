<?php
declare(strict_types=1);

/**
 * LAMARTI COIFFURE application bootstrap.
 * Keep secrets outside source control. This file intentionally contains no credentials.
 */

// Absolute project path used by backend modules and configuration loading.
define('LAMARTI_ROOT', dirname(__DIR__));

// Use the shop's configured timezone; Casablanca is the safe local development default.
date_default_timezone_set(getenv('APP_TIMEZONE') ?: 'Africa/Casablanca');

if (PHP_SAPI !== 'cli' && !headers_sent()) {
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
}
