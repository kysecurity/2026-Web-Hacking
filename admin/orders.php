<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/security.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

Security::initSecureSession();
Security::setSecurityHeaders();
Security::requireAdmin();

$pdo = db();

// paid_at, admin_memo 컬럼 자동 추가 (최초 1회)
try { $pdo->exec("ALTER TABLE orders ADD COLUMN paid_at DATETIME NULL"); } catch(Exception $e){}
try { $pdo->exec("ALTER TABLE orders ADD COLUMN admin_memo TEXT NULL"); } catch(Exception $e){}
try { $pdo->exec("ALTER TABLE orders ADD COLUMN confirmed_by VARCHAR(50) NULL"); } catch(Exception $e){}

// 24시간 미입금 주문 자동 취소
cancelExpiredOrders();

$adminUser = $_SESSION['username'] ?? 'admin';

// ── POST 처리 ─────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    Security::validateCsrfToken($_POST['csrf_token'] ?? '');
    $orderId = intval($_POST['order_id'] ?? 0);
    $action  = $_POST['action'] ?? 'update_status';

    if ($orderId > 0) {

        // ── 입금 확정 ─────────────────────────────────────────
        if ($action === 'confirm_payment') {
            $memo = trim($_POST['admin_memo'] ?? '');

            // 현재 pending 상태인지 재확인 (이중 확정 방지)
            $chk = $pdo->prepare("SELECT status FROM orders WHERE id=? LIMIT 1");
            $chk->execute([$orderId]);
            $cur = $chk->fetchColumn();

            if ($cur === 'pending') {
                $pdo->prepare(
                    "UPDATE orders
                     SET status='paid', paid_at=NOW(), admin_memo=?, confirmed_by=?
                     WHERE id=? AND status='pending'"
                )->execute([$memo ?: null, $adminUser, $orderId]);

                $_SESSION['flash_message'] = "주문 #{$orderId} 입금이 확정되었습니다.";
                $_SESSION['flash_type']    = 'success';
            } else {
                $_SESSION['flash_message'] = "주문 #{$orderId}은 이미 처리된 주문입니다. (현재 상태: {$cur})";
                $_SESSION['flash_type']    = 'warning';
            }

        // ── 일반 상태 변경 ────────────────────────────────────
        } elseif ($action === 'update_status') {
            $newStatus = $_POST['status'] ?? '';
            $allowed   = ['pending','paid','shipping','delivered','cancelled'];
            if (in_array($newStatus, $allowed)) {
                $pdo->prepare("UPDATE orders SET status=? WHERE id=?")->execute([$newStatus, $orderId]);
                $_SESSION['flash_message'] = "주문 #{$orderId} 상태가 변경되었습니다.";
                $_SESSION['flash_type']    = 'success';
            }
        }
    }

    $qs = http_build_query(array_intersect_key($_GET, array_flip(['status','q'])));
    header('Location: /admin/orders.php' . ($qs ? '?' . $qs : ''));
    exit;
}

// ── 필터 ──────────────────────────────────────────────────────
$statusFilter = $_GET['status'] ?? '';
$search       = trim($_GET['q'] ?? '');
$validStatus  = ['pending','paid','shipping','delivered','cancelled'];
if (!in_array($statusFilter, $validStatus)) $statusFilter = '';

$where  = '1=1';
$params = [];
if ($statusFilter) { $where .= ' AND o.status = ?';          $params[] = $statusFilter; }
if ($search)       { $where .= ' AND (u.username LIKE ? OR u.phone LIKE ? OR o.id = ?)';
                     $params[] = "%$search%"; $params[] = "%$search%"; $params[] = intval($search); }

// ── 주문 목록 ─────────────────────────────────────────────────
$stmt = $pdo->prepare(
    "SELECT o.id, o.total_amount, o.status, o.address, o.payment_method,
            o.created_at, o.paid_at, o.admin_memo, o.confirmed_by,
            u.id AS user_id, u.username, u.email, u.phone
     FROM orders o
     JOIN users u ON u.id = o.user_id
     WHERE $where
     ORDER BY
         CASE o.status WHEN 'pending' THEN 0 ELSE 1 END,
         o.id DESC
     LIMIT 300"
);
$stmt->execute($params);
$orders = $stmt->fetchAll();

