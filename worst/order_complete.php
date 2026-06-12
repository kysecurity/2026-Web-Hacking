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
$pdo      = worst_db();

$orderId = (int)($_GET['id'] ?? 0);
if (!$orderId) { header('Location: /worst/index.php'); exit; }

// 본인 주문인지 확인
$stmt = $pdo->prepare("SELECT * FROM worst_orders WHERE id=? AND username=? LIMIT 1");
$stmt->execute([$orderId, $username]);
$order = $stmt->fetch();
if (!$order) { header('Location: /worst/index.php'); exit; }

// 주문 아이템
$stmt2 = $pdo->prepare("SELECT * FROM worst_order_items WHERE order_id=?");
$stmt2->execute([$orderId]);
$items = $stmt2->fetchAll();

// 예상 배송일 (주문일 + 3영업일)
$deliveryDate = date('Y년 n월 j일', strtotime($order['created_at']) + 3 * 86400);

$cartCount = array_sum($_SESSION['worst_cart'] ?? []);
?>
<!DOCTYPE html>
<html lang="ko">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>WORST · 주문 완료</title>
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
.mypage-link{color:#aaaacc;text-decoration:none;font-size:0.72rem;letter-spacing:1px;text-transform:uppercase;transition:color .2s;}
.mypage-link:hover{color:#c8a96e;}
.logout-btn{color:#8888aa;text-decoration:none;font-size:0.72rem;border:1px solid #1a1a2a;padding:5px 14px;letter-spacing:1px;transition:all .2s;}
.logout-btn:hover{border-color:#c8a96e;color:#c8a96e;}
.cart-icon{color:#aaaacc;text-decoration:none;font-size:0.78rem;letter-spacing:1px;display:flex;align-items:center;gap:6px;transition:color .2s;}
.cart-icon:hover{color:#c8a96e;}
.cart-count{background:#c8a96e;color:#06060a;font-size:0.6rem;font-weight:900;padding:2px 6px;border-radius:10px;min-width:18px;text-align:center;}

/* 완료 페이지 */
.page-wrap{max-width:760px;margin:0 auto;padding:80px 32px 120px;}

.complete-icon{text-align:center;margin-bottom:32px;}
.complete-icon svg{opacity:.9;}

.complete-title{font-family:'Bebas Neue',sans-serif;font-size:3rem;color:#fff;letter-spacing:6px;text-align:center;margin-bottom:10px;}
.complete-sub{text-align:center;font-size:0.88rem;color:#9090b0;letter-spacing:1px;margin-bottom:52px;line-height:2;}

/* 주문 정보 박스 */
.order-box{background:#07070e;border:1px solid #0d0d18;margin-bottom:24px;}
.order-box-header{padding:20px 28px;border-bottom:1px solid #0d0d18;display:flex;justify-content:space-between;align-items:center;}
.order-box-label{font-size:0.62rem;letter-spacing:4px;text-transform:uppercase;color:#c8a96e;}
.order-box-value{font-family:'Bebas Neue',sans-serif;font-size:1.1rem;color:#fff;letter-spacing:2px;}

.info-grid{display:grid;grid-template-columns:1fr 1fr;gap:1px;background:#0d0d18;}
.info-cell{background:#07070e;padding:18px 24px;}
.info-cell-label{font-size:0.62rem;letter-spacing:3px;text-transform:uppercase;color:#9898b8;margin-bottom:6px;}
.info-cell-value{font-size:0.88rem;color:#c0c0cc;line-height:1.6;}

/* 상품 목록 */
.items-box{background:#07070e;border:1px solid #0d0d18;margin-bottom:24px;}
.items-header{padding:18px 28px;border-bottom:1px solid #0d0d18;font-size:0.62rem;letter-spacing:4px;text-transform:uppercase;color:#c8a96e;}
.item-row{display:flex;justify-content:space-between;align-items:center;padding:16px 28px;border-bottom:1px solid #09090f;}
.item-row:last-child{border-bottom:none;}
.item-name{font-size:0.88rem;color:#c0c0cc;}
.item-qty{font-size:0.72rem;color:#9090b0;margin-top:3px;}
.item-subtotal{font-family:'Bebas Neue',sans-serif;font-size:1rem;color:#c8a96e;letter-spacing:1px;white-space:nowrap;}

/* 총계 */
.total-box{background:#0a0a14;border:1px solid #c8a96e33;padding:24px 28px;margin-bottom:40px;}
.total-row{display:flex;justify-content:space-between;align-items:center;padding:6px 0;font-size:0.82rem;color:#9898bc;}
.total-final{display:flex;justify-content:space-between;align-items:center;padding-top:16px;margin-top:12px;border-top:2px solid #c8a96e;}
.total-final-label{font-family:'Bebas Neue',sans-serif;font-size:1.2rem;color:#fff;letter-spacing:3px;}
.total-final-price{font-family:'Bebas Neue',sans-serif;font-size:2rem;color:#c8a96e;letter-spacing:2px;}

/* 배송 예정 배너 */
.delivery-banner{background:#03030a;border:1px solid #0d0d18;border-left:3px solid #c8a96e;padding:18px 24px;margin-bottom:40px;display:flex;align-items:center;gap:16px;}
.delivery-icon{font-size:1.4rem;opacity:.6;flex-shrink:0;}
.delivery-text{font-size:0.82rem;color:#9898bc;line-height:1.8;}
.delivery-date{color:#c8a96e;font-weight:700;}

/* 버튼 */
.btn-group{display:flex;gap:14px;flex-wrap:wrap;}
.btn-primary{background:#c8a96e;color:#06060a;padding:14px 44px;font-weight:900;font-size:0.78rem;letter-spacing:3px;text-transform:uppercase;text-decoration:none;border:1px solid #c8a96e;transition:all .2s;display:inline-block;}
.btn-primary:hover{background:transparent;color:#c8a96e;}
.btn-ghost{border:1px solid #1a1a2a;color:#9090b0;padding:14px 36px;font-size:0.75rem;letter-spacing:3px;text-transform:uppercase;text-decoration:none;transition:all .2s;display:inline-block;}
.btn-ghost:hover{border-color:#9090b0;color:#999;}

footer{border-top:1px solid #0d0d18;padding:40px 52px;text-align:center;font-size:0.7rem;color:#8888aa;letter-spacing:2px;text-transform:uppercase;}
footer span{color:#c8a96e;}

@media(max-width:600px){
  .info-grid{grid-template-columns:1fr;}
  .complete-title{font-size:2rem;}
  header{padding:14px 20px;flex-direction:column;gap:12px;}
}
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
        <a href="/worst/mypage.php" class="mypage-link"><?= htmlspecialchars($username) ?></a>
        <a href="/worst/logout.php" class="logout-btn">LOGOUT</a>
    </div>
</header>

<div class="page-wrap">

    <!-- 완료 아이콘 -->
    <div class="complete-icon">
        <?php if ($order['status'] === 'btc_submitted'): ?>
        <svg width="72" height="72" viewBox="0 0 72 72" fill="none" xmlns="http://www.w3.org/2000/svg">
            <circle cx="36" cy="36" r="35" stroke="#f7931a" stroke-width="1.5" opacity=".4"/>
            <circle cx="36" cy="36" r="28" fill="#f7931a" opacity=".08"/>
            <text x="50%" y="54%" dominant-baseline="middle" text-anchor="middle" font-size="28" fill="#f7931a">₿</text>
        </svg>
        <?php else: ?>
        <svg width="72" height="72" viewBox="0 0 72 72" fill="none" xmlns="http://www.w3.org/2000/svg">
            <circle cx="36" cy="36" r="35" stroke="#c8a96e" stroke-width="1.5" opacity=".4"/>
            <circle cx="36" cy="36" r="28" fill="#c8a96e" opacity=".08"/>
            <path d="M22 36 L31 45 L50 26" stroke="#c8a96e" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"/>
        </svg>
        <?php endif; ?>
    </div>

    <?php if ($order['status'] === 'btc_submitted'): ?>
    <h1 class="complete-title" style="color:#f7931a;">BTC SUBMITTED</h1>
    <p class="complete-sub">
        비트코인 결제 신고가 접수되었습니다.<br>
        블록체인 입금 확인 후 <strong style="color:#c8a96e;">영업일 기준 1일 이내</strong> 출고됩니다.
    </p>
    <div style="background:#0a0608;border:1px solid #2a1a08;border-left:3px solid #f7931a;padding:16px 22px;max-width:500px;margin:0 auto 36px;font-size:0.82rem;color:#8a7050;line-height:2;text-align:left;">
        <strong style="color:#f7931a;">₿ Bitcoin 입금 확인 중</strong><br>
        트랜잭션 컨펌에는 10~30분이 소요됩니다.<br>
        확인 완료 시 자동으로 주문 처리가 시작됩니다.
    </div>
    <?php else: ?>
    <h1 class="complete-title">ORDER CONFIRMED</h1>
    <p class="complete-sub">
        주문이 정상적으로 접수되었습니다.<br>
        주문 확인 후 빠르게 출고해드리겠습니다.
    </p>
    <?php endif; ?>

    <!-- 주문 번호 + 날짜 -->
    <div class="order-box">
        <div class="order-box-header">
            <div>
                <div class="order-box-label">Order Number</div>
                <div class="order-box-value">#<?= str_pad($order['id'], 6, '0', STR_PAD_LEFT) ?></div>
            </div>
            <div style="text-align:right;">
                <div class="order-box-label">주문 일시</div>
                <div style="font-size:0.85rem;color:#9898bc;margin-top:4px;"><?= date('Y-m-d H:i', strtotime($order['created_at'])) ?></div>
            </div>
        </div>
        <div class="info-grid">
            <div class="info-cell">
                <div class="info-cell-label">수령인</div>
                <div class="info-cell-value"><?= htmlspecialchars($order['name'] ?? '-') ?></div>
            </div>
            <div class="info-cell">
                <div class="info-cell-label">연락처</div>
                <div class="info-cell-value"><?= htmlspecialchars($order['phone'] ?? '-') ?></div>
            </div>
            <div class="info-cell" style="grid-column:1/-1;">
                <div class="info-cell-label">배송 주소</div>
                <div class="info-cell-value"><?= htmlspecialchars($order['address'] ?? '-') ?></div>
            </div>
            <?php if ($order['memo']): ?>
            <div class="info-cell" style="grid-column:1/-1;">
                <div class="info-cell-label">배송 메모</div>
                <div class="info-cell-value"><?= htmlspecialchars($order['memo']) ?></div>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- 주문 상품 -->
    <div class="items-box">
        <div class="items-header">Order Items</div>
        <?php foreach ($items as $item): ?>
        <div class="item-row">
            <div>
                <div class="item-name"><?= htmlspecialchars($item['product_name']) ?></div>
                <div class="item-qty">수량 <?= (int)$item['qty'] ?>개 × ₩<?= number_format($item['price']) ?></div>
            </div>
            <div class="item-subtotal">₩ <?= number_format($item['price'] * $item['qty']) ?></div>
        </div>
        <?php endforeach; ?>
    </div>

    <!-- 금액 총계 -->
    <?php
    $subtotal = 0;
    foreach ($items as $item) $subtotal += $item['price'] * $item['qty'];
    $shipping = $order['total'] - $subtotal;
    ?>
    <div class="total-box">
        <div class="total-row">
            <span>상품 합계</span>
            <span>₩ <?= number_format($subtotal) ?></span>
        </div>
        <div class="total-row">
            <span>배송비</span>
            <span><?= $shipping > 0 ? '₩ '.number_format($shipping) : '<span style="color:#c8a96e;">무료</span>' ?></span>
        </div>
        <div class="total-final">
            <span class="total-final-label">TOTAL</span>
            <span class="total-final-price">₩ <?= number_format($order['total']) ?></span>
        </div>
    </div>

    <!-- 배송 예정 배너 -->
    <div class="delivery-banner">
        <div class="delivery-icon">📦</div>
        <div class="delivery-text">
            당일 출고 기준, 예상 도착일은 <span class="delivery-date"><?= $deliveryDate ?></span>입니다.<br>
            출고 후 배송 현황은 마이페이지에서 확인하실 수 있습니다.
        </div>
    </div>

    <div class="btn-group">
        <a href="/worst/mypage.php?tab=orders" class="btn-primary">마이페이지에서 확인</a>
        <a href="/worst/index.php" class="btn-ghost">계속 쇼핑하기</a>
    </div>

</div>

<footer>
    <span>WORST</span> · AIRSOFT BB GUN TACTICAL GEAR · © 2024 ALL RIGHTS RESERVED
</footer>

</body>
</html>
