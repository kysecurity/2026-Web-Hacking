<?php
require_once __DIR__ . '/gate.php';
worst_gate_check();
session_name('worst_session');
session_start();
require_once __DIR__ . '/db.php';

if (!empty($_SESSION['worst_user'])) {
    header('Location: /worst/index.php'); exit;
}

// CSRF 토큰 생성 (세션 기반)
if (empty($_SESSION['worst_csrf'])) {
    $_SESSION['worst_csrf'] = bin2hex(random_bytes(32));
}
$csrf_token = $_SESSION['worst_csrf'];

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // CSRF 검증
    $post_csrf = $_POST['_csrf'] ?? '';
    if (!hash_equals($csrf_token, $post_csrf)) {
        $error = '보안 토큰이 유효하지 않습니다. 페이지를 새로고침해주세요.';
    } else {
        $username = trim($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';
        $pdo  = worst_db();
        $stmt = $pdo->prepare("SELECT id, username, password FROM worst_users WHERE username=? OR email=? LIMIT 1");
        $stmt->execute([$username, $username]);
        $user = $stmt->fetch();
        if ($user && password_verify($password, $user['password'])) {
            // 세션 고정 공격 방지: 로그인 성공 시 세션 ID 재생성
            session_regenerate_id(true);
            $_SESSION['worst_user']    = $user['username'];
            $_SESSION['worst_user_id'] = $user['id'];
            // CSRF 토큰 갱신
            $_SESSION['worst_csrf'] = bin2hex(random_bytes(32));
            header('Location: /worst/index.php'); exit;
        } else {
            // 타이밍 공격 방지: 계정 없어도 동일 시간 소요
            if (!$user) password_verify($password, '$2y$10$dummyhashfortimingattackprevention');
            $error = '아이디 또는 비밀번호가 올바르지 않습니다.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="ko">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>로그인 · WORST</title>
<link href="https://fonts.googleapis.com/css2?family=Noto+Sans+KR:wght@400;700;900&display=swap" rel="stylesheet">
<style>
*{margin:0;padding:0;box-sizing:border-box;}
body{background:#0a0a0a;color:#e0e0e0;font-family:'Noto Sans KR',sans-serif;min-height:100vh;display:flex;flex-direction:column;align-items:center;justify-content:center;}
.logo{font-size:2rem;font-weight:900;letter-spacing:6px;color:#fff;margin-bottom:40px;text-align:center;}
.logo span{color:#c8a96e;}
.box{background:#111;border:1px solid #1e1e1e;padding:48px 40px;width:100%;max-width:400px;}
h2{font-size:1.1rem;font-weight:700;color:#fff;margin-bottom:28px;letter-spacing:1px;}
label{display:block;font-size:0.75rem;color:#9898bc;letter-spacing:2px;text-transform:uppercase;margin-bottom:8px;}
input{width:100%;background:#0d0d0d;border:1px solid #222;color:#e0e0e0;padding:12px 16px;font-size:0.9rem;outline:none;margin-bottom:20px;font-family:inherit;}
input:focus{border-color:#c8a96e;}
.error{background:#1a0a0a;border:1px solid #3a1010;color:#e06060;padding:12px 16px;font-size:0.82rem;margin-bottom:20px;}
.btn{width:100%;background:#c8a96e;color:#0a0a0a;border:none;padding:14px;font-weight:700;font-size:0.9rem;letter-spacing:2px;text-transform:uppercase;cursor:pointer;font-family:inherit;transition:background .2s;}
.btn:hover{background:#dfc080;}
.links{margin-top:20px;text-align:center;font-size:0.82rem;color:#9898b8;}
.links a{color:#c8a96e;text-decoration:none;margin:0 10px;}
.links a:hover{color:#dfc080;}
</style>
</head>
<body>
<div class="logo">WORST<span>.</span></div>
<div class="box">
    <h2>로그인</h2>
    <?php if ($error): ?>
    <div class="error"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>
    <form method="POST">
        <input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrf_token) ?>">
        <label>아이디 / 이메일</label>
        <input type="text" name="username" required autofocus>
        <label>비밀번호</label>
        <input type="password" name="password" required>
        <button class="btn" type="submit">로그인</button>
    </form>
    <div class="links">
        <a href="/worst/register.php">회원가입</a>
        <span style="color:#8888aa;">|</span>
        <a href="/auth/login.php">미누 kit으로</a>
    </div>
</div>
</body>
</html>
