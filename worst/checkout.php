<?php
require_once __DIR__ . '/gate.php';
require_once __DIR__ . '/db.php';
worst_gate_check();
session_name('worst_session');
session_start();
if (empty($_SESSION['worst_user'])) {
    header('Location: /worst/login.php'); exit;
}
$user = $_SESSION['worst_user'];

function worst_products() {
    return [
        1  => ['name'=>'AK47',                        'price'=>1980000, 'cat'=>'airgun',     'badge'=>'HOT'],
        2  => ['name'=>'M4A1',                         'price'=>2250000, 'cat'=>'airgun',     'badge'=>'NEW'],
        3  => ['name'=>'K2',                           'price'=>2420000, 'cat'=>'airgun',     'badge'=>'BEST'],
        4  => ['name'=>'K2C1',                         'price'=>2680000, 'cat'=>'airgun',     'badge'=>'NEW'],
        5  => ['name'=>'M60',                          'price'=>3150000, 'cat'=>'airgun',     'badge'=>''],
        6  => ['name'=>'K6',                           'price'=>2890000, 'cat'=>'airgun',     'badge'=>'HOT'],
        7  => ['name'=>'Kar98k',                       'price'=>1720000, 'cat'=>'airgun',     'badge'=>'SNIPER'],
        8  => ['name'=>'Glock 17 Gen5',                'price'=>480000,  'cat'=>'airgun',     'badge'=>'NEW'],
        9  => ['name'=>'Desert Eagle .50AE',           'price'=>620000,  'cat'=>'airgun',     'badge'=>'HOT'],
        10 => ['name'=>'0.20g 화이트 BB탄 5000발',    'price'=>89000,   'cat'=>'bb',         'badge'=>'BEST'],
        11 => ['name'=>'0.25g 레귤러 BB탄 3000발',    'price'=>74000,   'cat'=>'bb',         'badge'=>'HOT'],
        12 => ['name'=>'0.28g 헤비 BB탄 2000발',      'price'=>68000,   'cat'=>'bb',         'badge'=>''],
        13 => ['name'=>'0.30g 프리미엄 BB탄 1000발',  'price'=>45000,   'cat'=>'bb',         'badge'=>'NEW'],
        14 => ['name'=>'트레이서 야광 BB탄 1500발',   'price'=>92000,   'cat'=>'bb',         'badge'=>'NEW'],
        15 => ['name'=>'MOLLE 전술 조끼',             'price'=>320000,  'cat'=>'tactical',   'badge'=>'HOT'],
        16 => ['name'=>'전술 레그 홀스터',            'price'=>145000,  'cat'=>'tactical',   'badge'=>'NEW'],
        17 => ['name'=>'FAST 전술 헬멧',              'price'=>280000,  'cat'=>'tactical',   'badge'=>'BEST'],
        18 => ['name'=>'전술 탄창 파우치 3개 세트',   'price'=>95000,   'cat'=>'tactical',   'badge'=>''],
        19 => ['name'=>'T1 레드 도트 사이트',         'price'=>165000,  'cat'=>'tactical',   'badge'=>'NEW'],
        20 => ['name'=>'X300 웨폰 라이트 1000lm',     'price'=>245000,  'cat'=>'tactical',   'badge'=>'HOT'],
        21 => ['name'=>'하이토크 모터 (롱 타입)',      'price'=>85000,   'cat'=>'parts',      'badge'=>'HOT'],
        22 => ['name'=>'M120 업그레이드 스프링',       'price'=>18000,   'cat'=>'parts',      'badge'=>'NEW'],
        23 => ['name'=>'Ver.2 기어박스 완조립',        'price'=>185000,  'cat'=>'parts',      'badge'=>'BEST'],
        24 => ['name'=>'정밀 홉업 고무 3개입',         'price'=>24000,   'cat'=>'parts',      'badge'=>''],
        25 => ['name'=>'6.03mm 스테인리스 이너배럴',  'price'=>65000,   'cat'=>'parts',      'badge'=>'NEW'],
        26 => ['name'=>'풀페이스 메쉬 마스크',         'price'=>95000,   'cat'=>'protection', 'badge'=>'BEST'],
        27 => ['name'=>'ANSI Z87 전술 고글',           'price'=>125000,  'cat'=>'protection', 'badge'=>'HOT'],
        28 => ['name'=>'전술 장갑 (M/L/XL)',           'price'=>75000,   'cat'=>'protection', 'badge'=>'NEW'],
        29 => ['name'=>'전술 무릎 보호대 (1쌍)',       'price'=>89000,   'cat'=>'protection', 'badge'=>'BEST'],
        30 => ['name'=>'전술 팔꿈치 보호대 (1쌍)',     'price'=>79000,   'cat'=>'protection', 'badge'=>''],
    ];
}

