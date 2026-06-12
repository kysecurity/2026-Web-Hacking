<?php
require_once __DIR__ . '/gate.php';
worst_gate_check();
session_name('worst_session');
session_start();
require_once __DIR__ . '/db.php';

if (empty($_SESSION['worst_user'])) {
    header('Location: /worst/login.php'); exit;
}

$username = $_SESSION['worst_user'];
$pdo = worst_db();

// 주문 테이블 없으면 자동 생성
$pdo->exec("CREATE TABLE IF NOT EXISTS worst_orders (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL,
    total BIGINT NOT NULL,
    status VARCHAR(20) DEFAULT 'pending',
    name VARCHAR(100),
    phone VARCHAR(30),
    address TEXT,
    memo TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)");
$pdo->exec("CREATE TABLE IF NOT EXISTS worst_order_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL,
    product_name VARCHAR(200),
    price BIGINT NOT NULL,
    qty INT NOT NULL
)");

$tab = $_GET['tab'] ?? 'profile';
if (!in_array($tab, ['profile', 'orders'])) $tab = 'profile';

// CSRF 토큰 생성
if (empty($_SESSION['worst_csrf'])) {
    $_SESSION['worst_csrf'] = bin2hex(random_bytes(32));
}
$csrf = $_SESSION['worst_csrf'];

$msg = '';
$msgType = '';

// POST 처리: 프로필 수정
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $tab === 'profile') {
    $postCsrf = $_POST['_csrf'] ?? '';
    if (!hash_equals($csrf, $postCsrf)) {
        $msg = '보안 토큰이 유효하지 않습니다.';
        $msgType = 'error';
    } else {
        $action = $_POST['action'] ?? '';

        if ($action === 'update_info') {
            $email   = trim($_POST['email'] ?? '');
            $zipcode = trim($_POST['zipcode'] ?? '');
            $address = trim($_POST['address'] ?? '');
            $address_detail = trim($_POST['address_detail'] ?? '');

            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $msg = '올바른 이메일 주소를 입력하세요.';
                $msgType = 'error';
            } else {
                // 이메일 중복 확인 (본인 제외)
                $chk = $pdo->prepare("SELECT id FROM worst_users WHERE email=? AND username!=? LIMIT 1");
                $chk->execute([$email, $username]);
                if ($chk->fetch()) {
                    $msg = '이미 사용 중인 이메일입니다.';
                    $msgType = 'error';
                } else {
                    $upd = $pdo->prepare("UPDATE worst_users SET email=?, zipcode=?, address=?, address_detail=? WHERE username=?");
                    $upd->execute([$email, $zipcode, $address, $address_detail, $username]);
                    $msg = '회원 정보가 수정되었습니다.';
                    $msgType = 'success';
                }
            }
        } elseif ($action === 'change_password') {
            $cur  = $_POST['current_password'] ?? '';
            $new1 = $_POST['new_password'] ?? '';
            $new2 = $_POST['new_password_confirm'] ?? '';

            // 현재 비밀번호 확인
            $stmt = $pdo->prepare("SELECT password FROM worst_users WHERE username=? LIMIT 1");
            $stmt->execute([$username]);
            $row = $stmt->fetch();

            if (!$row || !password_verify($cur, $row['password'])) {
                $msg = '현재 비밀번호가 올바르지 않습니다.';
                $msgType = 'error';
            } elseif ($new1 !== $new2) {
                $msg = '새 비밀번호와 확인 비밀번호가 일치하지 않습니다.';
                $msgType = 'error';
            } elseif (strlen($new1) < 8
                || !preg_match('/[A-Z]/', $new1)
                || !preg_match('/[0-9]/', $new1)
                || !preg_match('/[^A-Za-z0-9]/', $new1)) {
                $msg = '새 비밀번호는 8자 이상, 대문자·숫자·특수문자를 각 1개 이상 포함해야 합니다.';
                $msgType = 'error';
            } else {
                $hash = password_hash($new1, PASSWORD_DEFAULT);
                $upd = $pdo->prepare("UPDATE worst_users SET password=? WHERE username=?");
                $upd->execute([$hash, $username]);
                $msg = '비밀번호가 변경되었습니다.';
                $msgType = 'success';
            }
        }
    }
}

