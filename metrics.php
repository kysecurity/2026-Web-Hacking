<?php
// ============================================================
//  Prometheus 메트릭 엔드포인트
//  + Node Exporter / Custom Exporter 연동 포인트
//
//  접근: GET /metrics.php?token=<METRICS_TOKEN>
//  Prometheus scrape_config:
//    - job_name: 'm1nukit'
//      static_configs:
//        - targets: ['localhost:80']
//      metrics_path: '/metrics.php'
//      params:
//        token: ['<METRICS_TOKEN>']
// ============================================================

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/config/database.php';

// 토큰 인증 (무단 메트릭 노출 방지)
$token = $_GET['token'] ?? $_SERVER['HTTP_AUTHORIZATION'] ?? '';
$token = str_replace('Bearer ', '', $token);
if ($token !== METRICS_TOKEN) {
    http_response_code(403);
    header('Content-Type: text/plain');
    echo "# Forbidden: Invalid metrics token\n";
    exit;
}

// IP 제한 (Prometheus 서버 IP만 허용 - 운영 시 설정)
// $allowedIPs = ['127.0.0.1', '::1', '10.0.0.100'];
// if (!in_array($_SERVER['REMOTE_ADDR'], $allowedIPs)) { http_response_code(403); exit; }

header('Content-Type: text/plain; version=0.0.4; charset=utf-8');

$pdo = db();
$now = time();

// ---- DB 메트릭 수집 ----
$metrics = [];

// 사용자 통계
$metrics['m1nukit_users_total']          = $pdo->query("SELECT COUNT(*) FROM users WHERE is_active = 1")->fetchColumn();
$metrics['m1nukit_users_admin_total']    = $pdo->query("SELECT COUNT(*) FROM users WHERE role IN ('master_admin','sub_admin') AND is_active = 1")->fetchColumn();

// 게시글 통계
$metrics['m1nukit_posts_total']          = $pdo->query("SELECT COUNT(*) FROM posts WHERE is_deleted = 0")->fetchColumn();
$metrics['m1nukit_posts_today']          = $pdo->query("SELECT COUNT(*) FROM posts WHERE DATE(created_at) = CURDATE() AND is_deleted = 0")->fetchColumn();

// 보안 메트릭
$metrics['m1nukit_blocked_ips_active']   = $pdo->query("SELECT COUNT(*) FROM ip_blocks WHERE blocked_until > NOW()")->fetchColumn();
$metrics['m1nukit_login_failures_1h']    = $pdo->query("SELECT COUNT(*) FROM login_attempts WHERE success = 0 AND attempted_at > DATE_SUB(NOW(), INTERVAL 1 HOUR)")->fetchColumn();
$metrics['m1nukit_login_success_1h']     = $pdo->query("SELECT COUNT(*) FROM login_attempts WHERE success = 1 AND attempted_at > DATE_SUB(NOW(), INTERVAL 1 HOUR)")->fetchColumn();
$metrics['m1nukit_security_events_24h']  = $pdo->query("SELECT COUNT(*) FROM security_logs WHERE created_at > DATE_SUB(NOW(), INTERVAL 24 HOUR)")->fetchColumn();
$metrics['m1nukit_sql_injection_attempts']= $pdo->query("SELECT COUNT(*) FROM security_logs WHERE type = 'SQL_INJECTION_ATTEMPT'")->fetchColumn();

// 보안 이벤트 타입별
$secByType = $pdo->query(
    "SELECT type, COUNT(*) as cnt FROM security_logs WHERE created_at > DATE_SUB(NOW(), INTERVAL 24 HOUR) GROUP BY type"
)->fetchAll();

// 상품 통계
$metrics['m1nukit_products_active']      = $pdo->query("SELECT COUNT(*) FROM products WHERE is_active = 1")->fetchColumn();

// PHP 시스템 메트릭
$metrics['m1nukit_php_memory_usage_bytes']     = memory_get_usage(true);
$metrics['m1nukit_php_memory_peak_bytes']       = memory_get_peak_usage(true);
$metrics['m1nukit_server_timestamp']            = $now;

// 디스크 메트릭
$diskFree  = disk_free_space('/') ?: 0;
$diskTotal = disk_total_space('/') ?: 0;
$metrics['m1nukit_disk_free_bytes']  = $diskFree;
$metrics['m1nukit_disk_total_bytes'] = $diskTotal;
$metrics['m1nukit_disk_used_bytes']  = $diskTotal - $diskFree;

// 업로드 디렉터리 크기
$uploadSize = 0;
if (is_dir(UPLOAD_DIR)) {
    foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator(UPLOAD_DIR)) as $file) {
        if ($file->isFile()) $uploadSize += $file->getSize();
    }
}
$metrics['m1nukit_uploads_total_bytes'] = $uploadSize;

// ---- Prometheus 텍스트 포맷 출력 ----
echo "# HELP m1nukit_info 미누 kit 밀키트몰 웹사이트 정보\n";
echo "# TYPE m1nukit_info gauge\n";
echo 'm1nukit_info{version="1.0.0",site="m1nukit"} 1' . "\n\n";

foreach ($metrics as $name => $value) {
    echo "# TYPE {$name} gauge\n";
    echo "{$name} {$value}\n\n";
}

// 보안 이벤트 타입별 메트릭
echo "# HELP m1nukit_security_event_type_24h 24시간 보안 이벤트 타입별 카운트\n";
echo "# TYPE m1nukit_security_event_type_24h gauge\n";
foreach ($secByType as $row) {
    $type = preg_replace('/[^a-zA-Z0-9_]/', '_', $row['type']);
    echo "m1nukit_security_event_type_24h{type=\"{$type}\"} {$row['cnt']}\n";
}
echo "\n";

// 시스템 응답 시간 측정
$responseTime = microtime(true) - $_SERVER['REQUEST_TIME_FLOAT'];
echo "# HELP m1nukit_metrics_scrape_duration_seconds 메트릭 수집 소요 시간\n";
echo "# TYPE m1nukit_metrics_scrape_duration_seconds gauge\n";
echo "m1nukit_metrics_scrape_duration_seconds {$responseTime}\n\n";

echo "# EOF\n";
