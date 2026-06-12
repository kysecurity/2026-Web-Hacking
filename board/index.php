<?php
// ============================================================
//  커뮤니티 게시판 목록
// ============================================================

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/security.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

Security::initSecureSession();
Security::setSecurityHeaders();

$pdo = db();

// 검색
$search     = trim($_GET['search'] ?? '');
$searchType = in_array($_GET['type'] ?? '', ['title', 'content', 'author']) ? ($_GET['type'] ?? 'title') : 'title';
$page       = max(1, intval($_GET['page'] ?? 1));

// SQL 인젝션 방어 - PDO 바인딩 사용
$where = "WHERE p.is_deleted = 0";
$params = [];

if ($search) {
    if (Security::checkSQLInjection($search)) {
        $search = '';
    } else {
        $safeSearch = '%' . $search . '%';
        if ($searchType === 'title')   { $where .= " AND p.title LIKE ?";    $params[] = $safeSearch; }
        if ($searchType === 'content') { $where .= " AND p.content LIKE ?";  $params[] = $safeSearch; }
        if ($searchType === 'author')  { $where .= " AND u.username LIKE ?"; $params[] = $safeSearch; }
    }
}

// 전체 개수
$countStmt = $pdo->prepare("SELECT COUNT(*) FROM posts p JOIN users u ON p.user_id = u.id $where");
$countStmt->execute($params);
$total = (int)$countStmt->fetchColumn();

// 페이지네이션
$pageInfo = getPagination($total, $page, POSTS_PER_PAGE, '/board/index.php?search=' . urlencode($search) . '&type=' . $searchType);

$stmt = $pdo->prepare(
    "SELECT p.id, p.title, p.views, p.created_at, p.has_file,
            u.username,
            (SELECT COUNT(*) FROM comments c WHERE c.post_id = p.id AND c.is_deleted = 0) AS comment_count
     FROM posts p
     JOIN users u ON p.user_id = u.id
     $where
     ORDER BY p.id DESC
     LIMIT ? OFFSET ?"
);
$stmt->execute(array_merge($params, [$pageInfo['per_page'], $pageInfo['offset']]));
$posts = $stmt->fetchAll();

$pageTitle = '커뮤니티 게시판';
include __DIR__ . '/../includes/header.php';
?>

<div class="container py-4">
    <!-- 헤더 -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h4 class="fw-bold mb-1"><i class="fas fa-comments text-success me-2"></i>커뮤니티 게시판</h4>
            <p class="text-muted small mb-0">밀키트 레시피, 후기, 식단 정보를 자유롭게 공유해보세요!</p>
        </div>
        <?php if (isLoggedIn()): ?>
        <a href="/board/write.php" class="btn btn-success">
            <i class="fas fa-pen me-1"></i>글쓰기
        </a>
        <?php endif; ?>
    </div>

    <!-- 검색 -->
    <div class="board-search-wrap mb-3">
        <form action="" method="GET" class="d-flex gap-2">
            <select name="type" class="form-select form-select-sm w-auto">
                <option value="title"   <?= $searchType === 'title'   ? 'selected' : '' ?>>제목</option>
                <option value="content" <?= $searchType === 'content' ? 'selected' : '' ?>>내용</option>
                <option value="author"  <?= $searchType === 'author'  ? 'selected' : '' ?>>작성자</option>
            </select>
            <div class="input-group input-group-sm" style="max-width:300px;">
                <input type="text" class="form-control" name="search" value="<?= e($search) ?>" placeholder="검색어 입력" maxlength="50">
                <button class="btn btn-outline-success" type="submit"><i class="fas fa-search"></i></button>
                <?php if ($search): ?>
                <a href="/board/index.php" class="btn btn-outline-secondary">초기화</a>
                <?php endif; ?>
            </div>
        </form>
        <small class="text-muted">총 <?= number_format($total) ?>개의 글</small>
    </div>

    <!-- 게시글 목록 -->
    <div class="board-list card shadow-sm">
        <table class="table table-hover mb-0">
            <thead class="table-light">
                <tr>
                    <th width="60" class="text-center">번호</th>
                    <th>제목</th>
                    <th width="100" class="text-center d-none d-md-table-cell">작성자</th>
                    <th width="110" class="text-center d-none d-md-table-cell">작성일</th>
                    <th width="60" class="text-center d-none d-sm-table-cell">조회</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($posts)): ?>
                <tr>
                    <td colspan="5" class="text-center py-5 text-muted">
                        <i class="fas fa-inbox fa-2x mb-2 d-block"></i>
                        <?= $search ? '검색 결과가 없습니다.' : '등록된 글이 없습니다.' ?>
                    </td>
                </tr>
                <?php else: ?>
                <?php foreach ($posts as $i => $post): ?>
                <tr>
                    <td class="text-center text-muted small">
                        <?= $total - $pageInfo['offset'] - $i ?>
                    </td>
                    <td>
                        <a href="/board/view.php?id=<?= $post['id'] ?>" class="board-title-link">
                            <?= e($post['title']) ?>
                            <?php if ($post['comment_count'] > 0): ?>
                            <span class="badge bg-success ms-1"><?= $post['comment_count'] ?></span>
                            <?php endif; ?>
                            <?php if ($post['has_file']): ?>
                            <i class="fas fa-paperclip text-muted ms-1" title="첨부파일 있음"></i>
                            <?php endif; ?>
                        </a>
                    </td>
                    <td class="text-center small d-none d-md-table-cell"><?= e($post['username']) ?></td>
                    <td class="text-center small d-none d-md-table-cell text-muted"><?= timeAgo($post['created_at']) ?></td>
                    <td class="text-center small d-none d-sm-table-cell text-muted"><?= number_format($post['views']) ?></td>
                </tr>
                <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <!-- 페이지네이션 -->
    <div class="mt-3">
        <?= renderPagination($pageInfo) ?>
    </div>

    <?php if (!isLoggedIn()): ?>
    <div class="text-center mt-3">
        <p class="text-muted small">
            <i class="fas fa-lock me-1"></i>
            글을 작성하려면 <a href="/auth/login.php" class="text-success">로그인</a>이 필요합니다.
        </p>
    </div>
    <?php endif; ?>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
