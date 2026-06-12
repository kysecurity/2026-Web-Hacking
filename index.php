<?php
// ============================================================
//  미누 kit 밀키트몰 - 메인 홈페이지
// ============================================================

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/config/security.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';

Security::initSecureSession();
Security::setSecurityHeaders();

$pdo = db();

// 추천 상품 (인기 + 신상)
$featuredProducts = $pdo->query(
    "SELECT * FROM products WHERE is_active = 1 ORDER BY sold_count DESC LIMIT 8"
)->fetchAll();

// 신상품
$newProducts = $pdo->query(
    "SELECT * FROM products WHERE is_active = 1 ORDER BY id DESC LIMIT 4"
)->fetchAll();

// 최근 게시글
$recentPosts = $pdo->query(
    "SELECT p.id, p.title, p.created_at, p.views, u.username
     FROM posts p JOIN users u ON p.user_id = u.id
     WHERE p.is_deleted = 0 ORDER BY p.id DESC LIMIT 5"
)->fetchAll();

$categoryEmoji = ['korean'=>'🍲','western'=>'🍝','chinese'=>'🥡','japanese'=>'🍱','diet'=>'🥗'];

$pageTitle = '미누 kit 밀키트몰 - 신선한 밀키트 배달';
include __DIR__ . '/includes/header.php';
?>

<!-- ====================================================
     히어로 배너
     ==================================================== -->
<section class="hero-section">
    <div class="hero-overlay">
        <div class="container h-100">
            <div class="row align-items-center" style="min-height:480px;">
                <!-- 텍스트 영역 -->
                <div class="col-lg-6 hero-content py-5">
                    <span class="hero-badge">🌿 신선함의 차이</span>
                    <h1 class="hero-title">
                        집에서 즐기는<br>
                        <span class="text-success">레스토랑 퀄리티</span>
                    </h1>
                    <p class="hero-subtitle">엄선된 신선 재료와 쉬운 레시피로<br>20분 만에 완성하는 프리미엄 밀키트</p>
                    <div class="d-flex gap-3 flex-wrap">
                        <a href="/shop/index.php" class="btn btn-success btn-lg hero-btn">
                            <i class="fas fa-shopping-bag me-2"></i>지금 주문하기
                        </a>
                        <a href="#featured" class="btn btn-outline-light btn-lg hero-btn">
                            <i class="fas fa-star me-2"></i>인기 상품 보기
                        </a>
                    </div>
                    <div class="hero-stats mt-4">
                        <span><strong>10,000+</strong> 고객 리뷰</span>
                        <span class="mx-3">|</span>
                        <span><strong>98%</strong> 신선도 만족</span>
                        <span class="mx-3">|</span>
                        <span><strong>당일</strong> 출고 보장</span>
                    </div>
                </div>
                <!-- 모델 이미지 영역 -->
                <div class="col-lg-6 d-none d-lg-flex justify-content-center align-items-end" style="position:relative;min-height:480px;overflow:hidden;">
                    <img src="/assets/images/model_jungminwoo.png?v=3"
                         alt="전속모델 정민우"
                         style="height:520px;width:auto;object-fit:contain;object-position:bottom;position:absolute;bottom:0;right:-10px;
                                -webkit-mask-image:linear-gradient(to right,transparent 0%,black 12%,black 88%,transparent 100%),linear-gradient(to top,transparent 0%,black 4%,black 100%);
                                -webkit-mask-composite:source-in;
                                mask-image:linear-gradient(to right,transparent 0%,black 12%,black 88%,transparent 100%),linear-gradient(to top,transparent 0%,black 4%,black 100%);
                                mask-composite:intersect;">
                    <div style="position:absolute;bottom:20px;right:60px;background:rgba(0,0,0,0.6);backdrop-filter:blur(8px);border:1px solid rgba(255,224,102,0.4);border-radius:30px;padding:7px 22px;white-space:nowrap;z-index:2;">
                        <div style="font-size:.65rem;color:#ffe066;letter-spacing:3px;text-align:center;margin-bottom:2px;">전속모델</div>
                        <div style="font-size:1rem;font-weight:900;color:#fff;letter-spacing:1px;text-align:center;">정민우</div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- ====================================================
     카테고리 빠른 선택
     ==================================================== -->
