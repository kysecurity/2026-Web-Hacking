<?php
require_once __DIR__ . '/gate.php';
worst_gate_check();
session_name('worst_session');
session_start();
if (empty($_SESSION['worst_user'])) { header('Location: /worst/login.php'); exit; }
$user = $_SESSION['worst_user'];
$cartCount = array_sum($_SESSION['worst_cart'] ?? []);
?>
<!DOCTYPE html>
<html lang="ko">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>이용약관 · WORST</title>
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
nav a{color:#aaaacc;text-decoration:none;font-size:0.78rem;letter-spacing:2px;text-transform:uppercase;transition:color .2s;}
nav a:hover{color:#c8a96e;}
.user-info{font-size:0.78rem;color:#9898b8;display:flex;align-items:center;gap:18px;}
.cart-icon{color:#aaaacc;text-decoration:none;font-size:0.78rem;display:flex;align-items:center;gap:6px;transition:color .2s;}
.cart-icon:hover{color:#c8a96e;}
.cart-badge{background:#c8a96e;color:#06060a;font-size:0.6rem;font-weight:900;padding:2px 6px;border-radius:10px;}
.mypage-link{color:#aaaacc;text-decoration:none;font-size:0.72rem;letter-spacing:1px;text-transform:uppercase;transition:color .2s;}
.mypage-link:hover{color:#c8a96e;}
.logout-btn{color:#8888aa;text-decoration:none;font-size:0.72rem;border:1px solid #1a1a2a;padding:5px 14px;letter-spacing:1px;transition:all .2s;}
.logout-btn:hover{border-color:#c8a96e;color:#c8a96e;}

.page-wrap{max-width:860px;margin:0 auto;padding:72px 32px 120px;}
.page-tag{font-size:0.62rem;letter-spacing:5px;text-transform:uppercase;color:#c8a96e;margin-bottom:12px;}
.page-title{font-family:'Bebas Neue',sans-serif;font-size:2.8rem;color:#fff;letter-spacing:4px;margin-bottom:8px;}
.page-date{font-size:0.72rem;color:#9090b0;letter-spacing:1px;margin-bottom:52px;}

.doc-section{margin-bottom:40px;}
.doc-section h2{font-family:'Bebas Neue',sans-serif;font-size:1.2rem;color:#c8a96e;letter-spacing:3px;margin-bottom:16px;padding-bottom:10px;border-bottom:1px solid #0d0d18;}
.doc-section p{font-size:0.88rem;color:#9a9aaa;line-height:2;margin-bottom:12px;}
.doc-section ul{font-size:0.88rem;color:#9a9aaa;line-height:2;padding-left:20px;}
.doc-section ul li{margin-bottom:6px;}

footer{background:#03030a;border-top:1px solid #0d0d18;padding:32px 52px;display:flex;justify-content:space-between;align-items:center;font-size:0.68rem;color:#7a7a8a;letter-spacing:2px;}
footer span{color:#c8a96e;}
.footer-links-row{display:flex;gap:24px;}
.footer-links-row a{color:#9a9aaa;text-decoration:none;font-size:0.68rem;letter-spacing:1px;transition:color .2s;}
.footer-links-row a:hover{color:#c8a96e;}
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
        <a href="/worst/cart.php" class="cart-icon">&#128722;<?php if($cartCount>0):?><span class="cart-badge"><?=$cartCount?></span><?php endif;?></a>
        <a href="/worst/mypage.php" class="mypage-link"><?=htmlspecialchars($user)?></a>
        <a href="/worst/logout.php" class="logout-btn">LOGOUT</a>
    </div>
</header>

<div class="page-wrap">
    <div class="page-tag">Legal</div>
    <h1 class="page-title">TERMS OF SERVICE</h1>
    <p class="page-date">시행일: 2024년 1월 1일 &nbsp;·&nbsp; 최종 수정: 2025년 1월 1일</p>

    <div class="doc-section">
        <h2>제1조 (목적)</h2>
        <p>이 약관은 WORST (이하 "회사")가 운영하는 에어소프트건 및 관련 장비 전문 쇼핑몰 서비스(이하 "서비스")를 이용함에 있어 회사와 이용자의 권리, 의무 및 책임 사항을 규정함을 목적으로 합니다.</p>
    </div>

    <div class="doc-section">
        <h2>제2조 (정의)</h2>
        <ul>
            <li><strong>"서비스"</strong>란 회사가 제공하는 에어소프트건, 비비탄, 전술장비 등의 판매 및 관련 부가 서비스를 의미합니다.</li>
            <li><strong>"이용자"</strong>란 이 약관에 따라 서비스를 이용하는 회원 및 비회원을 말합니다.</li>
            <li><strong>"회원"</strong>이란 회사에 개인정보를 제공하여 회원 등록을 한 자로서 회사의 서비스를 이용할 수 있는 자를 의미합니다.</li>
        </ul>
    </div>

    <div class="doc-section">
        <h2>제3조 (약관의 효력 및 변경)</h2>
        <p>이 약관은 서비스 화면에 게시하거나 기타의 방법으로 이용자에게 공지함으로써 효력을 발생합니다. 회사는 합리적인 사유가 있을 경우 관련 법령에 위배되지 않는 범위 내에서 이 약관을 변경할 수 있으며, 변경된 약관은 공지 후 7일이 경과한 날로부터 효력이 발생합니다.</p>
    </div>

    <div class="doc-section">
        <h2>제4조 (회원 가입 및 자격)</h2>
        <ul>
            <li>만 14세 이상의 개인만 회원 가입이 가능합니다.</li>
            <li>회원 가입 시 본인 인증 절차를 거쳐야 하며, 허위 정보 제공 시 서비스 이용이 제한될 수 있습니다.</li>
            <li>주민등록번호는 연령 확인 목적으로만 사용되며 암호화하여 보관됩니다.</li>
            <li>타인의 정보를 도용하여 가입한 경우 즉시 회원 자격이 박탈됩니다.</li>
        </ul>
    </div>

    <div class="doc-section">
        <h2>제5조 (상품 구매 및 결제)</h2>
        <p>이용자는 서비스 내에서 다음과 같은 절차로 상품을 구매합니다: 상품 선택 → 장바구니 → 주문/결제 → 주문 확인. 결제는 무통장 입금 방식으로 진행되며, 입금 확인 후 상품이 출고됩니다.</p>
        <ul>
            <li>주문 후 24시간 이내 미입금 시 주문이 자동 취소될 수 있습니다.</li>
            <li>에어소프트건 상품은 완구법에 따라 만 14세 미만에게 판매가 금지됩니다.</li>
        </ul>
    </div>

    <div class="doc-section">
        <h2>제6조 (금지 행위)</h2>
        <ul>
            <li>에어소프트건을 공공장소에서 사용하거나 타인을 위협하는 행위</li>
            <li>제품을 불법적으로 개조하거나 개조된 제품을 유통하는 행위</li>
            <li>타인의 개인정보를 도용하여 서비스를 이용하는 행위</li>
            <li>서비스의 정상적인 운영을 방해하는 행위</li>
            <li>회사의 사전 승인 없이 서비스를 상업적으로 이용하는 행위</li>
        </ul>
    </div>

    <div class="doc-section">
        <h2>제7조 (면책 조항)</h2>
        <p>회사는 에어소프트건의 오용, 불법 개조 또는 부적절한 사용으로 인한 사고에 대해 법적 책임을 지지 않습니다. 이용자는 관련 법규를 숙지하고 안전 수칙을 준수할 의무가 있습니다.</p>
    </div>

    <div class="doc-section">
        <h2>제8조 (분쟁 해결)</h2>
        <p>서비스 이용으로 발생한 분쟁에 대해 회사와 이용자는 성실한 협의를 통해 해결하는 것을 원칙으로 합니다. 협의가 이루어지지 않을 경우 관할 법원은 회사 소재지를 관할하는 법원으로 합니다.</p>
    </div>
</div>

<footer>
    <span>© 2024 WORST.</span>
    <div class="footer-links-row">
        <a href="/worst/terms.php">이용약관</a>
        <a href="/worst/privacy.php">개인정보처리방침</a>
        <a href="/worst/shipping.php">배송/반품 안내</a>
        <a href="/worst/notice.php">공지사항</a>
    </div>
</footer>
</body>
</html>