// 현재 유저 정보 로드
$stmt = $pdo->prepare("SELECT username, email, zipcode, address, address_detail FROM worst_users WHERE username=? LIMIT 1");
$stmt->execute([$username]);
$userInfo = $stmt->fetch();

// 만료된 BTC 주문 자동 취소 (30분 초과)
if ($tab === 'orders') {
    $pdo->exec(
        "UPDATE worst_orders SET status='cancelled'
         WHERE status='awaiting_btc'
           AND payment_deadline IS NOT NULL
           AND payment_deadline < NOW()"
    );
}

// 주문 목록 로드 (orders 탭)
$orders = [];
if ($tab === 'orders') {
    $stmt = $pdo->prepare("SELECT * FROM worst_orders WHERE username=? ORDER BY created_at DESC");
    $stmt->execute([$username]);
    $orders = $stmt->fetchAll();
}

// 주문 상세 로드 (accordion)
$orderItems = [];
if ($tab === 'orders' && !empty($orders)) {
    $ids = array_column($orders, 'id');
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $stmt = $pdo->prepare("SELECT * FROM worst_order_items WHERE order_id IN ($placeholders)");
    $stmt->execute($ids);
    foreach ($stmt->fetchAll() as $item) {
        $orderItems[$item['order_id']][] = $item;
    }
}

function worst_products() {
    return [
        1  => ['name'=>'AK47',              'price'=>1980000],
        2  => ['name'=>'M4A1',              'price'=>2250000],
        3  => ['name'=>'K2',                'price'=>2420000],
        4  => ['name'=>'K2C1',              'price'=>2680000],
        5  => ['name'=>'M60',               'price'=>3150000],
        6  => ['name'=>'K6',                'price'=>2890000],
        7  => ['name'=>'Kar98k',            'price'=>1720000],
        8  => ['name'=>'Glock 17 Gen5',     'price'=>480000],
        9  => ['name'=>'Desert Eagle .50AE','price'=>620000],
        10 => ['name'=>'0.20g 화이트 BB탄 5000발','price'=>89000],
        11 => ['name'=>'0.25g 레귤러 BB탄 3000발','price'=>74000],
        12 => ['name'=>'0.28g 헤비 BB탄 2000발',  'price'=>68000],
        13 => ['name'=>'0.30g 프리미엄 BB탄 1000발','price'=>45000],
        14 => ['name'=>'트레이서 야광 BB탄 1500발', 'price'=>92000],
        15 => ['name'=>'MOLLE 전술 조끼',   'price'=>320000],
        16 => ['name'=>'전술 레그 홀스터',  'price'=>145000],
        17 => ['name'=>'FAST 전술 헬멧',    'price'=>280000],
        18 => ['name'=>'전술 탄창 파우치 3개 세트','price'=>95000],
        19 => ['name'=>'T1 레드 도트 사이트','price'=>165000],
        20 => ['name'=>'X300 웨폰 라이트 1000lm','price'=>245000],
        21 => ['name'=>'하이토크 모터 (롱 타입)','price'=>85000],
        22 => ['name'=>'M120 업그레이드 스프링','price'=>18000],
        23 => ['name'=>'Ver.2 기어박스 완조립','price'=>185000],
        24 => ['name'=>'정밀 홉업 고무 3개입','price'=>24000],
        25 => ['name'=>'6.03mm 스테인리스 이너배럴','price'=>65000],
        26 => ['name'=>'풀페이스 메쉬 마스크','price'=>95000],
        27 => ['name'=>'ANSI Z87 전술 고글', 'price'=>125000],
        28 => ['name'=>'전술 장갑 (M/L/XL)', 'price'=>75000],
        29 => ['name'=>'전술 무릎 보호대 (1쌍)','price'=>89000],
        30 => ['name'=>'전술 팔꿈치 보호대 (1쌍)','price'=>79000],
    ];
}

