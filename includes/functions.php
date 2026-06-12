<?php
// ============================================================
//  공통 유틸리티 함수
// ============================================================

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/security.php';

// --------------------------------------------------------
// 로그인한 사용자 정보 가져오기
// --------------------------------------------------------
function getCurrentUser(): ?array {
    if (!isset($_SESSION['user_id'])) return null;
    $stmt = db()->prepare("SELECT id, username, email, role, is_active FROM users WHERE id = ? AND is_active = 1");
    $stmt->execute([$_SESSION['user_id']]);
    return $stmt->fetch() ?: null;
}

function isLoggedIn(): bool {
    return isset($_SESSION['user_id']);
}

function isAdmin(): bool {
    return isset($_SESSION['user_role']) && in_array($_SESSION['user_role'], ['master_admin', 'sub_admin']);
}

// --------------------------------------------------------
// 리다이렉트 헬퍼
// --------------------------------------------------------
function redirect(string $url, string $message = '', string $type = 'info'): void {
    if ($message) {
        $_SESSION['flash_message'] = $message;
        $_SESSION['flash_type'] = $type;
    }
    header('Location: ' . $url);
    exit;
}

function getFlashMessage(): array {
    $msg = ['message' => '', 'type' => ''];
    if (isset($_SESSION['flash_message'])) {
        $msg['message'] = $_SESSION['flash_message'];
        $msg['type'] = $_SESSION['flash_type'] ?? 'info';
        unset($_SESSION['flash_message'], $_SESSION['flash_type']);
    }
    return $msg;
}

// --------------------------------------------------------
// 날짜 포맷
// --------------------------------------------------------
function formatDate(string $datetime, string $format = 'Y.m.d H:i'): string {
    return date($format, strtotime($datetime));
}

function timeAgo(string $datetime): string {
    $diff = time() - strtotime($datetime);
    if ($diff < 60)      return '방금 전';
    if ($diff < 3600)    return floor($diff / 60) . '분 전';
    if ($diff < 86400)   return floor($diff / 3600) . '시간 전';
    if ($diff < 604800)  return floor($diff / 86400) . '일 전';
    return date('Y.m.d', strtotime($datetime));
}

// --------------------------------------------------------
// 페이지네이션
// --------------------------------------------------------
function getPagination(int $total, int $currentPage, int $perPage, string $baseUrl): array {
    $totalPages = max(1, ceil($total / $perPage));
    $currentPage = max(1, min($currentPage, $totalPages));
    $offset = ($currentPage - 1) * $perPage;

    return [
        'total'        => $total,
        'total_pages'  => $totalPages,
        'current_page' => $currentPage,
        'per_page'     => $perPage,
        'offset'       => $offset,
        'base_url'     => $baseUrl,
        'has_prev'     => $currentPage > 1,
        'has_next'     => $currentPage < $totalPages,
    ];
}

function renderPagination(array $p): string {
    if ($p['total_pages'] <= 1) return '';
    $html = '<nav aria-label="페이지 이동"><ul class="pagination justify-content-center">';

    $sep = str_contains($p['base_url'], '?') ? '&' : '?';

    // 이전
    $html .= '<li class="page-item ' . (!$p['has_prev'] ? 'disabled' : '') . '">';
    $html .= '<a class="page-link" href="' . $p['base_url'] . $sep . 'page=' . ($p['current_page'] - 1) . '">‹</a></li>';

    // 페이지 번호
    $start = max(1, $p['current_page'] - 2);
    $end   = min($p['total_pages'], $p['current_page'] + 2);
    for ($i = $start; $i <= $end; $i++) {
        $active = $i === $p['current_page'] ? 'active' : '';
        $html .= '<li class="page-item ' . $active . '">';
        $html .= '<a class="page-link" href="' . $p['base_url'] . $sep . 'page=' . $i . '">' . $i . '</a></li>';
    }

    // 다음
    $html .= '<li class="page-item ' . (!$p['has_next'] ? 'disabled' : '') . '">';
    $html .= '<a class="page-link" href="' . $p['base_url'] . $sep . 'page=' . ($p['current_page'] + 1) . '">›</a></li>';
    $html .= '</ul></nav>';
    return $html;
}

// --------------------------------------------------------
// 파일 크기 포맷
// --------------------------------------------------------
function formatFileSize(int $bytes): string {
    if ($bytes < 1024)        return $bytes . ' B';
    if ($bytes < 1048576)     return round($bytes / 1024, 1) . ' KB';
    if ($bytes < 1073741824)  return round($bytes / 1048576, 1) . ' MB';
    return round($bytes / 1073741824, 1) . ' GB';
}

// --------------------------------------------------------
// 이메일 마스킹 (개인정보 보호)
// --------------------------------------------------------
function maskEmail(string $email): string {
    [$local, $domain] = explode('@', $email);
    $maskedLocal = substr($local, 0, 2) . str_repeat('*', max(1, strlen($local) - 2));
    return $maskedLocal . '@' . $domain;
}

