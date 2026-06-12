<?php
// ============================================================
//  밀키트 쇼핑 목록
// ============================================================

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/security.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

Security::initSecureSession();
Security::setSecurityHeaders();

$pdo = db();

$category = in_array($_GET['category'] ?? '', ['korean', 'western', 'chinese', 'japanese', 'diet', '']) ? ($_GET['category'] ?? '') : '';
$sort     = in_array($_GET['sort'] ?? '', ['newest', 'price_asc', 'price_desc', 'popular']) ? ($_GET['sort'] ?? 'newest') : 'newest';
$q        = trim($_GET['q'] ?? '');
$page     = max(1, intval($_GET['page'] ?? 1));

if (Security::checkSQLInjection($q)) $q = '';

$where = "WHERE p.is_active = 1";
$params = [];

if ($category) { $where .= " AND p.category = ?"; $params[] = $category; }
if ($q)        { $where .= " AND (p.name LIKE ? OR p.description LIKE ?)"; $params[] = "%$q%"; $params[] = "%$q%"; }

$orderBy = match($sort) {
    'price_asc'  => 'p.price ASC',
    'price_desc' => 'p.price DESC',
    'popular'    => 'p.sold_count DESC',
    default      => 'p.id DESC',
};

$countStmt = $pdo->prepare("SELECT COUNT(*) FROM products p $where");
$countStmt->execute($params);
$total = (int)$countStmt->fetchColumn();

$pageInfo = getPagination($total, $page, PRODUCTS_PER_PAGE,
    '/shop/index.php?' . http_build_query(array_filter(['category' => $category, 'sort' => $sort, 'q' => $q])));

$stmt = $pdo->prepare(
    "SELECT p.* FROM products p $where ORDER BY $orderBy LIMIT ? OFFSET ?"
);
$stmt->execute(array_merge($params, [$pageInfo['per_page'], $pageInfo['offset']]));
$products = $stmt->fetchAll();

// wishlists 테이블 자동 생성 (최초 1회)
$pdo->exec("CREATE TABLE IF NOT EXISTS wishlists (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    user_id    INT NOT NULL,
    product_id INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_user_product (user_id, product_id)
)");

// 로그인 유저의 찜 목록 미리 로드
$wishedIds = [];
if (isLoggedIn()) {
    $ws = $pdo->prepare("SELECT product_id FROM wishlists WHERE user_id = ?");
    $ws->execute([getCurrentUser()['id']]);
    $wishedIds = array_column($ws->fetchAll(), 'product_id');
}

$categories = [
    ''        => '전체',
    'korean'  => '한식',
    'western' => '양식',
    'chinese' => '중식',
    'japanese'=> '일식',
    'diet'    => '다이어트',
];

$pageTitle = '밀키트 쇼핑';
include __DIR__ . '/../includes/header.php';
?>

