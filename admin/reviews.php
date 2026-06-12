<?php
// ============================================================
//  관리자 - 리뷰 관리
// ============================================================

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/security.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

Security::initSecureSession();
Security::setSecurityHeaders();
Security::requireAdmin();

$pdo = db();

// reviews 테이블 자동 생성 (혹시 없을 경우 대비)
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

// ── POST 처리 (노출 토글 / 삭제) ──────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    Security::validateCsrfToken($_POST['csrf_token'] ?? '');
    $reviewId = intval($_POST['review_id'] ?? 0);
    $action   = $_POST['action'] ?? '';

    if ($reviewId > 0) {
        if ($action === 'toggle_visible') {
            $pdo->prepare(
                "UPDATE reviews SET is_visible = IF(is_visible=1, 0, 1) WHERE id = ?"
            )->execute([$reviewId]);
        } elseif ($action === 'delete') {
            $pdo->prepare("DELETE FROM reviews WHERE id = ?")->execute([$reviewId]);
        }
    }
    header('Location: /admin/reviews.php?' . http_build_query(array_filter([
        'rating' => $_GET['rating'] ?? '',
        'q'      => $_GET['q'] ?? '',
    ])));
    exit;
}

// ── 필터 / 검색 ──────────────────────────────────────────────
$ratingFilter = intval($_GET['rating'] ?? 0);
$search       = trim($_GET['q'] ?? '');

$where  = '1=1';
$params = [];

if ($ratingFilter >= 1 && $ratingFilter <= 5) {
    $where .= ' AND r.rating = ?';
    $params[] = $ratingFilter;
}
if ($search !== '') {
    $where .= ' AND (p.name LIKE ? OR u.username LIKE ?)';
    $params[] = "%$search%";
    $params[] = "%$search%";
}

// ── 리뷰 목록 ──────────────────────────────────────────────
$stmt = $pdo->prepare(
    "SELECT r.id, r.rating, r.content, r.is_visible, r.created_at,
            p.id AS product_id, p.name AS product_name,
            u.id AS user_id, u.username
     FROM reviews r
     JOIN products p ON p.id = r.product_id
     JOIN users   u ON u.id = r.user_id
     WHERE $where
     ORDER BY r.created_at DESC
     LIMIT 500"
);
$stmt->execute($params);
$reviews = $stmt->fetchAll();

// ── 통계 ────────────────────────────────────────────────────
$totalReviews   = $pdo->query("SELECT COUNT(*) FROM reviews")->fetchColumn();
$avgRatingAll   = $pdo->query("SELECT ROUND(AVG(rating),2) FROM reviews")->fetchColumn() ?: 0;
$hiddenReviews  = $pdo->query("SELECT COUNT(*) FROM reviews WHERE is_visible=0")->fetchColumn();
$todayReviews   = $pdo->query("SELECT COUNT(*) FROM reviews WHERE DATE(created_at)=CURDATE()")->fetchColumn();

// 별점 분포
$ratingDist = [];
$distRows = $pdo->query("SELECT rating, COUNT(*) as cnt FROM reviews GROUP BY rating ORDER BY rating DESC")->fetchAll();
foreach ($distRows as $row) $ratingDist[$row['rating']] = $row['cnt'];

$pageTitle = '리뷰 관리';
include __DIR__ . '/../includes/header.php';
?>

