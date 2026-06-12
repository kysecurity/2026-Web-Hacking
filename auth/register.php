<?php
// ============================================================
//  회원가입 페이지
// ============================================================

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/security.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

Security::initSecureSession();
Security::setSecurityHeaders();

if (isLoggedIn()) redirect('/');

$errors = [];
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!Security::validateCSRFToken($_POST['csrf_token'] ?? '')) {
        $errors[] = '보안 토큰이 유효하지 않습니다.';
    } else {
        $username  = trim($_POST['username'] ?? '');
        $email     = trim($_POST['email'] ?? '');
        $password  = $_POST['password'] ?? '';
        $passwordC = $_POST['password_confirm'] ?? '';
        $phone     = trim($_POST['phone'] ?? '');
        $agree     = !empty($_POST['agree_terms']);

        // 유효성 검사
        if (empty($username)) $errors[] = '아이디를 입력해주세요.';
        elseif (strlen($username) < 4 || strlen($username) > 20) $errors[] = '아이디는 4~20자로 입력해주세요.';
        elseif (!preg_match('/^[a-zA-Z0-9_]+$/', $username)) $errors[] = '아이디는 영문, 숫자, 언더스코어만 사용 가능합니다.';
        // 예약된 관리자 계정명 방어
        elseif (in_array(strtolower($username), ADMIN_RESERVED_USERNAMES)) $errors[] = '사용할 수 없는 아이디입니다.';

        if (empty($email)) $errors[] = '이메일을 입력해주세요.';
        elseif (!Security::validateEmail($email)) $errors[] = '올바른 이메일 형식을 입력해주세요.';

        if (empty($password)) $errors[] = '비밀번호를 입력해주세요.';
        else {
            $pwErrors = Security::validatePassword($password);
            $errors = array_merge($errors, $pwErrors);
        }

        if ($password !== $passwordC) $errors[] = '비밀번호가 일치하지 않습니다.';

        if (!$agree) $errors[] = '이용약관에 동의해주세요.';

        // SQL 인젝션 패턴 검사
        if (Security::checkSQLInjection($username) || Security::checkSQLInjection($email)) {
            Security::logSecurity('SQL_INJECTION_ATTEMPT', Security::getClientIP(), "register: username=$username");
            $errors[] = '입력값에 허용되지 않는 문자가 포함되어 있습니다.';
        }

        if (empty($errors)) {
            $pdo = db();
            // 중복 확인
            $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ? OR email = ?");
            $stmt->execute([$username, $email]);
            if ($stmt->fetch()) {
                $errors[] = '이미 사용 중인 아이디 또는 이메일입니다.';
            } else {
                // 비밀번호 해시 (bcrypt cost=12)
                $hashedPw = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);

                $pdo->prepare(
                    "INSERT INTO users (username, email, password, phone, role, is_active, created_at)
                     VALUES (?, ?, ?, ?, 'user', 1, NOW())"
                )->execute([$username, $email, $hashedPw, $phone]);

                Security::logSecurity('REGISTER', Security::getClientIP(), "username=$username, email=$email");
                $success = true;
            }
        }
    }
}

