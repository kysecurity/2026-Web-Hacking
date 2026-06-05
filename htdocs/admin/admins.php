<?php
include __DIR__ . "/../config/session_secure.php";
include __DIR__ . "/../config/db.php";

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit;
}

$admin = null;
$resShow = $conn->query("SHOW TABLES LIKE 'admin'");
if ($resShow && $resShow->num_rows > 0) {
    $stmt = $conn->prepare("SELECT id, username, role FROM admin WHERE id = ?");
    if ($stmt) {
        $stmt->bind_param("i", $_SESSION['admin_id']);
        if ($stmt->execute()) {
            $res = $stmt->get_result();
            $admin = $res->fetch_assoc();
        }
        $stmt->close();
    }
}
if (!$admin) {
    $stmt = $conn->prepare("SELECT id, username, role FROM users WHERE id = ? LIMIT 1");
    $stmt->bind_param("i", $_SESSION['admin_id']);
    if ($stmt->execute()) {
        $res = $stmt->get_result();
        $admin = $res->fetch_assoc();
    }
    $stmt->close();
}

if (!$admin) {
    session_destroy();
    header("Location: login.php");
    exit;
}

$role = $admin['role'] ?? '';
if ($role !== 'super') {
    die('접근 권한이 없습니다. (SUPER 전용)');
}

// Fetch admin users (from users.role or user_roles)
$admins = [];
$q = "SELECT u.id, u.username, u.email, u.nickname, u.role, GROUP_CONCAT(r.name SEPARATOR ',') AS roles
      FROM users u
      LEFT JOIN user_roles ur ON u.id = ur.user_id
      LEFT JOIN roles r ON ur.role_id = r.id
      WHERE u.role = 'admin' OR r.name = 'admin'
      GROUP BY u.id
      ORDER BY u.id ASC";
$res = $conn->query($q);
while ($row = $res->fetch_assoc()) {
    $admins[] = $row;
}
?>
<!DOCTYPE html>
<html lang="ko">
<head>
    <meta charset="UTF-8">
    <title>관리자 목록</title>
    <style>
        body{font-family:Inter,Segoe UI,Arial;background:#071025;color:#e6eef8;padding:24px}
        table{width:100%;border-collapse:collapse}
        th,td{padding:10px;border:1px solid #1f2933;text-align:left}
        th{background:#020617;color:#60a5fa}
        a{color:#60a5fa;text-decoration:none}
    </style>
</head>
<body>
<h1>관리자 계정 목록 (SUPER)</h1>
<p>접속: <?=htmlspecialchars($admin['username'])?> (<?=htmlspecialchars($role)?>)</p>
<table>
    <tr><th>ID</th><th>아이디</th><th>이메일</th><th>닉네임</th><th>role</th><th>roles</th></tr>
    <?php foreach($admins as $a): ?>
    <tr>
        <td><?=htmlspecialchars($a['id'])?></td>
        <td><?=htmlspecialchars($a['username'])?></td>
        <td><?=htmlspecialchars($a['email'])?></td>
        <td><?=htmlspecialchars($a['nickname'])?></td>
        <td><?=htmlspecialchars($a['role'])?></td>
        <td><?=htmlspecialchars($a['roles'])?></td>
    </tr>
    <?php endforeach; ?>
</table>

</body>
</html>
