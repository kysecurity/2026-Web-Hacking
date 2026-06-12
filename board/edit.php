<?php
// ============================================================
//  게시글 수정
// ============================================================

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/security.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

Security::initSecureSession();
Security::setSecurityHeaders();
Security::requireLogin();

$id  = intval($_GET['id'] ?? 0);
if ($id <= 0) redirect('/board/index.php');

$pdo  = db();
$stmt = $pdo->prepare("SELECT * FROM posts WHERE id = ? AND is_deleted = 0");
$stmt->execute([$id]);
$post = $stmt->fetch();

if (!$post) redirect('/board/index.php', '게시글을 찾을 수 없습니다.', 'error');

// 권한 확인 (본인 또는 관리자만)
if ($post['user_id'] != $_SESSION['user_id'] && !isAdmin()) {
    Security::logSecurity('UNAUTHORIZED_EDIT', Security::getClientIP(), "post_id=$id");
    redirect('/board/view.php?id=' . $id, '수정 권한이 없습니다.', 'error');
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!Security::validateCSRFToken($_POST['csrf_token'] ?? '')) {
        $errors[] = '보안 토큰이 유효하지 않습니다.';
    } else {
        $title   = trim($_POST['title'] ?? '');
        $content = trim($_POST['content'] ?? '');

        if (empty($title))   $errors[] = '제목을 입력해주세요.';
        if (empty($content)) $errors[] = '내용을 입력해주세요.';
        if (Security::checkSQLInjection($title)) {
            $errors[] = '제목에 허용되지 않는 문자가 포함되어 있습니다.';
        }

        // 파일 업로드 처리
        if (!empty($_FILES['attachment']['name'])) {
            $fileErrors = Security::validateFileUpload($_FILES['attachment']);
            if ($fileErrors) $errors = array_merge($errors, $fileErrors);
        }

        if (empty($errors)) {
            $pdo->beginTransaction();
            try {
                $pdo->prepare("UPDATE posts SET title = ?, content = ?, updated_at = NOW() WHERE id = ?")->execute([$title, $content, $id]);

                if (!empty($_FILES['attachment']['name'])) {
                    $safeName = Security::generateSafeFilename($_FILES['attachment']['name']);
                    if (move_uploaded_file($_FILES['attachment']['tmp_name'], UPLOAD_DIR . $safeName)) {
                        $pdo->prepare(
                            "INSERT INTO post_files (post_id, original_name, saved_name, file_size, mime_type, created_at)
                             VALUES (?, ?, ?, ?, ?, NOW())"
                        )->execute([$id, $_FILES['attachment']['name'], $safeName, $_FILES['attachment']['size'], $_FILES['attachment']['type']]);
                        $pdo->prepare("UPDATE posts SET has_file = 1 WHERE id = ?")->execute([$id]);
                    }
                }

                $pdo->commit();
                redirect("/board/view.php?id=$id", '게시글이 수정되었습니다.', 'success');
            } catch (Exception $e) {
                $pdo->rollBack();
                $errors[] = '수정 중 오류가 발생했습니다.';
            }
        }
    }
}

$pageTitle = '게시글 수정';
include __DIR__ . '/../includes/header.php';
?>

<div class="container py-4">
    <div class="row justify-content-center">
        <div class="col-lg-9">
            <div class="d-flex align-items-center mb-4">
                <a href="/board/view.php?id=<?= $id ?>" class="btn btn-outline-secondary btn-sm me-3">
                    <i class="fas fa-arrow-left"></i>
                </a>
                <h5 class="fw-bold mb-0"><i class="fas fa-edit text-primary me-2"></i>게시글 수정</h5>
            </div>

            <?php if ($errors): ?>
            <div class="alert alert-danger">
                <ul class="mb-0 ps-3">
                    <?php foreach ($errors as $err): ?>
                    <li><?= e($err) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
            <?php endif; ?>

            <div class="card shadow-sm">
                <div class="card-body p-4">
                    <form method="POST" action="" enctype="multipart/form-data">
                        <?= Security::csrfField() ?>

                        <div class="mb-3">
                            <label class="form-label fw-medium">제목 <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" name="title"
                                   value="<?= e(isset($_POST['title']) ? $_POST['title'] : $post['title']) ?>"
                                   maxlength="200" required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-medium">내용 <span class="text-danger">*</span></label>
                            <textarea class="form-control" name="content" rows="12" maxlength="50000" required><?= e(isset($_POST['content']) ? $_POST['content'] : $post['content']) ?></textarea>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-medium">추가 첨부파일</label>
                            <input type="file" class="form-control" name="attachment">
                            <div class="form-text">최대 5MB | 허용: <?= implode(', ', ALLOWED_EXTENSIONS) ?></div>
                        </div>

                        <div class="d-flex gap-2">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save me-1"></i>수정 완료
                            </button>
                            <a href="/board/view.php?id=<?= $id ?>" class="btn btn-outline-secondary">취소</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
