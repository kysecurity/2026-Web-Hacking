<?php
include "config/auth.php";
?>
<!DOCTYPE html>
<html lang="ko">
<head>
<meta charset="UTF-8">
<title>레벨 안내</title>
<style>
body{
    margin:0;
    background:#020617;
    color:#e5e7eb;
    font-family:Inter;
    display:flex;
    justify-content:center;
}
.box{
    width:700px;
    margin:60px;
    background:#0f172a;
    padding:50px;
    border-radius:24px;
}
h1{
    text-align:center;
    color:#60a5fa;
    margin-bottom:40px;
}
.level{
    padding:20px;
    margin-bottom:20px;
    border-radius:16px;
    background:#111827;
}
.level h2{
    margin:0 0 10px 0;
}
.badge{
    display:inline-block;
    padding:6px 12px;
    border-radius:12px;
    font-size:.8rem;
    font-weight:600;
}
.beginner{background:#38bdf8;color:black;}
.basic{background:#34d399;color:black;}
.middle{background:#fbbf24;color:black;}
.high{background:#f97316;color:black;}
.master{background:#ef4444;color:white;}
.desc{
    color:#9ca3af;
    font-size:.9rem;
}
a{
    display:inline-block;
    margin-top:30px;
    text-decoration:none;
    color:#c084fc;
}
</style>
</head>
<body>

<div class="box">
<h1>레벨 등급 안내</h1>

<div class="level">
    <h2><span class="badge beginner">입문</span> (Lv 1 ~ 10)</h2>
    <div class="desc">
        보안 기초 개념을 배우는 단계입니다.  
        웹 기초, HTTP 구조, 기본 취약점 이해 단계입니다.
    </div>
</div>

<div class="level">
    <h2><span class="badge basic">초급</span> (Lv 11 ~ 30)</h2>
    <div class="desc">
        기본적인 취약점 실습이 가능한 단계입니다.  
        XSS, SQLi, 인증 우회 등 기본 공격 이해 단계입니다.
    </div>
</div>

<div class="level">
    <h2><span class="badge middle">중급</span> (Lv 31 ~ 60)</h2>
    <div class="desc">
        취약점 원리를 이해하고 응용 가능한 단계입니다.  
        파일 업로드, CSRF, 세션 공격 등을 다룰 수 있습니다.
    </div>
</div>

<div class="level">
    <h2><span class="badge high">상급</span> (Lv 61 ~ 90)</h2>
    <div class="desc">
        복합 취약점 체이닝이 가능한 단계입니다.  
        SSRF, RCE, 권한 상승 등 고급 실습 수행 가능 단계입니다.
    </div>
</div>

<div class="level">
    <h2><span class="badge master">최상급</span> (Lv 91+)</h2>
    <div class="desc">
        실전 침투 테스트 수준입니다.  
        시스템 전체 구조를 이해하고 공격 전략을 설계할 수 있습니다.
    </div>
</div>

<a href="mypage.php">← 마이페이지로 돌아가기</a>

</div>
</body>
</html>
