<?php
// ============================================================
//  M1Nu kit 밀키트몰 - 메인 설정 파일
// ============================================================

// 사이트 기본 정보
define('SITE_NAME', '미누 kit 밀키트몰');
define('SITE_URL', 'https://m1nukit.com');
define('BASE_PATH', dirname(__DIR__));
define('BASE_URL', '/');

// 보안: 무차별 대입 공격 방어
define('MAX_LOGIN_ATTEMPTS', 5);      // 최대 로그인 시도 횟수
define('LOCKOUT_TIME', 60);           // 잠금 시간 (초) - 1분
define('LOCKOUT_WINDOW', 60);         // 시도 감지 창 (초)

// 세션 보안
define('SESSION_TIMEOUT', 1800);      // 세션 타임아웃 (30분)
define('SESSION_REGENERATE', 300);    // 세션 ID 재생성 간격 (5분)

// CSRF 토큰
define('CSRF_TOKEN_EXPIRE', 3600);    // CSRF 토큰 만료 (1시간)

// 파일 업로드 보안
define('MAX_FILE_SIZE', 5 * 1024 * 1024);  // 5MB
define('UPLOAD_DIR', BASE_PATH . '/uploads/');
define('ALLOWED_MIME_TYPES', [
    'image/jpeg', 'image/png', 'image/gif', 'image/webp',
    'application/pdf',
    'application/msword',
    'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
    'application/zip', 'application/x-zip-compressed',
    'text/plain'
]);
define('ALLOWED_EXTENSIONS', ['jpg', 'jpeg', 'png', 'gif', 'webp', 'pdf', 'doc', 'docx', 'zip', 'txt']);
// 절대 허용 불가 확장자 (파일 업로드 취약점 방어)
define('BLOCKED_EXTENSIONS', [
    'php', 'php3', 'php4', 'php5', 'php7', 'phtml', 'phar',
    'exe', 'sh', 'bash', 'bat', 'cmd', 'com',
    'asp', 'aspx', 'jsp', 'jspx',
    'py', 'rb', 'pl', 'cgi',
    'js', 'vbs', 'wsf',
    'html', 'htm', 'shtml',
    'svg',  // SVG는 XSS 위험
    'xml', 'htaccess', 'env'
]);

// 데이터베이스
define('DB_HOST', '127.0.0.1');
define('DB_PORT', '3306');
define('DB_NAME', 'm1nukit_db');
define('DB_USER', 'm1nukit_user');
define('DB_PASS', 'M1NuKit@SecureDB2024!');
define('DB_CHARSET', 'utf8mb4');

// 관리자 설정 (admin이라는 계정명 사용 금지 - 권한 상승 공격 방어)
define('ADMIN_RESERVED_USERNAMES', ['admin', 'administrator', 'root', 'superuser', 'manager', 'system', 'sysadmin']);
define('ADMIN_EMAIL', 'master@m1nu-kit.com');

// 페이지네이션
define('POSTS_PER_PAGE', 10);
define('PRODUCTS_PER_PAGE', 12);

// 비밀번호 정책
define('PASSWORD_MIN_LENGTH', 8);
define('PASSWORD_REQUIRE_UPPER', true);
define('PASSWORD_REQUIRE_NUMBER', true);
define('PASSWORD_REQUIRE_SPECIAL', true);

// 보안 헤더
define('SECURITY_HEADERS', true);

// 로그 설정
define('LOG_DIR', BASE_PATH . '/logs/');
define('LOG_SECURITY', LOG_DIR . 'security.log');
define('LOG_ACCESS', LOG_DIR . 'access.log');
define('LOG_ERROR', LOG_DIR . 'error.log');
define('LOG_DB_BACKUP', LOG_DIR . 'db_backup.log');

// Prometheus 메트릭 토큰
define('METRICS_TOKEN', 'prometheus_metrics_secret_2024');

// ============================================================
//  SMTP 메일 설정 (비밀번호 재설정 이메일 발송)
// ============================================================
// Gmail 사용 시: Google 계정 → 보안 → 앱 비밀번호 생성 후 SMTP_PASS에 입력
// Naver 사용 시: 환경설정 → POP3/SMTP → 사용함, SMTP_HOST = smtp.naver.com, PORT = 465(SSL)
define('SMTP_HOST',       'smtp.gmail.com');   // SMTP 서버 주소
define('SMTP_PORT',        587);               // Gmail TLS: 587 / SSL: 465
define('SMTP_ENCRYPTION', 'tls');             // 'tls' | 'ssl' | ''
define('SMTP_USER',       'your_email@gmail.com');  // ← 실제 이메일로 변경
define('SMTP_PASS',       'xxxx xxxx xxxx xxxx');   // ← Gmail 앱 비밀번호 (16자리)
define('SMTP_FROM_EMAIL', 'your_email@gmail.com');  // ← 발신 이메일
define('SMTP_FROM_NAME',  '미누 kit 밀키트몰');

// 비밀번호 재설정 인증코드 유효 시간 (분)
define('RESET_CODE_EXPIRE_MIN', 10);

// ============================================================
//  토스페이먼츠 설정 (테스트 키 - 실제 서비스 시 실제 키로 교체)
// ============================================================
define('TOSS_CLIENT_KEY', 'test_ck_D5GePWvyJnrK0W0k6q8gLzN97Eoq');
define('TOSS_SECRET_KEY', 'test_sk_D4yKeq5bgrpKRd9klD75rGX0lqzD');
define('TOSS_API_URL',    'https://api.tosspayments.com/v1/payments/confirm');

// ============================================================
//  WORST 게이트 서명 비밀키 (환경변수 우선, 없으면 기본값 사용)
//  ⚠️  운영 환경에서는 반드시 IIS 환경변수로 설정:
//      WORST_GATE_SECRET, WORST_GATE_ADMIN_SECRET
// ============================================================
define('WORST_GATE_SECRET',       getenv('WORST_GATE_SECRET')       ?: 'WORST_GATE_X9K2M7P4Q1Z2024');
define('WORST_GATE_ADMIN_SECRET', getenv('WORST_GATE_ADMIN_SECRET') ?: 'WORST_GATE_ADMIN_A3R8N5W2024');

// WORST 주민번호 암호화 키 (AES-256-CBC)
define('WORST_RNO_ENC_KEY', getenv('WORST_RNO_ENC_KEY') ?: 'W0RSTrn0EncKey32BytesPad00000000');

// 타임존
date_default_timezone_set('Asia/Seoul');

// 에러 표시 제어 (프로덕션에서는 false)
define('DEBUG_MODE', false);
if (!DEBUG_MODE) {
    error_reporting(0);
    ini_set('display_errors', 0);
} else {
    error_reporting(E_ALL);
    ini_set('display_errors', 1);
}
