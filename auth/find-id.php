<?php
// ============================================================
//  아이디 / 비밀번호 찾기
// ============================================================

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/security.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

Security::initSecureSession();
Security::setSecurityHeaders();

if (isLoggedIn()) redirect('/');

$tab     = in_array($_GET['tab'] ?? 'id', ['id', 'pw']) ? ($_GET['tab'] ?? 'id') : 'id';
$errors  = [];
$success = '';

// ============================================================
//  아이디 찾기
// ============================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['find_id'])) {
    if (!Security::validateCSRFToken($_POST['csrf_token'] ?? '')) {
        $errors[] = '보안 토큰이 유효하지 않습니다.';
    } else {
        $email = trim($_POST['email'] ?? '');
        $phone = trim($_POST['phone'] ?? '');

        if (empty($email) && empty($phone)) {
            $errors[] = '이메일 또는 휴대폰 번호를 입력해주세요.';
        } elseif (!empty($email) && !Security::validateEmail($email)) {
            $errors[] = '올바른 이메일 형식이 아닙니다.';
        } else {
            $pdo = db();
            if (!empty($email)) {
                $stmt = $pdo->prepare("SELECT username, created_at FROM users WHERE email = ? AND is_active = 1");
                $stmt->execute([$email]);
            } else {
                $stmt = $pdo->prepare("SELECT username, created_at FROM users WHERE phone = ? AND is_active = 1");
                $stmt->execute([$phone]);
            }
            $user = $stmt->fetch();
            if ($user) {
                $masked   = maskUsername($user['username']);
                $joinDate = date('Y년 m월 d일', strtotime($user['created_at']));
                $success  = "아이디: <strong>{$masked}</strong> (가입일: {$joinDate})";
            } else {
                $errors[] = '입력하신 정보로 등록된 계정을 찾을 수 없습니다.';
            }
        }
    }
}

// ============================================================
//  비밀번호 찾기 - 아이디 + 이메일 또는 전화번호 확인 후 바로 재설정
// ============================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['find_pw'])) {
    if (!Security::validateCSRFToken($_POST['csrf_token'] ?? '')) {
        $errors[] = '보안 토큰이 유효하지 않습니다.';
    } else {
        $username = trim($_POST['username'] ?? '');
        $email    = trim($_POST['email_pw'] ?? '');
        $phone    = trim($_POST['phone_pw'] ?? '');

        if (empty($username)) {
            $errors[] = '아이디를 입력해주세요.';
        } elseif (empty($email) && empty($phone)) {
            $errors[] = '이메일 또는 휴대폰 번호 중 하나를 입력해주세요.';
        } elseif (!empty($email) && !Security::validateEmail($email)) {
            $errors[] = '올바른 이메일 형식이 아닙니다.';
        } else {
            $pdo = db();

            // 아이디 + 이메일 또는 아이디 + 전화번호 일치 확인
            if (!empty($email)) {
                $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ? AND email = ? AND is_active = 1");
                $stmt->execute([$username, $email]);
            } else {
                $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ? AND phone = ? AND is_active = 1");
                $stmt->execute([$username, $phone]);
            }
            $user = $stmt->fetch();

            if ($user) {
                // 본인 확인 완료 → 재설정 토큰 발급
                $token  = bin2hex(random_bytes(32));
                $expire = date('Y-m-d H:i:s', time() + 600); // 10분
                $pdo->prepare(
                    "UPDATE users SET reset_token = ?, reset_token_expire = ? WHERE id = ?"
                )->execute([$token, $expire, $user['id']]);

                Security::logSecurity('PW_RESET_REQUEST', Security::getClientIP(), "username=$username");
                redirect('/auth/reset-password.php?token=' . $token, '본인 확인이 완료되었습니다. 새 비밀번호를 설정해주세요.', 'success');
            } else {
                usleep(random_int(200000, 500000)); // 타이밍 공격 방지
                $errors[] = '입력하신 정보가 일치하는 계정을 찾을 수 없습니다.';
            }
        }
    }
}

