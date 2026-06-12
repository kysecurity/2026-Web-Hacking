<?php
// ============================================================
//  주문 / 결제 페이지 (무통장 입금) - 쿠폰 & 포인트 지원
// ============================================================
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/config/security.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';

Security::initSecureSession();
Security::setSecurityHeaders();

if (!isLoggedIn()) {
    redirect('/auth/login.php', '로그인 후 이용해주세요.', 'error');
}

$cart = $_SESSION['cart'] ?? [];
if (empty($cart)) {
    redirect('/cart.php', '장바구니가 비어있습니다.', 'error');
}

$pdo  = db();
$user = getCurrentUser();

// 24시간 미입금 주문 자동 취소
cancelExpiredOrders();

// ── DB 테이블 자동 생성 ─────────────────────────────────────
$pdo->exec("CREATE TABLE IF NOT EXISTS coupons (
    id INT AUTO_INCREMENT PRIMARY KEY,
    code VARCHAR(50) UNIQUE NOT NULL,
    name VARCHAR(100) NOT NULL,
    type ENUM('percent','fixed') NOT NULL DEFAULT 'percent',
    value INT NOT NULL,
    min_order INT DEFAULT 0,
    max_discount INT DEFAULT 0,
    total_qty INT DEFAULT 0,
    used_qty INT DEFAULT 0,
    valid_from DATE NULL,
    valid_until DATE NULL,
    is_active TINYINT DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)");

$pdo->exec("CREATE TABLE IF NOT EXISTS user_coupons (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    coupon_id INT NOT NULL,
    is_used TINYINT DEFAULT 0,
    used_at TIMESTAMP NULL,
    order_id INT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_user_coupon (user_id, coupon_id)
)");

$pdo->exec("CREATE TABLE IF NOT EXISTS point_history (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    amount INT NOT NULL,
    type ENUM('earn','use','admin') NOT NULL,
    description VARCHAR(200),
    order_id INT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)");

try {
    $pdo->exec("ALTER TABLE users ADD COLUMN IF NOT EXISTS points INT DEFAULT 0");
} catch (Exception $e) {}

// 상품 정보 조회
$ids   = implode(',', array_map('intval', array_keys($cart)));
$rows  = $pdo->query("SELECT id, name, price, image FROM products WHERE id IN ($ids) AND is_active = 1")->fetchAll();
$items = [];
$total = 0;
foreach ($rows as $row) {
    $qty   = $cart[$row['id']];
    $sub   = $row['price'] * $qty;
    $total += $sub;
    $items[] = array_merge($row, ['quantity' => $qty, 'subtotal' => $sub]);
}
$deliveryFee = $total >= 50000 ? 0 : 3000;
$grandTotal  = $total + $deliveryFee;

// ── 현재 유저 포인트 조회 ──────────────────────────────────
$pointsStmt = $pdo->prepare("SELECT COALESCE(points, 0) FROM users WHERE id = ?");
$pointsStmt->execute([$user['id']]);
$userPoints = (int)($pointsStmt->fetchColumn() ?: 0);

