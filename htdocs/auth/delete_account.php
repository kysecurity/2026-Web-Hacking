<?php
include "../config/session_secure.php";
include "../config/db.php";

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

if (!isset($_SESSION['user_id'])) {
    header("Location: /auth/login.php");
    exit;
}

$errors = [];

if (empty($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!hash_equals($_SESSION['csrf'], $_POST['csrf'] ?? '')) {
        die("CSRF Error");
    }

    $pw = $_POST['password'] ?? '';

    if ($pw === '') {
        $errors[] = "비밀번호를 입력해주세요.";
    } else {

        $stmt = $conn->prepare("SELECT password FROM users WHERE id = ?");
        $stmt->bind_param("i", $_SESSION['user_id']);
        $stmt->execute();
        $res = $stmt->get_result();
        $user = $res->fetch_assoc();
        $stmt->close();

        if (!$user || !password_verify($pw, $user['password'])) {
            $errors[] = "비밀번호가 올바르지 않습니다.";
        } else {

            $conn->begin_transaction();

            try {

                $stmt = $conn->prepare("DELETE FROM user_fields WHERE user_id = ?");
                $stmt->bind_param("i", $_SESSION['user_id']);
                $stmt->execute();
                $stmt->close();

                $stmt = $conn->prepare("DELETE FROM user_roles WHERE user_id = ?");
                $stmt->bind_param("i", $_SESSION['user_id']);
                $stmt->execute();
                $stmt->close();

                $stmt = $conn->prepare("DELETE FROM users WHERE id = ?");
                $stmt->bind_param("i", $_SESSION['user_id']);
                $stmt->execute();
                $stmt->close();

                $conn->commit();

                session_destroy();

                echo "<script>alert('회원탈퇴 완료'); location.href='/auth/login.php';</script>";
                exit;

            } catch (Exception $e) {
                $conn->rollback();
                $errors[] = "탈퇴 처리 중 오류가 발생했습니다.";
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="ko">
<head>
<meta charset="UTF-8">
<title>회원탈퇴</title>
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
    padding:40px;
    border-radius:20px;
    box-shadow:0 20px 60px rgba(0,0,0,.6)
}
h1{
    text-align:center;
    color:#f87171;
    margin-bottom:20px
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
    background:#ef4444;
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
.warn{
    text-align:center;
    font-size:.85rem;
    color:#fbbf24;
    margin-bottom:15px
}
</style>
</head>
<body>

<div class="box">
<h1>회원탈퇴</h1>

<div class="warn">탈퇴 시 모든 정보가 삭제됩니다.</div>

<?php foreach($errors as $err): ?>
<div class="error"><?=htmlspecialchars($err)?></div>
<?php endforeach ?>

<form method="post">
    <input type="hidden" name="csrf" value="<?=htmlspecialchars($_SESSION['csrf'])?>">
    <input type="password" name="password" placeholder="비밀번호 확인" required>
    <button type="submit">탈퇴하기</button>
</form>

</div>

</body>
</html>