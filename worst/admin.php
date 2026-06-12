<?php
require_once __DIR__ . '/gate.php';
worst_gate_check();
require_once __DIR__ . '/db.php';
session_name('worst_session');
session_start();

// ── 관리자 세션 인증 ──
if (empty($_SESSION['worst_admin'])) {
    header('Location: /worst/admin_login.php'); exit;
}
$adminUser = $_SESSION['worst_admin_user'] ?? 'm1nukit_master';
$pdo = worst_db();

// ── DB 컬럼 자동 추가 ──
try { $pdo->exec("CREATE TABLE IF NOT EXISTS worst_orders (id INT AUTO_INCREMENT PRIMARY KEY, username VARCHAR(50) NOT NULL, total BIGINT NOT NULL, status VARCHAR(30) DEFAULT 'awaiting_btc', name VARCHAR(100), phone VARCHAR(30), address TEXT, memo TEXT, btc_address VARCHAR(120), btc_amount DECIMAL(16,8), btc_txid VARCHAR(200), payment_deadline DATETIME, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP)"); } catch(Exception $e){}
try { $pdo->exec("CREATE TABLE IF NOT EXISTS worst_order_items (id INT AUTO_INCREMENT PRIMARY KEY, order_id INT NOT NULL, product_name VARCHAR(200), price BIGINT NOT NULL, qty INT NOT NULL)"); } catch(Exception $e){}
try { $pdo->exec("CREATE TABLE IF NOT EXISTS worst_users (id INT AUTO_INCREMENT PRIMARY KEY, username VARCHAR(50), email VARCHAR(200), is_admin TINYINT DEFAULT 0, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP)"); } catch(Exception $e){}
try { $pdo->exec("ALTER TABLE worst_orders ADD COLUMN IF NOT EXISTS paid_at DATETIME NULL"); } catch(Exception $e){}
try { $pdo->exec("ALTER TABLE worst_orders ADD COLUMN IF NOT EXISTS admin_memo TEXT NULL"); } catch(Exception $e){}
try { $pdo->exec("ALTER TABLE worst_orders ADD COLUMN IF NOT EXISTS confirmed_by VARCHAR(50) NULL"); } catch(Exception $e){}
try { $pdo->exec("ALTER TABLE worst_users ADD COLUMN IF NOT EXISTS is_admin TINYINT DEFAULT 0"); } catch(Exception $e){}

// ── BTC 만료 주문 자동 취소 (30분 초과) ──
function cancelBtcExpiredOrders(PDO $pdo): int {
    $upd = $pdo->prepare(
        "UPDATE worst_orders SET status='cancelled'
         WHERE status='awaiting_btc'
           AND payment_deadline IS NOT NULL
           AND payment_deadline < NOW()"
    );
    $upd->execute();
    return (int)$upd->rowCount();
}
$autoCancelled = cancelBtcExpiredOrders($pdo);

// ── CSRF 토큰 ──
if (empty($_SESSION['worst_admin_csrf'])) {
    $_SESSION['worst_admin_csrf'] = bin2hex(random_bytes(32));
}
$csrf = $_SESSION['worst_admin_csrf'];

$tab = $_GET['tab'] ?? 'orders';
if (!in_array($tab, ['orders', 'users', 'stats'])) $tab = 'orders';

$msg = ''; $msgType = '';

// ── POST 처리 ──
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $postCsrf = $_POST['_csrf'] ?? '';
    if (!hash_equals($csrf, $postCsrf)) {
        $msg = '보안 토큰이 유효하지 않습니다.'; $msgType = 'error';
    } else {
        $action = $_POST['action'] ?? '';

        // ── BTC 입금 확정 ──
        if ($action === 'confirm_btc') {
            $orderId   = (int)($_POST['order_id'] ?? 0);
            $adminMemo = trim($_POST['admin_memo'] ?? '');
            if ($orderId) {
                $upd = $pdo->prepare(
                    "UPDATE worst_orders
                     SET status='btc_confirmed', paid_at=NOW(), admin_memo=?, confirmed_by=?
                     WHERE id=? AND status='btc_submitted'"
                );
                $upd->execute([$adminMemo ?: null, $adminUser, $orderId]);
                if ($upd->rowCount() > 0) {
                    $msg = '주문 #' . str_pad($orderId, 6, '0', STR_PAD_LEFT) . ' 입금이 확정되었습니다. ✓';
                    $msgType = 'success';
                } else {
                    $msg = '이미 처리된 주문이거나 상태가 btc_submitted가 아닙니다.';
                    $msgType = 'error';
                }
            }
        }

        // ── 주문 상태 변경 ──
        if ($action === 'update_status') {
            $orderId = (int)($_POST['order_id'] ?? 0);
            $status  = $_POST['status'] ?? '';
            $validStatuses = ['awaiting_btc','btc_submitted','btc_confirmed','processing','shipping','delivered','cancelled'];
            if ($orderId && in_array($status, $validStatuses)) {
                $pdo->prepare("UPDATE worst_orders SET status=? WHERE id=?")->execute([$status, $orderId]);
                $msg = '주문 #' . str_pad($orderId, 6, '0', STR_PAD_LEFT) . ' 상태가 변경되었습니다.';
                $msgType = 'success';
            }
        }

        // ── 관리자 권한 부여/해제 ──
        if ($action === 'toggle_admin') {
            $targetId = (int)($_POST['user_id'] ?? 0);
            $newVal   = (int)($_POST['new_val'] ?? 0);
            if ($targetId) {
                $pdo->prepare("UPDATE worst_users SET is_admin=? WHERE id=?")->execute([$newVal, $targetId]);
                $msg = '회원 권한이 변경되었습니다.'; $msgType = 'success';
            }
        }
    }
}

// ── 데이터 로드 ──
$filterStatus = $_GET['status'] ?? 'all';
$filterPeriod = $_GET['period'] ?? 'all';
$validFilterStatuses = ['all','awaiting_btc','btc_submitted','btc_confirmed','processing','shipping','delivered','cancelled'];
if (!in_array($filterStatus, $validFilterStatuses)) $filterStatus = 'all';

