<?php
include __DIR__ . "/config/session_secure.php";
include __DIR__ . "/config/db.php";

// Require login as regular user
if (!isset($_SESSION['user_id'])) {
    header("Location: /auth/login.php");
    exit;
}

$user = null;
$userId = $_SESSION['user_id'];

$stmt = $conn->prepare("SELECT id, username, role FROM users WHERE id = ? LIMIT 1");
if ($stmt) {
    $stmt->bind_param("i", $userId);
    if ($stmt->execute()) {
        $res = $stmt->get_result();
        $user = $res->fetch_assoc();
    }
    $stmt->close();
}

if (!$user) {
    session_destroy();
    header("Location: /auth/login.php");
    exit;
}

$role = $user['role'] ?? '';

// Also check roles from normalized user_roles table
$resRoles = $conn->prepare("SELECT r.name FROM user_roles ur JOIN roles r ON ur.role_id = r.id WHERE ur.user_id = ?");
if ($resRoles) {
    $resRoles->bind_param('i', $userId);
    $resRoles->execute();
    $rr = $resRoles->get_result();
    $roleNames = [];
    while ($row = $rr->fetch_assoc()) {
        $roleNames[] = $row['name'];
    }
    $resRoles->close();
} else {
    $roleNames = [];
}

// Grant access if role column or roleNames contains allowed roles
$allowed = ['study','instructor','admin','super'];
$hasAccess = in_array($role, $allowed, true) || count(array_intersect($roleNames, $allowed)) > 0;

if (!$hasAccess) {
    header("Location: /index.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="ko">
<head>
<meta charset="UTF-8">
<title>Lecture Server</title>
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<style>
*{margin:0;padding:0;box-sizing:border-box;font-family:'Inter',sans-serif}
body{
    min-height:100vh;
    background:radial-gradient(circle at top,#0f172a,#020617);
    color:#e5e7eb;
}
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
.user{
    color:#9ca3af;
}
.container{
    padding:60px;
    max-width:1200px;
    margin:auto;
}
.grid{
    display:grid;
    grid-template-columns:repeat(auto-fit,minmax(260px,1fr));
    gap:24px;
}
.card{
    background:#020617;
    border:1px solid #1f2933;
    border-radius:18px;
    padding:30px;
    transition:.3s;
}
.card:hover{
    transform:translateY(-6px);
    box-shadow:0 20px 50px rgba(0,0,0,.6);
}
.card h3{
    color:#60a5fa;
    margin-bottom:10px;
}
.card p{
    font-size:.9rem;
    color:#9ca3af;
    margin-bottom:15px;
}
.card a{
    display:inline-block;
    margin-top:10px;
    color:#8b5cf6;
    text-decoration:none;
    font-weight:600;
}
.footer{
    position:fixed;
    bottom:20px;
    width:100%;
    text-align:center;
    font-size:.8rem;
    color:#64748b;
}
</style>
</head>
<body>

<div class="header">
    <div class="logo">Hacking Study Lecture</div>
    <div class="user">
        권한: <?= htmlspecialchars($role) ?> |
        <a href="/mypage.php" style="color:#60a5fa">마이페이지</a> |
        <a href="/logout.php" style="color:#f87171">로그아웃</a>
    </div>
</div>

<div class="container">
    <h1 style="margin-bottom:30px;">강의 서버</h1>

    <div class="grid">
        <div class="card">
            <h3>Web Hacking 기초</h3>
            <p>SQL Injection, XSS, CSRF 기본 이론</p>
            <a href="study/webhacking/index.php">강의 입장</a>
        </div>

        <div class="card">
            <h3>System Hacking</h3>
            <p>BOF, Stack, Shellcode</p>
            <a href="#">강의 입장</a>
        </div>

        <div class="card">
            <h3>Reversing</h3>
            <p>IDA, Ghidra, Assembly 분석</p>
            <a href="#">강의 입장</a>
        </div>

        <div class="card">
            <h3>CTF 실습</h3>
            <p>실전 문제 풀이 세션</p>
            <a href="#">강의 입장</a>
        </div>
    </div>
</div>

<div class="footer">
    © 2026 Hacking Study | Lecture Server
</div>

</body>
</html>
