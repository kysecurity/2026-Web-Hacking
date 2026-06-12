<?php
// ============================================================
//  관리자 - 회원 관리 (권한 관리 포함)
// ============================================================

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/security.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

Security::initSecureSession();
Security::setSecurityHeaders();
Security::requireAdmin();

$pdo = db();
$errors = [];
$success = '';

// 권한 변경 처리 (권한 상승 공격 방어)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if (!Security::validateCSRFToken($_POST['csrf_token'] ?? '')) {
        $errors[] = '보안 토큰이 유효하지 않습니다.';
    } else {
        $targetId = intval($_POST['user_id'] ?? 0);
        $action   = $_POST['action'];

        // 자기 자신에 대한 작업 방지
        if ($targetId === intval($_SESSION['user_id'])) {
            $errors[] = '자기 자신의 권한은 변경할 수 없습니다.';
        } else {
            switch ($action) {
                case 'set_sub_admin':
                    // master_admin만 sub_admin 설정 가능
                    if ($_SESSION['user_role'] !== 'master_admin') {
                        $errors[] = '최고 관리자만 관리자 권한을 부여할 수 있습니다.';
                    } else {
                        $pdo->prepare("UPDATE users SET role = 'sub_admin' WHERE id = ? AND role = 'user'")->execute([$targetId]);
                        Security::logSecurity('ROLE_CHANGE', Security::getClientIP(), "target_id=$targetId, new_role=sub_admin");
                        $success = '관리자 권한이 부여되었습니다.';
                    }
                    break;
                case 'set_user':
                    if ($_SESSION['user_role'] !== 'master_admin') {
                        $errors[] = '최고 관리자만 권한을 변경할 수 있습니다.';
                    } else {
                        $pdo->prepare("UPDATE users SET role = 'user' WHERE id = ? AND role != 'master_admin'")->execute([$targetId]);
                        Security::logSecurity('ROLE_CHANGE', Security::getClientIP(), "target_id=$targetId, new_role=user");
                        $success = '권한이 일반 사용자로 변경되었습니다.';
                    }
                    break;
                case 'deactivate':
                    $pdo->prepare("UPDATE users SET is_active = 0 WHERE id = ? AND role != 'master_admin'")->execute([$targetId]);
                    Security::logSecurity('USER_DEACTIVATE', Security::getClientIP(), "target_id=$targetId");
                    $success = '계정이 비활성화되었습니다.';
                    break;
                case 'activate':
                    $pdo->prepare("UPDATE users SET is_active = 1 WHERE id = ?")->execute([$targetId]);
                    Security::logSecurity('USER_ACTIVATE', Security::getClientIP(), "target_id=$targetId");
                    $success = '계정이 활성화되었습니다.';
                    break;
            }
        }
    }
}

// 사용자 목록
$search = trim($_GET['search'] ?? '');
$page   = max(1, intval($_GET['page'] ?? 1));
$where  = "WHERE 1=1";
$params = [];