$products = worst_products();
$cart     = $_SESSION['worst_cart'] ?? [];

if (empty($cart)) {
    header('Location: /worst/cart.php'); exit;
}

// 테이블 자동 생성 및 컬럼 추가
$pdo = worst_db();
$pdo->exec("CREATE TABLE IF NOT EXISTS worst_orders (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL,
    total BIGINT NOT NULL,
    status VARCHAR(30) DEFAULT 'awaiting_btc',
    name VARCHAR(100),
    phone VARCHAR(30),
    address TEXT,
    memo TEXT,
    btc_address VARCHAR(120),
    btc_amount DECIMAL(16,8),
    btc_txid VARCHAR(200),
    payment_deadline DATETIME,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)");
$pdo->exec("CREATE TABLE IF NOT EXISTS worst_order_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL,
    product_name VARCHAR(200),
    price BIGINT NOT NULL,
    qty INT NOT NULL
)");
// 기존 테이블에 컬럼 추가 (최초 1회)
try { $pdo->exec("ALTER TABLE worst_orders ADD COLUMN btc_address VARCHAR(120)"); } catch(Exception $e){}
try { $pdo->exec("ALTER TABLE worst_orders ADD COLUMN btc_amount DECIMAL(16,8)"); } catch(Exception $e){}
try { $pdo->exec("ALTER TABLE worst_orders ADD COLUMN btc_txid VARCHAR(200)"); } catch(Exception $e){}
try { $pdo->exec("ALTER TABLE worst_orders ADD COLUMN payment_deadline DATETIME"); } catch(Exception $e){}
try { $pdo->exec("ALTER TABLE worst_orders MODIFY COLUMN status VARCHAR(30) DEFAULT 'awaiting_btc'"); } catch(Exception $e){}

// 회원 주소 가져오기
$stmt = $pdo->prepare("SELECT username, zipcode, address, address_detail FROM worst_users WHERE username = ?");
$stmt->execute([$user]);
$userInfo = $stmt->fetch();

// BTC 설정
define('BTC_WALLET', 'bc1qxy2kgdygjrsqtzq2n0yrf2493p83kkfjhx0wlh');
define('BTC_KRW_RATE', 135000000); // 1 BTC = 135,000,000 KRW