<div class="container-fluid py-4" style="max-width:1400px;">

    <!-- 상단 헤더 -->
    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
        <div>
            <h4 class="fw-bold mb-1"><i class="fas fa-star text-warning me-2"></i>리뷰 관리</h4>
            <p class="text-muted small mb-0">상품 리뷰 모니터링 및 노출 관리</p>
        </div>
        <a href="/admin/dashboard.php" class="btn btn-outline-secondary btn-sm">
            <i class="fas fa-tachometer-alt me-1"></i>대시보드
        </a>
    </div>

    <!-- 통계 카드 -->
    <div class="row g-3 mb-4">
        <div class="col-6 col-md-3">
            <div class="card border-0 shadow-sm border-start border-warning border-4">
                <div class="card-body py-3">
                    <p class="text-muted small mb-1">전체 리뷰</p>
                    <h4 class="fw-bold text-warning mb-0"><?= number_format($totalReviews) ?>건</h4>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card border-0 shadow-sm border-start border-success border-4">
                <div class="card-body py-3">
                    <p class="text-muted small mb-1">평균 별점</p>
                    <h4 class="fw-bold text-success mb-0">
                        <span class="text-warning">★</span> <?= $avgRatingAll ?>
                    </h4>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card border-0 shadow-sm border-start border-danger border-4">
                <div class="card-body py-3">
                    <p class="text-muted small mb-1">숨김 처리</p>
                    <h4 class="fw-bold text-danger mb-0"><?= number_format($hiddenReviews) ?>건</h4>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card border-0 shadow-sm border-start border-primary border-4">
                <div class="card-body py-3">
                    <p class="text-muted small mb-1">오늘 등록</p>
                    <h4 class="fw-bold text-primary mb-0"><?= number_format($todayReviews) ?>건</h4>
                </div>
            </div>
        </div>
    </div>

    <!-- 별점 분포 -->
    <?php if ($totalReviews > 0): ?>
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body py-3">
            <h6 class="fw-bold mb-3"><i class="fas fa-chart-bar text-warning me-2"></i>별점 분포</h6>
            <div class="row g-2">
                <?php for ($star = 5; $star >= 1; $star--):
                    $cnt = $ratingDist[$star] ?? 0;
                    $pct = $totalReviews > 0 ? round($cnt / $totalReviews * 100) : 0;
                ?>
                <div class="col-12 col-md-6 col-lg">
                    <div class="d-flex align-items-center gap-2">
                        <a href="/admin/reviews.php?rating=<?= $star ?>&q=<?= urlencode($search) ?>"
                           class="text-warning text-decoration-none fw-bold" style="width:40px;">★ <?= $star ?></a>
                        <div class="progress flex-fill" style="height:10px;">
                            <div class="progress-bar bg-warning" style="width:<?= $pct ?>%"></div>
                        </div>
                        <span class="text-muted small" style="width:50px;"><?= $cnt ?>건</span>
                    </div>
                </div>
                <?php endfor; ?>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <!-- 검색 / 필터 -->
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body py-3">
            <form method="get" class="d-flex flex-wrap gap-2 align-items-center">
                <input type="text" name="q" class="form-control" style="max-width:240px;"
                       placeholder="상품명 / 작성자 검색" value="<?= e($search) ?>">
                <select name="rating" class="form-select" style="max-width:140px;" onchange="this.form.submit()">
                    <option value="">전체 별점</option>
                    <?php for ($s = 5; $s >= 1; $s--): ?>
                    <option value="<?= $s ?>" <?= $ratingFilter === $s ? 'selected' : '' ?>>★ <?= $s ?>점</option>
                    <?php endfor; ?>
                </select>
                <button class="btn btn-warning px-4"><i class="fas fa-search me-1"></i>검색</button>
                <a href="/admin/reviews.php" class="btn btn-outline-secondary">초기화</a>
            </form>
        </div>
    </div>

    <!-- 리뷰 목록 테이블 -->
    <?php if (empty($reviews)): ?>
    <div class="text-center py-5 text-muted">
        <i class="fas fa-star fa-3x mb-3 d-block opacity-25"></i>
        리뷰가 없습니다.
    </div>
    <?php else: ?>
    <div class="card border-0 shadow-sm">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-3">#</th>
                            <th>상품</th>
                            <th>작성자</th>
                            <th>별점</th>
                            <th>리뷰 내용</th>
                            <th>작성일</th>
                            <th>노출</th>
                            <th class="text-center pe-3">관리</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($reviews as $rev): ?>
                        <tr class="<?= $rev['is_visible'] ? '' : 'table-secondary text-muted' ?>">
                            <td class="ps-3 small text-muted"><?= $rev['id'] ?></td>
                            <td>
                                <a href="/shop/product.php?id=<?= $rev['product_id'] ?>#reviews"
                                   class="text-success text-decoration-none fw-semibold small" target="_blank">
                                    <?= e($rev['product_name']) ?>
                                    <i class="fas fa-external-link-alt ms-1 opacity-50" style="font-size:.7rem;"></i>
                                </a>
                            </td>
                            <td class="small fw-semibold"><?= e($rev['username']) ?></td>
                            <td>
                                <span class="text-warning fw-bold">
                                    <?php for ($i = 1; $i <= 5; $i++) echo $i <= $rev['rating'] ? '★' : '☆'; ?>
                                </span>
                                <span class="text-muted small">(<?= $rev['rating'] ?>점)</span>
                            </td>
                            <td class="small" style="max-width:320px;">
                                <div class="text-truncate" style="max-width:300px;"
                                     title="<?= e($rev['content']) ?>">
                                    <?= e($rev['content']) ?>
                                </div>
                            </td>
                            <td class="small text-muted text-nowrap"><?= formatDate($rev['created_at']) ?></td>
                            <td>
                                <?php if ($rev['is_visible']): ?>
                                <span class="badge bg-success">노출</span>
                                <?php else: ?>
                                <span class="badge bg-secondary">숨김</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-center pe-3">
                                <div class="d-flex gap-1 justify-content-center">
                                    <!-- 노출/숨김 토글 -->
                                    <form method="POST" class="d-inline">
                                        <?= Security::csrfField() ?>
                                        <input type="hidden" name="review_id" value="<?= $rev['id'] ?>">
                                        <input type="hidden" name="action" value="toggle_visible">
                                        <button type="submit" class="btn btn-sm <?= $rev['is_visible'] ? 'btn-outline-secondary' : 'btn-outline-success' ?>"
                                                title="<?= $rev['is_visible'] ? '숨기기' : '노출' ?>">
                                            <i class="fas fa-<?= $rev['is_visible'] ? 'eye-slash' : 'eye' ?>"></i>
                                        </button>
                                    </form>
                                    <!-- 삭제 -->
                                    <form method="POST" class="d-inline"
                                          onsubmit="return confirm('리뷰 #<?= $rev['id'] ?>를 삭제하시겠습니까?');">
                                        <?= Security::csrfField() ?>
                                        <input type="hidden" name="review_id" value="<?= $rev['id'] ?>">
                                        <input type="hidden" name="action" value="delete">
                                        <button type="submit" class="btn btn-sm btn-outline-danger" title="삭제">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <div class="card-footer text-muted small py-2 px-3">
            총 <?= count($reviews) ?>건 표시 중
        </div>
    </div>
    <?php endif; ?>

</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
