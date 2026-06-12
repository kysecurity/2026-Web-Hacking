<?php
require_once __DIR__ . '/gate.php';
worst_gate_check();
session_name('worst_session');
session_start();
if (empty($_SESSION['worst_user'])) {
    header('Location: /worst/login.php'); exit;
}
$user = $_SESSION['worst_user'];
$cat = $_GET['cat'] ?? 'airgun';
$validCats = ['airgun','bb','tactical','parts','protection'];
if (!in_array($cat, $validCats)) $cat = 'airgun';
$cartCount = array_sum($_SESSION['worst_cart'] ?? []);

// 관리자 여부 (헤더 링크용)
function worst_is_admin(string $username): bool {
    try {
        $pdo = new PDO('mysql:host=127.0.0.1;port=3306;dbname=worst_db;charset=utf8mb4','root','',[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
        $s = $pdo->prepare("SELECT is_admin FROM worst_users WHERE username=? LIMIT 1");
        $s->execute([$username]);
        $r = $s->fetch(PDO::FETCH_ASSOC);
        return $r && $r['is_admin'];
    } catch (Exception $e) { return false; }
}
$isAdmin = worst_is_admin($user);
?>
<!DOCTYPE html>
<html lang="ko">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>WORST · 비비탄 전문몰</title>
<link href="https://fonts.googleapis.com/css2?family=Noto+Sans+KR:wght@300;400;700;900&family=Bebas+Neue&display=swap" rel="stylesheet">
<style>
*{margin:0;padding:0;box-sizing:border-box;}
body{background:#060608;color:#c0c0c0;font-family:'Noto Sans KR',sans-serif;min-height:100vh;}

/* 상단 바 */
.top-bar{background:#03030a;border-bottom:1px solid #0f0f18;padding:7px 0;text-align:center;font-size:0.72rem;color:#a0a0bc;letter-spacing:3px;text-transform:uppercase;}
.top-bar span{color:#c8a96e;}

/* 헤더 */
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
.admin-link{color:#8b2222;text-decoration:none;font-size:0.72rem;border:1px solid #3a1010;padding:5px 14px;letter-spacing:1px;transition:all .2s;}
.admin-link:hover{border-color:#c8a96e;color:#c8a96e;}
.cart-icon{color:#aaaacc;text-decoration:none;font-size:0.78rem;letter-spacing:1px;display:flex;align-items:center;gap:6px;transition:color .2s;}
.cart-icon:hover{color:#c8a96e;}
.cart-count-badge{background:#c8a96e;color:#06060a;font-size:0.6rem;font-weight:900;padding:2px 6px;border-radius:10px;min-width:18px;text-align:center;}
.logout-btn{color:#8888aa;text-decoration:none;font-size:0.72rem;border:1px solid #1a1a2a;padding:5px 14px;letter-spacing:1px;transition:all .2s;}
.logout-btn:hover{border-color:#c8a96e;color:#c8a96e;}

/* 히어로 */
.hero{min-height:88vh;padding:0 52px;background:radial-gradient(ellipse at 60% 50%, #0d0d18 0%, #060608 70%);border-bottom:1px solid #0d0d18;position:relative;overflow:hidden;display:flex;align-items:center;}
.hero-noise{position:absolute;inset:0;background-image:url("data:image/svg+xml,%3Csvg viewBox='0 0 200 200' xmlns='http://www.w3.org/2000/svg'%3E%3Cfilter id='n'%3E%3CfeTurbulence type='fractalNoise' baseFrequency='0.9' numOctaves='4' stitchTiles='stitch'/%3E%3C/filter%3E%3Crect width='100%25' height='100%25' filter='url(%23n)' opacity='0.03'/%3E%3C/svg%3E");pointer-events:none;opacity:.4;}
.hero-bg-text{position:absolute;right:-60px;top:50%;transform:translateY(-50%);font-family:'Bebas Neue',sans-serif;font-size:22rem;color:#08080f;letter-spacing:-20px;pointer-events:none;user-select:none;line-height:1;}
.hero-content{position:relative;z-index:1;max-width:560px;}
.hero-tag{display:inline-flex;align-items:center;gap:10px;font-size:0.68rem;letter-spacing:4px;text-transform:uppercase;color:#9090b8;margin-bottom:28px;}
.hero-tag::before{content:'';display:inline-block;width:30px;height:1px;background:#c8a96e;}
.hero-tag span{color:#c8a96e;}
.hero h1{font-family:'Bebas Neue',sans-serif;font-size:5.5rem;color:#fff;line-height:1;margin-bottom:6px;letter-spacing:4px;}
.hero h1 em{color:#c8a96e;font-style:normal;display:block;}
.hero-sub{font-size:0.88rem;color:#7a7a9a;line-height:2;margin-bottom:40px;letter-spacing:1px;}
.hero-btns{display:flex;gap:14px;flex-wrap:wrap;}
.btn-primary{background:#c8a96e;color:#06060a;padding:14px 40px;font-weight:900;font-size:0.78rem;letter-spacing:3px;text-transform:uppercase;text-decoration:none;transition:all .2s;border:1px solid #c8a96e;}
.btn-primary:hover{background:transparent;color:#c8a96e;}
.btn-secondary{border:1px solid #1a1a2a;color:#9090b0;padding:14px 40px;font-size:0.78rem;letter-spacing:3px;text-transform:uppercase;text-decoration:none;transition:all .2s;}
.btn-secondary:hover{border-color:#9090b0;color:#999;}

/* 히어로 총 SVG */
.hero-gun{position:absolute;right:52px;top:50%;transform:translateY(-50%);opacity:.18;pointer-events:none;}

/* 통계 띠 */
.stats-bar{background:#03030a;border-top:1px solid #0d0d18;border-bottom:1px solid #0d0d18;padding:36px 52px;display:flex;justify-content:space-around;flex-wrap:wrap;gap:20px;}
.stat{text-align:center;}
.stat-num{font-family:'Bebas Neue',sans-serif;font-size:2.4rem;color:#c8a96e;letter-spacing:2px;}
.stat-label{font-size:0.65rem;color:#a0a0bc;letter-spacing:3px;text-transform:uppercase;margin-top:6px;}

/* 섹션 */
.section{padding:90px 52px;}
.section-tag{font-size:0.65rem;letter-spacing:5px;text-transform:uppercase;color:#c8a96e;margin-bottom:12px;display:flex;align-items:center;gap:12px;}
.section-tag::after{content:'';flex:1;height:1px;background:linear-gradient(90deg,#1a1a2a,transparent);max-width:120px;}
.section-heading{font-family:'Bebas Neue',sans-serif;font-size:2.8rem;color:#fff;margin-bottom:52px;letter-spacing:3px;}

/* 상품 그리드 */
.product-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(280px,1fr));gap:1px;background:#0a0a12;}
.product-card{background:#07070e;padding:0;transition:background .3s;cursor:pointer;position:relative;overflow:hidden;}
.product-card::before{content:'';position:absolute;inset:0;background:linear-gradient(135deg,#c8a96e08 0%,transparent 60%);opacity:0;transition:opacity .3s;pointer-events:none;}
.product-card:hover{background:#0c0c16;}
.product-card:hover::before{opacity:1;}
.product-img-wrap{background:#050510;height:220px;display:flex;align-items:center;justify-content:center;border-bottom:1px solid #0d0d1a;position:relative;overflow:hidden;}
.product-img-wrap::after{content:'';position:absolute;bottom:0;left:0;right:0;height:40px;background:linear-gradient(transparent,#07070e);pointer-events:none;}
.product-img-wrap svg{position:relative;z-index:1;filter:brightness(2.8) contrast(1.1);}
.product-body{padding:24px 28px 28px;position:relative;z-index:2;}
.badge{display:inline-block;font-size:0.6rem;letter-spacing:2px;text-transform:uppercase;border:1px solid #2a2a3a;color:#777;padding:3px 10px;margin-bottom:12px;}
.badge.hot{border-color:#6a1818;color:#c05050;}
.badge.new{border-color:#4a3a10;color:#c8a96e;}
.badge.best{border-color:#1a2a3a;color:#4a8ab0;}
.pname{font-size:1rem;font-weight:700;color:#c0c0cc;margin-bottom:6px;line-height:1.4;}
.pdesc{font-size:0.78rem;color:#a0a0bc;line-height:1.8;margin-bottom:20px;}
.pprice{font-size:1.1rem;font-weight:700;color:#c8a96e;font-family:'Bebas Neue',sans-serif;letter-spacing:1px;}
.pprice small{font-size:0.7rem;color:#a0a0bc;font-weight:400;margin-left:4px;font-family:'Noto Sans KR',sans-serif;}
.card-footer{display:flex;justify-content:space-between;align-items:center;margin-top:18px;padding-top:18px;border-top:1px solid #0d0d18;}
.card-btn{font-size:0.68rem;letter-spacing:2px;text-transform:uppercase;color:#c8a96e;text-decoration:none;border:1px solid #2a2218;padding:8px 20px;transition:all .2s;background:#0a0806;}
.card-btn:hover{border-color:#c8a96e;background:#c8a96e;color:#060608;}

/* 카테고리 띠 */
.cat-row{display:flex;gap:1px;background:#04040c;overflow-x:auto;}
.cat-item{flex:1;min-width:160px;background:#07070e;border:none;border-top:2px solid transparent;padding:40px 24px;text-align:center;text-decoration:none;transition:all .25s;}
.cat-item:hover,.cat-item.active{background:#0c0c16;border-top-color:#c8a96e;}
.cat-icon{display:block;margin:0 auto 14px;opacity:.7;transition:opacity .25s;}
.cat-item:hover .cat-icon,.cat-item.active .cat-icon{opacity:1;}
.cat-name{font-size:0.8rem;font-weight:700;color:#aaaacc;letter-spacing:2px;text-transform:uppercase;}
.cat-item:hover .cat-name,.cat-item.active .cat-name{color:#c8a96e;}
.cat-count{font-size:0.68rem;color:#9090b0;margin-top:5px;}

/* 공지 배너 */
.notice{background:#04040c;border-top:1px solid #0d0d18;border-bottom:1px solid #0d0d18;margin:0;padding:18px 52px;display:flex;align-items:center;gap:18px;}
.notice-tag{font-size:0.6rem;letter-spacing:3px;text-transform:uppercase;border:1px solid #c8a96e33;color:#c8a96e88;padding:4px 12px;white-space:nowrap;}
.notice-text{font-size:0.8rem;color:#7a7a8a;line-height:1.6;letter-spacing:.5px;}

/* 구분선 배너 */
.divider-banner{background:#03030a;border-top:1px solid #0d0d18;border-bottom:1px solid #0d0d18;padding:60px 52px;text-align:center;position:relative;overflow:hidden;}
.divider-banner h2{font-family:'Bebas Neue',sans-serif;font-size:3rem;color:#8888aa;letter-spacing:20px;text-transform:uppercase;}
.divider-banner p{font-size:0.75rem;color:#8080a8;letter-spacing:3px;text-transform:uppercase;margin-top:8px;}

/* 푸터 */
footer{background:#03030a;border-top:1px solid #0d0d18;padding:64px 52px 32px;}
.footer-top{display:flex;justify-content:space-between;gap:40px;flex-wrap:wrap;margin-bottom:48px;}
.footer-logo{font-family:'Bebas Neue',sans-serif;font-size:1.8rem;letter-spacing:8px;color:#fff;margin-bottom:14px;}
.footer-logo span{color:#c8a96e;}
footer p{font-size:0.75rem;color:#8a8a9a;line-height:2;}
.footer-links{display:flex;flex-direction:column;gap:10px;}
.footer-links a{font-size:0.72rem;color:#9a9aaa;text-decoration:none;letter-spacing:1px;transition:color .2s;}
.footer-links a:hover{color:#c8a96e;}
.footer-bottom{border-top:1px solid #0d0d18;padding-top:24px;display:flex;justify-content:space-between;align-items:center;font-size:0.68rem;color:#7a7a8a;letter-spacing:2px;}

@media(max-width:768px){
  header{padding:14px 20px;flex-direction:column;gap:14px;}
  .hero{padding:80px 20px;min-height:auto;}
  .hero h1{font-size:3.5rem;}
  .hero-gun{display:none;}
  .hero-bg-text{font-size:8rem;}
  .section{padding:60px 20px;}
  .stats-bar{padding:28px 20px;}
  .notice{padding:14px 20px;}
  footer{padding:48px 20px 24px;}
  .divider-banner{padding:40px 20px;}
  .divider-banner h2{font-size:2rem;}
}
</style>
</head>
<body>

<div class="top-bar"><span>FREE SHIPPING</span> 5만원 이상 &nbsp;·&nbsp; <span>SAME DAY</span> 당일 출고 &nbsp;·&nbsp; <span>AUTHENTIC</span> 정품 보증</div>

<header>
    <a href="/worst/index.php" class="logo">WORST<span>.</span></a>
    <nav></nav>
    <div class="user-info">
        <a href="/worst/cart.php" class="cart-icon">
            &#128722;
            <?php if ($cartCount > 0): ?>
                <span class="cart-count-badge"><?= $cartCount ?></span>
            <?php endif; ?>
        </a>
        <a href="/worst/mypage.php" class="mypage-link"><?= htmlspecialchars($user) ?></a>
        <?php if ($isAdmin): ?>
        <a href="/worst/admin.php" class="admin-link">ADMIN</a>
        <?php endif; ?>
        <a href="/worst/logout.php" class="logout-btn">LOGOUT</a>
    </div>
</header>

<!-- 공지 -->
<div class="notice">
    <span class="notice-tag">NOTICE</span>
    <span class="notice-text">대량 구매 시 게시판에 문의 주십시오.</span>
</div>

<!-- 히어로 -->
<section class="hero">
    <div class="hero-noise"></div>
    <div class="hero-bg-text">W</div>

    <!-- 히어로 배경 ARP9 실루엣 -->
    <div class="hero-gun">
        <svg width="700" height="320" viewBox="0 0 700 320" fill="none" xmlns="http://www.w3.org/2000/svg">
            <!-- ARP9 SMG 실루엣 -->
            <rect x="80" y="120" width="520" height="60" rx="8" fill="#c8a96e"/>
            <rect x="80" y="120" width="200" height="30" rx="4" fill="#c8a96e"/>
            <!-- 총열 -->
            <rect x="560" y="130" width="120" height="24" rx="4" fill="#c8a96e"/>
            <rect x="620" y="127" width="60" height="6" rx="2" fill="#c8a96e"/>
            <rect x="620" y="151" width="60" height="6" rx="2" fill="#c8a96e"/>
            <!-- 핸드가드 -->
            <rect x="360" y="115" width="200" height="80" rx="6" fill="#c8a96e" opacity=".8"/>
            <!-- 손잡이 -->
            <path d="M200 180 L220 260 Q230 280 250 280 L280 280 Q300 280 300 260 L290 180Z" fill="#c8a96e"/>
            <!-- 개머리판 -->
            <rect x="60" y="125" width="80" height="50" rx="4" fill="#c8a96e" opacity=".7"/>
            <rect x="30" y="145" width="60" height="10" rx="2" fill="#c8a96e" opacity=".6"/>
            <!-- 탄창 -->
            <rect x="220" y="180" width="60" height="100" rx="6" fill="#c8a96e" opacity=".75"/>
            <!-- 가늠자 -->
            <rect x="450" y="108" width="8" height="20" rx="2" fill="#c8a96e"/>
            <rect x="180" y="108" width="8" height="20" rx="2" fill="#c8a96e"/>
            <!-- 레일 -->
            <rect x="360" y="112" width="200" height="6" rx="2" fill="#c8a96e" opacity=".5"/>
        </svg>
    </div>

    <div class="hero-content">
        <div class="hero-tag"><span>Korea No.1</span> BB Gun Shop</div>
        <h1>FIRE<em>POWER.</em></h1>
        <p class="hero-sub">에어소프트 입문부터 하이엔드까지.<br>국내 최다 비비탄 & 에어건 전문몰.</p>
        <div class="hero-btns">
            <a href="#products" class="btn-primary">SHOP NOW</a>
            <a href="#" class="btn-secondary">ABOUT WORST</a>
        </div>
    </div>
</section>

<!-- 통계 -->
<div class="stats-bar">
    <div class="stat"><div class="stat-num">12,000+</div><div class="stat-label">누적 판매</div></div>
    <div class="stat"><div class="stat-num">350+</div><div class="stat-label">보유 상품</div></div>
    <div class="stat"><div class="stat-num">4.9</div><div class="stat-label">평균 만족도</div></div>
    <div class="stat"><div class="stat-num">24H</div><div class="stat-label">당일 출고</div></div>
</div>

<!-- 카테고리 -->
<div class="cat-row">
    <a href="?cat=airgun#products" class="cat-item <?= $cat==='airgun'?'active':'' ?>">
        <svg class="cat-icon" width="48" height="48" viewBox="0 0 48 48" fill="none">
            <rect x="4" y="18" width="36" height="12" rx="2" fill="#555"/>
            <rect x="36" y="20" width="8" height="8" rx="1" fill="#555"/>
            <path d="M14 30 L16 42 L22 42 L22 30Z" fill="#444"/>
            <rect x="18" y="30" width="8" height="14" rx="1" fill="#3a3a3a"/>
        </svg>
        <div class="cat-name">에어건</div><div class="cat-count">89종</div>
    </a>
    <a href="?cat=bb#products" class="cat-item <?= $cat==='bb'?'active':'' ?>">
        <svg class="cat-icon" width="48" height="48" viewBox="0 0 48 48" fill="none">
            <circle cx="14" cy="24" r="5" fill="#555"/>
            <circle cx="27" cy="20" r="5" fill="#555"/>
            <circle cx="37" cy="28" r="5" fill="#555"/>
            <circle cx="20" cy="33" r="5" fill="#444"/>
            <circle cx="34" cy="14" r="4" fill="#444"/>
        </svg>
        <div class="cat-name">비비탄</div><div class="cat-count">64종</div>
    </a>
    <a href="?cat=tactical#products" class="cat-item <?= $cat==='tactical'?'active':'' ?>">
        <svg class="cat-icon" width="48" height="48" viewBox="0 0 48 48" fill="none">
            <path d="M8 12 L14 6 L34 6 L40 12 L40 40 L8 40Z" fill="#555"/>
            <rect x="16" y="14" width="6" height="8" rx="1" fill="#3a3a3a"/>
            <rect x="26" y="14" width="6" height="8" rx="1" fill="#3a3a3a"/>
            <rect x="16" y="26" width="6" height="8" rx="1" fill="#3a3a3a"/>
            <rect x="26" y="26" width="6" height="8" rx="1" fill="#3a3a3a"/>
        </svg>
        <div class="cat-name">전술 장비</div><div class="cat-count">112종</div>
    </a>
    <a href="?cat=parts#products" class="cat-item <?= $cat==='parts'?'active':'' ?>">
        <svg class="cat-icon" width="48" height="48" viewBox="0 0 48 48" fill="none">
            <circle cx="28" cy="20" r="10" stroke="#555" stroke-width="3" fill="none"/>
            <circle cx="28" cy="20" r="4" fill="#555"/>
            <rect x="4" y="18" width="20" height="4" rx="2" fill="#555"/>
        </svg>
        <div class="cat-name">부품/튜닝</div><div class="cat-count">78종</div>
    </a>
    <a href="?cat=protection#products" class="cat-item <?= $cat==='protection'?'active':'' ?>">
        <svg class="cat-icon" width="48" height="48" viewBox="0 0 48 48" fill="none">
            <rect x="8" y="8" width="32" height="36" rx="10" fill="#555"/>
            <rect x="14" y="14" width="8" height="6" rx="3" fill="#2a2a2a"/>
            <rect x="26" y="14" width="8" height="6" rx="3" fill="#2a2a2a"/>
            <rect x="16" y="28" width="16" height="8" rx="3" fill="#2a2a2a"/>
        </svg>
        <div class="cat-name">보호 장비</div><div class="cat-count">43종</div>
    </a>
</div>

<!-- 상품 목록 -->
<section class="section" id="products">
    <div class="section-tag">Products</div>
    <div class="section-heading">LINEUP</div>
    <div class="product-grid">

<?php if ($cat === 'airgun'): ?>

        <!-- 1. AK47 -->
        <div class="product-card">
            <div class="product-img-wrap">
                <svg width="260" height="160" viewBox="0 0 260 160" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <!-- 개머리판 (나무) -->
                    <path d="M12 78 L12 102 L44 102 L50 90 L44 78Z" fill="#2a1a0a"/>
                    <line x1="20" y1="78" x2="20" y2="102" stroke="#1a0e04" stroke-width="1.5"/>
                    <line x1="28" y1="78" x2="28" y2="102" stroke="#1a0e04" stroke-width="1.5"/>
                    <line x1="36" y1="78" x2="36" y2="102" stroke="#1a0e04" stroke-width="1.5"/>
                    <!-- 리시버 (몸체) -->
                    <rect x="44" y="72" width="140" height="36" rx="3" fill="#1a1a20"/>
                    <!-- 총열 -->
                    <rect x="176" y="80" width="72" height="14" rx="2" fill="#141418"/>
                    <!-- 가스 튜브 -->
                    <rect x="148" y="72" width="80" height="7" rx="2" fill="#111116"/>
                    <!-- 핸드가드 (나무) -->
                    <rect x="148" y="87" width="58" height="22" rx="3" fill="#241608"/>
                    <line x1="160" y1="87" x2="160" y2="109" stroke="#1a0e04" stroke-width="1"/>
                    <line x1="172" y1="87" x2="172" y2="109" stroke="#1a0e04" stroke-width="1"/>
                    <line x1="184" y1="87" x2="184" y2="109" stroke="#1a0e04" stroke-width="1"/>
                    <line x1="196" y1="87" x2="196" y2="109" stroke="#1a0e04" stroke-width="1"/>
                    <!-- 플래시 하이더 -->
                    <rect x="244" y="81" width="12" height="12" rx="1" fill="#0e0e14"/>
                    <line x1="246" y1="77" x2="246" y2="95" stroke="#0a0a10" stroke-width="2"/>
                    <line x1="252" y1="77" x2="252" y2="95" stroke="#0a0a10" stroke-width="2"/>
                    <!-- 손잡이 (나무) -->
                    <path d="M112 108 L120 140 Q124 150 132 150 L148 150 Q154 148 152 138 L148 108Z" fill="#241608"/>
                    <!-- 곡선 탄창 (AK 특징) -->
                    <path d="M118 108 Q112 130 116 148 Q120 158 130 158 L146 158 Q154 155 152 145 Q148 128 148 108Z" fill="#141418"/>
                    <path d="M124 108 Q120 125 122 138" stroke="#1e1e28" stroke-width="1" fill="none"/>
                    <!-- 가늠쇠/가늠자 -->
                    <rect x="220" y="70" width="4" height="10" rx="1" fill="#c8a96e44"/>
                    <rect x="68" y="70" width="6" height="8" rx="1" fill="#c8a96e44"/>
                    <!-- 셀렉터 -->
                    <circle cx="58" cy="90" r="4" fill="#111118" stroke="#c8a96e22" stroke-width="1"/>
                    <!-- 로고 -->
                    <text x="95" y="93" font-family="Arial" font-size="7" fill="#c8a96e66" font-weight="bold" letter-spacing="2">AK-47</text>
                </svg>
            </div>
            <div class="product-body">
                <div class="badge hot">HOT</div>
                <div class="pname">AK47</div>
                <div class="pdesc">소련제 돌격소총의 상징. 나무 핸드가드·개머리판 재현.<br>견고한 내구성과 강력한 발사력.</div>
                <div class="pprice">1,980,000원</div>
                <div class="card-footer">
                    <span style="font-size:.65rem;color:#8888aa;letter-spacing:1px;">재고 · 다량</span>
                    <a href="/worst/cart.php?add=1" class="card-btn">장바구니 담기</a>
                </div>
            </div>
        </div>

        <!-- 2. M4A1 -->
        <div class="product-card">
            <div class="product-img-wrap">
                <svg width="260" height="160" viewBox="0 0 260 160" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <!-- 신축식 개머리판 -->
                    <rect x="8" y="81" width="38" height="22" rx="2" fill="#111118"/>
                    <rect x="8" y="85" width="4" height="14" rx="1" fill="#0a0a10"/>
                    <rect x="38" y="79" width="10" height="26" rx="2" fill="#141420"/>
                    <!-- 버퍼 튜브 -->
                    <rect x="44" y="85" width="24" height="14" rx="3" fill="#0e0e1a"/>
                    <!-- 리시버 -->
                    <rect x="64" y="74" width="110" height="38" rx="3" fill="#141420"/>
                    <!-- 플랫탑 레일 -->
                    <rect x="64" y="70" width="110" height="8" rx="1" fill="#111118"/>
                    <rect x="70" y="68" width="6" height="4" rx="1" fill="#0e0e16"/>
                    <rect x="82" y="68" width="6" height="4" rx="1" fill="#0e0e16"/>
                    <rect x="94" y="68" width="6" height="4" rx="1" fill="#0e0e16"/>
                    <rect x="106" y="68" width="6" height="4" rx="1" fill="#0e0e16"/>
                    <rect x="118" y="68" width="6" height="4" rx="1" fill="#0e0e16"/>
                    <rect x="130" y="68" width="6" height="4" rx="1" fill="#0e0e16"/>
                    <rect x="142" y="68" width="6" height="4" rx="1" fill="#0e0e16"/>
                    <rect x="154" y="68" width="6" height="4" rx="1" fill="#0e0e16"/>
                    <!-- 핸드가드 (M4 RIS) -->
                    <rect x="162" y="70" width="60" height="46" rx="3" fill="#111118"/>
                    <rect x="164" y="72" width="56" height="6" rx="1" fill="#0e0e16"/>
                    <rect x="164" y="108" width="56" height="6" rx="1" fill="#0e0e16"/>
                    <!-- RIS 레일 구멍 -->
                    <rect x="166" y="82" width="4" height="6" rx="1" fill="#0a0a12"/>
                    <rect x="174" y="82" width="4" height="6" rx="1" fill="#0a0a12"/>
                    <rect x="182" y="82" width="4" height="6" rx="1" fill="#0a0a12"/>
                    <rect x="190" y="82" width="4" height="6" rx="1" fill="#0a0a12"/>
                    <rect x="198" y="82" width="4" height="6" rx="1" fill="#0a0a12"/>
                    <rect x="206" y="82" width="4" height="6" rx="1" fill="#0a0a12"/>
                    <rect x="166" y="96" width="4" height="6" rx="1" fill="#0a0a12"/>
                    <rect x="174" y="96" width="4" height="6" rx="1" fill="#0a0a12"/>
                    <rect x="182" y="96" width="4" height="6" rx="1" fill="#0a0a12"/>
                    <rect x="190" y="96" width="4" height="6" rx="1" fill="#0a0a12"/>
                    <rect x="198" y="96" width="4" height="6" rx="1" fill="#0a0a12"/>
                    <rect x="206" y="96" width="4" height="6" rx="1" fill="#0a0a12"/>
                    <!-- 총열 -->
                    <rect x="218" y="82" width="38" height="12" rx="2" fill="#0e0e16"/>
                    <!-- 플래시 하이더 -->
                    <rect x="252" y="80" width="6" height="16" rx="1" fill="#0a0a12"/>
                    <!-- 손잡이 -->
                    <path d="M126 112 L132 148 Q136 156 144 156 L158 156 Q164 154 162 144 L158 112Z" fill="#0e0e1a"/>
                    <!-- 탄창 -->
                    <rect x="132" y="112" width="24" height="38" rx="3" fill="#111118"/>
                    <rect x="134" y="115" width="20" height="4" rx="1" fill="#0e0e16"/>
                    <!-- 가늠자 -->
                    <rect x="68" y="65" width="5" height="7" rx="1" fill="#c8a96e44"/>
                    <!-- 셀렉터 -->
                    <circle cx="76" cy="93" r="4" fill="#0e0e18" stroke="#c8a96e22" stroke-width="1"/>
                    <text x="100" y="96" font-family="Arial" font-size="6.5" fill="#c8a96e55" font-weight="bold" letter-spacing="1">M4A1</text>
                </svg>
            </div>
            <div class="product-body">
                <div class="badge new">NEW</div>
                <div class="pname">M4A1</div>
                <div class="pdesc">미 육군 제식 돌격소총. RIS 핸드가드 + 플랫탑 레일.<br>다양한 악세사리 장착 가능.</div>
                <div class="pprice">2,250,000원</div>
                <div class="card-footer">
                    <span style="font-size:.65rem;color:#8888aa;letter-spacing:1px;">재고 · 다량</span>
                    <a href="/worst/cart.php?add=2" class="card-btn">장바구니 담기</a>
                </div>
            </div>
        </div>

        <!-- 3. K2 -->
        <div class="product-card">
            <div class="product-img-wrap">
                <svg width="260" height="160" viewBox="0 0 260 160" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <!-- 개머리판 (K2 스켈레톤) -->
                    <rect x="8" y="78" width="42" height="20" rx="2" fill="#111118"/>
                    <rect x="14" y="78" width="30" height="6" rx="1" fill="#0a0a10"/>
                    <rect x="14" y="92" width="30" height="6" rx="1" fill="#0a0a10"/>
                    <!-- 리시버 -->
                    <rect x="46" y="72" width="118" height="36" rx="3" fill="#131320"/>
                    <!-- 상부 레일 -->
                    <rect x="46" y="68" width="118" height="8" rx="1" fill="#0f0f1c"/>
                    <!-- 핸드가드 -->
                    <rect x="158" y="70" width="62" height="44" rx="3" fill="#101018"/>
                    <!-- 총열 -->
                    <rect x="214" y="82" width="42" height="12" rx="2" fill="#0d0d14"/>
                    <!-- 가스 피스톤 커버 -->
                    <rect x="158" y="68" width="62" height="6" rx="1" fill="#0c0c14"/>
                    <!-- 손잡이 -->
                    <path d="M112 108 L118 142 Q122 152 130 152 L146 152 Q152 150 150 140 L146 108Z" fill="#0e0e1a"/>
                    <!-- 탄창 -->
                    <rect x="118" y="108" width="26" height="36" rx="3" fill="#111118"/>
                    <!-- 가늠자/가늠쇠 -->
                    <rect x="50" y="65" width="5" height="7" rx="1" fill="#c8a96e44"/>
                    <rect x="210" y="68" width="4" height="8" rx="1" fill="#c8a96e44"/>
                    <!-- 셀렉터 레버 -->
                    <path d="M56 90 L66 88" stroke="#c8a96e33" stroke-width="2" stroke-linecap="round"/>
                    <circle cx="56" cy="90" r="3" fill="#0e0e18" stroke="#c8a96e22" stroke-width="1"/>
                    <text x="88" y="93" font-family="Arial" font-size="7" fill="#c8a96e55" font-weight="bold" letter-spacing="2">K2</text>
                </svg>
            </div>
            <div class="product-body">
                <div class="badge best">BEST</div>
                <div class="pname">K2</div>
                <div class="pdesc">대한민국 육군 제식 소총. 국내 서바이벌 게임 최고 인기.<br>5.56mm 실총 재현 디자인.</div>
                <div class="pprice">2,420,000원</div>
                <div class="card-footer">
                    <span style="font-size:.65rem;color:#8888aa;letter-spacing:1px;">재고 · 다량</span>
                    <a href="/worst/cart.php?add=3" class="card-btn">장바구니 담기</a>
                </div>
            </div>
        </div>

        <!-- 4. K2C1 -->
        <div class="product-card">
            <div class="product-img-wrap">
                <svg width="260" height="160" viewBox="0 0 260 160" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <!-- 접이식 개머리판 (접힌 상태) -->
                    <rect x="8" y="82" width="34" height="16" rx="2" fill="#111118"/>
                    <rect x="38" y="78" width="8" height="24" rx="2" fill="#141420"/>
                    <!-- 리시버 (K2C1은 K2보다 짧음) -->
                    <rect x="44" y="72" width="100" height="36" rx="3" fill="#131320"/>
                    <!-- 상부 레일 -->
                    <rect x="44" y="68" width="100" height="8" rx="1" fill="#0f0f1c"/>
                    <rect x="48" y="66" width="5" height="4" rx="1" fill="#0c0c18"/>
                    <rect x="58" y="66" width="5" height="4" rx="1" fill="#0c0c18"/>
                    <rect x="68" y="66" width="5" height="4" rx="1" fill="#0c0c18"/>
                    <rect x="78" y="66" width="5" height="4" rx="1" fill="#0c0c18"/>
                    <!-- 핸드가드 (짧음) -->
                    <rect x="136" y="70" width="56" height="44" rx="3" fill="#101018"/>
                    <!-- 총열 -->
                    <rect x="186" y="82" width="52" height="12" rx="2" fill="#0d0d14"/>
                    <!-- 총구 소염기 -->
                    <rect x="234" y="79" width="8" height="18" rx="1" fill="#0a0a12"/>
                    <!-- 손잡이 -->
                    <path d="M96 108 L102 140 Q106 150 114 150 L128 150 Q134 148 132 138 L128 108Z" fill="#0e0e1a"/>
                    <!-- 탄창 -->
                    <rect x="102" y="108" width="24" height="34" rx="3" fill="#111118"/>
                    <!-- 도트 사이트 장착 -->
                    <rect x="66" y="60" width="28" height="14" rx="2" fill="#0d1018"/>
                    <rect x="68" y="62" width="24" height="10" rx="1" fill="#0a0d14"/>
                    <circle cx="80" cy="67" r="3" fill="#0d1520" stroke="#c8a96e33" stroke-width="1"/>
                    <circle cx="80" cy="67" r="1" fill="#c8a96e66"/>
                    <!-- 가늠쇠 -->
                    <rect x="186" y="68" width="4" height="8" rx="1" fill="#c8a96e44"/>
                    <!-- 셀렉터 -->
                    <circle cx="52" cy="90" r="3" fill="#0e0e18" stroke="#c8a96e22" stroke-width="1"/>
                    <text x="60" y="95" font-family="Arial" font-size="6.5" fill="#c8a96e55" font-weight="bold" letter-spacing="1">K2C1</text>
                </svg>
            </div>
            <div class="product-body">
                <div class="badge new">NEW</div>
                <div class="pname">K2C1</div>
                <div class="pdesc">K2 단축형 카빈. 접이식 개머리판 + 도트 사이트 포함.<br>특수부대 운용 버전 재현.</div>
                <div class="pprice">2,680,000원</div>
                <div class="card-footer">
                    <span style="font-size:.65rem;color:#8888aa;letter-spacing:1px;">재고 · 한정</span>
                    <a href="/worst/cart.php?add=4" class="card-btn">장바구니 담기</a>
                </div>
            </div>
        </div>

        <!-- 5. M60 -->
        <div class="product-card">
            <div class="product-img-wrap">
                <svg width="260" height="160" viewBox="0 0 260 160" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <!-- 개머리판 -->
                    <path d="M8 80 L8 108 L36 108 L44 94 L36 80Z" fill="#1a1210"/>
                    <line x1="16" y1="80" x2="16" y2="108" stroke="#120e0c" stroke-width="1.5"/>
                    <line x1="24" y1="80" x2="24" y2="108" stroke="#120e0c" stroke-width="1.5"/>
                    <!-- 리시버 (육중) -->
                    <rect x="40" y="72" width="130" height="44" rx="4" fill="#141418"/>
                    <!-- 총열 (긴 총열이 M60 특징) -->
                    <rect x="168" y="80" width="88" height="16" rx="2" fill="#101014"/>
                    <!-- 총열 방열판 -->
                    <rect x="170" y="78" width="70" height="5" rx="1" fill="#0d0d12"/>
                    <line x1="176" y1="78" x2="176" y2="83" stroke="#0a0a0e" stroke-width="1.5"/>
                    <line x1="184" y1="78" x2="184" y2="83" stroke="#0a0a0e" stroke-width="1.5"/>
                    <line x1="192" y1="78" x2="192" y2="83" stroke="#0a0a0e" stroke-width="1.5"/>
                    <line x1="200" y1="78" x2="200" y2="83" stroke="#0a0a0e" stroke-width="1.5"/>
                    <line x1="208" y1="78" x2="208" y2="83" stroke="#0a0a0e" stroke-width="1.5"/>
                    <line x1="216" y1="78" x2="216" y2="83" stroke="#0a0a0e" stroke-width="1.5"/>
                    <line x1="224" y1="78" x2="224" y2="83" stroke="#0a0a0e" stroke-width="1.5"/>
                    <!-- 총구 -->
                    <rect x="252" y="79" width="6" height="18" rx="1" fill="#0a0a0e"/>
                    <!-- 손잡이 -->
                    <path d="M108 116 L116 148 Q120 158 128 158 L144 158 Q150 155 148 145 L144 116Z" fill="#111116"/>
                    <!-- 바이포드 (M60 특징) -->
                    <line x1="200" y1="96" x2="186" y2="140" stroke="#111118" stroke-width="4" stroke-linecap="round"/>
                    <line x1="226" y1="96" x2="240" y2="140" stroke="#111118" stroke-width="4" stroke-linecap="round"/>
                    <rect x="182" y="138" width="14" height="4" rx="2" fill="#0e0e14"/>
                    <rect x="237" y="138" width="14" height="4" rx="2" fill="#0e0e14"/>
                    <!-- 탄띠 박스 -->
                    <rect x="52" y="116" width="44" height="30" rx="3" fill="#101015"/>
                    <rect x="54" y="118" width="40" height="6" rx="1" fill="#0d0d12"/>
                    <!-- 탄띠 -->
                    <path d="M96 128 Q104 124 112 128 Q120 132 128 128" stroke="#c8a96e33" stroke-width="2" fill="none"/>
                    <!-- 가늠자 -->
                    <rect x="44" y="69" width="5" height="7" rx="1" fill="#c8a96e44"/>
                    <rect x="148" y="69" width="4" height="8" rx="1" fill="#c8a96e44"/>
                    <text x="76" y="96" font-family="Arial" font-size="7" fill="#c8a96e55" font-weight="bold" letter-spacing="2">M60</text>
                </svg>
            </div>
            <div class="product-body">
                <div class="badge hot">HOT</div>
                <div class="pname">M60</div>
                <div class="pdesc">미군 베트남전 범용기관총. 바이포드 + 탄띠 박스 포함.<br>압도적인 위압감과 연사력.</div>
                <div class="pprice">3,850,000원</div>
                <div class="card-footer">
                    <span style="font-size:.65rem;color:#8888aa;letter-spacing:1px;">재고 · 소량</span>
                    <a href="/worst/cart.php?add=5" class="card-btn">장바구니 담기</a>
                </div>
            </div>
        </div>

        <!-- 6. K6 -->
        <div class="product-card">
            <div class="product-img-wrap">
                <svg width="260" height="160" viewBox="0 0 260 160" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <!-- 개머리판 (K6) -->
                    <path d="M8 78 L8 106 L38 106 L46 92 L38 78Z" fill="#141418"/>
                    <line x1="18" y1="78" x2="18" y2="106" stroke="#0e0e12" stroke-width="1.5"/>
                    <line x1="28" y1="78" x2="28" y2="106" stroke="#0e0e12" stroke-width="1.5"/>
                    <!-- 리시버 -->
                    <rect x="42" y="70" width="134" height="44" rx="4" fill="#131318"/>
                    <!-- 총열 (K6도 긴 총열) -->
                    <rect x="170" y="80" width="82" height="16" rx="2" fill="#0f0f14"/>
                    <!-- 방열판 -->
                    <rect x="172" y="78" width="66" height="5" rx="1" fill="#0c0c12"/>
                    <line x1="178" y1="78" x2="178" y2="83" stroke="#090910" stroke-width="1.5"/>
                    <line x1="186" y1="78" x2="186" y2="83" stroke="#090910" stroke-width="1.5"/>
                    <line x1="194" y1="78" x2="194" y2="83" stroke="#090910" stroke-width="1.5"/>
                    <line x1="202" y1="78" x2="202" y2="83" stroke="#090910" stroke-width="1.5"/>
                    <line x1="210" y1="78" x2="210" y2="83" stroke="#090910" stroke-width="1.5"/>
                    <line x1="218" y1="78" x2="218" y2="83" stroke="#090910" stroke-width="1.5"/>
                    <line x1="226" y1="78" x2="226" y2="83" stroke="#090910" stroke-width="1.5"/>
                    <!-- 총구 -->
                    <rect x="248" y="78" width="8" height="20" rx="1" fill="#090910"/>
                    <!-- 손잡이 -->
                    <path d="M106 114 L114 146 Q118 156 126 156 L142 156 Q148 153 146 143 L142 114Z" fill="#0f0f18"/>
                    <!-- 바이포드 -->
                    <line x1="196" y1="96" x2="182" y2="142" stroke="#101018" stroke-width="4" stroke-linecap="round"/>
                    <line x1="222" y1="96" x2="236" y2="142" stroke="#101018" stroke-width="4" stroke-linecap="round"/>
                    <rect x="178" y="140" width="14" height="4" rx="2" fill="#0d0d14"/>
                    <rect x="233" y="140" width="14" height="4" rx="2" fill="#0d0d14"/>
                    <!-- 탄띠 박스 -->
                    <rect x="52" y="114" width="42" height="28" rx="3" fill="#0e0e14"/>
                    <rect x="54" y="116" width="38" height="5" rx="1" fill="#0b0b12"/>
                    <!-- 탄띠 -->
                    <path d="M94 126 Q102 122 110 126 Q118 130 126 126" stroke="#c8a96e33" stroke-width="2" fill="none"/>
                    <!-- 가늠자 -->
                    <rect x="46" y="67" width="5" height="7" rx="1" fill="#c8a96e44"/>
                    <rect x="152" y="67" width="4" height="8" rx="1" fill="#c8a96e44"/>
                    <text x="76" y="94" font-family="Arial" font-size="7" fill="#c8a96e55" font-weight="bold" letter-spacing="2">K6</text>
                </svg>
            </div>
            <div class="product-body">
                <div class="badge best">BEST</div>
                <div class="pname">K6</div>
                <div class="pdesc">대한민국 육군 분대지원화기. 7.62mm 재현.<br>바이포드 + 탄띠 박스 기본 구성.</div>
                <div class="pprice">3,620,000원</div>
                <div class="card-footer">
                    <span style="font-size:.65rem;color:#8888aa;letter-spacing:1px;">재고 · 한정</span>
                    <a href="/worst/cart.php?add=6" class="card-btn">장바구니 담기</a>
                </div>
            </div>
        </div>

        <!-- 7. Kar98k -->
        <div class="product-card">
            <div class="product-img-wrap">
                <svg width="260" height="160" viewBox="0 0 260 160" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <!-- 나무 개머리판 (Kar98k 특징: 곡선) -->
                    <path d="M8 86 Q10 72 24 70 L52 70 L52 100 L24 104 Q10 104 8 96 Z" fill="#2a1608"/>
                    <line x1="18" y1="70" x2="20" y2="104" stroke="#1e0e04" stroke-width="1.5"/>
                    <line x1="30" y1="70" x2="30" y2="104" stroke="#1e0e04" stroke-width="1.5"/>
                    <line x1="42" y1="70" x2="42" y2="104" stroke="#1e0e04" stroke-width="1.5"/>
                    <!-- 리시버 (볼트액션) -->
                    <rect x="50" y="72" width="80" height="34" rx="3" fill="#161616"/>
                    <!-- 볼트 핸들 (Kar98k 특징) -->
                    <path d="M118 72 Q128 66 132 70" stroke="#1a1a20" stroke-width="5" stroke-linecap="round" fill="none"/>
                    <circle cx="132" cy="70" r="5" fill="#1a1a20" stroke="#c8a96e33" stroke-width="1"/>
                    <!-- 나무 총열덮개 -->
                    <rect x="128" y="74" width="80" height="20" rx="2" fill="#241608"/>
                    <line x1="138" y1="74" x2="138" y2="94" stroke="#1a0e04" stroke-width="1"/>
                    <line x1="150" y1="74" x2="150" y2="94" stroke="#1a0e04" stroke-width="1"/>
                    <line x1="162" y1="74" x2="162" y2="94" stroke="#1a0e04" stroke-width="1"/>
                    <line x1="174" y1="74" x2="174" y2="94" stroke="#1a0e04" stroke-width="1"/>
                    <line x1="186" y1="74" x2="186" y2="94" stroke="#1a0e04" stroke-width="1"/>
                    <line x1="198" y1="74" x2="198" y2="94" stroke="#1a0e04" stroke-width="1"/>
                    <!-- 총열 (매우 길다) -->
                    <rect x="204" y="78" width="52" height="10" rx="1" fill="#111114"/>
                    <!-- 총구 -->
                    <rect x="253" y="76" width="5" height="14" rx="1" fill="#0d0d10"/>
                    <!-- 아래쪽 나무 스톡 -->
                    <path d="M50 106 L130 100 L204 96 L130 108 L50 114 Z" fill="#2a1608"/>
                    <!-- 트리거 가드 -->
                    <path d="M80 106 Q92 118 104 106" fill="none" stroke="#111114" stroke-width="3"/>
                    <!-- 트리거 -->
                    <rect x="88" y="100" width="5" height="14" rx="2" fill="#141414"/>
                    <!-- 스나이퍼 스코프 (Kar98k ZF42) -->
                    <rect x="62" y="60" width="56" height="14" rx="3" fill="#0d1018"/>
                    <rect x="65" y="62" width="50" height="10" rx="2" fill="#0a0d14"/>
                    <circle cx="74" cy="67" r="4" fill="#060d18"/>
                    <circle cx="108" cy="67" r="4" fill="#060d18"/>
                    <!-- 가늠자 -->
                    <rect x="54" y="68" width="4" height="7" rx="1" fill="#c8a96e44"/>
                    <text x="72" y="90" font-family="Arial" font-size="6" fill="#c8a96e55" font-weight="bold" letter-spacing="1">KAR98K</text>
                </svg>
            </div>
            <div class="product-body">
                <div class="badge">SNIPER</div>
                <div class="pname">Kar98k</div>
                <div class="pdesc">2차대전 독일군 제식 소총. 스코프 기본 포함.<br>볼트액션 리얼 조작감 재현.</div>
                <div class="pprice">1,720,000원</div>
                <div class="card-footer">
                    <span style="font-size:.65rem;color:#8888aa;letter-spacing:1px;">재고 · 다량</span>
                    <a href="/worst/cart.php?add=7" class="card-btn">장바구니 담기</a>
                </div>
            </div>
        </div>

        <!-- 에어건 추가: Glock17 -->
        <div class="product-card">
            <div class="product-img-wrap">
                <svg width="260" height="160" viewBox="0 0 260 160" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <!-- 슬라이드 -->
                    <rect x="80" y="56" width="130" height="36" rx="3" fill="#141420"/>
                    <!-- 슬라이드 세레이션 -->
                    <line x1="186" y1="58" x2="186" y2="90" stroke="#0e0e18" stroke-width="2"/>
                    <line x1="194" y1="58" x2="194" y2="90" stroke="#0e0e18" stroke-width="2"/>
                    <line x1="202" y1="58" x2="202" y2="90" stroke="#0e0e18" stroke-width="2"/>
                    <!-- 총열 (슬라이드 앞으로 돌출) -->
                    <rect x="206" y="64" width="42" height="16" rx="2" fill="#0e0e18"/>
                    <!-- 프레임 -->
                    <rect x="80" y="90" width="100" height="18" rx="2" fill="#111118"/>
                    <!-- 피카티니 레일 -->
                    <rect x="96" y="108" width="66" height="6" rx="1" fill="#0e0e16"/>
                    <rect x="100" y="106" width="6" height="4" rx="1" fill="#0a0a12"/>
                    <rect x="112" y="106" width="6" height="4" rx="1" fill="#0a0a12"/>
                    <rect x="124" y="106" width="6" height="4" rx="1" fill="#0a0a12"/>
                    <!-- 손잡이 -->
                    <path d="M96 108 L104 152 Q108 160 118 160 L136 160 Q144 158 142 148 L134 108Z" fill="#101018"/>
                    <!-- 트리거 가드 -->
                    <path d="M80 108 Q80 124 96 124 Q112 124 112 108" fill="none" stroke="#0e0e18" stroke-width="4"/>
                    <!-- 트리거 -->
                    <rect x="90" y="108" width="5" height="16" rx="2" fill="#141420"/>
                    <!-- 탄창 -->
                    <rect x="106" y="112" width="22" height="40" rx="2" fill="#0d0d16"/>
                    <!-- 가늠자/가늠쇠 -->
                    <rect x="84" y="52" width="4" height="8" rx="1" fill="#c8a96e44"/>
                    <rect x="196" y="52" width="4" height="8" rx="1" fill="#c8a96e44"/>
                    <text x="120" y="80" font-family="Arial" font-size="6.5" fill="#c8a96e55" font-weight="bold" letter-spacing="1">GLOCK 17</text>
                </svg>
            </div>
            <div class="product-body">
                <div class="badge new">NEW</div>
                <div class="pname">Glock 17 Gen5</div>
                <div class="pdesc">오스트리아 경찰 제식 권총. GBB 가스 블로우백.<br>리얼한 슬라이드 작동감.</div>
                <div class="pprice">480,000원</div>
                <div class="card-footer">
                    <span style="font-size:.65rem;color:#8888aa;letter-spacing:1px;">재고 · 다량</span>
                    <a href="/worst/cart.php?add=8" class="card-btn">장바구니 담기</a>
                </div>
            </div>
        </div>

        <!-- 에어건 추가: Desert Eagle -->
        <div class="product-card">
            <div class="product-img-wrap">
                <svg width="260" height="160" viewBox="0 0 260 160" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <!-- 슬라이드 (DE는 각지고 크다) -->
                    <rect x="60" y="48" width="150" height="44" rx="4" fill="#131320"/>
                    <!-- 슬라이드 각도면 -->
                    <path d="M60 48 L74 40 L210 40 L210 48Z" fill="#0e0e1c"/>
                    <!-- 총열 돌출 -->
                    <rect x="210" y="56" width="32" height="18" rx="2" fill="#0e0e18"/>
                    <!-- 프레임 -->
                    <rect x="60" y="92" width="116" height="20" rx="2" fill="#101018"/>
                    <!-- 손잡이 (큰 손잡이) -->
                    <path d="M70 112 L80 158 Q86 168 98 168 L120 168 Q130 165 128 155 L118 112Z" fill="#0e0e1a"/>
                    <!-- 트리거 가드 (큰 가드) -->
                    <path d="M60 112 Q58 132 76 132 Q94 132 92 112" fill="none" stroke="#0d0d18" stroke-width="5"/>
                    <!-- 트리거 -->
                    <rect x="70" y="110" width="6" height="18" rx="2" fill="#141420"/>
                    <!-- 탄창 -->
                    <rect x="88" y="116" width="26" height="42" rx="3" fill="#0c0c14"/>
                    <!-- 로타리 배럴 표시 -->
                    <circle cx="180" cy="70" r="8" fill="#0a0a14" stroke="#1a1a24" stroke-width="1"/>
                    <circle cx="180" cy="70" r="4" fill="#060610"/>
                    <!-- 가늠자/가늠쇠 -->
                    <rect x="66" y="36" width="5" height="8" rx="1" fill="#c8a96e44"/>
                    <rect x="200" y="36" width="5" height="8" rx="1" fill="#c8a96e44"/>
                    <text x="110" y="74" font-family="Arial" font-size="6" fill="#c8a96e55" font-weight="bold" letter-spacing="1">DESERT EAGLE .50AE</text>
                </svg>
            </div>
            <div class="product-body">
                <div class="badge hot">HOT</div>
                <div class="pname">Desert Eagle .50AE</div>
                <div class="pdesc">전설적인 이스라엘제 대구경 권총. 압도적 존재감.<br>가스 블로우백 · 실총 중량 재현.</div>
                <div class="pprice">620,000원</div>
                <div class="card-footer">
                    <span style="font-size:.65rem;color:#8888aa;letter-spacing:1px;">재고 · 소량</span>
                    <a href="/worst/cart.php?add=9" class="card-btn">장바구니 담기</a>
                </div>
            </div>
        </div>

<?php elseif ($cat === 'bb'): ?>

        <!-- BB탄 1: 0.20g 화이트 -->
        <div class="product-card">
            <div class="product-img-wrap">
                <svg width="260" height="160" viewBox="0 0 260 160" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <!-- 용기 본체 -->
                    <rect x="80" y="30" width="100" height="110" rx="8" fill="#111118"/>
                    <rect x="88" y="38" width="84" height="94" rx="6" fill="#0e0e16"/>
                    <!-- 뚜껑 -->
                    <rect x="88" y="24" width="84" height="18" rx="6" fill="#1a1a28"/>
                    <!-- BB탄 알갱이들 (용기 안) -->
                    <circle cx="108" cy="80" r="7" fill="#5a5a6a"/>
                    <circle cx="130" cy="70" r="7" fill="#5a5a6a"/>
                    <circle cx="152" cy="80" r="7" fill="#5a5a6a"/>
                    <circle cx="118" cy="96" r="7" fill="#5a5a6a"/>
                    <circle cx="142" cy="96" r="7" fill="#5a5a6a"/>
                    <circle cx="108" cy="112" r="7" fill="#4a4a5a"/>
                    <circle cx="130" cy="118" r="7" fill="#4a4a5a"/>
                    <circle cx="152" cy="112" r="7" fill="#4a4a5a"/>
                    <!-- 라벨 텍스트 -->
                    <rect x="94" y="48" width="72" height="18" rx="2" fill="#1e1e2e"/>
                    <text x="130" y="61" font-family="Arial" font-size="9" fill="#c8a96e88" font-weight="bold" text-anchor="middle" letter-spacing="1">0.20g</text>
                    <text x="130" y="42" font-family="Arial" font-size="6" fill="#88889a" text-anchor="middle" letter-spacing="2">BB PELLETS</text>
                </svg>
            </div>
            <div class="product-body">
                <div class="badge best">BEST</div>
                <div class="pname">0.20g 화이트 BB탄 5000발</div>
                <div class="pdesc">입문용 표준 중량. 전동건 전 기종 호환.<br>정밀 연마 공정 · 이음매 없는 완구구.</div>
                <div class="pprice">89,000원</div>
                <div class="card-footer">
                    <span style="font-size:.65rem;color:#8888aa;letter-spacing:1px;">재고 · 다량</span>
                    <a href="/worst/cart.php?add=10" class="card-btn">장바구니 담기</a>
                </div>
            </div>
        </div>

        <!-- BB탄 2: 0.25g -->
        <div class="product-card">
            <div class="product-img-wrap">
                <svg width="260" height="160" viewBox="0 0 260 160" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <rect x="80" y="30" width="100" height="110" rx="8" fill="#111118"/>
                    <rect x="88" y="38" width="84" height="94" rx="6" fill="#0e0e16"/>
                    <rect x="88" y="24" width="84" height="18" rx="6" fill="#1a1a28"/>
                    <circle cx="108" cy="80" r="7" fill="#6a6a7a"/>
                    <circle cx="130" cy="70" r="7" fill="#6a6a7a"/>
                    <circle cx="152" cy="80" r="7" fill="#6a6a7a"/>
                    <circle cx="118" cy="96" r="7" fill="#6a6a7a"/>
                    <circle cx="142" cy="96" r="7" fill="#6a6a7a"/>
                    <circle cx="108" cy="112" r="7" fill="#5a5a6a"/>
                    <circle cx="130" cy="118" r="7" fill="#5a5a6a"/>
                    <circle cx="152" cy="112" r="7" fill="#5a5a6a"/>
                    <rect x="94" y="48" width="72" height="18" rx="2" fill="#1e1e2e"/>
                    <text x="130" y="61" font-family="Arial" font-size="9" fill="#c8a96e88" font-weight="bold" text-anchor="middle" letter-spacing="1">0.25g</text>
                    <text x="130" y="42" font-family="Arial" font-size="6" fill="#88889a" text-anchor="middle" letter-spacing="2">BB PELLETS</text>
                </svg>
            </div>
            <div class="product-body">
                <div class="badge hot">HOT</div>
                <div class="pname">0.25g 레귤러 BB탄 3000발</div>
                <div class="pdesc">중급 중량. 비거리와 정확도 균형 최적화.<br>홉업 세팅 25~30m 유효사거리.</div>
                <div class="pprice">74,000원</div>
                <div class="card-footer">
                    <span style="font-size:.65rem;color:#8888aa;letter-spacing:1px;">재고 · 다량</span>
                    <a href="/worst/cart.php?add=11" class="card-btn">장바구니 담기</a>
                </div>
            </div>
        </div>

        <!-- BB탄 3: 0.28g -->
        <div class="product-card">
            <div class="product-img-wrap">
                <svg width="260" height="160" viewBox="0 0 260 160" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <rect x="80" y="30" width="100" height="110" rx="8" fill="#111118"/>
                    <rect x="88" y="38" width="84" height="94" rx="6" fill="#0e0e16"/>
                    <rect x="88" y="24" width="84" height="18" rx="6" fill="#1a2a1a"/>
                    <circle cx="108" cy="80" r="7" fill="#4a6a4a"/>
                    <circle cx="130" cy="70" r="7" fill="#4a6a4a"/>
                    <circle cx="152" cy="80" r="7" fill="#4a6a4a"/>
                    <circle cx="118" cy="96" r="7" fill="#4a6a4a"/>
                    <circle cx="142" cy="96" r="7" fill="#4a6a4a"/>
                    <circle cx="108" cy="112" r="7" fill="#3a5a3a"/>
                    <circle cx="130" cy="118" r="7" fill="#3a5a3a"/>
                    <circle cx="152" cy="112" r="7" fill="#3a5a3a"/>
                    <rect x="94" y="48" width="72" height="18" rx="2" fill="#1a2a1a"/>
                    <text x="130" y="61" font-family="Arial" font-size="9" fill="#c8a96e88" font-weight="bold" text-anchor="middle" letter-spacing="1">0.28g</text>
                    <text x="130" y="42" font-family="Arial" font-size="6" fill="#88889a" text-anchor="middle" letter-spacing="2">HEAVY BB</text>
                </svg>
            </div>
            <div class="product-body">
                <div class="badge"></div>
                <div class="pname">0.28g 헤비 BB탄 2000발</div>
                <div class="pdesc">고중량 헤비급. 장거리 저격 & 강한 바람 환경에 최적.<br>스나이퍼 라이플 전용 추천.</div>
                <div class="pprice">68,000원</div>
                <div class="card-footer">
                    <span style="font-size:.65rem;color:#8888aa;letter-spacing:1px;">재고 · 다량</span>
                    <a href="/worst/cart.php?add=12" class="card-btn">장바구니 담기</a>
                </div>
            </div>
        </div>

        <!-- BB탄 4: 0.30g -->
        <div class="product-card">
            <div class="product-img-wrap">
                <svg width="260" height="160" viewBox="0 0 260 160" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <rect x="80" y="30" width="100" height="110" rx="8" fill="#111118"/>
                    <rect x="88" y="38" width="84" height="94" rx="6" fill="#100e0e"/>
                    <rect x="88" y="24" width="84" height="18" rx="6" fill="#2a1a1a"/>
                    <circle cx="108" cy="80" r="7" fill="#6a3a3a"/>
                    <circle cx="130" cy="70" r="7" fill="#6a3a3a"/>
                    <circle cx="152" cy="80" r="7" fill="#6a3a3a"/>
                    <circle cx="118" cy="96" r="7" fill="#6a3a3a"/>
                    <circle cx="142" cy="96" r="7" fill="#6a3a3a"/>
                    <circle cx="108" cy="112" r="7" fill="#5a2a2a"/>
                    <circle cx="130" cy="118" r="7" fill="#5a2a2a"/>
                    <circle cx="152" cy="112" r="7" fill="#5a2a2a"/>
                    <rect x="94" y="48" width="72" height="18" rx="2" fill="#2a1a1a"/>
                    <text x="130" y="61" font-family="Arial" font-size="9" fill="#c8a96e88" font-weight="bold" text-anchor="middle" letter-spacing="1">0.30g</text>
                    <text x="130" y="42" font-family="Arial" font-size="6" fill="#88889a" text-anchor="middle" letter-spacing="2">PREMIUM BB</text>
                </svg>
            </div>
            <div class="product-body">
                <div class="badge new">NEW</div>
                <div class="pname">0.30g 프리미엄 BB탄 1000발</div>
                <div class="pdesc">최고중량 프리미엄 라인. 바이오 분해 소재.<br>실내 CQB 환경 정밀 타격 최강.</div>
                <div class="pprice">45,000원</div>
                <div class="card-footer">
                    <span style="font-size:.65rem;color:#8888aa;letter-spacing:1px;">재고 · 한정</span>
                    <a href="/worst/cart.php?add=13" class="card-btn">장바구니 담기</a>
                </div>
            </div>
        </div>

        <!-- BB탄 5: 트레이서 야광 -->
        <div class="product-card">
            <div class="product-img-wrap">
                <svg width="260" height="160" viewBox="0 0 260 160" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <rect x="80" y="30" width="100" height="110" rx="8" fill="#0a0a16"/>
                    <rect x="88" y="38" width="84" height="94" rx="6" fill="#080812"/>
                    <rect x="88" y="24" width="84" height="18" rx="6" fill="#0a1a2a"/>
                    <!-- 빛나는 BB탄들 -->
                    <circle cx="108" cy="80" r="7" fill="#0a4a6a"/>
                    <circle cx="108" cy="80" r="5" fill="#1a8aaa" opacity=".7"/>
                    <circle cx="130" cy="70" r="7" fill="#0a4a6a"/>
                    <circle cx="130" cy="70" r="5" fill="#1a8aaa" opacity=".7"/>
                    <circle cx="152" cy="80" r="7" fill="#0a4a6a"/>
                    <circle cx="152" cy="80" r="5" fill="#1a8aaa" opacity=".7"/>
                    <circle cx="118" cy="96" r="7" fill="#0a4a6a"/>
                    <circle cx="118" cy="96" r="5" fill="#1a8aaa" opacity=".7"/>
                    <circle cx="142" cy="96" r="7" fill="#0a4a6a"/>
                    <circle cx="142" cy="96" r="5" fill="#1a8aaa" opacity=".7"/>
                    <circle cx="130" cy="118" r="7" fill="#083a5a"/>
                    <circle cx="130" cy="118" r="5" fill="#0a6a8a" opacity=".6"/>
                    <!-- 글로우 이펙트 -->
                    <circle cx="130" cy="80" r="40" fill="url(#glow)" opacity=".15"/>
                    <defs>
                        <radialGradient id="glow" cx="50%" cy="50%" r="50%">
                            <stop offset="0%" stop-color="#1a8aaa"/>
                            <stop offset="100%" stop-color="transparent"/>
                        </radialGradient>
                    </defs>
                    <rect x="94" y="48" width="72" height="18" rx="2" fill="#0a1a2a"/>
                    <text x="130" y="61" font-family="Arial" font-size="7.5" fill="#4aaacc" font-weight="bold" text-anchor="middle" letter-spacing="1">TRACER</text>
                    <text x="130" y="42" font-family="Arial" font-size="6" fill="#3a7a9a" text-anchor="middle" letter-spacing="2">GLOW BB</text>
                </svg>
            </div>
            <div class="product-body">
                <div class="badge new">NEW</div>
                <div class="pname">트레이서 야광 BB탄 1500발</div>
                <div class="pdesc">야간 작전 필수템. UV 충전식 발광 소재.<br>트레이서 유닛 장착 시 탄도 가시화.</div>
                <div class="pprice">92,000원</div>
                <div class="card-footer">
                    <span style="font-size:.65rem;color:#8888aa;letter-spacing:1px;">재고 · 소량</span>
                    <a href="/worst/cart.php?add=14" class="card-btn">장바구니 담기</a>
                </div>
            </div>
        </div>

<?php elseif ($cat === 'tactical'): ?>

        <!-- 전술 장비 1: MOLLE 조끼 -->
        <div class="product-card">
            <div class="product-img-wrap">
                <svg width="260" height="160" viewBox="0 0 260 160" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <!-- 조끼 본체 -->
                    <path d="M60 30 L80 16 L180 16 L200 30 L200 140 L60 140Z" fill="#141420"/>
                    <!-- 어깨 부분 -->
                    <path d="M60 30 L80 16 L80 30Z" fill="#101018"/>
                    <path d="M200 30 L180 16 L180 30Z" fill="#101018"/>
                    <!-- MOLLE 웨빙 줄 -->
                    <rect x="70" y="40" width="60" height="4" rx="1" fill="#0e0e1a"/>
                    <rect x="70" y="50" width="60" height="4" rx="1" fill="#0e0e1a"/>
                    <rect x="70" y="60" width="60" height="4" rx="1" fill="#0e0e1a"/>
                    <rect x="70" y="70" width="60" height="4" rx="1" fill="#0e0e1a"/>
                    <rect x="140" y="40" width="50" height="4" rx="1" fill="#0e0e1a"/>
                    <rect x="140" y="50" width="50" height="4" rx="1" fill="#0e0e1a"/>
                    <rect x="140" y="60" width="50" height="4" rx="1" fill="#0e0e1a"/>
                    <rect x="140" y="70" width="50" height="4" rx="1" fill="#0e0e1a"/>
                    <!-- 탄창 파우치들 -->
                    <rect x="72" y="44" width="16" height="24" rx="2" fill="#1a1a28"/>
                    <rect x="92" y="44" width="16" height="24" rx="2" fill="#1a1a28"/>
                    <rect x="112" y="44" width="16" height="24" rx="2" fill="#1a1a28"/>
                    <!-- 버클 -->
                    <rect x="118" y="90" width="24" height="10" rx="3" fill="#1e1e2e" stroke="#c8a96e33" stroke-width="1"/>
                    <rect x="122" y="93" width="16" height="4" rx="1" fill="#0e0e18"/>
                    <!-- 지퍼 라인 -->
                    <line x1="130" y1="30" x2="130" y2="90" stroke="#0d0d1a" stroke-width="2" stroke-dasharray="4,3"/>
                    <text x="130" y="128" font-family="Arial" font-size="6" fill="#c8a96e55" font-weight="bold" text-anchor="middle" letter-spacing="2">MOLLE VEST</text>
                </svg>
            </div>
            <div class="product-body">
                <div class="badge hot">HOT</div>
                <div class="pname">MOLLE 전술 조끼</div>
                <div class="pdesc">밀스펙 MOLLE 웨빙 시스템. 탄창 6개 기본 포함.<br>조절식 버클 · 원사이즈 핏.</div>
                <div class="pprice">320,000원</div>
                <div class="card-footer">
                    <span style="font-size:.65rem;color:#8888aa;letter-spacing:1px;">재고 · 다량</span>
                    <a href="/worst/cart.php?add=15" class="card-btn">장바구니 담기</a>
                </div>
            </div>
        </div>

        <!-- 전술 장비 2: 레그 홀스터 -->
        <div class="product-card">
            <div class="product-img-wrap">
                <svg width="260" height="160" viewBox="0 0 260 160" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <!-- 허벅지 마운트 플레이트 -->
                    <rect x="90" y="20" width="80" height="16" rx="3" fill="#111118"/>
                    <!-- 스트랩 -->
                    <rect x="98" y="10" width="8" height="14" rx="2" fill="#0e0e16"/>
                    <rect x="154" y="10" width="8" height="14" rx="2" fill="#0e0e16"/>
                    <!-- 홀스터 본체 -->
                    <path d="M96 36 L164 36 L168 120 Q168 132 156 132 L104 132 Q92 132 92 120Z" fill="#141420"/>
                    <!-- 권총 윤곽 (글록 형태) -->
                    <rect x="110" y="50" width="80" height="28" rx="3" fill="#0e0e18" opacity=".6"/>
                    <path d="M112 78 L120 112 Q124 120 132 120 L148 120 Q154 118 152 108 L144 78Z" fill="#0e0e18" opacity=".6"/>
                    <!-- 잠금 버튼 -->
                    <circle cx="130" cy="44" r="6" fill="#1a1a28" stroke="#c8a96e44" stroke-width="1"/>
                    <circle cx="130" cy="44" r="3" fill="#c8a96e33"/>
                    <!-- 레그 스트랩 -->
                    <rect x="88" y="110" width="84" height="8" rx="3" fill="#0e0e16"/>
                    <rect x="86" y="125" width="88" height="8" rx="3" fill="#0e0e16"/>
                    <text x="130" y="148" font-family="Arial" font-size="6" fill="#c8a96e55" font-weight="bold" text-anchor="middle" letter-spacing="2">LEG HOLSTER</text>
                </svg>
            </div>
            <div class="product-body">
                <div class="badge new">NEW</div>
                <div class="pname">전술 레그 홀스터</div>
                <div class="pdesc">권총 전용 퀵드로우 홀스터. 허벅지 마운트 플레이트.<br>글록/1911 등 범용 호환.</div>
                <div class="pprice">145,000원</div>
                <div class="card-footer">
                    <span style="font-size:.65rem;color:#8888aa;letter-spacing:1px;">재고 · 다량</span>
                    <a href="/worst/cart.php?add=16" class="card-btn">장바구니 담기</a>
                </div>
            </div>
        </div>

        <!-- 전술 장비 3: FAST 헬멧 -->
        <div class="product-card">
            <div class="product-img-wrap">
                <svg width="260" height="160" viewBox="0 0 260 160" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <!-- 헬멧 돔 -->
                    <path d="M80 100 Q80 30 130 24 Q180 30 180 100Z" fill="#131320"/>
                    <!-- 헬멧 림 -->
                    <rect x="74" y="96" width="112" height="14" rx="4" fill="#0e0e1c"/>
                    <!-- 나이트비전 마운트 -->
                    <rect x="112" y="24" width="36" height="14" rx="3" fill="#111118"/>
                    <rect x="122" y="20" width="16" height="8" rx="2" fill="#0e0e16"/>
                    <!-- 레일 (사이드) -->
                    <rect x="74" y="60" width="14" height="30" rx="2" fill="#0e0e18"/>
                    <rect x="172" y="60" width="14" height="30" rx="2" fill="#0e0e18"/>
                    <!-- 레일 노치 -->
                    <rect x="76" y="65" width="10" height="3" rx="1" fill="#0a0a14"/>
                    <rect x="76" y="73" width="10" height="3" rx="1" fill="#0a0a14"/>
                    <rect x="76" y="81" width="10" height="3" rx="1" fill="#0a0a14"/>
                    <rect x="174" y="65" width="10" height="3" rx="1" fill="#0a0a14"/>
                    <rect x="174" y="73" width="10" height="3" rx="1" fill="#0a0a14"/>
                    <rect x="174" y="81" width="10" height="3" rx="1" fill="#0a0a14"/>
                    <!-- 친 스트랩 -->
                    <path d="M88 110 Q88 128 104 132 Q120 136 130 136 Q140 136 156 132 Q172 128 172 110" fill="none" stroke="#0e0e18" stroke-width="5"/>
                    <text x="130" y="152" font-family="Arial" font-size="6" fill="#c8a96e55" font-weight="bold" text-anchor="middle" letter-spacing="2">FAST HELMET</text>
                </svg>
            </div>
            <div class="product-body">
                <div class="badge best">BEST</div>
                <div class="pname">FAST 전술 헬멧</div>
                <div class="pdesc">특수부대 운용 FAST 헬멧 레플리카. NVG 마운트 포함.<br>양측 레일 · 조절식 서스펜션.</div>
                <div class="pprice">280,000원</div>
                <div class="card-footer">
                    <span style="font-size:.65rem;color:#8888aa;letter-spacing:1px;">재고 · 다량</span>
                    <a href="/worst/cart.php?add=17" class="card-btn">장바구니 담기</a>
                </div>
            </div>
        </div>

        <!-- 전술 장비 4: 탄창 파우치 -->
        <div class="product-card">
            <div class="product-img-wrap">
                <svg width="260" height="160" viewBox="0 0 260 160" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <!-- 파우치 3개 배열 -->
                    <rect x="50" y="30" width="44" height="100" rx="4" fill="#131320"/>
                    <rect x="108" y="30" width="44" height="100" rx="4" fill="#131320"/>
                    <rect x="166" y="30" width="44" height="100" rx="4" fill="#131320"/>
                    <!-- 탄창 윤곽 -->
                    <rect x="56" y="36" width="32" height="60" rx="3" fill="#0e0e1a"/>
                    <rect x="114" y="36" width="32" height="60" rx="3" fill="#0e0e1a"/>
                    <rect x="172" y="36" width="32" height="60" rx="3" fill="#0e0e1a"/>
                    <!-- 커버 플랩 -->
                    <rect x="50" y="24" width="44" height="12" rx="3" fill="#1a1a28"/>
                    <rect x="108" y="24" width="44" height="12" rx="3" fill="#1a1a28"/>
                    <rect x="166" y="24" width="44" height="12" rx="3" fill="#1a1a28"/>
                    <!-- MOLLE 스트랩 -->
                    <rect x="50" y="108" width="44" height="6" rx="1" fill="#0e0e18"/>
                    <rect x="50" y="118" width="44" height="6" rx="1" fill="#0e0e18"/>
                    <rect x="108" y="108" width="44" height="6" rx="1" fill="#0e0e18"/>
                    <rect x="108" y="118" width="44" height="6" rx="1" fill="#0e0e18"/>
                    <rect x="166" y="108" width="44" height="6" rx="1" fill="#0e0e18"/>
                    <rect x="166" y="118" width="44" height="6" rx="1" fill="#0e0e18"/>
                    <text x="130" y="150" font-family="Arial" font-size="6" fill="#c8a96e55" font-weight="bold" text-anchor="middle" letter-spacing="2">MAG POUCH x3</text>
                </svg>
            </div>
            <div class="product-body">
                <div class="badge"></div>
                <div class="pname">전술 탄창 파우치 3개 세트</div>
                <div class="pdesc">M4/AK/K2 탄창 공용. MOLLE 체결 방식.<br>퀵-릴리즈 플랩 · 내부 폼 삽입.</div>
                <div class="pprice">95,000원</div>
                <div class="card-footer">
                    <span style="font-size:.65rem;color:#8888aa;letter-spacing:1px;">재고 · 다량</span>
                    <a href="/worst/cart.php?add=18" class="card-btn">장바구니 담기</a>
                </div>
            </div>
        </div>

        <!-- 전술 장비 5: 도트 사이트 -->
        <div class="product-card">
            <div class="product-img-wrap">
                <svg width="260" height="160" viewBox="0 0 260 160" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <!-- 본체 -->
                    <rect x="70" y="52" width="120" height="56" rx="6" fill="#0e0e1c"/>
                    <!-- 렌즈 앞 -->
                    <rect x="66" y="58" width="16" height="44" rx="4" fill="#0a0a18"/>
                    <rect x="68" y="62" width="12" height="36" rx="3" fill="#06060e"/>
                    <circle cx="74" cy="80" r="10" fill="#060c18" stroke="#1a1a2a" stroke-width="1"/>
                    <!-- 렌즈 뒤 -->
                    <rect x="178" y="60" width="14" height="40" rx="4" fill="#0a0a18"/>
                    <rect x="180" y="64" width="10" height="32" rx="3" fill="#06060e"/>
                    <circle cx="185" cy="80" r="8" fill="#060c18" stroke="#1a1a2a" stroke-width="1"/>
                    <!-- 도트 포인트 -->
                    <circle cx="74" cy="80" r="2" fill="#c8200a" opacity=".9"/>
                    <!-- 마운트 베이스 -->
                    <rect x="78" y="104" width="104" height="14" rx="3" fill="#0d0d18"/>
                    <!-- 레일 마운트 -->
                    <rect x="86" y="114" width="88" height="8" rx="2" fill="#0a0a14"/>
                    <rect x="92" y="112" width="6" height="4" rx="1" fill="#080810"/>
                    <rect x="104" y="112" width="6" height="4" rx="1" fill="#080810"/>
                    <rect x="116" y="112" width="6" height="4" rx="1" fill="#080810"/>
                    <rect x="128" y="112" width="6" height="4" rx="1" fill="#080810"/>
                    <rect x="140" y="112" width="6" height="4" rx="1" fill="#080810"/>
                    <rect x="152" y="112" width="6" height="4" rx="1" fill="#080810"/>
                    <!-- 조절 노브 -->
                    <circle cx="130" cy="52" r="8" fill="#111118" stroke="#1a1a28" stroke-width="1"/>
                    <circle cx="82" cy="80" r="5" fill="#111118" stroke="#1a1a28" stroke-width="1"/>
                    <text x="130" y="140" font-family="Arial" font-size="6" fill="#c8a96e55" font-weight="bold" text-anchor="middle" letter-spacing="2">DOT SIGHT</text>
                </svg>
            </div>
            <div class="product-body">
                <div class="badge new">NEW</div>
                <div class="pname">T1 레드 도트 사이트</div>
                <div class="pdesc">T1 스타일 소형 도트 사이트. 11단계 밝기 조절.<br>피카티니 / 위버 레일 양용.</div>
                <div class="pprice">165,000원</div>
                <div class="card-footer">
                    <span style="font-size:.65rem;color:#8888aa;letter-spacing:1px;">재고 · 다량</span>
                    <a href="/worst/cart.php?add=19" class="card-btn">장바구니 담기</a>
                </div>
            </div>
        </div>

        <!-- 전술 장비 6: 웨폰 라이트 -->
        <div class="product-card">
            <div class="product-img-wrap">
                <svg width="260" height="160" viewBox="0 0 260 160" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <!-- 라이트 본체 -->
                    <rect x="60" y="60" width="140" height="40" rx="8" fill="#111118"/>
                    <!-- 헤드 (반사체) -->
                    <rect x="58" y="56" width="36" height="48" rx="10" fill="#0e0e1c"/>
                    <circle cx="76" cy="80" r="16" fill="#0a0a16" stroke="#1a1a24" stroke-width="1"/>
                    <circle cx="76" cy="80" r="10" fill="#141428"/>
                    <!-- 광원 -->
                    <circle cx="76" cy="80" r="6" fill="#606080" opacity=".6"/>
                    <circle cx="76" cy="80" r="3" fill="#9090b0" opacity=".8"/>
                    <!-- 바디 세레이션 -->
                    <line x1="120" y1="62" x2="120" y2="98" stroke="#0d0d18" stroke-width="2"/>
                    <line x1="130" y1="62" x2="130" y2="98" stroke="#0d0d18" stroke-width="2"/>
                    <line x1="140" y1="62" x2="140" y2="98" stroke="#0d0d18" stroke-width="2"/>
                    <line x1="150" y1="62" x2="150" y2="98" stroke="#0d0d18" stroke-width="2"/>
                    <!-- 스위치 -->
                    <rect x="170" y="68" width="20" height="24" rx="4" fill="#1a1a28"/>
                    <rect x="174" y="72" width="12" height="16" rx="3" fill="#c8a96e22"/>
                    <!-- 마운트 클램프 -->
                    <rect x="92" y="96" width="60" height="18" rx="4" fill="#0e0e18"/>
                    <rect x="98" y="100" width="48" height="10" rx="2" fill="#0a0a14"/>
                    <!-- 레일 클립 -->
                    <rect x="104" y="108" width="8" height="8" rx="2" fill="#0d0d18" stroke="#c8a96e22" stroke-width="1"/>
                    <rect x="128" y="108" width="8" height="8" rx="2" fill="#0d0d18" stroke="#c8a96e22" stroke-width="1"/>
                    <text x="130" y="130" font-family="Arial" font-size="6" fill="#c8a96e55" font-weight="bold" text-anchor="middle" letter-spacing="1">WEAPON LIGHT 1000LM</text>
                </svg>
            </div>
            <div class="product-body">
                <div class="badge hot">HOT</div>
                <div class="pname">X300 웨폰 라이트 1000lm</div>
                <div class="pdesc">총기 레일 직결 택티컬 라이트. 1000루멘 고출력.<br>전술 스위치 / CR123A 배터리.</div>
                <div class="pprice">245,000원</div>
                <div class="card-footer">
                    <span style="font-size:.65rem;color:#8888aa;letter-spacing:1px;">재고 · 다량</span>
                    <a href="/worst/cart.php?add=20" class="card-btn">장바구니 담기</a>
                </div>
            </div>
        </div>

<?php elseif ($cat === 'parts'): ?>

        <!-- 부품 1: 하이토크 모터 -->
        <div class="product-card">
            <div class="product-img-wrap">
                <svg width="260" height="160" viewBox="0 0 260 160" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <!-- 모터 원통 -->
                    <rect x="60" y="46" width="140" height="68" rx="16" fill="#111118"/>
                    <!-- 앞면 -->
                    <ellipse cx="60" cy="80" rx="14" ry="34" fill="#0e0e1a"/>
                    <!-- 뒷면 -->
                    <ellipse cx="200" cy="80" rx="14" ry="34" fill="#0e0e1a"/>
                    <!-- 모터 축 -->
                    <rect x="46" y="75" width="18" height="10" rx="2" fill="#0a0a14"/>
                    <rect x="36" y="77" width="12" height="6" rx="1" fill="#060610"/>
                    <!-- 권선 라인 -->
                    <line x1="80" y1="46" x2="80" y2="114" stroke="#0d0d18" stroke-width="2"/>
                    <line x1="100" y1="46" x2="100" y2="114" stroke="#0d0d18" stroke-width="2"/>
                    <line x1="120" y1="46" x2="120" y2="114" stroke="#0d0d18" stroke-width="2"/>
                    <line x1="140" y1="46" x2="140" y2="114" stroke="#0d0d18" stroke-width="2"/>
                    <line x1="160" y1="46" x2="160" y2="114" stroke="#0d0d18" stroke-width="2"/>
                    <line x1="180" y1="46" x2="180" y2="114" stroke="#0d0d18" stroke-width="2"/>
                    <!-- 와이어 -->
                    <path d="M200 70 L220 62 L230 62" stroke="#c8300a" stroke-width="3" stroke-linecap="round" fill="none"/>
                    <path d="M200 90 L220 98 L230 98" stroke="#1a1a8a" stroke-width="3" stroke-linecap="round" fill="none"/>
                    <!-- 탭 단자 -->
                    <rect x="226" y="58" width="14" height="8" rx="2" fill="#c8300a" opacity=".7"/>
                    <rect x="226" y="94" width="14" height="8" rx="2" fill="#3a3ab0" opacity=".7"/>
                    <text x="130" y="142" font-family="Arial" font-size="6" fill="#c8a96e55" font-weight="bold" text-anchor="middle" letter-spacing="1">HIGH TORQUE MOTOR</text>
                </svg>
            </div>
            <div class="product-body">
                <div class="badge hot">HOT</div>
                <div class="pname">하이토크 모터 (롱 타입)</div>
                <div class="pdesc">Ver.2/3 기어박스 호환. 저항 최소화 고효율 권선.<br>토크 20% 향상 · RPM 35,000.</div>
                <div class="pprice">85,000원</div>
                <div class="card-footer">
                    <span style="font-size:.65rem;color:#8888aa;letter-spacing:1px;">재고 · 다량</span>
                    <a href="/worst/cart.php?add=21" class="card-btn">장바구니 담기</a>
                </div>
            </div>
        </div>

        <!-- 부품 2: 업그레이드 스프링 -->
        <div class="product-card">
            <div class="product-img-wrap">
                <svg width="260" height="160" viewBox="0 0 260 160" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <!-- 코일 스프링 -->
                    <path d="M50 80 Q62 60 74 80 Q86 100 98 80 Q110 60 122 80 Q134 100 146 80 Q158 60 170 80 Q182 100 194 80 Q206 60 218 80" stroke="#3a3a4a" stroke-width="7" fill="none" stroke-linecap="round"/>
                    <path d="M50 80 Q62 60 74 80 Q86 100 98 80 Q110 60 122 80 Q134 100 146 80 Q158 60 170 80 Q182 100 194 80 Q206 60 218 80" stroke="#4a4a5a" stroke-width="3" fill="none" stroke-linecap="round"/>
                    <!-- 스프링 끝 플레이트 -->
                    <rect x="36" y="72" width="18" height="16" rx="2" fill="#1a1a28"/>
                    <rect x="216" y="72" width="18" height="16" rx="2" fill="#1a1a28"/>
                    <!-- 스프링 가이드 (중심선) -->
                    <line x1="50" y1="80" x2="220" y2="80" stroke="#1a1a28" stroke-width="2" stroke-dasharray="8,6"/>
                    <!-- 라벨 -->
                    <rect x="100" y="100" width="60" height="22" rx="4" fill="#0e0e1c"/>
                    <text x="130" y="115" font-family="Arial" font-size="9" fill="#c8a96e88" font-weight="bold" text-anchor="middle" letter-spacing="1">M120</text>
                    <text x="130" y="130" font-family="Arial" font-size="6" fill="#c8a96e55" font-weight="bold" text-anchor="middle" letter-spacing="2">SPRING</text>
                </svg>
            </div>
            <div class="product-body">
                <div class="badge new">NEW</div>
                <div class="pname">M120 업그레이드 스프링</div>
                <div class="pdesc">M90 / M110 / M120 선택 구매. 스틸 합금 소재.<br>초속 90~120m/s 출력 설정.</div>
                <div class="pprice">18,000원</div>
                <div class="card-footer">
                    <span style="font-size:.65rem;color:#8888aa;letter-spacing:1px;">재고 · 다량</span>
                    <a href="/worst/cart.php?add=22" class="card-btn">장바구니 담기</a>
                </div>
            </div>
        </div>

        <!-- 부품 3: 기어박스 완조립 -->
        <div class="product-card">
            <div class="product-img-wrap">
                <svg width="260" height="160" viewBox="0 0 260 160" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <!-- 기어박스 외형 -->
                    <rect x="60" y="36" width="140" height="88" rx="6" fill="#0e0e1c"/>
                    <rect x="66" y="42" width="128" height="76" rx="4" fill="#0c0c18"/>
                    <!-- 기어들 (3개: 섹터/베벨/스퍼) -->
                    <!-- 기어 1 -->
                    <circle cx="110" cy="80" r="22" fill="#141420" stroke="#1e1e2e" stroke-width="1"/>
                    <circle cx="110" cy="80" r="14" fill="#101018"/>
                    <circle cx="110" cy="80" r="4" fill="#0a0a14"/>
                    <!-- 기어 이빨 -->
                    <rect x="107" y="56" width="6" height="7" rx="1" fill="#1a1a28"/>
                    <rect x="107" y="97" width="6" height="7" rx="1" fill="#1a1a28"/>
                    <rect x="86" y="77" width="7" height="6" rx="1" fill="#1a1a28"/>
                    <rect x="127" y="77" width="7" height="6" rx="1" fill="#1a1a28"/>
                    <!-- 기어 2 -->
                    <circle cx="158" cy="80" r="18" fill="#141420" stroke="#1e1e2e" stroke-width="1"/>
                    <circle cx="158" cy="80" r="10" fill="#101018"/>
                    <circle cx="158" cy="80" r="3" fill="#0a0a14"/>
                    <rect x="155" y="60" width="6" height="6" rx="1" fill="#1a1a28"/>
                    <rect x="155" y="94" width="6" height="6" rx="1" fill="#1a1a28"/>
                    <rect x="138" y="77" width="6" height="6" rx="1" fill="#1a1a28"/>
                    <rect x="174" y="77" width="6" height="6" rx="1" fill="#1a1a28"/>
                    <!-- 피스톤 레일 -->
                    <rect x="66" y="62" width="35" height="36" rx="2" fill="#111120"/>
                    <rect x="68" y="66" width="30" height="28" rx="1" fill="#0c0c18"/>
                    <!-- 피스톤 -->
                    <rect x="70" y="70" width="24" height="18" rx="2" fill="#1a1a28"/>
                    <text x="130" y="140" font-family="Arial" font-size="6" fill="#c8a96e55" font-weight="bold" text-anchor="middle" letter-spacing="1">VER.2 GEARBOX</text>
                </svg>
            </div>
            <div class="product-body">
                <div class="badge best">BEST</div>
                <div class="pname">Ver.2 기어박스 완조립</div>
                <div class="pdesc">M4/MP5 계열 전 기종 호환. 폴리카보네이트 쉘.<br>모터 / 스프링 별도 · 즉시 장착.</div>
                <div class="pprice">185,000원</div>
                <div class="card-footer">
                    <span style="font-size:.65rem;color:#8888aa;letter-spacing:1px;">재고 · 다량</span>
                    <a href="/worst/cart.php?add=23" class="card-btn">장바구니 담기</a>
                </div>
            </div>
        </div>

        <!-- 부품 4: 홉업 고무 -->
        <div class="product-card">
            <div class="product-img-wrap">
                <svg width="260" height="160" viewBox="0 0 260 160" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <!-- 홉업 고무 (원통 링 형태) -->
                    <ellipse cx="130" cy="68" rx="40" ry="12" fill="#1a1a28" stroke="#2a2a38" stroke-width="1"/>
                    <rect x="90" y="68" width="80" height="24" fill="#141420"/>
                    <ellipse cx="130" cy="92" rx="40" ry="12" fill="#111118" stroke="#1e1e28" stroke-width="1"/>
                    <!-- 내경 -->
                    <ellipse cx="130" cy="68" rx="28" ry="8" fill="#0a0a16"/>
                    <rect x="102" y="68" width="56" height="24" fill="#0c0c14"/>
                    <ellipse cx="130" cy="92" rx="28" ry="8" fill="#080810"/>
                    <!-- 돌기 (홉업 버클) -->
                    <rect x="124" y="56" width="12" height="14" rx="3" fill="#1e1e2e"/>
                    <rect x="126" y="58" width="8" height="10" rx="2" fill="#c8a96e22"/>
                    <!-- 세트 3개 표시 -->
                    <text x="130" y="122" font-family="Arial" font-size="7" fill="#c8a96e66" font-weight="bold" text-anchor="middle">× 3 SET</text>
                    <text x="130" y="138" font-family="Arial" font-size="6" fill="#c8a96e55" font-weight="bold" text-anchor="middle" letter-spacing="2">HOP-UP RUBBER</text>
                </svg>
            </div>
            <div class="product-body">
                <div class="badge"></div>
                <div class="pname">정밀 홉업 고무 3개입</div>
                <div class="pdesc">소프트 / 미디엄 / 하드 3종 세트. 대부분의 챔버 호환.<br>비거리 10~15% 향상.</div>
                <div class="pprice">24,000원</div>
                <div class="card-footer">
                    <span style="font-size:.65rem;color:#8888aa;letter-spacing:1px;">재고 · 다량</span>
                    <a href="/worst/cart.php?add=24" class="card-btn">장바구니 담기</a>
                </div>
            </div>
        </div>

        <!-- 부품 5: 이너배럴 -->
        <div class="product-card">
            <div class="product-img-wrap">
                <svg width="260" height="160" viewBox="0 0 260 160" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <!-- 이너배럴 (긴 원통) -->
                    <rect x="30" y="72" width="200" height="16" rx="4" fill="#1e1e2c"/>
                    <rect x="30" y="74" width="200" height="12" rx="3" fill="#111120"/>
                    <!-- 내경 (보어) -->
                    <rect x="32" y="77" width="196" height="6" rx="2" fill="#08080e"/>
                    <!-- 스테인리스 반사 -->
                    <line x1="32" y1="74" x2="228" y2="74" stroke="#3a3a4a" stroke-width="1" opacity=".5"/>
                    <!-- 홉업 챔버 연결부 -->
                    <rect x="28" y="66" width="30" height="28" rx="3" fill="#141420"/>
                    <rect x="30" y="70" width="24" height="20" rx="2" fill="#0e0e18"/>
                    <!-- 길이 표시 -->
                    <line x1="30" y1="100" x2="230" y2="100" stroke="#1a1a28" stroke-width="1"/>
                    <line x1="30" y1="96" x2="30" y2="104" stroke="#1a1a28" stroke-width="1"/>
                    <line x1="230" y1="96" x2="230" y2="104" stroke="#1a1a28" stroke-width="1"/>
                    <text x="130" y="113" font-family="Arial" font-size="6" fill="#5a5a7a" text-anchor="middle" letter-spacing="1">363mm</text>
                    <text x="130" y="130" font-family="Arial" font-size="6.5" fill="#c8a96e66" font-weight="bold" text-anchor="middle" letter-spacing="1">6.03mm INNER BARREL</text>
                    <text x="130" y="145" font-family="Arial" font-size="5.5" fill="#4a4a5a" text-anchor="middle" letter-spacing="1">STAINLESS STEEL</text>
                </svg>
            </div>
            <div class="product-body">
                <div class="badge new">NEW</div>
                <div class="pname">6.03mm 스테인리스 이너배럴</div>
                <div class="pdesc">정밀 6.03mm 내경. 363mm / 430mm 선택.<br>탄도 집탄율 대폭 개선.</div>
                <div class="pprice">65,000원</div>
                <div class="card-footer">
                    <span style="font-size:.65rem;color:#8888aa;letter-spacing:1px;">재고 · 다량</span>
                    <a href="/worst/cart.php?add=25" class="card-btn">장바구니 담기</a>
                </div>
            </div>
        </div>

<?php elseif ($cat === 'protection'): ?>

        <!-- 보호장비 1: 풀페이스 마스크 -->
        <div class="product-card">
            <div class="product-img-wrap">
                <svg width="260" height="160" viewBox="0 0 260 160" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <!-- 마스크 외형 -->
                    <path d="M80 30 Q130 20 180 30 L188 110 Q180 140 130 148 Q80 140 72 110Z" fill="#131320"/>
                    <!-- 눈 보호 고글 부분 -->
                    <rect x="86" y="44" width="42" height="28" rx="8" fill="#0a0d1a"/>
                    <rect x="88" y="46" width="38" height="24" rx="7" fill="#06080e"/>
                    <rect x="132" y="44" width="42" height="28" rx="8" fill="#0a0d1a"/>
                    <rect x="134" y="46" width="38" height="24" rx="7" fill="#06080e"/>
                    <!-- 고글 틴트 -->
                    <rect x="90" y="48" width="34" height="20" rx="6" fill="#0d1520" opacity=".8"/>
                    <rect x="136" y="48" width="34" height="20" rx="6" fill="#0d1520" opacity=".8"/>
                    <!-- 코 브릿지 -->
                    <rect x="124" y="46" width="12" height="14" rx="4" fill="#111118"/>
                    <!-- 입 메쉬 -->
                    <rect x="94" y="84" width="72" height="30" rx="4" fill="#0a0a16"/>
                    <!-- 메쉬 패턴 -->
                    <line x1="100" y1="86" x2="100" y2="112" stroke="#0d0d18" stroke-width="2"/>
                    <line x1="108" y1="86" x2="108" y2="112" stroke="#0d0d18" stroke-width="2"/>
                    <line x1="116" y1="86" x2="116" y2="112" stroke="#0d0d18" stroke-width="2"/>
                    <line x1="124" y1="86" x2="124" y2="112" stroke="#0d0d18" stroke-width="2"/>
                    <line x1="132" y1="86" x2="132" y2="112" stroke="#0d0d18" stroke-width="2"/>
                    <line x1="140" y1="86" x2="140" y2="112" stroke="#0d0d18" stroke-width="2"/>
                    <line x1="148" y1="86" x2="148" y2="112" stroke="#0d0d18" stroke-width="2"/>
                    <line x1="156" y1="86" x2="156" y2="112" stroke="#0d0d18" stroke-width="2"/>
                    <line x1="96" y1="92" x2="162" y2="92" stroke="#0d0d18" stroke-width="2"/>
                    <line x1="96" y1="100" x2="162" y2="100" stroke="#0d0d18" stroke-width="2"/>
                    <line x1="96" y1="108" x2="162" y2="108" stroke="#0d0d18" stroke-width="2"/>
                    <!-- 스트랩 -->
                    <rect x="70" y="70" width="12" height="40" rx="4" fill="#0e0e1a"/>
                    <rect x="178" y="70" width="12" height="40" rx="4" fill="#0e0e1a"/>
                    <text x="130" y="152" font-family="Arial" font-size="6" fill="#c8a96e55" font-weight="bold" text-anchor="middle" letter-spacing="1">FULL FACE MASK</text>
                </svg>
            </div>
            <div class="product-body">
                <div class="badge best">BEST</div>
                <div class="pname">풀페이스 메쉬 마스크</div>
                <div class="pdesc">얼굴 전체 보호. 강화 메쉬 + 안전 고글 일체형.<br>조절식 헤드밴드 · M/L/XL.</div>
                <div class="pprice">95,000원</div>
                <div class="card-footer">
                    <span style="font-size:.65rem;color:#8888aa;letter-spacing:1px;">재고 · 다량</span>
                    <a href="/worst/cart.php?add=26" class="card-btn">장바구니 담기</a>
                </div>
            </div>
        </div>

        <!-- 보호장비 2: 고글 -->
        <div class="product-card">
            <div class="product-img-wrap">
                <svg width="260" height="160" viewBox="0 0 260 160" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <!-- 고글 프레임 -->
                    <path d="M40 70 Q40 50 70 48 L100 46 Q110 44 116 52 L120 60 L140 60 L144 52 Q150 44 160 46 L190 48 Q220 50 220 70 L220 100 Q220 120 190 118 L160 116 Q150 116 144 108 L140 100 L120 100 L116 108 Q110 116 100 116 L70 118 Q40 120 40 100Z" fill="#111120"/>
                    <!-- 렌즈들 -->
                    <path d="M48 70 Q48 55 70 53 L100 51 Q108 50 113 57 L117 64 L120 68 L120 92 L117 96 L113 101 Q108 108 100 107 L70 105 Q48 103 48 90Z" fill="#0a0d1a"/>
                    <path d="M212 70 Q212 55 190 53 L160 51 Q152 50 147 57 L143 64 L140 68 L140 92 L143 96 L147 101 Q152 108 160 107 L190 105 Q212 103 212 90Z" fill="#0a0d1a"/>
                    <!-- 렌즈 틴트 -->
                    <path d="M52 70 Q52 58 70 56 L98 54 Q104 53 108 59 L114 67 L114 89 L108 97 Q104 103 98 102 L70 100 Q52 98 52 88Z" fill="#0d1828" opacity=".8"/>
                    <path d="M208 70 Q208 58 190 56 L162 54 Q156 53 152 59 L146 67 L146 89 L152 97 Q156 103 162 102 L190 100 Q208 98 208 88Z" fill="#0d1828" opacity=".8"/>
                    <!-- 코 브릿지 -->
                    <rect x="120" y="62" width="20" height="14" rx="4" fill="#141420"/>
                    <!-- 스트랩 -->
                    <rect x="24" y="74" width="18" height="14" rx="4" fill="#0e0e1a"/>
                    <rect x="218" y="74" width="18" height="14" rx="4" fill="#0e0e1a"/>
                    <text x="130" y="138" font-family="Arial" font-size="6" fill="#c8a96e55" font-weight="bold" text-anchor="middle" letter-spacing="2">ANSI Z87 GOGGLES</text>
                </svg>
            </div>
            <div class="product-body">
                <div class="badge hot">HOT</div>
                <div class="pname">ANSI Z87 전술 고글</div>
                <div class="pdesc">미국 안전기준 Z87.1 인증. 안티포그 코팅.<br>UV400 차단 · 착탈식 렌즈.</div>
                <div class="pprice">125,000원</div>
                <div class="card-footer">
                    <span style="font-size:.65rem;color:#8888aa;letter-spacing:1px;">재고 · 다량</span>
                    <a href="/worst/cart.php?add=27" class="card-btn">장바구니 담기</a>
                </div>
            </div>
        </div>

        <!-- 보호장비 3: 전술 장갑 -->
        <div class="product-card">
            <div class="product-img-wrap">
                <svg width="260" height="160" viewBox="0 0 260 160" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <!-- 손바닥 -->
                    <path d="M90 140 L90 70 Q90 56 100 52 L110 50 L110 90 L114 50 Q116 44 122 44 Q128 44 130 50 L130 90 L134 48 Q136 42 142 42 Q148 42 150 48 L150 88 L154 52 Q156 44 164 46 Q170 48 170 58 L170 100 Q170 120 158 132 L140 140Z" fill="#131320"/>
                    <!-- 손가락 관절 보호대 -->
                    <rect x="109" y="50" width="8" height="5" rx="2" fill="#1a1a28"/>
                    <rect x="128" y="48" width="8" height="5" rx="2" fill="#1a1a28"/>
                    <rect x="148" y="50" width="8" height="5" rx="2" fill="#1a1a28"/>
                    <rect x="167" y="56" width="7" height="5" rx="2" fill="#1a1a28"/>
                    <!-- 손목 스트랩 -->
                    <rect x="82" y="132" width="68" height="14" rx="5" fill="#0e0e1a"/>
                    <rect x="86" y="136" width="58" height="6" rx="3" fill="#0c0c16"/>
                    <!-- 벨크로 클로저 -->
                    <rect x="130" y="132" width="24" height="14" rx="3" fill="#1a1a28" stroke="#c8a96e22" stroke-width="1"/>
                    <!-- 손바닥 그립 -->
                    <circle cx="116" cy="108" r="5" fill="#0e0e1a"/>
                    <circle cx="132" cy="112" r="5" fill="#0e0e1a"/>
                    <circle cx="148" cy="108" r="5" fill="#0e0e1a"/>
                    <circle cx="116" cy="120" r="5" fill="#0e0e1a"/>
                    <circle cx="132" cy="124" r="5" fill="#0e0e1a"/>
                    <circle cx="148" cy="120" r="5" fill="#0e0e1a"/>
                    <text x="130" y="155" font-family="Arial" font-size="6" fill="#c8a96e55" font-weight="bold" text-anchor="middle" letter-spacing="2">TACTICAL GLOVES</text>
                </svg>
            </div>
            <div class="product-body">
                <div class="badge new">NEW</div>
                <div class="pname">전술 장갑 (M/L/XL)</div>
                <div class="pdesc">너클 강화 보호대 내장. 손바닥 실리콘 그립.<br>통기성 스판덱스 · 터치스크린 호환.</div>
                <div class="pprice">75,000원</div>
                <div class="card-footer">
                    <span style="font-size:.65rem;color:#8888aa;letter-spacing:1px;">재고 · 다량</span>
                    <a href="/worst/cart.php?add=28" class="card-btn">장바구니 담기</a>
                </div>
            </div>
        </div>

        <!-- 보호장비 4: 무릎 보호대 -->
        <div class="product-card">
            <div class="product-img-wrap">
                <svg width="260" height="160" viewBox="0 0 260 160" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <!-- 무릎 보호대 2개 -->
                    <!-- 왼쪽 -->
                    <rect x="54" y="28" width="62" height="104" rx="12" fill="#0e0e1c"/>
                    <rect x="60" y="34" width="50" height="92" rx="10" fill="#0c0c18"/>
                    <!-- 딱딱한 쉘 (무릎 캡) -->
                    <rect x="62" y="52" width="46" height="50" rx="8" fill="#141420"/>
                    <!-- 보강 패턴 -->
                    <line x1="70" y1="56" x2="70" y2="98" stroke="#0e0e1a" stroke-width="2"/>
                    <line x1="80" y1="54" x2="80" y2="100" stroke="#0e0e1a" stroke-width="2"/>
                    <line x1="90" y1="54" x2="90" y2="100" stroke="#0e0e1a" stroke-width="2"/>
                    <line x1="100" y1="56" x2="100" y2="98" stroke="#0e0e1a" stroke-width="2"/>
                    <!-- 스트랩 -->
                    <rect x="54" y="28" width="62" height="14" rx="5" fill="#111118"/>
                    <rect x="54" y="110" width="62" height="14" rx="5" fill="#111118"/>
                    <!-- 오른쪽 -->
                    <rect x="144" y="28" width="62" height="104" rx="12" fill="#0e0e1c"/>
                    <rect x="150" y="34" width="50" height="92" rx="10" fill="#0c0c18"/>
                    <rect x="152" y="52" width="46" height="50" rx="8" fill="#141420"/>
                    <line x1="160" y1="56" x2="160" y2="98" stroke="#0e0e1a" stroke-width="2"/>
                    <line x1="170" y1="54" x2="170" y2="100" stroke="#0e0e1a" stroke-width="2"/>
                    <line x1="180" y1="54" x2="180" y2="100" stroke="#0e0e1a" stroke-width="2"/>
                    <line x1="190" y1="56" x2="190" y2="98" stroke="#0e0e1a" stroke-width="2"/>
                    <rect x="144" y="28" width="62" height="14" rx="5" fill="#111118"/>
                    <rect x="144" y="110" width="62" height="14" rx="5" fill="#111118"/>
                    <text x="130" y="150" font-family="Arial" font-size="6" fill="#c8a96e55" font-weight="bold" text-anchor="middle" letter-spacing="1">KNEE PADS × 2</text>
                </svg>
            </div>
            <div class="product-body">
                <div class="badge best">BEST</div>
                <div class="pname">전술 무릎 보호대 (1쌍)</div>
                <div class="pdesc">ABS 하드쉘 + EVA 폼 이중 구조. 조절식 스트랩.<br>실내외 서바이벌 필수 보호 장비.</div>
                <div class="pprice">89,000원</div>
                <div class="card-footer">
                    <span style="font-size:.65rem;color:#8888aa;letter-spacing:1px;">재고 · 다량</span>
                    <a href="/worst/cart.php?add=29" class="card-btn">장바구니 담기</a>
                </div>
            </div>
        </div>

        <!-- 보호장비 5: 팔꿈치 보호대 -->
        <div class="product-card">
            <div class="product-img-wrap">
                <svg width="260" height="160" viewBox="0 0 260 160" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <!-- 팔꿈치 보호대 2개 -->
                    <!-- 왼쪽 -->
                    <rect x="54" y="36" width="58" height="88" rx="10" fill="#0e0e1c"/>
                    <rect x="60" y="42" width="46" height="76" rx="8" fill="#0c0c18"/>
                    <!-- 팔꿈치 캡 (타원형) -->
                    <ellipse cx="83" cy="80" rx="22" ry="28" fill="#141420"/>
                    <ellipse cx="83" cy="80" rx="16" ry="20" fill="#111118"/>
                    <!-- 방사형 보강 -->
                    <line x1="83" y1="60" x2="83" y2="100" stroke="#0e0e1a" stroke-width="1.5"/>
                    <line x1="64" y1="80" x2="102" y2="80" stroke="#0e0e1a" stroke-width="1.5"/>
                    <line x1="70" y1="65" x2="96" y2="95" stroke="#0e0e1a" stroke-width="1.5"/>
                    <line x1="96" y1="65" x2="70" y2="95" stroke="#0e0e1a" stroke-width="1.5"/>
                    <!-- 스트랩 -->
                    <rect x="54" y="36" width="58" height="12" rx="4" fill="#111118"/>
                    <rect x="54" y="102" width="58" height="12" rx="4" fill="#111118"/>
                    <!-- 오른쪽 -->
                    <rect x="148" y="36" width="58" height="88" rx="10" fill="#0e0e1c"/>
                    <rect x="154" y="42" width="46" height="76" rx="8" fill="#0c0c18"/>
                    <ellipse cx="177" cy="80" rx="22" ry="28" fill="#141420"/>
                    <ellipse cx="177" cy="80" rx="16" ry="20" fill="#111118"/>
                    <line x1="177" y1="60" x2="177" y2="100" stroke="#0e0e1a" stroke-width="1.5"/>
                    <line x1="158" y1="80" x2="196" y2="80" stroke="#0e0e1a" stroke-width="1.5"/>
                    <line x1="164" y1="65" x2="190" y2="95" stroke="#0e0e1a" stroke-width="1.5"/>
                    <line x1="190" y1="65" x2="164" y2="95" stroke="#0e0e1a" stroke-width="1.5"/>
                    <rect x="148" y="36" width="58" height="12" rx="4" fill="#111118"/>
                    <rect x="148" y="102" width="58" height="12" rx="4" fill="#111118"/>
                    <text x="130" y="150" font-family="Arial" font-size="6" fill="#c8a96e55" font-weight="bold" text-anchor="middle" letter-spacing="1">ELBOW PADS × 2</text>
                </svg>
            </div>
            <div class="product-body">
                <div class="badge"></div>
                <div class="pname">전술 팔꿈치 보호대 (1쌍)</div>
                <div class="pdesc">경량 하드쉘 보호대. 점프 & 포복 시 팔꿈치 보호.<br>무릎 보호대와 세트 구매 할인.</div>
                <div class="pprice">79,000원</div>
                <div class="card-footer">
                    <span style="font-size:.65rem;color:#8888aa;letter-spacing:1px;">재고 · 다량</span>
                    <a href="/worst/cart.php?add=30" class="card-btn">장바구니 담기</a>
                </div>
            </div>
        </div>

<?php endif; ?>

    </div>
</section>

<!-- 구분 배너 -->
<div class="divider-banner">
    <h2>PRECISION · POWER · WORST</h2>
    <p>모든 에어소프터를 위한 단 하나의 선택</p>
</div>

<footer>
    <div class="footer-top">
        <div>
            <div class="footer-logo">WORST<span>.</span></div>
            <p>비비탄 및 에어소프트건은 완구법에 의거한 완구류입니다.</p>
            <p>만 14세 미만 구매 불가 · 공공장소 사용 금지 · 안전 수칙 준수</p>
            <p style="margin-top:10px;">고객센터: 평일 10:00 – 18:00</p>
        </div>
        <div class="footer-links">
            <a href="/worst/terms.php">이용약관</a>
            <a href="/worst/privacy.php">개인정보처리방침</a>
            <a href="/worst/shipping.php">배송/반품 안내</a>
            <a href="/worst/notice.php">공지사항</a>
        </div>
    </div>
    <div class="footer-bottom">
        <span>© 2024 WORST. ALL RIGHTS RESERVED.</span>
        <span>AIRSOFT · BB GUN · TACTICAL GEAR</span>
    </div>
</footer>

<script>
// 카드 이미지 영역 클릭 시 장바구니 이동
document.querySelectorAll('.product-card').forEach(function(card) {
    var imgWrap = card.querySelector('.product-img-wrap');
    var btn     = card.querySelector('.card-btn');
    if (!imgWrap || !btn) return;

    // 이미지 영역 클릭 → 장바구니 담기 (같은 href 사용)
    imgWrap.style.cursor = 'pointer';
    imgWrap.addEventListener('click', function(e) {
        e.stopPropagation();
        window.location.href = btn.href;
    });

    // 카드 바깥 영역 클릭도 동일하게 처리 (버튼 클릭 제외)
    card.addEventListener('click', function(e) {
        if (e.target.closest('.card-btn')) return;
        window.location.href = btn.href;
    });
});
</script>
</body>
</html>
