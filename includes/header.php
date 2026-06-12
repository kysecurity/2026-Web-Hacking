<?php
// ============================================================
//  공통 헤더
// ============================================================

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/security.php';
require_once __DIR__ . '/../includes/functions.php';

Security::initSecureSession();
Security::setSecurityHeaders();

$currentUser = getCurrentUser();
$flash = getFlashMessage();
$currentPage = basename($_SERVER['PHP_SELF'], '.php');
?>
<!DOCTYPE html>
<html lang="ko">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title><?= isset($pageTitle) ? e($pageTitle) . ' | ' : '' ?><?= SITE_NAME ?></title>
    <!-- Bootstrap 5 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Noto+Sans+KR:wght@300;400;500;700&display=swap" rel="stylesheet">
    <!-- 사이트 스타일 -->
    <link href="/assets/css/style.css" rel="stylesheet">
</head>
<body>

<!-- 상단 공지 바 -->
<div class="top-notice-bar">
    <div class="container">
        <span><i class="fas fa-truck me-1"></i> 5만원 이상 무료배송</span>
        <span class="ms-3"><i class="fas fa-shield-alt me-1"></i> 신선도 100% 보장</span>
        <span class="ms-3 d-none d-md-inline"><i class="fas fa-recycle me-1"></i> 친환경 포장재 사용</span>
    </div>
</div>

<!-- 메인 네비게이션 -->
<nav class="navbar navbar-expand-lg navbar-light bg-white shadow-sm sticky-top">
    <div class="container">
        <!-- 로고 -->
        <a class="navbar-brand logo-wrap" href="/">
            <img src="/assets/images/logo.png" alt="미누 kit 로고" class="logo-img">
        </a>

        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="mainNav">
            <ul class="navbar-nav me-auto mb-2 mb-lg-0">
                <li class="nav-item">
                    <a class="nav-link <?= $currentPage === 'index' ? 'active' : '' ?>" href="/">홈</a>
                </li>
                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle" href="#" data-bs-toggle="dropdown">밀키트</a>
                    <ul class="dropdown-menu">
                        <li><a class="dropdown-item" href="/shop/index.php">전체 상품</a></li>
                        <li><a class="dropdown-item" href="/shop/index.php?category=korean">한식 밀키트</a></li>
                        <li><a class="dropdown-item" href="/shop/index.php?category=western">양식 밀키트</a></li>
                        <li><a class="dropdown-item" href="/shop/index.php?category=chinese">중식 밀키트</a></li>
                        <li><a class="dropdown-item" href="/shop/index.php?category=japanese">일식 밀키트</a></li>
                        <li><hr class="dropdown-divider"></li>
                        <li><a class="dropdown-item" href="/shop/index.php?category=diet">다이어트 밀키트</a></li>
                    </ul>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= $currentPage === 'index' && strpos($_SERVER['REQUEST_URI'], '/board/') !== false ? 'active' : '' ?>" href="/board/index.php">커뮤니티</a>
                </li>
            </ul>

            <!-- 검색창 -->
            <form class="d-flex me-3 search-form" action="/shop/index.php" method="GET">
                <div class="input-group">
                    <input class="form-control search-input" type="search" name="q" placeholder="밀키트 검색..." maxlength="50" value="<?= isset($_GET['q']) ? e($_GET['q']) : '' ?>">
                    <button class="btn btn-outline-success" type="submit"><i class="fas fa-search"></i></button>
                </div>
            </form>

            <!-- 사용자 메뉴 -->
            <ul class="navbar-nav">
                <?php if ($currentUser): ?>
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" data-bs-toggle="dropdown">
                            <i class="fas fa-user-circle me-1"></i>
                            <?= e($currentUser['username']) ?>
                            <?php if (isAdmin()): ?>
                                <span class="badge bg-danger ms-1">관리자</span>
                            <?php endif; ?>
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <li><a class="dropdown-item" href="/mypage.php"><i class="fas fa-user me-2"></i>마이페이지</a></li>
                            <li><a class="dropdown-item" href="/mypage.php?tab=orders"><i class="fas fa-box me-2"></i>주문 내역</a></li>
                            <li><a class="dropdown-item" href="/wishlist.php"><i class="fas fa-heart me-2 text-danger"></i>찜 목록</a></li>
                            <?php if (isAdmin()): ?>
                                <li><hr class="dropdown-divider"></li>
                                <li><a class="dropdown-item text-danger" href="/admin/orders.php"><i class="fas fa-cog me-2"></i>관리자 페이지</a></li>
                            <?php endif; ?>
                            <li><hr class="dropdown-divider"></li>
                            <li>
                                <form action="/auth/logout.php" method="POST" class="d-inline">
                                    <?= Security::csrfField() ?>
                                    <button type="submit" class="dropdown-item"><i class="fas fa-sign-out-alt me-2"></i>로그아웃</button>
                                </form>
                            </li>
                        </ul>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link position-relative" href="/cart.php">
                            <i class="fas fa-shopping-cart"></i>
                            <?php $cartCount = array_sum($_SESSION['cart'] ?? []); ?>
                            <?php if ($cartCount > 0): ?>
                            <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger" style="font-size:0.65rem;">
                                <?= $cartCount ?>
                            </span>
                            <?php endif; ?>
                        </a>
                    </li>
                <?php else: ?>
                    <li class="nav-item">
                        <a class="nav-link" href="/auth/login.php"><i class="fas fa-sign-in-alt me-1"></i>로그인</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link btn btn-success text-white px-3 ms-2" href="/auth/register.php">회원가입</a>
                    </li>
                <?php endif; ?>
            </ul>
        </div>
    </div>
</nav>

<!-- 플래시 메시지 -->
<?php if ($flash['message']): ?>
<div class="container mt-3">
    <div class="alert alert-<?= $flash['type'] === 'error' ? 'danger' : ($flash['type'] === 'success' ? 'success' : 'info') ?> alert-dismissible fade show" role="alert">
        <i class="fas fa-<?= $flash['type'] === 'error' ? 'exclamation-triangle' : ($flash['type'] === 'success' ? 'check-circle' : 'info-circle') ?> me-2"></i>
        <?= e($flash['message']) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
</div>
<?php endif; ?>

<!-- 메인 컨텐츠 시작 -->
<main class="main-content">
