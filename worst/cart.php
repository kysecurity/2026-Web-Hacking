<?php
require_once __DIR__ . '/gate.php';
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

// 카트 액션 처리
if (isset($_GET['add'])) {
    $id = (int)$_GET['add'];
    if (isset($products[$id])) {
        if (!isset($_SESSION['worst_cart'])) $_SESSION['worst_cart'] = [];
        $_SESSION['worst_cart'][$id] = ($_SESSION['worst_cart'][$id] ?? 0) + 1;
    }
    header('Location: /worst/cart.php'); exit;
}

if (isset($_GET['remove'])) {
    $id = (int)$_GET['remove'];
    unset($_SESSION['worst_cart'][$id]);
    header('Location: /worst/cart.php'); exit;
}

if (isset($_GET['qty'], $_GET['n'])) {
    $id  = (int)$_GET['qty'];
    $qty = (int)$_GET['n'];
    if ($qty <= 0) {
        unset($_SESSION['worst_cart'][$id]);
    } elseif (isset($products[$id])) {
        if (!isset($_SESSION['worst_cart'])) $_SESSION['worst_cart'] = [];
        $_SESSION['worst_cart'][$id] = min($qty, 99);
    }
    header('Location: /worst/cart.php'); exit;
}

$cart  = $_SESSION['worst_cart'] ?? [];
$total = 0;
$cartCount = array_sum($cart);

