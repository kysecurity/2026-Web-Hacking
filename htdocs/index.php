<?php
include "config/session_secure.php";
include "config/db.php";

$loggedIn = isset($_SESSION['user_id']);
?>
<!DOCTYPE html>
<html lang="ko">
<head>
<meta charset="UTF-8">
<title>Hacking Study</title>
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<style>
*{box-sizing:border-box}
body{
    margin:0;
    min-height:100vh;
    font-family:'Inter',sans-serif;
    background:#0f172a;
    color:#e5e7eb;
    display:flex;
    flex-direction:column;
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
    font-size:1.6rem;
    font-weight:800;
    background:linear-gradient(135deg,#60a5fa,#c084fc);
    -webkit-background-clip:text;
    -webkit-text-fill-color:transparent;
}
.nav a{
    margin-left:20px;
    color:#9ca3af;
    text-decoration:none;
    font-weight:500;
}
.nav a:hover{color:#60a5fa}
.hero{
    padding:80px 40px;
    text-align:center;
}
.hero h1{
    font-size:3rem;
    margin-bottom:20px;
}
.hero p{
    color:#9ca3af;
    margin-bottom:40px;
}
.btn{
    padding:14px 36px;
    border-radius:12px;
    background:linear-gradient(135deg,#6366f1,#8b5cf6,#ec4899);
    color:white;
    text-decoration:none;
    font-weight:600;
    box-shadow:0 10px 30px rgba(99,102,241,.4);
}
.btn:hover{opacity:.9}
.sections{
    display:grid;
    grid-template-columns:repeat(auto-fit,minmax(260px,1fr));
    gap:24px;
    padding:40px;
}
.card{
    background:#020617;
    border:1px solid #1f2933;
    border-radius:18px;
    padding:30px;
    transition:.3s;
}
.card:hover{
    transform:translateY(-8px);
    box-shadow:0 20px 60px rgba(0,0,0,.6);
    border-color:#60a5fa;
}
.card h3{
    color:#60a5fa;
    margin-bottom:10px;
}
.card p{
    color:#9ca3af;
    font-size:.9rem;
}
footer{
    margin-top:auto;
    text-align:center;
    padding:20px;
    color:#6b7280;
    border-top:1px solid #1f2933;
    background:#020617;
}
</style>
</head>
<body>

<div class="header">
    <div class="logo">Hacking Study</div>
    <div class="nav">
        <a href="/">홈</a>
        <a href="/lecture.php">강의</a>
        <a href="/board/index.php">게시판</a>

        <?php if ($loggedIn): ?>
            <a href="/mypage.php">마이페이지</a>
            <a href="/logout.php">로그아웃</a>
        <?php else: ?>
            <a href="/auth/login.php">로그인</a>
            <a href="/auth/register.php">회원가입</a>
        <?php endif; ?>
    </div>
</div>

<div class="hero">
    <h1>윤리적 해킹 스터디 플랫폼</h1>
    <p>실무 기반 보안 학습 · CTF · 리버싱 · 악성코드 분석</p>
    <?php if ($loggedIn): ?>
        <a href="/lecture.php" class="btn">학습 계속하기</a>
    <?php else: ?>
        <a href="/auth/login.php" class="btn">지금 시작하기</a>
    <?php endif; ?>
</div>

<div class="sections">
    <div class="card">
        <h3>Web Hacking</h3>
        <p>SQL Injection, XSS, CSRF, File Upload</p>
    </div>
    <div class="card">
        <h3>System Hacking</h3>
        <p>BOF, ROP, Privilege Escalation</p>
    </div>
    <div class="card">
        <h3>Reversing</h3>
        <p>IDA, Ghidra, Assembly, Crackme</p>
    </div>
    <div class="card">
        <h3>Malware Analysis</h3>
        <p>Static / Dynamic / Memory / Automation</p>
    </div>
    <div class="card">
        <h3>CTF Practice</h3>
        <p>실전 문제 기반 실력 검증</p>
    </div>
    <div class="card">
        <h3>Study Community</h3>
        <p>디스코드 기반 스터디 & 질의응답</p>
    </div>
</div>

<footer>
    © 2026 Hacking Study | For Educational Purposes Only
</footer>

</body>
</html>