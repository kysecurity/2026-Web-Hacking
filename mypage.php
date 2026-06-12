<?php
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/config/security.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';

Security::initSecureSession();
Security::setSecurityHeaders();

if (!isset($_SESSION['user_id'])) {
    header('Location: /auth/login.php');
    exit;
}

$pdo    = db();
$userId = $_SESSION['user_id'];
$tab    = $_GET['tab'] ?? 'profile';

// 24시간 미입금 주문 자동 취소 (마이페이지 접속 시 실행)
cancelExpiredOrders();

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

// ── 쿠폰/포인트 테이블 보장 ──────────────────────────────────
try {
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
    $pdo->exec("ALTER TABLE users ADD COLUMN IF NOT EXISTS points INT DEFAULT 0");
} catch (Exception $e) {}

// 회원 정보
$user = $pdo->prepare("SELECT id, username, email, phone, profile_photo, created_at FROM users WHERE id = ?");
$user->execute([$userId]);
$user = $user->fetch();

// 프로필 사진 업로드 처리
$photoMsg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['upload_photo'])) {
    Security::validateCsrfToken($_POST['csrf_token'] ?? '');
    $file = $_FILES['profile_photo'] ?? null;
    $allowedMime = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
    if (!$file || $file['error'] !== UPLOAD_ERR_OK) {
        $photoMsg = 'error';
    } elseif (!in_array(mime_content_type($file['tmp_name']), $allowedMime)) {
        $photoMsg = 'type';
    } elseif ($file['size'] > 5 * 1024 * 1024) {
        $photoMsg = 'size';
    } else {
        $ext     = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        $safeName = 'profile_' . $userId . '_' . time() . '.' . $ext;
        $destDir  = rtrim($_SERVER['DOCUMENT_ROOT'], '/\\') . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'profile';
        $dest     = $destDir . DIRECTORY_SEPARATOR . $safeName;
        if (move_uploaded_file($file['tmp_name'], $dest)) {
            // 기존 사진 삭제
            if (!empty($user['profile_photo'])) {
                $old = $destDir . DIRECTORY_SEPARATOR . basename($user['profile_photo']);
                if (file_exists($old)) @unlink($old);
            }
            $pdo->prepare("UPDATE users SET profile_photo=?, updated_at=NOW() WHERE id=?")
                ->execute(['/uploads/profile/' . $safeName, $userId]);
            $user['profile_photo'] = '/uploads/profile/' . $safeName;
            $photoMsg = 'success';
        } else {
            $photoMsg = 'error';
        }
    }
    $tab = 'profile';
}

// 정보 수정 처리
$msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {
    Security::validateCsrfToken($_POST['csrf_token'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $email = trim($_POST['email'] ?? '');
    if ($email && filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $pdo->prepare("UPDATE users SET phone=?, email=?, updated_at=NOW() WHERE id=?")->execute([$phone, $email, $userId]);
        $msg = 'success';
        $user['phone'] = $phone;
        $user['email'] = $email;
    } else {
        $msg = 'error';
    }
}

// 비밀번호 변경 처리
$pwMsg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['change_pw'])) {
    Security::validateCsrfToken($_POST['csrf_token'] ?? '');
    $curPw  = $_POST['current_pw'] ?? '';
    $newPw  = $_POST['new_pw']     ?? '';
    $confPw = $_POST['conf_pw']    ?? '';
    $dbPw   = $pdo->prepare("SELECT password FROM users WHERE id=?");
    $dbPw->execute([$userId]);
    $dbPw = $dbPw->fetchColumn();
    if (!password_verify($curPw, $dbPw)) {
        $pwMsg = 'wrong';
    } elseif (strlen($newPw) < 8) {
        $pwMsg = 'short';
    } elseif ($newPw !== $confPw) {
        $pwMsg = 'mismatch';
    } else {
        $hash = password_hash($newPw, PASSWORD_BCRYPT);
        $pdo->prepare("UPDATE users SET password=?, updated_at=NOW() WHERE id=?")->execute([$hash, $userId]);
        $pwMsg = 'success';
    }
}

// 회원탈퇴 처리
$deleteMsg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_account'])) {
    Security::validateCsrfToken($_POST['csrf_token'] ?? '');
    $delPw = $_POST['delete_pw'] ?? '';
    $dbPw  = $pdo->prepare("SELECT password FROM users WHERE id=?");
    $dbPw->execute([$userId]);
    $dbPw = $dbPw->fetchColumn();
    if (!password_verify($delPw, $dbPw)) {
        $deleteMsg = 'wrong';
        $tab = 'delete';
    } else {
        // 관련 데이터 삭제
        $pdo->prepare("DELETE FROM reviews WHERE user_id=?")->execute([$userId]);
        $pdo->prepare("DELETE FROM comments WHERE user_id=?")->execute([$userId]);
        $pdo->prepare("DELETE FROM posts WHERE user_id=?")->execute([$userId]);
        $pdo->prepare("DELETE FROM order_items WHERE order_id IN (SELECT id FROM orders WHERE user_id=?)")->execute([$userId]);
        $pdo->prepare("DELETE FROM orders WHERE user_id=?")->execute([$userId]);
        $pdo->prepare("DELETE FROM login_attempts WHERE username=(SELECT username FROM users WHERE id=?)")->execute([$userId]);
        $pdo->prepare("DELETE FROM users WHERE id=?")->execute([$userId]);
        session_destroy();
        header('Location: /auth/login.php?withdrawn=1'); exit;
    }
}

