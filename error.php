<?php
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/config/security.php';
require_once __DIR__ . '/includes/functions.php';

Security::initSecureSession();
Security::setSecurityHeaders();

$code = intval($_GET['code'] ?? 404);
$allowed = [400, 403, 404, 500];
if (!in_array($code, $allowed)) $code = 404;

http_response_code($code);

$messages = [
    400 => ['잘못된 요청', '올바르지 않은 요청입니다.'],
    403 => ['접근 거부', '이 페이지에 접근할 권한이 없습니다.'],
    404 => ['페이지를 찾을 수 없음', '요청하신 페이지를 찾을 수 없습니다.'],
    500 => ['서버 오류', '일시적인 서버 오류가 발생했습니다.'],
];

$pageTitle = $code . ' - ' . $messages[$code][0];
include __DIR__ . '/includes/header.php';
?>
<div class="container py-5 text-center">
    <div class="error-page">
        <div class="error-code"><?= $code ?></div>
        <h2 class="fw-bold"><?= $messages[$code][0] ?></h2>
        <p class="text-muted"><?= $messages[$code][1] ?></p>
        <div class="mt-4">
            <a href="/" class="btn btn-success me-2"><i class="fas fa-home me-1"></i>홈으로</a>
            <a href="javascript:history.back()" class="btn btn-outline-secondary"><i class="fas fa-arrow-left me-1"></i>뒤로가기</a>
        </div>
    </div>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
