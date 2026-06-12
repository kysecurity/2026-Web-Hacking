<?php
// ============================================================
//  Alertmanager 웹훅 - 사이트 다운 시 자동 URL 전환
//  Prometheus → Alertmanager → 이 웹훅 → HAProxy/Nginx 재설정
// ============================================================

$webhookToken = 'webhook_secret_token_2024';
$receivedToken = str_replace('Bearer ', '', $_SERVER['HTTP_AUTHORIZATION'] ?? '');

if ($receivedToken !== $webhookToken) {
    http_response_code(403);
    exit('Forbidden');
}

$payload = file_get_contents('php://input');
$data    = json_decode($payload, true);

if (!$data) {
    http_response_code(400);
    exit('Invalid payload');
}

$logFile = __DIR__ . '/../logs/failover.log';

foreach ($data['alerts'] as $alert) {
    $alertName = $alert['labels']['alertname'] ?? '';
    $status    = $alert['status']; // firing / resolved
    $instance  = $alert['labels']['instance'] ?? '';

    $logEntry = sprintf(
        "[%s] STATUS=%s ALERT=%s INSTANCE=%s\n",
        date('Y-m-d H:i:s'), $status, $alertName, $instance
    );
    file_put_contents($logFile, $logEntry, FILE_APPEND | LOCK_EX);

    // ---- 사이트 다운 감지 시 처리 ----
    if ($alertName === 'WebsiteDown' && $status === 'firing') {

        // 옵션 1: HAProxy 백업 서버로 전환
        // shell_exec("haproxy -f /etc/haproxy/haproxy-backup.cfg -p /var/run/haproxy.pid -D -sf $(cat /var/run/haproxy.pid)");

        // 옵션 2: Nginx upstream 변경
        // $nginxConf = file_get_contents('/etc/nginx/conf.d/m1nukit.conf');
        // $nginxConf = str_replace('server main-server:80;', 'server backup-server:80;', $nginxConf);
        // file_put_contents('/etc/nginx/conf.d/m1nukit.conf', $nginxConf);
        // shell_exec('nginx -s reload');

        // 옵션 3: DNS 변경 (Cloudflare API)
        // changeDnsToBackup($instance);

        // 알림 로그
        file_put_contents($logFile,
            "[" . date('Y-m-d H:i:s') . "] FAILOVER_ACTIVATED: $instance → backup\n",
            FILE_APPEND | LOCK_EX
        );

        // 관리자에게 추가 알림 (이메일/슬랙)
        sendFailoverNotification($instance, 'backup');
    }

    // ---- 복구 시 주 서버로 복귀 ----
    if ($alertName === 'WebsiteDown' && $status === 'resolved') {
        // 주 서버로 복귀 처리
        file_put_contents($logFile,
            "[" . date('Y-m-d H:i:s') . "] FAILBACK_ACTIVATED: $instance → primary\n",
            FILE_APPEND | LOCK_EX
        );
        sendFailoverNotification($instance, 'primary');
    }
}

http_response_code(200);
echo json_encode(['status' => 'ok']);

// ---- 헬퍼 함수 ----
function sendFailoverNotification(string $instance, string $target): void {
    $subject = "[미누 kit] 서버 전환: $instance → $target";
    $message = "사이트 $instance 가 $target 서버로 전환되었습니다.\n";
    $message .= "시간: " . date('Y-m-d H:i:s') . "\n";
    // mail('admin@m1nu-kit.com', $subject, $message);
}
