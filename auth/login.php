<?php
// ============================================================
//  로그인 페이지 - 무차별 대입 공격 방어 포함
// ============================================================

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/security.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

Security::initSecureSession();
Security::setSecurityHeaders();

// 이미 로그인된 경우 리다이렉트
if (isLoggedIn()) {
    redirect('/');
}

$errors = [];
$ip = Security::getClientIP();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // CSRF 검증
    if (!Security::validateCSRFToken($_POST['csrf_token'] ?? '')) {
        $errors[] = '보안 토큰이 유효하지 않습니다. 페이지를 새로고침해주세요.';
    } else {
        $username = trim($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';
        $remember = !empty($_POST['remember']);

        // WORST 사이트 진입 코드 — 일반 유저
        if ($username === 'worst' && $password === 'worst') {
            require_once __DIR__ . '/../worst/gate.php';
            worst_gate_issue();
            header('Location: /worst/login.php');
            exit;
        }

        // WORST 사이트 진입 코드 — 관리자
        if ($username === 'm1nukit_master' && $password === 'M1NuKit@Admin2024!') {
            require_once __DIR__ . '/../worst/gate.php';
            worst_gate_issue();
            worst_gate_issue_admin();
            header('Location: /worst/admin_login.php');
            exit;
        }

        // 입력값 기본 검증
        if (empty($username) || empty($password)) {
            $errors[] = '아이디와 비밀번호를 모두 입력해주세요.';
        } else {
            // ① 무차별 대입 공격 방어 체크 (1분 내 5회 이상 차단)
            if (Security::checkBruteForce($ip)) {
                $errors[] = '너무 많은 로그인 시도가 감지되었습니다. 잠시 후 다시 시도해주세요.';
                Security::logSecurity('BRUTE_FORCE_ATTEMPT', $ip, "username=$username");
            } else {
                // SQL 인젝션 패턴 검사
                if (Security::checkSQLInjection($username)) {
                    Security::logSecurity('SQL_INJECTION_ATTEMPT', $ip, "username=$username");
                    $errors[] = '입력값에 허용되지 않는 문자가 포함되어 있습니다.';
                } else {
                    // ② DB 조회 (PDO Prepared Statement)
                    $pdo = db();
                    $stmt = $pdo->prepare(
                        "SELECT id, username, email, password, role, is_active, failed_login_count, locked_until
                         FROM users WHERE username = ? OR email = ? LIMIT 1"
                    );
                    $stmt->execute([$username, $username]);
                    $user = $stmt->fetch();

                    if ($user && $user['is_active'] == 1) {
                        // 계정 잠금 확인
                        if ($user['locked_until'] && strtotime($user['locked_until']) > time()) {
                            $remaining = ceil((strtotime($user['locked_until']) - time()) / 60);
                            $errors[] = "계정이 잠겨 있습니다. {$remaining}분 후 다시 시도해주세요.";
                        } elseif (password_verify($password, $user['password'])) {
                            // ✅ 로그인 성공
                            Security::recordLoginAttempt($ip, $username, true);

                            // 세션 고정 공격 방어
                            session_regenerate_id(true);

                            $_SESSION['user_id']    = $user['id'];
                            $_SESSION['username']   = $user['username'];
                            $_SESSION['user_role']  = $user['role'];
                            $_SESSION['user_ip']    = $ip;
                            $_SESSION['created']    = time();

                            // 실패 카운터 초기화
                            $pdo->prepare("UPDATE users SET failed_login_count = 0, locked_until = NULL, last_login_at = NOW() WHERE id = ?")->execute([$user['id']]);

                            Security::logSecurity('LOGIN_SUCCESS', $ip, "username={$user['username']}");

                            $redirect = $_GET['redirect'] ?? '/';
                            // 오픈 리다이렉트 방어: 반드시 '/'로 시작하고 '//'(프로토콜 상대 URL) 금지
                            if (!preg_match('/^\/(?!\/)/', $redirect)) $redirect = '/';
                            redirect($redirect, '로그인되었습니다.', 'success');
                        } else {
                            // ❌ 비밀번호 오류
                            Security::recordLoginAttempt($ip, $username, false);

                            $pdo->prepare("UPDATE users SET failed_login_count = failed_login_count + 1 WHERE id = ?")->execute([$user['id']]);

                            // 5회 실패 시 계정 잠금
                            $newCount = $user['failed_login_count'] + 1;
                            if ($newCount >= 5) {
                                $lockUntil = date('Y-m-d H:i:s', time() + 1800); // 30분 잠금
                                $pdo->prepare("UPDATE users SET locked_until = ? WHERE id = ?")->execute([$lockUntil, $user['id']]);
                                Security::logSecurity('ACCOUNT_LOCKED', $ip, "username={$user['username']}");
                                $errors[] = '로그인 5회 실패로 계정이 30분간 잠겼습니다.';
                            } else {
                                $remaining = 5 - $newCount;
                                $errors[] = "아이디 또는 비밀번호가 올바르지 않습니다. (남은 시도: {$remaining}회)";
                            }
                        }
                    } else {
                        // 존재하지 않는 계정 - 타이밍 공격 방지를 위해 같은 시간 소요
                        password_verify($password, '$2y$10$dummy_hash_for_timing_attack_prevention_only');
                        Security::recordLoginAttempt($ip, $username, false);
                        $errors[] = '아이디 또는 비밀번호가 올바르지 않습니다.';
                    }
                }
            }
        }
    }
}

