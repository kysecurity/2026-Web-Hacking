<?php
include __DIR__ . "/../config/auth.php";

if (!hasRole('web') && !hasRole('admin')) {
    header("Location: /index.php");
    exit;
}

$user_id = $_SESSION['user_id'];
$stmt = $conn->prepare("SELECT username FROM users WHERE id = ? LIMIT 1");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$res = $stmt->get_result();
$user = $res->fetch_assoc();
?>

<!DOCTYPE html>
<html lang="ko">
<head>
    <meta charset="UTF-8">
    <title>CTF 훈련 | Hacking Study</title>
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <style>
        body{font-family:'Segoe UI',sans-serif;background:#0d1117;color:#e6edf3;padding:40px}
        .card{background:#161b22;border:1px solid #30363d;padding:24px;border-radius:10px}
        a{color:#58a6ff;text-decoration:none}
    </style>
</head>
<body>
    <div class="card">
        <h1>CTF 훈련</h1>
        <p>준비 중입니다. 곧 콘텐츠가 추가됩니다.</p>
        <p>접속한 사용자: <?=htmlspecialchars($user['username'] ?? 'Guest')?> </p>
        <p><a href="/dashboard.php">대시보드로 돌아가기</a></p>
    </div>
</body>
</html>