function maskUsername(string $username): string {
    $len = strlen($username);
    return substr($username, 0, 2) . str_repeat('*', max(1, $len - 2));
}

// --------------------------------------------------------
// 접근 로그
// --------------------------------------------------------
function logAccess(string $page): void {
    $logEntry = sprintf(
        "[%s] IP=%s USER=%s PAGE=%s\n",
        date('Y-m-d H:i:s'),
        Security::getClientIP(),
        $_SESSION['username'] ?? 'guest',
        $page
    );
    file_put_contents(LOG_ACCESS, $logEntry, FILE_APPEND | LOCK_EX);
}

// --------------------------------------------------------
// 상품 가격 포맷
// --------------------------------------------------------
function formatPrice(int $price): string {
    return number_format($price) . '원';
}

// --------------------------------------------------------
// XSS 방어용 출력
// --------------------------------------------------------
function e(string $str): string {
    return htmlspecialchars($str, ENT_QUOTES | ENT_HTML5, 'UTF-8');
}

// ============================================================
//  24시간 미입금 주문 자동 취소
//  - status='pending' + created_at < NOW()-24h 인 주문 취소
//  - 쿠폰 복원, 사용/적립 포인트 모두 되돌림
//  - 반환값: 취소된 주문 수
// ============================================================
function cancelExpiredOrders(): int {
    $pdo = db();

    // 24시간 초과 미입금 주문 조회
    $expired = $pdo->query(
        "SELECT id, user_id FROM orders
         WHERE status = 'pending'
           AND created_at < DATE_SUB(NOW(), INTERVAL 24 HOUR)"
    )->fetchAll();

    if (empty($expired)) return 0;

    $cancelled = 0;
    foreach ($expired as $row) {
        $oid = (int)$row['id'];
        $uid = (int)$row['user_id'];

        $pdo->beginTransaction();
        try {
            // ── 1. 주문을 'cancelled'로 변경 (pending인 경우만) ──
            $affected = $pdo->prepare(
                "UPDATE orders SET status = 'cancelled' WHERE id = ? AND status = 'pending'"
            );
            $affected->execute([$oid]);
            if ($affected->rowCount() === 0) {
                // 이미 다른 상태로 변경됐으면 skip
                $pdo->rollBack();
                continue;
            }

            // ── 2. 이 주문에 사용된 쿠폰 복원 ────────────────────
            // 쿠폰 used_qty 먼저 복원 (order_id로 조회 가능할 때)
            $pdo->prepare(
                "UPDATE coupons c
                 JOIN user_coupons uc ON uc.coupon_id = c.id
                 SET c.used_qty = GREATEST(0, c.used_qty - 1)
                 WHERE uc.order_id = ? AND uc.is_used = 1"
            )->execute([$oid]);

            // user_coupons 사용 취소
            $pdo->prepare(
                "UPDATE user_coupons
                 SET is_used = 0, used_at = NULL, order_id = NULL
                 WHERE order_id = ? AND is_used = 1"
            )->execute([$oid]);

            // ── 3. 포인트 복원 ────────────────────────────────────
            // 이 주문에 연결된 point_history 조회
            $pts = $pdo->prepare(
                "SELECT type, amount FROM point_history WHERE order_id = ?"
            );
            $pts->execute([$oid]);
            $pointRows = $pts->fetchAll();

            $restoreAmt = 0;  // 복원할 포인트 합계
            foreach ($pointRows as $pt) {
                if ($pt['type'] === 'use') {
                    // 사용했던 포인트 되돌림 (amount는 음수로 저장됨)
                    $restoreAmt += abs((int)$pt['amount']);
                } elseif ($pt['type'] === 'earn') {
                    // 적립했던 포인트 회수
                    $restoreAmt -= (int)$pt['amount'];
                }
            }

            if ($restoreAmt !== 0) {
                $pdo->prepare("UPDATE users SET points = GREATEST(0, points + ?) WHERE id = ?")
                    ->execute([$restoreAmt, $uid]);
            }

            // ── 4. 취소 관련 포인트 이력 기록 ────────────────────
            if (!empty($pointRows)) {
                $pdo->prepare(
                    "INSERT INTO point_history (user_id, amount, type, description, order_id)
                     VALUES (?, ?, 'admin', '24시간 미입금 주문 자동 취소 - 포인트 정산', ?)"
                )->execute([$uid, $restoreAmt, $oid]);
            }

            $pdo->commit();
            $cancelled++;

        } catch (Exception $e) {
            $pdo->rollBack();
            // 로그 기록 (선택)
            error_log("[auto_cancel] order #{$oid} 취소 실패: " . $e->getMessage());
        }
    }

    return $cancelled;
}
