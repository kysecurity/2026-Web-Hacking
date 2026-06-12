<?php
// ============================================================
//  자주 묻는 질문 (FAQ)
// ============================================================

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/config/security.php';
require_once __DIR__ . '/includes/functions.php';

Security::initSecureSession();
Security::setSecurityHeaders();

$pageTitle = '자주 묻는 질문';
include __DIR__ . '/includes/header.php';
?>

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-lg-8">

            <!-- 페이지 헤더 -->
            <div class="text-center mb-5">
                <span style="font-size:3rem;">❓</span>
                <h3 class="fw-bold mt-2 mb-1">자주 묻는 질문</h3>
                <p class="text-muted">미누 kit 이용에 관해 자주 묻는 질문들을 모았습니다.</p>
            </div>

            <!-- 카테고리 탭 -->
            <ul class="nav nav-pills justify-content-center mb-4 gap-2" id="faqTabs">
                <li class="nav-item"><button class="nav-link active" data-bs-toggle="pill" data-bs-target="#order">주문/결제</button></li>
                <li class="nav-item"><button class="nav-link" data-bs-toggle="pill" data-bs-target="#delivery">배송</button></li>
                <li class="nav-item"><button class="nav-link" data-bs-toggle="pill" data-bs-target="#product">상품</button></li>
                <li class="nav-item"><button class="nav-link" data-bs-toggle="pill" data-bs-target="#cancel">취소/환불</button></li>
                <li class="nav-item"><button class="nav-link" data-bs-toggle="pill" data-bs-target="#account">계정</button></li>
            </ul>

            <div class="tab-content">

                <!-- 주문/결제 -->
                <div class="tab-pane fade show active" id="order">
                    <div class="accordion" id="faqOrder">

                        <div class="accordion-item border mb-2 rounded">
                            <h2 class="accordion-header">
                                <button class="accordion-button collapsed fw-medium" type="button" data-bs-toggle="collapse" data-bs-target="#o1">
                                    주문은 어떻게 하나요?
                                </button>
                            </h2>
                            <div id="o1" class="accordion-collapse collapse" data-bs-parent="#faqOrder">
                                <div class="accordion-body text-muted">
                                    원하는 상품 페이지에서 수량을 선택한 후 <strong>[장바구니 담기]</strong> 또는 <strong>[바로 구매]</strong> 버튼을 클릭하세요.<br>
                                    장바구니에서 상품을 확인하고 결제 페이지로 이동하여 배송지와 결제 수단을 입력하면 주문이 완료됩니다.<br>
                                    회원가입 없이 비회원 주문도 가능하지만, 주문 내역 조회 등의 편의 기능은 회원 전용입니다.
                                </div>
                            </div>
                        </div>

                        <div class="accordion-item border mb-2 rounded">
                            <h2 class="accordion-header">
                                <button class="accordion-button collapsed fw-medium" type="button" data-bs-toggle="collapse" data-bs-target="#o2">
                                    결제 수단은 어떤 것을 사용할 수 있나요?
                                </button>
                            </h2>
                            <div id="o2" class="accordion-collapse collapse" data-bs-parent="#faqOrder">
                                <div class="accordion-body text-muted">
                                    신용/체크카드(국내 전 카드사), 카카오페이, 네이버페이, 토스페이, 계좌이체, 무통장입금을 지원합니다.<br>
                                    무통장입금의 경우 입금 확인 후 출고 처리되며, 입금 기한(24시간)이 지나면 주문이 자동 취소됩니다.
                                </div>
                            </div>
                        </div>

                        <div class="accordion-item border mb-2 rounded">
                            <h2 class="accordion-header">
                                <button class="accordion-button collapsed fw-medium" type="button" data-bs-toggle="collapse" data-bs-target="#o3">
                                    주문 후 내역 확인은 어디서 하나요?
                                </button>
                            </h2>
                            <div id="o3" class="accordion-collapse collapse" data-bs-parent="#faqOrder">
                                <div class="accordion-body text-muted">
                                    로그인 후 상단 메뉴의 <strong>[마이페이지 → 주문 내역]</strong>에서 주문 현황, 배송 상태, 영수증을 확인하실 수 있습니다.<br>
                                    주문 완료 후 가입하신 이메일로도 주문 확인 메일이 발송됩니다.
                                </div>
                            </div>
                        </div>

                        <div class="accordion-item border mb-2 rounded">
                            <h2 class="accordion-header">
                                <button class="accordion-button collapsed fw-medium" type="button" data-bs-toggle="collapse" data-bs-target="#o4">
                                    할인 쿠폰은 어떻게 사용하나요?
                                </button>
                            </h2>
                            <div id="o4" class="accordion-collapse collapse" data-bs-parent="#faqOrder">
                                <div class="accordion-body text-muted">
                                    결제 페이지에서 <strong>[쿠폰 적용]</strong> 버튼을 클릭 후 쿠폰 코드를 입력하시면 자동으로 할인이 적용됩니다.<br>
                                    쿠폰은 1회 주문당 1개만 사용 가능하며, 일부 쿠폰은 최소 주문 금액 조건이 있을 수 있습니다.<br>
                                    쿠폰 유효기간이 지나면 자동 소멸되니 기한 내 사용해 주세요.
                                </div>
                            </div>
                        </div>

                    </div>
                </div>

                <!-- 배송 -->
                <div class="tab-pane fade" id="delivery">
                    <div class="accordion" id="faqDelivery">

                        <div class="accordion-item border mb-2 rounded">
                            <h2 class="accordion-header">
                                <button class="accordion-button collapsed fw-medium" type="button" data-bs-toggle="collapse" data-bs-target="#d1">
                                    배송 기간이 얼마나 걸리나요?
                                </button>
                            </h2>
                            <div id="d1" class="accordion-collapse collapse" data-bs-parent="#faqDelivery">
                                <div class="accordion-body text-muted">
                                    <strong>일반 배송</strong>: 오전 11시 이전 주문 시 당일 출고, 수령까지 2~3일 소요됩니다.<br>
                                    <strong>새벽배송</strong>: 당일 오후 11시 이전 결제 완료 시 다음 날 새벽 7시 이전 도착 (서울·경기 일부 지역 한정).<br>
                                    도서·산간 지역은 추가 1~2일이 소요될 수 있습니다.
                                </div>
                            </div>
                        </div>

                        <div class="accordion-item border mb-2 rounded">
                            <h2 class="accordion-header">
                                <button class="accordion-button collapsed fw-medium" type="button" data-bs-toggle="collapse" data-bs-target="#d2">
                                    무료배송 기준이 어떻게 되나요?
                                </button>
                            </h2>
                            <div id="d2" class="accordion-collapse collapse" data-bs-parent="#faqDelivery">
                                <div class="accordion-body text-muted">
                                    주문 금액 합산 <strong>5만 원 이상</strong> 시 무료배송이 적용됩니다.<br>
                                    5만 원 미만 주문은 기본 배송비 <strong>3,000원</strong>이 부과됩니다.<br>
                                    제주도 및 도서·산간 지역은 추가 배송비(3,000~5,000원)가 발생할 수 있습니다.
                                </div>
                            </div>
                        </div>

                        <div class="accordion-item border mb-2 rounded">
                            <h2 class="accordion-header">
                                <button class="accordion-button collapsed fw-medium" type="button" data-bs-toggle="collapse" data-bs-target="#d3">
                                    밀키트는 냉장으로 배송되나요?
                                </button>
                            </h2>
                            <div id="d3" class="accordion-collapse collapse" data-bs-parent="#faqDelivery">
                                <div class="accordion-body text-muted">
                                    모든 밀키트는 신선도 유지를 위해 <strong>아이스팩과 보냉 포장재</strong>를 사용하여 냉장 상태(0~5°C)로 배송됩니다.<br>
                                    부재 시에는 현관 앞 또는 경비실에 보관 메모를 남겨 주시면 최대한 신선하게 보관됩니다.<br>
                                    여름철에는 특히 수령 후 즉시 냉장 보관해 주세요.
                                </div>
                            </div>
                        </div>

                        <div class="accordion-item border mb-2 rounded">
                            <h2 class="accordion-header">
                                <button class="accordion-button collapsed fw-medium" type="button" data-bs-toggle="collapse" data-bs-target="#d4">
                                    배송 조회는 어떻게 하나요?
                                </button>
                            </h2>
                            <div id="d4" class="accordion-collapse collapse" data-bs-parent="#faqDelivery">
                                <div class="accordion-body text-muted">
                                    출고 완료 후 발송된 이메일 또는 <strong>[마이페이지 → 주문 내역]</strong>에서 운송장 번호를 확인하실 수 있습니다.<br>
                                    운송장 번호를 통해 CJ대한통운, 로젠택배 등 택배사 홈페이지에서 실시간 배송 현황을 조회하실 수 있습니다.
                                </div>
                            </div>
                        </div>

                    </div>
                </div>

                <!-- 상품 -->
                <div class="tab-pane fade" id="product">
                    <div class="accordion" id="faqProduct">

                        <div class="accordion-item border mb-2 rounded">
                            <h2 class="accordion-header">
                                <button class="accordion-button collapsed fw-medium" type="button" data-bs-toggle="collapse" data-bs-target="#p1">
                                    밀키트 유통기한은 얼마나 되나요?
                                </button>
                            </h2>
                            <div id="p1" class="accordion-collapse collapse" data-bs-parent="#faqProduct">
                                <div class="accordion-body text-muted">
                                    대부분의 밀키트는 수령일 포함 <strong>2~3일 이내</strong> 조리를 권장합니다.<br>
                                    냉동 보관 가능한 상품의 경우 별도 표기된 소비기한(통상 2주~1개월)을 확인해 주세요.<br>
                                    신선한 채소류는 수분이 빠져나가지 않도록 냉장 밀봉 보관하시고, 수령 당일 조리가 가장 맛있습니다.
                                </div>
                            </div>
                        </div>

                        <div class="accordion-item border mb-2 rounded">
                            <h2 class="accordion-header">
                                <button class="accordion-button collapsed fw-medium" type="button" data-bs-toggle="collapse" data-bs-target="#p2">
                                    알레르기 성분 정보를 확인할 수 있나요?
                                </button>
                            </h2>
                            <div id="p2" class="accordion-collapse collapse" data-bs-parent="#faqProduct">
                                <div class="accordion-body text-muted">
                                    각 상품 상세 페이지에 <strong>알레르기 유발 원료(12대 알레르겐)</strong> 정보가 표기되어 있습니다.<br>
                                    제품 패키지 겉면 영양성분표에도 알레르기 정보가 기재되어 있으니 반드시 확인 후 구매해 주세요.<br>
                                    알레르기가 우려되시면 구매 전 고객센터(010-7541-4101)로 문의해 주시기 바랍니다.
                                </div>
                            </div>
                        </div>

                        <div class="accordion-item border mb-2 rounded">
                            <h2 class="accordion-header">
                                <button class="accordion-button collapsed fw-medium" type="button" data-bs-toggle="collapse" data-bs-target="#p3">
                                    품절 상품은 언제 재입고되나요?
                                </button>
                            </h2>
                            <div id="p3" class="accordion-collapse collapse" data-bs-parent="#faqProduct">
                                <div class="accordion-body text-muted">
                                    상품 재고 상황에 따라 재입고 시기가 다를 수 있습니다.<br>
                                    상품 상세 페이지 하단 <strong>[재입고 알림 신청]</strong>을 해두시면 재입고 시 이메일로 안내해 드립니다.<br>
                                    특정 상품 재입고 관련 문의는 고객센터 또는 고객 게시판을 이용해 주세요.
                                </div>
                            </div>
                        </div>

                        <div class="accordion-item border mb-2 rounded">
                            <h2 class="accordion-header">
                                <button class="accordion-button collapsed fw-medium" type="button" data-bs-toggle="collapse" data-bs-target="#p4">
                                    밀키트 1인분 분량도 있나요?
                                </button>
                            </h2>
                            <div id="p4" class="accordion-collapse collapse" data-bs-parent="#faqProduct">
                                <div class="accordion-body text-muted">
                                    현재 대부분의 상품은 <strong>2인분</strong> 기준으로 구성되어 있습니다.<br>
                                    일부 다이어트 라인은 1인분 구성도 있으니 상품 상세 페이지에서 확인해 주세요.<br>
                                    1인 가구용 소용량 라인업은 지속적으로 확대할 예정입니다.
                                </div>
                            </div>
                        </div>

                    </div>
                </div>

                <!-- 취소/환불 -->
                <div class="tab-pane fade" id="cancel">
                    <div class="accordion" id="faqCancel">

                        <div class="accordion-item border mb-2 rounded">
                            <h2 class="accordion-header">
                                <button class="accordion-button collapsed fw-medium" type="button" data-bs-toggle="collapse" data-bs-target="#c1">
                                    주문 취소는 언제까지 가능한가요?
                                </button>
                            </h2>
                            <div id="c1" class="accordion-collapse collapse" data-bs-parent="#faqCancel">
                                <div class="accordion-body text-muted">
                                    주문 취소는 <strong>출고 처리 전</strong>까지 마이페이지에서 직접 하실 수 있습니다.<br>
                                    이미 출고된 경우에는 배송 완료 후 반품 신청을 통해 환불 처리가 가능합니다.<br>
                                    신선식품 특성상 단순 변심에 의한 반품은 제한될 수 있으니 자세한 내용은 <a href="/return.php" class="text-success">환불/교환 정책</a>을 확인해 주세요.
                                </div>
                            </div>
                        </div>

                        <div class="accordion-item border mb-2 rounded">
                            <h2 class="accordion-header">
                                <button class="accordion-button collapsed fw-medium" type="button" data-bs-toggle="collapse" data-bs-target="#c2">
                                    상품에 문제가 있을 경우 어떻게 하나요?
                                </button>
                            </h2>
                            <div id="c2" class="accordion-collapse collapse" data-bs-parent="#faqCancel">
                                <div class="accordion-body text-muted">
                                    수령한 상품에 변질, 이물질, 파손 등 품질 문제가 있을 경우 <strong>수령 당일 고객센터</strong>로 연락해 주세요.<br>
                                    증빙을 위해 <strong>상품 사진(박스 포함)</strong>을 촬영하여 이메일(jminu48@gmail.com) 또는 고객 게시판에 첨부해 주시면 신속하게 처리해 드립니다.<br>
                                    확인 후 전액 환불 또는 재발송 처리해 드립니다.
                                </div>
                            </div>
                        </div>

                        <div class="accordion-item border mb-2 rounded">
                            <h2 class="accordion-header">
                                <button class="accordion-button collapsed fw-medium" type="button" data-bs-toggle="collapse" data-bs-target="#c3">
                                    환불은 얼마나 걸리나요?
                                </button>
                            </h2>
                            <div id="c3" class="accordion-collapse collapse" data-bs-parent="#faqCancel">
                                <div class="accordion-body text-muted">
                                    환불 처리는 반품 수거 또는 취소 확인 후 <strong>3~5 영업일</strong> 이내에 진행됩니다.<br>
                                    카드 결제의 경우 카드사별로 환불 반영까지 추가 1~3일이 소요될 수 있습니다.<br>
                                    계좌이체/무통장입금은 환불 계좌 확인 후 처리되므로 마이페이지에서 환불 계좌를 미리 등록해 두시면 빠릅니다.
                                </div>
                            </div>
                        </div>

                    </div>
                </div>

                <!-- 계정 -->
                <div class="tab-pane fade" id="account">
                    <div class="accordion" id="faqAccount">

                        <div class="accordion-item border mb-2 rounded">
                            <h2 class="accordion-header">
                                <button class="accordion-button collapsed fw-medium" type="button" data-bs-toggle="collapse" data-bs-target="#a1">
                                    비밀번호를 잊어버렸어요.
                                </button>
                            </h2>
                            <div id="a1" class="accordion-collapse collapse" data-bs-parent="#faqAccount">
                                <div class="accordion-body text-muted">
                                    로그인 페이지 하단의 <strong>[아이디/비밀번호 찾기]</strong>를 클릭하세요.<br>
                                    가입 시 입력한 아이디와 이메일 또는 휴대폰 번호로 본인 확인 후 새 비밀번호를 설정하실 수 있습니다.<br>
                                    비밀번호는 영문 대문자, 숫자, 특수문자 포함 8자 이상으로 설정해 주세요.
                                </div>
                            </div>
                        </div>

                        <div class="accordion-item border mb-2 rounded">
                            <h2 class="accordion-header">
                                <button class="accordion-button collapsed fw-medium" type="button" data-bs-toggle="collapse" data-bs-target="#a2">
                                    회원 탈퇴는 어떻게 하나요?
                                </button>
                            </h2>
                            <div id="a2" class="accordion-collapse collapse" data-bs-parent="#faqAccount">
                                <div class="accordion-body text-muted">
                                    <strong>[마이페이지 → 회원 정보 → 회원 탈퇴]</strong>에서 진행하실 수 있습니다.<br>
                                    탈퇴 시 적립 포인트, 쿠폰, 주문 내역 등 모든 데이터가 삭제되며 복구가 불가능합니다.<br>
                                    진행 중인 주문이나 미처리 환불이 있을 경우 완료 후 탈퇴를 요청드립니다.
                                </div>
                            </div>
                        </div>

                        <div class="accordion-item border mb-2 rounded">
                            <h2 class="accordion-header">
                                <button class="accordion-button collapsed fw-medium" type="button" data-bs-toggle="collapse" data-bs-target="#a3">
                                    개인정보는 어떻게 관리되나요?
                                </button>
                            </h2>
                            <div id="a3" class="accordion-collapse collapse" data-bs-parent="#faqAccount">
                                <div class="accordion-body text-muted">
                                    미누 kit은 개인정보 보호법에 따라 회원님의 정보를 안전하게 관리합니다.<br>
                                    비밀번호는 단방향 암호화 처리되어 내부 직원도 열람이 불가능합니다.<br>
                                    자세한 내용은 <a href="/privacy.php" class="text-success">개인정보처리방침</a>에서 확인하실 수 있습니다.
                                </div>
                            </div>
                        </div>

                    </div>
                </div>

            </div><!-- /.tab-content -->

            <!-- 추가 문의 안내 -->
            <div class="card bg-light border-0 mt-5 p-4 text-center rounded-3">
                <p class="mb-2 fw-medium">원하시는 답변을 찾지 못하셨나요?</p>
                <p class="text-muted small mb-3">고객센터 또는 게시판으로 문의해 주시면 빠르게 답변드리겠습니다.</p>
                <div class="d-flex justify-content-center gap-2">
                    <a href="/board/index.php" class="btn btn-success btn-sm"><i class="fas fa-comments me-1"></i>고객 게시판</a>
                    <a href="tel:01075414101" class="btn btn-outline-secondary btn-sm"><i class="fas fa-phone me-1"></i>010-7541-4101</a>
                </div>
            </div>

        </div>
    </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
