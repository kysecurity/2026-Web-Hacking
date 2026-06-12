<?php
$pageTitle = '접근 거부';
include __DIR__ . '/header.php';
?>
<div class="container py-5 text-center">
    <div class="error-page">
        <div class="error-code">403</div>
        <h2>접근이 거부되었습니다</h2>
        <p class="text-muted">이 페이지에 접근할 권한이 없습니다.</p>
        <a href="/" class="btn btn-success mt-3">홈으로 돌아가기</a>
    </div>
</div>
<?php include __DIR__ . '/footer.php'; ?>
