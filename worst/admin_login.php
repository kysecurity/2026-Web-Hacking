<?php
// ============================================================
//  WORST 관리자 자동 로그인 중계 페이지
//  미누 kit 로그인에서 m1nukit_master 계정으로 들어올 때만 접근 가능.
//  직접 URL 입력 시 미누 kit 로그인으로 리다이렉트.
// ============================================================
require_once __DIR__ . '/gate.php';

// ① 일반 게이트 쿠키(_wg) 먼저 확인 — 없으면 미누 kit 로그인으로
$wg = $_COOKIE['_wg'] ?? '';
if ($wg) {
    $parts = explode('.', $wg, 2);
    if (count($parts) === 2) {
        [$ts, $sig] = $parts;
        $expected = hash_hmac('sha256', $ts, WORST_GATE_SECRET);
        $wgOk = hash_equals($expected, $sig) && (time() - (int)$ts <= 86400);
    } else {
        $wgOk = false;
    }
} else {
    $wgOk = false;
}

if (!$wgOk) {
    header('Location: /auth/login.php');
    exit;
}

// ② 세션 시작
session_name('worst_session');
session_start();

// ③ 이미 관리자 세션이 살아있으면 바로 이동
if (!empty($_SESSION['worst_admin'])) {
    header('Location: /worst/admin.php');
    exit;
}

// ④ 관리자 일회용 게이트 쿠키(_wga) 검증 + 소비
if (worst_gate_consume_admin()) {
    // 유효 — 관리자 세션 발급
    session_regenerate_id(true);
    $_SESSION['worst_admin']      = true;
    $_SESSION['worst_admin_user'] = 'm1nukit_master';
    header('Location: /worst/admin.php');
    exit;
}

// ⑤ _wga 쿠키 없음 = 직접 URL 입력 또는 만료
//    미누 kit 로그인으로 돌려보냄
header('Location: /auth/login.php');
exit;
