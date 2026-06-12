<?php
// ============================================================
//  관리자 대시보드 - 통계 및 모니터링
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

// 쿠폰 & 포인트 테이블 보장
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

// 통계 쿼리
$stats = [
    'total_users'    => $pdo->query("SELECT COUNT(*) FROM users WHERE is_active = 1")->fetchColumn(),
    'new_users_today'=> $pdo->query("SELECT COUNT(*) FROM users WHERE DATE(created_at) = CURDATE()")->fetchColumn(),
    'total_posts'    => $pdo->query("SELECT COUNT(*) FROM posts WHERE is_deleted = 0")->fetchColumn(),
    'total_products' => $pdo->query("SELECT COUNT(*) FROM products WHERE is_active = 1")->fetchColumn(),
    'blocked_ips'    => $pdo->query("SELECT COUNT(*) FROM ip_blocks WHERE blocked_until > NOW()")->fetchColumn(),
    'security_events'=> $pdo->query("SELECT COUNT(*) FROM security_logs WHERE DATE(created_at) = CURDATE()")->fetchColumn(),
    'failed_logins'  => $pdo->query("SELECT COUNT(*) FROM login_attempts WHERE success = 0 AND attempted_at > DATE_SUB(NOW(), INTERVAL 24 HOUR)")->fetchColumn(),
    'total_reviews'  => $pdo->query("SELECT COUNT(*) FROM reviews")->fetchColumn(),
    'avg_rating'     => $pdo->query("SELECT ROUND(AVG(rating),1) FROM reviews WHERE is_visible=1")->fetchColumn() ?: 0,
    'active_coupons' => (int)$pdo->query("SELECT COUNT(*) FROM coupons WHERE is_active=1 AND (valid_until IS NULL OR valid_until >= CURDATE())")->fetchColumn(),
    'today_earn_pts' => (int)$pdo->query("SELECT COALESCE(SUM(amount),0) FROM point_history WHERE type='earn' AND DATE(created_at)=CURDATE()")->fetchColumn(),
];

// 최근 보안 이벤트
$secLogs = $pdo->query(
    "SELECT * FROM security_logs ORDER BY id DESC LIMIT 15"
)->fetchAll();

// 차단된 IP 목록
$blockedIPs = $pdo->query(
    "SELECT * FROM ip_blocks WHERE blocked_until > NOW() ORDER BY created_at DESC LIMIT 20"
)->fetchAll();

// 최근 가입 사용자
$recentUsers = $pdo->query(
    "SELECT id, username, email, role, created_at FROM users ORDER BY id DESC LIMIT 5"
)->fetchAll();

// 서버 상태
$serverLoad = sys_getloadavg();
$memUsage   = memory_get_usage(true);
$diskFree   = disk_free_space('/');
$diskTotal  = disk_total_space('/');

$pageTitle = '관리자 대시보드';
include __DIR__ . '/../includes/header.php';
?>