// 내 리뷰 삭제 처리
$reviewDeleteMsg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_review'])) {
    Security::validateCsrfToken($_POST['csrf_token'] ?? '');
    $reviewId = intval($_POST['review_id'] ?? 0);
    if ($reviewId > 0) {
        $chk = $pdo->prepare("SELECT id FROM reviews WHERE id=? AND user_id=?");
        $chk->execute([$reviewId, $userId]);
        if ($chk->fetchColumn()) {
            $pdo->prepare("DELETE FROM reviews WHERE id=? AND user_id=?")->execute([$reviewId, $userId]);
            $reviewDeleteMsg = 'deleted';
        } else {
            $reviewDeleteMsg = 'error';
        }
    }
    $tab = 'reviews';
}

// 찜 목록
$wishlistItems = [];
if ($tab === 'wishlist') {
    // wishlists 테이블 자동 생성
    $pdo->exec("CREATE TABLE IF NOT EXISTS wishlists (
        id         INT AUTO_INCREMENT PRIMARY KEY,
        user_id    INT NOT NULL,
        product_id INT NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        UNIQUE KEY unique_user_product (user_id, product_id)
    )");

    // 찜 해제 POST 처리
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'wishlist_remove') {
        Security::validateCsrfToken($_POST['csrf_token'] ?? '');
        $pid = intval($_POST['product_id'] ?? 0);
        if ($pid > 0) {
            $pdo->prepare("DELETE FROM wishlists WHERE user_id = ? AND product_id = ?")
                ->execute([$userId, $pid]);
        }
        header('Location: /mypage.php?tab=wishlist'); exit;
    }

    $wStmt = $pdo->prepare(
        "SELECT p.id, p.name, p.price, p.original_price, p.image, p.badge, p.stock,
                p.category, p.subtitle, p.sold_count, w.created_at AS wished_at
         FROM wishlists w
         JOIN products p ON p.id = w.product_id
         WHERE w.user_id = ? AND p.is_active = 1
         ORDER BY w.created_at DESC"
    );
    $wStmt->execute([$userId]);
    $wishlistItems = $wStmt->fetchAll();
}

// 주문 목록
$orders   = [];
$itemsMap = [];
$myReviewedProductIds = [];
if ($tab === 'orders') {
    $stmt = $pdo->prepare(
        "SELECT id, total_amount, status, address, payment_method, created_at
         FROM orders WHERE user_id = ? ORDER BY id DESC"
    );
    $stmt->execute([$userId]);
    $orders = $stmt->fetchAll();

    $orderIds = array_column($orders, 'id');
    if ($orderIds) {
        $inSql = implode(',', array_map('intval', $orderIds));
        $items = $pdo->query(
            "SELECT oi.order_id, oi.product_id, p.name, oi.quantity, oi.price
             FROM order_items oi JOIN products p ON p.id = oi.product_id
             WHERE oi.order_id IN ($inSql)"
        )->fetchAll();
        foreach ($items as $item) {
            $itemsMap[$item['order_id']][] = $item;
        }

        // 내가 이미 리뷰를 쓴 product_id 목록
        $allProductIds = array_unique(array_column(
            array_merge(...array_values($itemsMap) ?: [[]]),
            'product_id'
        ));
        if ($allProductIds) {
            $inPids = implode(',', array_map('intval', $allProductIds));
            $reviewed = $pdo->query(
                "SELECT product_id FROM reviews WHERE user_id=$userId AND product_id IN ($inPids)"
            )->fetchAll(\PDO::FETCH_COLUMN);
            $myReviewedProductIds = array_flip($reviewed);
        }
    }
}

// 내 리뷰 목록
$myReviews = [];
if ($tab === 'reviews') {
    $revStmt = $pdo->prepare(
        "SELECT r.id, r.rating, r.content, r.is_visible, r.created_at,
                p.id AS product_id, p.name AS product_name
         FROM reviews r
         JOIN products p ON p.id = r.product_id
         WHERE r.user_id = ?
         ORDER BY r.created_at DESC"
    );
    $revStmt->execute([$userId]);
    $myReviews = $revStmt->fetchAll();
}

