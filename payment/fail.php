<?php
// ============================================================
//  토스페이먼츠 결제 실패 / 취소 콜백
// ============================================================
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/security.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

Security::initSecureSession();
Security::setSecurityHeaders();

$code    = htmlspecialchars($_GET['code']    ?? 'UNKNOWN', ENT_QUOTES);
$message = htmlspecialchars($_GET['message'] ?? '결제가 취소되었습니다.', ENT_QUOTES);

// 미완료 주문이 있으면 cancelled 처리
if (isLoggedIn()) {
    $pendingId = $_SESSION['pending_order_id'] ?? 0;
    if ($pendingId) {
        $pdo  = db();
        $user = getCurrentUser();
        $pdo->prepare("UPDATE orders SET status = 'cancelled' WHERE id = ? AND user_id = ? AND status = 'pending'")
            ->execute([$pendingId, $user['id']]);
        unset($_SESSION['pending_order_id']);
    }
}

$pageTitle = '결제 실패';
include __DIR__ . '/../includes/header.php';
?>

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-lg-6 text-center">
            <div style="font-size:4rem;">❌</div>
            <h3 class="fw-bold mt-3 mb-2">결제에 실패했습니다</h3>
            <p class="text-muted mb-1">오류 코드: <code><?= $code ?></code></p>
            <p class="text-danger mb-4"><?= $message ?></p>

            <div class="d-flex gap-3 justify-content-center">
                <a href="/checkout.php" class="btn btn-success btn-lg">
                    <i class="fas fa-redo me-2"></i>다시 시도
                </a>
                <a href="/cart.php" class="btn btn-outline-secondary btn-lg">장바구니로</a>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
