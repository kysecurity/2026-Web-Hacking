<?php
ob_start();
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/security.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

Security::initSecureSession();
Security::setSecurityHeaders();

$fileId = intval($_GET['file_id'] ?? 0);
$postId = intval($_GET['post_id'] ?? 0);

if ($fileId <= 0 || $postId <= 0) {
    http_response_code(400);
    exit('잘못된 요청입니다.');
}

$pdo  = db();
$stmt = $pdo->prepare(
    "SELECT f.* FROM post_files f
     JOIN posts p ON f.post_id = p.id
     WHERE f.id = ? AND f.post_id = ? AND p.is_deleted = 0"
);
$stmt->execute([$fileId, $postId]);
$file = $stmt->fetch();

if (!$file) {
    http_response_code(404);
    exit('파일을 찾을 수 없습니다.');
}

// 경로 탐색 공격 방어 (Path Traversal)
$safeName   = basename($file['saved_name']);
$uploadReal = str_replace(['/', '\\'], DIRECTORY_SEPARATOR, realpath(UPLOAD_DIR));
$filePath   = $uploadReal . DIRECTORY_SEPARATOR . $safeName;
$fileReal   = realpath($filePath);

if (!$fileReal || strpos(str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $fileReal), $uploadReal) !== 0) {
    Security::logSecurity('PATH_TRAVERSAL_ATTEMPT', Security::getClientIP(), "file_id=$fileId");
    http_response_code(403);
    exit('접근이 거부되었습니다.');
}

if (!file_exists($fileReal)) {
    http_response_code(404);
    exit('파일이 존재하지 않습니다.');
}

// 다운로드 카운터 증가
$pdo->prepare("UPDATE post_files SET download_count = download_count + 1 WHERE id = ?")->execute([$fileId]);

// 안전한 파일명으로 다운로드
$originalName = preg_replace('/[^\w\s\-\.\(\)가-힣ㄱ-ㅎㅏ-ㅣ]/u', '_', $file['original_name']);

ob_end_clean();
header('Content-Type: application/octet-stream');
header('Content-Disposition: attachment; filename="' . rawurlencode($originalName) . '"');
header('Content-Length: ' . filesize($fileReal));
header('Cache-Control: no-cache, no-store, must-revalidate');
header('Pragma: no-cache');
header('Expires: 0');
header('X-Content-Type-Options: nosniff');

readfile($fileReal);
exit;