function worst_thumb(int $pid): string {
    $products = worst_products();
    $cat = $products[$pid]['cat'] ?? 'airgun';

    // 에어건 (권총형: 8,9)
    if ($cat === 'airgun' && in_array($pid, [8,9])) {
        return '<svg viewBox="0 0 72 72" fill="none" xmlns="http://www.w3.org/2000/svg">
          <rect x="10" y="28" width="46" height="16" rx="3" fill="#1a1a2a"/>
          <rect x="40" y="20" width="16" height="8" rx="2" fill="#141420"/>
          <rect x="10" y="38" width="14" height="16" rx="2" fill="#141420"/>
          <rect x="8" y="30" width="5" height="10" rx="1" fill="#0f0f1c"/>
          <rect x="56" y="30" width="6" height="6" rx="1" fill="#0f0f1c"/>
          <circle cx="20" cy="46" r="4" fill="#0f0f1c" stroke="#c8a96e44" stroke-width="1"/>
        </svg>';
    }
    // 에어건 (소총형: 1-7)
    if ($cat === 'airgun') {
        return '<svg viewBox="0 0 72 72" fill="none" xmlns="http://www.w3.org/2000/svg">
          <rect x="4" y="32" width="56" height="10" rx="2" fill="#1a1a2a"/>
          <rect x="52" y="26" width="16" height="6" rx="1" fill="#141420"/>
          <rect x="12" y="38" width="18" height="14" rx="3" fill="#141420"/>
          <rect x="60" y="28" width="8" height="4" rx="1" fill="#0f0f1c"/>
          <rect x="4" y="34" width="14" height="6" rx="1" fill="#111120"/>
          <rect x="30" y="28" width="6" height="4" rx="1" fill="#0f0f1c"/>
          <rect x="30" y="40" width="6" height="4" rx="1" fill="#0f0f1c"/>
        </svg>';
    }
    // BB탄
    if ($cat === 'bb') {
        return '<svg viewBox="0 0 72 72" fill="none" xmlns="http://www.w3.org/2000/svg">
          <rect x="24" y="10" width="24" height="52" rx="5" fill="#111120"/>
          <rect x="28" y="8" width="16" height="6" rx="3" fill="#0e0e1c"/>
          <rect x="26" y="22" width="20" height="3" rx="1" fill="#c8a96e33"/>
          <circle cx="36" cy="50" r="6" fill="#0a0a18" stroke="#c8a96e44" stroke-width="1"/>
          <circle cx="36" cy="50" r="2" fill="#c8a96e66"/>
          <rect x="26" y="14" width="20" height="2" rx="1" fill="#1e1e30"/>
        </svg>';
    }
    // 전술장비
    if ($cat === 'tactical') {
        if ($pid === 15) { // MOLLE 조끼
            return '<svg viewBox="0 0 72 72" fill="none" xmlns="http://www.w3.org/2000/svg">
              <path d="M18 20 Q18 14 36 14 Q54 14 54 20 L58 60 Q36 64 14 60Z" fill="#111120"/>
              <rect x="20" y="30" width="10" height="8" rx="1" fill="#0e0e1c" stroke="#c8a96e33" stroke-width="1"/>
              <rect x="42" y="30" width="10" height="8" rx="1" fill="#0e0e1c" stroke="#c8a96e33" stroke-width="1"/>
              <rect x="20" y="42" width="10" height="8" rx="1" fill="#0e0e1c" stroke="#c8a96e33" stroke-width="1"/>
              <rect x="42" y="42" width="10" height="8" rx="1" fill="#0e0e1c" stroke="#c8a96e33" stroke-width="1"/>
            </svg>';
        }
        if ($pid === 17) { // FAST 헬멧
            return '<svg viewBox="0 0 72 72" fill="none" xmlns="http://www.w3.org/2000/svg">
              <path d="M20 44 Q20 16 36 12 Q52 16 52 44Z" fill="#111120"/>
              <rect x="18" y="42" width="36" height="7" rx="2" fill="#0e0e1c"/>
              <rect x="28" y="12" width="16" height="6" rx="2" fill="#0d0d18"/>
              <rect x="18" y="28" width="5" height="12" rx="1" fill="#0d0d18"/>
              <rect x="49" y="28" width="5" height="12" rx="1" fill="#0d0d18"/>
            </svg>';
        }
        // 기타 전술장비
        return '<svg viewBox="0 0 72 72" fill="none" xmlns="http://www.w3.org/2000/svg">
          <rect x="16" y="18" width="40" height="36" rx="3" fill="#111120"/>
          <rect x="20" y="24" width="12" height="10" rx="1" fill="#0e0e1c" stroke="#c8a96e33" stroke-width="1"/>
          <rect x="40" y="24" width="12" height="10" rx="1" fill="#0e0e1c" stroke="#c8a96e33" stroke-width="1"/>
          <rect x="20" y="38" width="32" height="8" rx="1" fill="#0e0e1c" stroke="#c8a96e33" stroke-width="1"/>
        </svg>';
    }
    // 파츠
    if ($cat === 'parts') {
        return '<svg viewBox="0 0 72 72" fill="none" xmlns="http://www.w3.org/2000/svg">
          <circle cx="36" cy="36" r="18" fill="#111120" stroke="#c8a96e33" stroke-width="1.5"/>
          <circle cx="36" cy="36" r="8" fill="#0e0e1c" stroke="#c8a96e44" stroke-width="1"/>
          <rect x="34" y="14" width="4" height="8" rx="2" fill="#1a1a2a"/>
          <rect x="34" y="50" width="4" height="8" rx="2" fill="#1a1a2a"/>
          <rect x="14" y="34" width="8" height="4" rx="2" fill="#1a1a2a"/>
          <rect x="50" y="34" width="8" height="4" rx="2" fill="#1a1a2a"/>
        </svg>';
    }
    // 보호장비
    return '<svg viewBox="0 0 72 72" fill="none" xmlns="http://www.w3.org/2000/svg">
      <path d="M36 10 L58 20 L58 40 Q58 58 36 64 Q14 58 14 40 L14 20Z" fill="#111120" stroke="#c8a96e33" stroke-width="1.5"/>
      <path d="M36 20 L50 28 L50 42 Q50 54 36 58 Q22 54 22 42 L22 28Z" fill="#0e0e1c"/>
      <circle cx="36" cy="38" r="6" fill="#0a0a18" stroke="#c8a96e55" stroke-width="1"/>
    </svg>';
}
?>
<!DOCTYPE html>
<html lang="ko">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>WORST · 장바구니</title>
<link href="https://fonts.googleapis.com/css2?family=Noto+Sans+KR:wght@300;400;700;900&family=Bebas+Neue&display=swap" rel="stylesheet">
<style>
*{margin:0;padding:0;box-sizing:border-box;}
body{background:#060608;color:#c0c0c0;font-family:'Noto Sans KR',sans-serif;min-height:100vh;}

.top-bar{background:#03030a;border-bottom:1px solid #0f0f18;padding:7px 0;text-align:center;font-size:0.72rem;color:#a0a0bc;letter-spacing:3px;text-transform:uppercase;}
.top-bar span{color:#c8a96e;}

header{background:rgba(4,4,10,0.97);border-bottom:1px solid #10101a;padding:16px 52px;display:flex;justify-content:space-between;align-items:center;position:sticky;top:0;z-index:100;backdrop-filter:blur(10px);}
.logo{font-family:'Bebas Neue',sans-serif;font-size:2rem;letter-spacing:8px;color:#fff;text-decoration:none;position:relative;}
.logo::after{content:'';position:absolute;bottom:-3px;left:0;width:100%;height:1px;background:linear-gradient(90deg,#c8a96e,transparent);}
.logo span{color:#c8a96e;}
nav{display:flex;align-items:center;gap:32px;}
nav a{color:#aaaacc;text-decoration:none;font-size:0.78rem;letter-spacing:2px;text-transform:uppercase;transition:color .2s;position:relative;}
nav a:hover{color:#c8a96e;}
nav a::after{content:'';position:absolute;bottom:-4px;left:0;width:0;height:1px;background:#c8a96e;transition:width .2s;}
nav a:hover::after{width:100%;}
.user-info{font-size:0.78rem;color:#9898b8;display:flex;align-items:center;gap:18px;}
.user-info strong{color:#c8a96e;}
.logout-btn{color:#8888aa;text-decoration:none;font-size:0.72rem;border:1px solid #1a1a2a;padding:5px 14px;letter-spacing:1px;transition:all .2s;}
.logout-btn:hover{border-color:#c8a96e;color:#c8a96e;}
.cart-icon{color:#aaaacc;text-decoration:none;font-size:0.78rem;letter-spacing:1px;display:flex;align-items:center;gap:6px;transition:color .2s;}
.cart-icon:hover{color:#c8a96e;}
.cart-count{background:#c8a96e;color:#06060a;font-size:0.6rem;font-weight:900;padding:2px 6px;border-radius:10px;min-width:18px;text-align:center;}

/* 페이지 */
.page-wrap{max-width:1100px;margin:0 auto;padding:64px 32px 120px;}
.page-tag{font-size:0.65rem;letter-spacing:5px;text-transform:uppercase;color:#c8a96e;margin-bottom:12px;display:flex;align-items:center;gap:12px;}
.page-tag::after{content:'';flex:1;height:1px;background:linear-gradient(90deg,#1a1a2a,transparent);max-width:120px;}
.page-heading{font-family:'Bebas Neue',sans-serif;font-size:2.8rem;color:#fff;margin-bottom:52px;letter-spacing:3px;}

/* 카트 테이블 */
.cart-table{width:100%;border-collapse:collapse;margin-bottom:40px;}
.cart-table thead th{font-size:0.65rem;letter-spacing:3px;text-transform:uppercase;color:#9090b0;border-bottom:1px solid #0d0d18;padding:12px 16px;text-align:left;font-weight:400;}
.cart-table thead th.align-right{text-align:right;}
.cart-table tbody tr{border-bottom:1px solid #09090f;transition:background .2s;}
.cart-table tbody tr:hover{background:#07070e;}
.cart-table tbody td{padding:18px 16px;vertical-align:middle;}
.product-cell{display:flex;align-items:center;gap:18px;}
.product-thumb{width:80px;height:80px;background:#050510;border:1px solid #0d0d1a;flex-shrink:0;display:flex;align-items:center;justify-content:center;overflow:hidden;}
.product-thumb svg{width:72px;height:72px;}
.product-name{font-size:0.95rem;font-weight:700;color:#c0c0cc;}
.product-cat{font-size:0.68rem;letter-spacing:2px;text-transform:uppercase;color:#9898b8;margin-top:4px;}
.price-cell{font-family:'Bebas Neue',sans-serif;font-size:1.1rem;color:#c8a96e;letter-spacing:1px;white-space:nowrap;}
.subtotal-cell{font-family:'Bebas Neue',sans-serif;font-size:1.1rem;color:#fff;letter-spacing:1px;text-align:right;white-space:nowrap;}

/* 수량 컨트롤 */
.qty-control{display:flex;align-items:center;gap:0;border:1px solid #141420;}
.qty-btn{background:#07070e;color:#aaaacc;border:none;width:30px;height:34px;cursor:pointer;font-size:1rem;display:flex;align-items:center;justify-content:center;transition:all .2s;text-decoration:none;}
.qty-btn:hover{background:#0c0c16;color:#c8a96e;}
.qty-num{background:#04040c;color:#c0c0c0;width:40px;height:34px;display:flex;align-items:center;justify-content:center;font-size:0.88rem;font-weight:700;border-left:1px solid #141420;border-right:1px solid #141420;}
.remove-btn{color:#8888aa;text-decoration:none;font-size:0.7rem;letter-spacing:1px;text-transform:uppercase;border:1px solid #141420;padding:5px 12px;transition:all .2s;display:inline-block;margin-left:12px;}
.remove-btn:hover{border-color:#8b2222;color:#c05050;}

/* 요약 박스 */
.cart-summary{background:#07070e;border:1px solid #0d0d18;padding:36px 40px;max-width:420px;margin-left:auto;}
.summary-row{display:flex;justify-content:space-between;align-items:center;padding:10px 0;border-bottom:1px solid #09090f;font-size:0.82rem;color:#9898bc;}
.summary-row:last-of-type{border-bottom:none;}
.summary-total{display:flex;justify-content:space-between;align-items:center;padding:18px 0 0;margin-top:8px;border-top:2px solid #c8a96e;}
.summary-total-label{font-family:'Bebas Neue',sans-serif;font-size:1.2rem;color:#fff;letter-spacing:3px;}
.summary-total-price{font-family:'Bebas Neue',sans-serif;font-size:1.8rem;color:#c8a96e;letter-spacing:2px;}

/* 하단 버튼 영역 */
.cart-actions{display:flex;justify-content:space-between;align-items:center;margin-top:28px;flex-wrap:wrap;gap:14px;}
.btn-continue{border:1px solid #1a1a2a;color:#9090b0;padding:14px 36px;font-size:0.75rem;letter-spacing:3px;text-transform:uppercase;text-decoration:none;transition:all .2s;}
.btn-continue:hover{border-color:#9090b0;color:#999;}
.btn-checkout{background:#c8a96e;color:#06060a;padding:14px 48px;font-weight:900;font-size:0.78rem;letter-spacing:3px;text-transform:uppercase;text-decoration:none;transition:all .2s;border:1px solid #c8a96e;display:inline-block;}
.btn-checkout:hover{background:transparent;color:#c8a96e;}

/* 빈 카트 */
.empty-cart{text-align:center;padding:100px 20px;}
.empty-icon{font-size:4rem;margin-bottom:24px;opacity:.2;}
.empty-title{font-family:'Bebas Neue',sans-serif;font-size:2rem;color:#fff;letter-spacing:4px;margin-bottom:14px;}
.empty-sub{font-size:0.85rem;color:#9090b0;margin-bottom:40px;line-height:2;}
.btn-shop{background:#c8a96e;color:#06060a;padding:14px 44px;font-weight:900;font-size:0.78rem;letter-spacing:3px;text-transform:uppercase;text-decoration:none;transition:all .2s;border:1px solid #c8a96e;display:inline-block;}
.btn-shop:hover{background:transparent;color:#c8a96e;}

footer{border-top:1px solid #0d0d18;padding:40px 52px;text-align:center;font-size:0.7rem;color:#8888aa;letter-spacing:2px;text-transform:uppercase;}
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
    <h1 class="page-heading">SHOPPING CART</h1>

    <?php if (empty($cart)): ?>
    <div class="empty-cart">
        <div class="empty-icon">&#128722;</div>
        <div class="empty-title">YOUR CART IS EMPTY</div>
        <p class="empty-sub">아직 장바구니에 담긴 상품이 없습니다.<br>WORST 스토어에서 원하는 장비를 찾아보세요.</p>
        <a href="/worst/index.php" class="btn-shop">SHOP NOW</a>
    </div>
    <?php else: ?>

    <table class="cart-table">
        <thead>
            <tr>
                <th>상품</th>
                <th>단가</th>
                <th>수량</th>
                <th class="align-right">소계</th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($cart as $pid => $qty):
            $pid = (int)$pid;
            if (!isset($products[$pid])) continue;
            $p       = $products[$pid];
            $subtotal = $p['price'] * $qty;
            $total   += $subtotal;
        ?>
            <tr>
                <td>
                    <div class="product-cell">
                        <div class="product-thumb"><?= worst_thumb($pid) ?></div>
                        <div>
                            <div class="product-name"><?= htmlspecialchars($p['name']) ?></div>
                            <div class="product-cat"><?= htmlspecialchars($p['cat']) ?></div>
                        </div>
                    </div>
                </td>
                <td class="price-cell">&#8361; <?= number_format($p['price']) ?></td>
                <td>
                    <div style="display:flex;align-items:center;">
                        <div class="qty-control">
                            <a href="/worst/cart.php?qty=<?= $pid ?>&n=<?= $qty - 1 ?>" class="qty-btn">&#8722;</a>
                            <div class="qty-num"><?= $qty ?></div>
                            <a href="/worst/cart.php?qty=<?= $pid ?>&n=<?= $qty + 1 ?>" class="qty-btn">&#43;</a>
                        </div>
                        <a href="/worst/cart.php?remove=<?= $pid ?>" class="remove-btn">REMOVE</a>
                    </div>
                </td>
                <td class="subtotal-cell">&#8361; <?= number_format($subtotal) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>

    <div class="cart-summary">
        <div class="summary-row">
            <span>상품 합계</span>
            <span>&#8361; <?= number_format($total) ?></span>
        </div>
        <div class="summary-row">
            <span>배송비</span>
            <span><?= $total >= 50000 ? '<span style="color:#c8a96e;">무료</span>' : '&#8361; 3,000' ?></span>
        </div>
        <div class="summary-total">
            <span class="summary-total-label">TOTAL</span>
            <span class="summary-total-price">&#8361; <?= number_format($total >= 50000 ? $total : $total + 3000) ?></span>
        </div>
        <div class="cart-actions">
            <a href="/worst/index.php" class="btn-continue">&#8592; CONTINUE SHOPPING</a>
            <a href="/worst/checkout.php" class="btn-checkout">ORDER NOW</a>
        </div>
    </div>

    <?php endif; ?>
</div>

<footer><span>WORST</span> &copy; 2024 &nbsp;·&nbsp; ALL RIGHTS RESERVED</footer>
</body>
</html>
