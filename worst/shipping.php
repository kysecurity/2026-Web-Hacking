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
<title>배송/반품 안내 · WORST</title>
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

.info-box{background:#08080f;border:1px solid #141424;border-left:3px solid #c8a96e;padding:20px 24px;margin:16px 0;border-radius:2px;}
.info-box .label{font-size:0.68rem;letter-spacing:3px;text-transform:uppercase;color:#c8a96e;margin-bottom:8px;}
.info-box p{font-size:0.88rem;color:#9a9aaa;line-height:1.9;margin:0;}

.flow-steps{display:flex;gap:0;margin:20px 0;flex-wrap:wrap;}
.flow-step{flex:1;min-width:120px;text-align:center;padding:20px 10px;background:#08080f;border:1px solid #0f0f1c;position:relative;}
.flow-step:not(:last-child)::after{content:'→';position:absolute;right:-14px;top:50%;transform:translateY(-50%);color:#c8a96e;font-size:1.1rem;z-index:1;}
.flow-step .num{font-family:'Bebas Neue',sans-serif;font-size:1.4rem;color:#c8a96e;margin-bottom:6px;}
.flow-step .desc{font-size:0.75rem;color:#8a8a9a;letter-spacing:1px;}

.warn-box{background:#0f0808;border:1px solid #2a1010;border-left:3px solid #c04040;padding:16px 20px;margin:16px 0;border-radius:2px;}
.warn-box p{font-size:0.85rem;color:#aa8a8a;line-height:1.9;margin:0;}
.warn-box strong{color:#d07070;}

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
    <div class="page-tag">Customer Service</div>
    <h1 class="page-title">SHIPPING &amp; RETURNS</h1>
    <p class="page-date">최종 수정: 2025년 1월 1일</p>

    <div class="doc-section">
        <h2>배송 안내</h2>
        <div class="info-box">
            <div class="label">무료배송 조건</div>
            <p>주문 금액 <strong style="color:#c8a96e;">50,000원 이상</strong> 시 전국 무료배송 (도서산간 지역 제외)<br>
            50,000원 미만 주문 시 배송비 3,000원이 부과됩니다.</p>
        </div>
        <ul>
            <li><strong>배송사:</strong> CJ대한통운 (기본), 우체국택배 (일부 지역)</li>
            <li><strong>출고 기준:</strong> 평일 오후 2시 이전 결제 확인 완료 시 당일 출고</li>
            <li><strong>평균 배송 기간:</strong> 출고 후 1~3 영업일 이내 도착</li>
            <li><strong>도서산간 지역:</strong> 추가 배송비 발생 및 배송 기간 2~5일 추가</li>
            <li>주말 및 공휴일에는 출고가 진행되지 않습니다.</li>
        </ul>
    </div>

    <div class="doc-section">
        <h2>배송 프로세스</h2>
        <div class="flow-steps">
            <div class="flow-step"><div class="num">01</div><div class="desc">주문/결제</div></div>
            <div class="flow-step"><div class="num">02</div><div class="desc">입금 확인</div></div>
            <div class="flow-step"><div class="num">03</div><div class="desc">상품 검수</div></div>
            <div class="flow-step"><div class="num">04</div><div class="desc">출고</div></div>
            <div class="flow-step"><div class="num">05</div><div class="desc">배송 완료</div></div>
        </div>
        <p>무통장 입금 방식으로 진행되며, 입금 확인 후 상품 검수 및 포장을 거쳐 출고됩니다. 주문 후 24시간 이내 미입금 시 자동 취소될 수 있습니다.</p>
    </div>

    <div class="doc-section">
        <h2>교환 / 반품 안내</h2>
        <p>고객님의 권익 보호를 위해 상품 수령 후 <strong style="color:#c8a96e;">7일 이내</strong> 교환 및 반품을 접수하실 수 있습니다.</p>

        <div class="info-box">
            <div class="label">교환·반품 가능 사유</div>
            <p>
                · 상품 자체의 불량 또는 파손 (수령 시 즉시 확인 필요)<br>
                · 주문한 상품과 다른 상품이 배송된 경우<br>
                · 상품 상세 페이지와 현저하게 다른 경우
            </p>
        </div>

        <div class="warn-box">
            <p><strong>교환·반품 불가 사유</strong><br>
            · 이용자의 취급 부주의로 인한 파손 또는 고장<br>
            · 상품 사용 또는 일부 소비로 가치가 현저히 감소한 경우<br>
            · 비비탄 등 소모품 개봉 후 단순 변심<br>
            · 에어소프트건 무단 개조 후 발생한 결함<br>
            · 반품 가능 기간(7일)이 경과한 경우</p>
        </div>

        <ul>
            <li>반품 시 왕복 배송비는 고객 부담이 원칙입니다 (단, 상품 불량·오배송의 경우 회사 부담)</li>
            <li>환불은 반품 상품 회수 및 검수 완료 후 영업일 기준 3일 이내 처리됩니다.</li>
        </ul>
    </div>

    <div class="doc-section">
        <h2>주문 취소</h2>
        <ul>
            <li>입금 대기 상태에서는 마이페이지에서 직접 주문 취소가 가능합니다.</li>
            <li>출고 준비 중 또는 배송 중 상태에서는 취소가 불가능하며, 반품 절차를 이용하셔야 합니다.</li>
            <li>취소 시 결제 금액은 영업일 기준 3~5일 이내 환불 처리됩니다.</li>
        </ul>
    </div>

    <div class="doc-section">
        <h2>에어소프트건 배송 유의사항</h2>
        <div class="warn-box">
            <p><strong>법적 유의사항</strong><br>
            에어소프트건은 완구법에 의거한 합법적 완구 제품입니다. 배송 시 안전 캡이 장착된 상태로 발송되며, 공공장소에서의 사용은 관련 법령에 위반될 수 있습니다. 구매자는 관련 법규를 숙지하고 안전하게 사용할 의무가 있습니다.</p>
        </div>
        <ul>
            <li>만 14세 미만에게는 판매 및 배송되지 않습니다.</li>
            <li>군사·경찰 시설 인근 배송 시 제한이 있을 수 있습니다.</li>
            <li>해외 배송은 현재 지원하지 않습니다.</li>
        </ul>
    </div>

    <div class="doc-section">
        <h2>고객센터</h2>
        <div class="info-box">
            <div class="label">문의 채널</div>
            <p>
                이메일: support@worst.kr<br>
                운영 시간: 평일 10:00 ~ 18:00 (주말·공휴일 휴무)<br>
                배송 문의는 마이페이지 &gt; 주문 내역에서도 확인하실 수 있습니다.
            </p>
        </div>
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
