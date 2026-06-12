<?php
// ============================================================
//  관리자 - 쿠폰 & 포인트 관리
// ============================================================
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/security.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

Security::initSecureSession();
Security::setSecurityHeaders();
Security::requireAdmin();

$pdo = db();

// ── DB 테이블 보장 ────────────────────────────────────────────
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
try { $pdo->exec("ALTER TABLE users ADD COLUMN IF NOT EXISTS points INT DEFAULT 0"); } catch (Exception $e) {}

$flash  = ['msg' => '', 'type' => ''];
$action = $_POST['action'] ?? '';

// ════════════════════════════════════════════════════════════
//  POST 처리
// ════════════════════════════════════════════════════════════
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    Security::validateCsrfToken($_POST['csrf_token'] ?? '');

    // ── 쿠폰 생성 ──────────────────────────────────────────
    if ($action === 'create_coupon') {
        $code        = strtoupper(trim($_POST['code'] ?? ''));
        $name        = trim($_POST['name'] ?? '');
        $type        = $_POST['type'] === 'fixed' ? 'fixed' : 'percent';
        $value       = max(1, intval($_POST['value'] ?? 0));
        $minOrder    = max(0, intval($_POST['min_order'] ?? 0));
        $maxDiscount = max(0, intval($_POST['max_discount'] ?? 0));
        $totalQty    = max(0, intval($_POST['total_qty'] ?? 0));
        $validFrom   = !empty($_POST['valid_from']) ? $_POST['valid_from'] : null;
        $validUntil  = !empty($_POST['valid_until']) ? $_POST['valid_until'] : null;

        if (!$code || !$name || $value <= 0) {
            $flash = ['msg' => '코드, 이름, 할인값을 모두 입력해주세요.', 'type' => 'danger'];
        } elseif ($type === 'percent' && $value > 100) {
            $flash = ['msg' => '퍼센트 할인값은 1~100 사이여야 합니다.', 'type' => 'danger'];
        } else {
            try {
                $pdo->prepare("INSERT INTO coupons (code, name, type, value, min_order, max_discount, total_qty, valid_from, valid_until)
                               VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)")
                    ->execute([$code, $name, $type, $value, $minOrder, $maxDiscount, $totalQty, $validFrom, $validUntil]);
                $flash = ['msg' => '쿠폰이 생성되었습니다.', 'type' => 'success'];
            } catch (Exception $e) {
                $flash = ['msg' => '이미 존재하는 쿠폰 코드입니다.', 'type' => 'danger'];
            }
        }
    }

    // ── 쿠폰 발급 ──────────────────────────────────────────
    elseif ($action === 'issue_coupon') {
        $couponId  = intval($_POST['issue_coupon_id'] ?? 0);
        $targetType = $_POST['issue_target'] ?? 'user'; // 'user' | 'all'
        $username  = trim($_POST['issue_username'] ?? '');

        if (!$couponId) {
            $flash = ['msg' => '발급할 쿠폰을 선택해주세요.', 'type' => 'danger'];
        } elseif ($targetType === 'user') {
            if (!$username) {
                $flash = ['msg' => '유저명을 입력해주세요.', 'type' => 'danger'];
            } else {
                $uStmt = $pdo->prepare("SELECT id FROM users WHERE username=? AND is_active=1");
                $uStmt->execute([$username]);
                $targetUser = $uStmt->fetch();
                if (!$targetUser) {
                    $flash = ['msg' => '존재하지 않는 유저입니다.', 'type' => 'danger'];
                } else {
                    try {
                        $pdo->prepare("INSERT IGNORE INTO user_coupons (user_id, coupon_id) VALUES (?, ?)")
                            ->execute([$targetUser['id'], $couponId]);
                        $flash = ['msg' => e($username) . '에게 쿠폰이 발급되었습니다.', 'type' => 'success'];
                    } catch (Exception $e) {
                        $flash = ['msg' => '발급 중 오류가 발생했습니다.', 'type' => 'danger'];
                    }
                }
            }
        } elseif ($targetType === 'all') {
            // 전체 회원에게 발급
            $allUsers = $pdo->query("SELECT id FROM users WHERE is_active=1")->fetchAll();
            $issued = 0;
            foreach ($allUsers as $u) {
                try {
                    $pdo->prepare("INSERT IGNORE INTO user_coupons (user_id, coupon_id) VALUES (?, ?)")
                        ->execute([$u['id'], $couponId]);
                    $issued++;
                } catch (Exception $e) {}
            }
            $flash = ['msg' => "전체 {$issued}명에게 쿠폰이 발급되었습니다.", 'type' => 'success'];
        }
    }

    // ── 쿠폰 활성/비활성 토글 ─────────────────────────────
    elseif ($action === 'toggle_coupon') {
        $couponId = intval($_POST['coupon_id'] ?? 0);
        $pdo->prepare("UPDATE coupons SET is_active = 1 - is_active WHERE id=?")
            ->execute([$couponId]);
        $flash = ['msg' => '쿠폰 상태가 변경되었습니다.', 'type' => 'success'];
    }

    // ── 쿠폰 삭제 ──────────────────────────────────────────
    elseif ($action === 'delete_coupon') {
        $couponId = intval($_POST['coupon_id'] ?? 0);
        // 사용된 쿠폰은 삭제 불가
        $usedCount = (int)$pdo->prepare("SELECT COUNT(*) FROM user_coupons WHERE coupon_id=? AND is_used=1")
            ->execute([$couponId]) ? $pdo->query("SELECT COUNT(*) FROM user_coupons WHERE coupon_id=$couponId AND is_used=1")->fetchColumn() : 0;

        $ucCheck = $pdo->prepare("SELECT COUNT(*) FROM user_coupons WHERE coupon_id=? AND is_used=1");
        $ucCheck->execute([$couponId]);
        $usedCount = (int)$ucCheck->fetchColumn();

        if ($usedCount > 0) {
            $flash = ['msg' => '이미 사용된 내역이 있는 쿠폰은 삭제할 수 없습니다. (비활성화를 이용하세요)', 'type' => 'danger'];
        } else {
            $pdo->prepare("DELETE FROM user_coupons WHERE coupon_id=?")->execute([$couponId]);
            $pdo->prepare("DELETE FROM coupons WHERE id=?")->execute([$couponId]);
            $flash = ['msg' => '쿠폰이 삭제되었습니다.', 'type' => 'success'];
        }
    }

    // ── 포인트 수동 지급 ───────────────────────────────────
    elseif ($action === 'grant_points') {
        $username  = trim($_POST['point_username'] ?? '');
        $amount    = intval($_POST['point_amount'] ?? 0);
        $reason    = trim($_POST['point_reason'] ?? '관리자 지급');

        if (!$username || $amount === 0) {
            $flash = ['msg' => '유저명과 금액을 입력해주세요.', 'type' => 'danger'];
        } else {
            $uStmt = $pdo->prepare("SELECT id FROM users WHERE username=? AND is_active=1");
            $uStmt->execute([$username]);
            $targetUser = $uStmt->fetch();
            if (!$targetUser) {
                $flash = ['msg' => '존재하지 않는 유저입니다.', 'type' => 'danger'];
            } else {
                $pdo->beginTransaction();
                try {
                    $pdo->prepare("UPDATE users SET points = points + ? WHERE id=?")
                        ->execute([$amount, $targetUser['id']]);
                    $histType = $amount > 0 ? 'admin' : 'admin';
                    $pdo->prepare("INSERT INTO point_history (user_id, amount, type, description) VALUES (?, ?, 'admin', ?)")
                        ->execute([$targetUser['id'], $amount, $reason]);
                    $pdo->commit();
                    $sign = $amount > 0 ? '+' : '';
                    $flash = ['msg' => e($username) . "에게 {$sign}" . number_format($amount) . "P 지급/차감되었습니다.", 'type' => 'success'];
                } catch (Exception $e) {
                    $pdo->rollBack();
                    $flash = ['msg' => '처리 중 오류가 발생했습니다.', 'type' => 'danger'];
                }
            }
        }
    }
}

