<?php
// ============================================================
//  보안 클래스 - OWASP Top 10 대응
// ============================================================

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/database.php';

class Security {

    // --------------------------------------------------------
    // CSRF 토큰 생성 및 검증
    // --------------------------------------------------------
    public static function generateCSRFToken(): string {
        if (!isset($_SESSION['csrf_token']) ||
            (isset($_SESSION['csrf_expire']) && time() > $_SESSION['csrf_expire'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
            $_SESSION['csrf_expire'] = time() + CSRF_TOKEN_EXPIRE;
        }
        return $_SESSION['csrf_token'];
    }

    public static function validateCSRFToken(string $token): bool {
        if (empty($_SESSION['csrf_token']) || empty($token)) return false;
        if (isset($_SESSION['csrf_expire']) && time() > $_SESSION['csrf_expire']) {
            unset($_SESSION['csrf_token'], $_SESSION['csrf_expire']);
            return false;
        }
        return hash_equals($_SESSION['csrf_token'], $token);
    }

    public static function csrfField(): string {
        $token = self::generateCSRFToken();
        return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars($token, ENT_QUOTES, 'UTF-8') . '">';
    }

    // --------------------------------------------------------
    // 무차별 대입 공격 방어 (1분 내 5회 이상 시 IP 차단)
    // --------------------------------------------------------
    public static function checkBruteForce(string $ip): bool {
        $pdo = db();
        $window = time() - LOCKOUT_WINDOW;

        // 차단된 IP인지 먼저 확인
        $stmt = $pdo->prepare("SELECT id FROM ip_blocks WHERE ip = ? AND blocked_until > NOW()");
        $stmt->execute([$ip]);
        if ($stmt->fetch()) {
            self::logSecurity('BRUTE_FORCE_BLOCKED', $ip, '차단된 IP 접근 시도');
            return true; // 차단됨
        }

        // 최근 시도 횟수 확인
        $stmt = $pdo->prepare(
            "SELECT COUNT(*) as cnt FROM login_attempts
             WHERE ip = ? AND attempted_at > FROM_UNIXTIME(?)"
        );
        $stmt->execute([$ip, $window]);
        $row = $stmt->fetch();

        if ($row['cnt'] >= MAX_LOGIN_ATTEMPTS) {
            // IP 차단
            $blockedUntil = date('Y-m-d H:i:s', time() + LOCKOUT_TIME);
            $pdo->prepare("INSERT INTO ip_blocks (ip, blocked_until, reason, created_at)
                           VALUES (?, ?, 'brute_force', NOW())
                           ON DUPLICATE KEY UPDATE blocked_until = ?, reason = 'brute_force'"
            )->execute([$ip, $blockedUntil, $blockedUntil]);
            self::logSecurity('IP_BLOCKED', $ip, "무차별 대입 공격 감지: {$row['cnt']}회 시도");
            return true;
        }
        return false;
    }

    public static function recordLoginAttempt(string $ip, string $username, bool $success): void {
        $pdo = db();
        $pdo->prepare(
            "INSERT INTO login_attempts (ip, username, success, attempted_at) VALUES (?, ?, ?, NOW())"
        )->execute([$ip, $username, $success ? 1 : 0]);

        if ($success) {
            // 성공 시 해당 IP의 실패 기록 삭제
            $pdo->prepare("DELETE FROM login_attempts WHERE ip = ? AND success = 0")->execute([$ip]);
        }
    }

    // --------------------------------------------------------
    // 입력값 정제 (SQL 인젝션 / XSS 방어)
    // --------------------------------------------------------
    public static function sanitizeInput(string $input): string {
        $input = trim($input);
        $input = stripslashes($input);
        $input = htmlspecialchars($input, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        return $input;
    }

    // SQL 특수문자 검사 (추가 레이어)
    public static function checkSQLInjection(string $input): bool {
        $patterns = [
            '/(\bunion\b|\bselect\b|\binsert\b|\bupdate\b|\bdelete\b|\bdrop\b|\bcreate\b|\balter\b|\bexec\b|\bexecute\b)/i',
            '/(\bor\b|\band\b)\s+[\w\'\"]+\s*=\s*[\w\'\"]+/i',
            '/[\'\"]\s*(or|and)\s*[\'\"]?\s*[\d\'\"]/i',
            '/--\s|#\s*$|\/\*[\s\S]*?\*\//',
            '/\bload_file\b|\binto\s+outfile\b|\binto\s+dumpfile\b/i',
            '/0x[0-9a-fA-F]+/',
        ];
        foreach ($patterns as $pattern) {
            if (preg_match($pattern, $input)) return true;
        }
        return false;
    }

    // --------------------------------------------------------
    // 파일 업로드 보안 검증
    // --------------------------------------------------------
    public static function validateFileUpload(array $file): array {
        $errors = [];

        // 파일 크기 검사
        if ($file['size'] > MAX_FILE_SIZE) {
            $errors[] = '파일 크기가 너무 큽니다. (최대 5MB)';
        }

        // 확장자 추출 및 검사
        $originalName = $file['name'];
        $ext = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));

        // 이중 확장자 공격 방어 (file.php.jpg)
        $nameParts = explode('.', $originalName);
        foreach ($nameParts as $part) {
            if (in_array(strtolower($part), BLOCKED_EXTENSIONS)) {
                $errors[] = '허용되지 않는 파일 형식입니다. (.php, .exe 등 실행 파일 불가)';
                return $errors;
            }
        }

        if (!in_array($ext, ALLOWED_EXTENSIONS)) {
            $errors[] = '허용된 파일 형식: ' . implode(', ', ALLOWED_EXTENSIONS);
        }

        // MIME 타입 실제 검사 (확장자 위조 방어)
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mimeType = $finfo->file($file['tmp_name']);
        if (!in_array($mimeType, ALLOWED_MIME_TYPES)) {
            $errors[] = '허용되지 않는 파일 형식입니다. (MIME: ' . $mimeType . ')';
        }

        // PHP 코드 내용 검사 (파일 내부 악성 코드)
        $content = file_get_contents($file['tmp_name'], false, null, 0, 512);
        if (preg_match('/<\?php|<\?=|\beval\b|\bbase64_decode\b|\bsystem\b|\bpassthru\b|\bshell_exec\b/i', $content)) {
            $errors[] = '파일 내용에 악성 코드가 감지되었습니다.';
        }

        return $errors;
    }

    // 안전한 파일명 생성
    public static function generateSafeFilename(string $originalName): string {
        $ext = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
        return bin2hex(random_bytes(16)) . '_' . time() . '.' . $ext;
    }

    // --------------------------------------------------------
    // 비밀번호 정책 검증
    // --------------------------------------------------------
    public static function validatePassword(string $password): array {
        $errors = [];
        if (strlen($password) < PASSWORD_MIN_LENGTH) {
            $errors[] = '비밀번호는 최소 ' . PASSWORD_MIN_LENGTH . '자 이상이어야 합니다.';
        }
        if (PASSWORD_REQUIRE_UPPER && !preg_match('/[A-Z]/', $password)) {
            $errors[] = '비밀번호에 대문자를 포함해야 합니다.';
        }
        if (PASSWORD_REQUIRE_NUMBER && !preg_match('/[0-9]/', $password)) {
            $errors[] = '비밀번호에 숫자를 포함해야 합니다.';
        }
        if (PASSWORD_REQUIRE_SPECIAL && !preg_match('/[!@#$%^&*(),.?":{}|<>_\-]/', $password)) {
            $errors[] = '비밀번호에 특수문자를 포함해야 합니다.';
        }
        return $errors;
    }

    // --------------------------------------------------------
    // 세션 보안
    // --------------------------------------------------------
    public static function initSecureSession(): void {
        if (session_status() === PHP_SESSION_NONE) {
            ini_set('session.cookie_httponly', 1);
            ini_set('session.cookie_secure', 0);       // HTTPS only
            ini_set('session.cookie_samesite', 'Strict');
            ini_set('session.use_strict_mode', 1);
            ini_set('session.gc_maxlifetime', SESSION_TIMEOUT);
            session_start();
        }

        // 세션 타임아웃 체크
        if (isset($_SESSION['last_activity'])) {
            if (time() - $_SESSION['last_activity'] > SESSION_TIMEOUT) {
                session_unset();
                session_destroy();
                session_start();
            }
        }
        $_SESSION['last_activity'] = time();

        // 세션 고정 공격 방어: 주기적 재생성
        if (!isset($_SESSION['created'])) {
            $_SESSION['created'] = time();
        } elseif (time() - $_SESSION['created'] > SESSION_REGENERATE) {
            session_regenerate_id(true);
            $_SESSION['created'] = time();
        }

        // IP 기반 세션 하이재킹 방어
        if (isset($_SESSION['user_ip'])) {
            if ($_SESSION['user_ip'] !== $_SERVER['REMOTE_ADDR']) {
                self::logSecurity('SESSION_HIJACK', $_SERVER['REMOTE_ADDR'], '세션 하이재킹 시도');
                session_unset();
                session_destroy();
                session_start();
            }
        }
    }

    // --------------------------------------------------------
    // 보안 로그 기록
    // --------------------------------------------------------
    public static function logSecurity(string $type, string $ip, string $detail = ''): void {
        $logEntry = sprintf(
            "[%s] TYPE=%s IP=%s DETAIL=%s UA=%s\n",
            date('Y-m-d H:i:s'),
            $type,
            $ip,
            $detail,
            $_SERVER['HTTP_USER_AGENT'] ?? 'unknown'
        );
        file_put_contents(LOG_SECURITY, $logEntry, FILE_APPEND | LOCK_EX);

        // DB에도 저장
        try {
            $pdo = db();
            $pdo->prepare(
                "INSERT INTO security_logs (type, ip, detail, user_agent, created_at) VALUES (?, ?, ?, ?, NOW())"
            )->execute([$type, $ip, $detail, $_SERVER['HTTP_USER_AGENT'] ?? '']);
        } catch (Exception $e) {
            // DB 저장 실패 시 파일 로그로만 기록
        }
    }

    // --------------------------------------------------------
    // 보안 HTTP 헤더 설정
    // --------------------------------------------------------
    public static function setSecurityHeaders(): void {
        header('X-Content-Type-Options: nosniff');
        header('X-Frame-Options: SAMEORIGIN');
        header('X-XSS-Protection: 1; mode=block');
        header('Referrer-Policy: strict-origin-when-cross-origin');
        header('Permissions-Policy: geolocation=(), microphone=(), camera=()');
        header("Content-Security-Policy: default-src 'self'; script-src 'self' 'unsafe-inline' https://cdn.jsdelivr.net https://cdnjs.cloudflare.com https://t1.daumcdn.net https://ssl.daumcdn.net; style-src 'self' 'unsafe-inline' https://cdn.jsdelivr.net https://cdnjs.cloudflare.com https://fonts.googleapis.com; font-src 'self' https://fonts.gstatic.com https://cdnjs.cloudflare.com; img-src 'self' data: https:; connect-src 'self' https://t1.daumcdn.net; frame-src https://ssl.daumcdn.net;");
        header('Strict-Transport-Security: max-age=31536000; includeSubDomains; preload');
        header('Cache-Control: no-store, no-cache, must-revalidate');
        header('Pragma: no-cache');
        // PHP 버전 노출 방지
        header_remove('X-Powered-By');
    }

    // --------------------------------------------------------
    // 권한 상승 공격 방어 - 관리자 여부 검증
    // --------------------------------------------------------
    public static function requireLogin(): void {
        if (!isset($_SESSION['user_id'])) {
            header('Location: /auth/login.php?redirect=' . urlencode($_SERVER['REQUEST_URI']));
            exit;
        }
    }

    public static function requireAdmin(): void {
        self::requireLogin();
        if ($_SESSION['user_role'] !== 'master_admin' && $_SESSION['user_role'] !== 'sub_admin') {
            self::logSecurity('PRIVILEGE_ESCALATION', $_SERVER['REMOTE_ADDR'] ?? '',
                '관리자 페이지 무단 접근: user_id=' . ($_SESSION['user_id'] ?? ''));
            http_response_code(403);
            include BASE_PATH . '/includes/403.php';
            exit;
        }
        // DB에서 권한 재확인 (세션 위조 방어)
        $pdo = db();
        $stmt = $pdo->prepare("SELECT role FROM users WHERE id = ? AND is_active = 1");
        $stmt->execute([$_SESSION['user_id']]);
        $user = $stmt->fetch();
        if (!$user || !in_array($user['role'], ['master_admin', 'sub_admin'])) {
            self::logSecurity('PRIVILEGE_ESCALATION', $_SERVER['REMOTE_ADDR'] ?? '',
                'DB 권한 불일치: session_role=' . $_SESSION['user_role']);
            session_destroy();
            header('Location: /auth/login.php');
            exit;
        }
    }

    // --------------------------------------------------------
    // IP 주소 안전하게 가져오기
    // --------------------------------------------------------
    public static function getClientIP(): string {
        $headers = ['HTTP_CF_CONNECTING_IP', 'HTTP_X_FORWARDED_FOR', 'HTTP_CLIENT_IP', 'REMOTE_ADDR'];
        foreach ($headers as $header) {
            if (!empty($_SERVER[$header])) {
                $ip = trim(explode(',', $_SERVER[$header])[0]);
                if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
                    return $ip;
                }
            }
        }
        return $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
    }

    // --------------------------------------------------------
    // 이메일 검증
    // --------------------------------------------------------
    public static function validateEmail(string $email): bool {
        return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
    }
}
