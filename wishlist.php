<?php
// ============================================================
//  찜 / 위시리스트 페이지
// ============================================================

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/config/security.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';

Security::initSecureSession();
Security::setSecurityHeaders();

// 로그인 필수
if (!isLoggedIn()) {
    redirect('/auth/login.php', '로그인이 필요한 서비스입니다.', 'error');
}

$pdo    = db();
$userId = getCurrentUser()['id'];

// wishlists 테이블 자동 생성
$pdo->exec("CREATE TABLE IF NOT EXISTS wishlists (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    user_id    INT NOT NULL,
    product_id INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_user_product (user_id, product_id)
)");

// ── POST: 찜 해제 (목록 페이지 내 폼 제출) ──────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    Security::validateCsrfToken($_POST['csrf_token'] ?? '');

    $action    = $_POST['action'];
    $productId = intval($_POST['product_id'] ?? 0);

    if ($productId > 0) {
        if ($action === 'remove') {
            $pdo->prepare("DELETE FROM wishlists WHERE user_id = ? AND product_id = ?")
                ->execute([$userId, $productId]);
            redirect('/wishlist.php', '찜 목록에서 삭제되었습니다.', 'success');
        }

        if ($action === 'toggle') {
            $check = $pdo->prepare("SELECT id FROM wishlists WHERE user_id = ? AND product_id = ?");
            $check->execute([$userId, $productId]);
            if ($check->fetch()) {
                $pdo->prepare("DELETE FROM wishlists WHERE user_id = ? AND product_id = ?")
                    ->execute([$userId, $productId]);
                redirect('/wishlist.php', '찜 목록에서 삭제되었습니다.', 'success');
            } else {
                $pdo->prepare("INSERT IGNORE INTO wishlists (user_id, product_id) VALUES (?, ?)")
                    ->execute([$userId, $productId]);
                redirect('/wishlist.php', '찜 목록에 추가되었습니다.', 'success');
            }
        }
    }
    redirect('/wishlist.php');
}

// ── GET: 찜 토글 (상품 목록 등 외부에서 링크로 호출) ────────
if (isset($_GET['toggle'])) {
    $productId = intval($_GET['toggle']);
    if ($productId > 0) {
        $check = $pdo->prepare("SELECT id FROM wishlists WHERE user_id = ? AND product_id = ?");
        $check->execute([$userId, $productId]);
        if ($check->fetch()) {
            $pdo->prepare("DELETE FROM wishlists WHERE user_id = ? AND product_id = ?")
                ->execute([$userId, $productId]);
            $msg = '찜 목록에서 삭제되었습니다.';
        } else {
            $pdo->prepare("INSERT IGNORE INTO wishlists (user_id, product_id) VALUES (?, ?)")
                ->execute([$userId, $productId]);
            $msg = '찜 목록에 추가되었습니다.';
        }
        // referer 로 돌아가거나, 없으면 wishlist.php
        $back = $_SERVER['HTTP_REFERER'] ?? '/wishlist.php';
        // 오픈 리다이렉트 방지: 같은 호스트만 허용
        $host = parse_url($back, PHP_URL_HOST);
        if ($host && $host !== $_SERVER['HTTP_HOST']) {
            $back = '/wishlist.php';
        }
        redirect($back, $msg, 'success');
    }
    redirect('/wishlist.php');
}

// ── 찜 목록 조회 ────────────────────────────────────────────
$stmt = $pdo->prepare(
    "SELECT p.id, p.name, p.price, p.original_price, p.image, p.badge, p.stock, p.category, p.subtitle,
            p.sold_count, w.created_at AS wished_at
     FROM wishlists w
     JOIN products p ON p.id = w.product_id
     WHERE w.user_id = ? AND p.is_active = 1
     ORDER BY w.created_at DESC"
);
$stmt->execute([$userId]);
$wishlist = $stmt->fetchAll();

$emojiMap = ['korean'=>'🍲','western'=>'🍝','chinese'=>'🥡','japanese'=>'🍱','diet'=>'🥗'];

$pageTitle = '찜 목록';
include __DIR__ . '/includes/header.php';
?>

