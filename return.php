<?php
// ============================================================
//  환불/교환 정책
// ============================================================

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/config/security.php';
require_once __DIR__ . '/includes/functions.php';

Security::initSecureSession();
Security::setSecurityHeaders();

$pageTitle = '환불/교환 정책';
include __DIR__ . '/includes/header.php';
?>

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-lg-8">

            <!-- 페이지 헤더 -->
            <div class="text-center mb-5">
                <span style="font-size:3rem;">🔄</span>
                <h3 class="fw-bold mt-2 mb-1">환불 / 교환 정책</h3>
                <p class="text-muted">고객님의 권리를 보호하기 위한 미누 kit의 환불·교환 정책입니다.</p>
            </div>

            <!-- 요약 배너 -->
            <div class="alert alert-success d-flex gap-3 align-items-start mb-5">
                <span class="fs-4">✅</span>
                <div>
                    <strong>핵심 요약</strong><br>
                    <span class="small">
                        상품 품질 문제(변질·이물질·오배송 등)는 <strong>수령 당일 100% 환불 또는 재발송</strong> 처리해 드립니다.<br>
                        단순 변심 반품은 신선식품 특성상 <strong>출고 전까지만</strong> 가능합니다.
                    </span>
                </div>
            </div>

            <!-- 교환/환불 가능 사유 -->
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header bg-success text-white fw-bold">
                    <i class="fas fa-check-circle me-2"></i>환불·교환 가능한 경우
                </div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <div class="d-flex gap-2">
                                <span class="text-success fw-bold">✔</span>
                                <div>
                                    <div class="fw-medium">상품 변질 / 신선도 저하</div>
                                    <p class="text-muted small mb-0">수령 시 상품이 변질되었거나 신선도가 현저히 떨어진 경우</p>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="d-flex gap-2">
                                <span class="text-success fw-bold">✔</span>
                                <div>
                                    <div class="fw-medium">이물질 혼입</div>
                                    <p class="text-muted small mb-0">식품에 이물질이 발견된 경우 (즉시 섭취 중단 후 신고)</p>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="d-flex gap-2">
                                <span class="text-success fw-bold">✔</span>
                                <div>
                                    <div class="fw-medium">오배송 / 상품 누락</div>
                                    <p class="text-muted small mb-0">주문한 상품과 다른 상품이 왔거나, 구성품이 빠진 경우</p>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="d-flex gap-2">
                                <span class="text-success fw-bold">✔</span>
                                <div>
                                    <div class="fw-medium">포장 파손 / 파손 배송</div>
                                    <p class="text-muted small mb-0">배송 중 과도한 충격으로 내용물이 파손된 경우</p>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="d-flex gap-2">
                                <span class="text-success fw-bold">✔</span>
                                <div>
                                    <div class="fw-medium">표시·광고와 다른 상품</div>
                                    <p class="text-muted small mb-0">상품 페이지 설명과 실제 수령 상품이 현저히 다른 경우</p>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="d-flex gap-2">
                                <span class="text-success fw-bold">✔</span>
                                <div>
                                    <div class="fw-medium">소비기한 임박 / 표기 오류</div>
                                    <p class="text-muted small mb-0">수령 당일 기준 소비기한이 과도하게 짧거나 표기가 잘못된 경우</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- 환불/교환 불가 사유 -->
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header bg-danger text-white fw-bold">
                    <i class="fas fa-times-circle me-2"></i>환불·교환이 어려운 경우
                </div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <div class="d-flex gap-2">
                                <span class="text-danger fw-bold">✘</span>
                                <div>
                                    <div class="fw-medium">단순 변심 (출고 이후)</div>
                                    <p class="text-muted small mb-0">신선식품 특성상 출고 후 단순 변심 반품은 불가합니다. 출고 전에는 마이페이지에서 취소 가능.</p>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="d-flex gap-2">
                                <span class="text-danger fw-bold">✘</span>
                                <div>
                                    <div class="fw-medium">소비자 과실로 인한 훼손</div>
                                    <p class="text-muted small mb-0">잘못된 보관 방법(상온 방치 등), 취급 부주의로 인한 상태 변화.</p>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="d-flex gap-2">
                                <span class="text-danger fw-bold">✘</span>
                                <div>
                                    <div class="fw-medium">이미 조리된 상품</div>
                                    <p class="text-muted small mb-0">조리 후 맛이나 취향이 맞지 않는 경우는 환불이 어렵습니다.</p>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="d-flex gap-2">
                                <span class="text-danger fw-bold">✘</span>
                                <div>
                                    <div class="fw-medium">수령 후 2일 이상 경과</div>
                                    <p class="text-muted small mb-0">신선식품은 시간이 지날수록 품질이 변하므로, 수령 당일~익일 이내 신고 원칙.</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- 환불 신청 절차 -->
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header bg-success text-white fw-bold">
                    <i class="fas fa-clipboard-list me-2"></i>환불·교환 신청 방법
                </div>
                <div class="card-body">
                    <div class="d-flex flex-column gap-3">
                        <div class="d-flex gap-3 align-items-start">
                            <div class="bg-success text-white rounded-circle d-flex align-items-center justify-content-center flex-shrink-0" style="width:32px;height:32px;font-weight:bold;">1</div>
                            <div>
                                <div class="fw-medium">사진 촬영</div>
                                <p class="text-muted small mb-0">상품 상태를 박스 포함 여러 각도에서 촬영해 두세요. 문제 부위를 명확하게 찍어두는 것이 중요합니다.</p>
                            </div>
                        </div>
                        <div class="d-flex gap-3 align-items-start">
                            <div class="bg-success text-white rounded-circle d-flex align-items-center justify-content-center flex-shrink-0" style="width:32px;height:32px;font-weight:bold;">2</div>
                            <div>
                                <div class="fw-medium">고객센터 또는 게시판 접수</div>
                                <p class="text-muted small mb-0">
                                    전화: <strong>010-7541-4101</strong> (평일 09:00~18:00)<br>
                                    이메일: <strong>jminu48@gmail.com</strong> (촬영 사진 첨부)<br>
                                    <a href="/board/index.php" class="text-success">고객 게시판</a>에 사진 첨부 후 문의
                                </p>
                            </div>
                        </div>
                        <div class="d-flex gap-3 align-items-start">
                            <div class="bg-success text-white rounded-circle d-flex align-items-center justify-content-center flex-shrink-0" style="width:32px;height:32px;font-weight:bold;">3</div>
                            <div>
                                <div class="fw-medium">처리 방법 결정</div>
                                <p class="text-muted small mb-0">고객센터 확인 후 환불 또는 재발송 중 원하시는 방법으로 처리해 드립니다. 보통 접수 후 <strong>1 영업일 이내</strong> 안내해 드립니다.</p>
                            </div>
                        </div>
                        <div class="d-flex gap-3 align-items-start">
                            <div class="bg-success text-white rounded-circle d-flex align-items-center justify-content-center flex-shrink-0" style="width:32px;height:32px;font-weight:bold;">4</div>
                            <div>
                                <div class="fw-medium">환불 완료</div>
                                <p class="text-muted small mb-0">환불 결정 후 <strong>3~5 영업일</strong> 이내에 결제 수단으로 환불됩니다. 카드사에 따라 추가 1~3일 소요될 수 있습니다.</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- 취소 정책 -->
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header bg-success text-white fw-bold">
                    <i class="fas fa-ban me-2"></i>주문 취소 정책
                </div>
                <div class="card-body p-0">
                    <table class="table table-bordered mb-0">
                        <thead class="table-light text-center">
                            <tr>
                                <th>취소 시점</th>
                                <th>취소 방법</th>
                                <th>환불 여부</th>
                            </tr>
                        </thead>
                        <tbody class="small text-center">
                            <tr>
                                <td>출고 전 (주문 접수 중)</td>
                                <td>마이페이지에서 직접 취소</td>
                                <td class="text-success fw-medium">전액 환불</td>
                            </tr>
                            <tr>
                                <td>출고 완료 후 ~ 배송 중</td>
                                <td>고객센터 연락 후 수거 반품</td>
                                <td class="text-warning fw-medium">왕복 배송비 차감 후 환불</td>
                            </tr>
                            <tr>
                                <td>배송 완료 후 (품질 문제)</td>
                                <td>사진 첨부 후 고객센터 신고</td>
                                <td class="text-success fw-medium">전액 환불 또는 재발송</td>
                            </tr>
                            <tr>
                                <td>배송 완료 후 (단순 변심)</td>
                                <td>—</td>
                                <td class="text-danger fw-medium">환불 불가 (신선식품)</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- 법적 근거 -->
            <div class="alert alert-light border small text-muted mb-5">
                <i class="fas fa-balance-scale me-2"></i>
                본 환불·교환 정책은 <strong>전자상거래 등에서의 소비자보호에 관한 법률</strong> 제17조 및 <strong>식품위생법</strong>에 근거하여 운영됩니다.
                신선식품·가공식품은 동법 제17조 2항에 따라 단순 변심 반품이 제한될 수 있습니다.
                분쟁 발생 시 <strong>한국소비자원(1372)</strong>에 조정을 신청하실 수 있습니다.
            </div>

            <!-- 추가 문의 -->
            <div class="card bg-light border-0 p-4 text-center rounded-3">
                <p class="mb-2 fw-medium">환불·교환 관련 문의</p>
                <p class="text-muted small mb-3">고객센터 운영 시간: 평일 09:00 ~ 18:00 (주말·공휴일 휴무)</p>
                <div class="d-flex justify-content-center gap-2 flex-wrap">
                    <a href="tel:01075414101" class="btn btn-success btn-sm"><i class="fas fa-phone me-1"></i>010-7541-4101</a>
                    <a href="mailto:jminu48@gmail.com" class="btn btn-outline-secondary btn-sm"><i class="fas fa-envelope me-1"></i>jminu48@gmail.com</a>
                    <a href="/board/index.php" class="btn btn-outline-secondary btn-sm"><i class="fas fa-comments me-1"></i>게시판 문의</a>
                </div>
            </div>

        </div>
    </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
