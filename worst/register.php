<?php
require_once __DIR__ . '/gate.php';
worst_gate_check();
session_name('worst_session');
session_start();
require_once __DIR__ . '/db.php';

if (!empty($_SESSION['worst_user'])) {
    header('Location: /worst/index.php'); exit;
}

// CSRF 토큰 생성
if (empty($_SESSION['worst_csrf'])) {
    $_SESSION['worst_csrf'] = bin2hex(random_bytes(32));
}
$csrf_token = $_SESSION['worst_csrf'];

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // CSRF 검증
    if (!hash_equals($csrf_token, $_POST['_csrf'] ?? '')) {
        $error = '보안 토큰이 유효하지 않습니다. 페이지를 새로고침해주세요.';
    } else {
        $username    = trim($_POST['username']       ?? '');
        $email       = trim($_POST['email']          ?? '');
        $password    = $_POST['password']            ?? '';
        $confirm     = $_POST['confirm']             ?? '';
        $zipcode     = trim($_POST['zipcode']        ?? '');
        $address     = trim($_POST['address']        ?? '');
        $addr_detail = trim($_POST['address_detail'] ?? '');
        $rno1        = preg_replace('/\D/', '', $_POST['rno1'] ?? '');
        $rno2        = preg_replace('/\D/', '', $_POST['rno2'] ?? '');

        // 주민번호 AES-256-CBC 암호화
        $enc_key     = substr(hash('sha256', defined('WORST_RNO_ENC_KEY') ? WORST_RNO_ENC_KEY : 'W0RSTrn0EncKey32BytesPad00000000', true), 0, 32);
        $iv          = random_bytes(16);
        $enc         = openssl_encrypt($rno1 . '-' . $rno2, 'AES-256-CBC', $enc_key, OPENSSL_RAW_DATA, $iv);
        $resident_no = base64_encode($iv . $enc);

        // 유효성 검사
        if (!$username || !$email || !$password || !$zipcode || !$address || !$rno1 || !$rno2) {
            $error = '모든 항목을 입력해주세요.';
        } elseif (strlen($username) < 4 || strlen($username) > 30) {
            $error = '아이디는 4자 이상 30자 이하여야 합니다.';
        } elseif (!preg_match('/^[a-zA-Z0-9_]+$/', $username)) {
            $error = '아이디는 영문, 숫자, 밑줄(_)만 사용 가능합니다.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = '이메일 형식이 올바르지 않습니다.';
        } elseif (strlen($password) < 8) {
            $error = '비밀번호는 8자 이상이어야 합니다.';
        } elseif (!preg_match('/[A-Z]/', $password)) {
            $error = '비밀번호에 대문자가 하나 이상 포함되어야 합니다.';
        } elseif (!preg_match('/[0-9]/', $password)) {
            $error = '비밀번호에 숫자가 하나 이상 포함되어야 합니다.';
        } elseif (!preg_match('/[!@#$%^&*\-_=+]/', $password)) {
            $error = '비밀번호에 특수문자(!@#$%^&*-_=+)가 하나 이상 포함되어야 합니다.';
        } elseif ($password !== $confirm) {
            $error = '비밀번호가 일치하지 않습니다.';
        } elseif (strlen($rno1) !== 6 || strlen($rno2) !== 7) {
            $error = '주민등록번호 형식이 올바르지 않습니다. (앞 6자리 - 뒤 7자리)';
        } elseif (!preg_match('/^\d{2}(0[1-9]|1[0-2])(0[1-9]|[12]\d|3[01])$/', $rno1)) {
            $error = '주민등록번호 앞자리가 올바르지 않습니다.';
        } elseif (!in_array($rno2[0], ['1','2','3','4'])) {
            $error = '주민등록번호 뒷자리 첫 번째 숫자가 올바르지 않습니다.';
        } else {
            $pdo   = worst_db();
            $check = $pdo->prepare("SELECT id FROM worst_users WHERE username=? OR email=?");
            $check->execute([$username, $email]);
            if ($check->fetch()) {
                $error = '이미 사용 중인 아이디 또는 이메일입니다.';
            } else {
                $hash = password_hash($password, PASSWORD_BCRYPT);
                $pdo->prepare("INSERT INTO worst_users (username, email, zipcode, address, address_detail, resident_no, password) VALUES (?,?,?,?,?,?,?)")
                    ->execute([$username, $email, $zipcode, $address, $addr_detail, $resident_no, $hash]);
                session_regenerate_id(true);
                $_SESSION['worst_user'] = $username;
                $_SESSION['worst_csrf'] = bin2hex(random_bytes(32));
                header('Location: /worst/index.php'); exit;
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="ko">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>회원가입 · WORST</title>
<link href="https://fonts.googleapis.com/css2?family=Noto+Sans+KR:wght@400;700;900&family=Bebas+Neue&display=swap" rel="stylesheet">
<style>
*{margin:0;padding:0;box-sizing:border-box;}
body{background:#060608;color:#c0c0c0;font-family:'Noto Sans KR',sans-serif;min-height:100vh;display:flex;flex-direction:column;align-items:center;justify-content:center;padding:40px 20px;}
.logo{font-family:'Bebas Neue',sans-serif;font-size:2.2rem;letter-spacing:10px;color:#fff;margin-bottom:36px;text-align:center;position:relative;display:inline-block;}
.logo span{color:#c8a96e;}
.logo::after{content:'';display:block;width:100%;height:1px;background:linear-gradient(90deg,transparent,#c8a96e,transparent);margin-top:6px;}
.box{background:#0a0a12;border:1px solid #12121e;padding:44px 40px;width:100%;max-width:480px;}
h2{font-family:'Bebas Neue',sans-serif;font-size:1.4rem;font-weight:400;color:#fff;margin-bottom:30px;letter-spacing:4px;}
.section-divider{font-size:0.62rem;letter-spacing:3px;text-transform:uppercase;color:#c8a96e;margin:24px 0 16px;padding-bottom:8px;border-bottom:1px solid #12121e;}
label{display:block;font-size:0.68rem;color:#8888aa;letter-spacing:2px;text-transform:uppercase;margin-bottom:7px;}
input{width:100%;background:#0d0d1a;border:1px solid #2a2a3e;color:#e8e8f0;padding:11px 14px;font-size:0.88rem;outline:none;margin-bottom:18px;font-family:inherit;transition:border-color .2s;}
input:focus{border-color:#c8a96e;}
input::placeholder{color:#44445a;}
.row{display:flex;gap:10px;}
.row input{margin-bottom:0;}
.row-wrap{margin-bottom:18px;}
.rno-wrap{display:flex;align-items:center;gap:8px;margin-bottom:18px;}
.rno-wrap input{margin-bottom:0;}
.rno-sep{color:#888;font-size:1.2rem;flex-shrink:0;}
.rno-mask{font-size:1.1rem;color:#555;letter-spacing:4px;flex-shrink:0;}
.pw-rules{background:#0d0d1a;border:1px solid #1e1e30;padding:12px 16px;margin-bottom:18px;font-size:0.72rem;color:#7070a0;line-height:2;}
.pw-rules span{color:#9090c0;}
.error{background:#1a0808;border:1px solid #5a1010;color:#e06060;padding:12px 16px;font-size:0.8rem;margin-bottom:20px;letter-spacing:.5px;}
.btn{width:100%;background:#c8a96e;color:#06060a;border:none;padding:14px;font-weight:900;font-size:0.82rem;letter-spacing:3px;text-transform:uppercase;cursor:pointer;font-family:inherit;transition:all .2s;margin-top:8px;}
.btn:hover{background:#dfc080;}
.links{margin-top:20px;text-align:center;font-size:0.8rem;color:#666;}
.links a{color:#c8a96e;text-decoration:none;transition:color .2s;}
.links a:hover{color:#dfc080;}
</style>
</head>
<body>
<div class="logo">WORST<span>.</span></div>
<div class="box">
    <h2>REGISTER</h2>
    <?php if ($error): ?>
    <div class="error"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>
    <form method="POST">
        <input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrf_token) ?>">

        <div class="section-divider">계정 정보</div>

        <label>아이디</label>
        <input type="text" name="username" maxlength="30" placeholder="영문·숫자·밑줄, 4자 이상" required>

        <label>이메일</label>
        <input type="email" name="email" placeholder="example@email.com" required>

        <div class="pw-rules">
            비밀번호 조건 &nbsp;
            <span>8자 이상</span> ·
            <span>대문자 포함</span> ·
            <span>숫자 포함</span> ·
            <span>특수문자 포함</span> (!@#$%^&*-_=+)
        </div>

        <label>비밀번호</label>
        <input type="password" name="password" placeholder="••••••••" required>

        <label>비밀번호 확인</label>
        <input type="password" name="confirm" placeholder="••••••••" required>

        <div class="section-divider">주소</div>

        <label>우편번호</label>
        <input type="text" name="zipcode" maxlength="10" placeholder="예) 12345" required>

        <label>기본 주소</label>
        <input type="text" name="address" maxlength="255" placeholder="시/도, 구/군, 도로명주소" required>

        <label>상세 주소</label>
        <input type="text" name="address_detail" maxlength="255" placeholder="동/호수, 건물명 등">

        <div class="section-divider">본인 확인</div>

        <label>주민등록번호</label>
        <div class="rno-wrap">
            <input type="text" name="rno1" maxlength="6" placeholder="앞 6자리" style="width:160px;" inputmode="numeric" required>
            <span class="rno-sep">-</span>
            <input type="password" name="rno2" maxlength="7" placeholder="•••••••" style="flex:1;" inputmode="numeric" required>
        </div>

        <button class="btn" type="submit">가입하기</button>
    </form>
    <div class="links">
        <a href="/worst/login.php">이미 계정이 있어요</a>
    </div>
</div>
</body>
</html>
