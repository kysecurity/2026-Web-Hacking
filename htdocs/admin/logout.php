<?php
if (session_status() !== PHP_SESSION_ACTIVE) {
	session_start();
}

// Remove admin-specific session keys
unset($_SESSION['admin_id'], $_SESSION['role']);

// Clear all session data
$_SESSION = [];

// Clear session cookie if used
if (ini_get('session.use_cookies')) {
	$params = session_get_cookie_params();
	setcookie(session_name(), '', time() - 42000,
		$params['path'] ?? '/', $params['domain'] ?? '', $params['secure'] ?? false, $params['httponly'] ?? true);
}

session_destroy();

// Redirect to admin login
header('Location: /admin/login.php');
exit;