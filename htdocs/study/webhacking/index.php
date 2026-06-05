<?php
$base = __DIR__;
$candidates = [
    dirname(__DIR__, 2) . '/config',
    dirname(__DIR__, 1) . '/config',
    __DIR__ . '/../config',
    __DIR__ . '/../../config'
];

$sessionPath = '';
$dbPath = '';

foreach ($candidates as $cand) {
    $s = $cand . '/session_secure.php';
    $d = $cand . '/db.php';
    if (file_exists($s) && file_exists($d)) {
        $sessionPath = $s;
        $dbPath = $d;
        break;
    }
}

if ($sessionPath === '' || $dbPath === '') {
    exit('config load error');
}

require_once $sessionPath;
require_once $dbPath;

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

if (empty($_SESSION['user_id'])) {
    header("Location: /auth/login.php");
    exit;
}

$user_id = (int)$_SESSION['user_id'];

$stmt = $conn->prepare("
SELECT 
u.username,
u.email,
u.nickname,
u.level,
u.role,
u.created_at,
GROUP_CONCAT(f.name SEPARATOR ',') AS fields
FROM users u
LEFT JOIN user_fields uf ON u.id=uf.user_id
LEFT JOIN fields f ON uf.field_id=f.id
WHERE u.id=?
GROUP BY u.id
");

$stmt->bind_param("i",$user_id);
$stmt->execute();
$res = $stmt->get_result();
$user = $res->fetch_assoc();
$stmt->close();

if (!$user) {
    session_destroy();
    header("Location: /auth/login.php");
    exit;
}

$role = $user['role'] ?? 'user';
$userFields = [];

if (!empty($user['fields'])) {
    $userFields = explode(',', $user['fields']);
}

$hasWeb = in_array('web', $userFields, true);
$hasStudy = ($role === 'study');

if (!($role === 'admin' || ($hasStudy && $hasWeb))) {
    echo "<script>alert('웹해킹 실습 서버 접근 권한이 없습니다.');location.href='/';</script>";
    exit;
}

$labDir = __DIR__ . '/labs';
$labs = [];

if (is_dir($labDir)) {
    foreach (glob($labDir . '/*.php') as $file) {
        $name = pathinfo($file, PATHINFO_FILENAME);
        $label = str_replace('_',' ',$name);
        $label = mb_convert_case($label, MB_CASE_TITLE, 'UTF-8');

        $labs[] = [
            'path' => 'labs/' . basename($file),
            'label' => $label
        ];
    }
}

function e($v){
    return htmlspecialchars($v, ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="ko">
<head>
<meta charset="UTF-8">
<title>웹해킹 실습 서버</title>
<style>
body{margin:0;background:#020617;color:#e5e7eb;font-family:Inter,sans-serif}
.wrapper{max-width:1100px;margin:60px auto;padding:0 20px}
h1{text-align:center;color:#60a5fa;margin-bottom:50px}
.grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(260px,1fr));gap:25px}
.card{background:#0f172a;padding:30px;border-radius:20px;transition:.25s;border:1px solid #1e293b}
.card:hover{transform:translateY(-6px);border-color:#6366f1}
.card h3{margin:0 0 10px;color:#c084fc}
.card p{font-size:.85rem;color:#94a3b8;min-height:40px}
.card a{display:inline-block;margin-top:15px;padding:10px 18px;border-radius:12px;background:linear-gradient(135deg,#6366f1,#8b5cf6,#ec4899);color:#fff;text-decoration:none;font-size:.85rem;font-weight:600}
.top-bar{text-align:right;margin-bottom:30px;font-size:.9rem}
.top-bar span{color:#9ca3af}
.logout{margin-left:15px;color:#f87171;text-decoration:none}
.empty{text-align:center;color:#64748b}
</style>
</head>
<body>

<div class="wrapper">

<div class="top-bar">
<span><?=e($user['username'])?>님 (<?=e(strtoupper($role))?>)</span>
<a class="logout" href="/logout.php">로그아웃</a>
</div>

<h1>웹해킹 실습 서버</h1>

<div class="grid">
<?php if(empty($labs)): ?>
<div class="empty">등록된 실습이 없습니다.</div>
<?php else: ?>
<?php foreach($labs as $lab): ?>
<div class="card">
<h3><?=e($lab['label'])?></h3>
<p>웹 취약점 실습 문제입니다. 직접 분석하고 취약점을 찾아보세요.</p>
<a href="<?=e($lab['path'])?>">실습 시작</a>
</div>
<?php endforeach; ?>
<?php endif; ?>
</div>

</div>

</body>
</html>