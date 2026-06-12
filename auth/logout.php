<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/security.php';
require_once __DIR__ . '/../includes/functions.php';

Security::initSecureSession();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (Security::validateCSRFToken($_POST['csrf_token'] ?? '')) {
        Security::logSecurity('LOGOUT', Security::getClientIP(), 'username=' . ($_SESSION['username'] ?? ''));
        session_unset();
        session_destroy();
        // 쿠키 삭제
        setcookie(session_name(), '', time() - 3600, '/', '', true, true);
        redirect('/auth/login.php', '로그아웃 되었습니다.', 'info');
    }
}
redirect('/');