$statusLabel = [
    'awaiting_btc'  => ['label'=>'₿ BTC 입금대기', 'color'=>'#f7931a'],
    'btc_submitted' => ['label'=>'₿ 입금신고됨',   'color'=>'#d4a020'],
    'btc_confirmed' => ['label'=>'₿ 입금확인',     'color'=>'#6abf40'],
    'processing'    => ['label'=>'처리중',          'color'=>'#3a7abf'],
    'shipping'      => ['label'=>'배송중',          'color'=>'#7a4abf'],
    'delivered'     => ['label'=>'배송완료',        'color'=>'#3a9a5a'],
    'cancelled'     => ['label'=>'취소됨',          'color'=>'#c03030'],
    'pending'       => ['label'=>'결제대기',        'color'=>'#c8a000'],
    'confirmed'     => ['label'=>'주문확인',        'color'=>'#3a7abf'],
];

function h($s) { return htmlspecialchars($s, ENT_QUOTES, 'UTF-8'); }
function numfmt($n) { return number_format($n) . '원'; }
?>
<!DOCTYPE html>
<html lang="ko">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>마이페이지 · WORST</title>
<link href="https://fonts.googleapis.com/css2?family=Noto+Sans+KR:wght@300;400;700;900&family=Bebas+Neue&display=swap" rel="stylesheet">
<style>
*{margin:0;padding:0;box-sizing:border-box;}
body{background:#060608;color:#c0c0c0;font-family:'Noto Sans KR',sans-serif;min-height:100vh;}

/* 헤더 */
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
.user-info strong{color:#c8a96e;}
.logout-btn{color:#8888aa;text-decoration:none;font-size:0.72rem;border:1px solid #1a1a2a;padding:5px 14px;letter-spacing:1px;transition:all .2s;}
.logout-btn:hover{border-color:#c8a96e;color:#c8a96e;}

/* 페이지 헤더 */
.page-header{background:#03030a;border-bottom:1px solid #0d0d18;padding:48px 52px 36px;}
.page-header-tag{font-size:0.65rem;letter-spacing:5px;text-transform:uppercase;color:#c8a96e;margin-bottom:10px;display:flex;align-items:center;gap:10px;}
.page-header-tag::before{content:'';width:24px;height:1px;background:#c8a96e;}
.page-header h1{font-family:'Bebas Neue',sans-serif;font-size:2.6rem;color:#fff;letter-spacing:4px;}
.page-header h1 span{color:#c8a96e;}

/* 탭 */
.tab-nav{display:flex;gap:0;border-bottom:1px solid #0d0d18;padding:0 52px;background:#04040c;}
.tab-nav a{display:inline-block;padding:16px 28px;font-size:0.78rem;letter-spacing:2px;text-transform:uppercase;text-decoration:none;color:#9090b0;border-bottom:2px solid transparent;transition:all .2s;margin-bottom:-1px;}
.tab-nav a:hover{color:#999;}
.tab-nav a.active{color:#c8a96e;border-bottom:2px solid #c8a96e;}

/* 본문 */
.main{padding:52px;}
.container{max-width:900px;}

/* 알림 메시지 */
.alert{padding:14px 20px;margin-bottom:28px;font-size:0.85rem;border-left:3px solid;}
.alert-success{background:#071207;border-color:#3a9a5a;color:#6acc8a;}
.alert-error{background:#120707;border-color:#c03030;color:#e06060;}

/* 폼 박스 */
.form-box{background:#07070e;border:1px solid #0d0d18;padding:36px;}
.form-box + .form-box{margin-top:24px;}
.form-section-title{font-family:'Bebas Neue',sans-serif;font-size:1.3rem;letter-spacing:3px;color:#fff;margin-bottom:24px;padding-bottom:14px;border-bottom:1px solid #0d0d18;}
.form-row{margin-bottom:20px;}
.form-row label{display:block;font-size:0.72rem;letter-spacing:2px;text-transform:uppercase;color:#9898bc;margin-bottom:8px;}
.form-row input{width:100%;background:#04040c;border:1px solid #141420;color:#c0c0c0;padding:11px 14px;font-size:0.9rem;font-family:inherit;outline:none;transition:border-color .2s;}
.form-row input:focus{border-color:#c8a96e;}
.form-row input[readonly]{color:#9090b0;background:#030309;cursor:not-allowed;}
.form-row-group{display:grid;grid-template-columns:1fr 1fr;gap:16px;}
.btn-submit{background:#c8a96e;color:#06060a;border:none;padding:12px 36px;font-weight:900;font-size:0.78rem;letter-spacing:2px;text-transform:uppercase;cursor:pointer;font-family:inherit;transition:all .2s;}
.btn-submit:hover{background:#dfc080;}

/* 주문 목록 */
.orders-table{width:100%;border-collapse:collapse;}
.orders-table thead tr{background:#0a0a14;}
.orders-table thead th{padding:12px 16px;font-size:0.7rem;letter-spacing:2px;text-transform:uppercase;color:#9898bc;text-align:left;font-weight:400;}
.orders-table tbody tr{background:#07070e;border-bottom:1px solid #0a0a12;cursor:pointer;transition:background .2s;}
.orders-table tbody tr:hover{background:#0c0c16;}
.orders-table td{padding:14px 16px;font-size:0.88rem;vertical-align:middle;}
.status-badge{display:inline-block;padding:3px 10px;font-size:0.68rem;letter-spacing:1px;text-transform:uppercase;border-radius:2px;}
.order-detail-row{background:#050509 !important;cursor:default !important;}
.order-detail-row:hover{background:#050509 !important;}
.order-items-wrap{padding:16px 20px;}
.order-items-wrap table{width:100%;border-collapse:collapse;font-size:0.83rem;}
.order-items-wrap th{color:#9090b0;font-size:0.68rem;letter-spacing:2px;font-weight:400;padding:6px 10px;border-bottom:1px solid #0d0d18;text-align:left;}
.order-items-wrap td{padding:8px 10px;color:#aaaacc;border-bottom:1px solid #0a0a10;}
.toggle-icon{display:inline-block;transition:transform .25s;margin-left:6px;color:#9898b8;}
.row-open .toggle-icon{transform:rotate(180deg);}

/* 빈 상태 */
.empty-state{text-align:center;padding:72px 20px;color:#9090b8;}
.empty-state .empty-icon{font-size:3rem;margin-bottom:16px;opacity:.3;}
.empty-state p{font-size:0.88rem;letter-spacing:1px;}
</style>
</head>
<body>

<div class="top-bar">WORST ARMS &amp; TACTICAL &nbsp;·&nbsp; <span>AUTHORIZED DEALER</span> &nbsp;·&nbsp; AIRSOF T ONLY</div>

<header>
    <a href="/worst/index.php" class="logo">WORST<span>.</span></a>
    <nav>
        <a href="/worst/index.php">Shop</a>
        <a href="/worst/mypage.php" class="active">Mypage</a>
    </nav>
    <div class="user-info">
        <?php $cartCount = array_sum($_SESSION['worst_cart'] ?? []); ?>
        <a href="/worst/cart.php" style="color:#aaaacc;text-decoration:none;font-size:0.78rem;display:flex;align-items:center;gap:5px;transition:color .2s;" onmouseover="this.style.color='#c8a96e'" onmouseout="this.style.color='#888'">
            &#128722;
            <?php if ($cartCount > 0): ?>
                <span style="background:#c8a96e;color:#06060a;font-size:0.6rem;font-weight:900;padding:2px 6px;border-radius:10px;"><?= $cartCount ?></span>
            <?php endif; ?>
        </a>
        <strong><?= h($username) ?></strong>
        <a href="/worst/logout.php" class="logout-btn">Logout</a>
    </div>
</header>

<div class="page-header">
    <div class="page-header-tag">Account</div>
    <h1>MY <span>PAGE</span></h1>
</div>

<div class="tab-nav">
    <a href="?tab=profile" class="<?= $tab==='profile'?'active':'' ?>">Profile</a>
    <a href="?tab=orders"  class="<?= $tab==='orders' ?'active':'' ?>">Orders</a>
</div>

<div class="main">
<div class="container">

<?php if ($msg): ?>
<div class="alert alert-<?= $msgType === 'success' ? 'success' : 'error' ?>">
    <?= h($msg) ?>
</div>
<?php endif; ?>

<?php if ($tab === 'profile'): ?>

<!-- 기본 정보 수정 -->
<div class="form-box">
    <div class="form-section-title">회원 정보 수정</div>
    <form method="POST" action="?tab=profile">
        <input type="hidden" name="_csrf" value="<?= h($csrf) ?>">
        <input type="hidden" name="action" value="update_info">
        <div class="form-row">
            <label>아이디</label>
            <input type="text" value="<?= h($userInfo['username'] ?? '') ?>" readonly>
        </div>
        <div class="form-row">
            <label>이메일</label>
            <input type="email" name="email" value="<?= h($userInfo['email'] ?? '') ?>" required>
        </div>
        <div class="form-row">
            <label>우편번호</label>
            <input type="text" name="zipcode" value="<?= h($userInfo['zipcode'] ?? '') ?>" maxlength="10">
        </div>
        <div class="form-row">
            <label>주소</label>
            <input type="text" name="address" value="<?= h($userInfo['address'] ?? '') ?>">
        </div>
        <div class="form-row">
            <label>상세 주소</label>
            <input type="text" name="address_detail" value="<?= h($userInfo['address_detail'] ?? '') ?>">
        </div>
        <button type="submit" class="btn-submit">정보 저장</button>
    </form>
</div>

<!-- 비밀번호 변경 -->
<div class="form-box">
    <div class="form-section-title">비밀번호 변경</div>
    <form method="POST" action="?tab=profile">
        <input type="hidden" name="_csrf" value="<?= h($csrf) ?>">
        <input type="hidden" name="action" value="change_password">
        <div class="form-row">
            <label>현재 비밀번호</label>
            <input type="password" name="current_password" required autocomplete="current-password">
        </div>
        <div class="form-row">
            <label>새 비밀번호</label>
            <input type="password" name="new_password" required autocomplete="new-password"
                   placeholder="8자 이상 · 대문자 · 숫자 · 특수문자 포함">
        </div>
        <div class="form-row">
            <label>새 비밀번호 확인</label>
            <input type="password" name="new_password_confirm" required autocomplete="new-password">
        </div>
        <button type="submit" class="btn-submit">비밀번호 변경</button>
    </form>
</div>

<?php elseif ($tab === 'orders'): ?>

<?php if (empty($orders)): ?>
<div class="empty-state">
    <div class="empty-icon">📦</div>
    <p>주문 내역이 없습니다.</p>
</div>
<?php else: ?>
<div class="form-box" style="padding:0;overflow:hidden;">
<table class="orders-table">
    <thead>
        <tr>
            <th>주문번호</th>
            <th>날짜</th>
            <th>금액</th>
            <th>상태</th>
            <th style="width:40px;"></th>
        </tr>
    </thead>
    <tbody>
    <?php foreach ($orders as $ord):
        $sid = $statusLabel[$ord['status']] ?? ['label'=>h($ord['status']),'color'=>'#888'];
        $items = $orderItems[$ord['id']] ?? [];
    ?>
        <tr onclick="toggleOrder(<?= (int)$ord['id'] ?>)" id="row-<?= (int)$ord['id'] ?>">
            <td style="font-family:'Bebas Neue',sans-serif;letter-spacing:1px;color:#c8a96e;">#<?= (int)$ord['id'] ?></td>
            <td style="color:#777;font-size:0.82rem;"><?= h(substr($ord['created_at'],0,10)) ?></td>
            <td style="font-weight:700;color:#c0c0cc;"><?= numfmt($ord['total']) ?></td>
            <td>
                <span class="status-badge" style="background:<?= $sid['color'] ?>22;color:<?= $sid['color'] ?>;border:1px solid <?= $sid['color'] ?>44;">
                    <?= h($sid['label']) ?>
                </span>
                <?php if ($ord['status'] === 'awaiting_btc'): ?>
                <a href="/worst/payment_btc.php?id=<?= (int)$ord['id'] ?>" onclick="event.stopPropagation()"
                   style="display:inline-block;margin-left:8px;font-size:0.65rem;letter-spacing:1px;color:#f7931a;border:1px solid #3a2a10;padding:2px 8px;text-decoration:none;vertical-align:middle;transition:all .2s;"
                   onmouseover="this.style.background='#1a0f05'" onmouseout="this.style.background='transparent'">결제하기 →</a>
                <?php endif; ?>
            </td>
            <td style="text-align:center;color:#8888aa;">
                <span class="toggle-icon" id="icon-<?= (int)$ord['id'] ?>">▼</span>
            </td>
        </tr>
        <tr class="order-detail-row" id="detail-<?= (int)$ord['id'] ?>" style="display:none;">
            <td colspan="5">
                <div class="order-items-wrap">
                    <div style="margin-bottom:10px;font-size:0.75rem;color:#9090b0;letter-spacing:1px;">
                        수령인: <span style="color:#999;"><?= h($ord['name'] ?? '') ?></span>
                        &nbsp;·&nbsp;
                        연락처: <span style="color:#999;"><?= h($ord['phone'] ?? '') ?></span>
                        &nbsp;·&nbsp;
                        주소: <span style="color:#999;"><?= h($ord['address'] ?? '') ?></span>
                        <?php if ($ord['memo']): ?>
                        &nbsp;·&nbsp;
                        메모: <span style="color:#999;"><?= h($ord['memo']) ?></span>
                        <?php endif; ?>
                    </div>
                    <?php if (empty($items)): ?>
                    <div style="color:#9898b8;font-size:0.82rem;padding:8px 0;">주문 상품 정보가 없습니다.</div>
                    <?php else: ?>
                    <table>
                        <thead>
                            <tr>
                                <th>상품명</th>
                                <th>단가</th>
                                <th>수량</th>
                                <th style="text-align:right;">소계</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($items as $it): ?>
                            <tr>
                                <td style="color:#bbb;"><?= h($it['product_name']) ?></td>
                                <td><?= numfmt($it['price']) ?></td>
                                <td>x <?= (int)$it['qty'] ?></td>
                                <td style="text-align:right;color:#c8a96e;"><?= numfmt($it['price'] * $it['qty']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                    <?php endif; ?>
                </div>
            </td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
</div>
<?php endif; ?>

<?php endif; ?>

</div>
</div>

<script>
function toggleOrder(id) {
    var row  = document.getElementById('detail-' + id);
    var icon = document.getElementById('icon-' + id);
    var tr   = document.getElementById('row-' + id);
    if (row.style.display === 'none') {
        row.style.display = '';
        icon.style.transform = 'rotate(180deg)';
        icon.style.color = '#c8a96e';
        tr.style.background = '#0a0a14';
    } else {
        row.style.display = 'none';
        icon.style.transform = '';
        icon.style.color = '#333';
        tr.style.background = '';
    }
}
</script>

</body>
</html>
