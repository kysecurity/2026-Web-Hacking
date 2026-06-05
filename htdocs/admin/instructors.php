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
if ($role !== 'super') {
    die('접근 권한이 없습니다. (SUPER 전용)');
}

// Fetch instructors (from users.role or user_roles)
$query = "SELECT u.id, u.username, u.email, u.nickname, u.role, u.level, u.status, u.created_at,
                 GROUP_CONCAT(DISTINCT f.name SEPARATOR ',') AS fields
          FROM users u
          LEFT JOIN user_fields uf ON u.id = uf.user_id
          LEFT JOIN fields f ON uf.field_id = f.id
          LEFT JOIN user_roles ur ON u.id = ur.user_id
          LEFT JOIN roles r ON ur.role_id = r.id
          WHERE u.role IN ('teacher','instructor') OR r.name IN ('teacher','instructor')
          GROUP BY u.id
          ORDER BY u.id DESC";
$result = $conn->query($query);
?>

<!DOCTYPE html>
<html lang="ko">
<head>
<meta charset="UTF-8">
<title>강사 계정 관리</title>

<style>
body{margin:0;background:#0f172a;color:#e5e7eb;font-family:Inter}
h1{text-align:center;padding:30px;color:#0ea5e9}
table{width:95%;margin:0 auto 50px;border-collapse:collapse;font-size:.9rem}
th,td{padding:10px;border:1px solid #1f2933;text-align:center}
th{background:#020617;color:#0ea5e9}
tr:nth-child(even){background:#020617}

.badge{
    padding:4px 8px;
    border-radius:6px;
    font-size:.75rem;
    display:inline-block;
    margin:2px;
}
.teacher{background:#0ea5e9}
.level-badge{background:#f43f5e}
.active{color:#34d399}
.pending{color:#f87171}

.header{
    padding:20px 40px;
    background:#020617;
    border-bottom:1px solid #1f2933;
    display:flex;
    justify-content:space-between;
    align-items:center;
}
.logo{
    font-size:1.4rem;
    font-weight:700;
    background:linear-gradient(135deg,#0ea5e9,#60a5fa);
    -webkit-background-clip:text;
    -webkit-text-fill-color:transparent;
}
.logout{color:#f87171;text-decoration:none;}
.field-box{display:flex;flex-wrap:wrap;gap:4px;justify-content:center;}
</style>
</head>
<body>

<div class="header">
    <div class="logo">Hacking Study Admin</div>
    <div>
        <?=htmlspecialchars($admin['username'])?> (SUPER)
        <a class="logout" href="logout.php">Logout</a>
    </div>
</div>

<h1>강사 계정 관리 (SUPER 전용)</h1>

<table>
<tr>
    <th>ID</th>
    <th>아이디</th>
    <th>이메일</th>
    <th>닉네임</th>
    <th>권한</th>
    <th>레벨</th>
    <th>관심분야</th>
    <th>상태</th>
    <th>가입일</th>
</tr>

<?php while($u = $result->fetch_assoc()): ?>
<?php $userFields = $u['fields'] ? explode(',', $u['fields']) : []; ?>
<tr>

<td><?= $u['id'] ?></td>
<td><?= htmlspecialchars($u['username']) ?></td>
<td><?= htmlspecialchars($u['email']) ?></td>
<td><?= htmlspecialchars($u['nickname']) ?></td>

<td>
    <span class="badge teacher">TEACHER</span>
</td>

<td>
    <span class="badge level-badge">
        Lv. <?= (int)$u['level'] ?>
    </span>
</td>

<td>
<div class="field-box">
<?php foreach ($userFields as $f): ?>
    <span class="badge teacher"><?= htmlspecialchars($f) ?></span>
<?php endforeach; ?>
</div>
</td>

<td class="<?= $u['status'] ?>">
<?= $u['status'] ?>
</td>

<td><?= $u['created_at'] ?></td>

</tr>
<?php endwhile; ?>

</table>

</body>
</html>
