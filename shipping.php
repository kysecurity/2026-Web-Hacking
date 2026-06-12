<?php
// ============================================================
//  배송 안내
// ============================================================

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/config/security.php';
require_once __DIR__ . '/includes/functions.php';

Security::initSecureSession();
Security::setSecurityHeaders();

$pageTitle = '배송 안내';
include __DIR__ . '/includes/header.php';
?>

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-lg-8">

            <!-- 페이지 헤더 -->
            <div class="text-center mb-5">
                <span style="font-size:3rem;">🚚</span>
                <h3 class="fw-bold mt-2 mb-1">배송 안내</h3>
                <p class="text-muted">미누 kit의 배송 정책과 일정을 안내해 드립니다.</p>
            </div>

            <!-- 배송 방법 카드 -->
            <div class="row g-3 mb-5">
                <div class="col-md-6">
                    <div class="card h-100 border-success border-2">
                        <div class="card-body p-4">
                            <div class="d-flex align-items-center mb-3">
                                <span class="fs-3 me-3">🌙</span>
                                <div>
                                    <h5 class="fw-bold mb-0">새벽배송</h5>
                                    <span class="badge bg-success">서울·경기 일부</span>
                                </div>
                            </div>
                            <ul class="list-unstyled text-muted small mb-0">
                                <li class="mb-1">✔ 당일 오후 <strong>11시 이전</strong> 결제 완료 시</li>
                                <li class="mb-1">✔ 다음 날 새벽 <strong>7시 이전</strong> 도착</li>
                                <li class="mb-1">✔ 배송비: 5만 원 이상 <strong>무료</strong> / 미만 <strong>3,000원</strong></li>
                                <li>✔ 공휴일·일요일 출고 없음</li>
                            </ul>
                        </div>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="card h-100 border-secondary border-2">
                        <div class="card-body p-4">
                            <div class="d-flex align-items-center mb-3">
                                <span class="fs-3 me-3">📦</span>
                                <div>
                                    <h5 class="fw-bold mb-0">일반 택배배송</h5>
                                    <span class="badge bg-secondary">전국 가능</span>
                                </div>
                            </div>
                            <ul class="list-unstyled text-muted small mb-0">
                                <li class="mb-1">✔ 오전 <strong>11시 이전</strong> 주문 시 당일 출고</li>
                                <li class="mb-1">✔ 수령까지 <strong>2~3 영업일</strong> 소요</li>
                                <li class="mb-1">✔ 배송비: 5만 원 이상 <strong>무료</strong> / 미만 <strong>3,000원</strong></li>
                                <li>✔ 제주·도서산간 추가 배송비 발생</li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>

            <!-- 배송 일정 -->
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header bg-success text-white fw-bold">
                    <i class="fas fa-calendar-alt me-2"></i>배송 출고 일정
                </div>
                <div class="card-body p-0">
                    <table class="table table-bordered mb-0">
                        <thead class="table-light text-center">
                            <tr>
                                <th>주문 시간</th>
                                <th>출고 예정일</th>
                                <th>도착 예정일 (일반)</th>
                            </tr>
                        </thead>
                        <tbody class="text-center small">
                            <tr>
                                <td>평일 오전 11시 이전</td>
                                <td class="text-success fw-medium">당일 출고</td>
                                <td>익일 ~ 모레</td>
                            </tr>
                            <tr>
                                <td>평일 오전 11시 이후</td>
                                <td>다음 영업일 출고</td>
                                <td>2~3 영업일 후</td>
                            </tr>
                            <tr>
                                <td>토요일 주문</td>
                                <td>월요일 출고</td>
                                <td>화~수요일</td>
                            </tr>
                            <tr>
                                <td>일요일 / 공휴일 주문</td>
                                <td>다음 영업일 출고</td>
                                <td>2~3 영업일 후</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- 배송비 안내 -->
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header bg-success text-white fw-bold">
                    <i class="fas fa-won-sign me-2"></i>배송비 안내
                </div>
                <div class="card-body">
                    <div class="row g-3 text-center">
                        <div class="col-4">
                            <div class="p-3 bg-light rounded">
                                <div class="fs-5 fw-bold text-success mb-1">무료</div>
                                <div class="small text-muted">5만 원 이상 주문</div>
                            </div>
                        </div>
                        <div class="col-4">
                            <div class="p-3 bg-light rounded">
                                <div class="fs-5 fw-bold text-dark mb-1">3,000원</div>
                                <div class="small text-muted">5만 원 미만 주문</div>
                            </div>
                        </div>
                        <div class="col-4">
                            <div class="p-3 bg-light rounded">
                                <div class="fs-5 fw-bold text-warning mb-1">+3,000~5,000원</div>
                                <div class="small text-muted">제주·도서산간 추가</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- 포장 및 신선도 -->
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header bg-success text-white fw-bold">
                    <i class="fas fa-snowflake me-2"></i>신선 포장 안내
                </div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <div class="d-flex">
                                <span class="fs-4 me-3">❄️</span>
                                <div>
                                    <div class="fw-medium mb-1">냉장 보냉 포장</div>
                                    <p class="text-muted small mb-0">아이스팩과 은박 단열재를 사용하여 0~5°C 냉장 상태를 유지합니다. 여름철에도 약 8~10시간 보냉 효과가 지속됩니다.</p>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="d-flex">
                                <span class="fs-4 me-3">♻️</span>
                                <div>
                                    <div class="fw-medium mb-1">친환경 포장재</div>
                                    <p class="text-muted small mb-0">종이 완충재와 생분해 아이스팩을 사용하여 환경 부담을 줄이고 있습니다. 포장재는 분리배출 가이드에 따라 처리해 주세요.</p>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="d-flex">
                                <span class="fs-4 me-3">🏠</span>
                                <div>
                                    <div class="fw-medium mb-1">부재 시 처리</div>
                                    <p class="text-muted small mb-0">부재 시 문 앞 또는 경비실에 보관됩니다. 장기 부재 예정 시 배송 전날 고객센터로 연락해 주세요.</p>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="d-flex">
                                <span class="fs-4 me-3">🛡️</span>
                                <div>
                                    <div class="fw-medium mb-1">배송 사고 보상</div>
                                    <p class="text-muted small mb-0">배송 중 파손, 분실 사고 발생 시 수령 당일 사진 첨부 후 고객센터로 연락하시면 재발송 또는 환불 처리해 드립니다.</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- 배송 불가 지역 -->
            <div class="alert alert-warning d-flex gap-2 mb-5">
                <span class="fs-5">⚠️</span>
                <div>
                    <strong>배송 제한 지역 안내</strong><br>
                    <span class="small">새벽배송은 서울특별시, 경기도 일부 지역(수원, 성남, 용인, 고양, 부천, 안양 등)만 가능합니다. 일반 택배는 전국 배송 가능하나 제주도·울릉도·독도 등 도서산간 지역은 추가 배송비가 발생하며 배송에 1~2일이 추가 소요됩니다.</span>
                </div>
            </div>

            <!-- 추가 문의 -->
            <div class="card bg-light border-0 p-4 text-center rounded-3">
                <p class="mb-2 fw-medium">배송 관련 추가 문의가 있으신가요?</p>
                <p class="text-muted small mb-3">고객센터 운영 시간: 평일 09:00 ~ 18:00 (주말·공휴일 휴무)</p>
                <div class="d-flex justify-content-center gap-2">
                    <a href="tel:01075414101" class="btn btn-success btn-sm"><i class="fas fa-phone me-1"></i>010-7541-4101</a>
                    <a href="/board/index.php" class="btn btn-outline-secondary btn-sm"><i class="fas fa-comments me-1"></i>게시판 문의</a>
                </div>
            </div>

        </div>
    </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