$pageTitle = '아이디/비밀번호 찾기';
include __DIR__ . '/../includes/header.php';
?>

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-6 col-lg-5">
            <div class="auth-card card shadow-sm">
                <div class="card-body p-4">
                    <div class="text-center mb-4">
                        <span style="font-size:2.5rem;">🔍</span>
                        <h5 class="mt-2 fw-bold">아이디 / 비밀번호 찾기</h5>
                    </div>

                    <!-- 탭 -->
                    <ul class="nav nav-tabs mb-4">
                        <li class="nav-item">
                            <a class="nav-link <?= $tab === 'id' ? 'active' : '' ?>" href="?tab=id">아이디 찾기</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?= $tab === 'pw' ? 'active' : '' ?>" href="?tab=pw">비밀번호 찾기</a>
                        </li>
                    </ul>

                    <?php if ($errors): ?>
                    <div class="alert alert-danger">
                        <?= e(implode('<br>', $errors)) ?>
                    </div>
                    <?php endif; ?>

                    <?php if ($success): ?>
                    <div class="alert alert-success">
                        <i class="fas fa-check-circle me-2"></i><?= $success ?>
                    </div>
                    <?php endif; ?>

                    <?php if ($tab === 'id'): ?>
                    <!-- ======================================
                         아이디 찾기 폼
                    ======================================= -->
                    <form method="POST" action="?tab=id">
                        <?= Security::csrfField() ?>
                        <input type="hidden" name="find_id" value="1">

                        <div class="mb-3">
                            <label class="form-label fw-medium">이메일로 찾기</label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="fas fa-envelope text-muted"></i></span>
                                <input type="email" class="form-control" name="email"
                                       placeholder="가입 시 입력한 이메일" maxlength="100">
                            </div>
                        </div>
                        <div class="text-center text-muted small mb-3">— 또는 —</div>
                        <div class="mb-4">
                            <label class="form-label fw-medium">휴대폰 번호로 찾기</label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="fas fa-phone text-muted"></i></span>
                                <input type="tel" class="form-control" name="phone"
                                       placeholder="010-0000-0000" maxlength="20">
                            </div>
                        </div>
                        <button type="submit" class="btn btn-success w-100 py-2">
                            <i class="fas fa-search me-2"></i>아이디 찾기
                        </button>
                    </form>

                    <?php else: ?>
                    <!-- ======================================
                         비밀번호 찾기 폼
                    ======================================= -->
                    <p class="text-muted small mb-3">
                        <i class="fas fa-info-circle me-1"></i>
                        가입 시 입력한 아이디와 이메일(또는 휴대폰 번호)이 일치하면 비밀번호를 재설정할 수 있습니다.
                    </p>
                    <form method="POST" action="?tab=pw">
                        <?= Security::csrfField() ?>
                        <input type="hidden" name="find_pw" value="1">

                        <div class="mb-3">
                            <label class="form-label fw-medium">아이디 <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="fas fa-user text-muted"></i></span>
                                <input type="text" class="form-control" name="username"
                                       value="<?= isset($_POST['username']) ? e($_POST['username']) : '' ?>"
                                       placeholder="아이디 입력" maxlength="20" required autofocus>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-medium">가입 이메일</label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="fas fa-envelope text-muted"></i></span>
                                <input type="email" class="form-control" name="email_pw"
                                       value="<?= isset($_POST['email_pw']) ? e($_POST['email_pw']) : '' ?>"
                                       placeholder="가입 시 이메일 입력" maxlength="100">
                            </div>
                        </div>

                        <div class="text-center text-muted small mb-3">— 또는 —</div>

                        <div class="mb-4">
                            <label class="form-label fw-medium">휴대폰 번호</label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="fas fa-phone text-muted"></i></span>
                                <input type="tel" class="form-control" name="phone_pw"
                                       value="<?= isset($_POST['phone_pw']) ? e($_POST['phone_pw']) : '' ?>"
                                       placeholder="가입 시 휴대폰 번호 입력" maxlength="20">
                            </div>
                        </div>

                        <button type="submit" class="btn btn-success w-100 py-2">
                            <i class="fas fa-unlock-alt me-2"></i>본인 확인 후 비밀번호 재설정
                        </button>
                    </form>
                    <?php endif; ?>

                    <hr class="my-3">
                    <p class="text-center small text-muted mb-0">
                        <a href="/auth/login.php" class="text-success">
                            <i class="fas fa-arrow-left me-1"></i>로그인으로 돌아가기
                        </a>
                    </p>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