<section class="py-5 bg-light">
    <div class="container">
        <div class="row g-3 text-center">
            <?php
            $cats = [
                ['korean',   '🍲', '한식 밀키트',    '된장찌개·불고기·비빔밥'],
                ['western',  '🍝', '양식 밀키트',    '파스타·스테이크·리조또'],
                ['chinese',  '🥡', '중식 밀키트',    '마파두부·짬뽕·탕수육'],
                ['japanese', '🍱', '일식 밀키트',    '스시·라멘·오야코동'],
                ['diet',     '🥗', '다이어트 밀키트','샐러드·닭가슴살·저칼로리'],
            ];
            foreach ($cats as [$key, $emoji, $name, $desc]):
            ?>
            <div class="col-6 col-md-4 col-lg-2">
                <a href="/shop/index.php?category=<?= $key ?>" class="category-card card text-decoration-none h-100">
                    <div class="card-body py-3">
                        <div class="category-emoji"><?= $emoji ?></div>
                        <p class="fw-bold mb-0 small"><?= $name ?></p>
                        <p class="text-muted" style="font-size:0.7rem;"><?= $desc ?></p>
                    </div>
                </a>
            </div>
            <?php endforeach; ?>
            <div class="col-6 col-md-4 col-lg-2">
                <a href="/shop/index.php" class="category-card card text-decoration-none h-100 bg-success text-white">
                    <div class="card-body py-3">
                        <div class="category-emoji">🛒</div>
                        <p class="fw-bold mb-0 small">전체 보기</p>
                        <p style="font-size:0.7rem; opacity:0.8;">모든 밀키트</p>
                    </div>
                </a>
            </div>
        </div>
    </div>
</section>

<!-- ====================================================
     인기 상품
     ==================================================== -->
<section class="py-5" id="featured">
    <div class="container">
        <div class="section-header d-flex justify-content-between align-items-center mb-4">
            <div>
                <h3 class="fw-bold mb-1"><i class="fas fa-fire text-danger me-2"></i>이번 주 인기 밀키트</h3>
                <p class="text-muted mb-0">가장 많이 선택받은 베스트셀러를 만나보세요</p>
            </div>
            <a href="/shop/index.php?sort=popular" class="btn btn-outline-success d-none d-md-block">전체 보기 →</a>
        </div>

        <div class="row row-cols-2 row-cols-md-4 g-3">
            <?php foreach ($featuredProducts as $product): ?>
            <div class="col">
                <div class="card product-card h-100 shadow-sm">
                    <a href="/shop/product.php?id=<?= $product['id'] ?>">
                        <div class="product-img-wrap">
                            <?php if ($product['image']): ?>
                            <img src="/assets/images/products/<?= e($product['image']) ?>"
                                 class="card-img-top product-img" alt="<?= e($product['name']) ?>">
                            <?php else: ?>
                            <div class="product-img-placeholder">
                                <span><?= $categoryEmoji[$product['category']] ?? '🥘' ?></span>
                            </div>
                            <?php endif; ?>
                        </div>
                    </a>
                    <div class="card-body p-2">
                        <?php if ($product['badge']): ?>
                        <span class="badge bg-danger mb-1 d-block w-100 text-center"><?= e($product['badge']) ?></span>
                        <?php endif; ?>
                        <h6 class="product-name mb-1">
                            <a href="/shop/product.php?id=<?= $product['id'] ?>" class="text-dark">
                                <?= e($product['name']) ?>
                            </a>
                        </h6>
                        <div class="d-flex align-items-center justify-content-between">
                            <span class="fw-bold text-success"><?= formatPrice($product['price']) ?></span>
                        </div>
                    </div>
                    <div class="card-footer p-2 bg-white">
                        <a href="/shop/product.php?id=<?= $product['id'] ?>" class="btn btn-success btn-sm w-100">
                            <i class="fas fa-shopping-cart me-1"></i>담기
                        </a>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <div class="text-center mt-3 d-md-none">
            <a href="/shop/index.php?sort=popular" class="btn btn-outline-success">전체 상품 보기</a>
        </div>
    </div>
</section>

