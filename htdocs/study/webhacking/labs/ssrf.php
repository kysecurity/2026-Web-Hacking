<?php
include "../config/session_secure.php";
if (!isset($_SESSION['user_id'])) {
    header("Location: /auth/login.php");
    exit;
}

$result = "";
if(isset($_GET['url'])){
    // ❌ 필터 없음
    $result = file_get_contents($_GET['url']);
}
?>
<h2>SSRF Lab</h2>
<form>
    URL: <input name="url">
    <button>Fetch</button>
</form>

<pre><?= htmlspecialchars(substr($result,0,500)) ?></pre>
<p>🎯 목표: 내부 주소에 접근해보세요.</p>
