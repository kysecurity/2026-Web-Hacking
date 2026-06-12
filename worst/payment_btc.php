<?php
require_once __DIR__ . '/gate.php';
require_once __DIR__ . '/db.php';
worst_gate_check();
session_name('worst_session');
session_start();
if (empty($_SESSION['worst_user'])) {
    header('Location: /worst/login.php'); exit;
}
$username = $_SESSION['worst_user'];
$pdo      = worst_db();

$orderId = (int)($_GET['id'] ?? 0);
if (!$orderId) { header('Location: /worst/index.php'); exit; }

// 주문 조회 (본인 주문 확인)
$stmt = $pdo->prepare("SELECT * FROM worst_orders WHERE id=? AND username=? LIMIT 1");
$stmt->execute([$orderId, $username]);
$order = $stmt->fetch();
if (!$order) { header('Location: /worst/index.php'); exit; }

// 이미 결제 완료된 주문이면 완료 페이지로
if (in_array($order['status'], ['btc_submitted', 'btc_confirmed', 'processing', 'shipped', 'completed'])) {
    header('Location: /worst/order_complete.php?id=' . $orderId); exit;
}

// 취소된 주문 처리
if ($order['status'] === 'cancelled') {
    header('Location: /worst/mypage.php?tab=orders'); exit;
}

// 주문 아이템
$stmt2 = $pdo->prepare("SELECT * FROM worst_order_items WHERE order_id=?");
$stmt2->execute([$orderId]);
$items = $stmt2->fetchAll();

// "결제 완료 신고" POST 처리
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'submit_payment') {
    $txid = trim($_POST['txid'] ?? '');
    $pdo->prepare("UPDATE worst_orders SET status='btc_submitted', btc_txid=? WHERE id=? AND username=?")
        ->execute([$txid ?: null, $orderId, $username]);
    header('Location: /worst/order_complete.php?id=' . $orderId); exit;
}

// BTC 금액 및 주소
$btcAmount  = number_format((float)$order['btc_amount'], 8);
$btcAddress = $order['btc_address'];
$grandTotal = (int)$order['total'];

// 마감 시간 계산 (deadline - now)
$deadline    = strtotime($order['payment_deadline'] ?? '+30 minutes');
$secondsLeft = max(0, $deadline - time());

// QR 코드 URL (bitcoin URI 포맷)
$btcUri  = 'bitcoin:' . $btcAddress . '?amount=' . (float)$order['btc_amount'] . '&label=WORST-' . str_pad($orderId, 6, '0', STR_PAD_LEFT);
$qrUrl   = 'https://api.qrserver.com/v1/create-qr-code/?data=' . urlencode($btcUri) . '&size=200x200&margin=10';