<!-- ====================================================
     신뢰도 배너
     ==================================================== -->
<section class="trust-section py-5">
    <div class="container">
        <div class="row g-4 text-center">
            <div class="col-6 col-md-3">
                <div class="trust-item">
                    <i class="fas fa-leaf trust-icon text-success"></i>
                    <h6 class="fw-bold mt-2">100% 신선 보장</h6>
                    <p class="text-muted small">당일 새벽 수확한 신선 재료만 사용</p>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="trust-item">
                    <i class="fas fa-truck trust-icon text-primary"></i>
                    <h6 class="fw-bold mt-2">빠른 배송</h6>
                    <p class="text-muted small">오전 주문 당일 출고, 새벽배송 가능</p>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="trust-item">
                    <i class="fas fa-recycle trust-icon text-warning"></i>
                    <h6 class="fw-bold mt-2">친환경 포장</h6>
                    <p class="text-muted small">100% 재활용 가능한 친환경 패키지</p>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="trust-item">
                    <i class="fas fa-headset trust-icon text-danger"></i>
                    <h6 class="fw-bold mt-2">1:1 고객지원</h6>
                    <p class="text-muted small">평일 09~18시 전문 상담사 연결</p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- ====================================================
     커뮤니티 미리보기
     ==================================================== -->
<?php if ($recentPosts): ?>
<section class="py-5 bg-light">
    <div class="container">
        <div class="section-header d-flex justify-content-between align-items-center mb-4">
            <div>
                <h3 class="fw-bold mb-1"><i class="fas fa-comments text-success me-2"></i>커뮤니티</h3>
                <p class="text-muted mb-0">미누 kit 고객들의 레시피 & 후기</p>
            </div>
            <a href="/board/index.php" class="btn btn-outline-success d-none d-md-block">전체 보기 →</a>
        </div>
        <div class="card shadow-sm">
            <ul class="list-group list-group-flush">
                <?php foreach ($recentPosts as $post): ?>
                <li class="list-group-item">
                    <div class="d-flex justify-content-between align-items-center">
                        <a href="/board/view.php?id=<?= $post['id'] ?>" class="text-dark text-decoration-none">
                            <?= e($post['title']) ?>
                        </a>
                        <div class="text-muted small d-none d-md-flex gap-3">
                            <span><?= e($post['username']) ?></span>
                            <span><?= timeAgo($post['created_at']) ?></span>
                            <span><i class="fas fa-eye me-1"></i><?= number_format($post['views']) ?></span>
                        </div>
                    </div>
                </li>
                <?php endforeach; ?>
            </ul>
        </div>
        <div class="text-center mt-3 d-md-none">
            <a href="/board/index.php" class="btn btn-outline-success">게시판 가기</a>
        </div>
    </div>
</section>
<?php endif; ?>

<!-- ====================================================
     CTA 배너
     ==================================================== -->
<section class="cta-section py-5">
    <div class="container text-center">
        <h2 class="fw-bold mb-3 text-white">지금 첫 주문하고 10% 할인 받으세요</h2>
        <p class="text-white-50 mb-4">첫 구매 고객 전원 쿠폰 증정 · 5만원 이상 무료배송</p>
        <a href="/auth/register.php" class="btn btn-light btn-lg">
            <i class="fas fa-gift me-2"></i>회원가입
        </a>
    </div>
</section>


<?php include __DIR__ . '/includes/footer.php'; ?>

