<?php
// ============================================================
//  상품 상세 페이지 (리뷰 & 별점 포함)
// ============================================================

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/security.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

Security::initSecureSession();
Security::setSecurityHeaders();

$id = intval($_GET['id'] ?? 0);
if ($id <= 0) redirect('/shop/index.php');

$pdo = db();

// wishlists 테이블 자동 생성
$pdo->exec("CREATE TABLE IF NOT EXISTS wishlists (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    user_id    INT NOT NULL,
    product_id INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_user_product (user_id, product_id)
)");

// 찜 토글 처리 (POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'toggle_wish') {
    if (!isLoggedIn()) {
        redirect('/auth/login.php', '로그인이 필요한 서비스입니다.', 'error');
    }
    Security::validateCsrfToken($_POST['csrf_token'] ?? '');
    $uid   = getCurrentUser()['id'];
    $pid   = intval($_POST['product_id'] ?? $id);
    $check = $pdo->prepare("SELECT id FROM wishlists WHERE user_id = ? AND product_id = ?");
    $check->execute([$uid, $pid]);
    if ($check->fetch()) {
        $pdo->prepare("DELETE FROM wishlists WHERE user_id = ? AND product_id = ?")
            ->execute([$uid, $pid]);
        redirect("/shop/product.php?id={$pid}", '찜 목록에서 삭제되었습니다.', 'success');
    } else {
        $pdo->prepare("INSERT IGNORE INTO wishlists (user_id, product_id) VALUES (?, ?)")
            ->execute([$uid, $pid]);
        redirect("/shop/product.php?id={$pid}", '찜 목록에 추가되었습니다.', 'success');
    }
}

// reviews 테이블 자동 생성
$pdo->exec("
    CREATE TABLE IF NOT EXISTS reviews (
        id INT AUTO_INCREMENT PRIMARY KEY,
        product_id INT NOT NULL,
        user_id INT NOT NULL,
        rating TINYINT NOT NULL CHECK (rating BETWEEN 1 AND 5),
        content TEXT NOT NULL,
        is_visible TINYINT DEFAULT 1,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        UNIQUE KEY unique_user_product (user_id, product_id)
    )
");

$stmt = $pdo->prepare("SELECT * FROM products WHERE id = ? AND is_active = 1");
$stmt->execute([$id]);
$product = $stmt->fetch();
if (!$product) redirect('/shop/index.php', '존재하지 않는 상품입니다.', 'error');

// 관련 상품 (같은 카테고리)
$related = $pdo->prepare(
    "SELECT id, name, price, image FROM products WHERE category = ? AND id != ? AND is_active = 1 ORDER BY sold_count DESC LIMIT 4"
);
$related->execute([$product['category'], $id]);
$relatedProducts = $related->fetchAll();

$emoji = ['korean'=>'🍲','western'=>'🍝','chinese'=>'🥡','japanese'=>'🍱','diet'=>'🥗'][$product['category']] ?? '🥘';

// ── 리뷰 POST 처리 ──────────────────────────────────────────
$reviewError = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_review'])) {
    Security::validateCsrfToken($_POST['csrf_token'] ?? '');

    if (!isLoggedIn()) {
        redirect("/shop/product.php?id=$id", '로그인 후 리뷰를 작성할 수 있습니다.', 'warning');
    }

    $currentUser = getCurrentUser();
    $uid  = (int)$currentUser['id'];
    $rating  = intval($_POST['rating'] ?? 0);
    $content = trim($_POST['content'] ?? '');

    // 구매 이력 확인
    $hasPurchased = $pdo->prepare(
        "SELECT 1 FROM orders o
         JOIN order_items oi ON oi.order_id = o.id
         WHERE o.user_id = ? AND oi.product_id = ?
         LIMIT 1"
    );
    $hasPurchased->execute([$uid, $id]);
    if (!$hasPurchased->fetchColumn()) {
        $reviewError = 'not_purchased';
    } elseif ($rating < 1 || $rating > 5) {
        $reviewError = 'rating_invalid';
    } elseif (mb_strlen($content) < 10) {
        $reviewError = 'content_short';
    } else {
        // 중복 확인
        $dup = $pdo->prepare("SELECT 1 FROM reviews WHERE user_id=? AND product_id=?");
        $dup->execute([$uid, $id]);
        if ($dup->fetchColumn()) {
            $reviewError = 'already_written';
        } else {
            try {
                $ins = $pdo->prepare(
                    "INSERT INTO reviews (product_id, user_id, rating, content) VALUES (?, ?, ?, ?)"
                );
                $ins->execute([$id, $uid, $rating, $content]);
                redirect("/shop/product.php?id=$id#reviews", '리뷰가 등록되었습니다!', 'success');
            } catch (\PDOException $e) {
                $reviewError = 'already_written';
            }
        }
    }
}

