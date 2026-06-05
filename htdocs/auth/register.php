<?php
include "../config/session_secure.php";
include "../config/db.php";

$errors=[];
$values=[
    'username'=>'',
    'email'=>'',
    'nickname'=>'',
    'field'=>[],
    'level'=>1
];

if(!isset($_SESSION['csrf']))$_SESSION['csrf']=bin2hex(random_bytes(32));
if(!isset($_SESSION['captcha']))$_SESSION['captcha']=['a'=>random_int(1,9),'b'=>random_int(1,9)];

function e($s){return htmlspecialchars($s,ENT_QUOTES,'UTF-8');}

if($_SERVER['REQUEST_METHOD']==='POST'){
    if(!hash_equals($_SESSION['csrf'],$_POST['csrf']??''))die("CSRF Error");

    foreach($values as $k=>$v){
        if(isset($_POST[$k]))$values[$k]=$_POST[$k];
    }

    if(!preg_match('/^[a-zA-Z0-9_]{4,20}$/',$values['username']))$errors['username']="아이디 형식 오류";
    if(!preg_match('/^.{8,}$/',$_POST['password']??''))$errors['password']="비밀번호 8자 이상";
    if(($_POST['password']??'')!==($_POST['password_confirm']??''))$errors['password_confirm']="비밀번호 불일치";
    if(!filter_var($values['email'],FILTER_VALIDATE_EMAIL))$errors['email']="이메일 오류";
    if(!preg_match('/^[가-힣a-zA-Z0-9]{2,20}$/u',$values['nickname']))$errors['nickname']="닉네임 오류";

    if(empty($values['field']))$errors['field']="관심분야 선택";
    if(!$values['level'])$errors['level']="수준 선택";

    if(!isset($_POST['agree_security']))$errors['agree_security']="보안 서약 필요";
    if(!isset($_POST['agree_terms'])||!isset($_POST['agree_privacy']))$errors['agree_terms']="약관 동의 필요";

    $real=($_SESSION['captcha']['a']??0)+($_SESSION['captcha']['b']??0);
    if((int)($_POST['captcha']??-1)!==$real)$errors['captcha']="캡챠 오류";

    if(empty($errors)){
        $stmt=$conn->prepare("SELECT id FROM users WHERE username=? OR email=?");
        $stmt->bind_param("ss",$values['username'],$values['email']);
        $stmt->execute();
        $stmt->store_result();

        if($stmt->num_rows>0){
            $errors['username']="이미 존재하는 아이디 또는 이메일";
        }else{
            $conn->begin_transaction();
            try{
                $hash=password_hash($_POST['password'],PASSWORD_BCRYPT);
                $stmt=$conn->prepare("INSERT INTO users (username,password,email,nickname,level,level_id,status) VALUES (?,?,?,?,?,?, 'pending')");
                $stmt->bind_param("ssssii", $values['username'], $hash, $values['email'], $values['nickname'], $values['level'], $values['level']);
                $stmt->execute();
                $user_id = $conn->insert_id;

                $stmtField = $conn->prepare("SELECT id FROM fields WHERE name=?");
                $stmtInsert = $conn->prepare("INSERT INTO user_fields (user_id, field_id) VALUES (?, ?)");

                foreach($values['field'] as $f){
                    $stmtField->bind_param("s",$f);
                    $stmtField->execute();
                    $res = $stmtField->get_result()->fetch_assoc();
                    if($res){
                        $field_id = $res['id'];
                        $stmtInsert->bind_param("ii",$user_id,$field_id);
                        $stmtInsert->execute();
                    }
                }
                $conn->commit();
                unset($_SESSION['captcha']);
                session_regenerate_id(true);
                echo "<script>alert('회원가입 신청 완료. 관리자 승인 대기중입니다.');location.href='/auth/login.php';</script>";
                exit;
            }catch(Exception $e){
                $conn->rollback();
                die("회원가입 오류");
            }
        }
    }
    $_SESSION['captcha']=['a'=>random_int(1,9),'b'=>random_int(1,9)];
}
?>
<!DOCTYPE html>
<html lang="ko">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>회원가입</title>
<style>
@import url('https://cdn.jsdelivr.net/gh/orioncactus/pretendard@v1.3.8/dist/web/static/pretendard.css');
:root {
    --bg: #020617;
    --card: #0f172a;
    --input: #1e293b;
    --primary: #6366f1;
    --text-main: #f8fafc;
    --text-dim: #94a3b8;
    --error: #fb7185;
}
body {
    margin: 0;
    min-height: 100vh;
    background-color: var(--bg);
    background-image: radial-gradient(at 0% 0%, rgba(99, 102, 241, 0.1) 0px, transparent 50%), radial-gradient(at 100% 100%, rgba(236, 72, 153, 0.05) 0px, transparent 50%);
    color: var(--text-main);
    font-family: 'Pretendard', sans-serif;
    display: flex;
    justify-content: center;
    align-items: center;
    padding: 20px;
}
.box {
    width: 100%;
    max-width: 500px;
    background: var(--card);
    padding: 40px;
    border-radius: 24px;
    border: 1px solid rgba(255, 255, 255, 0.05);
    box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.5);
}
h1 {
    text-align: center;
    font-size: 1.8rem;
    font-weight: 800;
    margin-bottom: 35px;
    background: linear-gradient(to right, #60a5fa, #a78bfa);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
}
h3 {
    font-size: 0.9rem;
    color: var(--text-dim);
    margin: 24px 0 12px;
    font-weight: 600;
    border-left: 3px solid var(--primary);
    padding-left: 10px;
}
.input-group {
    margin-bottom: 16px;
}
input[type="text"],
input[type="password"],
input[name="email"],
input[name="username"],
input[name="nickname"],
input[name="captcha"] {
    width: 100%;
    padding: 14px 16px;
    box-sizing: border-box;
    border-radius: 12px;
    border: 1.5px solid #1e293b;
    background: #020617;
    color: white;
    font-size: 0.95rem;
    transition: all 0.2s;
}
input:focus {
    outline: none;
    border-color: var(--primary);
    box-shadow: 0 0 0 4px rgba(99, 102, 241, 0.15);
}
.grid {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 10px;
}
.grid label {
    background: #1e293b;
    padding: 10px;
    border-radius: 10px;
    display: flex;
    align-items: center;
    gap: 8px;
    cursor: pointer;
    font-size: 13px;
    transition: 0.2s;
    border: 1px solid transparent;
}
.grid label:hover { background: #334155; }
.grid label:has(input:checked) {
    border-color: var(--primary);
    background: rgba(99, 102, 241, 0.1);
    color: #a5b4fc;
}
.agreements {
    background: rgba(255, 255, 255, 0.02);
    padding: 15px;
    border-radius: 12px;
    border: 1px solid rgba(255, 255, 255, 0.05);
}
.agreements label {
    display: flex;
    align-items: center;
    gap: 10px;
    margin-bottom: 8px;
    cursor: pointer;
}
.captcha-area {
    display: flex;
    align-items: center;
    gap: 15px;
    background: #020617;
    padding: 10px 15px;
    border-radius: 12px;
    border: 1.5px solid #1e293b;
}
.captcha-text {
    font-weight: 700;
    color: var(--primary);
    font-size: 1.1rem;
    white-space: nowrap;
}
button {
    width: 100%;
    padding: 16px;
    margin-top: 35px;
    background: var(--primary);
    border: none;
    border-radius: 14px;
    color: white;
    font-size: 1rem;
    font-weight: 700;
    cursor: pointer;
    transition: 0.3s;
}
button:hover {
    background: #4f46e5;
    transform: translateY(-2px);
    box-shadow: 0 10px 20px -5px rgba(99, 102, 241, 0.4);
}
.error {
    font-size: 0.75rem;
    color: var(--error);
    margin-top: 4px;
    margin-left: 4px;
}
input[type="checkbox"], input[type="radio"] {
    width: 16px;
    height: 16px;
    accent-color: var(--primary);
    margin: 0;
}
</style>
</head>
<body>
<div class="box">
    <h1>회원가입</h1>
    <form method="post">
        <input type="hidden" name="csrf" value="<?=e($_SESSION['csrf'])?>">
        <div class="input-group">
            <input name="username" placeholder="아이디" value="<?=e($values['username'])?>">
            <div class="error"><?=e($errors['username']??'')?></div>
        </div>
        <div class="input-group">
            <input type="password" name="password" placeholder="비밀번호">
            <div class="error"><?=e($errors['password']??'')?></div>
        </div>
        <div class="input-group">
            <input type="password" name="password_confirm" placeholder="비밀번호 확인">
            <div class="error"><?=e($errors['password_confirm']??'')?></div>
        </div>
        <div class="input-group">
            <input name="email" placeholder="이메일" value="<?=e($values['email'])?>">
            <div class="error"><?=e($errors['email']??'')?></div>
        </div>
        <div class="input-group">
            <input name="nickname" placeholder="닉네임" value="<?=e($values['nickname'])?>">
            <div class="error"><?=e($errors['nickname']??'')?></div>
        </div>
        <h3>관심분야</h3>
        <div class="grid">
            <?php
            $fields = ["web","rev","pwn","crypto","net","forensic"];
            foreach($fields as $f){
                $chk=in_array($f,$values['field'])?'checked':'';
                echo "<label><input type='checkbox' name='field[]' value='$f' $chk> $f</label>";
            }
            ?>
        </div>
        <div class="error"><?=e($errors['field']??'')?></div>
        <h3>수준</h3>
        <div class="grid">
            <?php
            foreach([1,2,3,4,5] as $lv){
                $chk=$values['level']==$lv?'checked':'';
                echo "<label><input type='radio' name='level' value='$lv' $chk> $lv</label>";
            }
            ?>
        </div>
        <h3>약관</h3>
        <div class="agreements">
            <label>
                <a href="/terms_security.php" target="_blank">보안 서약 (보기)</a>
                <input type="checkbox" name="agree_security">
            </label>
            <label>
                <a href="/terms_service.php" target="_blank">약관 동의 (보기)</a>
                <input type="checkbox" name="agree_terms">
            </label>
            <label>
                <a href="/terms_privacy.php" target="_blank">개인정보 동의 (보기)</a>
                <input type="checkbox" name="agree_privacy">
            </label>
        </div>
        <h3>캡챠</h3>
        <div class="captcha-area">
            <span class="captcha-text"><?=e($_SESSION['captcha']['a'])?> + <?=e($_SESSION['captcha']['b'])?> =</span>
            <input name="captcha" style="margin-bottom:0; border:none; background:transparent;" placeholder="정답">
        </div>
        <div class="error"><?=e($errors['captcha']??'')?></div>
        <button type="submit">계정 생성하기</button>
    </form>
</div>
</body>
</html>