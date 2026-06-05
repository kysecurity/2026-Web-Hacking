<?php
include "config/auth.php";
include "config/db.php";

$errors = [];
$success = "";

if (empty($_SESSION['token'])) {
    $_SESSION['token'] = bin2hex(random_bytes(32));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['token']) || $_POST['token'] !== $_SESSION['token']) {
        $errors[] = "잘못된 요청입니다.";
    } else {
        $current = $_POST['current'] ?? '';
        $new     = $_POST['new'] ?? '';
        $confirm = $_POST['confirm'] ?? '';

        if ($current === '' || $new === '' || $confirm === '') {
            $errors[] = "모든 항목을 입력해주세요.";
        }
        if ($new !== $confirm) {
            $errors[] = "새 비밀번호가 일치하지 않습니다.";
        }
        if (strlen($new) < 6) {
            $errors[] = "비밀번호는 6자 이상이어야 합니다.";
        }

        if (empty($errors)) {
            $stmt = $conn->prepare("SELECT password FROM users WHERE id = ?");
            $stmt->bind_param("i", $_SESSION['user_id']);
            $stmt->execute();
            $result = $stmt->get_result();
            $dbUser = $result->fetch_assoc();
            $stmt->close();

            if (!$dbUser || !password_verify($current, $dbUser['password'])) {
                $errors[] = "현재 비밀번호가 올바르지 않습니다.";
            } else {
                $newHash = password_hash($new, PASSWORD_DEFAULT);
                $stmt = $conn->prepare("UPDATE users SET password = ? WHERE id = ?");
                $stmt->bind_param("si", $newHash, $_SESSION['user_id']);
                $stmt->execute();
                $stmt->close();
                $success = "비밀번호가 성공적으로 변경되었습니다.";
            }
        }
    }
}

$stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
$stmt->bind_param("i", $_SESSION['user_id']);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
$stmt->close();

$allFields = [];
$res = $conn->query("SELECT name FROM fields");
while ($row = $res->fetch_assoc()) { $allFields[] = $row['name']; }

$userFields = [];
$stmt = $conn->prepare("
    SELECT f.name FROM user_fields uf
    JOIN fields f ON uf.field_id = f.id
    WHERE uf.user_id = ?
");
$stmt->bind_param("i", $_SESSION['user_id']);
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) { $userFields[] = $row['name']; }
$stmt->close();

function e($str){ return htmlspecialchars($str, ENT_QUOTES, 'UTF-8'); }
?>
<!DOCTYPE html>
<html lang="ko">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>마이페이지</title>
<style>
@import url('https://cdn.jsdelivr.net/gh/orioncactus/pretendard@v1.3.8/dist/web/static/pretendard.css');

:root {
    --bg: #020617;
    --card: #0f172a;
    --input: #1e293b;
    --primary: #6366f1;
    --primary-hover: #4f46e5;
    --text-main: #f8fafc;
    --text-dim: #94a3b8;
    --error: #fb7185;
    --success: #34d399;
}

body {
    margin: 0;
    background-color: var(--bg);
    color: var(--text-main);
    font-family: 'Pretendard', sans-serif;
    display: flex;
    justify-content: center;
    padding: 40px 20px;
}

.box {
    width: 100%;
    max-width: 500px;
}

h1 {
    font-size: 1.8rem;
    font-weight: 800;
    margin-bottom: 30px;
    background: linear-gradient(to right, #60a5fa, #a78bfa);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
}

.section {
    background: var(--card);
    padding: 24px;
    border-radius: 20px;
    border: 1px solid rgba(255, 255, 255, 0.05);
    margin-bottom: 24px;
}

.row {
    display: flex;
    justify-content: space-between;
    padding: 12px 0;
    border-bottom: 1px solid rgba(255, 255, 255, 0.05);
}

.row:last-child { border-bottom: none; }

.label { color: var(--text-dim); font-size: 0.9rem; }
.value { font-weight: 600; }

.field-box { display: flex; flex-wrap: wrap; gap: 6px; margin-top: 8px; }

.badge {
    padding: 5px 12px;
    border-radius: 8px;
    font-size: 0.75rem;
}

.active { background: rgba(99,102,241,.2); color:#818cf8; }
.inactive { background:#1e293b; color:#475569; }

.role-badge {
    background: linear-gradient(135deg,#6366f1,#8b5cf6);
    color:#fff;
    padding:6px 14px;
    border-radius:10px;
    font-size:.8rem;
    font-weight:700;
}

input {
    width: 100%;
    padding: 14px;
    margin-bottom: 12px;
    border-radius: 12px;
    border: 1px solid #1e293b;
    background: var(--bg);
    color: #fff;
}

button {
    width: 100%;
    padding: 15px;
    border-radius: 12px;
    background: var(--primary);
    border: none;
    color: white;
    font-weight: 700;
    cursor: pointer;
}

.error { color: var(--error); font-size:.85rem; }
.success { color: var(--success); text-align:center; margin-bottom:10px; }

.level-tag { color: var(--primary); font-weight: 800; }
</style>
</head>
<body>

<div class="box">
<h1>My Page</h1>

<div class="section">
<div class="row"><div class="label">아이디</div><div class="value"><?=e($user['username'])?></div></div>
<div class="row"><div class="label">이메일</div><div class="value"><?=e($user['email'])?></div></div>
<div class="row"><div class="label">닉네임</div><div class="value"><?=e($user['nickname'])?></div></div>
<div class="row"><div class="label">권한</div><div class="value"><span class="role-badge"><?=e(strtoupper($user['role']))?></span></div></div>

<div class="row" style="display:block; border:none;">
<div class="label">관심분야</div>
<div class="field-box">
<?php foreach($allFields as $f): ?>
<?php $active = in_array($f, $userFields); ?>
<span class="badge <?= $active ? 'active' : 'inactive' ?>"><?= e($f) ?></span>
<?php endforeach; ?>
</div>
</div>
</div>

<div class="section" style="display:flex; justify-content:space-between;">
<div class="label">현재 보안 레벨</div>
<div class="level-tag">Lv. <?=e($user['level'])?></div>
</div>

<div class="section">
<h3>비밀번호 변경</h3>

<?php foreach($errors as $err): ?>
<div class="error"><?=e($err)?></div>
<?php endforeach ?>

<?php if($success): ?>
<div class="success"><?=e($success)?></div>
<?php endif ?>

<form method="post">
<input type="hidden" name="token" value="<?= $_SESSION['token'] ?>">
<input type="password" name="current" placeholder="현재 비밀번호">
<input type="password" name="new" placeholder="새 비밀번호">
<input type="password" name="confirm" placeholder="새 비밀번호 확인">
<button type="submit">비밀번호 업데이트</button>
</form>

</div>
</div>

</body>
</html>