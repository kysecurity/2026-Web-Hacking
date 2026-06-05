<?php
include "../config/session_secure.php";
include "../config/db.php";

/* =========================
   관리자 인증
========================= */
if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit;
}

$admin = null;

// check for admin table existence first to avoid fatal errors
$resShow = $conn->query("SHOW TABLES LIKE 'admin'");
if ($resShow && $resShow->num_rows > 0) {
    $stmt = $conn->prepare("SELECT id, username, role FROM admin WHERE id=?");
    if ($stmt) {
        $stmt->bind_param("i", $_SESSION['admin_id']);
        $stmt->execute();
        $res = $stmt->get_result();
        $admin = $res->fetch_assoc();
        $stmt->close();
    }
}

// fallback to users table
if (!$admin) {
    $stmt = $conn->prepare("SELECT id, username, role FROM users WHERE id=? LIMIT 1");
    $stmt->bind_param("i", $_SESSION['admin_id']);
    $stmt->execute();
    $res = $stmt->get_result();
    $admin = $res->fetch_assoc();
    $stmt->close();
}

if (!$admin) {
    session_destroy();
    header("Location: login.php");
    exit;
}

if (($admin['role'] ?? '') !== 'super') {
    die("접근 권한이 없습니다. (SUPER 전용)");
}


/* =========================
   권한 수정
========================= */
if (($_POST['action'] ?? '') === 'role') {

    $uid = (int)$_POST['user_id'];
    $newRole = $_POST['role'];

    $allowed = ['super','admin','manager','teacher','study','user'];

    if (in_array($newRole, $allowed)) {
        $stmt = $conn->prepare("UPDATE users SET role=? WHERE id=?");
        $stmt->bind_param("si", $newRole, $uid);
        $stmt->execute();
    }
}


/* =========================
   레벨 수정
========================= */
if (($_POST['action'] ?? '') === 'level') {

    $uid = (int)$_POST['user_id'];
    $newLevel = (int)$_POST['level'];

    if ($newLevel >= 1 && $newLevel <= 100) {
        $stmt = $conn->prepare("UPDATE users SET level=? WHERE id=?");
        $stmt->bind_param("ii", $newLevel, $uid);
        $stmt->execute();
    }
}


