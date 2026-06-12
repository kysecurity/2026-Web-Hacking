<?php
// ============================================================
//  게시글 상세 보기 + 댓글 + 파일 다운로드
// ============================================================

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/security.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

Security::initSecureSession();
Security::setSecurityHeaders();

$id = intval($_GET['id'] ?? 0);
if ($id <= 0) redirect('/board/index.php');

$pdo = db();

// 게시글 조회
$stmt = $pdo->prepare(
    "SELECT p.*, u.username FROM posts p
     JOIN users u ON p.user_id = u.id
     WHERE p.id = ? AND p.is_deleted = 0"
);
$stmt->execute([$id]);
$post = $stmt->fetch();
if (!$post) redirect('/board/index.php', '존재하지 않는 게시글입니다.', 'error');

// 조회수 증가 (같은 세션에서 중복 증가 방지)
if (!isset($_SESSION['viewed_posts'][$id])) {
    $pdo->prepare("UPDATE posts SET views = views + 1 WHERE id = ?")->execute([$id]);
    $_SESSION['viewed_posts'][$id] = true;
    $post['views']++;
}

// 첨부파일
$files = $pdo->prepare("SELECT * FROM post_files WHERE post_id = ? ORDER BY id ASC");
$files->execute([$id]);
$attachments = $files->fetchAll();

// 댓글
$comments = $pdo->prepare(
    "SELECT c.*, u.username FROM comments c
     JOIN users u ON c.user_id = u.id
     WHERE c.post_id = ? AND c.is_deleted = 0
     ORDER BY c.id ASC"
);
$comments->execute([$id]);
$commentList = $comments->fetchAll();

// 댓글 작성
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['comment_submit'])) {
    Security::requireLogin();
    if (!Security::validateCSRFToken($_POST['csrf_token'] ?? '')) {
        $_SESSION['flash_message'] = '보안 토큰이 유효하지 않습니다.';
        $_SESSION['flash_type'] = 'error';
    } else {
        $content = trim($_POST['comment_content'] ?? '');
        if (empty($content)) {
            $_SESSION['flash_message'] = '댓글 내용을 입력해주세요.';
            $_SESSION['flash_type'] = 'error';
        } elseif (strlen($content) > 1000) {
            $_SESSION['flash_message'] = '댓글은 1000자 이내로 입력해주세요.';
            $_SESSION['flash_type'] = 'error';
        } else {
            $pdo->prepare("INSERT INTO comments (post_id, user_id, content, created_at) VALUES (?, ?, ?, NOW())")
                ->execute([$id, $_SESSION['user_id'], $content]);
        }
    }
    header("Location: /board/view.php?id=$id#comments");
    exit;
}

// 이전/다음 글
$prev = $pdo->prepare("SELECT id, title FROM posts WHERE id > ? AND is_deleted = 0 ORDER BY id ASC LIMIT 1");
$prev->execute([$id]);
$prevPost = $prev->fetch();

$next = $pdo->prepare("SELECT id, title FROM posts WHERE id < ? AND is_deleted = 0 ORDER BY id DESC LIMIT 1");
$next->execute([$id]);
$nextPost = $next->fetch();

$isOwner = isLoggedIn() && $_SESSION['user_id'] == $post['user_id'];

$pageTitle = e($post['title']);
include __DIR__ . '/../includes/header.php';
?>