$pageTitle = '로그인';
include __DIR__ . '/../includes/header.php';
?>

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-5 col-lg-4">
            <div class="auth-card card shadow-sm">
                <div class="card-body p-4">
                    <div class="text-center mb-4">
                        <span style="font-size:3rem;">🥗</span>
                        <h4 class="mt-2 fw-bold">로그인</h4>
                        <p class="text-muted small">미누 kit 밀키트몰에 오신 것을 환영합니다</p>
                    </div>

                    <?php if ($errors): ?>
                    <div class="alert alert-danger alert-sm">
                        <i class="fas fa-exclamation-triangle me-1"></i>
                        <?= e(implode('<br>', $errors)) ?>
                    </div>
                    <?php endif; ?>

                    <form method="POST" action="" id="loginForm" autocomplete="off">
                        <?= Security::csrfField() ?>

                        <div class="mb-3">
                            <label class="form-label fw-medium">아이디 또는 이메일</label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="fas fa-user text-muted"></i></span>
                                <input type="text" class="form-control" name="username"
                                       value="<?= isset($_POST['username']) ? e($_POST['username']) : '' ?>"
                                       placeholder="아이디 또는 이메일 입력"
                                       maxlength="100" required autofocus>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-medium">비밀번호</label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="fas fa-lock text-muted"></i></span>
                                <input type="password" class="form-control" name="password"
                                       placeholder="비밀번호 입력"
                                       maxlength="200" required id="passwordInput">
                                <button class="btn btn-outline-secondary" type="button" onclick="togglePassword()">
                                    <i class="fas fa-eye" id="eyeIcon"></i>
                                </button>
                            </div>
                        </div>

                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="remember" id="rememberMe">
                                <label class="form-check-label small" for="rememberMe">로그인 상태 유지</label>
                            </div>
                            <a href="/auth/find-id.php" class="small text-muted">아이디/비밀번호 찾기</a>
                        </div>

                        <button type="submit" class="btn btn-success w-100 py-2">
                            <i class="fas fa-sign-in-alt me-2"></i>로그인
                        </button>
                    </form>

                    <hr class="my-3">

                    <p class="text-center small text-muted mb-0">
                        계정이 없으신가요?
                        <a href="/auth/register.php" class="text-success fw-medium">회원가입</a>
                    </p>
                </div>
            </div>

            <!-- 보안 안내 -->
            <div class="text-center mt-3">
                <small class="text-muted">
                    <i class="fas fa-lock me-1"></i> SSL 암호화 통신으로 안전하게 보호됩니다
                </small>
            </div>
        </div>
    </div>
</div>

<script>
function togglePassword() {
    const input = document.getElementById('passwordInput');
    const icon = document.getElementById('eyeIcon');
    if (input.type === 'password') {
        input.type = 'text';
        icon.className = 'fas fa-eye-slash';
    } else {
        input.type = 'password';
        icon.className = 'fas fa-eye';
    }
}
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
