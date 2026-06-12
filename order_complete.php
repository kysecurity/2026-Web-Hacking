<?php
// ============================================================
//  주문 완료 페이지
// ============================================================
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/config/security.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';

Security::initSecureSession();
Security::setSecurityHeaders();

if (!isLoggedIn()) redirect('/auth/login.php');

$orderId = intval($_GET['id'] ?? 0);
if ($orderId <= 0 || ($orderId != ($_SESSION['last_order'] ?? 0))) {
    redirect('/', '잘못된 접근입니다.', 'error');
}

$pdo  = db();
$user = getCurrentUser();

// 만료된 주문 먼저 정리
cancelExpiredOrders();

$stmt = $pdo->prepare("SELECT * FROM orders WHERE id = ? AND user_id = ?");
$stmt->execute([$orderId, $user['id']]);
$order = $stmt->fetch();
if (!$order) redirect('/', '주문 정보를 찾을 수 없습니다.', 'error');

$itemStmt = $pdo->prepare(
    "SELECT oi.quantity, oi.price, p.name, p.image
     FROM order_items oi
     JOIN products p ON p.id = oi.product_id
     WHERE oi.order_id = ?"
);
$itemStmt->execute([$orderId]);
$orderItems = $itemStmt->fetchAll();

unset($_SESSION['last_order']);

// 입금 마감 시각 계산 (created_at + 24시간)
$deadline    = strtotime($order['created_at']) + 86400;
$secondsLeft = max(0, $deadline - time());
$isCancelled = ($order['status'] === 'cancelled');
$isPending   = ($order['status'] === 'pending');

$pageTitle = '주문 완료';
include __DIR__ . '/includes/header.php';
?>

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-lg-7 text-center">

<?php if ($isCancelled): ?>
            <!-- 취소된 주문 -->
            <div style="font-size:4rem;">❌</div>
            <h3 class="fw-bold mt-3 mb-1 text-danger">주문이 취소되었습니다</h3>
            <p class="text-muted mb-4">
                주문번호 <strong>#<?= str_pad($orderId, 6, '0', STR_PAD_LEFT) ?></strong>은
                24시간 이내 미입금으로 자동 취소되었습니다.
            </p>
            <div class="alert alert-danger text-start mb-4">
                <i class="fas fa-info-circle me-2"></i>
                사용하신 쿠폰과 포인트는 자동으로 복원되었습니다.<br>
                다시 주문하시려면 장바구니에서 새로 주문해 주세요.
            </div>
            <div class="d-flex gap-3 justify-content-center">
                <a href="/shop/index.php" class="btn btn-success btn-lg">
                    <i class="fas fa-shopping-bag me-2"></i>쇼핑 계속하기
                </a>
                <a href="/" class="btn btn-outline-secondary btn-lg">홈으로</a>
            </div>
