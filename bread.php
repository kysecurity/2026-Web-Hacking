<!DOCTYPE html>
<html lang="ko">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>WORST BAKERY</title>
<link href="https://fonts.googleapis.com/css2?family=Noto+Sans+KR:wght@300;400;700;900&display=swap" rel="stylesheet">
<style>
* { margin: 0; padding: 0; box-sizing: border-box; }

body {
    background: #0a0a0a;
    color: #e0e0e0;
    font-family: 'Noto Sans KR', sans-serif;
    min-height: 100vh;
}

/* 상단 바 */
.top-bar {
    background: #111;
    border-bottom: 1px solid #222;
    padding: 8px 0;
    text-align: center;
    font-size: 0.78rem;
    color: #888;
    letter-spacing: 2px;
    text-transform: uppercase;
}

/* 헤더 */
header {
    background: #0d0d0d;
    border-bottom: 1px solid #1a1a1a;
    padding: 20px 40px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    position: sticky;
    top: 0;
    z-index: 100;
}

.logo {
    font-size: 1.8rem;
    font-weight: 900;
    letter-spacing: 4px;
    color: #fff;
    text-transform: uppercase;
}
.logo span { color: #c8a96e; }

nav a {
    color: #999;
    text-decoration: none;
    margin-left: 32px;
    font-size: 0.85rem;
    letter-spacing: 1px;
    text-transform: uppercase;
    transition: color .2s;
}
nav a:hover { color: #fff; }

/* 히어로 */
.hero {
    padding: 100px 40px;
    text-align: center;
    background: linear-gradient(180deg, #111 0%, #0a0a0a 100%);
    border-bottom: 1px solid #1a1a1a;
    position: relative;
    overflow: hidden;
}
.hero::before {
    content: '';
    position: absolute;
    top: 50%; left: 50%;
    transform: translate(-50%, -50%);
    width: 600px; height: 600px;
    background: radial-gradient(circle, rgba(200,169,110,0.06) 0%, transparent 70%);
    border-radius: 50%;
}
.hero-tag {
    display: inline-block;
    border: 1px solid #333;
    color: #c8a96e;
    font-size: 0.75rem;
    letter-spacing: 3px;
    padding: 6px 18px;
    text-transform: uppercase;
    margin-bottom: 28px;
}
.hero h1 {
    font-size: 3.8rem;
    font-weight: 900;
    color: #fff;
    line-height: 1.1;
    margin-bottom: 20px;
    letter-spacing: -1px;
}
.hero h1 span { color: #c8a96e; }
.hero p {
    font-size: 1rem;
    color: #666;
    margin-bottom: 40px;
    line-height: 1.8;
}
.hero-btn {
    display: inline-block;
    background: #c8a96e;
    color: #0a0a0a;
    padding: 14px 40px;
    font-weight: 700;
    font-size: 0.9rem;
    letter-spacing: 2px;
    text-transform: uppercase;
    text-decoration: none;
    transition: background .2s;
}
.hero-btn:hover { background: #dfc080; }

/* 섹션 */
.section { padding: 80px 40px; }
.section-title {
    font-size: 0.75rem;
    letter-spacing: 4px;
    text-transform: uppercase;
    color: #c8a96e;
    margin-bottom: 12px;
}
.section-heading {
    font-size: 2rem;
    font-weight: 900;
    color: #fff;
    margin-bottom: 48px;
}

/* 상품 그리드 */
.product-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
    gap: 2px;
    background: #111;
}

.product-card {
    background: #0d0d0d;
    padding: 32px;
    transition: background .2s;
    cursor: pointer;
    border: 1px solid #151515;
}
.product-card:hover { background: #141414; }

.product-emoji {
    font-size: 3.5rem;
    margin-bottom: 20px;
    display: block;
    filter: grayscale(30%);
}
.product-badge {
    display: inline-block;
    font-size: 0.65rem;
    letter-spacing: 2px;
    text-transform: uppercase;
    border: 1px solid #333;
    color: #888;
    padding: 3px 10px;
    margin-bottom: 12px;
}
.product-badge.new { border-color: #c8a96e; color: #c8a96e; }
.product-badge.best { border-color: #888; color: #aaa; }

.product-name {
    font-size: 1.15rem;
    font-weight: 700;
    color: #e0e0e0;
    margin-bottom: 8px;
}
.product-desc {
    font-size: 0.82rem;
    color: #555;
    line-height: 1.7;
    margin-bottom: 20px;
}
.product-price {
    font-size: 1.1rem;
    font-weight: 700;
    color: #c8a96e;
}
.product-price span {
    font-size: 0.75rem;
    color: #444;
    font-weight: 400;
    margin-left: 4px;
}

/* 구분선 섹션 */
.divider-section {
    background: #111;
    border-top: 1px solid #1a1a1a;
    border-bottom: 1px solid #1a1a1a;
    padding: 60px 40px;
    display: flex;
    justify-content: space-around;
    align-items: center;
    flex-wrap: wrap;
    gap: 20px;
    text-align: center;
}
.divider-item p { font-size: 0.75rem; color: #555; letter-spacing: 2px; text-transform: uppercase; margin-bottom: 6px; }
.divider-item h3 { font-size: 1.4rem; font-weight: 900; color: #fff; }

/* 베스트 섹션 */
.best-row {
    display: flex;
    gap: 2px;
    background: #111;
}
.best-card {
    flex: 1;
    background: #0d0d0d;
    padding: 48px 36px;
    border: 1px solid #151515;
    transition: background .2s;
}
.best-card:hover { background: #141414; }
.best-num {
    font-size: 4rem;
    font-weight: 900;
    color: #1a1a1a;
    line-height: 1;
    margin-bottom: 16px;
}
.best-card.highlight .best-num { color: #222; }

/* 푸터 */
footer {
    background: #080808;
    border-top: 1px solid #111;
    padding: 60px 40px 30px;
    color: #333;
    font-size: 0.8rem;
}
.footer-logo {
    font-size: 1.3rem;
    font-weight: 900;
    color: #fff;
    letter-spacing: 4px;
    margin-bottom: 16px;
}
.footer-logo span { color: #c8a96e; }
footer p { margin-bottom: 6px; line-height: 1.8; }
.footer-divider { border-color: #111; margin: 30px 0; }
.footer-bottom { color: #222; font-size: 0.75rem; letter-spacing: 1px; }

@media (max-width: 768px) {
    header { padding: 16px 20px; flex-direction: column; gap: 16px; }
    .hero { padding: 60px 20px; }
    .hero h1 { font-size: 2.4rem; }
    .section { padding: 60px 20px; }
    .best-row { flex-direction: column; }
}
</style>
</head>
<body>

<div class="top-bar">🥖 당일 베이킹 · 무방부제 · 국내산 밀가루 100%</div>

<header>
    <div class="logo">WORST<span>.</span>BAKERY</div>
    <nav>
        <a href="#">메뉴</a>
        <a href="#">브랜드</a>
        <a href="#">매장안내</a>
        <a href="/auth/login.php">← 나가기</a>
    </nav>
</header>

<!-- 히어로 -->
<section class="hero">
    <div class="hero-tag">Since 2019 · Artisan Bakery</div>
    <h1>빵은<br><span>예술이다</span></h1>
    <p>매일 새벽 4시, 장인의 손으로 구워내는<br>Worst Bakery만의 특별한 빵을 만나보세요.</p>
    <a href="#menu" class="hero-btn">지금 주문하기</a>
</section>

<!-- 수치 -->
<div class="divider-section">
    <div class="divider-item">
        <p>매일 판매</p>
        <h3>2,400개+</h3>
    </div>
    <div class="divider-item">
        <p>레시피 개발</p>
        <h3>5년</h3>
    </div>
    <div class="divider-item">
        <p>무방부제</p>
        <h3>100%</h3>
    </div>
    <div class="divider-item">
        <p>단골 고객</p>
        <h3>8,000명+</h3>
    </div>
</div>

<!-- 메뉴 -->
<section class="section" id="menu">
    <div class="section-title">Our Menu</div>
    <div class="section-heading">시그니처 빵</div>

    <div class="product-grid">
        <div class="product-card">
            <span class="product-emoji">🍞</span>
            <div class="product-badge best">BEST</div>
            <div class="product-name">블랙 사워도우</div>
            <div class="product-desc">오징어 먹물을 넣어 만든 새까만 사워도우.<br>겉은 바삭, 속은 쫄깃하고 깊은 산미가 매력.</div>
            <div class="product-price">8,900원 <span>/ 1개</span></div>
        </div>

        <div class="product-card">
            <span class="product-emoji">🥐</span>
            <div class="product-badge new">NEW</div>
            <div class="product-name">다크 버터 크루아상</div>
            <div class="product-desc">프랑스산 버터와 코코아파우더로 만든<br>다크 크루아상. 결이 살아있는 진한 풍미.</div>
            <div class="product-price">4,500원 <span>/ 1개</span></div>
        </div>

        <div class="product-card">
            <span class="product-emoji">🧁</span>
            <div class="product-badge"></div>
            <div class="product-name">블랙 세사미 머핀</div>
            <div class="product-desc">흑임자 크림이 가득 들어간 촉촉한 머핀.<br>달지 않고 고소해서 커피랑 찰떡.</div>
            <div class="product-price">3,800원 <span>/ 1개</span></div>
        </div>

        <div class="product-card">
            <span class="product-emoji">🍕</span>
            <div class="product-badge best">BEST</div>
            <div class="product-name">숯불 포카치아</div>
            <div class="product-desc">숯불 올리브오일을 발라 구운 이탈리안 포카치아.<br>로즈마리 향이 퍼지는 고급스러운 식사빵.</div>
            <div class="product-price">6,500원 <span>/ 1개</span></div>
        </div>

        <div class="product-card">
            <span class="product-emoji">🥖</span>
            <div class="product-badge"></div>
            <div class="product-name">차콜 바게트</div>
            <div class="product-desc">활성탄을 넣어 만든 블랙 바게트.<br>겉은 단단하고 속은 촉촉한 정통 프랑스빵.</div>
            <div class="product-price">5,200원 <span>/ 1개</span></div>
        </div>

        <div class="product-card">
            <span class="product-emoji">🍩</span>
            <div class="product-badge new">NEW</div>
            <div class="product-name">다크초코 도넛</div>
            <div class="product-desc">70% 다크초콜릿 글레이즈드 도넛.<br>진하고 쌉싸름한 초콜릿이 입안 가득.</div>
            <div class="product-price">3,500원 <span>/ 1개</span></div>
        </div>
    </div>
</section>

<!-- 베스트 3 -->
<section class="section" style="background:#080808; border-top:1px solid #111;">
    <div class="section-title">Top Picks</div>
    <div class="section-heading">이번 주 베스트</div>
    <div class="best-row">
        <div class="best-card">
            <div class="best-num">01</div>
            <div class="product-badge best">BEST</div>
            <div class="product-name" style="font-size:1.3rem; color:#fff; margin:12px 0 8px;">블랙 사워도우</div>
            <div class="product-desc">3주 연속 1위. 새벽 6시면 품절되는 전설의 빵.</div>
            <div class="product-price" style="font-size:1.2rem;">8,900원</div>
        </div>
        <div class="best-card">
            <div class="best-num">02</div>
            <div class="product-badge new">NEW</div>
            <div class="product-name" style="font-size:1.3rem; color:#fff; margin:12px 0 8px;">다크 버터 크루아상</div>
            <div class="product-desc">출시 2주만에 2위 등극. 재입고 알림 1위 상품.</div>
            <div class="product-price" style="font-size:1.2rem;">4,500원</div>
        </div>
        <div class="best-card">
            <div class="best-num">03</div>
            <div class="product-badge"></div>
            <div class="product-name" style="font-size:1.3rem; color:#fff; margin:12px 0 8px;">숯불 포카치아</div>
            <div class="product-desc">와인 안주로 인기폭발. 저녁 타임 없어서 못 파는 빵.</div>
            <div class="product-price" style="font-size:1.2rem;">6,500원</div>
        </div>
    </div>
</section>

<footer>
    <div class="footer-logo">WORST<span>.</span>BAKERY</div>
    <p>서울특별시 마포구 와우산로 29길 · 매일 06:00 – 20:00 (월요일 휴무)</p>
    <p>010-0000-0000 · worst@bakery.kr</p>
    <hr class="footer-divider">
    <div class="footer-bottom">© 2024 WORST BAKERY. ALL RIGHTS RESERVED.</div>
</footer>

</body>
</html>
