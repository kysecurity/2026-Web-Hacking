<?php
// 메인 컨텐츠 종료
?>
</main>

<!-- 푸터 -->
<footer class="site-footer mt-5">
    <div class="container">
        <div class="row">
            <div class="col-lg-4 mb-4">
                <h5 class="footer-brand">🥗 미누 kit 밀키트몰</h5>
                <p class="text-muted small">신선하고 건강한 밀키트를 간편하게 즐기세요.<br>엄선된 재료와 쉬운 레시피로 요리 고수가 되어보세요.</p>
                <div class="footer-social">
                    <a href="#" class="social-link"><i class="fab fa-instagram"></i></a>
                    <a href="#" class="social-link"><i class="fab fa-youtube"></i></a>
                    <a href="#" class="social-link"><i class="fab fa-facebook"></i></a>
                    <a href="#" class="social-link"><i class="fab fa-kakao-talk"></i></a>
                </div>
            </div>
            <div class="col-lg-2 col-md-4 mb-4">
                <h6 class="footer-heading">쇼핑</h6>
                <ul class="footer-links">
                    <li><a href="/shop/index.php">전체 상품</a></li>
                    <li><a href="/shop/index.php?category=korean">한식 밀키트</a></li>
                    <li><a href="/shop/index.php?category=western">양식 밀키트</a></li>
                    <li><a href="/shop/index.php?category=diet">다이어트</a></li>
                </ul>
            </div>
            <div class="col-lg-2 col-md-4 mb-4">
                <h6 class="footer-heading">고객 지원</h6>
                <ul class="footer-links">
                    <li><a href="/board/index.php">고객 게시판</a></li>
                    <li><a href="/faq.php">자주 묻는 질문</a></li>
                    <li><a href="/shipping.php">배송 안내</a></li>
                    <li><a href="/return.php">환불/교환 정책</a></li>
                </ul>
            </div>
            <div class="col-lg-4 col-md-4 mb-4">
                <h6 class="footer-heading">고객센터</h6>
                <div class="footer-contact">
                    <p><i class="fas fa-phone me-2"></i><strong>010-7541-4101</strong></p>
                    <p class="text-muted small">평일 09:00 ~ 18:00 (주말·공휴일 휴무)</p>
                    <p><i class="fas fa-envelope me-2"></i>jminu48@gmail.com</p>
                </div>
            </div>
        </div>

        <hr class="footer-divider">

        <div class="row footer-bottom">
            <div class="col-md-6 mb-2">
                <small class="text-muted">
                    (주)프레시키트 | 대표: 홍길동 | 사업자등록번호: 123-45-67890<br>
                    통신판매업신고: 2024-서울강남-0001 | 주소: 서울특별시 강남구 테헤란로 123
                </small>
            </div>
            <div class="col-md-6 text-md-end mb-2">
                <small>
                    <a href="/privacy.php" class="text-muted me-3">개인정보처리방침</a>
                    <a href="/terms.php" class="text-muted me-3">이용약관</a>
                    <a href="/sitemap.php" class="text-muted">사이트맵</a>
                </small>
                <p class="text-muted small mt-1">© <?= date('Y') ?> 미누 kit. All rights reserved.</p>
            </div>
        </div>
    </div>
</footer>

<!-- Bootstrap JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<!-- 사이트 스크립트 -->
<script src="/assets/js/main.js"></script>
</body>
</html>
