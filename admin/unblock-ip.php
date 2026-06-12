<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/security.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

Security::initSecureSession();
Security::requireAdmin();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && Security::validateCSRFToken($_POST['csrf_token'] ?? '')) {
    $ip = trim($_POST['ip'] ?? '');
    if (filter_var($ip, FILTER_VALIDATE_IP)) {
        db()->prepare("DELETE FROM ip_blocks WHERE ip = ?")->execute([$ip]);
        db()->prepare("DELETE FROM login_attempts WHERE ip = ?")->execute([$ip]);
        Security::logSecurity('IP_UNBLOCKED', Security::getClientIP(), "unblocked_ip=$ip");
        redirect('/admin/dashboard.php', "IP {$ip}의 차단이 해제되었습니다.", 'success');
    }
}
redirect('/admin/dashboard.php');
