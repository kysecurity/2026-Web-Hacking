<?php
// ============================================================
//  자동 주문 취소 크론 스크립트
//  24시간 이내 미입금 주문을 자동으로 취소합니다.
//
//  [실행 방법]
//  1. CLI 직접 실행:
//     C:\php\php.exe C:\inetpub\wwwroot\cron_cancel.php
//
//  2. Windows 작업 스케줄러 설정:
//     - 프로그램: C:\php\php.exe
//     - 인수: C:\inetpub\wwwroot\cron_cancel.php
//     - 트리거: 매 1시간마다 반복
// ============================================================

// CLI 전용 또는 내부 IP에서만 접근 허용
if (PHP_SAPI !== 'cli') {
    $ip = $_SERVER['REMOTE_ADDR'] ?? '';
    $allowed = ['127.0.0.1', '::1'];
    if (!in_array($ip, $allowed)) {
        http_response_code(403);
        exit('Forbidden');
    }
    // 간단한 토큰 검증 (URL: /cron_cancel.php?token=YOUR_SECRET_TOKEN)
    $token = $_GET['token'] ?? '';
    define('CRON_TOKEN', 'worst_m1nu_cron_2024_secret');
    if (!hash_equals(CRON_TOKEN, $token)) {
        http_response_code(403);
        exit('Invalid token');
    }
}

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';

$start     = microtime(true);
$cancelled = cancelExpiredOrders();
$elapsed   = round((microtime(true) - $start) * 1000, 1);

$log = sprintf(
    "[%s] 자동취소 실행: %d건 취소됨 (%.1fms)\n",
    date('Y-m-d H:i:s'),
    $cancelled,
    $elapsed
);

// 로그 파일 기록
$logFile = __DIR__ . '/logs/auto_cancel.log';
if (!is_dir(dirname($logFile))) @mkdir(dirname($logFile), 0755, true);
file_put_contents($logFile, $log, FILE_APPEND | LOCK_EX);

if (PHP_SAPI === 'cli') {
    echo $log;
} else {
    header('Content-Type: text/plain; charset=utf-8');
    echo $log;
}
