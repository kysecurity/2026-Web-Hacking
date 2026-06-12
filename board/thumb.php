<?php
ob_start();
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/security.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

Security::initSecureSession();

$fileId = intval($_GET['file_id'] ?? 0);
$postId = intval($_GET['post_id'] ?? 0);

if ($fileId <= 0 || $postId <= 0) { http_response_code(400); exit; }

$pdo  = db();
$stmt = $pdo->prepare(
    "SELECT f.* FROM post_files f
     JOIN posts p ON f.post_id = p.id
     WHERE f.id = ? AND f.post_id = ? AND p.is_deleted = 0"
);
$stmt->execute([$fileId, $postId]);
$file = $stmt->fetch();
if (!$file) { http_response_code(404); exit; }

// 이미지 타입만 허용
$allowed = ['image/jpeg','image/png','image/gif','image/webp'];
if (!in_array($file['mime_type'], $allowed)) { http_response_code(403); exit; }

$safeName   = basename($file['saved_name']);
$uploadReal = rtrim(str_replace(['/', '\\'], DIRECTORY_SEPARATOR, realpath(UPLOAD_DIR)), DIRECTORY_SEPARATOR);
$fileReal   = realpath($uploadReal . DIRECTORY_SEPARATOR . $safeName);

if (!$fileReal || strpos(str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $fileReal), $uploadReal) !== 0) {
    http_response_code(403); exit;
}
if (!file_exists($fileReal)) { http_response_code(404); exit; }

ob_end_clean();
header('Content-Type: ' . $file['mime_type']);
header('Content-Length: ' . filesize($fileReal));
header('Cache-Control: public, max-age=3600');
header('X-Content-Type-Options: nosniff');
readfile($fileReal);
exit;