<?php else: ?>
            <div style="font-size:4rem;">✅</div>
            <h3 class="fw-bold mt-3 mb-1">주문이 완료되었습니다!</h3>
            <p class="text-muted mb-4">주문번호 <strong class="text-success">#<?= str_pad($orderId, 6, '0', STR_PAD_LEFT) ?></strong></p>

            <div class="card shadow-sm text-start mb-4">
                <div class="card-header fw-bold bg-light">주문 상품</div>
                <ul class="list-group list-group-flush">
                <?php foreach ($orderItems as $item): ?>
                <li class="list-group-item d-flex justify-content-between align-items-center">
                    <div class="d-flex align-items-center gap-2">
                        <?php if ($item['image']): ?>
                        <img src="/assets/images/products/<?= e($item['image']) ?>"
                             style="width:48px;height:48px;object-fit:cover;border-radius:6px;" alt="">
                        <?php endif; ?>
                        <div>
                            <div class="fw-medium"><?= e($item['name']) ?></div>
                            <div class="small text-muted"><?= $item['quantity'] ?>개 × <?= formatPrice($item['price']) ?></div>
                        </div>
                    </div>
                    <span class="fw-bold text-success"><?= formatPrice($item['price'] * $item['quantity']) ?></span>
                </li>
                <?php endforeach; ?>
                </ul>
                <div class="card-footer">
                    <div class="d-flex justify-content-between fw-bold fs-5">
                        <span>총 결제금액</span>
                        <span class="text-success"><?= formatPrice($order['total_amount']) ?></span>
                    </div>
                </div>
            </div>

            <div class="card shadow-sm text-start mb-4">
                <div class="card-body">
                    <div class="d-flex gap-2 mb-2">
                        <span class="text-muted" style="min-width:80px;">배송 주소</span>
                        <span><?= e($order['address']) ?></span>
                    </div>
                    <div class="d-flex gap-2">
                        <span class="text-muted" style="min-width:80px;">주문 상태</span>
                        <span class="badge bg-warning text-dark">입금 대기 중</span>
                    </div>
                </div>
            </div>

            <!-- 입금 안내 -->
            <div class="card border-success shadow-sm text-start mb-4">
                <div class="card-header bg-success text-white fw-bold">
                    <i class="fas fa-university me-2"></i>입금 계좌 안내
                </div>
                <div class="card-body">
                    <table class="table table-sm mb-3">
                        <tr>
                            <th class="text-muted" style="width:90px;">은행</th>
                            <td class="fw-bold">농협은행</td>
                        </tr>
                        <tr>
                            <th class="text-muted">계좌번호</th>
                            <td class="fw-bold fs-5">356-1403337223</td>
                        </tr>
                        <tr>
                            <th class="text-muted">예금주</th>
                            <td class="fw-bold">정민우</td>
                        </tr>
                        <tr>
                            <th class="text-muted">입금 금액</th>
                            <td class="fw-bold text-success fs-5"><?= formatPrice($order['total_amount']) ?></td>
                        </tr>
                    </table>
                    <!-- 실시간 카운트다운 -->
                    <div class="alert mb-0 <?= $secondsLeft < 3600 ? 'alert-danger' : 'alert-warning' ?>">
                        <div class="d-flex align-items-center gap-2 mb-1">
                            <i class="fas fa-clock"></i>
                            <strong>입금 마감까지 남은 시간</strong>
                        </div>
                        <div id="countdown" class="fs-4 fw-bold font-monospace text-center py-1">
                            <?php
                            $h = floor($secondsLeft / 3600);
                            $m = floor(($secondsLeft % 3600) / 60);
                            $s = $secondsLeft % 60;
                            printf('%02d:%02d:%02d', $h, $m, $s);
                            ?>
                        </div>
                        <div class="small text-center mt-1">
                            마감: <?= date('Y년 m월 d일 H:i', $deadline) ?>
                        </div>
                    </div>
                </div>
            </div>

            <div class="d-flex gap-3 justify-content-center">
                <a href="/shop/index.php" class="btn btn-success btn-lg">
                    <i class="fas fa-shopping-bag me-2"></i>쇼핑 계속하기
                </a>
                <a href="/" class="btn btn-outline-secondary btn-lg">홈으로</a>
            </div>

<?php endif; // end if cancelled ?>

        </div>
    </div>
</div>

<script>
(function() {
    var secondsLeft = <?= $secondsLeft ?>;
    var el = document.getElementById('countdown');
    if (!el || secondsLeft <= 0) return;

    function update() {
        if (secondsLeft <= 0) {
            el.textContent = '00:00:00';
            el.closest('.alert').className = 'alert alert-danger';
            // 페이지 새로고침 (취소 상태 반영)
            setTimeout(function(){ location.reload(); }, 2000);
            return;
        }
        var h = Math.floor(secondsLeft / 3600);
        var m = Math.floor((secondsLeft % 3600) / 60);
        var s = secondsLeft % 60;
        el.textContent = String(h).padStart(2,'0') + ':' + String(m).padStart(2,'0') + ':' + String(s).padStart(2,'0');
        if (secondsLeft < 3600) {
            el.closest('.alert').className = 'alert alert-danger mb-0';
        }
        secondsLeft--;
    }

    update();
    setInterval(update, 1000);
})();
</script>

<?php include __DIR__ . '/includes/footer.php'; ?>
