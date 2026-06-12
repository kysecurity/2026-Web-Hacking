<?php
// ============================================================
//  장바구니
// ============================================================
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/config/security.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';

Security::initSecureSession();
Security::setSecurityHeaders();

$pdo = db();

// ── POST 처리 ──────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    Security::validateCsrfToken($_POST['csrf_token'] ?? '');

    $action     = $_POST['action'] ?? 'add';
    $product_id = intval($_POST['product_id'] ?? 0);
    $quantity   = max(1, min(10, intval($_POST['quantity'] ?? 1)));
    $buy_now    = isset($_POST['buy_now']);

    if (!isset($_SESSION['cart'])) $_SESSION['cart'] = [];

    if ($action === 'add' && $product_id > 0) {
        // 상품 존재 + 재고 확인
        $stmt = $pdo->prepare("SELECT id, stock FROM products WHERE id = ? AND is_active = 1");
        $stmt->execute([$product_id]);
        $p = $stmt->fetch();
        if ($p && $p['stock'] > 0) {
            $cur = $_SESSION['cart'][$product_id] ?? 0;
            $_SESSION['cart'][$product_id] = min(10, $cur + $quantity);
        }
        if ($buy_now) {
            header('Location: /checkout.php');
            exit;
        }
        redirect('/cart.php', '장바구니에 담았습니다.');
    }

    if ($action === 'update' && $product_id > 0) {
        if ($quantity <= 0) {
            unset($_SESSION['cart'][$product_id]);
        } else {
            $_SESSION['cart'][$product_id] = $quantity;
        }
        redirect('/cart.php');
    }

    if ($action === 'remove' && $product_id > 0) {
        unset($_SESSION['cart'][$product_id]);
        redirect('/cart.php');
    }

    if ($action === 'clear') {
        $_SESSION['cart'] = [];
        redirect('/cart.php');
    }
}

// ── 장바구니 상품 조회 ──────────────────────────────────────
$cart     = $_SESSION['cart'] ?? [];
$items    = [];
$total    = 0;

if ($cart) {
    $ids  = implode(',', array_map('intval', array_keys($cart)));
    $rows = $pdo->query("SELECT id, name, price, original_price, image, stock FROM products WHERE id IN ($ids) AND is_active = 1")->fetchAll();
    foreach ($rows as $row) {
        $qty   = $cart[$row['id']];
        $sub   = $row['price'] * $qty;
        $total += $sub;
        $items[] = array_merge($row, ['quantity' => $qty, 'subtotal' => $sub]);
    }
}

$deliveryFee = ($total >= 50000 || $total === 0) ? 0 : 3000;
$grandTotal  = $total + $deliveryFee;

$pageTitle = '장바구니';
include __DIR__ . '/includes/header.php';
?>