// ── 리뷰 목록 & 통계 ────────────────────────────────────────
$revStmt = $pdo->prepare(
    "SELECT r.*, u.username
     FROM reviews r
     JOIN users u ON r.user_id = u.id
     WHERE r.product_id = ? AND r.is_visible = 1
     ORDER BY r.created_at DESC"
);
$revStmt->execute([$id]);
$reviews = $revStmt->fetchAll();

$avgRating   = 0;
$reviewCount = count($reviews);
if ($reviewCount > 0) {
    $avgRating = round(array_sum(array_column($reviews, 'rating')) / $reviewCount, 1);
}

// 현재 유저의 리뷰 작성 여부 & 구매 여부
$myReview      = null;
$hasPurchased  = false;
if (isLoggedIn()) {
    $currentUser = getCurrentUser();
    $uid = (int)$currentUser['id'];

    $myRevStmt = $pdo->prepare("SELECT * FROM reviews WHERE user_id=? AND product_id=?");
    $myRevStmt->execute([$uid, $id]);
    $myReview = $myRevStmt->fetch() ?: null;

    $purchaseCheck = $pdo->prepare(
        "SELECT 1 FROM orders o
         JOIN order_items oi ON oi.order_id = o.id
         WHERE o.user_id = ? AND oi.product_id = ?
         LIMIT 1"
    );
    $purchaseCheck->execute([$uid, $id]);
    $hasPurchased = (bool)$purchaseCheck->fetchColumn();
}

// 현재 찜 여부
$isWished = false;
if (isLoggedIn()) {
    $wchk = $pdo->prepare("SELECT id FROM wishlists WHERE user_id = ? AND product_id = ?");
    $wchk->execute([getCurrentUser()['id'], $id]);
    $isWished = (bool)$wchk->fetch();
}

// 별점 렌더 헬퍼 (정적 표시용)
function renderStars(float $rating, string $size = ''): string {
    $html = '<span class="text-warning ' . ($size ? "fs-$size" : '') . '">';
    for ($i = 1; $i <= 5; $i++) {
        $html .= $i <= round($rating) ? '★' : '☆';
    }
    $html .= '</span>';
    return $html;
}

$pageTitle = e($product['name']);
include __DIR__ . '/../includes/header.php';
?>

