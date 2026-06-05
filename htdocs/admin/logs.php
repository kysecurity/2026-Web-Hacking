<?php
include __DIR__ . "/../config/session_secure.php";
include __DIR__ . "/../config/db.php";

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit;
}

$stmt = $conn->prepare("SELECT role FROM users WHERE id = ?");
$stmt->bind_param("i", $_SESSION['admin_id']);
$stmt->execute();
$res = $stmt->get_result();
$user = $res->fetch_assoc();
$stmt->close();

$role = $user['role'] ?? '';

if (!in_array($role, ['super', 'admin'])) {
    echo "<script>alert('접근 권한이 없습니다.');history.back();</script>";
    exit;
}

$file = __DIR__ . "/../logs/app.log";
$logs = [];

if (file_exists($file)) {
    $lines = array_reverse(file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES));

    foreach ($lines as $line) {

        $type = "INFO";
        $color = "#94a3b8";

        if (str_contains($line, "LOGIN FAIL")) {
            $type = "FAIL";
            $color = "#f87171";
        }

        if (str_contains($line, "LOGIN SUCCESS")) {
            $type = "SUCCESS";
            $color = "#34d399";
        }

        if (str_contains($line, "SQL")) {
            $type = "SQLI";
            $color = "#fbbf24";
        }

        if (str_contains($line, "CSRF")) {
            $type = "SECURITY";
            $color = "#60a5fa";
        }

        $logs[] = [
            'text' => $line,
            'type' => $type,
            'color' => $color
        ];
    }
}
?>
<!DOCTYPE html>
<html lang="ko">
<head>
<meta charset="UTF-8">
<title>System Logs</title>
<style>
body {
    margin:0;
    font-family:Inter,sans-serif;
    background:#0f172a;
    color:#e5e7eb;
}
.header {
    padding:20px;
    background:#020617;
    border-bottom:1px solid #1f2933;
    display:flex;
    justify-content:space-between;
}
.container {
    padding:40px;
}
.box {
    background:#020617;
    border:1px solid #1f2933;
    border-radius:16px;
    padding:20px;
    max-width:1000px;
    margin:auto;
}
.log {
    font-family: monospace;
    font-size:0.85rem;
    padding:10px;
    border-bottom:1px solid #1f2933;
    display:flex;
    justify-content:space-between;
    gap:20px;
}
.log:hover {
    background:#111827;
}
.badge {
    padding:3px 10px;
    border-radius:999px;
    font-size:11px;
    font-weight:700;
    white-space:nowrap;
}
.title {
    color:#60a5fa;
    font-weight:700;
    margin-bottom:20px;
}
.empty {
    color:#94a3b8;
}
</style>
</head>
<body>

<div class="header">
    <h2>System Log Viewer</h2>
    <div><?=htmlspecialchars($role)?></div>
</div>

<div class="container">
<div class="box">

<div class="title">최근 시스템 로그</div>

<?php if (empty($logs)): ?>
    <div class="empty">로그가 없습니다.</div>
<?php else: ?>
    <?php foreach ($logs as $log): ?>
        <div class="log">
            <div><?=htmlspecialchars($log['text'])?></div>
            <div class="badge" style="background:<?=$log['color']?>; color:black;">
                <?=$log['type']?>
            </div>
        </div>
    <?php endforeach; ?>
<?php endif; ?>

</div>
</div>

</body>
</html>