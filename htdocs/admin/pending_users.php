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
            $r = $stmt->get_result();
            $admin = $r->fetch_assoc();
        }
        $stmt->close();
    }
}
if (!$admin) {
    $stmt = $conn->prepare("SELECT id, username, role FROM users WHERE id = ? LIMIT 1");
    $stmt->bind_param("i", $_SESSION['admin_id']);
    if ($stmt->execute()) {
        $r = $stmt->get_result();
        $admin = $r->fetch_assoc();
    }
    $stmt->close();
}

if (!$admin) {
    session_destroy();
    header("Location: login.php");
    exit;
}

$role = $admin['role'] ?? '';
if ($role !== 'admin' && $role !== 'super') {
    header("Location: /index.php");
    exit;
}

// Handle approve/reject actions
if (isset($_GET['approve'])) {
    $uid = (int)$_GET['approve'];
    $stmt = $conn->prepare("UPDATE users SET status='active' WHERE id = ? AND status = 'pending'");
    $stmt->bind_param('i', $uid);
    $stmt->execute();
    $stmt->close();
    header('Location: pending_users.php');
    exit;
}

if (isset($_GET['reject'])) {
    $uid = (int)$_GET['reject'];
    $stmt = $conn->prepare("UPDATE users SET status='rejected' WHERE id = ? AND status = 'pending'");
    $stmt->bind_param('i', $uid);
    $stmt->execute();
    $stmt->close();
    header('Location: pending_users.php');
    exit;
}

// Fetch pending users
$res = $conn->query("SELECT id, username, email, nickname, level FROM users WHERE status = 'pending' ORDER BY id ASC");
?>
<!DOCTYPE html>
<html lang="ko">
<head>
<meta charset="UTF-8">
<title>회원 승인</title>
<style>
body{background:#020617;color:#e5e7eb;font-family:Inter;padding:40px}
table{width:100%;border-collapse:collapse}
th,td{padding:12px;border-bottom:1px solid #1f2933}
a{color:#60a5fa;text-decoration:none;margin-right:10px}
.btn-ok{color:#22c55e}
.btn-no{color:#ef4444}
</style>
</head>
<body>

<h1>회원가입 승인 대기</h1>

<table>
<tr>
<th>ID</th><th>아이디</th><th>이메일</th><th>닉네임</th><th>레벨</th><th>처리</th>
</tr>
<?php while($u = $res->fetch_assoc()): ?>
<tr>
<td><?=$u['id']?></td>
<td><?=$u['username']?></td>
<td><?=$u['email']?></td>
<td><?=$u['nickname']?></td>
<td><?=$u['level']?></td>
<td>
<a class="btn-ok" href="?approve=<?=$u['id']?>">승인</a>
<a class="btn-no" href="?reject=<?=$u['id']?>">거절</a>
</td>
</tr>
<?php endwhile ?>
</table>

</body>
</html>