<!-- ===== 이벤트 팝업 ===== -->
<div id="eventPopup" style="display:none;position:fixed;inset:0;z-index:9999;background:rgba(0,0,0,.55);align-items:center;justify-content:center;">
    <div style="width:820px;max-width:95vw;border-radius:16px;overflow:hidden;box-shadow:0 20px 60px rgba(0,0,0,.5);display:flex;flex-direction:column;">

        <!-- 팝업 본체 (3칸) -->
        <div style="display:grid;grid-template-columns:1fr 1fr 1fr;min-height:420px;">

            <!-- 왼쪽: 신선한 여름 이벤트 -->
            <div style="background:linear-gradient(155deg,#1c6b2a 0%,#2d9e42 60%,#3aaa55 100%);padding:36px 28px;display:flex;flex-direction:column;justify-content:space-between;position:relative;overflow:hidden;">
                <div style="position:absolute;top:-30px;right:-30px;width:160px;height:160px;border-radius:50%;background:rgba(255,255,255,.06);"></div>
                <div style="position:absolute;bottom:-40px;left:-20px;width:120px;height:120px;border-radius:50%;background:rgba(255,255,255,.04);"></div>
                <div style="position:relative;">
                    <div style="font-size:.72rem;letter-spacing:3px;color:#a8e6b4;font-weight:600;margin-bottom:12px;">🌿 SUMMER EVENT</div>
                    <div style="font-size:2.4rem;font-weight:900;color:#fff;line-height:1.1;margin-bottom:8px;">여름맞이<br><span style="color:#ffe066;">특가</span> 세일!</div>
                    <div style="font-size:.9rem;color:#c8f0cd;line-height:1.7;margin-top:14px;">밀키트로 간편하게<br>집밥을 즐겨보세요</div>
                </div>
                <div style="position:relative;margin-top:24px;">
                    <div style="background:rgba(255,255,255,.15);border-radius:10px;padding:14px 16px;backdrop-filter:blur(4px);">
                        <div style="display:flex;align-items:center;gap:10px;margin-bottom:8px;">
                            <span style="background:#ffe066;color:#1c6b2a;font-size:.65rem;font-weight:900;padding:3px 10px;border-radius:20px;">HOT</span>
                            <span style="color:#fff;font-size:.85rem;font-weight:700;">신규 가입 혜택</span>
                        </div>
                        <div style="color:#ffe066;font-size:1.3rem;font-weight:900;">첫 주문 10% 할인</div>
                        <div style="color:#c8f0cd;font-size:.72rem;margin-top:4px;">쿠폰 자동 지급</div>
                    </div>
                    <div style="background:rgba(255,255,255,.1);border-radius:10px;padding:12px 16px;margin-top:8px;">
                        <div style="color:#ffe066;font-size:1.1rem;font-weight:900;">3만원↑ 무료배송</div>
                        <div style="color:#c8f0cd;font-size:.72rem;margin-top:2px;">전 상품 적용</div>
                    </div>
                </div>
            </div>

            <!-- 가운데: 이달의 추천 -->
            <div style="background:linear-gradient(155deg,#ffe066 0%,#ffc200 100%);padding:36px 28px;display:flex;flex-direction:column;justify-content:space-between;position:relative;overflow:hidden;">
                <div style="position:absolute;top:-20px;right:-20px;width:130px;height:130px;border-radius:50%;background:rgba(255,255,255,.2);"></div>
                <div style="position:relative;">
                    <div style="font-size:.72rem;letter-spacing:3px;color:#7a5800;font-weight:700;margin-bottom:12px;">🍱 이달의 특선</div>
                    <div style="font-size:1.9rem;font-weight:900;color:#1c2a00;line-height:1.2;margin-bottom:6px;">미누 kit<br>오픈 혜택!</div>
                    <div style="font-size:.82rem;color:#5a3e00;margin-top:10px;line-height:1.7;">매일 저녁이 특별해지는<br>프리미엄 밀키트</div>
                </div>
                <div style="position:relative;margin-top:20px;display:flex;flex-direction:column;gap:10px;">
                    <div style="background:rgba(28,42,0,.12);border-radius:12px;padding:14px 18px;font-size:.88rem;font-weight:800;color:#1c2a00;display:flex;justify-content:space-between;align-items:center;">
                        신선 재료 보장<span style="color:#1c6b2a;font-size:1rem;">✔</span>
                    </div>
                    <div style="background:rgba(28,42,0,.12);border-radius:12px;padding:14px 18px;font-size:.88rem;font-weight:800;color:#1c2a00;display:flex;justify-content:space-between;align-items:center;">
                        레시피 카드 동봉<span style="color:#1c6b2a;font-size:1rem;">✔</span>
                    </div>
                    <div style="background:rgba(28,42,0,.12);border-radius:12px;padding:14px 18px;font-size:.88rem;font-weight:800;color:#1c2a00;display:flex;justify-content:space-between;align-items:center;">
                        당일 새벽 출고<span style="color:#1c6b2a;font-size:1rem;">✔</span>
                    </div>
                    <div style="background:rgba(28,42,0,.12);border-radius:12px;padding:14px 18px;font-size:.88rem;font-weight:800;color:#1c2a00;display:flex;justify-content:space-between;align-items:center;">
                        정기구독 20% 할인<span style="color:#e55;">★</span>
                    </div>
                </div>
            </div>

            <!-- 오른쪽: 신메뉴 출시 -->
            <div style="background:linear-gradient(155deg,#0d3b1f 0%,#1c6b2a 100%);padding:36px 28px;display:flex;flex-direction:column;justify-content:space-between;position:relative;overflow:hidden;">
                <div style="position:absolute;top:-10px;left:-10px;width:100px;height:100px;border-radius:50%;background:rgba(255,224,102,.08);"></div>
                <div style="position:absolute;bottom:-30px;right:-20px;width:150px;height:150px;border-radius:50%;background:rgba(255,224,102,.05);"></div>
                <div style="position:relative;">
                    <div style="font-size:.72rem;letter-spacing:3px;color:#a8e6b4;font-weight:600;margin-bottom:12px;">🆕 NEW MENU</div>
                    <div style="font-size:1.5rem;font-weight:900;color:#ffe066;line-height:1.2;margin-bottom:4px;">신메뉴 출시</div>
                    <div style="font-size:2rem;font-weight:900;color:#fff;line-height:1.1;">기념 이벤트</div>
                    <div style="font-size:.82rem;color:#c8f0cd;margin-top:12px;line-height:1.7;">새로운 메뉴를 먼저<br>만나보세요</div>
                </div>
                <div style="position:relative;margin-top:20px;display:flex;flex-direction:column;gap:8px;">
                    <div style="border:1.5px solid rgba(255,224,102,.4);border-radius:10px;padding:12px 16px;color:#ffe066;font-size:.88rem;font-weight:800;">🥩 LA갈비 밀키트 출시</div>
                    <div style="border:1.5px solid rgba(255,224,102,.4);border-radius:10px;padding:12px 16px;color:#ffe066;font-size:.88rem;font-weight:800;">🦐 갈릭새우 밀키트 출시</div>
                    <div style="border:1.5px solid rgba(255,224,102,.4);border-radius:10px;padding:12px 16px;color:#fff;font-size:.82rem;">출시 기념 <span style="color:#ffe066;font-weight:900;">30% 특가</span></div>
                </div>
            </div>
        </div>

        <!-- 하단 버튼 -->
        <div style="background:#fff;display:flex;border-top:1px solid #e0e0e0;">
            <button onclick="closePopupToday()" style="flex:1;padding:16px;background:none;border:none;border-right:1px solid #e0e0e0;font-size:.88rem;color:#888;cursor:pointer;transition:background .2s;" onmouseover="this.style.background='#f5f5f5'" onmouseout="this.style.background='none'">오늘 하루 안보기</button>
            <button onclick="closePopup()" style="flex:1;padding:16px;background:none;border:none;font-size:.88rem;color:#333;font-weight:600;cursor:pointer;transition:background .2s;" onmouseover="this.style.background='#f5f5f5'" onmouseout="this.style.background='none'">닫기</button>
        </div>
    </div>
</div>

<script>
(function() {
    // 오늘 하루 안보기 쿠키 확인
    function getCookie(name) {
        const v = document.cookie.match('(^|;)\\s*' + name + '\\s*=\\s*([^;]+)');
        return v ? v.pop() : '';
    }
    if (!getCookie('minu_popup_hide')) {
        document.getElementById('eventPopup').style.display = 'flex';
    }
})();

function closePopup() {
    document.getElementById('eventPopup').style.display = 'none';
}
function closePopupToday() {
    const exp = new Date();
    exp.setHours(23, 59, 59, 0);
    document.cookie = 'minu_popup_hide=1;expires=' + exp.toUTCString() + ';path=/';
    closePopup();
}
// 팝업 바깥 클릭 시 닫기
document.getElementById('eventPopup').addEventListener('click', function(e) {
    if (e.target === this) closePopup();
});
</script>
