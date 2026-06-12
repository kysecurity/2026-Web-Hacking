<?php
// ============================================================
//  게시글 작성 (파일 업로드 포함)
// ============================================================

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/security.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

Security::initSecureSession();
Security::setSecurityHeaders();
Security::requireLogin();

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!Security::validateCSRFToken($_POST['csrf_token'] ?? '')) {
        $errors[] = '보안 토큰이 유효하지 않습니다.';
    } else {
        $title   = trim($_POST['title'] ?? '');
        $content = trim($_POST['content'] ?? '');

        // 입력값 검증
        if (empty($title))   $errors[] = '제목을 입력해주세요.';
        elseif (strlen($title) > 200) $errors[] = '제목은 200자 이내로 입력해주세요.';

        if (empty($content)) $errors[] = '내용을 입력해주세요.';
        elseif (strlen($content) > 50000) $errors[] = '내용이 너무 깁니다.';

        // SQL 인젝션 체크
        if (Security::checkSQLInjection($title)) {
            Security::logSecurity('SQL_INJECTION_ATTEMPT', Security::getClientIP(), "board write title");
            $errors[] = '제목에 허용되지 않는 문자가 포함되어 있습니다.';
        }

        // 파일 업로드 처리
        $fileId  = null;
        $hasFile = 0;

        if (!empty($_FILES['attachment']['name'])) {
            $fileErrors = Security::validateFileUpload($_FILES['attachment']);
            if ($fileErrors) {
                $errors = array_merge($errors, $fileErrors);
            }
        }

        if (empty($errors)) {
            $pdo = db();
            $pdo->beginTransaction();
            try {
                // 게시글 저장
                $stmt = $pdo->prepare(
                    "INSERT INTO posts (user_id, title, content, has_file, created_at) VALUES (?, ?, ?, ?, NOW())"
                );
                $stmt->execute([$_SESSION['user_id'], $title, $content, $hasFile]);
                $postId = $pdo->lastInsertId();

                // 파일 저장
                if (!empty($_FILES['attachment']['name'])) {
                    $safeName = Security::generateSafeFilename($_FILES['attachment']['name']);
                    $destPath = rtrim(UPLOAD_DIR, '/\\') . DIRECTORY_SEPARATOR . $safeName;

                    if (move_uploaded_file($_FILES['attachment']['tmp_name'], $destPath)) {
                        $pdo->prepare(
                            "INSERT INTO post_files (post_id, original_name, saved_name, file_size, mime_type, created_at)
                             VALUES (?, ?, ?, ?, ?, NOW())"
                        )->execute([
                            $postId,
                            $_FILES['attachment']['name'],
                            $safeName,
                            $_FILES['attachment']['size'],
                            $_FILES['attachment']['type']
                        ]);
                        $pdo->prepare("UPDATE posts SET has_file = 1 WHERE id = ?")->execute([$postId]);
                    }
                }

                $pdo->commit();
                Security::logSecurity('POST_CREATE', Security::getClientIP(), "post_id=$postId");
                redirect("/board/view.php?id=$postId", '게시글이 등록되었습니다.', 'success');
            } catch (Exception $e) {
                $pdo->rollBack();
                $errors[] = '게시글 저장 중 오류가 발생했습니다.';
            }
        }
    }
}

$pageTitle = '글쓰기';
include __DIR__ . '/../includes/header.php';
?>

<div class="container py-4">
    <div class="row justify-content-center">
        <div class="col-lg-9">
            <div class="d-flex align-items-center mb-4">
                <a href="/board/index.php" class="btn btn-outline-secondary btn-sm me-3">
                    <i class="fas fa-arrow-left"></i>
                </a>
                <h5 class="fw-bold mb-0"><i class="fas fa-pen text-success me-2"></i>글쓰기</h5>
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
                    <form method="POST" action="" enctype="multipart/form-data" id="writeForm">
                        <?= Security::csrfField() ?>

                        <div class="mb-3">
                            <label class="form-label fw-medium">제목 <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" name="title"
                                   value="<?= isset($_POST['title']) ? e($_POST['title']) : '' ?>"
                                   placeholder="제목을 입력해주세요" maxlength="200" required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-medium">내용 <span class="text-danger">*</span></label>
                            <textarea class="form-control" name="content" rows="12"
                                      placeholder="내용을 입력해주세요" maxlength="50000" required><?= isset($_POST['content']) ? e($_POST['content']) : '' ?></textarea>
                            <div class="form-text text-end"><span id="contentCount">0</span> / 50,000자</div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-medium">첨부파일</label>
                            <input type="file" class="form-control" name="attachment" id="fileInput">
                            <div class="form-text">
                                최대 5MB | 허용: <?= implode(', ', ALLOWED_EXTENSIONS) ?><br>
                                <span class="text-danger">⚠ .php, .exe 등 실행 파일은 업로드 불가</span>
                            </div>
                            <div id="filePreview" class="mt-2"></div>
                        </div>

                        <div class="d-flex gap-2">
                            <button type="submit" class="btn btn-success">
                                <i class="fas fa-save me-1"></i>등록
                            </button>
                            <a href="/board/index.php" class="btn btn-outline-secondary">취소</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
// 글자 수 카운터
const contentArea = document.querySelector('textarea[name="content"]');
const counter = document.getElementById('contentCount');
contentArea.addEventListener('input', function() {
    counter.textContent = this.value.length.toLocaleString();
});

// 파일 미리보기
document.getElementById('fileInput').addEventListener('change', function() {
    const file = this.files[0];
    const preview = document.getElementById('filePreview');
    if (file) {
        const size = (file.size / 1024).toFixed(1);
        preview.innerHTML = `<span class="badge bg-light text-dark border"><i class="fas fa-paperclip me-1"></i>${file.name} (${size} KB)</span>`;
    }
});
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
