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
<title>개인정보처리방침 · WORST</title>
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
.info-table{width:100%;border-collapse:collapse;font-size:0.85rem;color:#9a9aaa;margin-top:12px;}
.info-table th{background:#0a0a14;color:#c8a96e;font-weight:700;padding:10px 14px;text-align:left;border:1px solid #141424;letter-spacing:1px;font-size:0.78rem;}
.info-table td{padding:10px 14px;border:1px solid #0d0d1a;vertical-align:top;line-height:1.8;}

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
    <h1 class="page-title">PRIVACY POLICY</h1>
    <p class="page-date">시행일: 2024년 1월 1일 &nbsp;·&nbsp; 최종 수정: 2025년 1월 1일</p>

    <div class="doc-section">
        <h2>제1조 (개인정보의 처리 목적)</h2>
        <p>WORST(이하 "회사")는 다음의 목적을 위하여 개인정보를 처리합니다. 처리하는 개인정보는 다음의 목적 이외의 용도로는 이용되지 않으며, 이용 목적이 변경되는 경우에는 개인정보 보호법에 따라 별도의 동의를 받는 등 필요한 조치를 이행할 예정입니다.</p>
        <ul>
            <li>회원 가입 및 관리: 회원 가입 의사 확인, 회원제 서비스 제공, 본인인증, 회원 자격 유지·관리</li>
            <li>재화 또는 서비스 제공: 상품 판매, 배송, 청구서 발송, 콘텐츠 제공, 맞춤형 서비스 제공</li>
            <li>고충 처리: 민원인 신원 확인, 민원 사항 확인, 처리 결과 통보</li>
            <li>마케팅 및 광고 활용: 신상품 및 이벤트 정보 안내 (동의 시에 한함)</li>
        </ul>
    </div>

    <div class="doc-section">
        <h2>제2조 (개인정보의 처리 및 보유 기간)</h2>
        <table class="info-table">
            <thead>
                <tr><th>처리 항목</th><th>보유 기간</th><th>근거</th></tr>
            </thead>
            <tbody>
                <tr><td>회원 가입 정보</td><td>회원 탈퇴 시까지</td><td>서비스 이용 계약</td></tr>
                <tr><td>주문·결제 기록</td><td>5년</td><td>전자상거래법</td></tr>
                <tr><td>배송 기록</td><td>5년</td><td>전자상거래법</td></tr>
                <tr><td>불만 및 분쟁 기록</td><td>3년</td><td>전자상거래법</td></tr>
                <tr><td>접속 로그 / IP</td><td>3개월</td><td>통신비밀보호법</td></tr>
            </tbody>
        </table>
    </div>

    <div class="doc-section">
        <h2>제3조 (처리하는 개인정보 항목)</h2>
        <ul>
            <li><strong>필수 항목:</strong> 아이디, 비밀번호, 이름, 생년월일, 연락처, 이메일, 배송 주소</li>
            <li><strong>선택 항목:</strong> 마케팅 수신 동의 여부, 프로필 이미지</li>
            <li><strong>자동 수집:</strong> IP 주소, 쿠키, 서비스 이용 기록, 기기 정보, 결제 기록</li>
            <li>연령 확인을 위한 주민등록번호는 암호화 처리 후 연령 확인 즉시 파기합니다.</li>
        </ul>
    </div>

    <div class="doc-section">
        <h2>제4조 (개인정보의 제3자 제공)</h2>
        <p>회사는 정보주체의 개인정보를 제1조(개인정보의 처리 목적)에서 명시한 범위 내에서만 처리하며, 정보주체의 동의, 법률의 특별한 규정 등 개인정보 보호법에 해당하는 경우에만 제3자에게 제공합니다.</p>
        <ul>
            <li><strong>배송 업체:</strong> 상품 배송에 필요한 이름, 주소, 연락처</li>
            <li><strong>결제 대행사:</strong> 결제 처리에 필요한 최소한의 정보</li>
        </ul>
    </div>

    <div class="doc-section">
        <h2>제5조 (개인정보의 파기)</h2>
        <p>회사는 개인정보 보유 기간의 경과, 처리 목적 달성 등 개인정보가 불필요하게 되었을 때에는 지체 없이 해당 개인정보를 파기합니다.</p>
        <ul>
            <li><strong>전자 파일:</strong> 복원이 불가능한 방법으로 영구 삭제</li>
            <li><strong>종이 문서:</strong> 분쇄기 파쇄 또는 소각</li>
        </ul>
    </div>

    <div class="doc-section">
        <h2>제6조 (정보주체의 권리·의무)</h2>
        <p>정보주체는 언제든지 다음 각 호의 개인정보 보호 관련 권리를 행사할 수 있습니다.</p>
        <ul>
            <li>개인정보 열람 요구</li>
            <li>오류 등이 있을 경우 정정 요구</li>
            <li>삭제 요구</li>
            <li>처리 정지 요구</li>
        </ul>
        <p>위 권리 행사는 마이페이지 또는 고객센터를 통해 요청하실 수 있으며, 회사는 이에 대해 지체 없이 조치하겠습니다.</p>
    </div>

    <div class="doc-section">
        <h2>제7조 (쿠키의 설치·운영 및 거부)</h2>
        <p>회사는 이용자에게 개별적인 맞춤 서비스를 제공하기 위해 이용 정보를 저장하고 수시로 불러오는 쿠키(cookie)를 사용합니다. 쿠키는 웹 사이트를 운영하는 데 이용되는 서버가 이용자의 컴퓨터 브라우저에게 보내는 소량의 정보이며 이용자의 컴퓨터 하드디스크에 저장됩니다. 이용자는 브라우저 옵션 설정을 통해 쿠키 허용, 차단 등을 선택할 수 있습니다. 단, 쿠키 저장을 거부할 경우 일부 서비스 이용에 어려움이 발생할 수 있습니다.</p>
    </div>

    <div class="doc-section">
        <h2>제8조 (개인정보 보호책임자)</h2>
        <p>회사는 개인정보 처리에 관한 업무를 총괄하여 책임지고, 개인정보 처리와 관련한 정보주체의 불만 처리 및 피해 구제 등을 위하여 아래와 같이 개인정보 보호책임자를 지정하고 있습니다.</p>
        <ul>
            <li><strong>개인정보 보호책임자:</strong> WORST 운영팀</li>
            <li><strong>연락처:</strong> support@worst.kr</li>
            <li><strong>처리 시간:</strong> 평일 10:00 ~ 18:00 (공휴일 제외)</li>
        </ul>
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