<div class="container py-5">
    <h3 class="fw-bold mb-4"><i class="fas fa-shopping-cart text-success me-2"></i>장바구니</h3>

    <?php $flash = getFlashMessage(); if ($flash['message']): ?>
    <div class="alert alert-<?= $flash['type'] === 'error' ? 'danger' : 'success' ?> alert-dismissible fade show">
        <?= e($flash['message']) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    <?php endif; ?>

    <?php if (empty($items)): ?>
    <div class="text-center py-5">
        <div style="font-size:4rem;">🛒</div>
        <p class="text-muted mt-3">장바구니가 비어있습니다.</p>
        <a href="/shop/index.php" class="btn btn-success mt-2">쇼핑 계속하기</a>
    </div>
    <?php else: ?>
    <div class="row g-4">
        <!-- 상품 목록 -->
        <div class="col-lg-8">
            <div class="card shadow-sm">
                <div class="card-body p-0">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th class="ps-3">상품</th>
                                <th class="text-center" style="width:140px;">수량</th>
                                <th class="text-end">금액</th>
                                <th style="width:50px;"></th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($items as $item): ?>
                        <tr>
                            <td class="ps-3">
                                <div class="d-flex align-items-center gap-3">
                                    <?php if ($item['image']): ?>
                                    <img src="/assets/images/products/<?= e($item['image']) ?>"
                                         style="width:64px;height:64px;object-fit:cover;border-radius:8px;"
                                         alt="<?= e($item['name']) ?>">
                                    <?php else: ?>
                                    <div style="width:64px;height:64px;background:#f0f0f0;border-radius:8px;display:flex;align-items:center;justify-content:center;font-size:1.8rem;">🥘</div>
                                    <?php endif; ?>
                                    <div>
                                        <a href="/shop/product.php?id=<?= $item['id'] ?>" class="fw-semibold text-dark text-decoration-none">
                                            <?= e($item['name']) ?>
                                        </a>
                                        <div class="small text-muted"><?= formatPrice($item['price']) ?> / 1개</div>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <form method="POST" class="d-flex align-items-center justify-content-center gap-1">
                                    <?= Security::csrfField() ?>
                                    <input type="hidden" name="action" value="update">
                                    <input type="hidden" name="product_id" value="<?= $item['id'] ?>">
                                    <button type="button" class="btn btn-outline-secondary btn-sm"
                                        onclick="stepQty(this,-1)">−</button>
                                    <input type="number" name="quantity" value="<?= $item['quantity'] ?>"
                                           min="1" max="10" style="width:48px;"
                                           class="form-control form-control-sm text-center qty-input"
                                           onchange="this.closest('form').submit()">
                                    <button type="button" class="btn btn-outline-secondary btn-sm"
                                        onclick="stepQty(this,1)">+</button>
                                </form>
                            </td>
                            <td class="text-end fw-bold text-success"><?= formatPrice($item['subtotal']) ?></td>
                            <td class="text-center">
                                <form method="POST">
                                    <?= Security::csrfField() ?>
                                    <input type="hidden" name="action" value="remove">
                                    <input type="hidden" name="product_id" value="<?= $item['id'] ?>">
                                    <button type="submit" class="btn btn-sm btn-link text-danger p-0"
                                            onclick="return confirm('삭제할까요?')">
                                        <i class="fas fa-times"></i>
                                    </button>
                                </form>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="d-flex justify-content-between mt-3">
                <a href="/shop/index.php" class="btn btn-outline-secondary">
                    <i class="fas fa-arrow-left me-1"></i>쇼핑 계속하기
                </a>
                <form method="POST">
                    <?= Security::csrfField() ?>
                    <input type="hidden" name="action" value="clear">
                    <button type="submit" class="btn btn-outline-danger"
                            onclick="return confirm('장바구니를 비울까요?')">
                        <i class="fas fa-trash me-1"></i>전체 삭제
                    </button>
                </form>
            </div>
        </div>

        <!-- 결제 요약 -->
        <div class="col-lg-4">
            <div class="card shadow-sm">
                <div class="card-header bg-success text-white fw-bold">주문 요약</div>
                <div class="card-body">
                    <div class="d-flex justify-content-between mb-2">
                        <span class="text-muted">상품 금액</span>
                        <span><?= formatPrice($total) ?></span>
                    </div>
                    <div class="d-flex justify-content-between mb-3">
                        <span class="text-muted">배송비</span>
                        <span class="<?= $deliveryFee === 0 ? 'text-success' : '' ?>">
                            <?= $deliveryFee === 0 ? '무료' : formatPrice($deliveryFee) ?>
                        </span>
                    </div>
                    <?php if ($deliveryFee > 0): ?>
                    <div class="alert alert-warning py-2 small">
                        <?= formatPrice(50000 - $total) ?> 더 담으면 무료배송!
                    </div>
                    <?php endif; ?>
                    <hr>
                    <div class="d-flex justify-content-between fw-bold fs-5 mb-4">
                        <span>총 결제금액</span>
                        <span class="text-success"><?= formatPrice($grandTotal) ?></span>
                    </div>
                    <a href="/checkout.php" class="btn btn-success btn-lg w-100">
                        <i class="fas fa-lock me-2"></i>주문하기
                    </a>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>
</div>

<script>
function stepQty(btn, delta) {
    const form  = btn.closest('form');
    const input = form.querySelector('.qty-input');
    const val   = Math.max(1, Math.min(10, parseInt(input.value) + delta));
    input.value = val;
    form.submit();
}
</script>

<?php include __DIR__ . '/includes/footer.php'; ?>