// ── 데이터 조회 ────────────────────────────────────────────────
$coupons = $pdo->query("
    SELECT c.*,
           (SELECT COUNT(*) FROM user_coupons uc WHERE uc.coupon_id=c.id) as issued_count
    FROM coupons c
    ORDER BY c.id DESC
")->fetchAll();

// 포인트 현황 (최근 내역 20건)
$pointLogs = $pdo->query("
    SELECT ph.*, u.username
    FROM point_history ph
    JOIN users u ON u.id = ph.user_id
    ORDER BY ph.id DESC
    LIMIT 20
")->fetchAll();

// 포인트 통계
$pointStats = [
    'total_earn'  => (int)$pdo->query("SELECT COALESCE(SUM(amount),0) FROM point_history WHERE type='earn'")->fetchColumn(),
    'total_use'   => (int)$pdo->query("SELECT COALESCE(SUM(amount),0) FROM point_history WHERE type='use'")->fetchColumn(),
    'today_earn'  => (int)$pdo->query("SELECT COALESCE(SUM(amount),0) FROM point_history WHERE type='earn' AND DATE(created_at)=CURDATE()")->fetchColumn(),
    'total_users_with_points' => (int)$pdo->query("SELECT COUNT(*) FROM users WHERE points > 0")->fetchColumn(),
];

$pageTitle = '쿠폰 & 포인트 관리';
include __DIR__ . '/../includes/header.php';
?>

<div class="container-fluid py-4">

    <!-- 헤더 -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h4 class="fw-bold mb-1"><i class="fas fa-ticket-alt text-warning me-2"></i>쿠폰 &amp; 포인트 관리</h4>
            <p class="text-muted small mb-0">쿠폰 생성·발급·관리 및 포인트 수동 지급</p>
        </div>
        <div class="d-flex gap-2">
            <a href="/admin/dashboard.php" class="btn btn-outline-secondary btn-sm"><i class="fas fa-arrow-left me-1"></i>대시보드</a>
        </div>
    </div>

    <?php if ($flash['msg']): ?>
    <div class="alert alert-<?= e($flash['type']) ?> alert-dismissible fade show" role="alert">
        <i class="fas fa-<?= $flash['type'] === 'success' ? 'check-circle' : 'exclamation-circle' ?> me-2"></i>
        <?= $flash['msg'] ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    <?php endif; ?>

    <!-- 포인트 통계 카드 -->
    <div class="row g-3 mb-4">
        <div class="col-6 col-md-3">
            <div class="card shadow-sm border-start border-warning border-4">
                <div class="card-body">
                    <p class="text-muted small mb-1">총 적립 포인트</p>
                    <h5 class="fw-bold text-warning mb-0"><?= number_format($pointStats['total_earn']) ?>P</h5>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card shadow-sm border-start border-danger border-4">
                <div class="card-body">
                    <p class="text-muted small mb-1">총 사용 포인트</p>
                    <h5 class="fw-bold text-danger mb-0"><?= number_format(abs($pointStats['total_use'])) ?>P</h5>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card shadow-sm border-start border-success border-4">
                <div class="card-body">
                    <p class="text-muted small mb-1">오늘 적립 포인트</p>
                    <h5 class="fw-bold text-success mb-0"><?= number_format($pointStats['today_earn']) ?>P</h5>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card shadow-sm border-start border-primary border-4">
                <div class="card-body">
                    <p class="text-muted small mb-1">활성 쿠폰 수</p>
                    <h5 class="fw-bold text-primary mb-0">
                        <?= count(array_filter($coupons, fn($c) => $c['is_active'])) ?>개
                    </h5>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-4">

        <!-- ── 좌측: 쿠폰 생성 + 발급 + 포인트 지급 ── -->
        <div class="col-lg-4">

            <!-- 쿠폰 생성 폼 -->
            <div class="card shadow-sm mb-4">
                <div class="card-header fw-bold bg-light">
                    <i class="fas fa-plus-circle text-success me-2"></i>쿠폰 생성
                </div>
                <div class="card-body">
                    <form method="POST" id="createCouponForm">
                        <?= Security::csrfField() ?>
                        <input type="hidden" name="action" value="create_coupon">

                        <div class="mb-2">
                            <label class="form-label fw-medium small">쿠폰 코드 <span class="text-danger">*</span></label>
                            <div class="input-group input-group-sm">
                                <input type="text" name="code" id="couponCode" class="form-control text-uppercase"
                                       placeholder="SUMMER20" maxlength="50" required
                                       style="text-transform:uppercase;"
                                       oninput="this.value=this.value.toUpperCase()">
                                <button type="button" class="btn btn-outline-secondary" onclick="genCode()">자동생성</button>
                            </div>
                        </div>

                        <div class="mb-2">
                            <label class="form-label fw-medium small">쿠폰 이름 <span class="text-danger">*</span></label>
                            <input type="text" name="name" class="form-control form-control-sm"
                                   placeholder="여름 할인 쿠폰" maxlength="100" required>
                        </div>

                        <div class="row g-2 mb-2">
                            <div class="col-5">
                                <label class="form-label fw-medium small">할인 종류</label>
                                <select name="type" class="form-select form-select-sm" onchange="toggleMaxDiscount(this)">
                                    <option value="percent">퍼센트 (%)</option>
                                    <option value="fixed">정액 (원)</option>
                                </select>
                            </div>
                            <div class="col-7">
                                <label class="form-label fw-medium small">할인값 <span class="text-danger">*</span></label>
                                <div class="input-group input-group-sm">
                                    <input type="number" name="value" class="form-control"
                                           min="1" max="9999999" placeholder="20" required>
                                    <span class="input-group-text" id="valueUnit">%</span>
                                </div>
                            </div>
                        </div>

                        <div class="mb-2">
                            <label class="form-label fw-medium small">최소 주문금액 (원)</label>
                            <input type="number" name="min_order" class="form-control form-control-sm"
                                   min="0" value="0" placeholder="0 = 제한없음">
                        </div>

                        <div class="mb-2" id="maxDiscountRow">
                            <label class="form-label fw-medium small">최대 할인금액 (원, % 쿠폰만)</label>
                            <input type="number" name="max_discount" class="form-control form-control-sm"
                                   min="0" value="0" placeholder="0 = 무제한">
                        </div>

                        <div class="mb-2">
                            <label class="form-label fw-medium small">총 발급 수량</label>
                            <input type="number" name="total_qty" class="form-control form-control-sm"
                                   min="0" value="0" placeholder="0 = 무제한">
                        </div>

                        <div class="row g-2 mb-2">
                            <div class="col-6">
                                <label class="form-label fw-medium small">유효 시작일</label>
                                <input type="date" name="valid_from" class="form-control form-control-sm">
                            </div>
                            <div class="col-6">
                                <label class="form-label fw-medium small">유효 종료일</label>
                                <input type="date" name="valid_until" class="form-control form-control-sm">
                            </div>
                        </div>

                        <button type="submit" class="btn btn-success btn-sm w-100 mt-1">
                            <i class="fas fa-plus me-1"></i>쿠폰 생성
                        </button>
                    </form>
                </div>
            </div>

            <!-- 쿠폰 발급 -->
            <div class="card shadow-sm mb-4">
                <div class="card-header fw-bold bg-light">
                    <i class="fas fa-paper-plane text-primary me-2"></i>쿠폰 발급
                </div>
                <div class="card-body">
                    <form method="POST">
                        <?= Security::csrfField() ?>
                        <input type="hidden" name="action" value="issue_coupon">

                        <div class="mb-2">
                            <label class="form-label fw-medium small">발급할 쿠폰</label>
                            <select name="issue_coupon_id" class="form-select form-select-sm" required>
                                <option value="">-- 선택 --</option>
                                <?php foreach ($coupons as $c): if (!$c['is_active']) continue; ?>
                                <option value="<?= $c['id'] ?>">
                                    [<?= e($c['code']) ?>] <?= e($c['name']) ?>
                                    (<?= $c['type'] === 'percent' ? $c['value'].'%' : number_format($c['value']).'원' ?>)
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="mb-2">
                            <label class="form-label fw-medium small">발급 대상</label>
                            <select name="issue_target" class="form-select form-select-sm" onchange="toggleIssueTarget(this)">
                                <option value="user">특정 회원</option>
                                <option value="all">전체 회원</option>
                            </select>
                        </div>

                        <div class="mb-2" id="issueUsernameRow">
                            <label class="form-label fw-medium small">회원 아이디</label>
                            <input type="text" name="issue_username" class="form-control form-control-sm"
                                   placeholder="회원 아이디 입력">
                        </div>

                        <button type="submit" class="btn btn-primary btn-sm w-100"
                                onclick="return confirmIssue(this.form)">
                            <i class="fas fa-paper-plane me-1"></i>발급
                        </button>
                    </form>
                </div>
            </div>

            <!-- 포인트 수동 지급 -->
            <div class="card shadow-sm">
                <div class="card-header fw-bold bg-light">
                    <i class="fas fa-coins text-warning me-2"></i>포인트 수동 지급/차감
                </div>
                <div class="card-body">
                    <form method="POST">
                        <?= Security::csrfField() ?>
                        <input type="hidden" name="action" value="grant_points">

                        <div class="mb-2">
                            <label class="form-label fw-medium small">회원 아이디 <span class="text-danger">*</span></label>
                            <input type="text" name="point_username" class="form-control form-control-sm"
                                   placeholder="회원 아이디 입력" required>
                        </div>
                        <div class="mb-2">
                            <label class="form-label fw-medium small">포인트 금액 <span class="text-danger">*</span></label>
                            <div class="input-group input-group-sm">
                                <input type="number" name="point_amount" class="form-control"
                                       placeholder="양수=지급, 음수=차감" required>
                                <span class="input-group-text">P</span>
                            </div>
                            <div class="form-text text-muted small">차감 시 음수(-) 입력</div>
                        </div>
                        <div class="mb-2">
                            <label class="form-label fw-medium small">사유</label>
                            <input type="text" name="point_reason" class="form-control form-control-sm"
                                   placeholder="관리자 지급" maxlength="200">
                        </div>
                        <button type="submit" class="btn btn-warning btn-sm w-100">
                            <i class="fas fa-coins me-1"></i>포인트 지급/차감
                        </button>
                    </form>
                </div>
            </div>

        </div>

        <!-- ── 우측: 쿠폰 목록 + 포인트 내역 ── -->
        <div class="col-lg-8">

            <!-- 쿠폰 목록 -->
            <div class="card shadow-sm mb-4">
                <div class="card-header fw-bold bg-light d-flex justify-content-between align-items-center">
                    <span><i class="fas fa-list text-secondary me-2"></i>쿠폰 목록</span>
                    <span class="badge bg-secondary"><?= count($coupons) ?>개</span>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-sm table-hover mb-0 align-middle">
                            <thead class="table-light">
                                <tr>
                                    <th>코드</th>
                                    <th>이름</th>
                                    <th>할인</th>
                                    <th>최소주문</th>
                                    <th>유효기간</th>
                                    <th class="text-center">발급/사용</th>
                                    <th class="text-center">상태</th>
                                    <th class="text-center">관리</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($coupons)): ?>
                                <tr><td colspan="8" class="text-center text-muted py-4">생성된 쿠폰이 없습니다.</td></tr>
                                <?php else: ?>
                                <?php foreach ($coupons as $c):
                                    $discStr = $c['type'] === 'percent'
                                        ? $c['value'] . '%' . ($c['max_discount'] > 0 ? '<br><small class="text-muted">최대 '.number_format($c['max_discount']).'원</small>' : '')
                                        : number_format($c['value']) . '원';
                                    $isExpired = $c['valid_until'] && $c['valid_until'] < date('Y-m-d');
                                    $rowClass  = !$c['is_active'] ? 'table-secondary' : ($isExpired ? 'table-warning' : '');
                                ?>
                                <tr class="<?= $rowClass ?>">
                                    <td>
                                        <code class="fw-bold"><?= e($c['code']) ?></code>
                                    </td>
                                    <td class="small"><?= e($c['name']) ?></td>
                                    <td class="small"><?= $discStr ?></td>
                                    <td class="small">
                                        <?= $c['min_order'] > 0 ? number_format($c['min_order']).'원' : '<span class="text-muted">제한없음</span>' ?>
                                    </td>
                                    <td class="small">
                                        <?php if ($c['valid_from'] || $c['valid_until']): ?>
                                            <?= $c['valid_from'] ?? '∞' ?> ~<br><?= $c['valid_until'] ?? '∞' ?>
                                            <?php if ($isExpired): ?><br><span class="badge bg-danger">만료</span><?php endif; ?>
                                        <?php else: ?>
                                            <span class="text-muted">제한없음</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-center small">
                                        <span class="badge bg-info text-dark"><?= $c['issued_count'] ?>명</span>
                                        / <span class="badge bg-secondary"><?= $c['used_qty'] ?>회</span>
                                        <?php if ($c['total_qty'] > 0): ?>
                                        <br><small class="text-muted">총 <?= $c['total_qty'] ?>개</small>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-center">
                                        <?php if ($c['is_active'] && !$isExpired): ?>
                                            <span class="badge bg-success">활성</span>
                                        <?php elseif ($isExpired): ?>
                                            <span class="badge bg-warning text-dark">만료</span>
                                        <?php else: ?>
                                            <span class="badge bg-secondary">비활성</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-center">
                                        <div class="d-flex gap-1 justify-content-center">
                                            <!-- 토글 -->
                                            <form method="POST" class="d-inline">
                                                <?= Security::csrfField() ?>
                                                <input type="hidden" name="action" value="toggle_coupon">
                                                <input type="hidden" name="coupon_id" value="<?= $c['id'] ?>">
                                                <button type="submit" class="btn btn-sm <?= $c['is_active'] ? 'btn-outline-secondary' : 'btn-outline-success' ?>"
                                                        title="<?= $c['is_active'] ? '비활성화' : '활성화' ?>">
                                                    <i class="fas fa-<?= $c['is_active'] ? 'pause' : 'play' ?>"></i>
                                                </button>
                                            </form>
                                            <!-- 삭제 -->
                                            <form method="POST" class="d-inline"
                                                  onsubmit="return confirm('쿠폰 [<?= e($c['code']) ?>]을 삭제하시겠습니까?');">
                                                <?= Security::csrfField() ?>
                                                <input type="hidden" name="action" value="delete_coupon">
                                                <input type="hidden" name="coupon_id" value="<?= $c['id'] ?>">
                                                <button type="submit" class="btn btn-sm btn-outline-danger" title="삭제">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- 포인트 최근 내역 -->
            <div class="card shadow-sm">
                <div class="card-header fw-bold bg-light d-flex justify-content-between align-items-center">
                    <span><i class="fas fa-history text-secondary me-2"></i>포인트 최근 내역 (20건)</span>
                    <a href="/admin/users.php" class="btn btn-outline-secondary btn-sm">회원 관리</a>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-sm table-hover mb-0 align-middle">
                            <thead class="table-light">
                                <tr>
                                    <th>회원</th>
                                    <th class="text-center">포인트</th>
                                    <th>유형</th>
                                    <th>설명</th>
                                    <th>주문 #</th>
                                    <th>일시</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($pointLogs)): ?>
                                <tr><td colspan="6" class="text-center text-muted py-4">포인트 내역이 없습니다.</td></tr>
                                <?php else: ?>
                                <?php foreach ($pointLogs as $log): ?>
                                <tr>
                                    <td class="small fw-medium"><?= e($log['username']) ?></td>
                                    <td class="text-center fw-bold <?= $log['amount'] > 0 ? 'text-success' : 'text-danger' ?>">
                                        <?= $log['amount'] > 0 ? '+' : '' ?><?= number_format($log['amount']) ?>P
                                    </td>
                                    <td>
                                        <span class="badge <?= match($log['type']) {
                                            'earn'  => 'bg-success',
                                            'use'   => 'bg-danger',
                                            'admin' => 'bg-warning text-dark',
                                            default => 'bg-secondary'
                                        } ?>">
                                            <?= match($log['type']) {
                                                'earn'  => '적립',
                                                'use'   => '사용',
                                                'admin' => '관리자',
                                                default => $log['type']
                                            } ?>
                                        </span>
                                    </td>
                                    <td class="small"><?= e($log['description'] ?? '') ?></td>
                                    <td class="small">
                                        <?= $log['order_id'] ? '#'.$log['order_id'] : '-' ?>
                                    </td>
                                    <td class="small text-muted"><?= timeAgo($log['created_at']) ?></td>
                                </tr>
                                <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

        </div>
    </div>
</div>

<script>
// 쿠폰 코드 자동 생성
function genCode() {
    const chars = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789';
    let code = '';
    for (let i = 0; i < 8; i++) code += chars[Math.floor(Math.random() * chars.length)];
    document.getElementById('couponCode').value = code;
}

// 퍼센트/정액 전환 시 단위 및 최대할인 토글
function toggleMaxDiscount(sel) {
    const isPercent = sel.value === 'percent';
    document.getElementById('maxDiscountRow').style.display = isPercent ? '' : 'none';
    document.getElementById('valueUnit').textContent = isPercent ? '%' : '원';
}

// 발급 대상 토글
function toggleIssueTarget(sel) {
    const row = document.getElementById('issueUsernameRow');
    row.style.display = sel.value === 'user' ? '' : 'none';
}

// 전체 발급 시 확인
function confirmIssue(form) {
    const target = form.issue_target.value;
    if (target === 'all') {
        return confirm('전체 회원에게 쿠폰을 발급하시겠습니까?\n이 작업은 되돌릴 수 없습니다.');
    }
    return true;
}
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