if ($search) {
    $where .= " AND (username LIKE ? OR email LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

$total = $pdo->prepare("SELECT COUNT(*) FROM users $where");
$total->execute($params);
$total = (int)$total->fetchColumn();

$pageInfo = getPagination($total, $page, 20, '/admin/users.php?search=' . urlencode($search));
$stmt = $pdo->prepare("SELECT * FROM users $where ORDER BY id DESC LIMIT ? OFFSET ?");
$stmt->execute(array_merge($params, [$pageInfo['per_page'], $pageInfo['offset']]));
$users = $stmt->fetchAll();

$pageTitle = '회원 관리';
include __DIR__ . '/../includes/header.php';
?>

<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h5 class="fw-bold mb-0"><i class="fas fa-users text-primary me-2"></i>회원 관리</h5>
        <a href="/admin/dashboard.php" class="btn btn-outline-secondary btn-sm">
            <i class="fas fa-arrow-left me-1"></i>대시보드
        </a>
    </div>

    <?php if ($errors): ?>
    <div class="alert alert-danger"><?= e(implode('<br>', $errors)) ?></div>
    <?php endif; ?>
    <?php if ($success): ?>
    <div class="alert alert-success"><?= e($success) ?></div>
    <?php endif; ?>

    <!-- 검색 -->
    <form action="" method="GET" class="mb-3">
        <div class="input-group" style="max-width:300px;">
            <input type="text" class="form-control" name="search" value="<?= e($search) ?>" placeholder="아이디 또는 이메일 검색">
            <button class="btn btn-outline-success" type="submit"><i class="fas fa-search"></i></button>
        </div>
    </form>

    <div class="card shadow-sm">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead class="table-dark">
                    <tr>
                        <th>#</th>
                        <th>아이디</th>
                        <th>이메일</th>
                        <th>권한</th>
                        <th>상태</th>
                        <th>가입일</th>
                        <th>마지막 로그인</th>
                        <th>관리</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($users as $u): ?>
                    <tr class="<?= !$u['is_active'] ? 'table-secondary' : '' ?>">
                        <td class="small text-muted"><?= $u['id'] ?></td>
                        <td>
                            <?= e($u['username']) ?>
                            <?php if ($u['id'] == $_SESSION['user_id']): ?>
                            <span class="badge bg-info ms-1">나</span>
                            <?php endif; ?>
                        </td>
                        <td class="small"><?= e($u['email']) ?></td>
                        <td>
                            <span class="badge <?= match($u['role']) {
                                'master_admin' => 'bg-danger',
                                'sub_admin'    => 'bg-warning text-dark',
                                default        => 'bg-secondary'
                            } ?>">
                                <?= e($u['role']) ?>
                            </span>
                        </td>
                        <td>
                            <span class="badge <?= $u['is_active'] ? 'bg-success' : 'bg-danger' ?>">
                                <?= $u['is_active'] ? '활성' : '비활성' ?>
                            </span>
                        </td>
                        <td class="small"><?= formatDate($u['created_at'], 'Y.m.d') ?></td>
                        <td class="small"><?= $u['last_login_at'] ? timeAgo($u['last_login_at']) : '없음' ?></td>
                        <td>
                            <?php if ($u['id'] != $_SESSION['user_id'] && $u['role'] !== 'master_admin'): ?>
                            <div class="btn-group btn-group-sm">
                                <?php if ($_SESSION['user_role'] === 'master_admin'): ?>
                                <?php if ($u['role'] === 'user'): ?>
                                <form method="POST" class="d-inline">
                                    <?= Security::csrfField() ?>
                                    <input type="hidden" name="user_id" value="<?= $u['id'] ?>">
                                    <input type="hidden" name="action" value="set_sub_admin">
                                    <button class="btn btn-warning btn-sm" onclick="return confirm('관리자 권한을 부여합니까?')">권한상승</button>
                                </form>
                                <?php else: ?>
                                <form method="POST" class="d-inline">
                                    <?= Security::csrfField() ?>
                                    <input type="hidden" name="user_id" value="<?= $u['id'] ?>">
                                    <input type="hidden" name="action" value="set_user">
                                    <button class="btn btn-secondary btn-sm">권한해제</button>
                                </form>
                                <?php endif; ?>
                                <?php endif; ?>
                                <form method="POST" class="d-inline">
                                    <?= Security::csrfField() ?>
                                    <input type="hidden" name="user_id" value="<?= $u['id'] ?>">
                                    <input type="hidden" name="action" value="<?= $u['is_active'] ? 'deactivate' : 'activate' ?>">
                                    <button class="btn <?= $u['is_active'] ? 'btn-danger' : 'btn-success' ?> btn-sm">
                                        <?= $u['is_active'] ? '비활성' : '활성화' ?>
                                    </button>
                                </form>
                            </div>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="mt-3"><?= renderPagination($pageInfo) ?></div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
