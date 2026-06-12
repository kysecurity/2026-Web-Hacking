<?php
require_once __DIR__ . '/gate.php';
worst_gate_check();
session_name('worst_session');
session_start();
if (empty($_SESSION['worst_user'])) { header('Location: /worst/login.php'); exit; }
$user = $_SESSION['worst_user'];
$cartCount = array_sum($_SESSION['worst_cart'] ?? []);

// Notice data (static, can be moved to DB later)
$notices = [
    [
        'id' => 7,
        'tag' => '운영',
        'title' => '2025년 설 연휴 배송 안내',
        'date' => '2025-01-20',
        'content' => '설 연휴 기간(1월 28일 ~ 2월 2일) 동안 출고가 중단됩니다. 1월 27일(월) 오후 2시 이전 결제 완료 건까지 연휴 전 출고되며, 이후 주문은 2월 3일(월)부터 순차 출고됩니다. 명절 연휴 동안 불편을 드려 죄송합니다.',
    ],
    [
        'id' => 6,
        'tag' => '상품',
        'title' => '[신상품] Tokyo Marui 가스블로우백 M9A3 입고 안내',
        'date' => '2025-01-10',
        'content' => '국내 최초 정식 수입! 도쿄 마루이 GBB M9A3가 입고되었습니다. 실사격감에 가장 가까운 블로우백 작동, 풀메탈 슬라이드, 실제 피카티니 레일 장착 가능 설계 등 최고 사양으로 출시되었습니다. 수량이 한정되어 있으니 서두르세요.',
    ],
    [
        'id' => 5,
        'tag' => '이벤트',
        'title' => '겨울 시즌 세일 최대 30% 할인',
        'date' => '2024-12-15',
        'content' => '12월 15일부터 12월 31일까지 겨울 시즌 세일을 진행합니다. 전술장비 카테고리 전 상품 최대 30% 할인, 비비탄 1+1 행사, 에어건 번들 패키지 특별가 제공. 이 기회를 놓치지 마세요!',
    ],
    [
        'id' => 4,
        'tag' => '운영',
        'title' => '개인정보처리방침 개정 안내 (2025년 1월 1일 시행)',
        'date' => '2024-12-01',
        'content' => '개인정보 보호법 개정에 따라 WORST의 개인정보처리방침이 일부 변경됩니다. 주요 변경사항으로는 개인정보 보유 기간 세분화, 제3자 제공 항목 명시 강화, 개인정보 보호책임자 정보 업데이트가 포함됩니다. 자세한 내용은 개인정보처리방침 페이지를 확인해 주세요.',
    ],
    [
        'id' => 3,
        'tag' => '안전',
        'title' => '에어소프트건 안전 사용 수칙 안내',
        'date' => '2024-11-01',
        'content' => '에어소프트건은 안전하게 사용 시 훌륭한 취미 장비입니다. 반드시 전용 구장 및 지정된 장소에서만 사용하시고, 보호 장비(고글, 페이스마스크)를 착용하세요. 공공장소, 도로, 주택가 등에서의 사용은 관련 법령에 위반되며 형사처벌을 받을 수 있습니다.',
    ],
    [
        'id' => 2,
        'tag' => '상품',
        'title' => '정품 인증 시스템 도입 안내',
        'date' => '2024-10-15',
        'content' => 'WORST에서 판매되는 모든 에어소프트건에 정품 인증 QR 코드가 부착됩니다. 구매 후 제품 박스의 QR 코드를 스캔하시면 정품 여부, 제조일자, A/S 정보를 확인하실 수 있습니다. 모조품 및 불법 개조품 유통 근절을 위한 WORST의 노력에 동참해 주셔서 감사합니다.',
    ],
    [
        'id' => 1,
        'tag' => '운영',
        'title' => 'WORST 쇼핑몰 오픈 안내',
        'date' => '2024-01-01',
        'content' => '에어소프트건 및 전술장비 전문 쇼핑몰 WORST가 정식 오픈하였습니다. 국내외 유수 브랜드의 정품만을 취급하며, 전문적인 제품 지식을 갖춘 팀이 최상의 서비스를 제공할 것을 약속드립니다. WORST와 함께하는 서바이벌 게임의 세계에 오신 것을 환영합니다.',
    ],
];

$openId = isset($_GET['id']) ? (int)$_GET['id'] : null;
?>
<!DOCTYPE html>
<html lang="ko">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>공지사항 · WORST</title>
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
.page-title{font-family:'Bebas Neue',sans-serif;font-size:2.8rem;color:#fff;letter-spacing:4px;margin-bottom:52px;}

.notice-list{border-top:1px solid #1a1a28;}
.notice-item{border-bottom:1px solid #0d0d18;}
.notice-header{display:flex;align-items:center;gap:16px;padding:20px 0;cursor:pointer;transition:background .15s;}
.notice-header:hover .notice-title{color:#c8a96e;}
.notice-tag{font-size:0.62rem;letter-spacing:2px;text-transform:uppercase;color:#06060a;background:#c8a96e;padding:3px 8px;border-radius:2px;white-space:nowrap;font-weight:700;}
.notice-tag.tag-이벤트{background:#6e8ac8;}
.notice-tag.tag-안전{background:#c86e6e;}
.notice-tag.tag-상품{background:#6ec87a;}
.notice-title{flex:1;font-size:0.92rem;color:#c0c0c0;letter-spacing:0.5px;transition:color .2s;}
.notice-date{font-size:0.72rem;color:#9090b0;white-space:nowrap;}
.notice-arrow{font-size:0.8rem;color:#9898b8;transition:transform .2s;margin-left:12px;}
.notice-item.open .notice-arrow{transform:rotate(180deg);}
.notice-item.open .notice-title{color:#c8a96e;}

.notice-body{display:none;padding:0 0 24px 0;}
.notice-item.open .notice-body{display:block;}
.notice-content{background:#080810;border:1px solid #10101c;border-left:3px solid #c8a96e;padding:20px 24px;font-size:0.88rem;color:#9a9aaa;line-height:2;}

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
    <div class="page-tag">Notice</div>
    <h1 class="page-title">공지사항</h1>

    <div class="notice-list">
        <?php foreach ($notices as $n): ?>
        <div class="notice-item <?= ($openId === $n['id']) ? 'open' : '' ?>" data-id="<?= $n['id'] ?>">
            <div class="notice-header" onclick="toggleNotice(<?= $n['id'] ?>)">
                <span class="notice-tag tag-<?= $n['tag'] ?>"><?= $n['tag'] ?></span>
                <span class="notice-title"><?= htmlspecialchars($n['title']) ?></span>
                <span class="notice-date"><?= $n['date'] ?></span>
                <span class="notice-arrow">▼</span>
            </div>
            <div class="notice-body">
                <div class="notice-content"><?= nl2br(htmlspecialchars($n['content'])) ?></div>
            </div>
        </div>
        <?php endforeach; ?>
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

<script>
function toggleNotice(id) {
    const item = document.querySelector('.notice-item[data-id="' + id + '"]');
    const wasOpen = item.classList.contains('open');
    document.querySelectorAll('.notice-item.open').forEach(el => el.classList.remove('open'));
    if (!wasOpen) {
        item.classList.add('open');
        history.replaceState(null, '', '?id=' + id);
    } else {
        history.replaceState(null, '', '/worst/notice.php');
    }
}
</script>
</body>
</html>