<div class="container-fluid py-4">
    <!-- 관리자 헤더 -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h4 class="fw-bold mb-1"><i class="fas fa-tachometer-alt text-danger me-2"></i>관리자 대시보드</h4>
            <p class="text-muted small mb-0">미누 kit 밀키트몰 시스템 현황</p>
        </div>
        <div class="d-flex gap-2 flex-wrap">
            <a href="/admin/orders.php" class="btn btn-success btn-sm"><i class="fas fa-box me-1"></i>주문관리</a>
            <a href="/admin/users.php" class="btn btn-outline-primary btn-sm"><i class="fas fa-users me-1"></i>회원관리</a>
            <a href="/admin/posts.php" class="btn btn-outline-secondary btn-sm"><i class="fas fa-list me-1"></i>게시글관리</a>
            <a href="/admin/reviews.php" class="btn btn-outline-warning btn-sm"><i class="fas fa-star me-1"></i>리뷰관리</a>
            <a href="/admin/coupons.php" class="btn btn-outline-info btn-sm"><i class="fas fa-ticket-alt me-1"></i>쿠폰관리</a>
            <a href="/admin/logs.php" class="btn btn-outline-danger btn-sm"><i class="fas fa-shield-alt me-1"></i>보안로그</a>
        </div>
    </div>

    <!-- 주요 통계 카드 -->
    <div class="row g-3 mb-4">
        <div class="col-6 col-md-3">
            <div class="stat-card card shadow-sm border-start border-primary border-4">
                <div class="card-body">
                    <div class="d-flex justify-content-between">
                        <div>
                            <p class="text-muted small mb-1">전체 회원</p>
                            <h4 class="fw-bold text-primary"><?= number_format($stats['total_users']) ?></h4>
                            <small class="text-success">오늘 +<?= $stats['new_users_today'] ?></small>
                        </div>
                        <i class="fas fa-users fa-2x text-primary opacity-50"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="stat-card card shadow-sm border-start border-success border-4">
                <div class="card-body">
                    <div class="d-flex justify-content-between">
                        <div>
                            <p class="text-muted small mb-1">게시글</p>
                            <h4 class="fw-bold text-success"><?= number_format($stats['total_posts']) ?></h4>
                        </div>
                        <i class="fas fa-file-alt fa-2x text-success opacity-50"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="stat-card card shadow-sm border-start border-danger border-4">
                <div class="card-body">
                    <div class="d-flex justify-content-between">
                        <div>
                            <p class="text-muted small mb-1">차단된 IP</p>
                            <h4 class="fw-bold text-danger"><?= number_format($stats['blocked_ips']) ?></h4>
                            <small class="text-muted">24h 로그인 실패: <?= $stats['failed_logins'] ?></small>
                        </div>
                        <i class="fas fa-ban fa-2x text-danger opacity-50"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="stat-card card shadow-sm border-start border-warning border-4">
                <div class="card-body">
                    <div class="d-flex justify-content-between">
                        <div>
                            <p class="text-muted small mb-1">오늘 보안 이벤트</p>
                            <h4 class="fw-bold text-warning"><?= number_format($stats['security_events']) ?></h4>
                        </div>
                        <i class="fas fa-shield-alt fa-2x text-warning opacity-50"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="stat-card card shadow-sm border-start border-info border-4">
                <div class="card-body">
                    <div class="d-flex justify-content-between">
                        <div>
                            <p class="text-muted small mb-1">총 리뷰 수</p>
                            <h4 class="fw-bold text-info"><?= number_format($stats['total_reviews']) ?></h4>
                            <small class="text-warning">
                                <i class="fas fa-star"></i>
                                평균 <?= $stats['avg_rating'] ?>점
                            </small>
                        </div>
                        <a href="/admin/reviews.php" class="text-decoration-none">
                            <i class="fas fa-star fa-2x text-warning opacity-50"></i>
                        </a>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="stat-card card shadow-sm border-start border-warning border-4">
                <div class="card-body">
                    <div class="d-flex justify-content-between">
                        <div>
                            <p class="text-muted small mb-1">활성 쿠폰 수</p>
                            <h4 class="fw-bold text-warning"><?= number_format($stats['active_coupons']) ?></h4>
                        </div>
                        <a href="/admin/coupons.php" class="text-decoration-none">
                            <i class="fas fa-ticket-alt fa-2x text-warning opacity-50"></i>
                        </a>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="stat-card card shadow-sm border-start border-success border-4">
                <div class="card-body">
                    <div class="d-flex justify-content-between">
                        <div>
                            <p class="text-muted small mb-1">오늘 적립 포인트</p>
                            <h4 class="fw-bold text-success"><?= number_format($stats['today_earn_pts']) ?>P</h4>
                        </div>
                        <a href="/admin/coupons.php" class="text-decoration-none">
                            <i class="fas fa-coins fa-2x text-success opacity-50"></i>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-3">
        <!-- 서버 상태 (Prometheus 연동 포인트) -->
        <div class="col-lg-4">
            <div class="card shadow-sm h-100">
                <div class="card-header">
                    <h6 class="fw-bold mb-0"><i class="fas fa-server text-warning me-2"></i>서버 상태</h6>
                </div>
                <div class="card-body">
                    <div class="mb-3">
                        <div class="d-flex justify-content-between small mb-1">
                            <span>메모리 사용량</span>
                            <span><?= round($memUsage / 1024 / 1024, 1) ?> MB</span>
                        </div>
                        <div class="progress" style="height:6px;">
                            <div class="progress-bar bg-info" style="width:<?= min(100, round($memUsage / (128*1024*1024) * 100)) ?>%"></div>
                        </div>
                    </div>
                    <div class="mb-3">
                        <div class="d-flex justify-content-between small mb-1">
                            <span>디스크 사용량</span>
                            <span><?= round(($diskTotal - $diskFree) / $diskTotal * 100) ?>%</span>
                        </div>
                        <div class="progress" style="height:6px;">
                            <div class="progress-bar bg-success" style="width:<?= round(($diskTotal - $diskFree) / $diskTotal * 100) ?>%"></div>
                        </div>
                    </div>
                    <hr class="my-2">
                    <p class="small text-muted mb-1"><i class="fas fa-clock me-1"></i><?= date('Y-m-d H:i:s') ?></p>
                    <p class="small text-muted mb-0"><i class="fas fa-server me-1"></i>PHP <?= phpversion() ?></p>

                    <div class="mt-3 d-grid gap-1">
                        <a href="/metrics.php" target="_blank" class="btn btn-outline-warning btn-sm">
                            <i class="fas fa-chart-line me-1"></i>Prometheus Metrics
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <!-- 최근 보안 이벤트 -->
        <div class="col-lg-8">
            <div class="card shadow-sm h-100">
                <div class="card-header d-flex justify-content-between">
                    <h6 class="fw-bold mb-0"><i class="fas fa-shield-alt text-danger me-2"></i>최근 보안 이벤트</h6>
                    <a href="/admin/logs.php" class="btn btn-outline-secondary btn-sm">전체 보기</a>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-sm table-hover mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>유형</th>
                                    <th>IP</th>
                                    <th>상세</th>
                                    <th>시간</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($secLogs as $log): ?>
                                <tr>
                                    <td>
                                        <span class="badge <?= match($log['type']) {
                                            'IP_BLOCKED','BRUTE_FORCE_ATTEMPT' => 'bg-danger',
                                            'SQL_INJECTION_ATTEMPT','PATH_TRAVERSAL_ATTEMPT' => 'bg-warning text-dark',
                                            'LOGIN_SUCCESS' => 'bg-success',
                                            default => 'bg-secondary'
                                        } ?>">
                                            <?= e($log['type']) ?>
                                        </span>
                                    </td>
                                    <td class="small"><?= e($log['ip']) ?></td>
                                    <td class="small text-truncate" style="max-width:200px;"><?= e($log['detail']) ?></td>
                                    <td class="small text-muted"><?= timeAgo($log['created_at']) ?></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- 차단된 IP 목록 -->
        <div class="col-lg-6">
            <div class="card shadow-sm">
                <div class="card-header">
                    <h6 class="fw-bold mb-0"><i class="fas fa-ban text-danger me-2"></i>차단된 IP 목록</h6>
                </div>
                <div class="card-body p-0">
                    <table class="table table-sm mb-0">
                        <thead class="table-light">
                            <tr><th>IP</th><th>이유</th><th>해제 시간</th><th>관리</th></tr>
                        </thead>
                        <tbody>
                            <?php if (empty($blockedIPs)): ?>
                            <tr><td colspan="4" class="text-center text-muted py-3">차단된 IP 없음</td></tr>
                            <?php else: ?>
                            <?php foreach ($blockedIPs as $block): ?>
                            <tr>
                                <td class="small fw-mono"><?= e($block['ip']) ?></td>
                                <td><span class="badge bg-danger"><?= e($block['reason']) ?></span></td>
                                <td class="small"><?= formatDate($block['blocked_until']) ?></td>
                                <td>
                                    <form action="/admin/unblock-ip.php" method="POST" class="d-inline">
                                        <?= Security::csrfField() ?>
                                        <input type="hidden" name="ip" value="<?= e($block['ip']) ?>">
                                        <button class="btn btn-outline-success btn-sm">해제</button>
                                    </form>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- 최근 가입 사용자 -->
        <div class="col-lg-6">
            <div class="card shadow-sm">
                <div class="card-header d-flex justify-content-between">
                    <h6 class="fw-bold mb-0"><i class="fas fa-user-plus text-success me-2"></i>최근 가입 사용자</h6>
                    <a href="/admin/users.php" class="btn btn-outline-secondary btn-sm">전체 보기</a>
                </div>
                <div class="card-body p-0">
                    <table class="table table-sm mb-0">
                        <thead class="table-light">
                            <tr><th>아이디</th><th>이메일</th><th>권한</th><th>가입일</th></tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recentUsers as $u): ?>
                            <tr>
                                <td><?= e($u['username']) ?></td>
                                <td class="small"><?= e($u['email']) ?></td>
                                <td>
                                    <span class="badge <?= str_contains($u['role'], 'admin') ? 'bg-danger' : 'bg-secondary' ?>">
                                        <?= e($u['role']) ?>
                                    </span>
                                </td>
                                <td class="small text-muted"><?= timeAgo($u['created_at']) ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- 자동 새로고침 (30초) -->
<script>
setTimeout(() => location.reload(), 30000);
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
