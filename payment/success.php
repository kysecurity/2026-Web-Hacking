<?php
// ============================================================
//  토스페이먼츠 결제 성공 콜백
//  GET: paymentKey, orderId, amount
// ============================================================
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/security.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

Security::initSecureSession();
Security::setSecurityHeaders();

if (!isLoggedIn()) {
    redirect('/auth/login.php');
}

$paymentKey = $_GET['paymentKey'] ?? '';
$tossOrderId = $_GET['orderId']   ?? '';
$amount     = intval($_GET['amount'] ?? 0);

if (!$paymentKey || !$tossOrderId || $amount <= 0) {
    redirect('/', '잘못된 접근입니다.', 'error');
}

$pdo  = db();
$user = getCurrentUser();

// DB에서 주문 조회 (본인 + 금액 일치 확인)
$stmt = $pdo->prepare("SELECT * FROM orders WHERE toss_order_id = ? AND user_id = ? AND status = 'pending'");
$stmt->execute([$tossOrderId, $user['id']]);
$order = $stmt->fetch();

if (!$order) {
    redirect('/', '주문 정보를 찾을 수 없거나 이미 처리된 주문입니다.', 'error');
}

if ((int)$order['total_amount'] !== $amount) {
    redirect('/', '결제 금액이 일치하지 않습니다.', 'error');
}

// ── 토스 서버 측 결제 승인 요청 ────────────────────────────
$authHeader = 'Basic ' . base64_encode(TOSS_SECRET_KEY . ':');
$body = json_encode([
    'paymentKey' => $paymentKey,
    'orderId'    => $tossOrderId,
    'amount'     => $amount,
]);

$context = stream_context_create([
    'http' => [
        'method'  => 'POST',
        'header'  => implode("\r\n", [
            'Authorization: ' . $authHeader,
            'Content-Type: application/json',
        ]),
        'content' => $body,
        'ignore_errors' => true,
    ],
]);

$response = file_get_contents(TOSS_API_URL, false, $context);
$result   = json_decode($response, true);

// 승인 성공 여부 확인
if (isset($result['paymentKey']) && $result['status'] === 'DONE') {
    // 주문 상태 업데이트
    $pdo->prepare(
        "UPDATE orders SET status = 'paid', payment_key = ?, payment_method = ? WHERE id = ?"
    )->execute([$paymentKey, $result['method'] ?? '', $order['id']]);

    // 장바구니 비우기 + 판매수량 증가
    $pdo->prepare("SELECT * FROM order_items WHERE order_id = ?")->execute([$order['id']]);
    // sold_count 업데이트
    $itemStmt = $pdo->prepare("SELECT product_id, quantity FROM order_items WHERE order_id = ?");
    $itemStmt->execute([$order['id']]);
    foreach ($itemStmt->fetchAll() as $item) {
        $pdo->prepare("UPDATE products SET sold_count = sold_count + ? WHERE id = ?")
            ->execute([$item['quantity'], $item['product_id']]);
    }

    $_SESSION['cart']       = [];
    $_SESSION['last_order'] = $order['id'];

    header('Location: /order_complete.php?id=' . $order['id']);
    exit;
} else {
    // 승인 실패
    $code    = $result['code']    ?? 'UNKNOWN';
    $message = $result['message'] ?? '결제 승인에 실패했습니다.';

    // 주문 취소 처리
    $pdo->prepare("UPDATE orders SET status = 'cancelled' WHERE id = ?")->execute([$order['id']]);

    redirect('/payment/fail.php?code=' . urlencode($code) . '&message=' . urlencode($message));
}
