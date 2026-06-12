<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/security.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

Security::initSecureSession();
Security::setSecurityHeaders();
Security::requireAdmin();

$pdo = db();

// 삭제 처리
if ($_SERVER['REQUEST_METHOD'] === 'POST' && Security::validateCSRFToken($_POST['csrf_token'] ?? '')) {
    $postId = intval($_POST['post_id'] ?? 0);
    if ($postId > 0) {
        $pdo->prepare("UPDATE posts SET is_deleted = 1 WHERE id = ?")->execute([$postId]);
        Security::logSecurity('ADMIN_POST_DELETE', Security::getClientIP(), "post_id=$postId");
        redirect('/admin/posts.php', '게시글이 삭제되었습니다.', 'success');
    }
}

$page  = max(1, intval($_GET['page'] ?? 1));
$total = (int)$pdo->query("SELECT COUNT(*) FROM posts")->fetchColumn();
$pageInfo = getPagination($total, $page, 20, '/admin/posts.php');

$stmt = $pdo->prepare(
    "SELECT p.id, p.title, p.views, p.is_deleted, p.created_at, u.username
     FROM posts p JOIN users u ON p.user_id = u.id
     ORDER BY p.id DESC LIMIT ? OFFSET ?"
);
$stmt->execute([$pageInfo['per_page'], $pageInfo['offset']]);
$posts = $stmt->fetchAll();

$pageTitle = '게시글 관리';
include __DIR__ . '/../includes/header.php';
?>

<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h5 class="fw-bold mb-0"><i class="fas fa-list text-secondary me-2"></i>게시글 관리</h5>
        <a href="/admin/dashboard.php" class="btn btn-outline-secondary btn-sm"><i class="fas fa-arrow-left me-1"></i>대시보드</a>
    </div>

    <div class="card shadow-sm">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead class="table-dark">
                    <tr><th>#</th><th>제목</th><th>작성자</th><th>조회</th><th>상태</th><th>작성일</th><th>관리</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($posts as $p): ?>
                    <tr class="<?= $p['is_deleted'] ? 'table-secondary' : '' ?>">
                        <td class="small"><?= $p['id'] ?></td>
                        <td>
                            <a href="/board/view.php?id=<?= $p['id'] ?>" class="text-decoration-none" target="_blank">
                                <?= e($p['title']) ?>
                            </a>
                        </td>
                        <td><?= e($p['username']) ?></td>
                        <td><?= number_format($p['views']) ?></td>
                        <td>
                            <span class="badge <?= $p['is_deleted'] ? 'bg-danger' : 'bg-success' ?>">
                                <?= $p['is_deleted'] ? '삭제됨' : '정상' ?>
                            </span>
                        </td>
                        <td class="small"><?= formatDate($p['created_at'], 'Y.m.d') ?></td>
                        <td>
                            <?php if (!$p['is_deleted']): ?>
                            <form method="POST" class="d-inline" onsubmit="return confirm('삭제하시겠습니까?')">
                                <?= Security::csrfField() ?>
                                <input type="hidden" name="post_id" value="<?= $p['id'] ?>">
                                <button class="btn btn-danger btn-sm">삭제</button>
                            </form>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
    <div class="mt-3"><?= renderPagination($pageInfo) ?></div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
