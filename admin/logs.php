<?php
// ============================================================
//  관리자 - 보안 로그 조회
// ============================================================

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/security.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

Security::initSecureSession();
Security::setSecurityHeaders();
Security::requireAdmin();

$pdo = db();

$filterType = trim($_GET['type'] ?? '');
$filterIP   = trim($_GET['ip'] ?? '');
$page       = max(1, intval($_GET['page'] ?? 1));

$where  = "WHERE 1=1";
$params = [];
if ($filterType) { $where .= " AND type = ?"; $params[] = $filterType; }
if ($filterIP)   { $where .= " AND ip LIKE ?"; $params[] = "%$filterIP%"; }

$total = $pdo->prepare("SELECT COUNT(*) FROM security_logs $where");
$total->execute($params);
$total = (int)$total->fetchColumn();

$pageInfo = getPagination($total, $page, 50,
    '/admin/logs.php?type=' . urlencode($filterType) . '&ip=' . urlencode($filterIP));

$stmt = $pdo->prepare("SELECT * FROM security_logs $where ORDER BY id DESC LIMIT ? OFFSET ?");
$stmt->execute(array_merge($params, [$pageInfo['per_page'], $pageInfo['offset']]));
$logs = $stmt->fetchAll();

// 로그 타입 목록
$logTypes = $pdo->query("SELECT DISTINCT type FROM security_logs ORDER BY type")->fetchAll(PDO::FETCH_COLUMN);

$pageTitle = '보안 로그';
include __DIR__ . '/../includes/header.php';
?>

<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h5 class="fw-bold mb-0"><i class="fas fa-shield-alt text-danger me-2"></i>보안 로그</h5>
        <a href="/admin/dashboard.php" class="btn btn-outline-secondary btn-sm">
            <i class="fas fa-arrow-left me-1"></i>대시보드
        </a>
    </div>

    <!-- 필터 -->
    <form action="" method="GET" class="mb-3">
        <div class="d-flex gap-2 flex-wrap">
            <select name="type" class="form-select form-select-sm w-auto">
                <option value="">전체 유형</option>
                <?php foreach ($logTypes as $type): ?>
                <option value="<?= e($type) ?>" <?= $filterType === $type ? 'selected' : '' ?>><?= e($type) ?></option>
                <?php endforeach; ?>
            </select>
            <input type="text" class="form-control form-control-sm" name="ip" value="<?= e($filterIP) ?>" placeholder="IP 필터" style="max-width:150px;">
            <button class="btn btn-outline-danger btn-sm"><i class="fas fa-filter me-1"></i>필터</button>
            <a href="/admin/logs.php" class="btn btn-outline-secondary btn-sm">초기화</a>
        </div>
    </form>

    <div class="card shadow-sm">
        <div class="card-header">
            <small class="text-muted">총 <?= number_format($total) ?>건</small>
        </div>
        <div class="table-responsive">
            <table class="table table-sm table-hover mb-0">
                <thead class="table-dark">
                    <tr>
                        <th>#</th>
                        <th>유형</th>
                        <th>IP</th>
                        <th>상세</th>
                        <th>User-Agent</th>
                        <th>시간</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($logs as $log): ?>
                    <tr>
                        <td class="small text-muted"><?= $log['id'] ?></td>
                        <td>
                            <span class="badge <?= match($log['type']) {
                                'IP_BLOCKED','BRUTE_FORCE_ATTEMPT','BRUTE_FORCE_BLOCKED' => 'bg-danger',
                                'SQL_INJECTION_ATTEMPT','PATH_TRAVERSAL_ATTEMPT','PRIVILEGE_ESCALATION' => 'bg-warning text-dark',
                                'LOGIN_SUCCESS','REGISTER' => 'bg-success',
                                'LOGOUT' => 'bg-secondary',
                                'ACCOUNT_LOCKED' => 'bg-dark',
                                default => 'bg-info'
                            } ?>">
                                <?= e($log['type']) ?>
                            </span>
                        </td>
                        <td class="small font-monospace"><?= e($log['ip']) ?></td>
                        <td class="small"><?= e($log['detail']) ?></td>
                        <td class="small text-muted text-truncate" style="max-width:200px;" title="<?= e($log['user_agent'] ?? '') ?>">
                            <?= e(substr($log['user_agent'] ?? '', 0, 50)) ?>
                        </td>
                        <td class="small text-muted"><?= formatDate($log['created_at']) ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="mt-3"><?= renderPagination($pageInfo) ?></div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