<style>
/* ── 별점 선택 위젯 ── */
.star-rating { display:flex; flex-direction:row-reverse; gap:4px; }
.star-rating input { display:none; }
.star-rating label { cursor:pointer; font-size:1.8rem; color:#ddd; transition:color .15s; }
.star-rating input:checked ~ label,
.star-rating label:hover,
.star-rating label:hover ~ label { color:#ffc107; }

/* ── 상품 이미지 플레이스홀더 ── */
.product-detail-img-placeholder {
    width:100%; aspect-ratio:1; background:#f8f9fa;
    display:flex; flex-direction:column; align-items:center; justify-content:center;
}
.product-detail-img-placeholder span { font-size:5rem; }
</style>

<div class="container py-4">
    <!-- 브레드크럼 -->
    <nav aria-label="breadcrumb" class="mb-4">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="/" class="text-success">홈</a></li>
            <li class="breadcrumb-item"><a href="/shop/index.php" class="text-success">밀키트</a></li>
            <li class="breadcrumb-item active"><?= e($product['name']) ?></li>
        </ol>
    </nav>

    <div class="row">
        <!-- 상품 이미지 -->
        <div class="col-md-5 mb-4">
            <?php if ($product['image']): ?>
            <img src="/assets/images/products/<?= e($product['image']) ?>"
                 class="img-fluid rounded shadow-sm" alt="<?= e($product['name']) ?>">
            <?php else: ?>
            <div class="product-detail-img-placeholder rounded shadow-sm">
                <span><?= $emoji ?></span>
                <p><?= e($product['name']) ?></p>
            </div>
            <?php endif; ?>
        </div>

        <!-- 상품 정보 -->
        <div class="col-md-7">
            <?php if ($product['badge']): ?>
            <span class="badge bg-danger mb-2"><?= e($product['badge']) ?></span>
            <?php endif; ?>
            <h3 class="fw-bold mb-1"><?= e($product['name']) ?></h3>
            <p class="text-muted mb-3"><?= e($product['subtitle'] ?? '') ?></p>

            <!-- 별점 표시 -->
            <div class="d-flex align-items-center gap-2 mb-3">
                <?= renderStars($avgRating, '5') ?>
                <?php if ($reviewCount > 0): ?>
                <span class="fw-semibold"><?= $avgRating ?>점</span>
                <span class="text-muted small">(리뷰 <?= $reviewCount ?>개)</span>
                <?php else: ?>
                <span class="text-muted small">리뷰 없음</span>
                <?php endif; ?>
                <a href="#reviews" class="text-success small ms-1">리뷰 보기 <i class="fas fa-chevron-down"></i></a>
            </div>

            <div class="price-section mb-3">
                <?php if ($product['original_price'] && $product['original_price'] > $product['price']): ?>
                <span class="text-muted text-decoration-line-through me-2"><?= formatPrice($product['original_price']) ?></span>
                <span class="badge bg-danger me-2">
                    <?= round((1 - $product['price'] / $product['original_price']) * 100) ?>% 할인
                </span>
                <?php endif; ?>
                <span class="fs-3 fw-bold text-success"><?= formatPrice($product['price']) ?></span>
            </div>

            <!-- 상품 정보 테이블 -->
            <table class="table table-sm table-bordered mb-3">
                <tr><th class="bg-light w-25">배송</th><td><?= $product['price'] >= 50000 ? '<span class="text-success">무료배송</span>' : '기본배송비 3,000원' ?></td></tr>
                <tr><th class="bg-light">분량</th><td><?= e($product['serving'] ?? '2인분') ?></td></tr>
                <tr><th class="bg-light">조리시간</th><td><?= e($product['cook_time'] ?? '20-30분') ?></td></tr>
                <tr><th class="bg-light">난이도</th><td><?= e($product['difficulty'] ?? '초급') ?></td></tr>
                <tr><th class="bg-light">재고</th><td><?= $product['stock'] > 0 ? '<span class="text-success">구매 가능</span>' : '<span class="text-danger">품절</span>' ?></td></tr>
            </table>

            <!-- 수량 및 장바구니 -->
            <?php if ($product['stock'] > 0): ?>
            <form action="/cart.php" method="POST" id="addCartForm">
                <?= Security::csrfField() ?>
                <input type="hidden" name="product_id" value="<?= $product['id'] ?>">
                <div class="d-flex align-items-center gap-3 mb-3">
                    <label class="fw-medium">수량</label>
                    <div class="input-group" style="width:130px;">
                        <button type="button" class="btn btn-outline-secondary" onclick="changeQty(-1)">-</button>
                        <input type="number" class="form-control text-center" name="quantity" id="qty" value="1" min="1" max="10">
                        <button type="button" class="btn btn-outline-secondary" onclick="changeQty(1)">+</button>
                    </div>
                </div>
                <div class="d-flex gap-2">
                    <button type="submit" class="btn btn-success btn-lg flex-fill">
                        <i class="fas fa-shopping-cart me-2"></i>장바구니 담기
                    </button>
                    <button type="submit" name="buy_now" value="1" class="btn btn-warning btn-lg flex-fill">
                        <i class="fas fa-bolt me-2"></i>바로 구매
                    </button>
                </div>
            </form>
            <?php else: ?>
            <button class="btn btn-secondary btn-lg w-100" disabled>품절</button>
            <?php endif; ?>

            <!-- 찜 버튼 -->
            <div class="mt-2">
                <?php if (isLoggedIn()): ?>
                <form action="/shop/product.php?id=<?= $product['id'] ?>" method="POST" class="d-inline">
                    <?= Security::csrfField() ?>
                    <input type="hidden" name="action" value="toggle_wish">
                    <input type="hidden" name="product_id" value="<?= $product['id'] ?>">
                    <button type="submit" class="btn <?= $isWished ? 'btn-danger' : 'btn-outline-danger' ?> btn-lg w-100">
                        <i class="fas fa-heart me-2"></i>
                        <?= $isWished ? '찜 해제' : '찜하기' ?>
                    </button>
                </form>
                <?php else: ?>
                <a href="/auth/login.php?next=<?= urlencode("/shop/product.php?id={$product['id']}") ?>"
                   class="btn btn-outline-danger btn-lg w-100">
                    <i class="far fa-heart me-2"></i>찜하기 (로그인 필요)
                </a>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- 탭 (상품설명 / 레시피 / 배송안내 / 리뷰) -->
    <div class="mt-5" id="reviews">
        <ul class="nav nav-tabs" id="productTabs">
            <li class="nav-item">
                <button class="nav-link active" data-bs-toggle="tab" data-bs-target="#desc">상품 설명</button>
            </li>
            <li class="nav-item">
                <button class="nav-link" data-bs-toggle="tab" data-bs-target="#recipe">레시피</button>
            </li>
            <li class="nav-item">
                <button class="nav-link" data-bs-toggle="tab" data-bs-target="#delivery">배송 안내</button>
            </li>
            <li class="nav-item">
                <button class="nav-link" data-bs-toggle="tab" data-bs-target="#reviewTab" id="reviewTabBtn">
                    <i class="fas fa-star text-warning me-1"></i>리뷰
                    <?php if ($reviewCount > 0): ?>
                    <span class="badge bg-warning text-dark ms-1"><?= $reviewCount ?></span>
                    <?php endif; ?>
                </button>
            </li>
        </ul>

        <div class="tab-content border border-top-0 p-4 rounded-bottom">
            <!-- 상품 설명 -->
            <div class="tab-pane fade show active" id="desc">
                <p><?= nl2br(e($product['description'] ?? '상품 설명이 준비 중입니다.')) ?></p>
            </div>

            <!-- 레시피 -->
            <div class="tab-pane fade" id="recipe">
                <p><?= nl2br(e($product['recipe'] ?? '레시피가 준비 중입니다.')) ?></p>
            </div>

            <!-- 배송 안내 -->
            <div class="tab-pane fade" id="delivery">
                <p>📦 오전 11시 이전 주문 시 당일 출고 (일부 지역 제외)</p>
                <p>🚚 일반 배송: 2-3일 소요 / 새벽배송: 다음 날 새벽 도착</p>
                <p>❄️ 신선 식품은 아이스팩과 함께 냉장 포장 배송됩니다.</p>
            </div>

            <!-- 리뷰 탭 -->
            <div class="tab-pane fade" id="reviewTab">

                <?php // 리뷰 작성 오류 메시지 (POST 후 탭으로 이동) ?>
                <?php if ($reviewError === 'rating_invalid'): ?>
                <div class="alert alert-danger">별점을 선택해주세요 (1~5점).</div>
                <?php elseif ($reviewError === 'content_short'): ?>
                <div class="alert alert-danger">리뷰 내용은 최소 10자 이상 입력해주세요.</div>
                <?php elseif ($reviewError === 'already_written'): ?>
                <div class="alert alert-warning">이미 이 상품에 리뷰를 작성하셨습니다.</div>
                <?php elseif ($reviewError === 'not_purchased'): ?>
                <div class="alert alert-warning">구매 후 리뷰를 작성할 수 있습니다.</div>
                <?php endif; ?>

                <!-- 평균 별점 요약 -->
                <?php if ($reviewCount > 0): ?>
                <div class="d-flex align-items-center gap-3 mb-4 p-3 bg-light rounded">
                    <div class="text-center">
                        <div class="display-5 fw-bold text-warning"><?= $avgRating ?></div>
                        <div><?= renderStars($avgRating) ?></div>
                        <div class="text-muted small mt-1"><?= $reviewCount ?>개 리뷰</div>
                    </div>
                    <div class="flex-fill">
                        <?php
                        $ratingCounts = array_fill(1, 5, 0);
                        foreach ($reviews as $r) $ratingCounts[(int)$r['rating']]++;
                        for ($star = 5; $star >= 1; $star--):
                            $cnt = $ratingCounts[$star];
                            $pct = $reviewCount > 0 ? round($cnt / $reviewCount * 100) : 0;
                        ?>
                        <div class="d-flex align-items-center gap-2 mb-1">
                            <span class="text-warning small" style="width:60px;">★ <?= $star ?>점</span>
                            <div class="progress flex-fill" style="height:8px;">
                                <div class="progress-bar bg-warning" style="width:<?= $pct ?>%"></div>
                            </div>
                            <span class="text-muted small" style="width:30px;"><?= $cnt ?></span>
                        </div>
                        <?php endfor; ?>
                    </div>
                </div>
                <?php endif; ?>

                <!-- 리뷰 목록 -->
                <?php if (empty($reviews)): ?>
                <div class="text-center py-5 text-muted">
                    <i class="fas fa-star fa-3x mb-3 d-block opacity-25"></i>
                    아직 등록된 리뷰가 없습니다.
                </div>
                <?php else: ?>
                <div class="mb-4">
                    <?php foreach ($reviews as $rev): ?>
                    <div class="border-bottom py-3">
                        <div class="d-flex justify-content-between align-items-start mb-1">
                            <div>
                                <span class="text-warning me-1"><?= renderStars((float)$rev['rating']) ?></span>
                                <strong class="small"><?= e($rev['username']) ?></strong>
                            </div>
                            <span class="text-muted small"><?= formatDate($rev['created_at']) ?></span>
                        </div>
                        <p class="mb-0 small"><?= nl2br(e($rev['content'])) ?></p>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>

                <!-- 리뷰 작성 폼 -->
                <div class="mt-4 p-4 bg-light rounded">
                    <h6 class="fw-bold mb-3"><i class="fas fa-pen text-success me-2"></i>리뷰 작성</h6>

                    <?php if (!isLoggedIn()): ?>
                    <div class="alert alert-info mb-0">
                        <i class="fas fa-info-circle me-2"></i>
                        <a href="/auth/login.php?next=<?= urlencode("/shop/product.php?id=$id") ?>" class="alert-link">로그인</a> 후 리뷰를 작성할 수 있습니다.
                    </div>

                    <?php elseif ($myReview): ?>
                    <div class="alert alert-success mb-0">
                        <i class="fas fa-check-circle me-2"></i>이미 리뷰를 작성하셨습니다.
                        <div class="mt-2">
                            <?= renderStars((float)$myReview['rating']) ?>
                            <p class="mb-0 small mt-1"><?= nl2br(e($myReview['content'])) ?></p>
                        </div>
                    </div>

                    <?php elseif (!$hasPurchased): ?>
                    <div class="alert alert-warning mb-0">
                        <i class="fas fa-shopping-bag me-2"></i>구매 후 리뷰를 작성할 수 있습니다.
                    </div>

                    <?php else: ?>
                    <form method="POST" action="/shop/product.php?id=<?= $id ?>">
                        <?= Security::csrfField() ?>
                        <input type="hidden" name="submit_review" value="1">

                        <!-- 별점 선택 -->
                        <div class="mb-3">
                            <label class="form-label fw-medium">별점 <span class="text-danger">*</span></label>
                            <div class="star-rating" id="starRating">
                                <input type="radio" name="rating" id="star5" value="5" <?= (isset($_POST['rating']) && $_POST['rating']==5) ? 'checked' : '' ?> required>
                                <label for="star5" title="5점">★</label>
                                <input type="radio" name="rating" id="star4" value="4" <?= (isset($_POST['rating']) && $_POST['rating']==4) ? 'checked' : '' ?>>
                                <label for="star4" title="4점">★</label>
                                <input type="radio" name="rating" id="star3" value="3" <?= (isset($_POST['rating']) && $_POST['rating']==3) ? 'checked' : '' ?>>
                                <label for="star3" title="3점">★</label>
                                <input type="radio" name="rating" id="star2" value="2" <?= (isset($_POST['rating']) && $_POST['rating']==2) ? 'checked' : '' ?>>
                                <label for="star2" title="2점">★</label>
                                <input type="radio" name="rating" id="star1" value="1" <?= (isset($_POST['rating']) && $_POST['rating']==1) ? 'checked' : '' ?>>
                                <label for="star1" title="1점">★</label>
                            </div>
                            <div class="form-text">별을 클릭해서 평점을 선택하세요.</div>
                        </div>

                        <!-- 리뷰 내용 -->
                        <div class="mb-3">
                            <label class="form-label fw-medium">리뷰 내용 <span class="text-danger">*</span></label>
                            <textarea name="content" class="form-control" rows="4"
                                      placeholder="최소 10자 이상 작성해주세요. 솔직한 리뷰가 다른 고객에게 큰 도움이 됩니다."
                                      minlength="10" required><?= isset($_POST['content']) ? e($_POST['content']) : '' ?></textarea>
                            <div class="form-text"><span id="contentLen">0</span>자 입력됨 (최소 10자)</div>
                        </div>

                        <button type="submit" class="btn btn-success px-4">
                            <i class="fas fa-star me-2"></i>리뷰 등록
                        </button>
                    </form>

                    <script>
                    (function(){
                        const ta = document.querySelector('textarea[name="content"]');
                        const counter = document.getElementById('contentLen');
                        if (ta && counter) {
                            counter.textContent = ta.value.length;
                            ta.addEventListener('input', () => counter.textContent = ta.value.length);
                        }
                    })();
                    </script>
                    <?php endif; ?>
                </div>
            </div><!-- /#reviewTab -->
        </div>
    </div>

    <!-- 관련 상품 -->
    <?php if ($relatedProducts): ?>
    <div class="mt-5">
        <h5 class="fw-bold mb-3">관련 상품</h5>
        <div class="row row-cols-2 row-cols-md-4 g-3">
            <?php foreach ($relatedProducts as $p): ?>
            <div class="col">
                <div class="card product-card h-100 shadow-sm">
                    <div class="product-img-placeholder small">
                        <span><?= $emoji ?></span>
                    </div>
                    <div class="card-body p-2">
                        <h6 class="small mb-1">
                            <a href="/shop/product.php?id=<?= $p['id'] ?>" class="text-dark"><?= e($p['name']) ?></a>
                        </h6>
                        <span class="text-success fw-bold"><?= formatPrice($p['price']) ?></span>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endif; ?>
</div>

<script>
function changeQty(delta) {
    const input = document.getElementById('qty');
    const val = parseInt(input.value) + delta;
    input.value = Math.max(1, Math.min(10, val));
}

// URL 해시가 #reviews 면 리뷰 탭 자동 활성화
(function(){
    if (window.location.hash === '#reviews') {
        const btn = document.getElementById('reviewTabBtn');
        if (btn) btn.click();
    }
})();
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
