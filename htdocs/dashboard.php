<?php
include "config/auth.php";

if (!hasRole('web') && !hasRole('admin')) {
    header("Location: /index.php");
    exit;
}
?>

<!DOCTYPE html>
<html lang="ko">
<head>
<meta charset="UTF-8">
<title>Dashboard | Hacking Study</title>
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<style>
*{margin:0;padding:0;box-sizing:border-box;font-family:'Segoe UI',sans-serif}
body{background:#0d1117;color:#e6edf3;min-height:100vh}
.header{background:#161b22;padding:20px 40px;border-bottom:1px solid #30363d;display:flex;justify-content:space-between;align-items:center}
.header h1{color:#58a6ff;font-size:1.4rem}
.header a{color:#f87171;text-decoration:none}

.container{padding:40px}
.welcome{font-size:1.5rem;margin-bottom:20px}
.grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(240px,1fr));gap:20px}

.card{
background:#161b22;
border:1px solid #30363d;
border-radius:12px;
padding:25px;
transition:.3s;
}
.card:hover{
transform:translateY(-5px);
box-shadow:0 20px 50px rgba(0,0,0,.6);
}
.card h3{color:#58a6ff;margin-bottom:10px}
.card p{color:#8b949e;font-size:.9rem}
.card a{display:inline-block;margin-top:10px;color:#58a6ff;text-decoration:none}

footer{
text-align:center;
padding:20px;
color:#8b949e;
border-top:1px solid #30363d;
margin-top:60px;
}
</style>
</head>
<body>

<div class="header">
    <h1>Hacking Study Dashboard</h1>
    <div>
        <?=htmlspecialchars($user['username'])?> (study)
        <a href="/logout.php">Logout</a>
    </div>
</div>

<div class="container">
    <div class="welcome">
        환영합니다, <?=htmlspecialchars($user['username'])?> 님 👋  
        스터디 전용 학습 공간입니다.
    </div>

    <div class="grid">
        <div class="card">
            <h3>웹 해킹</h3>
            <p>SQLi, XSS, CSRF 실습 문제</p>
            <a href="/study/webhacking/index.php">바로가기 →</a>
        </div>

        <div class="card">
            <h3>시스템 해킹</h3>
            <p>BOF, ROP, 쉘코드</p>
            <a href="/study/system.php">바로가기 →</a>
        </div>

        <div class="card">
            <h3>리버싱</h3>
            <p>Crackme, 어셈블리 분석</p>
            <a href="/study/rev.php">바로가기 →</a>
        </div>

        <div class="card">
            <h3>CTF 훈련</h3>
            <p>실전 문제 기반 트레이닝</p>
            <a href="/study/ctf.php">바로가기 →</a>
        </div>

        <div class="card">
            <h3>내 정보</h3>
            <p>비밀번호 변경, 프로필 수정</p>
            <a href="/mypage.php">바로가기 →</a>
        </div>
    </div>
</div>

<footer>
© 2026 Hacking Study | For Educational Purposes Only
</footer>

</body>
</html>