function worst_thumb(int $pid): string {
    static $pr = null;
    if (!$pr) $pr = worst_products();
    $cat = $pr[$pid]['cat'] ?? 'airgun';
    if ($cat === 'airgun' && in_array($pid,[8,9])) return '<svg viewBox="0 0 72 72" fill="none"><rect x="10" y="28" width="46" height="16" rx="3" fill="#1a1a2a"/><rect x="40" y="20" width="16" height="8" rx="2" fill="#141420"/><rect x="10" y="38" width="14" height="16" rx="2" fill="#141420"/><rect x="8" y="30" width="5" height="10" rx="1" fill="#0f0f1c"/><rect x="56" y="30" width="6" height="6" rx="1" fill="#0f0f1c"/><circle cx="20" cy="46" r="4" fill="#0f0f1c" stroke="#c8a96e44" stroke-width="1"/></svg>';
    if ($cat === 'airgun') return '<svg viewBox="0 0 72 72" fill="none"><rect x="4" y="32" width="56" height="10" rx="2" fill="#1a1a2a"/><rect x="52" y="26" width="16" height="6" rx="1" fill="#141420"/><rect x="12" y="38" width="18" height="14" rx="3" fill="#141420"/><rect x="60" y="28" width="8" height="4" rx="1" fill="#0f0f1c"/><rect x="30" y="28" width="6" height="4" rx="1" fill="#0f0f1c"/><rect x="30" y="40" width="6" height="4" rx="1" fill="#0f0f1c"/></svg>';
    if ($cat === 'bb') return '<svg viewBox="0 0 72 72" fill="none"><rect x="24" y="10" width="24" height="52" rx="5" fill="#111120"/><rect x="28" y="8" width="16" height="6" rx="3" fill="#0e0e1c"/><rect x="26" y="22" width="20" height="3" rx="1" fill="#c8a96e33"/><circle cx="36" cy="50" r="6" fill="#0a0a18" stroke="#c8a96e44" stroke-width="1"/></svg>';
    if ($cat === 'tactical' && $pid===17) return '<svg viewBox="0 0 72 72" fill="none"><path d="M20 44 Q20 16 36 12 Q52 16 52 44Z" fill="#111120"/><rect x="18" y="42" width="36" height="7" rx="2" fill="#0e0e1c"/><rect x="28" y="12" width="16" height="6" rx="2" fill="#0d0d18"/><rect x="18" y="28" width="5" height="12" rx="1" fill="#0d0d18"/><rect x="49" y="28" width="5" height="12" rx="1" fill="#0d0d18"/></svg>';
    if ($cat === 'tactical') return '<svg viewBox="0 0 72 72" fill="none"><path d="M18 20 Q18 14 36 14 Q54 14 54 20 L58 60 Q36 64 14 60Z" fill="#111120"/><rect x="20" y="30" width="10" height="8" rx="1" fill="#0e0e1c" stroke="#c8a96e33" stroke-width="1"/><rect x="42" y="30" width="10" height="8" rx="1" fill="#0e0e1c" stroke="#c8a96e33" stroke-width="1"/><rect x="20" y="42" width="10" height="8" rx="1" fill="#0e0e1c" stroke="#c8a96e33" stroke-width="1"/><rect x="42" y="42" width="10" height="8" rx="1" fill="#0e0e1c" stroke="#c8a96e33" stroke-width="1"/></svg>';
    if ($cat === 'parts') return '<svg viewBox="0 0 72 72" fill="none"><circle cx="36" cy="36" r="18" fill="#111120" stroke="#c8a96e33" stroke-width="1.5"/><circle cx="36" cy="36" r="8" fill="#0e0e1c" stroke="#c8a96e44" stroke-width="1"/><rect x="34" y="14" width="4" height="8" rx="2" fill="#1a1a2a"/><rect x="34" y="50" width="4" height="8" rx="2" fill="#1a1a2a"/><rect x="14" y="34" width="8" height="4" rx="2" fill="#1a1a2a"/><rect x="50" y="34" width="8" height="4" rx="2" fill="#1a1a2a"/></svg>';
    return '<svg viewBox="0 0 72 72" fill="none"><path d="M36 10 L58 20 L58 40 Q58 58 36 64 Q14 58 14 40 L14 20Z" fill="#111120" stroke="#c8a96e33" stroke-width="1.5"/><path d="M36 20 L50 28 L50 42 Q50 54 36 58 Q22 54 22 42 L22 28Z" fill="#0e0e1c"/><circle cx="36" cy="38" r="6" fill="#0a0a18" stroke="#c8a96e55" stroke-width="1"/></svg>';
}

// CSRF 토큰 생성
if (empty($_SESSION['worst_csrf'])) {
    $_SESSION['worst_csrf'] = bin2hex(random_bytes(32));
}
$csrf_token = $_SESSION['worst_csrf'];

$error = '';