// 주문별 상품
$orderIds = array_column($orders, 'id');
$itemsMap = [];
if ($orderIds) {
    $inSql = implode(',', array_map('intval', $orderIds));
    $rows  = $pdo->query(
        "SELECT oi.order_id, p.name, oi.quantity, oi.price
         FROM order_items oi JOIN products p ON p.id = oi.product_id
         WHERE oi.order_id IN ($inSql)"
    )->fetchAll();
    foreach ($rows as $r) $itemsMap[$r['order_id']][] = $r;
}

// 통계
$totalOrders   = $pdo->query("SELECT COUNT(*) FROM orders")->fetchColumn();
$pendingOrders = $pdo->query("SELECT COUNT(*) FROM orders WHERE status='pending'")->fetchColumn();
$todayOrders   = $pdo->query("SELECT COUNT(*) FROM orders WHERE DATE(created_at)=CURDATE()")->fetchColumn();
$todayAmount   = $pdo->query("SELECT IFNULL(SUM(total_amount),0) FROM orders WHERE DATE(created_at)=CURDATE() AND status!='cancelled'")->fetchColumn();
$todayConfirmed = $pdo->query("SELECT COUNT(*) FROM orders WHERE DATE(paid_at)=CURDATE() AND status='paid'")->fetchColumn();

$statusLabel = [
    'pending'   => ['입금대기', 'warning'],
    'paid'      => ['결제완료', 'success'],
    'shipping'  => ['배송중',   'primary'],
    'delivered' => ['배송완료', 'dark'],
    'cancelled' => ['취소',     'danger'],
];

$flash = getFlashMessage();

$pageTitle = '주문 관리';
include __DIR__ . '/../includes/header.php';
?>