// ── 사용 가능 쿠폰 목록 ───────────────────────────────────
$couponStmt = $pdo->prepare("
    SELECT uc.id as uc_id, c.*
    FROM user_coupons uc
    JOIN coupons c ON uc.coupon_id = c.id
    WHERE uc.user_id = ? AND uc.is_used = 0 AND c.is_active = 1
      AND (c.valid_until IS NULL OR c.valid_until >= CURDATE())
      AND (c.valid_from IS NULL OR c.valid_from <= CURDATE())
    ORDER BY c.valid_until ASC
");
$couponStmt->execute([$user['id']]);
$availableCoupons = $couponStmt->fetchAll();

// ── AJAX: 쿠폰 코드 직접 입력 검증 ───────────────────────
if (isset($_GET['check_coupon'])) {
    header('Content-Type: application/json; charset=utf-8');
    $code = trim($_GET['check_coupon']);
    if (empty($code)) {
        echo json_encode(['error' => '쿠폰 코드를 입력해주세요.']);
        exit;
    }
    $stmt = $pdo->prepare("
        SELECT c.*
        FROM coupons c
        WHERE c.code = ? AND c.is_active = 1
          AND (c.valid_until IS NULL OR c.valid_until >= CURDATE())
          AND (c.valid_from IS NULL OR c.valid_from <= CURDATE())
          AND (c.total_qty = 0 OR c.used_qty < c.total_qty)
    ");
    $stmt->execute([$code]);
    $coupon = $stmt->fetch();
    if (!$coupon) {
        echo json_encode(['error' => '유효하지 않은 쿠폰 코드입니다.']);
        exit;
    }
    // 이미 보유 여부 확인
    $ownCheck = $pdo->prepare("SELECT id FROM user_coupons WHERE user_id=? AND coupon_id=?");
    $ownCheck->execute([$user['id'], $coupon['id']]);
    if ($ownCheck->fetch()) {
        echo json_encode(['error' => '이미 보유중인 쿠폰입니다. 보유 쿠폰 목록에서 선택해주세요.']);
        exit;
    }
    echo json_encode($coupon);
    exit;
}

$errors = [];

// ── POST: 주문 생성 ─────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    Security::validateCsrfToken($_POST['csrf_token'] ?? '');

    $name    = trim($_POST['name']    ?? '');
    $phone   = trim($_POST['phone']   ?? '');
    $zipcode = trim($_POST['zipcode'] ?? '');
    $addr1   = trim($_POST['addr1']   ?? '');
    $addr2   = trim($_POST['addr2']   ?? '');
    $memo    = trim($_POST['memo']    ?? '');

    // 쿠폰 / 포인트 수신
    $couponUcId    = intval($_POST['coupon_uc_id'] ?? 0);
    $couponCode    = trim($_POST['coupon_code_input'] ?? '');  // 직접 입력 코드
    $pointUseAmt   = max(0, intval($_POST['point_use'] ?? 0));

    if (!$name)  $errors[] = '수령인 이름을 입력해주세요.';
    if (!$phone) $errors[] = '연락처를 입력해주세요.';
    if (!$addr1) $errors[] = '주소를 입력해주세요.';

    if (empty($errors)) {
        // ── 쿠폰 검증 및 할인 계산 ─────────────────────────
        $couponDiscount = 0;
        $uc = null;

        // 직접 입력 쿠폰 코드 처리 (쿠폰 선택 없고 코드만 입력된 경우)
        if (!$couponUcId && $couponCode !== '') {
            // 쿠폰 조회
            $cStmt = $pdo->prepare("
                SELECT c.* FROM coupons c
                WHERE c.code = ? AND c.is_active = 1
                  AND (c.valid_until IS NULL OR c.valid_until >= CURDATE())
                  AND (c.valid_from IS NULL OR c.valid_from <= CURDATE())
                  AND (c.total_qty = 0 OR c.used_qty < c.total_qty)
            ");
            $cStmt->execute([$couponCode]);
            $directCoupon = $cStmt->fetch();
            if ($directCoupon && $total >= $directCoupon['min_order']) {
                // 보유 여부 확인 후 즉시 발급
                $ownCheck2 = $pdo->prepare("SELECT id FROM user_coupons WHERE user_id=? AND coupon_id=?");
                $ownCheck2->execute([$user['id'], $directCoupon['id']]);
                $owned = $ownCheck2->fetch();
                if (!$owned) {
                    // 발급 후 바로 사용 처리를 위해 임시 uc_id를 기억
                    $pdo->prepare("INSERT INTO user_coupons (user_id, coupon_id) VALUES (?,?)")
                        ->execute([$user['id'], $directCoupon['id']]);
                    $couponUcId = (int)$pdo->lastInsertId();
                } else {
                    $couponUcId = (int)$owned['id'];
                }
            }
        }

        if ($couponUcId) {
            $ucStmt = $pdo->prepare("
                SELECT uc.*, c.type, c.value, c.min_order, c.max_discount, c.id as coupon_id
                FROM user_coupons uc
                JOIN coupons c ON uc.coupon_id = c.id
                WHERE uc.id = ? AND uc.user_id = ? AND uc.is_used = 0 AND c.is_active = 1
            ");
            $ucStmt->execute([$couponUcId, $user['id']]);
            $uc = $ucStmt->fetch();
            if ($uc && $total >= $uc['min_order']) {
                if ($uc['type'] === 'percent') {
                    $couponDiscount = (int)round($total * $uc['value'] / 100);
                    if ($uc['max_discount'] > 0) {
                        $couponDiscount = min($couponDiscount, $uc['max_discount']);
                    }
                } else {
                    $couponDiscount = min($uc['value'], $total);
                }
            } elseif ($uc && $total < $uc['min_order']) {
                $errors[] = '쿠폰 최소 주문금액(' . formatPrice($uc['min_order']) . ')을 충족하지 못합니다.';
                $uc = null;
                $couponUcId = 0;
            }
        }

        if (empty($errors)) {
            // ── 포인트 검증 ──────────────────────────────────
            $afterCoupon = $grandTotal - $couponDiscount;
            $pointUseAmt = max(0, min($pointUseAmt, $userPoints));
            $pointUseAmt = min($pointUseAmt, $afterCoupon - 1000); // 최소 1000원 남기기
            $pointUseAmt = max(0, $pointUseAmt);

            $finalTotal  = $grandTotal - $couponDiscount - $pointUseAmt;
            $finalTotal  = max(1000, $finalTotal); // 최소 1,000원

            $address = ($zipcode ? "[{$zipcode}] " : '') . "{$addr1} {$addr2}" . ($memo ? " / 배송메모: {$memo}" : '');

            $pdo->beginTransaction();
            try {
                // 주문 INSERT
                $stmt = $pdo->prepare(
                    "INSERT INTO orders (user_id, total_amount, status, payment_method, address)
                     VALUES (?, ?, 'pending', '무통장입금', ?)"
                );
                $stmt->execute([$user['id'], $finalTotal, $address]);
                $orderId = $pdo->lastInsertId();

                // 주문 상품 INSERT
                $itemStmt = $pdo->prepare(
                    "INSERT INTO order_items (order_id, product_id, quantity, price) VALUES (?, ?, ?, ?)"
                );
                foreach ($items as $item) {
                    $itemStmt->execute([$orderId, $item['id'], $item['quantity'], $item['price']]);
                    $pdo->prepare("UPDATE products SET sold_count = sold_count + ? WHERE id = ?")
                        ->execute([$item['quantity'], $item['id']]);
                }

                // ── 쿠폰 사용 처리 ────────────────────────────
                if ($couponUcId && $uc) {
                    $pdo->prepare("UPDATE user_coupons SET is_used=1, used_at=NOW(), order_id=? WHERE id=?")
                        ->execute([$orderId, $couponUcId]);
                    $pdo->prepare("UPDATE coupons SET used_qty=used_qty+1 WHERE id=?")
                        ->execute([$uc['coupon_id']]);
                }

                // ── 포인트 사용 처리 ──────────────────────────
                if ($pointUseAmt > 0) {
                    $pdo->prepare("UPDATE users SET points=points-? WHERE id=?")
                        ->execute([$pointUseAmt, $user['id']]);
                    $pdo->prepare("INSERT INTO point_history (user_id, amount, type, description, order_id)
                                   VALUES (?, ?, 'use', '주문 포인트 사용', ?)")
                        ->execute([$user['id'], -$pointUseAmt, $orderId]);
                }

                // ── 포인트 적립 (최종 결제금액의 2%) ─────────
                $earnPoints = (int)floor($finalTotal * 0.02);
                if ($earnPoints > 0) {
                    $pdo->prepare("UPDATE users SET points=points+? WHERE id=?")
                        ->execute([$earnPoints, $user['id']]);
                    $pdo->prepare("INSERT INTO point_history (user_id, amount, type, description, order_id)
                                   VALUES (?, ?, 'earn', '주문 포인트 적립 (결제금액의 2%)', ?)")
                        ->execute([$user['id'], $earnPoints, $orderId]);
                }

                $pdo->commit();
                $_SESSION['cart']       = [];
                $_SESSION['last_order'] = $orderId;
                // 적립 포인트 세션에 저장 (완료 페이지 표시용)
                $_SESSION['last_earn_points'] = $earnPoints;
                header("Location: /order_complete.php?id={$orderId}");
                exit;
            } catch (Exception $e) {
                $pdo->rollBack();
                $errors[] = '주문 처리 중 오류가 발생했습니다. 다시 시도해주세요.';
            }
        }
    }
}

// ── POST 후 할인액 복원 (에러 시 폼 유지) ─────────────────
$displayCouponDiscount = 0;
$displayPointUse       = 0;
$displayFinalTotal     = $grandTotal;
$selectedCouponUcId    = intval($_POST['coupon_uc_id'] ?? 0);
$selectedPointUse      = max(0, intval($_POST['point_use'] ?? 0));

$pageTitle = '주문하기';
include __DIR__ . '/includes/header.php';
?>

<div class="container py-5">
    <h3 class="fw-bold mb-4"><i class="fas fa-clipboard-list text-success me-2"></i>주문하기</h3>

    <?php if (!empty($errors)): ?>
    <div class="alert alert-danger">
        <?php foreach ($errors as $err): ?><div><?= e($err) ?></div><?php endforeach; ?>
    </div>
    <?php endif; ?>

    <form method="POST" id="checkoutForm">
        <?= Security::csrfField() ?>
        <div class="row g-4">
            <!-- 배송 정보 -->
            <div class="col-lg-7">
                <div class="card shadow-sm mb-4">
                    <div class="card-header fw-bold bg-light">📦 배송 정보</div>
                    <div class="card-body">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label fw-medium">수령인 <span class="text-danger">*</span></label>
                                <input type="text" name="name" class="form-control"
                                       value="<?= e($_POST['name'] ?? $user['username'] ?? '') ?>" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-medium">연락처 <span class="text-danger">*</span></label>
                                <input type="tel" name="phone" class="form-control"
                                       placeholder="010-0000-0000"
                                       value="<?= e($_POST['phone'] ?? '') ?>" required>
                            </div>
                            <div class="col-12">
                                <label class="form-label fw-medium">주소 <span class="text-danger">*</span></label>
                                <input type="text" name="zipcode" class="form-control mb-2"
                                       style="max-width:140px;" placeholder="우편번호"
                                       value="<?= e($_POST['zipcode'] ?? '') ?>">
                                <input type="text" name="addr1" id="addr1" class="form-control mb-2"
                                       placeholder="기본 주소" value="<?= e($_POST['addr1'] ?? '') ?>" required>
                                <input type="text" name="addr2" id="addr2" class="form-control"
                                       placeholder="상세 주소 (동/호수 등)" value="<?= e($_POST['addr2'] ?? '') ?>">
                            </div>
                            <div class="col-12">
                                <label class="form-label fw-medium">배송 메모</label>
                                <select class="form-select" onchange="setMemo(this)">
                                    <option value="">선택해주세요</option>
                                    <option value="문 앞에 놔주세요">문 앞에 놔주세요</option>
                                    <option value="경비실에 맡겨주세요">경비실에 맡겨주세요</option>
                                    <option value="부재 시 문자 주세요">부재 시 문자 주세요</option>
                                    <option value="직접입력">직접 입력</option>
                                </select>
                                <input type="text" name="memo" id="memoInput" class="form-control mt-2 d-none"
                                       placeholder="배송 메모를 입력해주세요" value="<?= e($_POST['memo'] ?? '') ?>">
                            </div>
                        </div>
                    </div>
                </div>

                <!-- 쿠폰 & 포인트 -->
                <div class="card shadow-sm mb-4">
                    <div class="card-header fw-bold bg-light">🎟️ 쿠폰 &amp; 포인트</div>
                    <div class="card-body">

                        <!-- 쿠폰 선택 -->
                        <div class="mb-4">
                            <label class="form-label fw-medium mb-2">쿠폰 선택</label>
                            <input type="hidden" name="coupon_uc_id" id="couponUcId" value="<?= $selectedCouponUcId ?>">

                            <?php if (!empty($availableCoupons)): ?>
                            <select class="form-select mb-2" id="couponSelect" onchange="selectCoupon(this)">
                                <option value="0">-- 쿠폰을 선택하세요 --</option>
                                <?php foreach ($availableCoupons as $c):
                                    $discLabel = $c['type'] === 'percent'
                                        ? $c['value'] . '%' . ($c['max_discount'] > 0 ? ' (최대 ' . number_format($c['max_discount']) . '원)' : '')
                                        : number_format($c['value']) . '원';
                                    $minLabel = $c['min_order'] > 0 ? ' | 최소 ' . number_format($c['min_order']) . '원' : '';
                                    $untilLabel = $c['valid_until'] ? ' | ~' . $c['valid_until'] : '';
                                    $disabled = ($c['min_order'] > 0 && $total < $c['min_order']) ? ' disabled' : '';
                                ?>
                                <option value="<?= $c['uc_id'] ?>"
                                        data-type="<?= e($c['type']) ?>"
                                        data-value="<?= (int)$c['value'] ?>"
                                        data-min="<?= (int)$c['min_order'] ?>"
                                        data-max="<?= (int)$c['max_discount'] ?>"
                                        <?= $disabled ?>
                                        <?= ($selectedCouponUcId == $c['uc_id']) ? 'selected' : '' ?>>
                                    [<?= $discLabel ?>] <?= e($c['name']) ?><?= $minLabel ?><?= $untilLabel ?>
                                    <?= $disabled ? ' (최소금액 미달)' : '' ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                            <?php else: ?>
                            <p class="text-muted small mb-2"><i class="fas fa-info-circle me-1"></i>보유중인 쿠폰이 없습니다.</p>
                            <?php endif; ?>

                            <!-- 쿠폰 코드 직접 입력 -->
                            <div class="input-group">
                                <input type="text" id="couponCodeInput" name="coupon_code_input"
                                       class="form-control form-control-sm"
                                       placeholder="쿠폰 코드를 직접 입력하세요"
                                       value="<?= e($_POST['coupon_code_input'] ?? '') ?>">
                                <button type="button" class="btn btn-outline-success btn-sm" onclick="checkCouponCode()">
                                    <i class="fas fa-search me-1"></i>조회
                                </button>
                            </div>
                            <div id="couponCodeMsg" class="small mt-1"></div>
                            <!-- 적용된 쿠폰 할인액 표시 -->
                            <div id="couponApplied" class="alert alert-success py-2 px-3 mt-2 d-none small">
                                <i class="fas fa-tag me-1"></i>
                                <span id="couponAppliedText"></span>
                            </div>
                        </div>

                        <!-- 포인트 사용 -->
                        <div>
                            <label class="form-label fw-medium mb-1">
                                포인트 사용
                                <span class="text-muted fw-normal small ms-2">
                                    보유: <strong class="text-success"><?= number_format($userPoints) ?>P</strong>
                                </span>
                            </label>
                            <div class="input-group">
                                <input type="number" name="point_use" id="pointUseInput"
                                       class="form-control"
                                       min="0" max="<?= $userPoints ?>"
                                       value="<?= $selectedPointUse ?>"
                                       placeholder="사용할 포인트 입력"
                                       oninput="updateSummary()">
                                <span class="input-group-text">P</span>
                                <button type="button" class="btn btn-outline-secondary" onclick="useAllPoints()">
                                    전액 사용
                                </button>
                            </div>
                            <div class="form-text text-muted">
                                1포인트 = 1원 | 최소 결제금액 1,000원 유지
                            </div>
                        </div>

                    </div>
                </div>

                <!-- 결제 수단 -->
                <div class="card shadow-sm">
                    <div class="card-header fw-bold bg-light">💳 결제 수단</div>
                    <div class="card-body">
                        <div class="d-flex align-items-center gap-3 p-3 border rounded bg-light">
                            <i class="fas fa-university fs-4 text-success"></i>
                            <div>
                                <div class="fw-bold">무통장 입금</div>
                                <div class="small text-muted">주문 후 아래 계좌로 입금해주세요</div>
                            </div>
                        </div>
                        <div class="mt-3 p-3 border border-success rounded bg-success bg-opacity-10">
                            <div class="fw-bold text-success mb-2">입금 계좌 정보</div>
                            <table class="table table-sm mb-0">
                                <tr>
                                    <th class="text-muted" style="width:80px;">은행</th>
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
                            </table>
                        </div>
                        <div class="alert alert-warning mt-3 mb-0 small">
                            <i class="fas fa-exclamation-triangle me-1"></i>
                            주문 후 <strong>24시간 이내</strong> 입금하지 않으면 주문이 자동 취소됩니다.
                        </div>
                    </div>
                </div>
            </div>

            <!-- 주문 요약 -->
            <div class="col-lg-5">
                <div class="card shadow-sm sticky-top" style="top:80px;">
                    <div class="card-header fw-bold bg-light">🛒 주문 상품</div>
                    <div class="card-body p-0">
                        <ul class="list-group list-group-flush">
                        <?php foreach ($items as $item): ?>
                        <li class="list-group-item d-flex justify-content-between align-items-center">
                            <div class="d-flex align-items-center gap-2">
                                <?php if ($item['image']): ?>
                                <img src="/assets/images/products/<?= e($item['image']) ?>"
                                     style="width:44px;height:44px;object-fit:cover;border-radius:6px;" alt="">
                                <?php endif; ?>
                                <div>
                                    <div class="small fw-medium"><?= e($item['name']) ?></div>
                                    <div class="small text-muted"><?= $item['quantity'] ?>개</div>
                                </div>
                            </div>
                            <span class="fw-bold text-success"><?= formatPrice($item['subtotal']) ?></span>
                        </li>
                        <?php endforeach; ?>
                        </ul>
                    </div>
                    <div class="card-footer">
                        <!-- 금액 요약 -->
                        <div class="d-flex justify-content-between mb-1">
                            <span class="text-muted">상품 금액</span>
                            <span><?= formatPrice($total) ?></span>
                        </div>
                        <div class="d-flex justify-content-between mb-1">
                            <span class="text-muted">배송비</span>
                            <span class="<?= $deliveryFee === 0 ? 'text-success' : '' ?>">
                                <?= $deliveryFee === 0 ? '무료' : formatPrice($deliveryFee) ?>
                            </span>
                        </div>
                        <!-- 쿠폰 할인 행 (JS로 제어) -->
                        <div class="d-flex justify-content-between mb-1" id="rowCoupon" style="display:none!important;">
                            <span class="text-muted"><i class="fas fa-tag me-1 text-warning"></i>쿠폰 할인</span>
                            <span class="text-danger fw-medium" id="summCoupon">-0원</span>
                        </div>
                        <!-- 포인트 사용 행 (JS로 제어) -->
                        <div class="d-flex justify-content-between mb-1" id="rowPoint" style="display:none!important;">
                            <span class="text-muted"><i class="fas fa-coins me-1 text-warning"></i>포인트 사용</span>
                            <span class="text-danger fw-medium" id="summPoint">-0P</span>
                        </div>
                        <hr class="my-2">
                        <div class="d-flex justify-content-between fw-bold fs-5 mb-1">
                            <span>입금할 금액</span>
                            <span class="text-success" id="summTotal"><?= formatPrice($grandTotal) ?></span>
                        </div>
                        <div class="d-flex justify-content-between small text-muted mb-3">
                            <span><i class="fas fa-coins me-1 text-warning"></i>결제 시 적립 예정</span>
                            <span id="summEarn" class="text-warning fw-medium">+<?= number_format((int)floor($grandTotal * 0.02)) ?>P</span>
                        </div>
                        <button type="submit" class="btn btn-success btn-lg w-100">
                            <i class="fas fa-check me-2"></i>주문 완료
                        </button>
                        <a href="/cart.php" class="btn btn-outline-secondary w-100 mt-2">장바구니로 돌아가기</a>
                    </div>
                </div>
            </div>
        </div>
    </form>
</div>

<script>
// ── 기본 데이터 ──────────────────────────────────────────────
const TOTAL       = <?= $total ?>;
const DELIVERY    = <?= $deliveryFee ?>;
const GRAND       = <?= $grandTotal ?>;
const USER_POINTS = <?= $userPoints ?>;

let couponDiscount   = 0;
let couponDataCache  = null; // 직접 입력 쿠폰 데이터 임시 저장

// ── 배송메모 ─────────────────────────────────────────────────
function setMemo(sel) {
    const input = document.getElementById('memoInput');
    if (sel.value === '직접입력') {
        input.classList.remove('d-none');
        input.value = '';
    } else {
        input.classList.add('d-none');
        input.value = sel.value;
    }
}

// ── 쿠폰 셀렉트 변경 ─────────────────────────────────────────
function selectCoupon(sel) {
    const opt = sel.options[sel.selectedIndex];
    document.getElementById('couponUcId').value = opt.value;

    // 직접 입력 쿠폰 초기화
    document.getElementById('couponCodeInput').value = '';
    couponDataCache = null;

    if (opt.value === '0') {
        couponDiscount = 0;
        hideCouponApplied();
    } else {
        const type  = opt.dataset.type;
        const value = parseInt(opt.dataset.value);
        const max   = parseInt(opt.dataset.max);
        couponDiscount = calcCouponDiscount(type, value, max);
        showCouponApplied(opt.text.split(']')[0].replace('[','') + ' 할인');
    }
    updateSummary();
}

// ── 쿠폰 코드 직접 조회 ──────────────────────────────────────
function checkCouponCode() {
    const code = document.getElementById('couponCodeInput').value.trim();
    const msg  = document.getElementById('couponCodeMsg');
    if (!code) { msg.innerHTML = '<span class="text-danger">코드를 입력해주세요.</span>'; return; }

    msg.innerHTML = '<span class="text-muted"><i class="fas fa-spinner fa-spin me-1"></i>조회 중...</span>';

    fetch('/checkout.php?check_coupon=' + encodeURIComponent(code))
        .then(r => r.json())
        .then(data => {
            if (data.error) {
                msg.innerHTML = '<span class="text-danger"><i class="fas fa-times-circle me-1"></i>' + data.error + '</span>';
                couponDataCache = null;
                couponDiscount = 0;
                hideCouponApplied();
                document.getElementById('couponUcId').value = '0';
            } else {
                if (data.min_order > 0 && TOTAL < data.min_order) {
                    msg.innerHTML = '<span class="text-danger"><i class="fas fa-times-circle me-1"></i>최소 주문금액(' + Number(data.min_order).toLocaleString() + '원) 미달입니다.</span>';
                    couponDiscount = 0;
                    hideCouponApplied();
                    return;
                }
                couponDataCache = data;
                // 셀렉트 초기화
                if (document.getElementById('couponSelect')) {
                    document.getElementById('couponSelect').value = '0';
                }
                document.getElementById('couponUcId').value = '0'; // 코드 방식으로 처리
                couponDiscount = calcCouponDiscount(data.type, parseInt(data.value), parseInt(data.max_discount));
                const discLabel = data.type === 'percent'
                    ? data.value + '%' + (data.max_discount > 0 ? ' (최대 ' + Number(data.max_discount).toLocaleString() + '원)' : '')
                    : Number(data.value).toLocaleString() + '원';
                msg.innerHTML = '<span class="text-success"><i class="fas fa-check-circle me-1"></i>[' + discLabel + '] ' + data.name + ' 쿠폰이 적용되었습니다.</span>';
                showCouponApplied(discLabel + ' 할인 적용');
                updateSummary();
            }
        })
        .catch(() => {
            msg.innerHTML = '<span class="text-danger">조회 중 오류가 발생했습니다.</span>';
        });
}

function calcCouponDiscount(type, value, maxDiscount) {
    let disc = 0;
    if (type === 'percent') {
        disc = Math.floor(TOTAL * value / 100);
        if (maxDiscount > 0) disc = Math.min(disc, maxDiscount);
    } else {
        disc = Math.min(value, TOTAL);
    }
    return disc;
}

function showCouponApplied(text) {
    const el = document.getElementById('couponApplied');
    document.getElementById('couponAppliedText').textContent = text;
    el.classList.remove('d-none');
}

function hideCouponApplied() {
    document.getElementById('couponApplied').classList.add('d-none');
    document.getElementById('couponAppliedText').textContent = '';
}

// ── 포인트 전액 사용 ─────────────────────────────────────────
function useAllPoints() {
    // 쿠폰 할인 후 금액 기준으로 최대 포인트 계산 (최소 1000원 남김)
    const afterCoupon = GRAND - couponDiscount;
    const maxUsable   = Math.max(0, Math.min(USER_POINTS, afterCoupon - 1000));
    document.getElementById('pointUseInput').value = maxUsable;
    updateSummary();
}

// ── 금액 실시간 업데이트 ─────────────────────────────────────
function updateSummary() {
    let pointUse = parseInt(document.getElementById('pointUseInput').value) || 0;
    pointUse = Math.max(0, Math.min(pointUse, USER_POINTS));

    const afterCoupon = GRAND - couponDiscount;
    const maxPoint    = Math.max(0, afterCoupon - 1000);
    if (pointUse > maxPoint) {
        pointUse = maxPoint;
        document.getElementById('pointUseInput').value = pointUse;
    }

    let finalTotal = GRAND - couponDiscount - pointUse;
    finalTotal     = Math.max(1000, finalTotal);
    const earnPts  = Math.floor(finalTotal * 0.02);

    // 쿠폰 행
    const rowCoupon = document.getElementById('rowCoupon');
    if (couponDiscount > 0) {
        rowCoupon.style.removeProperty('display');
        document.getElementById('summCoupon').textContent = '-' + couponDiscount.toLocaleString() + '원';
    } else {
        rowCoupon.style.display = 'none';
    }

    // 포인트 행
    const rowPoint = document.getElementById('rowPoint');
    if (pointUse > 0) {
        rowPoint.style.removeProperty('display');
        document.getElementById('summPoint').textContent = '-' + pointUse.toLocaleString() + 'P';
    } else {
        rowPoint.style.display = 'none';
    }

    document.getElementById('summTotal').textContent = finalTotal.toLocaleString() + '원';
    document.getElementById('summEarn').textContent  = '+' + earnPts.toLocaleString() + 'P';
}

// 초기 렌더링
updateSummary();

// ── 폼 제출 전 포인트 값 동기화 ──────────────────────────────
document.getElementById('checkoutForm').addEventListener('submit', function() {
    let pointUse = parseInt(document.getElementById('pointUseInput').value) || 0;
    pointUse = Math.max(0, Math.min(pointUse, USER_POINTS));
    document.getElementById('pointUseInput').value = pointUse;
});
</script>

<?php include __DIR__ . '/includes/footer.php'; ?>