<div class="container py-4">
    <!-- 헤더 -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h4 class="fw-bold mb-1"><i class="fas fa-shopping-bag text-success me-2"></i>밀키트 상품</h4>
            <p class="text-muted small mb-0">신선한 재료와 레시피가 함께 배송되는 미누 kit 밀키트</p>
        </div>
    </div>

    <!-- 검색바 -->
    <form action="" method="GET" class="mb-4">
        <div class="input-group" style="max-width:400px;">
            <input type="text" class="form-control" name="q" value="<?= e($q) ?>" placeholder="밀키트 이름 검색...">
            <?php if ($category): ?>
            <input type="hidden" name="category" value="<?= e($category) ?>">
            <?php endif; ?>
            <button class="btn btn-success" type="submit"><i class="fas fa-search"></i></button>
        </div>
    </form>

    <div class="row">
        <!-- 사이드바 필터 -->
        <div class="col-lg-2 mb-4">
            <div class="card shadow-sm">
                <div class="card-header bg-success text-white">
                    <h6 class="mb-0 fw-bold">카테고리</h6>
                </div>
                <div class="list-group list-group-flush">
                    <?php foreach ($categories as $key => $label): ?>
                    <a href="?category=<?= $key ?>&sort=<?= e($sort) ?>&q=<?= urlencode($q) ?>"
                       class="list-group-item list-group-item-action <?= $category === $key ? 'active bg-success' : '' ?>">
                        <?= $label ?>
                        <?php if ($category === $key && $total > 0): ?>
                        <span class="badge bg-white text-success float-end"><?= $total ?></span>
                        <?php endif; ?>
                    </a>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

        <!-- 상품 목록 -->
        <div class="col-lg-10">
            <!-- 정렬 옵션 -->
            <div class="d-flex justify-content-between align-items-center mb-3">
                <p class="text-muted small mb-0">총 <?= number_format($total) ?>개 상품</p>
                <div class="btn-group btn-group-sm">
                    <?php
                    $sorts = ['newest' => '최신순', 'popular' => '인기순', 'price_asc' => '낮은가격', 'price_desc' => '높은가격'];
                    foreach ($sorts as $key => $label):
                    ?>
                    <a href="?category=<?= e($category) ?>&sort=<?= $key ?>&q=<?= urlencode($q) ?>"
                       class="btn btn-outline-secondary <?= $sort === $key ? 'active' : '' ?>">
                        <?= $label ?>
                    </a>
                    <?php endforeach; ?>
                </div>
            </div>

            <?php if (empty($products)): ?>
            <div class="text-center py-5 text-muted">
                <i class="fas fa-box-open fa-3x mb-3 d-block"></i>
                <?= $q ? "'{$q}'에 대한 검색 결과가 없습니다." : '등록된 상품이 없습니다.' ?>
            </div>
            <?php else: ?>

            <div class="row row-cols-2 row-cols-md-3 row-cols-lg-4 g-3">
                <?php foreach ($products as $product): ?>
                <div class="col">
                    <?php $isWished = in_array($product['id'], $wishedIds); ?>
                    <div class="card product-card h-100 shadow-sm position-relative">

                        <!-- 하트(찜) 버튼 - 이미지 우상단 -->
                        <?php if (isLoggedIn()): ?>
                        <form method="POST" action="/wishlist.php"
                              class="position-absolute top-0 end-0 m-1" style="z-index:10;">
                            <?= Security::csrfField() ?>
                            <input type="hidden" name="action" value="toggle">
                            <input type="hidden" name="product_id" value="<?= $product['id'] ?>">
                            <button type="submit"
                                    class="btn btn-sm rounded-circle wish-heart-btn <?= $isWished ? 'wished' : '' ?>"
                                    title="<?= $isWished ? '찜 해제' : '찜하기' ?>">
                                <i class="fas fa-heart"></i>
                            </button>
                        </form>
                        <?php else: ?>
                        <a href="/auth/login.php"
                           class="position-absolute top-0 end-0 m-1 btn btn-sm rounded-circle wish-heart-btn"
                           style="z-index:10;" title="로그인 후 찜하기">
                            <i class="fas fa-heart"></i>
                        </a>
                        <?php endif; ?>

                        <a href="/shop/product.php?id=<?= $product['id'] ?>">
                            <div class="product-img-wrap">
                                <?php if ($product['image']): ?>
                                <img src="/assets/images/products/<?= e($product['image']) ?>"
                                     class="card-img-top product-img" alt="<?= e($product['name']) ?>">
                                <?php else: ?>
                                <div class="product-img-placeholder">
                                    <span><?= ['korean'=>'🍲','western'=>'🍝','chinese'=>'🥡','japanese'=>'🍱','diet'=>'🥗'][$product['category']] ?? '🥘' ?></span>
                                </div>
                                <?php endif; ?>
                            </div>
                        </a>
                        <div class="card-body p-2">
                            <?php if ($product['badge']): ?>
                            <span class="badge bg-danger mb-1"><?= e($product['badge']) ?></span>
                            <?php endif; ?>
                            <h6 class="product-name mb-1">
                                <a href="/shop/product.php?id=<?= $product['id'] ?>" class="text-dark">
                                    <?= e($product['name']) ?>
                                </a>
                            </h6>
                            <p class="text-muted small mb-1"><?= e($product['subtitle'] ?? '') ?></p>
                            <div class="d-flex align-items-center justify-content-between">
                                <span class="fw-bold text-success"><?= formatPrice($product['price']) ?></span>
                                <?php if ($product['original_price'] && $product['original_price'] > $product['price']): ?>
                                <span class="text-muted text-decoration-line-through small"><?= formatPrice($product['original_price']) ?></span>
                                <?php endif; ?>
                            </div>
                            <?php if ($product['sold_count'] > 100): ?>
                            <small class="text-warning"><i class="fas fa-fire"></i> 인기</small>
                            <?php endif; ?>
                        </div>
                        <div class="card-footer p-2 bg-white">
                            <form method="POST" action="/cart.php">
                                <?= Security::csrfField() ?>
                                <input type="hidden" name="action" value="add">
                                <input type="hidden" name="product_id" value="<?= $product['id'] ?>">
                                <input type="hidden" name="quantity" value="1">
                                <button type="submit" class="btn btn-success btn-sm w-100">
                                    <i class="fas fa-shopping-cart me-1"></i>담기
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>

            <!-- 페이지네이션 -->
            <div class="mt-4"><?= renderPagination($pageInfo) ?></div>
            <?php endif; ?>
        </div>
    </div>
</div>

<style>
.wish-heart-btn {
    width: 30px;
    height: 30px;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 0;
    background: rgba(255,255,255,0.85);
    border: 1px solid #dee2e6;
    color: #ccc;
    transition: color .2s, background .2s, transform .2s;
    backdrop-filter: blur(2px);
}
.wish-heart-btn:hover {
    color: #e53935;
    background: #fff;
    transform: scale(1.15);
}
.wish-heart-btn.wished {
    color: #e53935;
    background: #fff0f0;
    border-color: #e53935;
}
</style>

<?php include __DIR__ . '/../includes/footer.php'; ?>