// ── 쿠폰 코드 등록 처리 ──────────────────────────────────────
$couponMsg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['register_coupon'])) {
    Security::validateCsrfToken($_POST['csrf_token'] ?? '');
    $regCode = strtoupper(trim($_POST['coupon_code'] ?? ''));
    if (!$regCode) {
        $couponMsg = 'empty';
    } else {
        $cStmt = $pdo->prepare("
            SELECT * FROM coupons
            WHERE code = ? AND is_active = 1
              AND (valid_until IS NULL OR valid_until >= CURDATE())
              AND (valid_from IS NULL OR valid_from <= CURDATE())
              AND (total_qty = 0 OR used_qty < total_qty)
        ");
        $cStmt->execute([$regCode]);
        $couponData = $cStmt->fetch();
        if (!$couponData) {
            $couponMsg = 'invalid';
        } else {
            try {
                $pdo->prepare("INSERT INTO user_coupons (user_id, coupon_id) VALUES (?, ?)")
                    ->execute([$userId, $couponData['id']]);
                $couponMsg = 'success';
            } catch (Exception $e) {
                $couponMsg = 'already'; // UNIQUE 제약 위반
            }
        }
    }
    $tab = 'coupon';
}

// ── 쿠폰/포인트 데이터 조회 ──────────────────────────────────
$myCoupons     = [];
$myPointLogs   = [];
$myPoints      = 0;
if ($tab === 'coupon') {
    // 보유 쿠폰 (사용가능 + 사용완료 포함)
    $cpStmt = $pdo->prepare("
        SELECT uc.*, c.code, c.name, c.type, c.value, c.min_order, c.max_discount,
               c.valid_from, c.valid_until, c.is_active
        FROM user_coupons uc
        JOIN coupons c ON uc.coupon_id = c.id
        WHERE uc.user_id = ?
        ORDER BY uc.is_used ASC, uc.created_at DESC
    ");
    $cpStmt->execute([$userId]);
    $myCoupons = $cpStmt->fetchAll();

    // 포인트 잔액
    $ptStmt = $pdo->prepare("SELECT COALESCE(points,0) FROM users WHERE id=?");
    $ptStmt->execute([$userId]);
    $myPoints = (int)$ptStmt->fetchColumn();

    // 포인트 내역 (최근 20건)
    $phStmt = $pdo->prepare("
        SELECT * FROM point_history
        WHERE user_id = ?
        ORDER BY id DESC
        LIMIT 20
    ");
    $phStmt->execute([$userId]);
    $myPointLogs = $phStmt->fetchAll();
}

$statusLabel = [
    'pending'   => ['미확인',   'secondary'],
    'paid'      => ['결제완료', 'success'],
    'shipping'  => ['배송중',   'primary'],
    'delivered' => ['배송완료', 'dark'],
    'cancelled' => ['취소',     'danger'],
];

// 별점 렌더 헬퍼 (마이페이지용)
function renderStarsMp(float $rating): string {
    $html = '<span class="text-warning">';
    for ($i = 1; $i <= 5; $i++) $html .= $i <= round($rating) ? '★' : '☆';
    $html .= '</span>';
    return $html;
}

$pageTitle = '마이페이지';
include __DIR__ . '/includes/header.php';
?>

<main class="main-content py-5 bg-light">
<div class="container" style="max-width:860px;">

    <h2 class="fw-bold mb-4"><i class="fas fa-user-circle text-success me-2"></i>마이페이지</h2>

    <!-- 탭 -->
    <ul class="nav nav-tabs mb-4">
        <li class="nav-item">
            <a class="nav-link <?= $tab === 'profile' ? 'active' : '' ?>" href="/mypage.php?tab=profile">
                <i class="fas fa-user me-1"></i>내 정보
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link <?= $tab === 'orders' ? 'active' : '' ?>" href="/mypage.php?tab=orders">
                <i class="fas fa-box me-1"></i>주문 내역
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link <?= $tab === 'wishlist' ? 'active' : '' ?>" href="/mypage.php?tab=wishlist">
                <i class="fas fa-heart me-1 text-danger"></i>찜 목록
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link <?= $tab === 'reviews' ? 'active' : '' ?>" href="/mypage.php?tab=reviews">
                <i class="fas fa-star me-1 text-warning"></i>내 리뷰
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link <?= $tab === 'coupon' ? 'active' : '' ?>" href="/mypage.php?tab=coupon">
                <i class="fas fa-ticket-alt me-1 text-info"></i>쿠폰/포인트
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link <?= $tab === 'password' ? 'active' : '' ?>" href="/mypage.php?tab=password">
                <i class="fas fa-lock me-1"></i>비밀번호 변경
            </a>
        </li>
        <li class="nav-item ms-auto">
            <a class="nav-link text-danger <?= $tab === 'delete' ? 'active' : '' ?>" href="/mypage.php?tab=delete">
                <i class="fas fa-user-times me-1"></i>회원탈퇴
            </a>
        </li>
    </ul>

    <?php if ($tab === 'profile'): ?>
    <!-- 내 정보 -->
    <div class="card border-0 shadow-sm">
        <div class="card-body p-4">

            <?php if ($photoMsg === 'success'): ?>
            <div class="alert alert-success">프로필 사진이 변경되었습니다.</div>
            <?php elseif ($photoMsg === 'type'): ?>
            <div class="alert alert-danger">JPG, PNG, GIF, WEBP 형식만 업로드 가능합니다.</div>
            <?php elseif ($photoMsg === 'size'): ?>
            <div class="alert alert-danger">파일 크기는 5MB 이하여야 합니다.</div>
            <?php elseif ($photoMsg === 'error'): ?>
            <div class="alert alert-danger">업로드 중 오류가 발생했습니다.</div>
            <?php endif; ?>

            <?php if ($msg === 'success'): ?>
            <div class="alert alert-success">정보가 수정되었습니다.</div>
            <?php elseif ($msg === 'error'): ?>
            <div class="alert alert-danger">이메일 형식을 확인해주세요.</div>
            <?php endif; ?>

            <!-- 프로필 사진 -->
            <div class="d-flex align-items-center gap-4 mb-4">
                <?php
                $photoSrc = !empty($user['profile_photo'])
                    ? e($user['profile_photo'])
                    : 'data:image/svg+xml,' . rawurlencode('<svg xmlns="http://www.w3.org/2000/svg" width="100" height="100" viewBox="0 0 100 100"><rect width="100" height="100" rx="50" fill="#e9ecef"/><circle cx="50" cy="38" r="18" fill="#adb5bd"/><ellipse cx="50" cy="82" rx="28" ry="20" fill="#adb5bd"/></svg>');
                ?>
                <img id="photoPreview" src="<?= $photoSrc ?>" alt="프로필" style="width:100px;height:100px;border-radius:50%;object-fit:cover;border:3px solid #e9ecef;">
                <div>
                    <form method="post" enctype="multipart/form-data" id="photoForm">
                        <?= Security::csrfField() ?>
                        <input type="hidden" name="upload_photo" value="1">
                        <label class="btn btn-outline-secondary btn-sm mb-1" style="cursor:pointer;">
                            <i class="fas fa-camera me-1"></i>사진 변경
                            <input type="file" name="profile_photo" accept="image/*" class="d-none" id="photoInput" onchange="previewAndSubmit(this)">
                        </label>
                        <div class="text-muted" style="font-size:.75rem;">JPG·PNG·GIF·WEBP, 최대 5MB</div>
                    </form>
                </div>
            </div>
            <script>
            function previewAndSubmit(input) {
                if (!input.files || !input.files[0]) return;
                const reader = new FileReader();
                reader.onload = e => document.getElementById('photoPreview').src = e.target.result;
                reader.readAsDataURL(input.files[0]);
                setTimeout(() => document.getElementById('photoForm').submit(), 300);
            }
            </script>

            <hr>
            <div class="mb-3">
                <label class="form-label text-muted small">아이디</label>
                <p class="fw-semibold mb-0"><?= e($user['username']) ?></p>
            </div>
            <div class="mb-3">
                <label class="form-label text-muted small">가입일</label>
                <p class="fw-semibold mb-0"><?= date('Y년 m월 d일', strtotime($user['created_at'])) ?></p>
            </div>
            <hr>
            <form method="post">
                <?= Security::csrfField() ?>
                <input type="hidden" name="update_profile" value="1">
                <div class="mb-3">
                    <label class="form-label fw-medium">이메일</label>
                    <input type="email" name="email" class="form-control" value="<?= e($user['email']) ?>" required>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-medium">전화번호</label>
                    <input type="text" name="phone" class="form-control" placeholder="010-0000-0000" value="<?= e($user['phone'] ?? '') ?>">
                </div>
                <button type="submit" class="btn btn-success px-4">저장</button>
            </form>
        </div>
    </div>

    <?php elseif ($tab === 'wishlist'): ?>
    <!-- 찜 목록 -->
    <?php
    $emojiMapMy = ['korean'=>'🍲','western'=>'🍝','chinese'=>'🥡','japanese'=>'🍱','diet'=>'🥗'];
    ?>
    <?php if (empty($wishlistItems)): ?>
    <div class="text-center py-5 text-muted">
        <div class="mb-3"><i class="fas fa-heart fa-4x opacity-25"></i></div>
        <p class="mb-1 fw-medium">찜한 상품이 없습니다</p>
        <p class="small mb-4">마음에 드는 상품을 찜해보세요!</p>
        <a href="/shop/index.php" class="btn btn-success">
            <i class="fas fa-shopping-bag me-2"></i>쇼핑하러 가기
        </a>
    </div>
    <?php else: ?>
    <div class="row row-cols-2 row-cols-md-4 g-3 mb-4">
        <?php foreach ($wishlistItems as $wp): ?>
        <div class="col">
            <div class="card product-card h-100 shadow-sm position-relative">

                <!-- 이미지 우상단 찜 해제 버튼 -->
                <form method="POST" action="/mypage.php?tab=wishlist"
                      class="position-absolute top-0 end-0 m-1" style="z-index:10;">
                    <?= Security::csrfField() ?>
                    <input type="hidden" name="action" value="wishlist_remove">
                    <input type="hidden" name="product_id" value="<?= $wp['id'] ?>">
                    <button type="submit"
                            class="btn btn-sm rounded-circle"
                            style="width:28px;height:28px;padding:0;background:rgba(255,255,255,.9);border:1px solid #e53935;color:#e53935;"
                            title="찜 해제">
                        <i class="fas fa-heart" style="font-size:.7rem;"></i>
                    </button>
                </form>

                <!-- 상품 이미지 -->
                <a href="/shop/product.php?id=<?= $wp['id'] ?>">
                    <div class="product-img-wrap">
                        <?php if ($wp['image']): ?>
                        <img src="/assets/images/products/<?= e($wp['image']) ?>"
                             class="card-img-top product-img" alt="<?= e($wp['name']) ?>">
                        <?php else: ?>
                        <div class="product-img-placeholder">
                            <span><?= $emojiMapMy[$wp['category']] ?? '🥘' ?></span>
                        </div>
                        <?php endif; ?>
                    </div>
                </a>

                <div class="card-body p-2">
                    <?php if ($wp['badge']): ?>
                    <span class="badge bg-danger mb-1" style="font-size:.65rem;"><?= e($wp['badge']) ?></span>
                    <?php endif; ?>
                    <?php if ($wp['stock'] <= 0): ?>
                    <span class="badge bg-secondary mb-1" style="font-size:.65rem;">품절</span>
                    <?php endif; ?>
                    <h6 class="product-name mb-1" style="font-size:.82rem;">
                        <a href="/shop/product.php?id=<?= $wp['id'] ?>" class="text-dark">
                            <?= e($wp['name']) ?>
                        </a>
                    </h6>
                    <div class="d-flex align-items-center gap-1 flex-wrap">
                        <span class="fw-bold text-success small"><?= formatPrice($wp['price']) ?></span>
                        <?php if ($wp['original_price'] && $wp['original_price'] > $wp['price']): ?>
                        <span class="text-muted text-decoration-line-through" style="font-size:.7rem;"><?= formatPrice($wp['original_price']) ?></span>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="card-footer p-2 bg-white">
                    <div class="d-flex gap-1">
                        <!-- 장바구니 담기 -->
                        <?php if ($wp['stock'] > 0): ?>
                        <form method="POST" action="/cart.php" class="flex-fill">
                            <?= Security::csrfField() ?>
                            <input type="hidden" name="action" value="add">
                            <input type="hidden" name="product_id" value="<?= $wp['id'] ?>">
                            <input type="hidden" name="quantity" value="1">
                            <button type="submit" class="btn btn-success btn-sm w-100" style="font-size:.75rem;">
                                <i class="fas fa-shopping-cart me-1"></i>담기
                            </button>
                        </form>
                        <?php else: ?>
                        <button class="btn btn-secondary btn-sm flex-fill" disabled style="font-size:.75rem;">품절</button>
                        <?php endif; ?>

                        <!-- 찜 해제 버튼 (하단) -->
                        <form method="POST" action="/mypage.php?tab=wishlist">
                            <?= Security::csrfField() ?>
                            <input type="hidden" name="action" value="wishlist_remove">
                            <input type="hidden" name="product_id" value="<?= $wp['id'] ?>">
                            <button type="submit" class="btn btn-outline-danger btn-sm" title="찜 해제" style="font-size:.75rem;">
                                <i class="fas fa-heart-broken"></i>
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>

    <div class="d-flex justify-content-between align-items-center p-3 bg-light rounded">
        <span class="text-muted small">총 <?= count($wishlistItems) ?>개 상품 찜</span>
        <a href="/wishlist.php" class="btn btn-outline-danger btn-sm">
            <i class="fas fa-heart me-1"></i>찜 목록 전체보기
        </a>
    </div>
    <?php endif; ?>

    <?php elseif ($tab === 'orders'): ?>
    <!-- 주문 내역 -->
    <?php if (empty($orders)): ?>
    <div class="text-center py-5 text-muted">
        <i class="fas fa-box-open fa-3x mb-3 d-block"></i>
        주문 내역이 없습니다.
        <div class="mt-3"><a href="/shop/index.php" class="btn btn-success">쇼핑하러 가기</a></div>
    </div>
    <?php else: ?>
    <div class="d-flex flex-column gap-3">
    <?php foreach ($orders as $order):
        [$label, $color] = $statusLabel[$order['status']] ?? ['알수없음','secondary'];
        $addrRaw     = $order['address'] ?? '';
        $isDelivered = ($order['status'] === 'delivered');
    ?>
    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white d-flex justify-content-between align-items-center py-3">
            <div>
                <span class="fw-bold">주문 #<?= $order['id'] ?></span>
                <span class="text-muted small ms-2"><?= date('Y.m.d H:i', strtotime($order['created_at'])) ?></span>
            </div>
            <span class="badge bg-<?= $color ?> fs-6"><?= $label ?></span>
        </div>
        <div class="card-body">
            <!-- 상품 목록 -->
            <ul class="list-unstyled mb-3">
            <?php foreach ($itemsMap[$order['id']] ?? [] as $item): ?>
                <li class="d-flex justify-content-between align-items-center py-1 border-bottom">
                    <span><?= e($item['name']) ?> × <?= $item['quantity'] ?></span>
                    <div class="d-flex align-items-center gap-2">
                        <span class="text-muted"><?= number_format($item['price'] * $item['quantity']) ?>원</span>
                        <?php if ($isDelivered && !isset($myReviewedProductIds[$item['product_id']])): ?>
                        <a href="/shop/product.php?id=<?= $item['product_id'] ?>#reviews"
                           class="btn btn-outline-warning btn-sm py-0 px-2"
                           style="font-size:.75rem;">
                            <i class="fas fa-star me-1"></i>리뷰 작성
                        </a>
                        <?php elseif ($isDelivered && isset($myReviewedProductIds[$item['product_id']])): ?>
                        <span class="badge bg-success" style="font-size:.7rem;">
                            <i class="fas fa-check me-1"></i>리뷰 완료
                        </span>
                        <?php endif; ?>
                    </div>
                </li>
            <?php endforeach; ?>
            </ul>
            <!-- 배송지 -->
            <div class="text-muted small mb-2">
                <i class="fas fa-map-marker-alt me-1 text-success"></i>
                <?= e($addrRaw ?: '주소 정보 없음') ?>
            </div>
            <!-- 결제금액 -->
            <div class="d-flex justify-content-between align-items-center mt-2">
                <span class="text-muted small">결제수단: <?= e($order['payment_method'] ?: '무통장입금') ?></span>
                <strong class="text-success fs-5"><?= number_format($order['total_amount']) ?>원</strong>
            </div>
        </div>
    </div>
    <?php endforeach; ?>
    </div>
    <?php endif; ?>

    <?php elseif ($tab === 'reviews'): ?>
    <!-- 내 리뷰 -->
    <?php if ($reviewDeleteMsg === 'deleted'): ?>
    <div class="alert alert-success"><i class="fas fa-check-circle me-2"></i>리뷰가 삭제되었습니다.</div>
    <?php elseif (isset($reviewDeleteMsg) && $reviewDeleteMsg === 'error'): ?>
    <div class="alert alert-danger">리뷰 삭제 중 오류가 발생했습니다.</div>
    <?php endif; ?>

    <?php if (empty($myReviews)): ?>
    <div class="text-center py-5 text-muted">
        <i class="fas fa-star fa-3x mb-3 d-block opacity-25"></i>
        <p class="mb-1 fw-medium">작성한 리뷰가 없습니다.</p>
        <p class="small mb-4">구매한 상품에 리뷰를 남겨보세요!</p>
        <a href="/mypage.php?tab=orders" class="btn btn-outline-success">
            <i class="fas fa-box me-2"></i>주문 내역 보기
        </a>
    </div>
    <?php else: ?>
    <div class="d-flex flex-column gap-3">
        <?php foreach ($myReviews as $rev): ?>
        <div class="card border-0 shadow-sm">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-start mb-2">
                    <div>
                        <a href="/shop/product.php?id=<?= $rev['product_id'] ?>#reviews"
                           class="fw-semibold text-success text-decoration-none">
                            <?= e($rev['product_name']) ?>
                            <i class="fas fa-external-link-alt ms-1 small opacity-50"></i>
                        </a>
                        <div class="mt-1">
                            <?= renderStarsMp((float)$rev['rating']) ?>
                            <span class="text-muted small ms-1"><?= $rev['rating'] ?>점</span>
                            <?php if (!$rev['is_visible']): ?>
                            <span class="badge bg-secondary ms-2" style="font-size:.7rem;">
                                <i class="fas fa-eye-slash me-1"></i>숨김 처리됨
                            </span>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div class="d-flex align-items-center gap-2 flex-shrink-0">
                        <span class="text-muted small"><?= formatDate($rev['created_at']) ?></span>
                        <form method="POST" class="d-inline"
                              onsubmit="return confirm('이 리뷰를 삭제하시겠습니까?');">
                            <?= Security::csrfField() ?>
                            <input type="hidden" name="delete_review" value="1">
                            <input type="hidden" name="review_id" value="<?= $rev['id'] ?>">
                            <button type="submit" class="btn btn-sm btn-outline-danger" title="삭제">
                                <i class="fas fa-trash"></i>
                            </button>
                        </form>
                    </div>
                </div>
                <p class="mb-0 text-muted small"><?= nl2br(e($rev['content'])) ?></p>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>

    <?php elseif ($tab === 'coupon'): ?>
    <!-- ══ 쿠폰 & 포인트 탭 ══ -->

    <?php if ($couponMsg === 'success'): ?>
    <div class="alert alert-success alert-dismissible fade show">
        <i class="fas fa-check-circle me-2"></i>쿠폰이 정상적으로 등록되었습니다.
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    <?php elseif ($couponMsg === 'already'): ?>
    <div class="alert alert-warning alert-dismissible fade show">
        <i class="fas fa-exclamation-circle me-2"></i>이미 보유중인 쿠폰입니다.
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    <?php elseif ($couponMsg === 'invalid'): ?>
    <div class="alert alert-danger alert-dismissible fade show">
        <i class="fas fa-times-circle me-2"></i>유효하지 않거나 만료된 쿠폰 코드입니다.
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    <?php elseif ($couponMsg === 'empty'): ?>
    <div class="alert alert-danger alert-dismissible fade show">
        <i class="fas fa-times-circle me-2"></i>쿠폰 코드를 입력해주세요.
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    <?php endif; ?>

    <!-- 포인트 현황 -->
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body">
            <div class="d-flex align-items-center justify-content-between flex-wrap gap-3">
                <div class="d-flex align-items-center gap-3">
                    <div class="bg-warning bg-opacity-10 rounded-circle d-flex align-items-center justify-content-center"
                         style="width:60px;height:60px;">
                        <i class="fas fa-coins fa-2x text-warning"></i>
                    </div>
                    <div>
                        <div class="text-muted small mb-1">보유 포인트</div>
                        <div class="fw-bold fs-2 text-warning"><?= number_format($myPoints) ?><span class="fs-5 ms-1">P</span></div>
                        <div class="text-muted small">1P = 1원으로 결제 시 사용 가능</div>
                    </div>
                </div>
                <a href="/checkout.php" class="btn btn-warning btn-sm">
                    <i class="fas fa-shopping-cart me-1"></i>포인트로 결제하러 가기
                </a>
            </div>
        </div>
    </div>

    <div class="row g-4">
        <!-- 쿠폰 섹션 -->
        <div class="col-md-7">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header fw-bold bg-light">
                    <i class="fas fa-ticket-alt text-info me-2"></i>
                    보유 쿠폰 <span class="badge bg-info ms-1"><?= count(array_filter($myCoupons, fn($c) => !$c['is_used'])) ?>장 사용가능</span>
                </div>
                <div class="card-body">
                    <!-- 쿠폰 코드 등록 -->
                    <form method="POST" class="mb-4">
                        <?= Security::csrfField() ?>
                        <input type="hidden" name="register_coupon" value="1">
                        <label class="form-label fw-medium small">쿠폰 코드 등록</label>
                        <div class="input-group">
                            <input type="text" name="coupon_code" class="form-control"
                                   placeholder="쿠폰 코드를 입력하세요 (대소문자 무관)"
                                   maxlength="50">
                            <button type="submit" class="btn btn-info text-white">
                                <i class="fas fa-plus me-1"></i>등록
                            </button>
                        </div>
                    </form>

                    <!-- 보유 쿠폰 목록 -->
                    <?php if (empty($myCoupons)): ?>
                    <div class="text-center py-4 text-muted">
                        <i class="fas fa-ticket-alt fa-3x opacity-25 mb-3 d-block"></i>
                        보유중인 쿠폰이 없습니다.<br>
                        <small>쿠폰 코드를 입력하거나 이벤트에 참여해보세요!</small>
                    </div>
                    <?php else: ?>
                    <div class="d-flex flex-column gap-2">
                        <?php foreach ($myCoupons as $cp):
                            $isExpired = $cp['valid_until'] && $cp['valid_until'] < date('Y-m-d');
                            $isUnavail = $cp['is_used'] || !$cp['is_active'] || $isExpired;
                            $discStr   = $cp['type'] === 'percent'
                                ? $cp['value'] . '%' . ($cp['max_discount'] > 0 ? ' (최대 '.number_format($cp['max_discount']).'원)' : '')
                                : number_format($cp['value']) . '원 할인';
                        ?>
                        <div class="border rounded p-3 <?= $isUnavail ? 'bg-light opacity-75' : 'border-info' ?>">
                            <div class="d-flex justify-content-between align-items-start gap-2">
                                <div class="flex-grow-1">
                                    <div class="d-flex align-items-center gap-2 mb-1">
                                        <span class="fw-bold <?= $isUnavail ? 'text-muted' : 'text-info' ?> fs-6">
                                            <?= $discStr ?>
                                        </span>
                                        <?php if ($cp['is_used']): ?>
                                            <span class="badge bg-secondary">사용완료</span>
                                        <?php elseif (!$cp['is_active']): ?>
                                            <span class="badge bg-secondary">비활성</span>
                                        <?php elseif ($isExpired): ?>
                                            <span class="badge bg-danger">만료</span>
                                        <?php else: ?>
                                            <span class="badge bg-success">사용가능</span>
                                        <?php endif; ?>
                                    </div>
                                    <div class="small fw-medium <?= $isUnavail ? 'text-muted' : '' ?>">
                                        <?= e($cp['name']) ?>
                                    </div>
                                    <div class="small text-muted mt-1">
                                        코드: <code><?= e($cp['code']) ?></code>
                                        <?php if ($cp['min_order'] > 0): ?>
                                        | 최소 <?= number_format($cp['min_order']) ?>원 이상
                                        <?php endif; ?>
                                        <?php if ($cp['valid_until']): ?>
                                        | ~<?= $cp['valid_until'] ?>
                                        <?php endif; ?>
                                    </div>
                                    <?php if ($cp['is_used'] && $cp['order_id']): ?>
                                    <div class="small text-muted">
                                        주문 #<?= $cp['order_id'] ?> 에서 사용
                                        | <?= date('Y.m.d', strtotime($cp['used_at'])) ?>
                                    </div>
                                    <?php endif; ?>
                                </div>
                                <?php if (!$isUnavail): ?>
                                <a href="/checkout.php" class="btn btn-outline-info btn-sm flex-shrink-0">
                                    사용하기
                                </a>
                                <?php endif; ?>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- 포인트 내역 -->
        <div class="col-md-5">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header fw-bold bg-light">
                    <i class="fas fa-history text-secondary me-2"></i>포인트 내역 (최근 20건)
                </div>
                <div class="card-body p-0">
                    <?php if (empty($myPointLogs)): ?>
                    <div class="text-center py-4 text-muted">
                        <i class="fas fa-coins fa-3x opacity-25 mb-3 d-block"></i>
                        포인트 내역이 없습니다.<br>
                        <small>주문 시 결제금액의 2%가 적립됩니다!</small>
                    </div>
                    <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-sm mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th class="small">내용</th>
                                    <th class="text-end small">포인트</th>
                                    <th class="text-end small">일시</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($myPointLogs as $pl): ?>
                                <tr>
                                    <td class="small">
                                        <span class="badge me-1 <?= match($pl['type']) {
                                            'earn'  => 'bg-success',
                                            'use'   => 'bg-danger',
                                            'admin' => 'bg-warning text-dark',
                                            default => 'bg-secondary'
                                        } ?>">
                                            <?= match($pl['type']) {
                                                'earn'  => '적립',
                                                'use'   => '사용',
                                                'admin' => '지급',
                                                default => $pl['type']
                                            } ?>
                                        </span>
                                        <?= e(mb_strimwidth($pl['description'] ?? '', 0, 16, '...')) ?>
                                    </td>
                                    <td class="text-end fw-bold small <?= $pl['amount'] > 0 ? 'text-success' : 'text-danger' ?>">
                                        <?= $pl['amount'] > 0 ? '+' : '' ?><?= number_format($pl['amount']) ?>P
                                    </td>
                                    <td class="text-end text-muted small">
                                        <?= date('m.d', strtotime($pl['created_at'])) ?>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <?php endif; ?>
                </div>
                <?php if ($myPoints > 0): ?>
                <div class="card-footer text-center">
                    <a href="/checkout.php" class="btn btn-warning btn-sm w-100">
                        <i class="fas fa-coins me-1"></i><?= number_format($myPoints) ?>P 사용하러 가기
                    </a>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <?php elseif ($tab === 'password'): ?>
    <!-- 비밀번호 변경 -->
    <div class="card border-0 shadow-sm">
        <div class="card-body p-4">
            <?php if ($pwMsg === 'success'): ?>
            <div class="alert alert-success">비밀번호가 변경되었습니다.</div>
            <?php elseif ($pwMsg === 'wrong'): ?>
            <div class="alert alert-danger">현재 비밀번호가 올바르지 않습니다.</div>
            <?php elseif ($pwMsg === 'short'): ?>
            <div class="alert alert-danger">새 비밀번호는 8자 이상이어야 합니다.</div>
            <?php elseif ($pwMsg === 'mismatch'): ?>
            <div class="alert alert-danger">새 비밀번호가 일치하지 않습니다.</div>
            <?php endif; ?>
            <form method="post">
                <?= Security::csrfField() ?>
                <input type="hidden" name="change_pw" value="1">
                <div class="mb-3">
                    <label class="form-label fw-medium">현재 비밀번호</label>
                    <input type="password" name="current_pw" class="form-control" required>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-medium">새 비밀번호</label>
                    <input type="password" name="new_pw" class="form-control" required>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-medium">새 비밀번호 확인</label>
                    <input type="password" name="conf_pw" class="form-control" required>
                </div>
                <button type="submit" class="btn btn-success px-4">변경</button>
            </form>
        </div>
    </div>
    <?php elseif ($tab === 'delete'): ?>
    <!-- 회원탈퇴 -->
    <div class="card border-0 shadow-sm border-danger" style="border:1px solid #dee2e6!important;">
        <div class="card-body p-4">
            <h5 class="fw-bold text-danger mb-1"><i class="fas fa-exclamation-triangle me-2"></i>회원탈퇴</h5>
            <p class="text-muted small mb-4">탈퇴 시 모든 주문내역, 게시글, 댓글, 리뷰가 삭제되며 복구할 수 없습니다.</p>

            <?php if ($deleteMsg === 'wrong'): ?>
            <div class="alert alert-danger">비밀번호가 올바르지 않습니다.</div>
            <?php endif; ?>

            <form method="post" onsubmit="return confirm('정말로 탈퇴하시겠습니까? 모든 데이터가 삭제됩니다.');">
                <?= Security::csrfField() ?>
                <input type="hidden" name="delete_account" value="1">
                <div class="mb-4">
                    <label class="form-label fw-medium">비밀번호 확인</label>
                    <input type="password" name="delete_pw" class="form-control" placeholder="현재 비밀번호를 입력하세요" required>
                    <div class="form-text text-muted">본인 확인을 위해 비밀번호를 입력해주세요.</div>
                </div>
                <button type="submit" class="btn btn-danger px-4">탈퇴하기</button>
                <a href="/mypage.php" class="btn btn-outline-secondary px-4 ms-2">취소</a>
            </form>
        </div>
    </div>
    <?php endif; ?>

</div>
</main>

<?php include __DIR__ . '/includes/footer.php'; ?>
