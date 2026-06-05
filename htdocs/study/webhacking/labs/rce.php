<?php
include "../config/session_secure.php";
if (!isset($_SESSION['user_id'])) {
    header("Location: /auth/login.php");
    exit;
}

$output = "";
if(isset($_GET['cmd'])){
    // ❌ 의도적 취약
    $output = shell_exec($_GET['cmd']);
}
?>
<h2>RCE Lab</h2>
<form>
    Command: <input name="cmd">
    <button>Execute</button>
</form>
<pre><?= htmlspecialchars($output) ?></pre>
<p>🎯 목표: 서버의 현재 사용자 확인</p>
