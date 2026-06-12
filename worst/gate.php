<?php
// WORST 사이트 진입 게이트 검증
// 미누kit 로그인에서 worst/worst 입력 시 발급된 서명 쿠키를 검증
// 쿠키 없거나 위조 시 403 반환

// 비밀키는 config.php(→환경변수)에서 우선 참조, 직접 include 시만 fallback 정의
if (!defined('WORST_GATE_SECRET')) {
    define('WORST_GATE_SECRET',       getenv('WORST_GATE_SECRET')       ?: 'WORST_GATE_X9K2M7P4Q1Z2024');
}
if (!defined('WORST_GATE_ADMIN_SECRET')) {
    define('WORST_GATE_ADMIN_SECRET', getenv('WORST_GATE_ADMIN_SECRET') ?: 'WORST_GATE_ADMIN_A3R8N5W2024');
}

function worst_gate_check(): void {
    $cookie = $_COOKIE['_wg'] ?? '';
    if (!$cookie) {
        http_response_code(403);
        exit;
    }
    $parts = explode('.', $cookie, 2);
    if (count($parts) !== 2) {
        http_response_code(403);
        exit;
    }
    [$ts, $sig] = $parts;
    $expected = hash_hmac('sha256', $ts, WORST_GATE_SECRET);
    if (!hash_equals($expected, $sig)) {
        http_response_code(403);
        exit;
    }
    // 24시간 유효
    if (time() - (int)$ts > 86400) {
        http_response_code(403);
        exit;
    }
}

function worst_gate_issue(): void {
    $ts  = (string)time();
    $sig = hash_hmac('sha256', $ts, WORST_GATE_SECRET);
    setcookie('_wg', $ts . '.' . $sig, [
        'expires'  => time() + 86400,
        'path'     => '/worst',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
}

// ── 관리자 일회용 게이트 쿠키 발급 (미누 kit 로그인에서 호출) ──
function worst_gate_issue_admin(): void {
    $ts  = (string)time();
    $sig = hash_hmac('sha256', 'ADMIN.' . $ts, WORST_GATE_ADMIN_SECRET);
    setcookie('_wga', $ts . '.' . $sig, [
        'expires'  => time() + 300, // 5분 유효
        'path'     => '/worst',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
}

// ── 관리자 게이트 쿠키 검증 + 소비 (한 번 사용 후 삭제) ──
function worst_gate_consume_admin(): bool {
    $cookie = $_COOKIE['_wga'] ?? '';
    if (!$cookie) return false;
    $parts = explode('.', $cookie, 2);
    if (count($parts) !== 2) return false;
    [$ts, $sig] = $parts;
    $expected = hash_hmac('sha256', 'ADMIN.' . $ts, WORST_GATE_ADMIN_SECRET);
    if (!hash_equals($expected, $sig)) return false;
    if (time() - (int)$ts > 300) return false; // 5분 만료
    // 쿠키 즉시 삭제 (일회용)
    setcookie('_wga', '', [
        'expires'  => time() - 3600,
        'path'     => '/worst',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    return true;
}