<div class="container py-4">
    <!-- 브레드크럼 -->
    <nav aria-label="breadcrumb" class="mb-4">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="/" class="text-success">홈</a></li>
            <li class="breadcrumb-item active">찜 목록</li>
        </ol>
    </nav>

    <div class="d-flex align-items-center justify-content-between mb-4">
        <h4 class="fw-bold mb-0">
            <i class="fas fa-heart text-danger me-2"></i>찜 목록
            <?php if ($wishlist): ?>
            <span class="badge bg-danger ms-2 fs-6"><?= count($wishlist) ?></span>
            <?php endif; ?>
        </h4>
        <a href="/shop/index.php" class="btn btn-outline-success btn-sm">
            <i class="fas fa-shopping-bag me-1"></i>쇼핑 계속하기
        </a>
    </div>

    <?php if (empty($wishlist)): ?>
    <!-- 빈 위시리스트 -->
    <div class="text-center py-5">
        <div class="mb-4">
            <i class="fas fa-heart fa-5x text-muted opacity-25"></i>
        </div>
        <h5 class="text-muted mb-2">찜한 상품이 없습니다</h5>
        <p class="text-muted small mb-4">마음에 드는 상품을 찜해보세요!</p>
        <a href="/shop/index.php" class="btn btn-success btn-lg px-5">
            <i class="fas fa-shopping-bag me-2"></i>쇼핑하러 가기
        </a>
    </div>

    <?php else: ?>
    <!-- 상품 그리드 -->
    <div class="row row-cols-2 row-cols-md-3 row-cols-lg-4 g-3">
        <?php foreach ($wishlist as $product): ?>
        <div class="col">
            <div class="card product-card h-100 shadow-sm position-relative">

                <!-- 찜 해제 버튼 (우상단 절대위치) -->
                <form method="POST" action="/wishlist.php" class="position-absolute top-0 end-0 m-2" style="z-index:10;">
                    <?= Security::csrfField() ?>
                    <input type="hidden" name="action" value="remove">
                    <input type="hidden" name="product_id" value="<?= $product['id'] ?>">
                    <button type="submit"
                            class="btn btn-sm btn-danger rounded-circle wish-btn-active"
                            title="찜 해제"
                            onclick="return confirm('찜 목록에서 삭제할까요?')">
                        <i class="fas fa-heart"></i>
                    </button>
                </form>

                <!-- 상품 이미지 -->
                <a href="/shop/product.php?id=<?= $product['id'] ?>">
                    <div class="product-img-wrap">
                        <?php if ($product['image']): ?>
                        <img src="/assets/images/products/<?= e($product['image']) ?>"
                             class="card-img-top product-img" alt="<?= e($product['name']) ?>">
                        <?php else: ?>
                        <div class="product-img-placeholder">
                            <span><?= $emojiMap[$product['category']] ?? '🥘' ?></span>
                        </div>
                        <?php endif; ?>
                    </div>
                </a>

                <div class="card-body p-2">
                    <?php if ($product['badge']): ?>
                    <span class="badge bg-danger mb-1"><?= e($product['badge']) ?></span>
                    <?php endif; ?>
                    <?php if ($product['stock'] <= 0): ?>
                    <span class="badge bg-secondary mb-1">품절</span>
                    <?php endif; ?>

                    <h6 class="product-name mb-1">
                        <a href="/shop/product.php?id=<?= $product['id'] ?>" class="text-dark">
                            <?= e($product['name']) ?>
                        </a>
                    </h6>
                    <p class="text-muted small mb-1"><?= e($product['subtitle'] ?? '') ?></p>

                    <div class="d-flex align-items-center gap-1 flex-wrap">
                        <span class="fw-bold text-success"><?= formatPrice($product['price']) ?></span>
                        <?php if ($product['original_price'] && $product['original_price'] > $product['price']): ?>
                        <span class="text-muted text-decoration-line-through small"><?= formatPrice($product['original_price']) ?></span>
                        <span class="badge bg-danger" style="font-size:.65rem;">
                            <?= round((1 - $product['price'] / $product['original_price']) * 100) ?>%
                        </span>
                        <?php endif; ?>
                    </div>

                    <?php if ($product['sold_count'] > 100): ?>
                    <small class="text-warning"><i class="fas fa-fire"></i> 인기</small>
                    <?php endif; ?>

                    <div class="text-muted" style="font-size:.7rem;">
                        <?= date('m/d 찜', strtotime($product['wished_at'])) ?>
                    </div>
                </div>

                <div class="card-footer p-2 bg-white">
                    <div class="d-flex gap-1">
                        <!-- 장바구니 담기 -->
                        <?php if ($product['stock'] > 0): ?>
                        <form method="POST" action="/cart.php" class="flex-fill">
                            <?= Security::csrfField() ?>
                            <input type="hidden" name="action" value="add">
                            <input type="hidden" name="product_id" value="<?= $product['id'] ?>">
                            <input type="hidden" name="quantity" value="1">
                            <button type="submit" class="btn btn-success btn-sm w-100">
                                <i class="fas fa-shopping-cart me-1"></i>담기
                            </button>
                        </form>
                        <?php else: ?>
                        <button class="btn btn-secondary btn-sm flex-fill" disabled>품절</button>
                        <?php endif; ?>

                        <!-- 찜 해제 (하단 버튼) -->
                        <form method="POST" action="/wishlist.php">
                            <?= Security::csrfField() ?>
                            <input type="hidden" name="action" value="remove">
                            <input type="hidden" name="product_id" value="<?= $product['id'] ?>">
                            <button type="submit" class="btn btn-outline-danger btn-sm" title="찜 해제">
                                <i class="fas fa-heart-broken"></i>
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>

    <!-- 일괄 장바구니 담기 안내 -->
    <div class="mt-4 p-3 bg-light rounded d-flex justify-content-between align-items-center">
        <span class="text-muted small">총 <?= count($wishlist) ?>개 상품을 찜하셨습니다.</span>
        <a href="/shop/index.php" class="btn btn-outline-success btn-sm">
            <i class="fas fa-plus me-1"></i>더 둘러보기
        </a>
    </div>
    <?php endif; ?>
</div>

<style>
.wish-btn-active {
    width: 32px;
    height: 32px;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 0;
    opacity: 0.9;
    transition: opacity .2s, transform .2s;
}
.wish-btn-active:hover {
    opacity: 1;
    transform: scale(1.15);
}
</style>

<?php include __DIR__ . '/includes/footer.php'; ?>
