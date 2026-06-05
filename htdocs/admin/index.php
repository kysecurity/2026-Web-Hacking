<?php
include __DIR__ . "/../config/session_secure.php";
include __DIR__ . "/../config/db.php";

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit;
}

$admin = null;
$role = '';

// Try to load from a separate `admin` table, but check existence first to avoid errors
$resShow = $conn->query("SHOW TABLES LIKE 'admin'");
if ($resShow && $resShow->num_rows > 0) {
    $stmt = $conn->prepare("SELECT id, username, role FROM admin WHERE id = ?");
    if ($stmt) {
        $stmt->bind_param("i", $_SESSION['admin_id']);
        if ($stmt->execute()) {
            $res = $stmt->get_result();
            $admin = $res->fetch_assoc();
        }
        $stmt->close();
    }
}

// Fallback to users table if there's no separate admin record or admin table
if (!$admin) {
    $stmt = $conn->prepare("SELECT id, username, role FROM users WHERE id = ? LIMIT 1");
    $stmt->bind_param("i", $_SESSION['admin_id']);
    if ($stmt->execute()) {
        $res = $stmt->get_result();
        $admin = $res->fetch_assoc();
    }
    $stmt->close();
}

if (!$admin) {
    session_destroy();
    header("Location: login.php");
    exit;
}

$role = $admin['role'] ?? '';
?>
<!DOCTYPE html>
<html lang="ko">
<head>
<meta charset="UTF-8">
<title>Admin Dashboard</title>
<style>
*{box-sizing:border-box}
body{margin:0;min-height:100vh;font-family:'Inter',sans-serif;background:#0f172a;color:#e5e7eb;}
.header{padding:20px 40px;background:#020617;border-bottom:1px solid #1f2933;display:flex;justify-content:space-between;align-items:center;}
.logo{font-size:1.4rem;font-weight:700;background:linear-gradient(135deg,#60a5fa,#c084fc);-webkit-background-clip:text;-webkit-text-fill-color:transparent;}
.logout{color:#f87171;text-decoration:none;}
.container{padding:50px;}
.grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(240px,1fr));gap:20px;}
.card{
    display:block;
    text-decoration:none;
    background:#020617;
    border:1px solid #1f2933;
    border-radius:18px;
    padding:30px;
    transition:.3s;
    color:#e5e7eb;
}
.card:hover{
    transform:translateY(-5px);
    box-shadow:0 20px 60px rgba(0,0,0,.6);
    border-color:#60a5fa;
}
.card h3{margin-bottom:10px;color:#60a5fa;}
.card p{font-size:.9rem;color:#9ca3af;}
</style>
</head>
<body>

<div class="header">
    <div class="logo">Hacking Study Admin</div>
    <div>
        <?=htmlspecialchars($admin['username'])?> (<?= $role ?>)
        <a class="logout" href="logout.php">Logout</a>
    </div>
</div>

<div class="container">
<div class="grid">

<?php
if($role === 'super') {
    $cards = [
        ['회원가입 신청 관리','회원가입 신청 관리','pending_users.php'],
        ['전체 관리자 관리', '관리자 / 스터디 관리자 계정 관리','admins.php'],
        ['회원 전체 관리', '모든 사용자 계정 조회 및 제재','users.php'],
        ['시스템 설정', '보안 설정 및 서비스 환경 관리','settings.php'],
        ['스터디 관리', '스터디 그룹 / 문제 관리','studies.php'],
        ['강사 관리', '강사 계정 및 강의 관리','instructors.php'],
        ['로그 모니터링', '시스템 접근 및 보안 로그 확인','logs.php'],
        ['내 정보', '비밀번호 변경 및 보안 설정','mypage.php']
    ];
}
elseif($role === 'admin') {
    $cards = [
        ['회원 전체 관리', '모든 사용자 계정 조회 및 제재','users.php'],
        ['시스템 설정', '보안 설정 및 서비스 환경 관리','settings.php'],
        ['로그 모니터링', '시스템 접근 및 보안 로그 확인','logs.php'],
        ['내 정보', '비밀번호 변경 및 보안 설정','mypage.php']
    ];
}
elseif($role === 'manager') {
    $cards = [
        ['스터디 관리', '스터디 그룹 / 문제 관리','studies.php'],
        ['내 정보', '비밀번호 변경 및 보안 설정','mypage.php']
    ];
}
elseif($role === 'teacher') {
    $cards = [
        ['강사 관리', '강사 계정 및 강의 관리','teachers.php'],
        ['내 정보', '비밀번호 변경 및 보안 설정','mypage.php']
    ];
}
else {
    $cards = [
        ['내 정보', '비밀번호 변경 및 보안 설정','mypage.php']
    ];
}

foreach($cards as $c){
    echo "<a href='{$c[2]}' class='card'>
            <h3>{$c[0]}</h3>
            <p>{$c[1]}</p>
          </a>";
}
?>

</div>
</div>

</body>
</html>