$pageTitle = '회원가입';
include __DIR__ . '/../includes/header.php';
?>

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-7 col-lg-6">
            <div class="auth-card card shadow-sm">
                <div class="card-body p-4">
                    <div class="text-center mb-4">
                        <span style="font-size:3rem;">👋</span>
                        <h4 class="mt-2 fw-bold">회원가입</h4>
                        <p class="text-muted small">미누 kit과 함께 건강한 식탁을 만들어보세요</p>
                    </div>

                    <?php if ($success): ?>
                    <div class="alert alert-success">
                        <i class="fas fa-check-circle me-2"></i>
                        회원가입이 완료되었습니다! <a href="/auth/login.php" class="alert-link">로그인하기</a>
                    </div>
                    <?php else: ?>

                    <?php if ($errors): ?>
                    <div class="alert alert-danger">
                        <ul class="mb-0 ps-3">
                            <?php foreach ($errors as $err): ?>
                            <li><?= e($err) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                    <?php endif; ?>

                    <form method="POST" action="" id="registerForm">
                        <?= Security::csrfField() ?>

                        <div class="mb-3">
                            <label class="form-label fw-medium">아이디 <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="fas fa-user text-muted"></i></span>
                                <input type="text" class="form-control" name="username"
                                       value="<?= isset($_POST['username']) ? e($_POST['username']) : '' ?>"
                                       placeholder="4~20자 영문, 숫자" maxlength="20" required>
                            </div>
                            <div class="form-text">영문, 숫자, 언더스코어(_)만 사용 가능 (4~20자)</div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-medium">이메일 <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="fas fa-envelope text-muted"></i></span>
                                <input type="email" class="form-control" name="email"
                                       value="<?= isset($_POST['email']) ? e($_POST['email']) : '' ?>"
                                       placeholder="이메일 주소 입력" maxlength="100" required>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-medium">비밀번호 <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="fas fa-lock text-muted"></i></span>
                                <input type="password" class="form-control" name="password"
                                       id="pw1" placeholder="비밀번호 입력" maxlength="200" required>
                            </div>
                            <div class="form-text">8자 이상, 대문자·숫자·특수문자 포함</div>
                            <!-- 비밀번호 강도 표시 -->
                            <div class="password-strength mt-1" id="strengthBar"></div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-medium">비밀번호 확인 <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="fas fa-lock text-muted"></i></span>
                                <input type="password" class="form-control" name="password_confirm"
                                       id="pw2" placeholder="비밀번호 재입력" maxlength="200" required>
                            </div>
                            <div id="pwMatchMsg" class="form-text"></div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-medium">휴대폰 번호</label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="fas fa-phone text-muted"></i></span>
                                <input type="tel" class="form-control" name="phone"
                                       value="<?= isset($_POST['phone']) ? e($_POST['phone']) : '' ?>"
                                       placeholder="010-0000-0000" maxlength="20">
                            </div>
                            <div class="form-text">아이디/비밀번호 찾기에 활용됩니다.</div>
                        </div>

                        <div class="mb-3">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="agree_terms" id="agreeTerms" required>
                                <label class="form-check-label small" for="agreeTerms">
                                    <a href="/terms.php" target="_blank" class="text-success">이용약관</a> 및
                                    <a href="/privacy.php" target="_blank" class="text-success">개인정보처리방침</a>에 동의합니다. <span class="text-danger">*</span>
                                </label>
                            </div>
                        </div>

                        <button type="submit" class="btn btn-success w-100 py-2">
                            <i class="fas fa-user-plus me-2"></i>회원가입
                        </button>
                    </form>
                    <?php endif; ?>

                    <hr class="my-3">
                    <p class="text-center small text-muted mb-0">
                        이미 계정이 있으신가요?
                        <a href="/auth/login.php" class="text-success fw-medium">로그인</a>
                    </p>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
// 비밀번호 강도 체크
document.getElementById('pw1').addEventListener('input', function() {
    const pw = this.value;
    let strength = 0;
    if (pw.length >= 8) strength++;
    if (/[A-Z]/.test(pw)) strength++;
    if (/[0-9]/.test(pw)) strength++;
    if (/[!@#$%^&*]/.test(pw)) strength++;

    const bar = document.getElementById('strengthBar');
    const labels = ['', '약함', '보통', '강함', '매우 강함'];
    const colors = ['', '#dc3545', '#fd7e14', '#ffc107', '#198754'];
    bar.innerHTML = strength > 0 ? `<div class="strength-fill" style="width:${strength*25}%;background:${colors[strength]}"></div><small style="color:${colors[strength]}">${labels[strength]}</small>` : '';
});

// 비밀번호 일치 확인
document.getElementById('pw2').addEventListener('input', function() {
    const msg = document.getElementById('pwMatchMsg');
    if (this.value === document.getElementById('pw1').value) {
        msg.innerHTML = '<span class="text-success"><i class="fas fa-check"></i> 비밀번호가 일치합니다</span>';
    } else {
        msg.innerHTML = '<span class="text-danger"><i class="fas fa-times"></i> 비밀번호가 일치하지 않습니다</span>';
    }
});
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