<style>
/* 입금 확정 버튼 강조 */
.confirm-card { border-left: 4px solid #ffc107 !important; }
.btn-confirm-pay {
    background: linear-gradient(135deg, #198754, #157347);
    color: #fff;
    border: none;
    font-weight: 700;
    letter-spacing: 0.5px;
    transition: all .2s;
}
.btn-confirm-pay:hover { background: linear-gradient(135deg, #157347, #0f5132); color:#fff; transform:translateY(-1px); box-shadow:0 4px 12px rgba(25,135,84,.35); }
.btn-confirm-pay:active { transform:translateY(0); }

.countdown-badge {
    font-family: 'Courier New', monospace;
    font-size: 0.85rem;
    font-weight: 700;
    padding: 4px 10px;
    border-radius: 6px;
    letter-spacing: 1px;
}
.countdown-ok   { background:#fff3cd; color:#856404; border:1px solid #ffc107; }
.countdown-warn { background:#f8d7da; color:#842029; border:1px solid #f5c2c7; animation: pulse-red .8s infinite; }
@keyframes pulse-red { 0%,100%{opacity:1;} 50%{opacity:.6;} }

.confirm-memo { font-size:.82rem; border-radius:6px; resize:none; }
.paid-badge   { background:#d1e7dd; color:#0a3622; border:1px solid #a3cfbb; border-radius:20px; padding:3px 12px; font-size:.8rem; font-weight:600; }

.order-card-pending { box-shadow: 0 0 0 2px #ffc10766; }
</style>

<div class="container-fluid py-4" style="max-width:1400px;">

    <!-- 플래시 메시지 -->
    <?php if ($flash['message']): ?>
    <div class="alert alert-<?= $flash['type'] === 'success' ? 'success' : ($flash['type'] === 'warning' ? 'warning' : 'danger') ?> alert-dismissible fade show mb-4" role="alert">
        <i class="fas fa-<?= $flash['type'] === 'success' ? 'check-circle' : 'exclamation-triangle' ?> me-2"></i>
        <?= e($flash['message']) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    <?php endif; ?>

    <!-- 헤더 -->
    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
        <div>
            <h4 class="fw-bold mb-1"><i class="fas fa-box text-success me-2"></i>주문 관리</h4>
            <p class="text-muted small mb-0">고객 주문 내역 · 입금 확정 · 배송 처리</p>
        </div>
        <a href="/admin/dashboard.php" class="btn btn-outline-secondary btn-sm">
            <i class="fas fa-tachometer-alt me-1"></i>대시보드
        </a>
    </div>

    <!-- 통계 카드 -->
    <div class="row g-3 mb-4">
        <div class="col-6 col-md-3">
            <div class="card border-0 shadow-sm border-start border-success border-4">
                <div class="card-body py-3">
                    <p class="text-muted small mb-1">전체 주문</p>
                    <h4 class="fw-bold text-success mb-0"><?= number_format($totalOrders) ?>건</h4>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card border-0 shadow-sm border-start border-warning border-4">
                <div class="card-body py-3">
                    <p class="text-muted small mb-1">입금 대기</p>
                    <h4 class="fw-bold text-warning mb-0"><?= number_format($pendingOrders) ?>건</h4>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card border-0 shadow-sm border-start border-primary border-4">
                <div class="card-body py-3">
                    <p class="text-muted small mb-1">오늘 주문</p>
                    <h4 class="fw-bold text-primary mb-0"><?= number_format($todayOrders) ?>건</h4>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card border-0 shadow-sm border-start border-danger border-4">
                <div class="card-body py-3">
                    <p class="text-muted small mb-1">오늘 확정 매출</p>
                    <h4 class="fw-bold text-danger mb-0"><?= number_format($todayAmount) ?>원</h4>
                </div>
            </div>
        </div>
    </div>

    <!-- 검색/필터 -->
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body py-3">
            <form method="get" class="d-flex flex-wrap gap-2 align-items-center">
                <input type="text" name="q" class="form-control" style="max-width:220px;"
                       placeholder="주문번호 / 아이디 / 전화번호" value="<?= e($search) ?>">
                <select name="status" class="form-select" style="max-width:140px;" onchange="this.form.submit()">
                    <option value="">전체 상태</option>
                    <?php foreach ($statusLabel as $key => [$label, $color]): ?>
                    <option value="<?= $key ?>" <?= $statusFilter === $key ? 'selected' : '' ?>><?= $label ?></option>
                    <?php endforeach; ?>
                </select>
                <button class="btn btn-success px-4"><i class="fas fa-search me-1"></i>검색</button>
                <a href="/admin/orders.php" class="btn btn-outline-secondary">초기화</a>
                <?php if ($pendingOrders > 0 && !$statusFilter): ?>
                <a href="?status=pending" class="btn btn-warning ms-auto">
                    <i class="fas fa-clock me-1"></i>입금대기만 보기 <span class="badge bg-dark ms-1"><?= $pendingOrders ?></span>
                </a>
                <?php endif; ?>
            </form>
        </div>
    </div>

    <!-- 주문 목록 -->
    <?php if (empty($orders)): ?>
    <div class="text-center py-5 text-muted">
        <i class="fas fa-inbox fa-3x mb-3 d-block"></i>
        주문이 없습니다.
    </div>
    <?php else: ?>
    <div class="d-flex flex-column gap-3" id="order-list">
    <?php foreach ($orders as $order):
        $isPending   = ($order['status'] === 'pending');
        $deadline    = strtotime($order['created_at']) + 86400;
        $secsLeft    = max(0, $deadline - time());
        $isUrgent    = ($secsLeft < 3600 && $isPending);
        [$label, $color] = $statusLabel[$order['status']] ?? ['알수없음','secondary'];
    ?>
    <div class="card border-0 shadow-sm <?= $isPending ? 'order-card-pending' : '' ?>"
         id="order-<?= $order['id'] ?>">

        <!-- ── 카드 헤더 ───────────────────────────────────── -->
        <div class="card-header d-flex justify-content-between align-items-center py-3 border-bottom
                    <?= $isPending ? 'bg-warning bg-opacity-10' : 'bg-white' ?>">
            <div class="d-flex align-items-center gap-3 flex-wrap">
                <span class="fw-bold fs-6">
                    주문 #<?= str_pad($order['id'], 6, '0', STR_PAD_LEFT) ?>
                </span>
                <span class="text-muted small">
                    <?= date('Y.m.d H:i', strtotime($order['created_at'])) ?>
                </span>
                <?php if ($isPending): ?>
                <span class="countdown-badge <?= $isUrgent ? 'countdown-warn' : 'countdown-ok' ?>"
                      data-deadline="<?= $deadline ?>"
                      title="입금 마감까지 남은 시간">
                    ⏱ <span class="cd-time">--:--:--</span>
                </span>
                <?php elseif ($order['status'] === 'paid' && $order['paid_at']): ?>
                <span class="paid-badge">
                    <i class="fas fa-check-circle text-success me-1"></i>
                    <?= date('m.d H:i', strtotime($order['paid_at'])) ?> 확정
                    <?php if ($order['confirmed_by']): ?>
                    · <?= e($order['confirmed_by']) ?>
                    <?php endif; ?>
                </span>
                <?php endif; ?>
            </div>
            <div class="d-flex align-items-center gap-2 flex-wrap">
                <span class="badge bg-<?= $color ?> px-3 py-2"><?= $label ?></span>

                <!-- 상태 변경 드롭다운 (입금대기 제외한 일반 변경) -->
                <form method="post" class="d-flex gap-1 align-items-center">
                    <?= Security::csrfField() ?>
                    <input type="hidden" name="action"   value="update_status">
                    <input type="hidden" name="order_id" value="<?= $order['id'] ?>">
                    <select name="status" class="form-select form-select-sm" style="width:115px;">
                        <?php foreach ($statusLabel as $key => [$lbl, $_]): ?>
                        <option value="<?= $key ?>" <?= $order['status'] === $key ? 'selected' : '' ?>><?= $lbl ?></option>
                        <?php endforeach; ?>
                    </select>
                    <button class="btn btn-sm btn-outline-secondary" title="상태 변경">변경</button>
                </form>
            </div>
        </div>

        <div class="card-body <?= $isPending ? 'pb-2' : '' ?>">
            <div class="row g-4">

                <!-- 고객 정보 -->
                <div class="col-md-4">
                    <h6 class="text-muted small fw-bold text-uppercase mb-2">
                        <i class="fas fa-user me-1 text-success"></i>고객 정보
                    </h6>
                    <table class="table table-sm table-borderless mb-0 small">
                        <tr>
                            <td class="text-muted" style="width:70px;">아이디</td>
                            <td class="fw-semibold"><?= e($order['username']) ?></td>
                        </tr>
                        <tr>
                            <td class="text-muted">이메일</td>
                            <td><?= e($order['email']) ?></td>
                        </tr>
                        <tr>
                            <td class="text-muted">연락처</td>
                            <td><?= e($order['phone'] ?: '미등록') ?></td>
                        </tr>
                    </table>
                </div>

                <!-- 배송지 -->
                <div class="col-md-4">
                    <h6 class="text-muted small fw-bold text-uppercase mb-2">
                        <i class="fas fa-map-marker-alt me-1 text-danger"></i>배송지
                    </h6>
                    <p class="small mb-0"><?= e($order['address'] ?: '주소 정보 없음') ?></p>

                    <?php if ($order['admin_memo']): ?>
                    <div class="mt-2 p-2 bg-light rounded small text-muted">
                        <i class="fas fa-sticky-note me-1"></i><?= e($order['admin_memo']) ?>
                    </div>
                    <?php endif; ?>
                </div>

                <!-- 주문 상품 -->
                <div class="col-md-4">
                    <h6 class="text-muted small fw-bold text-uppercase mb-2">
                        <i class="fas fa-shopping-bag me-1 text-primary"></i>주문 상품
                    </h6>
                    <?php if (!empty($itemsMap[$order['id']])): ?>
                    <ul class="list-unstyled small mb-0">
                        <?php foreach ($itemsMap[$order['id']] as $item): ?>
                        <li class="d-flex justify-content-between border-bottom pb-1 mb-1">
                            <span><?= e($item['name']) ?> × <?= $item['quantity'] ?></span>
                            <span class="text-muted"><?= number_format($item['price'] * $item['quantity']) ?>원</span>
                        </li>
                        <?php endforeach; ?>
                    </ul>
                    <?php else: ?>
                    <p class="small text-muted mb-0">상품 정보 없음</p>
                    <?php endif; ?>
                    <div class="d-flex justify-content-between mt-2 pt-1 border-top">
                        <span class="small text-muted"><?= e($order['payment_method'] ?: '무통장입금') ?></span>
                        <strong class="text-success"><?= number_format($order['total_amount']) ?>원</strong>
                    </div>
                </div>
            </div>

            <?php if ($isPending): ?>
            <!-- ── 입금 확정 영역 ─────────────────────────────── -->
            <div class="mt-4 pt-3 border-top">
                <form method="post" id="confirm-form-<?= $order['id'] ?>"
                      onsubmit="return confirmPayment(<?= $order['id'] ?>, <?= $order['total_amount'] ?>)">
                    <?= Security::csrfField() ?>
                    <input type="hidden" name="action"   value="confirm_payment">
                    <input type="hidden" name="order_id" value="<?= $order['id'] ?>">

                    <div class="d-flex flex-wrap align-items-end gap-3">
                        <!-- 메모 입력 -->
                        <div class="flex-grow-1" style="min-width:220px;max-width:460px;">
                            <label class="form-label small text-muted mb-1">
                                <i class="fas fa-sticky-note me-1"></i>입금 메모 <span class="text-muted fw-normal">(선택)</span>
                            </label>
                            <textarea name="admin_memo" rows="2" class="form-control confirm-memo"
                                placeholder="예: 농협 12:34 입금 확인, 010-xxxx와 동일인 등"></textarea>
                        </div>

                        <!-- 확정 버튼 -->
                        <div class="text-center">
                            <div class="small text-muted mb-1">결제 금액</div>
                            <div class="fw-bold fs-5 text-success mb-2"><?= number_format($order['total_amount']) ?>원</div>
                            <button type="submit" class="btn btn-confirm-pay btn-lg px-4">
                                <i class="fas fa-check-circle me-2"></i>입금 확정
                            </button>
                        </div>
                    </div>
                </form>
            </div>
            <?php endif; ?>

        </div>
    </div>
    <?php endforeach; ?>
    </div>
    <?php endif; ?>

</div>

<script>
// ── 입금 확정 확인 팝업 ─────────────────────────────────────
function confirmPayment(orderId, amount) {
    var amtStr = Number(amount).toLocaleString('ko-KR');
    return confirm(
        '주문 #' + String(orderId).padStart(6, '0') + '\n\n' +
        '결제 금액: ' + amtStr + '원\n\n' +
        '입금을 확정하시겠습니까?\n(확정 후 취소하려면 상태 변경을 사용하세요.)'
    );
}

// ── 카운트다운 타이머 ────────────────────────────────────────
(function() {
    function updateAll() {
        document.querySelectorAll('.countdown-badge[data-deadline]').forEach(function(el) {
            var deadline = parseInt(el.getAttribute('data-deadline'), 10);
            var now      = Math.floor(Date.now() / 1000);
            var left     = Math.max(0, deadline - now);

            var h = Math.floor(left / 3600);
            var m = Math.floor((left % 3600) / 60);
            var s = left % 60;
            var text = String(h).padStart(2,'0') + ':' + String(m).padStart(2,'0') + ':' + String(s).padStart(2,'0');
            el.querySelector('.cd-time').textContent = text;

            if (left < 3600) {
                el.classList.remove('countdown-ok');
                el.classList.add('countdown-warn');
            }
            if (left === 0) {
                el.closest('.card').style.opacity = '0.5';
                setTimeout(function(){ location.reload(); }, 3000);
            }
        });
    }
    updateAll();
    setInterval(updateAll, 1000);
})();
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
