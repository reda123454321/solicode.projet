<?php
declare(strict_types=1);

/**
 * Streams approved media from private application storage.
 * A storage key is never accepted directly from the browser.
 */

require_once dirname(__DIR__) . '/app/bootstrap.php';

use Lamarti\Database\Connection;
use Lamarti\Security\Auth;

$mediaId = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT);
if (!$mediaId) {
    http_response_code(404);
    exit;
}

$statement = Connection::get()->prepare(
    'SELECT owner_id, storage_key, mime_type, visibility, status
     FROM media_assets WHERE id = :id LIMIT 1'
);
$statement->execute(['id' => $mediaId]);
$asset = $statement->fetch(PDO::FETCH_ASSOC);

if (!$asset || $asset['status'] !== 'published') {
    http_response_code(404);
    exit;
}

if ($asset['visibility'] !== 'public') {
    $user = Auth::user();
    if (!$user || ($user['role'] !== 'admin' && (int) $user['id'] !== (int) ($asset['owner_id'] ?? 0))) {
        http_response_code(403);
        exit;
    }
}

$allowedMimeTypes = ['image/jpeg', 'image/png', 'image/webp', 'video/mp4', 'video/webm'];
if (!in_array($asset['mime_type'], $allowedMimeTypes, true)) {
    http_response_code(415);
    exit;
}

$filePath = dirname(__DIR__) . '/storage/media/' . basename($asset['storage_key']);
if (!is_file($filePath)) {
    http_response_code(404);
    exit;
}

header('Content-Type: ' . $asset['mime_type']);
header('X-Content-Type-Options: nosniff');
header($asset['visibility'] === 'public' ? 'Cache-Control: public, max-age=86400' : 'Cache-Control: private, no-store');
header('Content-Length: ' . filesize($filePath));
readfile($filePath);