<div class="container py-4">
    <div class="row justify-content-center">
        <div class="col-lg-9">
            <!-- 뒤로가기 -->
            <div class="mb-3">
                <a href="/board/index.php" class="btn btn-outline-secondary btn-sm">
                    <i class="fas fa-arrow-left me-1"></i>목록으로
                </a>
            </div>

            <!-- 게시글 -->
            <div class="card shadow-sm mb-3">
                <div class="card-header bg-white">
                    <h5 class="fw-bold mb-2"><?= e($post['title']) ?></h5>
                    <div class="d-flex flex-wrap gap-3 text-muted small">
                        <span><i class="fas fa-user me-1"></i><?= e($post['username']) ?></span>
                        <span><i class="fas fa-calendar me-1"></i><?= formatDate($post['created_at']) ?></span>
                        <span><i class="fas fa-eye me-1"></i>조회 <?= number_format($post['views']) ?></span>
                        <?php if ($post['has_file']): ?>
                        <span><i class="fas fa-paperclip me-1"></i>첨부 <?= count($attachments) ?>개</span>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="card-body">
                    <div class="post-content">
                        <?= nl2br(e($post['content'])) ?>
                    </div>

                    <!-- 첨부파일 -->
                    <?php if ($attachments):
                        $imageTypes = ['image/jpeg','image/png','image/gif','image/webp'];
                        $images = array_filter($attachments, fn($f) => in_array($f['mime_type'], $imageTypes));
                        $others = array_filter($attachments, fn($f) => !in_array($f['mime_type'], $imageTypes));
                    ?>

                    <!-- 이미지 인라인 표시 -->
                    <?php if ($images): ?>
                    <div class="mt-4 d-flex flex-wrap gap-2">
                        <?php foreach ($images as $file): ?>
                        <a href="/board/download.php?file_id=<?= $file['id'] ?>&post_id=<?= $id ?>" target="_blank">
                            <img src="/board/thumb.php?file_id=<?= $file['id'] ?>&post_id=<?= $id ?>"
                                 alt="<?= e($file['original_name']) ?>"
                                 style="max-width:100%; max-height:480px; border-radius:8px; border:1px solid #eee; cursor:zoom-in;">
                        </a>
                        <?php endforeach; ?>
                    </div>
                    <?php endif; ?>

                    <!-- 일반 파일 다운로드 -->
                    <?php if ($others): ?>
                    <div class="mt-3 pt-3 border-top">
                        <p class="fw-medium text-muted small mb-2"><i class="fas fa-paperclip me-1"></i>첨부파일</p>
                        <?php foreach ($others as $file): ?>
                        <a href="/board/download.php?file_id=<?= $file['id'] ?>&post_id=<?= $id ?>"
                           class="btn btn-outline-secondary btn-sm me-2 mb-1">
                            <i class="fas fa-download me-1"></i>
                            <?= e($file['original_name']) ?>
                            <span class="text-muted">(<?= formatFileSize($file['file_size']) ?>)</span>
                        </a>
                        <?php endforeach; ?>
                    </div>
                    <?php endif; ?>

                    <?php endif; ?>
                </div>

                <!-- 수정/삭제 버튼 -->
                <?php if ($isOwner || isAdmin()): ?>
                <div class="card-footer bg-white text-end">
                    <a href="/board/edit.php?id=<?= $id ?>" class="btn btn-outline-primary btn-sm me-2">
                        <i class="fas fa-edit me-1"></i>수정
                    </a>
                    <form action="/board/delete.php" method="POST" class="d-inline"
                          onsubmit="return confirm('정말 삭제하시겠습니까?')">
                        <?= Security::csrfField() ?>
                        <input type="hidden" name="id" value="<?= $id ?>">
                        <button type="submit" class="btn btn-outline-danger btn-sm">
                            <i class="fas fa-trash me-1"></i>삭제
                        </button>
                    </form>
                </div>
                <?php endif; ?>
            </div>

            <!-- 이전/다음 글 -->
            <div class="card shadow-sm mb-3">
                <div class="list-group list-group-flush">
                    <?php if ($prevPost): ?>
                    <a href="/board/view.php?id=<?= $prevPost['id'] ?>" class="list-group-item list-group-item-action">
                        <small class="text-muted me-2">▲ 다음글</small><?= e($prevPost['title']) ?>
                    </a>
                    <?php endif; ?>
                    <?php if ($nextPost): ?>
                    <a href="/board/view.php?id=<?= $nextPost['id'] ?>" class="list-group-item list-group-item-action">
                        <small class="text-muted me-2">▼ 이전글</small><?= e($nextPost['title']) ?>
                    </a>
                    <?php endif; ?>
                </div>
            </div>

            <!-- 댓글 섹션 -->
            <div id="comments" class="card shadow-sm">
                <div class="card-header bg-white">
                    <h6 class="fw-bold mb-0">
                        <i class="fas fa-comment-dots text-success me-2"></i>
                        댓글 <span class="text-success"><?= count($commentList) ?></span>
                    </h6>
                </div>
                <div class="card-body">
                    <!-- 댓글 목록 -->
                    <?php if (empty($commentList)): ?>
                    <p class="text-muted text-center py-3">첫 번째 댓글을 남겨보세요!</p>
                    <?php else: ?>
                    <?php foreach ($commentList as $c): ?>
                    <div class="comment-item mb-3 pb-3 border-bottom">
                        <div class="d-flex justify-content-between">
                            <span class="fw-medium small"><?= e($c['username']) ?></span>
                            <span class="text-muted small"><?= timeAgo($c['created_at']) ?></span>
                        </div>
                        <p class="mb-0 mt-1"><?= nl2br(e($c['content'])) ?></p>
                    </div>
                    <?php endforeach; ?>
                    <?php endif; ?>

                    <!-- 댓글 작성 -->
                    <?php if (isLoggedIn()): ?>
                    <form method="POST" action="" class="mt-3">
                        <?= Security::csrfField() ?>
                        <input type="hidden" name="comment_submit" value="1">
                        <div class="input-group">
                            <textarea class="form-control" name="comment_content"
                                      placeholder="댓글을 입력해주세요..." rows="2"
                                      maxlength="1000" required></textarea>
                            <button type="submit" class="btn btn-success">등록</button>
                        </div>
                    </form>
                    <?php else: ?>
                    <div class="alert alert-light text-center mt-3">
                        <a href="/auth/login.php" class="text-success">로그인</a> 후 댓글을 작성할 수 있습니다.
                    </div>
                    <?php endif; ?>
                </div>
            </div>

        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