$orders = []; $orderItems = [];
$pendingBtcCount = 0; $submittedBtcCount = 0;

if ($tab === 'orders') {
    $pendingBtcCount   = (int)$pdo->query("SELECT COUNT(*) FROM worst_orders WHERE status='awaiting_btc'")->fetchColumn();
    $submittedBtcCount = (int)$pdo->query("SELECT COUNT(*) FROM worst_orders WHERE status='btc_submitted'")->fetchColumn();

    $where = []; $params = [];
    if ($filterStatus !== 'all') { $where[] = 'status=?'; $params[] = $filterStatus; }
    if ($filterPeriod === 'month') { $where[] = 'MONTH(created_at)=MONTH(NOW()) AND YEAR(created_at)=YEAR(NOW())'; }
    $whereSQL = $where ? 'WHERE ' . implode(' AND ', $where) : '';
    $stmt = $pdo->prepare(
        "SELECT * FROM worst_orders $whereSQL
         ORDER BY
           CASE status
             WHEN 'btc_submitted' THEN 0
             WHEN 'awaiting_btc'  THEN 1
             ELSE 2
           END,
           created_at DESC"
    );
    $stmt->execute($params);
    $orders = $stmt->fetchAll();

    if (!empty($orders)) {
        $ids = array_column($orders, 'id');
        $phs = implode(',', array_fill(0, count($ids), '?'));
        $stmt = $pdo->prepare("SELECT * FROM worst_order_items WHERE order_id IN ($phs)");
        $stmt->execute($ids);
        foreach ($stmt->fetchAll() as $it) {
            $orderItems[$it['order_id']][] = $it;
        }
    }
}

$users = [];
if ($tab === 'users') {
    $stmt = $pdo->query(
        "SELECT id, username, email, is_admin,
            (SELECT COUNT(*) FROM worst_orders WHERE worst_orders.username = worst_users.username) AS order_count,
            (SELECT COALESCE(SUM(total),0) FROM worst_orders WHERE worst_orders.username = worst_users.username AND status NOT IN ('cancelled','awaiting_btc')) AS total_spent,
            (SELECT MAX(created_at) FROM worst_orders WHERE worst_orders.username = worst_users.username) AS last_order
         FROM worst_users ORDER BY id ASC"
    );
    $users = $stmt->fetchAll();
}

$stats = []; $recentOrders = [];
if ($tab === 'stats') {
    $stats = $pdo->query(
        "SELECT
            (SELECT COUNT(*) FROM worst_orders WHERE DATE(created_at)=CURDATE()) AS today_orders,
            (SELECT COALESCE(SUM(total),0) FROM worst_orders WHERE MONTH(created_at)=MONTH(NOW()) AND YEAR(created_at)=YEAR(NOW()) AND status NOT IN ('cancelled','awaiting_btc')) AS month_sales,
            (SELECT COUNT(*) FROM worst_users) AS total_users,
            (SELECT COUNT(*) FROM worst_orders) AS total_orders,
            (SELECT COUNT(*) FROM worst_orders WHERE status='awaiting_btc') AS btc_pending,
            (SELECT COUNT(*) FROM worst_orders WHERE status='btc_submitted') AS btc_needs_confirm,
            (SELECT COUNT(*) FROM worst_orders WHERE status='btc_confirmed') AS btc_confirmed,
            (SELECT COALESCE(SUM(total),0) FROM worst_orders WHERE status IN ('btc_confirmed','processing','shipping','delivered')) AS btc_revenue,
            (SELECT COUNT(*) FROM worst_orders WHERE status='cancelled') AS cancelled_count"
    )->fetch();
    $recentOrders = $pdo->query("SELECT * FROM worst_orders ORDER BY created_at DESC LIMIT 10")->fetchAll();
}

$statusLabel = [
    'awaiting_btc'  => ['label' => '₿ BTC 입금대기', 'color' => '#f7931a'],
    'btc_submitted' => ['label' => '₿ 입금신고됨',   'color' => '#d4a020'],
    'btc_confirmed' => ['label' => '₿ 입금확인',     'color' => '#6abf40'],
    'processing'    => ['label' => '처리중',          'color' => '#4a8abf'],
    'shipping'      => ['label' => '배송중',          'color' => '#7a4abf'],
    'delivered'     => ['label' => '배송완료',        'color' => '#3a9a5a'],
    'cancelled'     => ['label' => '취소됨',          'color' => '#c03030'],
    'pending'       => ['label' => '결제대기',        'color' => '#c8a000'],
];

$statusOptions = [
    'all'           => '전체',
    'awaiting_btc'  => '₿ BTC 대기',
    'btc_submitted' => '₿ 입금신고',
    'btc_confirmed' => '₿ 입금확인',
    'processing'    => '처리중',
    'shipping'      => '배송중',
    'delivered'     => '배송완료',
    'cancelled'     => '취소됨',
];