/* =========================
   관심분야 수정 (정규화)
========================= */
if (($_POST['action'] ?? '') === 'field') {

    $uid = (int)$_POST['user_id'];
    $selected = $_POST['fields'] ?? [];

    // 기존 삭제
    $stmt = $conn->prepare("DELETE FROM user_fields WHERE user_id=?");
    $stmt->bind_param("i", $uid);
    $stmt->execute();

    if (!empty($selected)) {

        $placeholders = implode(',', array_fill(0, count($selected), '?'));
        $types = str_repeat('i', count($selected));

        $stmt = $conn->prepare("SELECT id FROM fields WHERE id IN ($placeholders)");
        $stmt->bind_param($types, ...$selected);
        $stmt->execute();
        $res = $stmt->get_result();

        while ($row = $res->fetch_assoc()) {

            $fieldId = $row['id'];

            $insert = $conn->prepare("
                INSERT INTO user_fields (user_id, field_id)
                VALUES (?, ?)
            ");
            $insert->bind_param("ii", $uid, $fieldId);
            $insert->execute();
        }
    }
}


/* =========================
   계정 삭제
========================= */
if (($_POST['action'] ?? '') === 'delete') {

    $uid = (int)$_POST['user_id'];

    if ($uid !== (int)$admin['id']) {
        $stmt = $conn->prepare("DELETE FROM users WHERE id=?");
        $stmt->bind_param("i", $uid);
        $stmt->execute();
    }
}


/* =========================
   유저 조회 (JOIN)
========================= */
$result = $conn->query("
    SELECT u.id, u.username, u.email, u.nickname,
           u.role, u.level, u.status, u.created_at,
           GROUP_CONCAT(f.name SEPARATOR ',') AS fields
    FROM users u
    LEFT JOIN user_fields uf ON u.id = uf.user_id
    LEFT JOIN fields f ON uf.field_id = f.id
    GROUP BY u.id
    ORDER BY u.id DESC
");

/* fields 목록 */
$fieldList = [];
$res = $conn->query("SELECT id, name FROM fields");
while ($row = $res->fetch_assoc()) {
    $fieldList[] = $row;
}
?>

<!DOCTYPE html>
<html lang="ko">
<head>
<meta charset="UTF-8">
<title>전체 사용자 관리</title>

<style>
body{margin:0;background:#0f172a;color:#e5e7eb;font-family:Inter}
h1{text-align:center;padding:30px;color:#60a5fa}
table{width:98%;margin:0 auto 50px;border-collapse:collapse;font-size:.9rem}
th,td{padding:10px;border:1px solid #1f2933;text-align:center}
th{background:#020617;color:#60a5fa}
tr:nth-child(even){background:#020617}
.badge{padding:4px 8px;border-radius:6px;font-size:.75rem;display:inline-block;margin:2px}
.super{background:#7c3aed}
.admin{background:#2563eb}
.manager{background:#059669}
.teacher{background:#0ea5e9}
.study{background:#f59e0b}
.user{background:#6b7280}
.level-badge{background:#f43f5e}
.pending{color:#f87171}
.active{color:#34d399}
select,input[type=number]{background:#020617;color:white;border:1px solid #1f2933;padding:4px;border-radius:6px}
button{padding:4px 8px;border:none;border-radius:6px;cursor:pointer;font-size:.8rem}
.btn-role{background:#60a5fa;color:black}
.btn-del{background:#f87171;color:black}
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
    background:linear-gradient(135deg,#60a5fa,#c084fc);
    -webkit-background-clip:text;
    -webkit-text-fill-color:transparent;
}
.logout{color:#f87171;text-decoration:none;}
.field-box{display:flex;flex-wrap:wrap;gap:4px;justify-content:center;}
.field-edit{display:flex;flex-wrap:wrap;gap:4px;justify-content:center;}
.field-edit label{font-size:.7rem;}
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

<h1>전체 사용자 관리 (SUPER)</h1>

<table>
<tr>
    <th>ID</th>
    <th>아이디</th>
    <th>이메일</th>
    <th>닉네임</th>
    <th>현재 권한</th>
    <th>레벨</th>
    <th>관심분야</th>
    <th>권한 변경</th>
    <th>레벨 변경</th>
    <th>관심분야 수정</th>
    <th>계정 삭제</th>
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
    <span class="badge <?= $u['role'] ?>">
        <?= strtoupper($u['role']) ?>
    </span>
</td>

<td>
    <span class="badge level-badge">
        Lv. <?= (int)$u['level'] ?>
    </span>
</td>

<td>
<div class="field-box">
<?php foreach ($userFields as $f): ?>
    <span class="badge study"><?= htmlspecialchars($f) ?></span>
<?php endforeach; ?>
</div>
</td>

<td>
<form method="post">
<input type="hidden" name="action" value="role">
<input type="hidden" name="user_id" value="<?= $u['id'] ?>">
<select name="role">
<?php
$roles = ['super','admin','manager','teacher','study','user'];
foreach($roles as $r){
$sel = $u['role']===$r ? 'selected' : '';
echo "<option value='$r' $sel>$r</option>";
}
?>
</select>
<button class="btn-role">변경</button>
</form>
</td>

<td>
<form method="post">
<input type="hidden" name="action" value="level">
<input type="hidden" name="user_id" value="<?= $u['id'] ?>">
<input type="number" name="level" value="<?= (int)$u['level'] ?>" min="1" max="100">
<button class="btn-role">변경</button>
</form>
</td>

<td>
<form method="post" class="field-edit">
<input type="hidden" name="action" value="field">
<input type="hidden" name="user_id" value="<?= $u['id'] ?>">

<?php foreach($fieldList as $field):
$checked = in_array($field['name'], $userFields) ? "checked" : "";
?>
<label>
<input type="checkbox" name="fields[]" value="<?= $field['id'] ?>" <?= $checked ?>>
<?= htmlspecialchars($field['name']) ?>
</label>
<?php endforeach; ?>

<button class="btn-role">저장</button>
</form>
</td>

<td>
<?php if ($u['id'] != $admin['id']): ?>
<form method="post" onsubmit="return confirm('정말 삭제하시겠습니까?');">
<input type="hidden" name="action" value="delete">
<input type="hidden" name="user_id" value="<?= $u['id'] ?>">
<button class="btn-del">삭제</button>
</form>
<?php else: ?>
-
<?php endif; ?>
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
