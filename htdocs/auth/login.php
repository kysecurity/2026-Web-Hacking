<?php
include "../config/session_secure.php";
include "../config/db.php";

$errors = [];

if (empty($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
}

function write_log($msg) {

    $dir = __DIR__ . "/../logs";

    if (!is_dir($dir)) {
        mkdir($dir, 0777, true);
    }

    file_put_contents(
        $dir . "/app.log",
        date("Y-m-d H:i:s") . " - " . $msg . "\n",
        FILE_APPEND
    );
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!hash_equals($_SESSION['csrf'], $_POST['csrf'] ?? '')) {
        die("CSRF Error");
    }

    $id = trim($_POST['id'] ?? '');
    $pw = $_POST['pw'] ?? '';

    if ($id === '' || $pw === '') {
        $errors['login'] = "아이디와 비밀번호를 입력해주세요.";
        write_log("LOGIN FAIL - empty input - ip: {$_SERVER['REMOTE_ADDR']}");
    } else {

        $stmt = $conn->prepare("SELECT id, password, role FROM users WHERE username = ? AND status = 'active' LIMIT 1");
        $stmt->bind_param("s", $id);
        $stmt->execute();
        $res = $stmt->get_result();

        if ($row = $res->fetch_assoc()) {

            if (($row['role'] ?? '') === 'admin') {
                $errors['login'] = "관리자 계정은 일반 로그인에서 사용할 수 없습니다.";
                write_log("ADMIN LOGIN BLOCKED - user: $id - ip: {$_SERVER['REMOTE_ADDR']}");
            } elseif (password_verify($pw, $row['password'])) {

                session_regenerate_id(true);
                $_SESSION['user_id'] = $row['id'];
                $_SESSION['role'] = $row['role'];

                write_log("LOGIN SUCCESS - user: $id - role: {$row['role']} - ip: {$_SERVER['REMOTE_ADDR']}");

                $stmt->close();
                header("Location: /index.php");
                exit;

            } else {
                $errors['login'] = "아이디 또는 비밀번호가 올바르지 않습니다.";
                write_log("LOGIN FAIL - wrong password - user: $id - ip: {$_SERVER['REMOTE_ADDR']}");
            }

        } else {
            $errors['login'] = "아이디 또는 비밀번호가 올바르지 않습니다.";
            write_log("LOGIN FAIL - no user - user: $id - ip: {$_SERVER['REMOTE_ADDR']}");
        }

        $stmt->close();
    }
}
?>
<!DOCTYPE html>
<html lang="ko">
<head>
<meta charset="UTF-8">
<title>Login</title>
<style>
body{
    margin:0;
    height:100vh;
    background:#020617;
    display:flex;
    justify-content:center;
    align-items:center;
    color:#e5e7eb;
    font-family:Inter
}
.box{
    width:360px;
    background:#0f172a;
    padding:50px;
    border-radius:20px;
    box-shadow:0 20px 60px rgba(0,0,0,.6)
}
h1{
    text-align:center;
    color:#60a5fa;
    margin-bottom:30px
}
input{
    width:100%;
    padding:14px;
    margin-bottom:14px;
    border-radius:10px;
    border:1px solid #1f2933;
    background:#020617;
    color:white
}
button{
    width:100%;
    padding:14px;
    border:none;
    border-radius:10px;
    background:linear-gradient(135deg,#6366f1,#8b5cf6);
    color:white;
    font-weight:600;
    cursor:pointer
}
.error{
    color:#f87171;
    text-align:center;
    font-size:.85rem;
    margin-bottom:12px
}
.links{
    text-align:center;
    margin-top:10px;
    font-size:.85rem
}
.links a{
    color:#60a5fa;
    text-decoration:none;
    margin:0 8px
}
.links a:hover{
    text-decoration:underline
}
</style>
</head>
<body>

<div class="box">
<h1>Login</h1>

<?php if(isset($errors['login'])): ?>
<div class="error"><?=htmlspecialchars($errors['login'])?></div>
<?php endif ?>

<form method="post" autocomplete="off">
    <input type="hidden" name="csrf" value="<?=htmlspecialchars($_SESSION['csrf'])?>">
    <input name="id" placeholder="ID" required>
    <input type="password" name="pw" placeholder="Password" required>
    <button type="submit">Login</button>
</form>

<div class="links">
    <a href="/auth/register.php">회원가입</a>
</div>

</div>

</body>
</html>