// POST 처리
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // CSRF 검증
    if (!hash_equals($csrf_token, $_POST['_csrf'] ?? '')) {
        $error = '보안 토큰이 유효하지 않습니다. 페이지를 새로고침해주세요.';
    } else {
        $name    = trim($_POST['name']    ?? '');
        $phone   = trim($_POST['phone']   ?? '');
        $address = trim($_POST['address'] ?? '');
        $memo    = trim($_POST['memo']    ?? '');

        if ($name === '' || $phone === '' || $address === '') {
            $error = '이름, 연락처, 주소는 필수 입력 항목입니다.';
        } else {
            // 총액 계산
            $total = 0;
            $validItems = [];
            foreach ($cart as $pid => $qty) {
                $pid = (int)$pid;
                if (!isset($products[$pid])) continue;
                $qty = max(1, (int)$qty);
                $total += $products[$pid]['price'] * $qty;
                $validItems[$pid] = $qty;
            }
            if ($total < 50000) $total += 3000;

            // BTC 금액 계산
            $btcAmount  = round($total / BTC_KRW_RATE, 8);
            $btcAddress = BTC_WALLET;
            $deadline   = date('Y-m-d H:i:s', strtotime('+30 minutes'));

            // 주문 INSERT
            $stmt = $pdo->prepare(
                "INSERT INTO worst_orders (username, total, status, name, phone, address, memo, btc_address, btc_amount, payment_deadline)
                 VALUES (?, ?, 'awaiting_btc', ?, ?, ?, ?, ?, ?, ?)"
            );
            $stmt->execute([$user, $total, $name, $phone, $address, $memo, $btcAddress, $btcAmount, $deadline]);
            $orderId = (int)$pdo->lastInsertId();

            // 주문 아이템 INSERT
            $stmtItem = $pdo->prepare(
                "INSERT INTO worst_order_items (order_id, product_name, price, qty) VALUES (?, ?, ?, ?)"
            );
            foreach ($validItems as $pid => $qty) {
                $stmtItem->execute([$orderId, $products[$pid]['name'], $products[$pid]['price'], $qty]);
            }

            // 카트 비우기
            unset($_SESSION['worst_cart']);

            header('Location: /worst/payment_btc.php?id=' . $orderId); exit;
        }
    }
}

// 총액 계산 (화면용)
$total = 0;
foreach ($cart as $pid => $qty) {
    $pid = (int)$pid;
    if (!isset($products[$pid])) continue;
    $total += $products[$pid]['price'] * (int)$qty;
}
$shipping   = $total >= 50000 ? 0 : 3000;
$grandTotal = $total + $shipping;
$btcPreview = round($grandTotal / BTC_KRW_RATE, 8);
$cartCount  = array_sum($cart);

