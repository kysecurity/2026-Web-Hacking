<?php
ini_set('display_errors',1);
error_reporting(E_ALL);

require_once __DIR__ . "/../../../config/session_secure.php";
require_once __DIR__ . "/../../../config/db_lab.php";

if(session_status() !== PHP_SESSION_ACTIVE){
    session_start();
}

if(!isset($_SESSION['user_id'])){
    header("Location: /auth/login.php");
    exit;
}

$msg = '';

if(isset($_POST['username'])){
    $u = $_POST['username'];
    $p = $_POST['password'];

    $sql = "SELECT * FROM users WHERE username='$u' AND password='$p'";
    $res = $conn->query($sql);

    if($res && $res->num_rows > 0){

        $isAdmin = false;

        while($row = $res->fetch_assoc()){
            if($row['username'] === 'admin'){
                $isAdmin = true;
                break;
            }
        }

        if($isAdmin){
            $msg = "<h3 style='color:#34d399'>로그인 성공</h3>
                    <div style='color:#22c55e;margin-top:10px;'>FLAG{AUTH_BYPASS_SUCCESS}</div>";
        } else {
            $msg = "<h3 style='color:#34d399'>로그인 성공 (일반 사용자)</h3>";
        }

    } else {
        $msg = "<span style='color:#f87171'>로그인 실패</span>";
    }
}
?>
<!DOCTYPE html>
<html lang="ko">
<head>
<meta charset="UTF-8">
<title>Authentication Bypass Lab</title>
<style>
body{margin:0;background:#020617;color:#e5e7eb;font-family:Inter,sans-serif;display:flex;justify-content:center;align-items:center;height:100vh}
.box{background:#0f172a;padding:40px;border-radius:20px;width:340px;border:1px solid #1e293b}
h2{text-align:center;color:#60a5fa;margin-bottom:20px}
input{width:100%;padding:12px;margin-bottom:12px;border-radius:10px;border:1px solid #1e293b;background:#020617;color:#e5e7eb}
button{width:100%;padding:12px;border:none;border-radius:10px;background:linear-gradient(135deg,#6366f1,#8b5cf6,#ec4899);color:#fff;font-weight:600;cursor:pointer}
.msg{text-align:center;margin-bottom:10px}
p{font-size:.85rem;color:#94a3b8;text-align:center;margin-top:10px}
</style>
</head>
<body>

<div class="box">
<h2>Authentication Bypass Lab</h2>

<div class="msg"><?=$msg?></div>

<form method="POST">
<input name="username" placeholder="ID">
<input name="password" placeholder="PW" type="password">
<button>Login</button>
</form>

<p>🎯 목표: 인증 우회 후 admin 계정으로 flag 획득</p>
</div>

</body>
</html>