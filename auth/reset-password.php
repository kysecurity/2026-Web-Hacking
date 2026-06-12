<?php
// ============================================================
//  비밀번호 재설정 페이지
// ============================================================

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/security.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

Security::initSecureSession();
Security::setSecurityHeaders();

$token  = trim($_GET['token'] ?? '');
$errors = [];
$success = false;
$user   = null;

if (empty($token) || !preg_match('/^[a-f0-9]{64}$/', $token)) {
    redirect('/auth/find-id.php?tab=pw', '유효하지 않은 링크입니다.', 'error');
}

$pdo = db();
$stmt = $pdo->prepare("SELECT id, username FROM users WHERE reset_token = ? AND reset_token_expire > NOW() AND is_active = 1");
$stmt->execute([$token]);
$user = $stmt->fetch();

if (!$user) {
    redirect('/auth/find-id.php?tab=pw', '만료되었거나 유효하지 않은 링크입니다.', 'error');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!Security::validateCSRFToken($_POST['csrf_token'] ?? '')) {
        $errors[] = '보안 토큰이 유효하지 않습니다.';
    } else {
        $password  = $_POST['password'] ?? '';
        $passwordC = $_POST['password_confirm'] ?? '';

        $pwErrors = Security::validatePassword($password);
        $errors = array_merge($errors, $pwErrors);

        if ($password !== $passwordC) $errors[] = '비밀번호가 일치하지 않습니다.';

        if (empty($errors)) {
            $hashed = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
            $pdo->prepare("UPDATE users SET password = ?, reset_token = NULL, reset_token_expire = NULL, failed_login_count = 0 WHERE id = ?")->execute([$hashed, $user['id']]);
            Security::logSecurity('PW_RESET_SUCCESS', Security::getClientIP(), "user_id={$user['id']}");
            redirect('/auth/login.php', '비밀번호가 성공적으로 변경되었습니다. 로그인해주세요.', 'success');
        }
    }
}

$pageTitle = '비밀번호 재설정';
include __DIR__ . '/../includes/header.php';
?>
<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-5">
            <div class="auth-card card shadow-sm">
                <div class="card-body p-4">
                    <div class="text-center mb-4">
                        <span style="font-size:2.5rem;">🔒</span>
                        <h5 class="mt-2 fw-bold">새 비밀번호 설정</h5>
                        <p class="text-muted small"><?= e($user['username']) ?>님의 새 비밀번호를 설정해주세요.</p>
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

                    <form method="POST" action="">
                        <?= Security::csrfField() ?>
                        <div class="mb-3">
                            <label class="form-label fw-medium">새 비밀번호 <span class="text-danger">*</span></label>
                            <input type="password" class="form-control" name="password" placeholder="새 비밀번호 입력" maxlength="200" required>
                            <div class="form-text">8자 이상, 대문자·숫자·특수문자 포함</div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-medium">비밀번호 확인 <span class="text-danger">*</span></label>
                            <input type="password" class="form-control" name="password_confirm" placeholder="비밀번호 재입력" maxlength="200" required>
                        </div>
                        <button type="submit" class="btn btn-success w-100 py-2">
                            <i class="fas fa-save me-2"></i>비밀번호 변경
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