// 주소 기본값
$defaultAddress = '';
if ($userInfo) {
    $parts = array_filter([
        $userInfo['zipcode']        ?? '',
        $userInfo['address']        ?? '',
        $userInfo['address_detail'] ?? '',
    ]);
    $defaultAddress = implode(' ', $parts);
}
?>
<!DOCTYPE html>
<html lang="ko">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>WORST · 주문하기</title>
<link href="https://fonts.googleapis.com/css2?family=Noto+Sans+KR:wght@300;400;700;900&family=Bebas+Neue&display=swap" rel="stylesheet">
<style>
*{margin:0;padding:0;box-sizing:border-box;}
body{background:#060608;color:#c0c0c0;font-family:'Noto Sans KR',sans-serif;min-height:100vh;}

.top-bar{background:#03030a;border-bottom:1px solid #0f0f18;padding:7px 0;text-align:center;font-size:0.72rem;color:#9090a8;letter-spacing:3px;text-transform:uppercase;}
.top-bar span{color:#c8a96e;}

header{background:rgba(4,4,10,0.97);border-bottom:1px solid #10101a;padding:16px 52px;display:flex;justify-content:space-between;align-items:center;position:sticky;top:0;z-index:100;backdrop-filter:blur(10px);}
.logo{font-family:'Bebas Neue',sans-serif;font-size:2rem;letter-spacing:8px;color:#fff;text-decoration:none;position:relative;}
.logo::after{content:'';position:absolute;bottom:-3px;left:0;width:100%;height:1px;background:linear-gradient(90deg,#c8a96e,transparent);}
.logo span{color:#c8a96e;}
nav{display:flex;align-items:center;gap:32px;}
nav a{color:#aaaacc;text-decoration:none;font-size:0.78rem;letter-spacing:2px;text-transform:uppercase;transition:color .2s;position:relative;}
nav a:hover{color:#c8a96e;}
.user-info{font-size:0.78rem;color:#9090a8;display:flex;align-items:center;gap:18px;}
.user-info strong{color:#c8a96e;}
.logout-btn{color:#9090a8;text-decoration:none;font-size:0.72rem;border:1px solid #2a2a3e;padding:5px 14px;letter-spacing:1px;transition:all .2s;}
.logout-btn:hover{border-color:#c8a96e;color:#c8a96e;}
.cart-icon{color:#aaaacc;text-decoration:none;font-size:0.78rem;letter-spacing:1px;display:flex;align-items:center;gap:6px;transition:color .2s;}
.cart-icon:hover{color:#c8a96e;}
.cart-count{background:#c8a96e;color:#06060a;font-size:0.6rem;font-weight:900;padding:2px 6px;border-radius:10px;min-width:18px;text-align:center;}

.page-wrap{max-width:1200px;margin:0 auto;padding:64px 32px 120px;}
.page-tag{font-size:0.65rem;letter-spacing:5px;text-transform:uppercase;color:#c8a96e;margin-bottom:12px;display:flex;align-items:center;gap:12px;}
.page-tag::after{content:'';flex:1;height:1px;background:linear-gradient(90deg,#1a1a2a,transparent);max-width:120px;}
.page-heading{font-family:'Bebas Neue',sans-serif;font-size:2.8rem;color:#fff;margin-bottom:52px;letter-spacing:3px;}

/* 결제 방법 배너 */
.payment-method-bar{background:#07070e;border:1px solid #1a1a14;border-left:3px solid #f7931a;padding:14px 22px;margin-bottom:40px;display:flex;align-items:center;gap:16px;}
.btc-icon{font-size:1.5rem;line-height:1;}
.payment-method-bar .pm-label{font-size:0.62rem;letter-spacing:3px;text-transform:uppercase;color:#aaaacc;margin-bottom:3px;}
.payment-method-bar .pm-value{font-family:'Bebas Neue',sans-serif;font-size:1.1rem;color:#f7931a;letter-spacing:2px;}
.pm-note{margin-left:auto;font-size:0.72rem;color:#9090a8;text-align:right;line-height:1.6;}

.checkout-layout{display:grid;grid-template-columns:1fr 400px;gap:48px;align-items:start;}
@media(max-width:900px){.checkout-layout{grid-template-columns:1fr;}}

.form-section-title{font-family:'Bebas Neue',sans-serif;font-size:1.3rem;color:#fff;letter-spacing:3px;margin-bottom:24px;padding-bottom:12px;border-bottom:1px solid #1a1a2e;}
.form-group{margin-bottom:20px;}
.form-label{display:block;font-size:0.72rem;letter-spacing:2px;text-transform:uppercase;color:#9090b8;margin-bottom:8px;}
.form-label .req{color:#c8a96e;margin-left:2px;}
.form-control{width:100%;background:#0a0a14;border:1px solid #20203a;color:#e0e0f0;padding:12px 16px;font-family:'Noto Sans KR',sans-serif;font-size:0.9rem;outline:none;transition:border-color .2s;}
.form-control:focus{border-color:#c8a96e;}
.form-control::placeholder{color:#4a4a6a;}
textarea.form-control{resize:vertical;min-height:90px;}

.error-msg{background:#1a0808;border:1px solid #3a1010;color:#e06060;padding:12px 18px;font-size:0.82rem;margin-bottom:28px;letter-spacing:1px;}

/* 주문 요약 */
.order-summary{background:#07070e;border:1px solid #1a1a2e;padding:32px;}
.summary-title{font-family:'Bebas Neue',sans-serif;font-size:1.3rem;color:#fff;letter-spacing:3px;margin-bottom:24px;padding-bottom:12px;border-bottom:1px solid #1a1a2e;}
.summary-item{display:flex;justify-content:space-between;align-items:center;padding:12px 0;border-bottom:1px solid #111124;gap:12px;}
.summary-item-left{display:flex;align-items:center;gap:12px;flex:1;min-width:0;}
.sum-thumb{width:52px;height:52px;background:#050510;border:1px solid #1a1a2e;flex-shrink:0;display:flex;align-items:center;justify-content:center;}
.sum-thumb svg{width:46px;height:46px;}
.item-info{flex:1;min-width:0;}
.item-name{font-size:0.82rem;color:#d8d8e8;line-height:1.4;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;}
.item-qty{font-size:0.7rem;color:#8888aa;margin-top:3px;}
.item-price{font-family:'Bebas Neue',sans-serif;font-size:1rem;color:#c8a96e;letter-spacing:1px;white-space:nowrap;}
.summary-divider{border:none;border-top:1px solid #1a1a2e;margin:16px 0;}
.summary-subtotal{display:flex;justify-content:space-between;align-items:center;padding:8px 0;font-size:0.82rem;color:#9090b8;}
.summary-grand{display:flex;justify-content:space-between;align-items:center;padding:18px 0 0;margin-top:8px;border-top:2px solid #c8a96e;}
.grand-label{font-family:'Bebas Neue',sans-serif;font-size:1.1rem;color:#fff;letter-spacing:3px;}
.grand-price{font-family:'Bebas Neue',sans-serif;font-size:1.6rem;color:#c8a96e;letter-spacing:2px;}

/* BTC 환산 */
.btc-equiv{background:#0a0a10;border:1px solid #2a2010;padding:14px 16px;margin-top:14px;display:flex;justify-content:space-between;align-items:center;}
.btc-equiv-label{font-size:0.65rem;letter-spacing:2px;text-transform:uppercase;color:#aa8850;}
.btc-equiv-value{font-family:'Bebas Neue',sans-serif;font-size:1.1rem;color:#f7931a;letter-spacing:2px;}

.btn-submit{width:100%;background:#f7931a;color:#060608;padding:16px 0;font-weight:900;font-size:0.82rem;letter-spacing:4px;text-transform:uppercase;border:none;cursor:pointer;font-family:'Noto Sans KR',sans-serif;margin-top:24px;transition:all .2s;display:flex;align-items:center;justify-content:center;gap:10px;}
.btn-submit:hover{background:#d4780e;}
.btn-back{display:inline-block;margin-top:14px;color:#7878a0;text-decoration:none;font-size:0.72rem;letter-spacing:2px;text-transform:uppercase;transition:color .2s;text-align:center;width:100%;}
.btn-back:hover{color:#c8a96e;}

footer{border-top:1px solid #1a1a2e;padding:40px 52px;text-align:center;font-size:0.7rem;color:#6666888;letter-spacing:2px;text-transform:uppercase;}
footer span{color:#c8a96e;}
</style>
</head>
<body>

<div class="top-bar"><span>FREE SHIPPING</span> 5만원 이상 &nbsp;·&nbsp; <span>SAME DAY</span> 당일 출고 &nbsp;·&nbsp; <span>AUTHENTIC</span> 정품 보증</div>
<header>
    <a href="/worst/index.php" class="logo">WORST<span>.</span></a>
    <nav>
        <a href="/worst/index.php">홈</a>
        <a href="/worst/index.php?cat=airgun">에어건</a>
        <a href="/worst/index.php?cat=bb">비비탄</a>
        <a href="/worst/index.php?cat=tactical">전술장비</a>
    </nav>
    <div class="user-info">
        <a href="/worst/cart.php" class="cart-icon">
            &#128722;
            <?php if ($cartCount > 0): ?>
                <span class="cart-count"><?= $cartCount ?></span>
            <?php endif; ?>
        </a>
        <strong><?= htmlspecialchars($user) ?></strong>
        <a href="/worst/logout.php" class="logout-btn">LOGOUT</a>
    </div>
</header>

<div class="page-wrap">
    <div class="page-tag">WORST STORE</div>
    <h1 class="page-heading">CHECKOUT</h1>

    <!-- 결제 방법 표시 -->
    <div class="payment-method-bar">
        <div class="btc-icon">₿</div>
        <div>
            <div class="pm-label">결제 방법</div>
            <div class="pm-value">Bitcoin (BTC) Only</div>
        </div>
        <div class="pm-note">주문 후 30분 이내 입금<br>미입금 시 자동 취소</div>
    </div>

    <?php if ($error): ?>
    <div class="error-msg"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <form method="POST" action="/worst/checkout.php">
    <input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrf_token) ?>">
    <div class="checkout-layout">

        <!-- 왼쪽: 배송 정보 -->
        <div>
            <div class="form-section-title">SHIPPING INFORMATION</div>

            <div class="form-group">
                <label class="form-label">이름 <span class="req">*</span></label>
                <input type="text" name="name" class="form-control"
                    placeholder="수령인 이름"
                    value="<?= htmlspecialchars($_POST['name'] ?? '') ?>"
                    maxlength="100">
            </div>

            <div class="form-group">
                <label class="form-label">연락처 <span class="req">*</span></label>
                <input type="text" name="phone" class="form-control"
                    placeholder="010-0000-0000"
                    value="<?= htmlspecialchars($_POST['phone'] ?? '') ?>"
                    maxlength="30">
            </div>

            <div class="form-group">
                <label class="form-label">배송 주소 <span class="req">*</span></label>
                <input type="text" name="address" class="form-control"
                    placeholder="배송받을 주소를 입력하세요"
                    value="<?= htmlspecialchars($_POST['address'] ?? $defaultAddress) ?>"
                    maxlength="300">
            </div>

            <div class="form-group">
                <label class="form-label">배송 메모</label>
                <textarea name="memo" class="form-control" placeholder="배송 시 요청사항 (선택)"><?= htmlspecialchars($_POST['memo'] ?? '') ?></textarea>
            </div>
        </div>

        <!-- 오른쪽: 주문 요약 -->
        <div>
            <div class="order-summary">
                <div class="summary-title">ORDER SUMMARY</div>

                <?php foreach ($cart as $pid => $qty):
                    $pid = (int)$pid;
                    if (!isset($products[$pid])) continue;
                    $p = $products[$pid];
                ?>
                <div class="summary-item">
                    <div class="summary-item-left">
                        <div class="sum-thumb"><?= worst_thumb($pid) ?></div>
                        <div class="item-info">
                            <div class="item-name"><?= htmlspecialchars($p['name']) ?></div>
                            <div class="item-qty">수량 <?= (int)$qty ?>개</div>
                        </div>
                    </div>
                    <div class="item-price">&#8361; <?= number_format($p['price'] * (int)$qty) ?></div>
                </div>
                <?php endforeach; ?>

                <hr class="summary-divider">

                <div class="summary-subtotal">
                    <span>상품 합계</span>
                    <span>&#8361; <?= number_format($total) ?></span>
                </div>
                <div class="summary-subtotal">
                    <span>배송비</span>
                    <span><?= $shipping === 0 ? '<span style="color:#c8a96e;">무료</span>' : '&#8361; ' . number_format($shipping) ?></span>
                </div>

                <div class="summary-grand">
                    <span class="grand-label">TOTAL</span>
                    <span class="grand-price">&#8361; <?= number_format($grandTotal) ?></span>
                </div>

                <div class="btc-equiv">
                    <span class="btc-equiv-label">≈ BTC 환산</span>
                    <span class="btc-equiv-value">₿ <?= number_format($btcPreview, 8) ?></span>
                </div>

                <button type="submit" class="btn-submit">
                    <span style="font-size:1.1rem;">₿</span> Bitcoin으로 결제
                </button>
                <a href="/worst/cart.php" class="btn-back">&#8592; 장바구니로 돌아가기</a>
            </div>
        </div>

    </div>
    </form>
</div>

<footer><span>WORST</span> &copy; 2024 &nbsp;·&nbsp; ALL RIGHTS RESERVED</footer>
</body>
</html>