$cartCount = array_sum($_SESSION['worst_cart'] ?? []);
$orderNum  = str_pad($orderId, 6, '0', STR_PAD_LEFT);
?>
<!DOCTYPE html>
<html lang="ko">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>WORST · Bitcoin 결제</title>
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
.user-info strong{color:#c8a96e;}
.logout-btn{color:#8888aa;text-decoration:none;font-size:0.72rem;border:1px solid #1a1a2a;padding:5px 14px;letter-spacing:1px;transition:all .2s;}
.logout-btn:hover{border-color:#c8a96e;color:#c8a96e;}
.cart-icon{color:#aaaacc;text-decoration:none;font-size:0.78rem;display:flex;align-items:center;gap:6px;transition:color .2s;}
.cart-icon:hover{color:#c8a96e;}

/* ===== 메인 레이아웃 ===== */
.page-wrap{max-width:1100px;margin:0 auto;padding:60px 32px 120px;}
.page-tag{font-size:0.62rem;letter-spacing:5px;text-transform:uppercase;color:#f7931a;margin-bottom:10px;}
.page-heading{font-family:'Bebas Neue',sans-serif;font-size:2.6rem;color:#fff;letter-spacing:4px;margin-bottom:6px;}
.page-sub{font-size:0.82rem;color:#9090b0;letter-spacing:1px;margin-bottom:48px;}

.pay-layout{display:grid;grid-template-columns:1fr 360px;gap:40px;align-items:start;}
@media(max-width:900px){.pay-layout{grid-template-columns:1fr;}}

/* ===== 타이머 ===== */
.timer-bar{background:#0a060a;border:1px solid #2a1a2a;padding:18px 24px;display:flex;align-items:center;justify-content:space-between;margin-bottom:28px;}
.timer-label{font-size:0.65rem;letter-spacing:3px;text-transform:uppercase;color:#aaaacc;}
.timer-value{font-family:'Bebas Neue',sans-serif;font-size:2rem;letter-spacing:4px;color:#f7931a;}
.timer-value.urgent{color:#d04040;animation:blink 1s infinite;}
@keyframes blink{0%,100%{opacity:1;}50%{opacity:.4;}}
.timer-note{font-size:0.72rem;color:#9090b0;text-align:right;line-height:1.7;}

/* ===== 결제 박스 ===== */
.pay-box{background:#07070e;border:1px solid #141420;}
.pay-box-header{background:#0a0a16;padding:18px 24px;border-bottom:1px solid #0d0d18;display:flex;align-items:center;gap:12px;}
.pay-box-icon{font-size:1.3rem;color:#f7931a;}
.pay-box-title{font-family:'Bebas Neue',sans-serif;font-size:1.1rem;color:#fff;letter-spacing:3px;}
.pay-box-body{padding:24px;}

/* BTC 주소 */
.btc-address-wrap{margin-bottom:24px;}
.field-label{font-size:0.62rem;letter-spacing:3px;text-transform:uppercase;color:#9898bc;margin-bottom:8px;}
.address-row{display:flex;gap:0;}
.address-field{flex:1;background:#030306;border:1px solid #1a1a28;border-right:none;padding:13px 16px;font-family:'Courier New',monospace;font-size:0.82rem;color:#c8c8e0;letter-spacing:1px;word-break:break-all;user-select:all;}
.copy-btn{background:#141428;border:1px solid #1a1a28;border-left:none;padding:13px 18px;color:#aaaacc;cursor:pointer;font-size:0.72rem;letter-spacing:1px;text-transform:uppercase;transition:all .2s;white-space:nowrap;}
.copy-btn:hover{background:#1e1e38;color:#c8a96e;}
.copy-btn.copied{background:#0a1a0a;border-color:#2a3a2a;color:#6ac870;}

/* BTC 금액 */
.btc-amount-box{background:#030306;border:1px solid #1a150a;padding:16px 20px;margin-bottom:24px;display:flex;justify-content:space-between;align-items:center;}
.amount-label{font-size:0.65rem;letter-spacing:3px;text-transform:uppercase;color:#6a5030;}
.amount-value{font-family:'Bebas Neue',sans-serif;font-size:2rem;color:#f7931a;letter-spacing:3px;}
.amount-krw{font-size:0.75rem;color:#9090b0;margin-top:2px;text-align:right;}

/* QR 코드 */
.qr-section{text-align:center;margin-bottom:24px;}
.qr-wrap{display:inline-block;background:#fff;padding:12px;border-radius:4px;}
.qr-wrap img{display:block;width:180px;height:180px;}
.qr-note{font-size:0.72rem;color:#9090b0;margin-top:10px;letter-spacing:1px;}

/* 경고 박스 */
.warn-box{background:#0c0808;border:1px solid #2a1010;padding:14px 18px;margin-bottom:24px;}
.warn-box p{font-size:0.8rem;color:#aa7070;line-height:1.9;}
.warn-box strong{color:#d08080;}

/* TXID 입력 */
.txid-section{margin-bottom:20px;}
.txid-field{width:100%;background:#030306;border:1px solid #141424;color:#c0c0c0;padding:11px 14px;font-family:'Courier New',monospace;font-size:0.82rem;outline:none;transition:border-color .2s;margin-top:8px;}
.txid-field:focus{border-color:#f7931a;}
.txid-field::placeholder{color:#8888aa;font-family:'Noto Sans KR',sans-serif;font-size:0.78rem;}

/* 제출 버튼 */
.btn-pay-done{width:100%;background:#f7931a;color:#060608;padding:16px 0;font-weight:900;font-size:0.82rem;letter-spacing:4px;text-transform:uppercase;border:none;cursor:pointer;font-family:'Noto Sans KR',sans-serif;transition:all .2s;display:flex;align-items:center;justify-content:center;gap:10px;}
.btn-pay-done:hover{background:#d4780e;}
.btn-pay-done:disabled{background:#3a3020;color:#6a5030;cursor:not-allowed;}

/* ===== 오른쪽 요약 ===== */
.order-side{background:#07070e;border:1px solid #0d0d18;padding:28px;}
.side-title{font-family:'Bebas Neue',sans-serif;font-size:1.1rem;color:#fff;letter-spacing:3px;margin-bottom:20px;padding-bottom:12px;border-bottom:1px solid #0d0d18;}
.order-num{font-size:0.72rem;color:#9090b0;margin-bottom:20px;letter-spacing:1px;}
.order-num span{color:#c8a96e;font-family:'Bebas Neue',sans-serif;font-size:1rem;letter-spacing:2px;}

.side-item{display:flex;justify-content:space-between;gap:10px;padding:10px 0;border-bottom:1px solid #09090f;font-size:0.82rem;}
.side-item:last-of-type{border-bottom:none;}
.side-item-name{color:#9a9aaa;flex:1;}
.side-item-price{color:#c8a96e;font-family:'Bebas Neue',sans-serif;letter-spacing:1px;white-space:nowrap;}

.side-divider{border:none;border-top:1px solid #0d0d18;margin:16px 0;}
.side-total-row{display:flex;justify-content:space-between;font-size:0.82rem;color:#9898bc;padding:4px 0;}
.side-grand{display:flex;justify-content:space-between;align-items:center;padding-top:14px;margin-top:8px;border-top:2px solid #c8a96e;}
.side-grand-label{font-family:'Bebas Neue',sans-serif;font-size:1rem;color:#fff;letter-spacing:2px;}
.side-grand-price{font-family:'Bebas Neue',sans-serif;font-size:1.4rem;color:#c8a96e;letter-spacing:2px;}

.side-btc-total{display:flex;justify-content:space-between;align-items:center;background:#040408;border:1px solid #1a150a;padding:12px 14px;margin-top:12px;}
.side-btc-label{font-size:0.62rem;letter-spacing:2px;color:#6a5030;text-transform:uppercase;}
.side-btc-price{font-family:'Bebas Neue',sans-serif;font-size:1.2rem;color:#f7931a;letter-spacing:2px;}

/* 단계 안내 */
.steps-box{margin-top:24px;border:1px solid #0d0d18;padding:20px;}
.steps-title{font-size:0.62rem;letter-spacing:3px;text-transform:uppercase;color:#c8a96e;margin-bottom:14px;}
.step-item{display:flex;gap:12px;margin-bottom:12px;font-size:0.78rem;color:#a0a0bc;line-height:1.6;}
.step-item:last-child{margin-bottom:0;}
.step-num{font-family:'Bebas Neue',sans-serif;font-size:1rem;color:#f7931a;flex-shrink:0;width:18px;}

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
        <strong><?= htmlspecialchars($username) ?></strong>
        <a href="/worst/logout.php" class="logout-btn">LOGOUT</a>
    </div>
</header>

<div class="page-wrap">
    <div class="page-tag">Bitcoin Payment</div>
    <h1 class="page-heading">₿ BTC 결제</h1>
    <p class="page-sub">주문 #<?= $orderNum ?> &nbsp;·&nbsp; 아래 주소로 정확한 금액을 송금해 주세요</p>

    <!-- 카운트다운 타이머 -->
    <div class="timer-bar">
        <div>
            <div class="timer-label">결제 마감까지</div>
            <div class="timer-value" id="timer">30:00</div>
        </div>
        <div class="timer-note">
            마감 시간 내 미입금 시<br>주문이 자동으로 취소됩니다
        </div>
    </div>

    <div class="pay-layout">

        <!-- 왼쪽: 결제 정보 -->
        <div>

            <!-- BTC 금액 -->
            <div class="pay-box" style="margin-bottom:24px;">
                <div class="pay-box-header">
                    <span class="pay-box-icon">₿</span>
                    <span class="pay-box-title">송금 금액</span>
                </div>
                <div class="pay-box-body">
                    <div class="btc-amount-box">
                        <div>
                            <div class="amount-label">정확히 이 금액을 송금</div>
                        </div>
                        <div style="text-align:right;">
                            <div class="amount-value">₿ <?= $btcAmount ?></div>
                            <div class="amount-krw">≈ ₩ <?= number_format($grandTotal) ?></div>
                        </div>
                    </div>

                    <div class="btc-address-wrap">
                        <div class="field-label">Bitcoin 입금 주소</div>
                        <div class="address-row">
                            <div class="address-field" id="btcAddr"><?= htmlspecialchars($btcAddress) ?></div>
                            <button class="copy-btn" id="copyAddrBtn" onclick="copyAddr()">COPY</button>
                        </div>
                    </div>

                    <div class="warn-box">
                        <p>
                            <strong>⚠ 주의사항</strong><br>
                            · 반드시 <strong>Bitcoin (BTC)</strong> 네트워크로만 송금하세요. 다른 체인(BSC, ERC-20 등)으로 보내면 복구 불가합니다.<br>
                            · 금액이 정확히 일치해야 자동으로 인식됩니다. 수수료 포함하여 정확히 송금하세요.<br>
                            · 1회 컨펌 이상 시 주문이 처리됩니다 (약 10~30분 소요).
                        </p>
                    </div>
                </div>
            </div>

            <!-- QR 코드 -->
            <div class="pay-box" style="margin-bottom:24px;">
                <div class="pay-box-header">
                    <span class="pay-box-icon">&#9638;</span>
                    <span class="pay-box-title">QR 코드로 송금</span>
                </div>
                <div class="pay-box-body" style="display:flex;align-items:center;gap:32px;flex-wrap:wrap;">
                    <div class="qr-section" style="margin:0;">
                        <div class="qr-wrap">
                            <img src="<?= htmlspecialchars($qrUrl) ?>" alt="Bitcoin QR Code" width="180" height="180" onerror="this.style.display='none';document.getElementById('qr-fallback').style.display='flex'">
                        </div>
                        <div id="qr-fallback" style="display:none;width:180px;height:180px;background:#0f0f20;align-items:center;justify-content:center;font-size:0.72rem;color:#9898b8;text-align:center;padding:10px;margin:0 auto;">QR 로드 실패<br>주소를 직접 복사하세요</div>
                        <div class="qr-note">지갑 앱으로 스캔</div>
                    </div>
                    <div style="flex:1;min-width:200px;">
                        <div style="font-size:0.78rem;color:#a0a0bc;line-height:2;">
                            <div style="margin-bottom:8px;color:#aaaacc;">모바일 지갑 앱을 열고 QR 코드를 스캔하면 주소와 금액이 자동으로 입력됩니다.</div>
                            <div>지원 지갑: <span style="color:#c8a96e;">Trust Wallet · Electrum · Exodus · BlueWallet</span></div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- 결제 완료 신고 -->
            <div class="pay-box">
                <div class="pay-box-header">
                    <span class="pay-box-icon">✓</span>
                    <span class="pay-box-title">결제 완료 신고</span>
                </div>
                <div class="pay-box-body">
                    <p style="font-size:0.82rem;color:#a0a0bc;line-height:1.9;margin-bottom:20px;">
                        송금 완료 후 아래 버튼을 눌러 결제를 신고해 주세요.<br>
                        트랜잭션 ID(TXID)가 있으면 입력하면 확인이 빠릅니다 (선택).
                    </p>
                    <form method="POST">
                        <input type="hidden" name="action" value="submit_payment">
                        <div class="txid-section">
                            <div class="field-label">트랜잭션 ID (TXID) <span style="color:#9898b8;">&nbsp;선택</span></div>
                            <input type="text" name="txid" class="txid-field"
                                placeholder="예: a1b2c3d4e5f6... (비트코인 지갑에서 확인 가능)">
                        </div>
                        <button type="submit" class="btn-pay-done">
                            <span>✓</span> 결제 완료 신고
                        </button>
                    </form>
                </div>
            </div>

        </div>

        <!-- 오른쪽: 주문 요약 -->
        <div>
            <div class="order-side">
                <div class="side-title">ORDER SUMMARY</div>
                <div class="order-num">주문번호 <span>#<?= $orderNum ?></span></div>

                <?php
                $subtotal = 0;
                foreach ($items as $item):
                    $subtotal += $item['price'] * $item['qty'];
                ?>
                <div class="side-item">
                    <div class="side-item-name">
                        <?= htmlspecialchars($item['product_name']) ?><br>
                        <span style="font-size:0.7rem;color:#9898b8;">×<?= (int)$item['qty'] ?></span>
                    </div>
                    <div class="side-item-price">&#8361;<?= number_format($item['price'] * $item['qty']) ?></div>
                </div>
                <?php endforeach; ?>

                <hr class="side-divider">

                <?php $shippingCost = $grandTotal - $subtotal; ?>
                <div class="side-total-row">
                    <span>상품 합계</span>
                    <span>&#8361; <?= number_format($subtotal) ?></span>
                </div>
                <div class="side-total-row">
                    <span>배송비</span>
                    <span><?= $shippingCost > 0 ? '₩ '.number_format($shippingCost) : '<span style="color:#c8a96e;">무료</span>' ?></span>
                </div>

                <div class="side-grand">
                    <span class="side-grand-label">KRW TOTAL</span>
                    <span class="side-grand-price">&#8361; <?= number_format($grandTotal) ?></span>
                </div>

                <div class="side-btc-total">
                    <span class="side-btc-label">BTC 결제 금액</span>
                    <span class="side-btc-price">₿ <?= $btcAmount ?></span>
                </div>
            </div>

            <!-- 단계 안내 -->
            <div class="steps-box" style="margin-top:16px;">
                <div class="steps-title">결제 진행 단계</div>
                <div class="step-item">
                    <div class="step-num">1</div>
                    <div>지갑 앱을 열고 위 BTC 주소로 정확한 금액을 송금합니다.</div>
                </div>
                <div class="step-item">
                    <div class="step-num">2</div>
                    <div>트랜잭션이 블록에 포함되기까지 10~30분이 소요됩니다.</div>
                </div>
                <div class="step-item">
                    <div class="step-num">3</div>
                    <div>송금 완료 후 좌측 "결제 완료 신고" 버튼을 눌러주세요.</div>
                </div>
                <div class="step-item">
                    <div class="step-num">4</div>
                    <div>입금 확인 후 영업일 기준 1일 이내 출고됩니다.</div>
                </div>
            </div>

            <!-- 배송 정보 -->
            <div class="steps-box" style="margin-top:12px;">
                <div class="steps-title">배송 정보</div>
                <div style="font-size:0.8rem;color:#a0a0bc;line-height:2;">
                    <div>수령인: <span style="color:#9a9aaa;"><?= htmlspecialchars($order['name'] ?? '-') ?></span></div>
                    <div>연락처: <span style="color:#9a9aaa;"><?= htmlspecialchars($order['phone'] ?? '-') ?></span></div>
                    <div>주소: <span style="color:#9a9aaa;"><?= htmlspecialchars($order['address'] ?? '-') ?></span></div>
                </div>
            </div>
        </div>

    </div>
</div>

<footer><span>WORST</span> &copy; 2024 &nbsp;·&nbsp; ALL RIGHTS RESERVED</footer>

<script>
// 카운트다운 타이머
(function() {
    var secondsLeft = <?= $secondsLeft ?>;
    var timerEl     = document.getElementById('timer');

    function update() {
        if (secondsLeft <= 0) {
            timerEl.textContent = '00:00';
            timerEl.classList.add('urgent');
            return;
        }
        var m = Math.floor(secondsLeft / 60);
        var s = secondsLeft % 60;
        timerEl.textContent = (m < 10 ? '0' : '') + m + ':' + (s < 10 ? '0' : '') + s;
        if (secondsLeft <= 300) timerEl.classList.add('urgent');
        secondsLeft--;
    }

    update();
    setInterval(update, 1000);
})();

// 주소 복사
function copyAddr() {
    var addr = document.getElementById('btcAddr').textContent.trim();
    var btn  = document.getElementById('copyAddrBtn');
    if (navigator.clipboard && navigator.clipboard.writeText) {
        navigator.clipboard.writeText(addr).then(function() {
            btn.textContent = 'COPIED!';
            btn.classList.add('copied');
            setTimeout(function(){ btn.textContent='COPY'; btn.classList.remove('copied'); }, 2000);
        });
    } else {
        // fallback
        var ta = document.createElement('textarea');
        ta.value = addr;
        ta.style.position = 'fixed';
        ta.style.opacity  = '0';
        document.body.appendChild(ta);
        ta.select();
        document.execCommand('copy');
        document.body.removeChild(ta);
        btn.textContent = 'COPIED!';
        btn.classList.add('copied');
        setTimeout(function(){ btn.textContent='COPY'; btn.classList.remove('copied'); }, 2000);
    }
}
</script>
</body>
</html>
