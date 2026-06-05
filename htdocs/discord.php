<?php
include "config/auth.php";

if (!hasRole('study') && !hasRole('admin')) {
    header("Location: /index.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="ko">
<head>
<meta charset="UTF-8">
<title>Hacking Study Discord</title>
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<style>
*{margin:0;padding:0;box-sizing:border-box;font-family:'Inter',sans-serif}
body{
    min-height:100vh;
    background:radial-gradient(circle at top,#0f172a,#020617);
    color:#e5e7eb;
    display:flex;
    justify-content:center;
    align-items:center;
}
.wrap{
    max-width:900px;
    width:90%;
    background:#020617;
    border:1px solid #1f2933;
    border-radius:24px;
    padding:60px;
    display:grid;
    grid-template-columns:1fr 1fr;
    gap:40px;
}
.left h1{
    font-size:2.4rem;
    background:linear-gradient(135deg,#60a5fa,#c084fc,#ec4899);
    -webkit-background-clip:text;
    -webkit-text-fill-color:transparent;
}
.left p{
    margin:20px 0;
    color:#9ca3af;
    line-height:1.6;
}
.badges{
    display:flex;
    gap:10px;
    flex-wrap:wrap;
}
.badge{
    background:#0f172a;
    border:1px solid #1f2933;
    padding:8px 14px;
    border-radius:999px;
    font-size:.85rem;
}
.join{
    display:inline-block;
    margin-top:30px;
    padding:14px 28px;
    background:linear-gradient(135deg,#5865F2,#8b5cf6);
    color:white;
    text-decoration:none;
    border-radius:12px;
    font-weight:700;
    box-shadow:0 10px 30px rgba(88,101,242,.4);
}
.join:hover{opacity:.9}
.right{
    display:flex;
    justify-content:center;
    align-items:center;
}
.discord-box{
    width:100%;
    background:#0f172a;
    border:1px solid #1f2933;
    border-radius:18px;
    padding:30px;
}
.discord-box h3{
    color:#60a5fa;
    margin-bottom:15px;
}
.discord-box ul{
    list-style:none;
}
.discord-box li{
    padding:10px 0;
    border-bottom:1px solid #1f2933;
    color:#cbd5f5;
}
.discord-box li:last-child{border:none}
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

<div class="wrap">
    <div class="left">
        <h1>Hacking Study Discord</h1>
        <p>
            윤리적 해킹 스터디를 위한 공식 디스코드 서버입니다.<br>
            초보자부터 실무자까지 함께 학습하고 문제를 풀며 성장하세요.
        </p>

        <div class="badges">
            <div class="badge">Web Hacking</div>
            <div class="badge">System</div>
            <div class="badge">Reversing</div>
            <div class="badge">Forensic</div>
            <div class="badge">CTF</div>
        </div>

        <!-- 여기 디스코드 초대 링크 넣기 -->
        <a class="join" href=" https://discord.gg/dsE6AJMMZ4" target="_blank">
            디스코드 참여하기
        </a>
    </div>

    <div class="right">
        <div class="discord-box">
            <h3>서버에서 할 수 있는 것</h3>
            <ul>
                <li>✔ 실시간 질문 & 답변</li>
                <li>✔ 분야별 스터디 그룹</li>
                <li>✔ CTF 팀 매칭</li>
                <li>✔ 문제 풀이 토론</li>
                <li>✔ 자료 공유</li>
                <li>✔ 멘토링</li>
            </ul>
        </div>
    </div>
</div>

<div class="footer">
    © 2026 Hacking Study
</div>

</body>
</html>
