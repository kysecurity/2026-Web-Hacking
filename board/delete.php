<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/security.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

Security::initSecureSession();
Security::requireLogin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect('/board/index.php');
if (!Security::validateCSRFToken($_POST['csrf_token'] ?? '')) redirect('/board/index.php', '보안 토큰 오류', 'error');

$id = intval($_POST['id'] ?? 0);
if ($id <= 0) redirect('/board/index.php');

$pdo = db();
$stmt = $pdo->prepare("SELECT user_id FROM posts WHERE id = ? AND is_deleted = 0");
$stmt->execute([$id]);
$post = $stmt->fetch();

if (!$post) redirect('/board/index.php', '게시글을 찾을 수 없습니다.', 'error');

if ($post['user_id'] != $_SESSION['user_id'] && !isAdmin()) {
    Security::logSecurity('UNAUTHORIZED_DELETE', Security::getClientIP(), "post_id=$id");
    redirect('/board/view.php?id=' . $id, '삭제 권한이 없습니다.', 'error');
}

// 소프트 삭제 (실제 데이터는 보존)
$pdo->prepare("UPDATE posts SET is_deleted = 1, deleted_at = NOW() WHERE id = ?")->execute([$id]);
Security::logSecurity('POST_DELETE', Security::getClientIP(), "post_id=$id by user_id={$_SESSION['user_id']}");

redirect('/board/index.php', '게시글이 삭제되었습니다.', 'success');