function h($s) { return htmlspecialchars($s ?? '', ENT_QUOTES, 'UTF-8'); }
function numfmt($n) { return '₩ ' . number_format((int)$n); }
?>
<!DOCTYPE html>
<html lang="ko">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>관리자 · WORST</title>
<link href="https://fonts.googleapis.com/css2?family=Noto+Sans+KR:wght@300;400;700;900&family=Bebas+Neue&display=swap" rel="stylesheet">
<style>
*{margin:0;padding:0;box-sizing:border-box;}
body{background:#060608;color:#c0c0c0;font-family:'Noto Sans KR',sans-serif;min-height:100vh;}

/* ── 헤더 ── */
.top-bar{background:#03030a;border-bottom:1px solid #0f0f18;padding:7px 0;text-align:center;font-size:0.72rem;color:#a0a0bc;letter-spacing:3px;text-transform:uppercase;}
.top-bar span{color:#c8a96e;}
header{background:rgba(4,4,10,0.97);border-bottom:1px solid #10101a;padding:16px 52px;display:flex;justify-content:space-between;align-items:center;position:sticky;top:0;z-index:100;backdrop-filter:blur(10px);}
.logo{font-family:'Bebas Neue',sans-serif;font-size:2rem;letter-spacing:8px;color:#fff;text-decoration:none;position:relative;}
.logo::after{content:'';position:absolute;bottom:-3px;left:0;width:100%;height:1px;background:linear-gradient(90deg,#c8a96e,transparent);}
.logo span{color:#c8a96e;}
nav{display:flex;align-items:center;gap:32px;}
nav a{color:#aaaacc;text-decoration:none;font-size:0.78rem;letter-spacing:2px;text-transform:uppercase;transition:color .2s;position:relative;}
nav a:hover,nav a.active{color:#c8a96e;}
nav a::after{content:'';position:absolute;bottom:-4px;left:0;width:0;height:1px;background:#c8a96e;transition:width .2s;}
nav a:hover::after,nav a.active::after{width:100%;}
.user-info{font-size:0.78rem;color:#9898b8;display:flex;align-items:center;gap:18px;}
.admin-badge{font-size:0.6rem;letter-spacing:2px;text-transform:uppercase;background:#c8a96e1a;color:#c8a96e;border:1px solid #c8a96e44;padding:3px 10px;}
.logout-btn{color:#8888aa;text-decoration:none;font-size:0.72rem;border:1px solid #1a1a2a;padding:5px 14px;letter-spacing:1px;transition:all .2s;}
.logout-btn:hover{border-color:#c8a96e;color:#c8a96e;}

/* ── 페이지 헤더 ── */
.page-header{background:#03030a;border-bottom:1px solid #0d0d18;padding:36px 52px 24px;}
.page-header-tag{font-size:0.62rem;letter-spacing:5px;text-transform:uppercase;color:#c8a96e;margin-bottom:8px;display:flex;align-items:center;gap:10px;}
.page-header-tag::before{content:'';width:24px;height:1px;background:#c8a96e;}
.page-header h1{font-family:'Bebas Neue',sans-serif;font-size:2.2rem;color:#fff;letter-spacing:4px;}
.page-header h1 span{color:#c8a96e;}

/* ── 탭 ── */
.tab-nav{display:flex;border-bottom:1px solid #0d0d18;padding:0 52px;background:#04040c;}
.tab-nav a{display:inline-block;padding:15px 26px;font-size:0.75rem;letter-spacing:2px;text-transform:uppercase;text-decoration:none;color:#9090b0;border-bottom:2px solid transparent;transition:all .2s;margin-bottom:-1px;}
.tab-nav a:hover{color:#999;}
.tab-nav a.active{color:#c8a96e;border-bottom-color:#c8a96e;}
.tab-badge{display:inline-block;background:#f7931a;color:#06060a;font-size:0.58rem;font-weight:900;padding:1px 6px;border-radius:8px;margin-left:6px;vertical-align:middle;}
.tab-badge.green{background:#6abf40;}

/* ── 본문 ── */
.main{padding:36px 52px;}

/* ── 알림 ── */
.alert{padding:13px 18px;margin-bottom:22px;font-size:0.83rem;border-left:3px solid;letter-spacing:0.3px;}
.alert-success{background:#071207;border-color:#3a9a5a;color:#6acc8a;}
.alert-error{background:#120707;border-color:#c03030;color:#e06060;}

/* ── 확인 필요 배너 ── */
.confirm-banner{background:#0c0902;border:1px solid #f7931a44;border-left:3px solid #f7931a;padding:14px 20px;margin-bottom:22px;display:flex;align-items:center;justify-content:space-between;gap:16px;}
.confirm-banner-text{font-size:0.82rem;color:#d4880a;}
.confirm-banner-text strong{color:#f7931a;}
.confirm-banner-hint{font-size:0.7rem;color:#7a5020;letter-spacing:1px;}

/* ── 자동 취소 알림 ── */
.auto-cancel-note{background:#0a0808;border:1px solid #2a1010;padding:10px 16px;margin-bottom:18px;font-size:0.75rem;color:#884040;display:flex;align-items:center;gap:8px;}
.auto-cancel-note::before{content:'⚙';font-size:0.9rem;}

/* ── 필터 바 ── */
.filter-bar{display:flex;gap:10px;align-items:center;margin-bottom:18px;flex-wrap:wrap;}
.filter-bar label{font-size:0.68rem;letter-spacing:2px;text-transform:uppercase;color:#9090b0;}
.filter-btn{background:transparent;border:1px solid #141428;color:#9898bc;padding:6px 14px;font-size:0.68rem;letter-spacing:1px;text-transform:uppercase;cursor:pointer;font-family:inherit;text-decoration:none;display:inline-flex;align-items:center;gap:4px;transition:all .2s;}
.filter-btn:hover,.filter-btn.active{border-color:#c8a96e;color:#c8a96e;}
.filter-btn.active-orange{border-color:#f7931a;color:#f7931a;}
.filter-btn.active-green{border-color:#6abf40;color:#6abf40;}

/* ── 테이블 ── */
.box{background:#07070e;border:1px solid #0d0d18;overflow:hidden;}
.box + .box{margin-top:20px;}
.data-table{width:100%;border-collapse:collapse;}
.data-table thead tr{background:#0a0a14;}
.data-table thead th{padding:11px 14px;font-size:0.65rem;letter-spacing:2px;text-transform:uppercase;color:#9898b8;text-align:left;font-weight:400;}
.data-table tbody tr.main-row{background:#07070e;border-bottom:1px solid #0a0a12;cursor:pointer;transition:background .15s;}
.data-table tbody tr.main-row:hover{background:#0c0c16;}
.data-table tbody tr.submitted-row{background:#0c0900;border-left:3px solid #d4a02066;}
.data-table tbody tr.submitted-row:hover{background:#120e00;}
.data-table td{padding:12px 14px;font-size:0.84rem;vertical-align:middle;}

/* ── 상태 배지 ── */
.status-badge{display:inline-block;padding:3px 10px;font-size:0.63rem;letter-spacing:1px;text-transform:uppercase;border-radius:2px;}
.countdown-badge{display:inline-block;font-family:'Bebas Neue',monospace;font-size:0.85rem;letter-spacing:2px;color:#f7931a;background:#0f0700;border:1px solid #f7931a33;padding:2px 10px;margin-left:6px;}
.countdown-badge.urgent{color:#d04040;border-color:#d0404033;animation:pulse 1s ease infinite;}
@keyframes pulse{0%,100%{opacity:1;}50%{opacity:.5;}}

/* ── 확정 버튼 ── */
.btn-confirm-btc{background:linear-gradient(135deg,#2a5a15,#1a4008);border:1px solid #4a9a2a55;color:#8ad060;padding:6px 16px;font-size:0.68rem;letter-spacing:2px;text-transform:uppercase;cursor:pointer;font-family:inherit;font-weight:700;transition:all .2s;display:inline-flex;align-items:center;gap:6px;white-space:nowrap;}
.btn-confirm-btc:hover{background:linear-gradient(135deg,#3a7020,#2a5510);border-color:#6ac040;color:#aae080;}

/* ── 상태 변경 폼 ── */
.status-form{display:flex;gap:8px;align-items:center;}
.status-select{background:#050510;border:1px solid #141420;color:#c0c0c0;padding:5px 10px;font-size:0.76rem;font-family:inherit;outline:none;}
.status-select:focus{border-color:#c8a96e;}
.btn-xs{background:#c8a96e;color:#06060a;border:none;padding:5px 14px;font-size:0.65rem;letter-spacing:1px;text-transform:uppercase;cursor:pointer;font-family:inherit;font-weight:700;transition:background .2s;}
.btn-xs:hover{background:#dfc080;}
.btn-xs-danger{background:#c0303020;border:1px solid #c0303044;color:#e06060;}
.btn-xs-danger:hover{background:#c0303033;color:#ff8080;}
.btn-xs-safe{background:#2a6a4020;border:1px solid #3a9a5044;color:#6acc8a;}
.btn-xs-safe:hover{background:#2a6a4033;color:#88eea0;}

/* ── 상세 행 ── */
.detail-row{background:#030307 !important;cursor:default !important;border-left:3px solid #0d0d20;}
.detail-row:hover{background:#030307 !important;}
.detail-wrap{padding:18px 22px;}
.detail-section{margin-bottom:16px;}
.detail-label{font-size:0.62rem;letter-spacing:3px;text-transform:uppercase;color:#9898b8;margin-bottom:8px;}
.detail-info{font-size:0.82rem;color:#777;line-height:2;}
.detail-info span{color:#9a9aaa;}

/* ── TXID ── */
.txid-display{font-family:'Courier New',monospace;font-size:0.78rem;color:#c8c8e0;background:#030306;border:1px solid #141428;padding:8px 12px;word-break:break-all;letter-spacing:0.5px;}

/* ── 관리자 메모 ── */
.memo-textarea{width:100%;background:#030306;border:1px solid #141428;color:#c0c0c0;padding:10px 14px;font-family:'Noto Sans KR',sans-serif;font-size:0.82rem;resize:vertical;min-height:70px;outline:none;transition:border-color .2s;}
.memo-textarea:focus{border-color:#6abf40;}
.memo-textarea::placeholder{color:#8080a8;}

/* ── 확정 완료 표시 ── */
.confirmed-info{background:#070e04;border:1px solid #3a9a5a33;padding:12px 16px;display:flex;align-items:center;gap:12px;}
.confirmed-check{font-size:1.2rem;color:#6abf40;}
.confirmed-detail{font-size:0.78rem;color:#6a8a5a;line-height:1.8;}
.confirmed-detail strong{color:#8ad060;}

/* ── 아이템 테이블 ── */
.items-table{width:100%;border-collapse:collapse;font-size:0.8rem;}
.items-table th{color:#9090b8;font-size:0.62rem;letter-spacing:2px;font-weight:400;padding:5px 8px;border-bottom:1px solid #0d0d18;text-align:left;}
.items-table td{padding:7px 8px;color:#777;border-bottom:1px solid #09090f;}
.items-table td:last-child{text-align:right;color:#c8a96e;font-weight:700;}

/* ── 토글 아이콘 ── */
.toggle-icon{display:inline-block;transition:transform .2s;color:#8080a8;font-size:0.75rem;}

/* ── 통계 ── */
.stats-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:14px;margin-bottom:28px;}
.stat-card{background:#07070e;border:1px solid #0d0d18;padding:24px 20px;}
.stat-card-label{font-size:0.62rem;letter-spacing:3px;text-transform:uppercase;color:#9898b8;margin-bottom:10px;}
.stat-card-value{font-family:'Bebas Neue',sans-serif;font-size:2rem;letter-spacing:2px;}
.stat-card-sub{font-size:0.68rem;color:#8080a8;margin-top:4px;letter-spacing:1px;text-transform:uppercase;}
.stat-gold{color:#c8a96e;}
.stat-orange{color:#f7931a;}
.stat-yellow{color:#d4a020;}
.stat-green{color:#6abf40;}
.stat-blue{color:#4a8abf;}
.stat-red{color:#c03030;}

/* ── 회원 테이블 ── */
.empty-state{text-align:center;padding:48px 20px;color:#8080a8;font-size:0.82rem;letter-spacing:2px;text-transform:uppercase;}

/* ── 반응형 ── */
@media(max-width:900px){
    header{padding:14px 20px;flex-wrap:wrap;gap:12px;}
    .main{padding:24px 20px;}
    .tab-nav{padding:0 20px;}
    .filter-bar{gap:8px;}
}
</style>
</head>
<body>

<div class="top-bar">WORST ARMS &amp; TACTICAL &nbsp;·&nbsp; <span>ADMIN PANEL</span> &nbsp;·&nbsp; RESTRICTED ACCESS</div>

<header>
    <a href="/worst/index.php" class="logo">WORST<span>.</span></a>
    <nav>
        <a href="/worst/index.php">Shop</a>
        <a href="/worst/mypage.php">Mypage</a>
        <a href="/worst/admin.php" class="active">Admin</a>
    </nav>
    <div class="user-info">
        <span style="color:#c8a96e;font-size:0.78rem;letter-spacing:1px;"><?= h($adminUser) ?></span>
        <span class="admin-badge">ADMIN</span>
        <a href="/worst/logout.php" class="logout-btn">Logout</a>
    </div>
</header>

<div class="page-header">
    <div class="page-header-tag">Restricted</div>
    <h1>ADMIN <span>PANEL</span></h1>
</div>

<div class="tab-nav">
    <a href="?tab=orders" class="<?= $tab==='orders'?'active':'' ?>">
        Orders
        <?php if ($submittedBtcCount > 0): ?>
            <span class="tab-badge"><?= $submittedBtcCount ?></span>
        <?php elseif ($pendingBtcCount > 0): ?>
            <span class="tab-badge" style="background:#f7931a;"><?= $pendingBtcCount ?></span>
        <?php endif; ?>
    </a>
    <a href="?tab=users"  class="<?= $tab==='users' ?'active':'' ?>">Users</a>
    <a href="?tab=stats"  class="<?= $tab==='stats' ?'active':'' ?>">Stats</a>
</div>

<div class="main">

<?php if ($msg): ?>
<div class="alert alert-<?= $msgType === 'success' ? 'success' : 'error' ?>">
    <?= h($msg) ?>
</div>
<?php endif; ?>

<?php if ($autoCancelled > 0): ?>
<div class="auto-cancel-note">자동 취소 처리: 결제 마감이 지난 BTC 주문 <?= $autoCancelled ?>건이 자동으로 취소되었습니다.</div>
<?php endif; ?>

<!-- ╔═════════════════════════ ORDERS 탭 ═════════════════════════╗ -->
<?php if ($tab === 'orders'): ?>

<?php if ($submittedBtcCount > 0): ?>
<div class="confirm-banner">
    <div>
        <div class="confirm-banner-text">
            ⚡ <strong><?= $submittedBtcCount ?>건</strong>의 BTC 입금신고 주문이 확정을 기다리고 있습니다.
        </div>
        <div class="confirm-banner-hint">아래 입금신고됨 주문을 펼쳐 입금을 확정해 주세요</div>
    </div>
    <a href="?tab=orders&status=btc_submitted" class="filter-btn" style="white-space:nowrap;border-color:#d4a020;color:#d4a020;">확인하기 →</a>
</div>
<?php endif; ?>

<!-- 필터 바 -->
<div class="filter-bar">
    <label>기간</label>
    <a href="?tab=orders&period=all&status=<?= h($filterStatus) ?>"
       class="filter-btn <?= $filterPeriod==='all'?'active':'' ?>">전체</a>
    <a href="?tab=orders&period=month&status=<?= h($filterStatus) ?>"
       class="filter-btn <?= $filterPeriod==='month'?'active':'' ?>">이번달</a>

    <span style="width:1px;height:18px;background:#141428;margin:0 4px;flex-shrink:0;"></span>
    <label>상태</label>
    <?php foreach ($statusOptions as $sv => $sl):
        $isActive = ($filterStatus === $sv);
        $cls = 'filter-btn';
        if ($isActive) {
            if ($sv === 'btc_submitted') $cls .= ' active-orange';
            elseif ($sv === 'btc_confirmed') $cls .= ' active-green';
            else $cls .= ' active';
        }
    ?>
    <a href="?tab=orders&period=<?= h($filterPeriod) ?>&status=<?= h($sv) ?>"
       class="<?= $cls ?>"><?= h($sl) ?><?php
        if ($sv === 'btc_submitted' && $submittedBtcCount > 0) echo ' <span style="background:#d4a020;color:#060608;font-size:0.55rem;font-weight:900;padding:1px 5px;border-radius:6px;margin-left:3px;">' . $submittedBtcCount . '</span>';
        if ($sv === 'awaiting_btc' && $pendingBtcCount > 0) echo ' <span style="background:#f7931a;color:#060608;font-size:0.55rem;font-weight:900;padding:1px 5px;border-radius:6px;margin-left:3px;">' . $pendingBtcCount . '</span>';
    ?></a>
    <?php endforeach; ?>
</div>

<?php if (empty($orders)): ?>
<div class="empty-state">해당 조건의 주문이 없습니다.</div>
<?php else: ?>
<div class="box">
<table class="data-table">
    <thead>
        <tr>
            <th style="width:36px;"></th>
            <th>주문번호</th>
            <th>유저명</th>
            <th>금액 (BTC)</th>
            <th>상태</th>
            <th>상태 변경</th>
            <th>날짜</th>
        </tr>
    </thead>
    <tbody>
    <?php foreach ($orders as $ord):
        $sid      = $statusLabel[$ord['status']] ?? ['label' => h($ord['status']), 'color' => '#888'];
        $items    = $orderItems[$ord['id']] ?? [];
        $isSubmitted = ($ord['status'] === 'btc_submitted');
        $isAwaiting  = ($ord['status'] === 'awaiting_btc');
        $isConfirmed = ($ord['status'] === 'btc_confirmed');
        $rowClass = 'main-row' . ($isSubmitted ? ' submitted-row' : '');
        $ordNum   = str_pad($ord['id'], 6, '0', STR_PAD_LEFT);
        $deadlineTs = $ord['payment_deadline'] ? strtotime($ord['payment_deadline']) : 0;
    ?>
        <tr class="<?= $rowClass ?>" id="row-<?= (int)$ord['id'] ?>"
            onclick="toggleOrder(<?= (int)$ord['id'] ?>)">
            <td style="text-align:center;">
                <span class="toggle-icon" id="icon-<?= (int)$ord['id'] ?>">▼</span>
            </td>
            <td>
                <span style="font-family:'Bebas Neue',sans-serif;letter-spacing:1px;color:#c8a96e;">#<?= $ordNum ?></span>
                <?php if ($isSubmitted): ?>
                    <span style="display:inline-block;font-size:0.6rem;letter-spacing:2px;text-transform:uppercase;color:#d4a020;background:#d4a02015;border:1px solid #d4a02030;padding:1px 6px;margin-left:4px;vertical-align:middle;">신고됨</span>
                <?php endif; ?>
            </td>
            <td style="color:#aaa;"><?= h($ord['username']) ?></td>
            <td>
                <div style="font-weight:700;color:#c0c0cc;"><?= numfmt($ord['total']) ?></div>
                <?php if ($ord['btc_amount']): ?>
                <div style="font-size:0.72rem;color:#f7931a44;font-family:'Bebas Neue',monospace;letter-spacing:1px;">₿ <?= number_format((float)$ord['btc_amount'], 8) ?></div>
                <?php endif; ?>
                <?php if ($isAwaiting && $deadlineTs > 0): ?>
                <div class="countdown-badge" id="cd-<?= (int)$ord['id'] ?>"
                     data-deadline="<?= $deadlineTs ?>">--:--</div>
                <?php endif; ?>
            </td>
            <td>
                <span class="status-badge"
                      style="background:<?= $sid['color'] ?>20;color:<?= $sid['color'] ?>;border:1px solid <?= $sid['color'] ?>44;">
                    <?= h($sid['label']) ?>
                </span>
            </td>
            <td onclick="event.stopPropagation()">
                <?php if ($isSubmitted): ?>
                <button type="button" class="btn-confirm-btc"
                        onclick="openConfirm(<?= (int)$ord['id'] ?>)">
                    &#9654; 입금 확정
                </button>
                <?php else: ?>
                <form method="POST" action="?tab=orders&period=<?= h($filterPeriod) ?>&status=<?= h($filterStatus) ?>" class="status-form">
                    <input type="hidden" name="_csrf" value="<?= h($csrf) ?>">
                    <input type="hidden" name="action" value="update_status">
                    <input type="hidden" name="order_id" value="<?= (int)$ord['id'] ?>">
                    <select name="status" class="status-select">
                        <?php foreach ($statusOptions as $sv => $sl):
                            if ($sv === 'all') continue; ?>
                        <option value="<?= h($sv) ?>" <?= $ord['status']===$sv?'selected':'' ?>><?= h($sl) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <button type="submit" class="btn-xs">변경</button>
                </form>
                <?php endif; ?>
            </td>
            <td style="color:#9898b8;font-size:0.78rem;"><?= h(substr($ord['created_at'],0,16)) ?></td>
        </tr>

        <!-- ── 상세 행 ── -->
        <tr class="detail-row" id="detail-<?= (int)$ord['id'] ?>"
            style="display:<?= $isSubmitted ? 'table-row' : 'none' ?>;">
            <td colspan="7">
                <div class="detail-wrap">

                    <!-- 배송 정보 -->
                    <div class="detail-section">
                        <div class="detail-label">배송 정보</div>
                        <div class="detail-info">
                            수령인: <span><?= h($ord['name'] ?? '-') ?></span>
                            &nbsp;·&nbsp; 연락처: <span><?= h($ord['phone'] ?? '-') ?></span>
                            &nbsp;·&nbsp; 주소: <span><?= h($ord['address'] ?? '-') ?></span>
                            <?php if ($ord['memo']): ?>&nbsp;·&nbsp; 메모: <span><?= h($ord['memo']) ?></span><?php endif; ?>
                        </div>
                    </div>

                    <?php if ($ord['btc_txid']): ?>
                    <!-- TXID -->
                    <div class="detail-section">
                        <div class="detail-label">트랜잭션 ID (TXID)</div>
                        <div class="txid-display"><?= h($ord['btc_txid']) ?></div>
                    </div>
                    <?php endif; ?>

                    <!-- 주문 상품 -->
                    <?php if (!empty($items)): ?>
                    <div class="detail-section">
                        <div class="detail-label">주문 상품</div>
                        <table class="items-table">
                            <thead>
                                <tr>
                                    <th>상품명</th>
                                    <th>단가</th>
                                    <th>수량</th>
                                    <th>소계</th>
                                </tr>
                            </thead>
                            <tbody>
                            <?php foreach ($items as $it): ?>
                                <tr>
                                    <td><?= h($it['product_name']) ?></td>
                                    <td style="color:#9898bc;"><?= numfmt($it['price']) ?></td>
                                    <td style="color:#9898bc;">×<?= (int)$it['qty'] ?></td>
                                    <td><?= numfmt($it['price'] * $it['qty']) ?></td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <?php endif; ?>

                    <?php if ($isConfirmed && $ord['paid_at']): ?>
                    <!-- 확정 완료 표시 -->
                    <div class="confirmed-info">
                        <div class="confirmed-check">✓</div>
                        <div class="confirmed-detail">
                            <strong>입금 확정 완료</strong><br>
                            확정 시각: <?= h(substr($ord['paid_at'], 0, 16)) ?>
                            &nbsp;·&nbsp; 확정자: <?= h($ord['confirmed_by'] ?? '-') ?>
                            <?php if ($ord['admin_memo']): ?>
                            <br>관리자 메모: <?= h($ord['admin_memo']) ?>
                            <?php endif; ?>
                        </div>
                    </div>

                    <?php elseif ($isSubmitted): ?>
                    <!-- BTC 입금 확정 폼 -->
                    <div class="detail-section" id="confirm-form-<?= (int)$ord['id'] ?>">
                        <div class="detail-label" style="color:#6abf40;margin-bottom:12px;">₿ 입금 확정 처리</div>
                        <form method="POST" action="?tab=orders&period=<?= h($filterPeriod) ?>&status=<?= h($filterStatus) ?>">
                            <input type="hidden" name="_csrf"     value="<?= h($csrf) ?>">
                            <input type="hidden" name="action"    value="confirm_btc">
                            <input type="hidden" name="order_id"  value="<?= (int)$ord['id'] ?>">
                            <div style="margin-bottom:10px;">
                                <div class="detail-label" style="margin-bottom:6px;">관리자 메모 <span style="color:#8080a8;">(선택)</span></div>
                                <textarea name="admin_memo" class="memo-textarea"
                                    placeholder="입금 확인 메모, 특이사항 등..."></textarea>
                            </div>
                            <button type="submit" class="btn-confirm-btc" style="font-size:0.75rem;padding:10px 24px;width:100%;justify-content:center;"
                                onclick="return confirm('주문 #<?= $ordNum ?>의 BTC 입금을 확정하시겠습니까?\n\n이 작업은 되돌릴 수 없습니다.')">
                                ✓ &nbsp; #<?= $ordNum ?> 입금 확정 처리
                            </button>
                        </form>
                    </div>

                    <?php elseif ($ord['admin_memo']): ?>
                    <!-- 기타 완료된 주문의 관리자 메모 -->
                    <div class="detail-section">
                        <div class="detail-label">관리자 메모</div>
                        <div class="detail-info"><span><?= h($ord['admin_memo']) ?></span></div>
                    </div>
                    <?php endif; ?>

                </div>
            </td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
</div>
<?php endif; ?>

<!-- ╔═════════════════════════ USERS 탭 ═════════════════════════╗ -->
<?php elseif ($tab === 'users'): ?>

<?php if (empty($users)): ?>
<div class="empty-state">등록된 회원이 없습니다.</div>
<?php else: ?>
<div class="box">
<table class="data-table">
    <thead>
        <tr>
            <th>ID</th>
            <th>아이디</th>
            <th>이메일</th>
            <th>주문 수</th>
            <th>총 결제액</th>
            <th>최근 주문</th>
            <th>관리자</th>
            <th>권한</th>
        </tr>
    </thead>
    <tbody>
    <?php foreach ($users as $u): ?>
        <tr class="main-row" style="cursor:default;">
            <td style="color:#8888aa;font-size:0.78rem;"><?= (int)$u['id'] ?></td>
            <td style="color:#c0c0cc;font-weight:700;"><?= h($u['username']) ?></td>
            <td style="color:#9898bc;font-size:0.8rem;"><?= h($u['email']) ?></td>
            <td style="color:#aaaacc;"><?= (int)$u['order_count'] ?>건</td>
            <td style="color:#c8a96e;font-size:0.82rem;"><?= $u['total_spent'] > 0 ? numfmt($u['total_spent']) : '<span style="color:#8080a8;">-</span>' ?></td>
            <td style="color:#9898b8;font-size:0.78rem;"><?= $u['last_order'] ? h(substr($u['last_order'],0,10)) : '<span style="color:#1a1a2a;">-</span>' ?></td>
            <td>
                <?php if ($u['is_admin']): ?>
                <span class="status-badge" style="background:#c8a96e20;color:#c8a96e;border:1px solid #c8a96e44;">ADMIN</span>
                <?php else: ?>
                <span style="color:#1a1a2a;font-size:0.7rem;">-</span>
                <?php endif; ?>
            </td>
            <td>
                <form method="POST" action="?tab=users" style="display:inline;">
                    <input type="hidden" name="_csrf" value="<?= h($csrf) ?>">
                    <input type="hidden" name="action" value="toggle_admin">
                    <input type="hidden" name="user_id" value="<?= (int)$u['id'] ?>">
                    <?php if ($u['is_admin']): ?>
                    <input type="hidden" name="new_val" value="0">
                    <button type="submit" class="btn-xs btn-xs-danger"
                        onclick="return confirm('관리자 권한을 해제하시겠습니까?')">해제</button>
                    <?php else: ?>
                    <input type="hidden" name="new_val" value="1">
                    <button type="submit" class="btn-xs btn-xs-safe"
                        onclick="return confirm('관리자 권한을 부여하시겠습니까?')">부여</button>
                    <?php endif; ?>
                </form>
            </td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
</div>
<?php endif; ?>

<!-- ╔═════════════════════════ STATS 탭 ═════════════════════════╗ -->
<?php elseif ($tab === 'stats'): ?>

<!-- BTC 요약 -->
<?php if (($stats['btc_needs_confirm'] ?? 0) > 0): ?>
<div class="confirm-banner" style="margin-bottom:24px;">
    <div>
        <div class="confirm-banner-text">⚡ <strong><?= (int)$stats['btc_needs_confirm'] ?>건</strong>의 BTC 입금신고 주문이 확정 대기 중입니다.</div>
    </div>
    <a href="?tab=orders&status=btc_submitted" class="filter-btn" style="border-color:#d4a020;color:#d4a020;">Orders → 확정하기</a>
</div>
<?php endif; ?>

<div class="stats-grid">
    <div class="stat-card">
        <div class="stat-card-label">오늘 주문 수</div>
        <div class="stat-card-value stat-gold"><?= (int)$stats['today_orders'] ?></div>
        <div class="stat-card-sub">Today Orders</div>
    </div>
    <div class="stat-card">
        <div class="stat-card-label">이번달 매출</div>
        <div class="stat-card-value stat-gold" style="font-size:1.4rem;"><?= numfmt($stats['month_sales']) ?></div>
        <div class="stat-card-sub">Monthly Revenue</div>
    </div>
    <div class="stat-card">
        <div class="stat-card-label">전체 회원 수</div>
        <div class="stat-card-value stat-blue"><?= (int)$stats['total_users'] ?></div>
        <div class="stat-card-sub">Total Users</div>
    </div>
    <div class="stat-card">
        <div class="stat-card-label">전체 주문 수</div>
        <div class="stat-card-value stat-gold"><?= (int)$stats['total_orders'] ?></div>
        <div class="stat-card-sub">Total Orders</div>
    </div>
    <div class="stat-card" style="border-color:#f7931a33;">
        <div class="stat-card-label">BTC 입금대기</div>
        <div class="stat-card-value stat-orange"><?= (int)$stats['btc_pending'] ?></div>
        <div class="stat-card-sub">Awaiting Payment</div>
    </div>
    <div class="stat-card" style="border-color:#d4a02033;">
        <div class="stat-card-label">BTC 입금신고 (확정필요)</div>
        <div class="stat-card-value stat-yellow"><?= (int)$stats['btc_needs_confirm'] ?></div>
        <div class="stat-card-sub">Needs Confirmation</div>
    </div>
    <div class="stat-card" style="border-color:#6abf4033;">
        <div class="stat-card-label">BTC 입금확인 완료</div>
        <div class="stat-card-value stat-green"><?= (int)$stats['btc_confirmed'] ?></div>
        <div class="stat-card-sub">Confirmed</div>
    </div>
    <div class="stat-card" style="border-color:#6abf4033;">
        <div class="stat-card-label">확인된 BTC 매출</div>
        <div class="stat-card-value stat-green" style="font-size:1.3rem;"><?= numfmt($stats['btc_revenue']) ?></div>
        <div class="stat-card-sub">BTC Confirmed Revenue</div>
    </div>
</div>

<!-- 최근 주문 10건 -->
<div class="box">
    <div style="padding:18px 22px 14px;border-bottom:1px solid #0d0d18;font-size:0.65rem;letter-spacing:3px;text-transform:uppercase;color:#9898b8;">
        최근 주문 10건
    </div>
    <?php if (empty($recentOrders)): ?>
    <div class="empty-state">최근 주문이 없습니다.</div>
    <?php else: ?>
    <table class="data-table">
        <thead>
            <tr>
                <th>주문번호</th>
                <th>유저명</th>
                <th>금액</th>
                <th>BTC</th>
                <th>상태</th>
                <th>날짜</th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($recentOrders as $ord):
            $sid = $statusLabel[$ord['status']] ?? ['label'=>h($ord['status']),'color'=>'#888'];
        ?>
            <tr class="main-row" style="cursor:default;">
                <td style="font-family:'Bebas Neue',sans-serif;letter-spacing:1px;color:#c8a96e;">#<?= str_pad($ord['id'],6,'0',STR_PAD_LEFT) ?></td>
                <td style="color:#aaa;"><?= h($ord['username']) ?></td>
                <td style="font-weight:700;color:#c0c0cc;"><?= numfmt($ord['total']) ?></td>
                <td style="color:#f7931a66;font-size:0.75rem;font-family:monospace;">
                    <?= $ord['btc_amount'] ? '₿ ' . number_format((float)$ord['btc_amount'],8) : '<span style="color:#1a1a2a;">-</span>' ?>
                </td>
                <td>
                    <span class="status-badge" style="background:<?= $sid['color'] ?>20;color:<?= $sid['color'] ?>;border:1px solid <?= $sid['color'] ?>44;">
                        <?= h($sid['label']) ?>
                    </span>
                </td>
                <td style="color:#9898b8;font-size:0.78rem;"><?= h(substr($ord['created_at'],0,16)) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <?php endif; ?>
</div>

<?php endif; ?>

</div><!-- /main -->

<script>
// ── 주문 상세 토글 ──
function toggleOrder(id) {
    var row  = document.getElementById('detail-' + id);
    var icon = document.getElementById('icon-' + id);
    var tr   = document.getElementById('row-' + id);
    if (!row) return;
    if (row.style.display === 'none' || row.style.display === '') {
        row.style.display = 'table-row';
        if (icon) { icon.style.transform = 'rotate(180deg)'; icon.style.color = '#c8a96e'; }
        if (tr) tr.style.background = '#0c0c18';
    } else {
        row.style.display = 'none';
        if (icon) { icon.style.transform = ''; icon.style.color = '#2a2a3a'; }
        if (tr) tr.style.background = '';
    }
}

// ── BTC 입금 확정 버튼 (expanded detail로 스크롤) ──
function openConfirm(id) {
    var row  = document.getElementById('detail-' + id);
    var icon = document.getElementById('icon-' + id);
    var tr   = document.getElementById('row-' + id);
    if (!row) return;
    if (row.style.display === 'none' || row.style.display === '') {
        row.style.display = 'table-row';
        if (icon) { icon.style.transform = 'rotate(180deg)'; icon.style.color = '#c8a96e'; }
        if (tr) tr.style.background = '#0c0c18';
    }
    // 확정 폼으로 스크롤
    var form = document.getElementById('confirm-form-' + id);
    if (form) {
        setTimeout(function() {
            form.scrollIntoView({ behavior: 'smooth', block: 'center' });
            var ta = form.querySelector('textarea');
            if (ta) ta.focus();
        }, 100);
    }
}

// ── BTC 대기 카운트다운 ──
(function() {
    var badges = document.querySelectorAll('.countdown-badge[data-deadline]');
    if (!badges.length) return;

    function pad(n) { return n < 10 ? '0' + n : String(n); }

    function tickAll() {
        var now = Math.floor(Date.now() / 1000);
        badges.forEach(function(el) {
            var deadline = parseInt(el.dataset.deadline, 10);
            var left = Math.max(0, deadline - now);
            if (left <= 0) {
                el.textContent = '만료됨';
                el.classList.add('urgent');
            } else {
                var m = Math.floor(left / 60);
                var s = left % 60;
                el.textContent = pad(m) + ':' + pad(s);
                if (left <= 300) el.classList.add('urgent');
                else el.classList.remove('urgent');
            }
        });
    }

    tickAll();
    setInterval(tickAll, 1000);
})();

// ── btc_submitted 상세행 초기 토글 아이콘 ──
(function() {
    document.querySelectorAll('[id^="detail-"]').forEach(function(row) {
        if (row.style.display !== 'none' && row.style.display !== '') {
            var id = row.id.replace('detail-', '');
            var icon = document.getElementById('icon-' + id);
            var tr   = document.getElementById('row-'  + id);
            if (icon) { icon.style.transform = 'rotate(180deg)'; icon.style.color = '#c8a96e'; }
            if (tr)   tr.style.background = '#0c0c18';
        }
    });
})();
</script>

</body>
</html>
