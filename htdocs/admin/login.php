<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);

include __DIR__ . "/../config/session_secure.php";
include __DIR__ . "/../config/db.php";

$errors = [];

if (!isset($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['csrf'], $_POST['csrf'] ?? '')) {
        die('잘못된 요청입니다.');
    }

    $id = trim($_POST['id'] ?? '');
    $pw = $_POST['pw'] ?? '';

    if ($id === '' || $pw === '') {
        $errors['login'] = '아이디와 비밀번호를 입력해주세요.';
    } else {
        $stmt = $conn->prepare(
            "SELECT u.id, u.username, u.password
             FROM users u
             JOIN user_roles ur ON u.id = ur.user_id
             JOIN roles r ON ur.role_id = r.id
             WHERE u.username = ? AND r.name = 'admin' LIMIT 1"
        );
        $stmt->bind_param('s', $id);
        if (!$stmt->execute()) {
            die('DB 오류: ' . $stmt->error);
        }
        $res = $stmt->get_result();
        if ($row = $res->fetch_assoc()) {
            if (password_verify($pw, $row['password'])) {
                session_regenerate_id(true);
                $_SESSION['admin_id'] = $row['id'];
                $_SESSION['role'] = 'admin';
                header('Location: index.php');
                exit;
            }

            $errors['login'] = '비밀번호가 올바르지 않습니다.';
        } else {
            $errors['login'] = '아이디가 존재하지 않거나 권한이 없습니다.';
        }
        $stmt->close();
    }
}
?>
<!DOCTYPE html>
<html lang="ko">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>관리자 로그인</title>
<style>
:root{--bg:#071025;--card:#07122b;--muted:#93a3b8;--accent1:#6ea8ff;--accent2:#b388ff}
*{box-sizing:border-box}
html,body{height:100%}
body{margin:0;background:linear-gradient(180deg,var(--bg),#020617);font-family:Inter,Segoe UI,Roboto,Helvetica,Arial,sans-serif;color:#e6eef8;display:flex;align-items:center;justify-content:center}
.wrap{width:100%;max-width:920px;padding:40px}
.grid{display:grid;grid-template-columns:1fr 420px;gap:32px;align-items:center}
.hero{padding:40px;border-radius:18px;background:linear-gradient(180deg,rgba(255,255,255,0.02),rgba(255,255,255,0.01));border:1px solid rgba(255,255,255,0.03)}
.hero h1{margin:0 0 12px;font-size:28px;letter-spacing:-0.4px;color:var(--accent1)}
.hero p{margin:0;color:var(--muted);line-height:1.5}
.card{background:var(--card);padding:28px;border-radius:16px;border:1px solid rgba(255,255,255,0.03);box-shadow:0 10px 30px rgba(2,6,23,0.6)}
.brand{display:flex;align-items:center;gap:12px;margin-bottom:18px}
.logo{width:46px;height:46px;border-radius:10px;background:linear-gradient(135deg,var(--accent1),var(--accent2));display:flex;align-items:center;justify-content:center;font-weight:800;color:#021025}
.title{font-size:18px;color:#dfefff}
.form-group{margin-bottom:12px}
input[type="text"],input[type="password"]{width:100%;padding:12px 14px;border-radius:10px;border:1px solid rgba(255,255,255,0.04);background:rgba(0,0,0,0.25);color:#eaf2ff}
.btn{width:100%;padding:12px;border-radius:10px;border:none;background:linear-gradient(90deg,var(--accent1),var(--accent2));color:#021025;font-weight:700;cursor:pointer;margin-top:8px}
.hint{font-size:13px;color:var(--muted);text-align:center;margin-top:12px}
.error{background:rgba(248,113,113,0.08);color:#ffb4b4;padding:10px;border-radius:8px;margin-bottom:12px;border:1px solid rgba(248,113,113,0.12)}
@media (max-width:880px){.grid{grid-template-columns:1fr;}.wrap{padding:20px}}
</style>
</head>
<body>
<div class="wrap">
<div class="grid">
    <div class="hero">
        <h1>Hacking Study 관리자</h1>
        <p>관리자 계정으로 로그인하여 사이트 관리를 진행하세요. 안전한 비밀번호 사용을 권장합니다.</p>
    </div>
    <div class="card">
        <div class="brand">
            <div class="logo">HS</div>
            <div>
                <div class="title">관리자 로그인</div>
                <div style="font-size:12px;color:var(--muted)">계정으로 접속하세요</div>
            </div>
        </div>
        <?php if (isset($errors['login'])): ?>
            <div class="error"><?=htmlspecialchars($errors['login'])?></div>
        <?php endif ?>
        <form method="post">
            <input type="hidden" name="csrf" value="<?=htmlspecialchars($_SESSION['csrf'])?>">
            <div class="form-group"><input name="id" type="text" placeholder="관리자 ID" value="<?=htmlspecialchars($_POST['id'] ?? '')?>"></div>
            <div class="form-group"><input name="pw" type="password" placeholder="비밀번호"></div>
            <button class="btn">로그인</button>
            <div class="hint">비밀번호를 잊으셨나요? 관리자에게 문의하세요.</div>
        </form>
    </div>
</div>
 </div>
</body>
</html>
