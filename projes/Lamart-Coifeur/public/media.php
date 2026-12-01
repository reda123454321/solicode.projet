<?php
declare(strict_types=1);
require dirname(__DIR__) . '/app/bootstrap.php';

$id=(int)($_GET['id'] ?? 0);
if ($id<1) { http_response_code(404); exit; }
$stmt=db()->prepare("SELECT storage_key,mime_type FROM media_items WHERE id=? AND visibility='public' AND status='published' LIMIT 1");
$stmt->execute([$id]);
$item=$stmt->fetch();
if (!$item || !preg_match('/^[a-f0-9]{48}\.(jpg|png|webp|mp4|webm)$/',$item['storage_key'])) {
    http_response_code(404);
    exit;
}
$storage=realpath(dirname(__DIR__).'/storage/media');
$file=realpath(dirname(__DIR__).'/storage/media/'.$item['storage_key']);
if (!$storage || !$file || !str_starts_with($file,$storage.DIRECTORY_SEPARATOR) || !is_file($file)) {
    http_response_code(404);
    exit;
}
$allowed=['image/jpeg','image/png','image/webp','video/mp4','video/webm'];
if (!in_array($item['mime_type'],$allowed,true)) { http_response_code(415); exit; }
header('Content-Type: '.$item['mime_type']);
header('Content-Length: '.(string)filesize($file));
header('X-Content-Type-Options: nosniff');
header('Cache-Control: public, max-age=86400');
readfile($file);
